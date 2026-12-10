<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Assistant.php';

requireRole('volunteer');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

verifyCsrf();

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON body.']);
    exit;
}

$message = trim((string)($body['message'] ?? ''));
if ($message === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Please describe your availability.']);
    exit;
}

$cfg = require __DIR__ . '/../config/ai.php';
if (empty($cfg['api_key']) || str_starts_with($cfg['api_key'], 'gsk_REPLACE')) {
    echo json_encode([
        'suggestions' => [], 'follow_up' => null,
        'message' => 'The assistant is not configured. Ask an admin to set the API key.',
    ]);
    exit;
}

$db = (new Database())->pdo();
$asst = new Assistant($db);
$vid = (int)$_SESSION['user_id'];

$LIMIT = 10;
$used  = $asst->recentRequestCount($vid, 60);
if ($used >= $LIMIT) {
    http_response_code(429);
    echo json_encode([
        'suggestions' => [],
        'follow_up'   => null,
        'message'     => "You've hit the assistant limit ({$LIMIT} requests per hour). Please try again later.",
    ]);
    exit;
}
$asst->recordRequest($vid);

$elig = $asst->eligibleRoles($vid);
if ($elig['blocked']) {
    echo json_encode(['suggestions'=>[], 'follow_up'=>null, 'message'=>$elig['reason']]);
    exit;
}
if (!$elig['roles']) {
    echo json_encode(['suggestions'=>[], 'follow_up'=>null,
        'message' => 'There are no open roles you are eligible for right now.']);
    exit;
}

$tools = [
    [
        'type' => 'function',
        'function' => [
            'name' => 'get_open_roles',
            'description' => 'Returns the currently open roles the volunteer is eligible for, with role_id, name, event, shift times, and slots left. No arguments.',
            'parameters' => ['type' => 'object', 'properties' => new stdClass(), 'required' => []],
        ],
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'get_my_shifts',
            'description' => 'Returns the volunteer\'s currently accepted shifts (role_id, name, shift_start, shift_end). No arguments.',
            'parameters' => ['type' => 'object', 'properties' => new stdClass(), 'required' => []],
        ],
    ],
    [
        'type' => 'function',
        'function' => [
            'name' => 'check_overlap',
            'description' => 'Checks whether a proposed shift window overlaps any of the volunteer\'s accepted shifts. Use this before recommending a role.',
            'parameters' => [
                'type' => 'object',
                'properties' => [
                    'shift_start' => ['type' => 'string', 'description' => 'YYYY-MM-DD HH:MM:SS'],
                    'shift_end'   => ['type' => 'string', 'description' => 'YYYY-MM-DD HH:MM:SS'],
                ],
                'required' => ['shift_start', 'shift_end'],
            ],
        ],
    ],
];

$system = <<<SYS
You are a volunteer role matcher for CrewLink. Help the volunteer find an event role that fits their availability and skills.

You have three tools:
- get_open_roles: see the open roles the volunteer is eligible for.
- get_my_shifts: see the volunteer's already-accepted shifts.
- check_overlap: verify a proposed shift doesn't overlap an existing accepted shift.

Process:
1. Call get_open_roles to see what's available. Call get_my_shifts to know what they're already committed to.
2. For any role you want to recommend, call check_overlap with that role's shift_start and shift_end to confirm no conflict.
3. Match the volunteer's message (availability, skills) against the eligible roles. Prefer skills mentioned (first aid, driving, setup) and shifts that fall inside the stated availability.
4. Return at most 5 suggestions, ranked best first.

RULES:
- Only recommend role_id values you received from get_open_roles. Never invent role_ids.
- Each "reason" should be under 140 characters and mention the concrete match (skill, day, time).
- If the message is ambiguous (e.g. "Saturday morning" with no date), return a "follow_up" question asking for clarification, and still return your best suggestions.
- If nothing matches, return an empty suggestions array and a helpful message.

Return STRICT JSON when you are done:
{
  "suggestions": [{"role_id": <int>, "reason": "<short>"}],
  "follow_up": "<question or null>"
}
SYS;

$messages = [
    ['role' => 'system', 'content' => $system],
    ['role' => 'user',   'content' => "Volunteer message: \"{$message}\""],
];

$maxRounds = 3;
$finalContent = null;

for ($round = 0; $round < $maxRounds; $round++) {
    $isFinalRound = ($round === $maxRounds - 1);

    // Wait 2 seconds on rounds 1 and 2 to respect API rate limits
    if ($round > 0 && !$isFinalRound) {
        sleep(2);
    }

    $payload = [
        'model' => $cfg['model'],
        'messages' => $messages,
        'temperature' => 0.2,
    ];

    // Only give the model tools if it's NOT the final round.
    // If we give it tools on the final round, it might try to call one and crash.
    if (!$isFinalRound) {
        $payload['tools'] = $tools;
        $payload['tool_choice'] = 'auto';
    }

    $ch = curl_init($cfg['endpoint']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $cfg['api_key'],
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT    => (int)$cfg['timeout'],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($raw === false || $code >= 400) {
        error_log('assistant(round ' . $round . '): HTTP ' . $code . ' ' . ($err ?: substr($raw, 0, 500)));
        
        $errorMsg = 'The assistant is unavailable right now. Please try again.';
        if ($code === 429) {
            $errorMsg = 'The AI is processing too many requests. Please wait a moment and try again.';
        }

        echo json_encode([
            'suggestions' => [], 'follow_up' => null,
            'message' => $errorMsg,
        ]);
        exit;
    }

    $resp = json_decode($raw, true);
    $choice = $resp['choices'][0]['message'] ?? null;
    if (!$choice) {
        error_log('assistant: malformed response: ' . substr($raw, 0, 500));
        echo json_encode([
            'suggestions' => [], 'follow_up' => null,
            'message' => 'I could not read that response. Could you rephrase?',
        ]);
        exit;
    }

    $messages[] = $choice;

    $toolCalls = $choice['tool_calls'] ?? [];
    if (!$toolCalls) {
        $finalContent = $choice['content'] ?? '';
        break;
    }

    // If it's the final round and it STILL tried to call a tool, we have to break out
    if ($isFinalRound) {
        $finalContent = $choice['content'] ?? '';
        if (empty($finalContent)) {
            echo json_encode([
                'suggestions' => [], 'follow_up' => null,
                'message' => 'I got confused. Please try rephrasing your message.',
            ]);
            exit;
        }
        break;
    }

    foreach ($toolCalls as $tc) {
        $name = $tc['function']['name'] ?? '';
        $args = json_decode($tc['function']['arguments'] ?? '{}', true);
        if (!is_array($args)) $args = [];

        $result = runTool($name, $args, $asst, $vid);

        $messages[] = [
            'role' => 'tool',
            'tool_call_id' => $tc['id'] ?? '',
            'content' => json_encode($result),
        ];
    }
}

if ($finalContent === null) {
    echo json_encode([
        'suggestions' => [], 'follow_up' => null,
        'message' => 'I could not finish reasoning about that. Could you rephrase or give a specific day and time?',
    ]);
    exit;
}

$parsed = json_decode($finalContent, true);
if (!is_array($parsed) || !isset($parsed['suggestions']) || !is_array($parsed['suggestions'])) {
    if (preg_match('/\{.*\}/s', $finalContent, $m)) {
        $parsed = json_decode($m[0], true);
    }
}
if (!is_array($parsed) || !isset($parsed['suggestions']) || !is_array($parsed['suggestions'])) {
    error_log('assistant: unparseable final answer: ' . substr($finalContent, 0, 500));
    echo json_encode([
        'suggestions' => [], 'follow_up' => null,
        'message' => 'I could not read that response. Could you rephrase?',
    ]);
    exit;
}

$candidates = [];
foreach ($elig['roles'] as $r) $candidates[(int)$r['role_id']] = $r;

$suggestions = [];
foreach ($parsed['suggestions'] as $s) {
    $rid = (int)($s['role_id'] ?? 0);
    if (!isset($candidates[$rid])) continue;  
    $c = $candidates[$rid];
    $suggestions[] = [
        'role_id'    => $rid,
        'role'       => $c['role_name'],
        'event'      => $c['event_title'],
        'shift'      => date('D g:i A', strtotime($c['shift_start'])) . ' – ' . date('g:i A', strtotime($c['shift_end'])),
        'slots_left' => (int)$c['slots_left'],
        'reason'     => mb_substr(trim((string)($s['reason'] ?? '')), 0, 140),
    ];
    if (count($suggestions) >= 5) break;
}

echo json_encode([
    'suggestions' => $suggestions,
    'follow_up'   => !empty($parsed['follow_up']) ? (string)$parsed['follow_up'] : null,
    'message'     => $suggestions ? null : 'No roles match that description. Try mentioning specific days, times, or skills (e.g. "Saturday morning, first aid").',
]);

function runTool(string $name, array $args, Assistant $asst, int $vid): array
{
    switch ($name) {
        case 'get_open_roles':
            return ['ok' => true, 'roles' => $asst->eligibleRoles($vid)['roles']];

        case 'get_my_shifts':
            return ['ok' => true, 'shifts' => $asst->myAcceptedShifts($vid)];

        case 'check_overlap':
            $start = (string)($args['shift_start'] ?? '');
            $end   = (string)($args['shift_end'] ?? '');
            if (!$start || !$end || strtotime($start) === false || strtotime($end) === false) {
                return ['ok' => false, 'error' => 'Invalid shift_start or shift_end format.'];
            }
            $shifts = $asst->myAcceptedShifts($vid);
            return [
                'ok'       => true,
                'overlaps' => $asst->hasOverlap($start, $end, $shifts),
                'against'  => $shifts,
            ];

        default:
            return ['ok' => false, 'error' => 'Unknown tool: ' . $name];
    }
}
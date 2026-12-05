<?php
require_once __DIR__ . '/../includes/helpers.php';

requireRole('volunteer');
header('Content-Type: application/json');


echo json_encode([
    'suggestions' => [
        [
            'role_id'   => 1,
            'role'      => 'First Aid',
            'event'     => 'Charity Fun Run',
            'shift'     => 'Sat 09:00–12:00',
            'slots_left'=> 2,
            'reason'    => 'First aid, 9–12, 2 slots left',
        ],
        [
            'role_id'   => 2,
            'role'      => 'Water Station',
            'event'     => 'Charity Fun Run',
            'shift'     => 'Sat 07:30–10:30',
            'slots_left'=> 1,
            'reason'    => 'Setup, 7:30–10:30, 1 slot left',
        ],
    ],
    'follow_up' => null,
    'message'   => null,
]);
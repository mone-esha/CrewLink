<?php
class Assistant
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listOpenRoles(int $volunteerId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id AS role_id, r.name AS role_name,
                    r.shift_start, r.shift_end, r.slots_needed,
                    e.id AS event_id, e.title AS event_title, e.location,
                    (SELECT COUNT(*) FROM applications a2
                     WHERE a2.role_id = r.id AND a2.status = 'accepted') AS accepted,
                    (SELECT COUNT(*) FROM applications a3
                     WHERE a3.role_id = r.id AND a3.volunteer_id = :vid1
                       AND a3.status IN ('pending','accepted')) AS mine
             FROM roles r
             JOIN events e ON e.id = r.event_id
             WHERE e.status = 'open'
               AND r.shift_end > NOW()
               AND (SELECT COUNT(*) FROM applications a2 WHERE a2.role_id = r.id AND a2.status = 'accepted') < r.slots_needed
               AND (SELECT COUNT(*) FROM applications a3 WHERE a3.role_id = r.id AND a3.volunteer_id = :vid2 AND a3.status IN ('pending','accepted')) = 0
             ORDER BY r.shift_start ASC"
        );
        
        // Bind both parameter names to the same value
        $stmt->execute([
            ':vid1' => $volunteerId,
            ':vid2' => $volunteerId
        ]);
        
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $r['slots_left'] = max(0, (int)$r['slots_needed'] - (int)$r['accepted']);
        }
        unset($r);
        return $rows;
    }

    public function myAcceptedShifts(int $volunteerId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.id AS role_id, r.name AS role_name,
                    r.shift_start, r.shift_end
             FROM applications a
             JOIN roles r ON r.id = a.role_id
             WHERE a.volunteer_id = :vid
               AND a.status = 'accepted'
             ORDER BY r.shift_start ASC"
        );
        $stmt->execute([':vid' => $volunteerId]);
        return $stmt->fetchAll();
    }

    public function hasOverlap(string $start, string $end, array $shifts): bool
    {
        foreach ($shifts as $s) {
            if ($start < $s['shift_end'] && $end > $s['shift_start']) {
                return true;
            }
        }
        return false;
    }

    public function noShowCount(int $volunteerId): int
    {
        $stmt = $this->pdo->prepare("SELECT no_show_count FROM users WHERE id = ?");
        $stmt->execute([$volunteerId]);
        return (int)$stmt->fetchColumn();
    }

    public function eligibleRoles(int $volunteerId): array
    {
        $noShows = $this->noShowCount($volunteerId);
        if ($noShows >= 3) {
            return [
                'blocked' => true,
                'reason'  => "Your account is blocked from applying because you have {$noShows} no-shows.",
                'roles'   => [],
            ];
        }

        $accepted = $this->myAcceptedShifts($volunteerId);
        $open = $this->listOpenRoles($volunteerId);

        $out = [];
        foreach ($open as $r) {
            if ($this->hasOverlap($r['shift_start'], $r['shift_end'], $accepted)) {
                continue;
            }
            $out[] = $r;
        }

        return ['blocked' => false, 'reason' => null, 'roles' => $out];
    }
    
    public function recentRequestCount(int $userId, int $windowMinutes = 60): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM ai_requests
             WHERE user_id = :uid
               AND created_at > NOW() - INTERVAL :mins MINUTE"
        );
        $stmt->bindValue(':uid',  $userId);
        $stmt->bindValue(':mins', $windowMinutes, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    public function recordRequest(int $userId): void
    {
        $stmt = $this->pdo->prepare("INSERT INTO ai_requests (user_id) VALUES (:uid)");
        $stmt->execute([':uid' => $userId]);
    }
}
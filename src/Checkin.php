<?php
class Checkin
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    
    public function findByApplication(int $applicationId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM checkins WHERE application_id = :id LIMIT 1");
        $stmt->execute([':id' => $applicationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    
    public function loadForVolunteer(int $applicationId, int $volunteerId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.id AS application_id, a.status AS application_status,
                    r.id AS role_id, r.name AS role_name,
                    r.shift_start, r.shift_end,
                    e.id AS event_id, e.title AS event_title,
                    c.id AS checkin_id, c.checked_in_at, c.checked_out_at, c.status AS checkin_status
             FROM applications a
             JOIN roles r ON r.id = a.role_id
             JOIN events e ON e.id = r.event_id
             LEFT JOIN checkins c ON c.application_id = a.id
             WHERE a.id = :id AND a.volunteer_id = :vid
             LIMIT 1"
        );
        $stmt->execute([':id' => $applicationId, ':vid' => $volunteerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    
    public function checkIn(int $applicationId, int $volunteerId): array
    {
        $row = $this->loadForVolunteer($applicationId, $volunteerId);
        if (!$row) {
            return ['ok' => false, 'error' => 'Application not found.'];
        }
        if ($row['application_status'] !== 'accepted') {
            return ['ok' => false, 'error' => 'Only accepted applications can check in.'];
        }

        $now = new DateTime();
        $start = new DateTime($row['shift_start']);
        $end = new DateTime($row['shift_end']);
        if ($now < $start) {
            return ['ok' => false, 'error' => 'The shift has not started yet.'];
        }
        if ($now > $end) {
            return ['ok' => false, 'error' => 'The shift has already ended.'];
        }

        if ($row['checkin_id']) {
            if (!empty($row['checked_in_at'])) {
                return ['ok' => false, 'error' => 'You have already checked in.'];
            }
        }

        try {
            if ($row['checkin_id']) {
                $stmt = $this->pdo->prepare(
                    "UPDATE checkins
                     SET checked_in_at = NOW(), status = 'present'
                     WHERE application_id = :aid"
                );
                $stmt->execute([':aid' => $applicationId]);
            } else {
                $stmt = $this->pdo->prepare(
                    "INSERT INTO checkins (application_id, checked_in_at, status)
                     VALUES (:aid, NOW(), 'present')"
                );
                $stmt->execute([':aid' => $applicationId]);
            }
            return ['ok' => true, 'error' => null];
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ['ok' => false, 'error' => 'You have already checked in.'];
            }
            error_log('checkIn(): ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Something went wrong, try again.'];
        }
    }

    
    public function checkOut(int $applicationId, int $volunteerId): array
    {
        $row = $this->loadForVolunteer($applicationId, $volunteerId);
        if (!$row) {
            return ['ok' => false, 'error' => 'Application not found.'];
        }
        if ($row['application_status'] !== 'accepted') {
            return ['ok' => false, 'error' => 'Only accepted applications can check out.'];
        }
        if (empty($row['checked_in_at'])) {
            return ['ok' => false, 'error' => 'You have not checked in yet.'];
        }
        if (!empty($row['checked_out_at'])) {
            return ['ok' => false, 'error' => 'You have already checked out.'];
        }

        $now = new DateTime();
        $start = new DateTime($row['shift_start']);
        $end = new DateTime($row['shift_end']);
        if ($now < $start) {
            return ['ok' => false, 'error' => 'The shift has not started yet.'];
        }
        if ($now > $end) {
            return ['ok' => false, 'error' => 'The shift has already ended.'];
        }

        $stmt = $this->pdo->prepare(
            "UPDATE checkins SET checked_out_at = NOW()
             WHERE application_id = :aid AND checked_out_at IS NULL"
        );
        $stmt->execute([':aid' => $applicationId]);
        if ($stmt->rowCount() !== 1) {
            return ['ok' => false, 'error' => 'Could not check out, try again.'];
        }
        return ['ok' => true, 'error' => null];
    }
    
public function attendanceForEvent(int $eventId): array
{
    $stmt = $this->pdo->prepare(
        "SELECT a.id AS application_id,
                r.id AS role_id, r.name AS role_name, r.shift_start, r.shift_end,
                u.id AS volunteer_id, u.name AS volunteer_name, u.email AS volunteer_email,
                c.checked_in_at, c.checked_out_at, c.status AS checkin_status
         FROM applications a
         JOIN roles r ON r.id = a.role_id
         JOIN users u ON u.id = a.volunteer_id
         LEFT JOIN checkins c ON c.application_id = a.id
         WHERE r.event_id = :eid AND a.status = 'accepted'
         ORDER BY r.shift_start ASC, r.name ASC, u.name ASC"
    );
    $stmt->execute([':eid' => $eventId]);
    $rows = $stmt->fetchAll();

    $now = new DateTime();
    foreach ($rows as &$r) {
        $start = new DateTime($r['shift_start']);
        $end   = new DateTime($r['shift_end']);

        if (!empty($r['checked_in_at'])) {
            $r['attendance'] = 'present';
        } elseif ($r['checkin_status'] === 'no_show') {
            $r['attendance'] = 'no_show';
        } elseif ($now > $end) {
            
            $r['attendance'] = 'absent';
        } else {
            $r['attendance'] = 'not_yet';
        }
    }
    unset($r);
    return $rows;
}

public function markNoShowsForEvent(int $eventId): array
{
    $stmt = $this->pdo->prepare(
        "SELECT a.id AS application_id, a.volunteer_id
         FROM applications a
         JOIN roles r ON r.id = a.role_id
         LEFT JOIN checkins c ON c.application_id = a.id
         WHERE r.event_id = :eid
           AND a.status = 'accepted'
           AND r.shift_end < NOW()
           AND c.id IS NULL"
    );
    $stmt->execute([':eid' => $eventId]);
    $candidates = $stmt->fetchAll();

    if (!$candidates) {
        return ['marked' => 0, 'error' => null];
    }

    $insertCheckin = $this->pdo->prepare(
        "INSERT INTO checkins (application_id, status)
         VALUES (:aid, 'no_show')"
    );
    $bumpUser = $this->pdo->prepare(
        "UPDATE users SET no_show_count = no_show_count + 1 WHERE id = :uid"
    );

    $marked = 0;
    $this->pdo->beginTransaction();
    try {
        foreach ($candidates as $c) {
            try {
                $insertCheckin->execute([':aid' => (int)$c['application_id']]);
                if ($insertCheckin->rowCount() === 1) {
                    $bumpUser->execute([':uid' => (int)$c['volunteer_id']]);
                    $marked++;
                }
            } catch (PDOException $rowEx) {
                
                if ($rowEx->getCode() !== '23000') throw $rowEx;
            }
        }
        $this->pdo->commit();
        return ['marked' => $marked, 'error' => null];
    } catch (Throwable $e) {
        if ($this->pdo->inTransaction()) $this->pdo->rollBack();
        error_log('markNoShowsForEvent(): ' . $e->getMessage());
        return ['marked' => 0, 'error' => 'Something went wrong, try again.'];
    }
}
}
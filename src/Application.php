<?php
class Application
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    
    public function apply(int $roleId, int $volunteerId): array
    {
    $stmt = $this->pdo->prepare(
        "SELECT r.id, r.slots_needed, r.shift_start, r.shift_end,
                e.id AS event_id, e.status AS event_status
         FROM roles r
         JOIN events e ON e.id = r.event_id
         WHERE r.id = :role_id LIMIT 1"
    );
    $stmt->execute([':role_id' => $roleId]);
    $role = $stmt->fetch();

    if (!$role) {
        return ['ok' => false, 'error' => 'Role not found.'];
    }
    if ($role['event_status'] !== 'open') {
        return ['ok' => false, 'error' => 'This event is not open for applications.'];
    }
    $noShows = $this->noShowCount($volunteerId);
    if ($noShows >= 3) {
        return ['ok' => false, 'error' =>
            "Applying is blocked: you have {$noShows} no-shows. Please contact an organizer."];
    }

    if ($this->findByRoleAndVolunteer($roleId, $volunteerId)) {
        return ['ok' => false, 'error' => 'You have already applied to this role.'];
    }

    if ($this->hasAcceptedOverlap($volunteerId, $role['shift_start'], $role['shift_end'])) {
        return ['ok' => false, 'error' => 'This shift overlaps one of your accepted shifts.'];
    }

    $accepted = $this->acceptedCount($roleId);
    if ($accepted >= (int)$role['slots_needed']) {
        return ['ok' => false, 'error' => 'This role is full.'];
    }

    try {
        $stmt = $this->pdo->prepare(
            "INSERT INTO applications (role_id, volunteer_id, status)
             VALUES (:role_id, :volunteer_id, 'pending')"
        );
        $stmt->execute([':role_id' => $roleId, ':volunteer_id' => $volunteerId]);
        return ['ok' => true, 'error' => null, 'application_id' => (int)$this->pdo->lastInsertId()];
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'error' => 'You have already applied to this role.'];
        }
        error_log('apply(): ' . $e->getMessage());
        return ['ok' => false, 'error' => 'Something went wrong, try again.'];
    }
    }

    public function findByRoleAndVolunteer(int $roleId, int $volunteerId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM applications WHERE role_id = :role_id AND volunteer_id = :volunteer_id LIMIT 1"
        );
        $stmt->execute([':role_id' => $roleId, ':volunteer_id' => $volunteerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function acceptedCount(int $roleId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM applications WHERE role_id = ? AND status = 'accepted'"
        );
        $stmt->execute([$roleId]);
        return (int)$stmt->fetchColumn();
    }

    public function listByVolunteer(int $volunteerId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, r.name AS role_name, r.shift_start, r.shift_end,
                    e.id AS event_id, e.title AS event_title, e.location AS event_location
             FROM applications a
             JOIN roles r ON r.id = a.role_id
             JOIN events e ON e.id = r.event_id
             WHERE a.volunteer_id = :vid
             ORDER BY r.shift_start ASC, a.id ASC"
        );
        $stmt->execute([':vid' => $volunteerId]);
        return $stmt->fetchAll();
    }

    
    public function cancel(int $applicationId, int $volunteerId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE applications SET status = 'cancelled'
             WHERE id = :id AND volunteer_id = :vid AND status = 'pending'"
        );
        return $stmt->execute([':id' => $applicationId, ':vid' => $volunteerId])
            && $stmt->rowCount() === 1;
    }
    
    private function hasAcceptedOverlap(int $volunteerId, string $newStart, string $newEnd): bool
    {
        $stmt = $this->pdo->prepare(
        "SELECT 1
         FROM applications a
         JOIN roles r ON r.id = a.role_id
         WHERE a.volunteer_id = :vid
           AND a.status = 'accepted'
           AND r.shift_start < :new_end
           AND r.shift_end   > :new_start
         LIMIT 1"
        );
        $stmt->execute([
        ':vid'       => $volunteerId,
        ':new_end'   => $newEnd,
        ':new_start' => $newStart,
        ]);
        return (bool)$stmt->fetchColumn();
    }
    public function noShowCount(int $volunteerId): int
    {
        $stmt = $this->pdo->prepare("SELECT no_show_count FROM users WHERE id = ?");
        $stmt->execute([$volunteerId]);
        return (int)$stmt->fetchColumn();
    }
}
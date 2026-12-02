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

        $existing = $this->findByRoleAndVolunteer($roleId, $volunteerId);

        // pending or accepted → already applied, block
        if ($existing && in_array($existing['status'], ['pending', 'accepted'], true)) {
            return ['ok' => false, 'error' => 'You have already applied to this role.'];
        }

        if ($this->hasAcceptedOverlap($volunteerId, $role['shift_start'], $role['shift_end'])) {
            return ['ok' => false, 'error' => 'This shift overlaps one of your accepted shifts.'];
        }

        $accepted = $this->acceptedCount($roleId);
        if ($accepted >= (int)$role['slots_needed']) {
            return ['ok' => false, 'error' => 'This role is full.'];
        }

        // cancelled or rejected → reuse the row, back to pending
        if ($existing) {
            try {
                $stmt = $this->pdo->prepare(
                    "UPDATE applications
                     SET status = 'pending', applied_at = NOW()
                     WHERE id = :id AND status IN ('cancelled','rejected')"
                );
                $stmt->execute([':id' => $existing['id']]);
                if ($stmt->rowCount() === 1) {
                    return ['ok' => true, 'error' => null, 'application_id' => (int)$existing['id']];
                }
                return ['ok' => false, 'error' => 'Could not re-apply, try again.'];
            } catch (PDOException $e) {
                error_log('apply() re-apply: ' . $e->getMessage());
                return ['ok' => false, 'error' => 'Something went wrong, try again.'];
            }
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

    public function listByRole(int $roleId, ?string $statusFilter = null, int $limit = 10, int $offset = 0): array
    {
        $where = ["a.role_id = :role_id"];
        $params = [':role_id' => $roleId];

        if ($statusFilter !== null) {
            $where[] = "a.status = :status";
            $params[':status'] = $statusFilter;
        }
        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM applications a $whereSql");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT a.id, a.status, a.applied_at,
                    u.id AS volunteer_id, u.name AS volunteer_name, u.email AS volunteer_email,
                    u.no_show_count
             FROM applications a
             JOIN users u ON u.id = a.volunteer_id
             $whereSql
             ORDER BY a.applied_at ASC, a.id ASC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function decide(int $applicationId, string $decision): array
    {
        if (!in_array($decision, ['accept', 'reject'], true)) {
            return ['ok' => false, 'error' => 'Invalid decision.'];
        }

        if ($decision === 'reject') {
            $stmt = $this->pdo->prepare(
                "UPDATE applications SET status = 'rejected'
                 WHERE id = :id AND status = 'pending'"
            );
            $stmt->execute([':id' => $applicationId]);
            if ($stmt->rowCount() !== 1) {
                return ['ok' => false, 'error' => 'Only pending applications can be decided.'];
            }
            return ['ok' => true, 'error' => null, 'status' => 'rejected'];
        }

        try {
            $this->pdo->beginTransaction();

            $stmt = $this->pdo->prepare(
                "SELECT r.id, r.slots_needed, r.shift_start, r.shift_end,
                        e.status AS event_status
                 FROM roles r
                 JOIN events e ON e.id = r.event_id
                 WHERE r.id = (SELECT role_id FROM applications WHERE id = :app_id)
                 FOR UPDATE"
            );
            $stmt->execute([':app_id' => $applicationId]);
            $role = $stmt->fetch();

            if (!$role) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Application or role not found.'];
            }
            if ($role['event_status'] !== 'open') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'This event is not open.'];
            }

            $stmt = $this->pdo->prepare(
                "SELECT id, volunteer_id, status FROM applications WHERE id = :id LIMIT 1"
            );
            $stmt->execute([':id' => $applicationId]);
            $app = $stmt->fetch();

            if (!$app) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Application not found.'];
            }
            if ($app['status'] !== 'pending') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Only pending applications can be decided.'];
            }

            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM applications WHERE role_id = ? AND status = 'accepted'"
            );
            $stmt->execute([(int)$role['id']]);
            $accepted = (int)$stmt->fetchColumn();

            if ($accepted >= (int)$role['slots_needed']) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'This role is full.'];
            }

            $stmt = $this->pdo->prepare(
                "SELECT 1
                 FROM applications a
                 JOIN roles r ON r.id = a.role_id
                 WHERE a.volunteer_id = :vid
                   AND a.status = 'accepted'
                   AND a.id <> :app_id
                   AND r.shift_start < :new_end
                   AND r.shift_end   > :new_start
                 LIMIT 1"
            );
            $stmt->execute([
                ':vid'       => (int)$app['volunteer_id'],
                ':app_id'    => $applicationId,
                ':new_start' => $role['shift_start'],
                ':new_end'   => $role['shift_end'],
            ]);
            if ($stmt->fetchColumn()) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'This volunteer now has an overlapping accepted shift.'];
            }

            $stmt = $this->pdo->prepare(
                "UPDATE applications SET status = 'accepted' WHERE id = :id AND status = 'pending'"
            );
            $stmt->execute([':id' => $applicationId]);
            if ($stmt->rowCount() !== 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Application was already decided.'];
            }

            $this->pdo->commit();
            return ['ok' => true, 'error' => null, 'status' => 'accepted'];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            error_log('decide(accept): ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Something went wrong, try again.'];
        }
    }
}
<?php
class Role
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(int $eventId, string $name, int $slotsNeeded,
                           string $shiftStart, string $shiftEnd): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO roles (event_id, name, slots_needed, shift_start, shift_end)
             VALUES (:event_id, :name, :slots, :start, :end)"
        );
        $stmt->execute([
            ':event_id' => $eventId,
            ':name'     => $name,
            ':slots'    => $slotsNeeded,
            ':start'    => $shiftStart,
            ':end'      => $shiftEnd,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM roles WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function update(int $id, array $fields): bool
    {
        $allowed = ['name', 'slots_needed', 'shift_start', 'shift_end'];
        $set = [];
        $params = [':id' => $id];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $set[] = "$col = :$col";
                $params[":$col"] = $fields[$col];
            }
        }
        if (!$set) return false;
        $stmt = $this->pdo->prepare("UPDATE roles SET " . implode(', ', $set) . " WHERE id = :id");
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM roles WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    
    public function listByEvent(int $eventId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT r.*,
                    (SELECT COUNT(*) FROM applications a
                     WHERE a.role_id = r.id AND a.status = 'accepted') AS accepted
             FROM roles r
             WHERE r.event_id = :event_id
             ORDER BY r.shift_start ASC, r.id ASC"
        );
        $stmt->execute([':event_id' => $eventId]);
        return $stmt->fetchAll();
    }

    public function acceptedCount(int $roleId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM applications WHERE role_id = ? AND status = 'accepted'"
        );
        $stmt->execute([$roleId]);
        return (int)$stmt->fetchColumn();
    }
}
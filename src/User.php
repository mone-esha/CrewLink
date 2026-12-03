<?php
class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    
    public function create(string $name, string $email, string $passwordHash, string $role = 'volunteer'): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)"
        );
        $stmt->execute([
            ':name'          => $name,
            ':email'         => $email,
            ':password_hash' => $passwordHash,
            ':role'          => $role,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
    
    public function listAll(?string $roleFilter = null, int $limit = 20, int $offset = 0): array
    {
    $where = '';
    $params = [];
    if ($roleFilter !== null && in_array($roleFilter, ['admin','organizer','volunteer'], true)) {
        $where = 'WHERE role = :role';
        $params[':role'] = $roleFilter;
    }

    $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users $where");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $stmt = $this->pdo->prepare(
        "SELECT id, name, email, role, no_show_count, created_at
         FROM users $where
         ORDER BY id ASC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function find(int $id): ?array
    {
    $stmt = $this->pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
    }


    public function setRole(int $id, string $role): bool
    {
    if (!in_array($role, ['admin','organizer','volunteer'], true)) return false;
    $stmt = $this->pdo->prepare("UPDATE users SET role = :r WHERE id = :id");
    return $stmt->execute([':r' => $role, ':id' => $id]) && $stmt->rowCount() === 1;
    }

    public function delete(int $id): bool
    {
    $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = :id");
    return $stmt->execute([':id' => $id]) && $stmt->rowCount() === 1;
    }


    public function countByRole(string $role): int
    {
    $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
    $stmt->execute([$role]);
    return (int)$stmt->fetchColumn();
    }
}
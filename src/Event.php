<?php
class Event
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    
    public function create(int $organizerId, string $title, ?string $location,
                           string $eventDate, ?string $description, string $status = 'open'): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO events (organizer_id, title, location, event_date, description, status)
             VALUES (:organizer_id, :title, :location, :event_date, :description, :status)"
        );
        $stmt->execute([
            ':organizer_id' => $organizerId,
            ':title'        => $title,
            ':location'     => $location,
            ':event_date'   => $eventDate,
            ':description'  => $description,
            ':status'       => $status,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    
    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM events WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    
    public function update(int $id, array $fields): bool
    {
        $allowed = ['title', 'location', 'event_date', 'description', 'status'];
        $set = [];
        $params = [':id' => $id];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $fields)) {
                $set[] = "$col = :$col";
                $params[":$col"] = $fields[$col];
            }
        }
        if (!$set) return false;
        $sql = "UPDATE events SET " . implode(', ', $set) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM events WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    
    public function list(array $filters = [], int $limit = 10, int $offset = 0): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['title'])) {
            $where[] = "title LIKE :title";
            $params[':title'] = '%' . $filters['title'] . '%';
        }
        if (!empty($filters['location'])) {
            $where[] = "location LIKE :location";
            $params[':location'] = '%' . $filters['location'] . '%';
        }
        if (!empty($filters['date_from'])) {
            $where[] = "event_date >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "event_date <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }
        if (!empty($filters['organizer_id'])) {
            $where[] = "organizer_id = :organizer_id";
            $params[':organizer_id'] = (int)$filters['organizer_id'];
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM events $whereSql");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

       
        $sql = "SELECT * FROM events $whereSql ORDER BY event_date ASC LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit',  $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }
}
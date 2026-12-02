<?php
class Announcement
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(int $eventId, int $authorId, string $audience, ?int $roleId,
                           string $title, string $body): array
    {
        if (!in_array($audience, ['crew', 'role'], true)) {
            return ['ok' => false, 'error' => 'Invalid audience.'];
        }
        if ($title === '') {
            return ['ok' => false, 'error' => "Title can't be empty."];
        }
        if ($body === '') {
            return ['ok' => false, 'error' => "Body can't be empty."];
        }
        if ($audience === 'role' && !$roleId) {
            return ['ok' => false, 'error' => 'Select a role for a role-specific announcement.'];
        }
        if ($audience === 'crew') {
            $roleId = null;
        }

        if ($audience === 'role') {
            $stmt = $this->pdo->prepare("SELECT 1 FROM roles WHERE id = :rid AND event_id = :eid LIMIT 1");
            $stmt->execute([':rid' => $roleId, ':eid' => $eventId]);
            if (!$stmt->fetchColumn()) {
                return ['ok' => false, 'error' => 'That role is not part of this event.'];
            }
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO announcements (event_id, author_id, role_id, title, body, audience)
             VALUES (:eid, :aid, :rid, :title, :body, :audience)"
        );
        try {
            $stmt->execute([
                ':eid'      => $eventId,
                ':aid'      => $authorId,
                ':rid'      => $roleId,
                ':title'    => $title,
                ':body'     => $body,
                ':audience' => $audience,
            ]);
            return ['ok' => true, 'error' => null, 'id' => (int)$this->pdo->lastInsertId()];
        } catch (PDOException $e) {
            error_log('Announcement::create(): ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Something went wrong, try again.'];
        }
    }

    public function listByEvent(int $eventId, int $limit = 10, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM announcements WHERE event_id = :eid");
        $stmt->execute([':eid' => $eventId]);
        $total = (int)$stmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.name AS author_name, r.name AS role_name
             FROM announcements a
             JOIN users u ON u.id = a.author_id
             LEFT JOIN roles r ON r.id = a.role_id
             WHERE a.event_id = :eid
             ORDER BY a.is_pinned DESC, a.created_at DESC, a.id DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':eid', $eventId);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function listForViewer(int $eventId, int $viewerId, string $viewerRole,
                              int $limit = 10, int $offset = 0): array
    {
        if (in_array($viewerRole, ['admin', 'organizer'], true)) {
            return $this->listByEvent($eventId, $limit, $offset);
        }

        $whereSql = "
            a.event_id = :eid
            AND (
                a.audience = 'crew'
                OR (
                    a.audience = 'role'
                    AND a.role_id IN (
                        SELECT app.role_id
                        FROM applications app
                        JOIN roles rr ON rr.id = app.role_id
                        WHERE app.volunteer_id = :vid
                          AND app.status = 'accepted'
                          AND rr.event_id = :eid_role
                    )
                )
            )
        ";

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM announcements a WHERE $whereSql");
        $countStmt->execute([
            ':eid'      => $eventId,
            ':vid'      => $viewerId,
            ':eid_role' => $eventId,
        ]);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.name AS author_name, r.name AS role_name
             FROM announcements a
             JOIN users u ON u.id = a.author_id
             LEFT JOIN roles r ON r.id = a.role_id
             WHERE $whereSql
             ORDER BY a.is_pinned DESC, a.created_at DESC, a.id DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':eid',      $eventId);
        $stmt->bindValue(':vid',      $viewerId);
        $stmt->bindValue(':eid_role', $eventId);
        $stmt->bindValue(':limit',    $limit,  PDO::PARAM_INT);
        $stmt->bindValue(':offset',   $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findVisible(int $announcementId, int $viewerId, string $viewerRole): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT a.*, u.name AS author_name, r.name AS role_name,
                    e.id AS event_id, e.organizer_id, e.title AS event_title
             FROM announcements a
             JOIN events e ON e.id = a.event_id
             JOIN users u ON u.id = a.author_id
             LEFT JOIN roles r ON r.id = a.role_id
             WHERE a.id = :id LIMIT 1"
        );
        $stmt->execute([':id' => $announcementId]);
        $row = $stmt->fetch();
        if (!$row) return null;

        if (in_array($viewerRole, ['admin', 'organizer'], true)) {
            return $row;
        }

        if ($row['audience'] === 'crew') {
            return $row;
        }
        $stmt = $this->pdo->prepare(
            "SELECT 1 FROM applications
             WHERE role_id = :rid AND volunteer_id = :vid AND status = 'accepted'
             LIMIT 1"
        );
        $stmt->execute([':rid' => (int)$row['role_id'], ':vid' => $viewerId]);
        return $stmt->fetchColumn() ? $row : null;
    }
    
    public function togglePin(int $announcementId): array
    {
    $stmt = $this->pdo->prepare("SELECT is_pinned FROM announcements WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $announcementId]);
    $row = $stmt->fetch();
    if (!$row) return ['ok' => false, 'error' => 'Announcement not found.'];

    $new = $row['is_pinned'] ? 0 : 1;
    $stmt = $this->pdo->prepare("UPDATE announcements SET is_pinned = :p WHERE id = :id");
    $stmt->execute([':p' => $new, ':id' => $announcementId]);
    return ['ok' => true, 'error' => null, 'is_pinned' => (bool)$new];
    }


    public function update(int $announcementId, string $title, string $body): array
    {
    if ($title === '') return ['ok' => false, 'error' => "Title can't be empty."];
    if ($body === '')  return ['ok' => false, 'error' => "Body can't be empty."];
    $stmt = $this->pdo->prepare(
        "UPDATE announcements SET title = :t, body = :b WHERE id = :id"
    );
    $stmt->execute([':t' => $title, ':b' => $body, ':id' => $announcementId]);
    return ['ok' => true, 'error' => null];
    }


    public function delete(int $announcementId): bool
    {
    $stmt = $this->pdo->prepare("DELETE FROM announcements WHERE id = :id");
    return $stmt->execute([':id' => $announcementId]) && $stmt->rowCount() === 1;
    }


    public function find(int $announcementId): ?array
    {
    $stmt = $this->pdo->prepare(
        "SELECT a.*, e.organizer_id, e.title AS event_title
         FROM announcements a
         JOIN events e ON e.id = a.event_id
         WHERE a.id = :id LIMIT 1"
    );
    $stmt->execute([':id' => $announcementId]);
    $row = $stmt->fetch();
    return $row ?: null;
    }
}
<?php
class Stats
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function totalUsers(): int
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }

    public function usersByRole(): array
    {
        $rows = $this->pdo->query(
            "SELECT role, COUNT(*) AS n FROM users GROUP BY role"
        )->fetchAll();
        $out = ['admin' => 0, 'organizer' => 0, 'volunteer' => 0];
        foreach ($rows as $r) $out[$r['role']] = (int)$r['n'];
        return $out;
    }

    public function totalEvents(): int
    {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
    }

    public function upcomingEvents(): int
    {
        return (int)$this->pdo->query(
            "SELECT COUNT(*) FROM events WHERE event_date >= NOW()"
        )->fetchColumn();
    }

    
    public function roleFillRate(): array
    {
        $row = $this->pdo->query(
            "SELECT
                COALESCE(SUM(r.slots_needed), 0) AS slots,
                COALESCE((
                    SELECT COUNT(*) FROM applications a WHERE a.status = 'accepted'
                ), 0) AS accepted
             FROM roles r"
        )->fetch();
        $slots = (int)$row['slots'];
        $accepted = (int)$row['accepted'];
        return [
            'accepted' => $accepted,
            'slots'    => $slots,
            'rate'     => $slots > 0 ? $accepted / $slots : 0.0,
        ];
    }

    
    public function attendanceRate(): array
    {
        $accepted = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM applications WHERE status = 'accepted'"
        )->fetchColumn();

        $present = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM checkins WHERE status = 'present'"
        )->fetchColumn();

        $noShow = (int)$this->pdo->query(
            "SELECT COUNT(*) FROM checkins WHERE status = 'no_show'"
        )->fetchColumn();

        return [
            'accepted' => $accepted,
            'present'  => $present,
            'no_show'  => $noShow,
            'attendance_rate' => $accepted > 0 ? $present / $accepted : 0.0,
            'no_show_rate'    => $accepted > 0 ? $noShow / $accepted : 0.0,
        ];
    }
}
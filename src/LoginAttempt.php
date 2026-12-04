<?php
class LoginAttempt
{
    private PDO $pdo;

    
    public const MAX_ATTEMPTS = 5;

    
    public const LOCKOUT_MINUTES = 15;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    
    public function isLocked(string $email): array
    {
        
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) AS n, MAX(attempted_at) AS last
             FROM login_attempts
             WHERE email = :email
               AND success = 0
               AND attempted_at > NOW() - INTERVAL :mins MINUTE"
        );
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':mins',  self::LOCKOUT_MINUTES, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if ((int)$row['n'] < self::MAX_ATTEMPTS) {
            return ['locked' => false, 'retry_after_seconds' => 0];
        }

        
        $stmt = $this->pdo->prepare(
            "SELECT TIMESTAMPDIFF(SECOND, NOW(),
                    MIN(attempted_at) + INTERVAL :mins MINUTE) AS secs
             FROM login_attempts
             WHERE email = :email
               AND success = 0
               AND attempted_at > NOW() - INTERVAL :mins2 MINUTE"
        );
        $stmt->bindValue(':email', $email);
        $stmt->bindValue(':mins',  self::LOCKOUT_MINUTES, PDO::PARAM_INT);
        $stmt->bindValue(':mins2', self::LOCKOUT_MINUTES, PDO::PARAM_INT);
        $stmt->execute();
        $secs = (int)$stmt->fetchColumn();

        return [
            'locked'              => true,
            'retry_after_seconds' => max(0, $secs),
        ];
    }

    public function recordFailure(string $email, ?string $ip): void
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO login_attempts (email, ip, success) VALUES (:email, :ip, 0)"
        );
        $stmt->execute([':email' => $email, ':ip' => $ip]);
    }

    public function clear(string $email): void
    {
        
        $stmt = $this->pdo->prepare(
            "DELETE FROM login_attempts WHERE email = :email AND success = 0"
        );
        $stmt->execute([':email' => $email]);
    }

    
    public function pruneOlderThanDays(int $days = 1): void
    {
        $stmt = $this->pdo->prepare(
            "DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL :days DAY"
        );
        $stmt->bindValue(':days', $days, PDO::PARAM_INT);
        $stmt->execute();
    }
}
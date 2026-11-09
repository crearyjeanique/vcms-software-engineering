<?php

class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByUsername(string $username): ?array
    {
        $sql = "SELECT * FROM users WHERE username = :username LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function findById(int $userId): ?array
    {
        $sql = "SELECT * FROM users WHERE user_id = :user_id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function getAge(string $dateOfBirth): int
    {
        $dob = new DateTime($dateOfBirth);
        $today = new DateTime();
        return $dob > $today ? -1 : $today->diff($dob)->y;
    }

    public function countActiveRentals(int $userId): int
    {
        $sql = "SELECT COUNT(*) FROM rentals
                WHERE member_id = :member_id AND status IN ('RENTED','OVERDUE')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':member_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }
}

?>

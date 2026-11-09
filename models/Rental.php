<?php

class Rental
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(int $memberId, int $copyId, int $staffId, string $checkoutDate, string $dueDate): int
    {
        $sql = "INSERT INTO rentals
                    (member_id, copy_id, staff_id, checkout_date, due_date, return_date, status)
                VALUES
                    (:member_id, :copy_id, :staff_id, :checkout_date, :due_date, :return_date, 'RENTED')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':member_id'     => $memberId,
            ':copy_id'       => $copyId,
            ':staff_id'      => $staffId,
            ':checkout_date' => $checkoutDate,
            ':due_date'      => $dueDate,
            ':return_date'   => null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findById(int $rentalId): ?array
    {
        $sql = "SELECT * FROM rentals WHERE rental_id = :rental_id LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':rental_id' => $rentalId]);
        $rental = $stmt->fetch();
        return $rental ?: null;
    }

    public function findActiveForCopy(int $copyId): ?array
    {
        $sql = "SELECT * FROM rentals
                WHERE copy_id = :copy_id AND status IN ('RENTED','OVERDUE')
                ORDER BY rental_id DESC
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':copy_id' => $copyId]);
        $rental = $stmt->fetch();
        return $rental ?: null;
    }

    public function markReturned(int $rentalId, string $returnDate): bool
    {
        $sql = "UPDATE rentals
                SET return_date = :return_date, status = 'RETURNED'
                WHERE rental_id = :rental_id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':return_date' => $returnDate,
            ':rental_id'   => $rentalId,
        ]);
    }
}

?>

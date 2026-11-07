<?php

class Fee
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function save(int $rentalId, float $amount, string $type, string $date): int
    {
        $sql = "INSERT INTO fees (rental_id, amount, type, date)
                VALUES (:rental_id, :amount, :type, :date)";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':rental_id' => $rentalId,
            ':amount'    => $amount,
            ':type'      => $type,
            ':date'      => $date,
        ]);
        return (int) $this->pdo->lastInsertId();
    }
}

?>

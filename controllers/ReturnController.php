<?php

require_once __DIR__ . '/../config/config/db.php';
require_once __DIR__ . '/../models/VideoCopy.php';
require_once __DIR__ . '/../models/Rental.php';
require_once __DIR__ . '/../models/Fee.php';

class ReturnController
{
    private const LATE_FEE_PER_DAY = 1.50;
    private const DAMAGE_CHARGE    = 25.00;

    private PDO $pdo;
    private VideoCopy $copies;
    private Rental $rentals;
    private Fee $fees;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->copies  = new VideoCopy($pdo);
        $this->rentals = new Rental($pdo);
        $this->fees    = new Fee($pdo);
    }

    public function processReturn(int $rentalId, string $condition): array
    {
        $rental = $this->rentals->findById($rentalId);
        if ($rental === null) {
            return ['success' => false, 'message' => 'Rental not found.', 'fees' => []];
        }

        if ($rental['status'] !== 'RENTED') {
            return ['success' => false, 'message' => 'That rental has already been returned.', 'fees' => []];
        }

        $condition = strtoupper($condition);
        if (!in_array($condition, ['EXCELLENT', 'GOOD', 'DAMAGED'], true)) {
            return ['success' => false, 'message' => 'Invalid condition value.', 'fees' => []];
        }

        $returnDate = date('Y-m-d');
        $dueDate    = $rental['due_date'];

        // Late fee: $1.50 per day past the due date
        $daysLate = 0;
        if (strtotime($returnDate) > strtotime($dueDate)) {
            $daysLate = (int) floor(
                (strtotime($returnDate) - strtotime($dueDate)) / 86400
            );
        }
        $lateFee = $daysLate * self::LATE_FEE_PER_DAY;

        // Damage charge: flat $25.00
        $damageCharge = ($condition === 'DAMAGED') ? self::DAMAGE_CHARGE : 0.00;

        $total = $lateFee + $damageCharge;

        try {
            $this->pdo->beginTransaction();

            $this->rentals->markReturned($rentalId, $returnDate);
            $this->copies->setAvailability((int) $rental['copy_id'], true);
            $this->copies->updateCondition((int) $rental['copy_id'], $condition);

            $charged = [];
            if ($lateFee > 0) {
                $this->fees->save($rentalId, $lateFee, 'LATE_FEE', $returnDate);
                $charged[] = "Late fee (\${$daysLate} days): \$" . number_format($lateFee, 2);
            }
            if ($damageCharge > 0) {
                $this->fees->save($rentalId, $damageCharge, 'DAMAGE_PENALTY', $returnDate);
                $charged[] = 'Damage charge: $' . number_format($damageCharge, 2);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log($e->getMessage());
            return ['success' => false, 'message' => 'Return failed. Please try again.', 'fees' => []];
        }

        $message = ($total > 0)
            ? 'Returned. Total charges: $' . number_format($total, 2)
            : 'Returned on time, no charges.';

        return [
            'success'    => true,
            'message'    => $message,
            'daysLate'   => $daysLate,
            'lateFee'    => $lateFee,
            'damageFee'  => $damageCharge,
            'total'      => $total,
            'breakdown'  => $charged,
        ];
    }
}

?>

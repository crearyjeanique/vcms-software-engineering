<?php

require_once __DIR__ . '/../config/config/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/VideoCopy.php';
require_once __DIR__ . '/../models/Rental.php';

class CheckoutController
{
    private PDO $pdo;
    private User $users;
    private VideoCopy $copies;
    private Rental $rentals;

    public function __construct(PDO $pdo)
    {
        $this->pdo     = $pdo;
        $this->users   = new User($pdo);
        $this->copies  = new VideoCopy($pdo);
        $this->rentals = new Rental($pdo);
    }

    public function checkout(int $memberId, int $copyId, int $staffId): array
    {
        $member = $this->users->findById($memberId);
        if ($member === null) {
            return ['success' => false, 'message' => 'Member not found.'];
        }

        $staff = $this->users->findById($staffId);
        if ($staff === null) {
            return ['success' => false, 'message' => 'Staff member not found.'];
        }

        $copy = $this->copies->findWithVideo($copyId);
        if ($copy === null) {
            return ['success' => false, 'message' => 'Copy not found.'];
        }

        // REQ-RULE: anti-self-processing
        if ($memberId === $staffId) {
            return ['success' => false, 'message' => 'A staff member cannot process their own checkout.'];
        }

        // REQ-RULE: borrowing privileges (checked before availability)
        $limit = $this->borrowingLimit($member['role']);
        if ($limit === 0) {
            return ['success' => false, 'message' => 'This account has no borrowing privileges.'];
        }

        // REQ-RULE: copy must be on the shelf
        if ((int) $copy['is_available'] !== 1) {
            return ['success' => false, 'message' => 'That copy is already checked out.'];
        }

        // REQ-RULE: age verification
        $age = $this->users->getAge($member['date_of_birth']);
        if ($age < (int) $copy['min_age']) {
            return [
                'success' => false,
                'message' => "Age verification failed: {$copy['certificate']} requires {$copy['min_age']}+, member is {$age}.",
            ];
        }

        // REQ-RULE: borrowing limits
        $active = $this->users->countActiveRentals($memberId);
        if ($active >= $limit) {
            return [
                'success' => false,
                'message' => "Borrowing limit reached ({$active}/{$limit}).",
            ];
        }

        // All rules passed — write in a transaction
        $checkoutDate = date('Y-m-d');
        $dueDate      = date('Y-m-d', strtotime($checkoutDate . ' +7 days'));

        try {
            $this->pdo->beginTransaction();

            $rentalId = $this->rentals->create(
                $memberId, $copyId, $staffId, $checkoutDate, $dueDate
            );
            $this->copies->setAvailability($copyId, false);

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            error_log($e->getMessage());
            return ['success' => false, 'message' => 'Checkout failed. Please try again.'];
        }

        return [
            'success'  => true,
            'message'  => "Checked out \"{$copy['title']}\". Due {$dueDate}.",
            'rentalId' => $rentalId,
            'dueDate'  => $dueDate,
            'rate'     => $copy['daily_rate'],
        ];
    }

    private function borrowingLimit(string $role): int
    {
        return match ($role) {
            'Club Member'          => 5,
            'Staff Personal'       => 10,
            'Staff On-Duty'        => 0,
            'System Administrator' => 0,
            default                => 0,
        };
    }
}

?>

<?php

class VideoCopy
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findWithVideo(int $copyId): ?array
    {
        $sql = "SELECT c.copy_id, c.video_id, c.is_available, c.`condition`,
                       v.title, v.certificate, v.min_age, v.price_band, v.daily_rate
                FROM video_copies c
                JOIN videos v ON v.video_id = c.video_id
                WHERE c.copy_id = :copy_id
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':copy_id' => $copyId]);
        $copy = $stmt->fetch();
        return $copy ?: null;
    }

    public function setAvailability(int $copyId, bool $available): bool
    {
        $sql = "UPDATE video_copies SET is_available = :is_available
                WHERE copy_id = :copy_id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':is_available' => $available ? 1 : 0,
            ':copy_id'      => $copyId,
        ]);
    }

    public function updateCondition(int $copyId, string $condition): bool
    {
        $sql = "UPDATE video_copies SET `condition` = :condition
                WHERE copy_id = :copy_id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':condition' => $condition,
            ':copy_id'   => $copyId,
        ]);
    }
}

?>

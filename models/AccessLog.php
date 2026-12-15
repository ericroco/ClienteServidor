<?php

require_once __DIR__ . '/../config/database.php';

class AccessLog
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    public function inside(): array
    {
        $statement = $this->db->prepare(
            'SELECT v.id, v.member_id, v.checked_in_at, m.name AS member_name, m.email AS member_email
             FROM access_visits v
             JOIN members m ON m.id = v.member_id
             WHERE v.checked_out_at IS NULL
             ORDER BY v.checked_in_at, v.id'
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function isInside(int $memberId): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM access_visits WHERE member_id = :member_id AND checked_out_at IS NULL'
        );
        $statement->execute(['member_id' => $memberId]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function membershipValidUntil(int $memberId, string $today): ?string
    {
        $statement = $this->db->prepare(
            'SELECT MAX(p.payment_date + t.duration_days - 1)
             FROM payments p
             JOIN membership_types t ON t.id = p.membership_type_id
             WHERE p.member_id = :member_id AND p.payment_date <= CAST(:today AS DATE)'
        );
        $statement->execute(['member_id' => $memberId, 'today' => $today]);
        $validUntil = $statement->fetchColumn();

        return is_string($validUntil) ? $validUntil : null;
    }

    public function checkIn(int $memberId, string $checkedInAt): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO access_visits (member_id, checked_in_at)
             VALUES (:member_id, CAST(:checked_in_at AS TIMESTAMP))
             RETURNING id'
        );
        $statement->execute(['member_id' => $memberId, 'checked_in_at' => $checkedInAt]);

        return (int) $statement->fetchColumn();
    }

    public function checkOut(int $visitId, string $checkedOutAt): bool
    {
        $statement = $this->db->prepare(
            'UPDATE access_visits
             SET checked_out_at = GREATEST(CAST(:checked_out_at AS TIMESTAMP), checked_in_at)
             WHERE id = :id AND checked_out_at IS NULL'
        );
        $statement->execute(['id' => $visitId, 'checked_out_at' => $checkedOutAt]);

        return $statement->rowCount() === 1;
    }

    public function recordRejection(int $memberId, string $reason, string $attemptedAt): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO access_rejections (member_id, reason, attempted_at)
             VALUES (:member_id, :reason, CAST(:attempted_at AS TIMESTAMP))
             RETURNING id'
        );
        $statement->execute(['member_id' => $memberId, 'reason' => $reason, 'attempted_at' => $attemptedAt]);

        return (int) $statement->fetchColumn();
    }

    public function recentVisits(int $limit): array
    {
        $statement = $this->db->prepare(
            'SELECT v.id, v.checked_in_at, v.checked_out_at, m.name AS member_name, m.email AS member_email
             FROM access_visits v
             JOIN members m ON m.id = v.member_id
             ORDER BY v.checked_in_at DESC, v.id DESC
             LIMIT :limit'
        );
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recentRejections(int $limit): array
    {
        $statement = $this->db->prepare(
            'SELECT r.id, r.attempted_at, r.reason, m.name AS member_name, m.email AS member_email
             FROM access_rejections r
             JOIN members m ON m.id = r.member_id
             ORDER BY r.attempted_at DESC, r.id DESC
             LIMIT :limit'
        );
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}

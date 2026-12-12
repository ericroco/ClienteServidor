<?php

require_once __DIR__ . '/../config/database.php';

class LockerAssignment
{
    use LocksLockerRow;

    private const CONCURRENT_CHANGE_CODES = ['23505', '23503'];

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    public function getActive(): array
    {
        $statement = $this->db->prepare(
            'SELECT a.id, a.locker_id, a.member_id, a.assigned_on, a.expires_on, a.notes,
                    l.code AS locker_code, l.location AS locker_location,
                    m.name AS member_name, m.email AS member_email
             FROM locker_assignments a
             JOIN lockers l ON l.id = a.locker_id
             JOIN members m ON m.id = a.member_id
             WHERE a.released_on IS NULL
             ORDER BY l.code'
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getHistoryForLocker(int $lockerId): array
    {
        $statement = $this->db->prepare(
            'SELECT a.id, a.assigned_on, a.expires_on, a.released_on, a.notes,
                    m.name AS member_name, m.email AS member_email
             FROM locker_assignments a
             JOIN members m ON m.id = a.member_id
             WHERE a.locker_id = :locker_id
             ORDER BY a.assigned_on DESC, a.id DESC'
        );
        $statement->execute(['locker_id' => $lockerId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM locker_assignments WHERE id = :id');
        $statement->execute(['id' => $id]);
        $assignment = $statement->fetch(PDO::FETCH_ASSOC);

        return $assignment === false ? null : $assignment;
    }

    public function getAvailableLockers(): array
    {
        $statement = $this->db->prepare(
            "SELECT id, code, location, size, monthly_fee
             FROM locker_overview
             WHERE state = 'available'
             ORDER BY code"
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getEligibleMembers(): array
    {
        $statement = $this->db->prepare(
            "SELECT m.id, m.name, m.email
             FROM members m
             WHERE m.status = 'active'
               AND NOT EXISTS (
                   SELECT 1 FROM locker_assignments a
                   WHERE a.member_id = m.id AND a.released_on IS NULL
               )
             ORDER BY m.name"
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function memberHasActiveLocker(int $memberId): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM locker_assignments WHERE member_id = :member_id AND released_on IS NULL'
        );
        $statement->execute(['member_id' => $memberId]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $assignment): ?int
    {
        try {
            return $this->withLockedLocker(
                (int) $assignment['locker_id'],
                fn (): ?int => $this->insertWhenLockerIsUsable($assignment)
            );
        } catch (PDOException $exception) {
            if (in_array((string) $exception->getCode(), self::CONCURRENT_CHANGE_CODES, true)) {
                return null;
            }
            throw $exception;
        }
    }

    private function insertWhenLockerIsUsable(array $assignment): ?int
    {
        $statement = $this->db->prepare(
            'INSERT INTO locker_assignments (locker_id, member_id, assigned_on, expires_on, notes)
             SELECT l.id, CAST(:member_id AS INTEGER), CAST(:assigned_on AS DATE),
                    CAST(:expires_on AS DATE), CAST(:notes AS TEXT)
             FROM lockers l
             WHERE l.id = CAST(:locker_id AS INTEGER) AND l.under_maintenance = FALSE
             RETURNING id'
        );

        $statement->execute([
            'locker_id' => (int) $assignment['locker_id'],
            'member_id' => (int) $assignment['member_id'],
            'assigned_on' => $assignment['assigned_on'],
            'expires_on' => $assignment['expires_on'] === '' ? null : $assignment['expires_on'],
            'notes' => $assignment['notes'] === '' ? null : $assignment['notes'],
        ]);

        $id = $statement->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function release(int $id, string $releasedOn): bool
    {
        $statement = $this->db->prepare(
            'UPDATE locker_assignments
             SET released_on = GREATEST(CAST(:released_on AS DATE), assigned_on)
             WHERE id = :id AND released_on IS NULL'
        );
        $statement->execute(['id' => $id, 'released_on' => $releasedOn]);

        return $statement->rowCount() === 1;
    }
}

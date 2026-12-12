<?php

require_once __DIR__ . '/../config/database.php';

class Locker
{
    use LocksLockerRow;

    private const FOREIGN_KEY_VIOLATION = '23503';

    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    public function getAllWithState(): array
    {
        $statement = $this->db->prepare('SELECT * FROM locker_overview ORDER BY code');
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findWithState(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM locker_overview WHERE id = :id');
        $statement->execute(['id' => $id]);
        $locker = $statement->fetch(PDO::FETCH_ASSOC);

        return $locker === false ? null : $locker;
    }

    public function codeExists(string $code, ?int $excludeId = null): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM lockers WHERE code = :code AND id <> :exclude_id'
        );
        $statement->execute(['code' => $code, 'exclude_id' => $excludeId ?? 0]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $locker): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO lockers (code, location, size, monthly_fee, notes)
             VALUES (:code, :location, :size, :monthly_fee, :notes)
             RETURNING id'
        );
        $statement->execute($this->storedFields($locker));

        return (int) $statement->fetchColumn();
    }

    public function update(int $id, array $locker): void
    {
        $statement = $this->db->prepare(
            'UPDATE lockers
             SET code = :code, location = :location, size = :size,
                 monthly_fee = :monthly_fee, notes = :notes
             WHERE id = :id'
        );
        $statement->execute(['id' => $id] + $this->storedFields($locker));
    }

    public function startMaintenance(int $id): bool
    {
        return $this->withLockedLocker($id, function () use ($id): bool {
            $statement = $this->db->prepare(
                'UPDATE lockers SET under_maintenance = TRUE
                 WHERE id = :id
                   AND NOT EXISTS (
                       SELECT 1 FROM locker_assignments
                       WHERE locker_id = :locker_id AND released_on IS NULL
                   )'
            );
            $statement->execute(['id' => $id, 'locker_id' => $id]);

            return $statement->rowCount() === 1;
        });
    }

    public function endMaintenance(int $id): bool
    {
        $statement = $this->db->prepare('UPDATE lockers SET under_maintenance = FALSE WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    public function countAssignments(int $id): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM locker_assignments WHERE locker_id = :id');
        $statement->execute(['id' => $id]);

        return (int) $statement->fetchColumn();
    }

    public function deleteIfUnused(int $id): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM lockers
             WHERE id = :id
               AND NOT EXISTS (SELECT 1 FROM locker_assignments WHERE locker_id = :locker_id)'
        );

        try {
            $statement->execute(['id' => $id, 'locker_id' => $id]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === self::FOREIGN_KEY_VIOLATION) {
                return false;
            }
            throw $exception;
        }

        return $statement->rowCount() === 1;
    }

    private function storedFields(array $locker): array
    {
        return [
            'code' => $locker['code'],
            'location' => $locker['location'],
            'size' => $locker['size'],
            'monthly_fee' => $locker['monthly_fee'],
            'notes' => $locker['notes'] === '' ? null : $locker['notes'],
        ];
    }
}

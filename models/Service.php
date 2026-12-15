<?php

require_once __DIR__ . '/../config/database.php';

class Service
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    public function getAll(): array
    {
        $statement = $this->db->prepare('SELECT * FROM services ORDER BY active DESC, name');
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM services WHERE id = :id');
        $statement->execute(['id' => $id]);
        $service = $statement->fetch(PDO::FETCH_ASSOC);

        return $service === false ? null : $service;
    }

    public function nameExists(string $name, ?int $excludeId = null): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM services WHERE LOWER(name) = LOWER(:name) AND id <> :exclude_id'
        );
        $statement->execute(['name' => $name, 'exclude_id' => $excludeId ?? 0]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $service): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO services (name, category, description, price, duration_minutes)
             VALUES (:name, :category, :description, :price, :duration_minutes)
             RETURNING id'
        );
        $statement->execute($this->storedFields($service));

        return (int) $statement->fetchColumn();
    }

    public function update(int $id, array $service): void
    {
        $statement = $this->db->prepare(
            'UPDATE services
             SET name = :name, category = :category, description = :description,
                 price = :price, duration_minutes = :duration_minutes
             WHERE id = :id'
        );
        $statement->execute(['id' => $id] + $this->storedFields($service));
    }

    public function setActive(int $id, bool $active): bool
    {
        $statement = $this->db->prepare('UPDATE services SET active = :active WHERE id = :id');
        $statement->bindValue('active', $active, PDO::PARAM_BOOL);
        $statement->bindValue('id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() === 1;
    }

    public function deleteIfInactive(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM services WHERE id = :id AND active = FALSE');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() === 1;
    }

    private function storedFields(array $service): array
    {
        return [
            'name' => $service['name'],
            'category' => $service['category'],
            'description' => $service['description'] === '' ? null : $service['description'],
            'price' => $service['price'],
            'duration_minutes' => (int) $service['duration_minutes'],
        ];
    }
}

<?php

require_once __DIR__ . '/../config/database.php';

class MemberDirectory
{
    private PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getInstance()->getConnection();
    }

    public function active(): array
    {
        $statement = $this->db->prepare(
            "SELECT id, name, email FROM members WHERE status = 'active' ORDER BY name"
        );
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function all(): array
    {
        $statement = $this->db->prepare('SELECT id, name, email, status FROM members ORDER BY name');
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, name, email, status FROM members WHERE id = :id');
        $statement->execute(['id' => $id]);
        $member = $statement->fetch(PDO::FETCH_ASSOC);

        return $member === false ? null : $member;
    }
}

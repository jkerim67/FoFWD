<?php

require_once __DIR__ . '/BaseDao.php';

class EntityDao extends BaseDao
{
    private array $columns;

    public function __construct(PDO $db, string $table, array $columns)
    {
        parent::__construct($db);
        $this->table = $table;
        $this->columns = $columns;
    }

    public function create(array $data): int
    {
        $columns = array_values(array_intersect($this->columns, array_keys($data)));
        $fields = implode(', ', array_map(fn($c) => "`$c`", $columns));
        $params = implode(', ', array_map(fn($c) => ":$c", $columns));
        $stmt = $this->db->prepare("INSERT INTO `{$this->table}` ($fields) VALUES ($params)");
        $values = [];
        foreach ($columns as $column) {
            $values[$column] = $data[$column] ?? null;
        }
        $stmt->execute($values);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $columns = array_values(array_intersect($this->columns, array_keys($data)));
        $sets = implode(', ', array_map(fn($c) => "`$c` = :$c", $columns));
        if (!$sets) return false;
        $stmt = $this->db->prepare("UPDATE `{$this->table}` SET $sets WHERE id = :id");
        $values = ['id' => $id];
        foreach ($columns as $column) $values[$column] = $data[$column];
        return $stmt->execute($values);
    }
}

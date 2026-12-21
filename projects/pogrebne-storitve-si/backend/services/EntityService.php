<?php

class EntityService
{
    public function __construct(private object $dao) {}

    public function all(): array { return $this->dao->all(); }
    public function find(int $id): ?array { return $this->dao->find($id); }
    public function create(array $data): int
    {
        if (!$data) throw new InvalidArgumentException('Podatki so obvezni.');
        return $this->dao->create($data);
    }
    public function update(int $id, array $data): bool { return $this->dao->update($id, $data); }
    public function delete(int $id): bool { return $this->dao->delete($id); }
}

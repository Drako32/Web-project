<?php

require_once __DIR__ . '/ApiException.php';

abstract class BaseService
{
    protected BaseDao $dao;
    protected array $allowedFields = [];

    public function __construct(BaseDao $dao)
    {
        $this->dao = $dao;
    }

    protected function filterFields(array $data): array
    {
        return array_intersect_key($data, array_flip($this->allowedFields));
    }

    protected function requireFields(array $data, array $fields): void
    {
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data) || trim((string)$data[$field]) === '') {
                throw new ApiException("The field '{$field}' is required.", 400);
            }
        }
    }

    protected function requirePositiveId($value, string $field): int
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int)$value < 1) {
            throw new ApiException("The field '{$field}' must be a positive integer.", 400);
        }
        return (int)$value;
    }

    protected function ensureExists(BaseDao $dao, $id, string $entity): void
    {
        $id = $this->requirePositiveId($id, $entity . '_id');
        if ($dao->findById($id) === false) {
            throw new ApiException(ucfirst($entity) . ' was not found.', 400);
        }
    }

    protected function cleanOutput(array $record): array
    {
        return $record;
    }

    public function getAll(): array
    {
        return array_map(fn($row) => $this->cleanOutput($row), $this->dao->findAll());
    }

    public function getById(int $id): array
    {
        $record = $this->dao->findById($id);
        if ($record === false) {
            throw new ApiException('Record not found.', 404);
        }
        return $this->cleanOutput($record);
    }

    public function create(array $data): array
    {
        $clean = $this->prepareCreate($data);
        if ($clean === []) {
            throw new ApiException('No valid fields were provided.', 400);
        }
        $id = (int)$this->dao->create($clean);
        return $this->getById($id);
    }

    public function update(int $id, array $data): array
    {
        $this->getById($id);
        $clean = $this->prepareUpdate($data, $id);
        if ($clean === []) {
            throw new ApiException('Provide at least one valid field to update.', 400);
        }
        $this->dao->update($id, $clean);
        return $this->getById($id);
    }

    public function delete(int $id): void
    {
        $this->getById($id);
        $this->dao->delete($id);
    }

    protected function prepareCreate(array $data): array
    {
        return $this->filterFields($data);
    }

    protected function prepareUpdate(array $data, ?int $id = null): array
    {
        return $this->filterFields($data);
    }
}

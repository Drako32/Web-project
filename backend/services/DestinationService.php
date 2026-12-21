<?php

require_once __DIR__ . '/../dao/DestinationDao.php';
require_once __DIR__ . '/BaseService.php';

class DestinationService extends BaseService
{
    public function __construct()
    {
        parent::__construct(new DestinationDao());
        $this->allowedFields = ['name', 'country', 'category', 'description', 'estimated_budget'];
    }

    protected function prepareCreate(array $data): array
    {
        $this->requireFields($data, ['name', 'country']);
        return $this->validateDestination($this->filterFields($data));
    }

    protected function prepareUpdate(array $data, ?int $id = null): array
    {
        return $this->validateDestination($this->filterFields($data));
    }

    private function validateDestination(array $data): array
    {
        foreach (['name', 'country'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = trim((string)$data[$field]);
                if ($data[$field] === '') {
                    throw new ApiException(ucfirst($field) . ' cannot be empty.', 400);
                }
                $maxLength = $field === 'name' ? 150 : 100;
                if (strlen($data[$field]) > $maxLength) {
                    throw new ApiException(ucfirst($field) . " cannot exceed {$maxLength} characters.", 400);
                }
            }
        }
        if (isset($data['category']) && strlen((string)$data['category']) > 100) {
            throw new ApiException('Category cannot exceed 100 characters.', 400);
        }
        if (isset($data['estimated_budget'])) {
            if (!is_numeric($data['estimated_budget']) || (float)$data['estimated_budget'] < 0) {
                throw new ApiException('Estimated budget must be a non-negative number.', 400);
            }
            $data['estimated_budget'] = (float)$data['estimated_budget'];
        }
        return $data;
    }
}

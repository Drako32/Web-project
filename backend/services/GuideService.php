<?php

require_once __DIR__ . '/../dao/GuideDao.php';
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/BaseService.php';

class GuideService extends BaseService
{
    private UserDao $users;

    public function __construct()
    {
        parent::__construct(new GuideDao());
        $this->users = new UserDao();
        $this->allowedFields = ['author_id', 'title', 'content'];
    }

    protected function prepareCreate(array $data): array
    {
        $this->requireFields($data, ['author_id', 'title', 'content']);
        return $this->validateGuide($this->filterFields($data));
    }

    protected function prepareUpdate(array $data, ?int $id = null): array
    {
        return $this->validateGuide($this->filterFields($data));
    }

    private function validateGuide(array $data): array
    {
        if (isset($data['author_id'])) {
            $this->ensureExists($this->users, $data['author_id'], 'user');
            $data['author_id'] = (int)$data['author_id'];
        }
        foreach (['title', 'content'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = trim((string)$data[$field]);
                if ($data[$field] === '') {
                    throw new ApiException(ucfirst($field) . ' cannot be empty.', 400);
                }
                if ($field === 'title' && strlen($data[$field]) > 200) {
                    throw new ApiException('Title cannot exceed 200 characters.', 400);
                }
            }
        }
        return $data;
    }
}

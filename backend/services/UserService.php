<?php

require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/BaseService.php';

class UserService extends BaseService
{
    public function __construct()
    {
        parent::__construct(new UserDao());
        $this->allowedFields = ['full_name', 'email', 'password', 'role'];
    }

    protected function cleanOutput(array $record): array
    {
        unset($record['password_hash']);
        return $record;
    }

    /** Authenticate a user and return a safe user record for JWT issuance. */
    public function authenticate(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            throw new ApiException('Valid email and password are required.', 400);
        }

        $user = $this->dao->findByEmail($email);
        if ($user === false || !password_verify($password, (string)($user['password_hash'] ?? ''))) {
            throw new ApiException('Email or password is incorrect.', 401);
        }

        return $this->cleanOutput($user);
    }

    protected function prepareCreate(array $data): array
    {
        $this->requireFields($data, ['full_name', 'email', 'password']);
        $clean = $this->filterFields($data);
        $clean['full_name'] = trim((string)$clean['full_name']);
        $clean['email'] = strtolower(trim((string)$clean['email']));
        if (strlen($clean['full_name']) > 100) {
            throw new ApiException('Full name cannot exceed 100 characters.', 400);
        }
        $this->validateEmail($clean['email']);
        if (strlen((string)$clean['password']) < 8) {
            throw new ApiException('Password must contain at least 8 characters.', 400);
        }
        if ($this->dao->findByEmail($clean['email']) !== false) {
            throw new ApiException('A user with this email already exists.', 400);
        }
        $clean['password_hash'] = password_hash((string)$clean['password'], PASSWORD_DEFAULT);
        $clean['role'] = 'user';
        unset($clean['password']);
        return $clean;
    }

    protected function prepareUpdate(array $data, ?int $id = null): array
    {
        $clean = $this->filterFields($data);
        if (isset($clean['full_name'])) {
            $clean['full_name'] = trim((string)$clean['full_name']);
            if ($clean['full_name'] === '') {
                throw new ApiException('Full name cannot be empty.', 400);
            }
            if (strlen($clean['full_name']) > 100) {
                throw new ApiException('Full name cannot exceed 100 characters.', 400);
            }
        }
        if (isset($clean['email'])) {
            $clean['email'] = strtolower(trim((string)$clean['email']));
            $this->validateEmail($clean['email']);
            $existing = $this->dao->findByEmail($clean['email']);
            if ($existing !== false && (int)$existing['user_id'] !== (int)($id ?? 0)) {
                throw new ApiException('A user with this email already exists.', 400);
            }
        }
        if (isset($clean['role'])) {
            $clean['role'] = strtolower(trim((string)$clean['role']));
            if (!in_array($clean['role'], ['user', 'admin'], true)) {
                throw new ApiException('Role must be user or admin.', 400);
            }
        }
        if (isset($clean['password'])) {
            if (strlen((string)$clean['password']) < 8) {
                throw new ApiException('Password must contain at least 8 characters.', 400);
            }
            $clean['password_hash'] = password_hash((string)$clean['password'], PASSWORD_DEFAULT);
            unset($clean['password']);
        }
        return $clean;
    }

    private function validateEmail(string $email): void
    {
        if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new ApiException('A valid email address of at most 150 characters is required.', 400);
        }
    }
}

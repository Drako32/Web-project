<?php

require_once __DIR__ . '/../dao/FavoriteDao.php';
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/../dao/DestinationDao.php';
require_once __DIR__ . '/BaseService.php';

class FavoriteService extends BaseService
{
    private UserDao $users;
    private DestinationDao $destinations;

    public function __construct()
    {
        parent::__construct(new FavoriteDao());
        $this->users = new UserDao();
        $this->destinations = new DestinationDao();
        $this->allowedFields = ['user_id', 'destination_id'];
    }

    protected function prepareCreate(array $data): array
    {
        $this->requireFields($data, ['user_id', 'destination_id']);
        return $this->validateFavorite($this->filterFields($data), null);
    }

    protected function prepareUpdate(array $data, ?int $id = null): array
    {
        return $this->validateFavorite($this->filterFields($data), $id);
    }

    private function validateFavorite(array $data, ?int $currentId): array
    {
        foreach (['user_id', 'destination_id'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = $this->requirePositiveId($data[$field], $field);
            }
        }
        $current = $currentId !== null ? $this->dao->findById($currentId) : false;
        $userId = $data['user_id'] ?? ($current['user_id'] ?? null);
        $destinationId = $data['destination_id'] ?? ($current['destination_id'] ?? null);
        if ($userId === null || $destinationId === null) {
            throw new ApiException('Both user_id and destination_id are required.', 400);
        }
        $this->ensureExists($this->users, $userId, 'user');
        $this->ensureExists($this->destinations, $destinationId, 'destination');
        $duplicate = $this->dao->findByUserAndDestination((int)$userId, (int)$destinationId);
        if ($duplicate !== false && (int)$duplicate['favorite_id'] !== (int)($currentId ?? 0)) {
            throw new ApiException('This destination is already in the user favorites.', 400);
        }
        return $data;
    }
}

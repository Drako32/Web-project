<?php

require_once __DIR__ . '/../dao/ReviewDao.php';
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/../dao/DestinationDao.php';
require_once __DIR__ . '/BaseService.php';

class ReviewService extends BaseService
{
    private UserDao $users;
    private DestinationDao $destinations;

    public function __construct()
    {
        parent::__construct(new ReviewDao());
        $this->users = new UserDao();
        $this->destinations = new DestinationDao();
        $this->allowedFields = ['user_id', 'destination_id', 'rating', 'comment'];
    }

    protected function prepareCreate(array $data): array
    {
        $this->requireFields($data, ['user_id', 'destination_id', 'rating']);
        return $this->validateReview($this->filterFields($data));
    }

    protected function prepareUpdate(array $data, ?int $id = null): array
    {
        return $this->validateReview($this->filterFields($data));
    }

    private function validateReview(array $data): array
    {
        if (isset($data['user_id'])) {
            $data['user_id'] = $this->requirePositiveId($data['user_id'], 'user_id');
            $this->ensureExists($this->users, $data['user_id'], 'user');
        }
        if (isset($data['destination_id'])) {
            $data['destination_id'] = $this->requirePositiveId($data['destination_id'], 'destination_id');
            $this->ensureExists($this->destinations, $data['destination_id'], 'destination');
        }
        if (isset($data['rating'])) {
            if (filter_var($data['rating'], FILTER_VALIDATE_INT) === false || (int)$data['rating'] < 1 || (int)$data['rating'] > 5) {
                throw new ApiException('Rating must be an integer between 1 and 5.', 400);
            }
            $data['rating'] = (int)$data['rating'];
        }
        if (isset($data['comment'])) {
            $data['comment'] = trim((string)$data['comment']);
        }
        return $data;
    }
}

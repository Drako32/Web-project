<?php

require_once __DIR__ . '/../dao/BookingDao.php';
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/../dao/DestinationDao.php';
require_once __DIR__ . '/BaseService.php';

class BookingService extends BaseService
{
    private UserDao $users;
    private DestinationDao $destinations;
    private const STATUSES = ['pending', 'confirmed', 'cancelled'];

    public function __construct()
    {
        parent::__construct(new BookingDao());
        $this->users = new UserDao();
        $this->destinations = new DestinationDao();
        $this->allowedFields = ['user_id', 'destination_id', 'start_date', 'end_date', 'status'];
    }

    protected function prepareCreate(array $data): array
    {
        $this->requireFields($data, ['user_id', 'destination_id', 'start_date', 'end_date']);
        return $this->validateBooking($this->filterFields($data));
    }

    protected function prepareUpdate(array $data, ?int $id = null): array
    {
        $changes = $this->filterFields($data);
        $current = $id !== null ? $this->dao->findById($id) : false;
        $combined = array_merge($current ?: [], $changes);
        $validated = $this->validateBooking($combined);

        // Persist only the requested fields, but use their normalized values.
        return array_intersect_key($validated, $changes);
    }

    private function validateBooking(array $data): array
    {
        foreach (['user_id', 'destination_id'] as $field) {
            if (isset($data[$field])) {
                $data[$field] = $this->requirePositiveId($data[$field], $field);
                $dao = $field === 'user_id' ? $this->users : $this->destinations;
                $this->ensureExists($dao, $data[$field], $field === 'user_id' ? 'user' : 'destination');
            }
        }
        foreach (['start_date', 'end_date'] as $field) {
            if (isset($data[$field])) {
                $date = DateTime::createFromFormat('!Y-m-d', (string)$data[$field]);
                if (!$date || $date->format('Y-m-d') !== $data[$field]) {
                    throw new ApiException("{$field} must use YYYY-MM-DD format.", 400);
                }
            }
        }
        if (isset($data['status'])) {
            $data['status'] = strtolower(trim((string)$data['status']));
            if (!in_array($data['status'], self::STATUSES, true)) {
                throw new ApiException('Status must be pending, confirmed, or cancelled.', 400);
            }
        }
        if (isset($data['start_date'], $data['end_date'])) {
            if ($data['end_date'] < $data['start_date']) {
                throw new ApiException('end_date cannot be earlier than start_date.', 400);
            }
        }
        return $data;
    }
}

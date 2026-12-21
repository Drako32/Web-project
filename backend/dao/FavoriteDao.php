<?php

require_once __DIR__ . '/BaseDao.php';

class FavoriteDao extends BaseDao
{
    protected string $table = 'favorites';
    protected string $primaryKey = 'favorite_id';

    public function findByUserAndDestination(int $userId, int $destinationId): array|false
    {
        $statement = $this->connection->prepare(
            'SELECT * FROM favorites WHERE user_id = :user_id AND destination_id = :destination_id'
        );
        $statement->execute([
            'user_id' => $userId,
            'destination_id' => $destinationId
        ]);
        return $statement->fetch();
    }
}

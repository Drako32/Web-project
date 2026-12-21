<?php
function requireRole(array $user, array $allowedRoles): void
{
    if (!in_array($user['role'] ?? 'user', $allowedRoles, true)) {
        throw new ApiException('You do not have permission to perform this operation.', 403);
    }
}

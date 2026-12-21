<?php

class RoleMiddleware
{
    public static function isAuthorized(array $user, array $roles): bool
    {
        return isset($user['role']) && in_array($user['role'], $roles, true);
    }
}

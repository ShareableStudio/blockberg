<?php

declare(strict_types=1);

namespace App\Auth;

use Yiisoft\Auth\IdentityInterface;
use Yiisoft\Auth\IdentityRepositoryInterface;

final class DemoIdentityRepository implements IdentityRepositoryInterface
{
    public function findIdentity(string $id): ?IdentityInterface
    {
        return $id === DemoUser::EMAIL ? new DemoUser() : null;
    }

    public function findByCredentials(string $email, string $password): ?DemoUser
    {
        return $email === DemoUser::EMAIL && password_verify($password, DemoUser::PASSWORD_HASH)
            ? new DemoUser()
            : null;
    }
}

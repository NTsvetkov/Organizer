<?php

namespace App\Service;

use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UserPasswordManager
{
    public const MINIMUM_LENGTH = 8;

    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function setPlainPassword(User $user, string $plainPassword): void
    {
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
    }
}

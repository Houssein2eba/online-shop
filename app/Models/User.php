<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use RuntimeException;

final class User
{
    public function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare(
            'SELECT id, email, password_hash, must_change_password FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => strtolower(trim($email))]);
        $user = $statement->fetch();

        if (!$user) {
            return null;
        }

        $user['id'] = (int) $user['id'];
        $user['must_change_password'] = (bool) $user['must_change_password'];

        return $user;
    }

    public function seedAdminIfMissing(string $email, string $password): bool
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('ADMIN_INITIAL_EMAIL must be a valid email address.');
        }
        if ($this->findByEmail($email) !== null) {
            return false;
        }
        if ($password === '') {
            throw new RuntimeException('Set ADMIN_INITIAL_PASSWORD before the first app start.');
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO users (email, password_hash, must_change_password)
             VALUES (:email, :password_hash, 1)'
        );
        $statement->execute([
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return true;
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $statement = Database::connection()->prepare(
            'UPDATE users SET password_hash = :password_hash, must_change_password = 0 WHERE id = :id'
        );
        $statement->execute(['password_hash' => $passwordHash, 'id' => $id]);

        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('Could not update the administrator password.');
        }
    }
}

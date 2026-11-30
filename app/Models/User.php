<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

final class User extends Model
{
    protected string $table = 'users';

    public function findByEmail(string $email): ?array
    {
        $statement = $this->database->prepare(
            'SELECT u.id, u.name, u.email, u.password_hash, u.locale, u.status
             FROM users u
             WHERE u.email = :email AND u.deleted_at IS NULL
             LIMIT 1',
        );
        $statement->execute(['email' => strtolower(trim($email))]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function find(int $id): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, name, email, locale, status, email_verified_at, last_login_at,
                    created_at, updated_at, deleted_at
             FROM users
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1',
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function all(): array
    {
        $statement = $this->database->query(
            'SELECT u.id, u.name, u.email, u.status, u.last_login_at, u.created_at,
                    GROUP_CONCAT(DISTINCT r.code ORDER BY r.code SEPARATOR ",") AS roles
             FROM users u
             LEFT JOIN user_roles ur ON ur.user_id = u.id
             LEFT JOIN roles r ON r.id = ur.role_id
             WHERE u.deleted_at IS NULL
             GROUP BY u.id, u.name, u.email, u.status, u.last_login_at, u.created_at
             ORDER BY u.created_at DESC',
        );
        return $statement->fetchAll();
    }

    public function emailExists(string $email, ?int $exceptUserId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $parameters = ['email' => strtolower(trim($email))];
        if ($exceptUserId !== null) {
            $sql .= ' AND id <> :id';
            $parameters['id'] = $exceptUserId;
        }

        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);
        return (int) $statement->fetchColumn() > 0;
    }

    public function create(array $data, int $actorId): int
    {
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                'INSERT INTO users (name, email, password_hash, locale, status)
                 VALUES (:name, :email, :password_hash, :locale, :status)',
            );
            $statement->execute([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'password_hash' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
                'locale' => 'es',
                'status' => $data['status'],
            ]);
            $userId = (int) $this->database->lastInsertId();
            $this->replaceRoles($userId, (array) $data['roles'], $actorId);
            $this->audit($actorId, 'user.created', $userId);
            $this->database->commit();
            return $userId;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function update(int $userId, array $data, int $actorId): void
    {
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                'UPDATE users
                 SET name = :name, email = :email, status = :status
                 WHERE id = :id AND deleted_at IS NULL',
            );
            $statement->execute([
                'id' => $userId,
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'status' => $data['status'],
            ]);

            if (($data['password'] ?? '') !== '') {
                $this->updatePassword($userId, (string) $data['password']);
            }

            $this->replaceRoles($userId, (array) $data['roles'], $actorId);
            $this->audit($actorId, 'user.updated', $userId);
            $this->database->commit();
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function softDelete(int $userId, int $actorId): void
    {
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                'UPDATE users SET status = :status, deleted_at = CURRENT_TIMESTAMP WHERE id = :id',
            );
            $statement->execute(['id' => $userId, 'status' => 'suspended']);
            $this->audit($actorId, 'user.deleted', $userId);
            $this->database->commit();
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function updatePassword(int $userId, string $password): void
    {
        $statement = $this->database->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id',
        );
        $statement->execute([
            'id' => $userId,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    public function rolesFor(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT r.code
             FROM roles r
             INNER JOIN user_roles ur ON ur.role_id = r.id
             WHERE ur.user_id = :user_id
             ORDER BY r.code',
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(\PDO::FETCH_COLUMN);
    }

    public function permissionsFor(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT DISTINCT p.code
             FROM permissions p
             INNER JOIN role_permissions rp ON rp.permission_id = p.id
             INNER JOIN user_roles ur ON ur.role_id = rp.role_id
             WHERE ur.user_id = :user_id
             ORDER BY p.code',
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    public function recordSuccessfulLogin(int $userId): void
    {
        $statement = $this->database->prepare(
            'UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = :id',
        );
        $statement->execute(['id' => $userId]);
    }

    private function replaceRoles(int $userId, array $roleCodes, int $grantedBy): void
    {
        $this->database->prepare('DELETE FROM user_roles WHERE user_id = :id')
            ->execute(['id' => $userId]);

        if ($roleCodes === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($roleCodes), '?'));
        $statement = $this->database->prepare(
            'INSERT INTO user_roles (user_id, role_id, granted_by)
             SELECT ?, id, ? FROM roles WHERE code IN (' . $placeholders . ')',
        );
        $statement->execute(array_merge([$userId, $grantedBy], $roleCodes));
    }

    private function audit(int $actorId, string $action, int $entityId): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO audit_events (actor_id, action, entity_type, entity_id)
             VALUES (:actor_id, :action, :entity_type, :entity_id)',
        );
        $statement->execute([
            'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => 'user',
            'entity_id' => $entityId,
        ]);
    }
}


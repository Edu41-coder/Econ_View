<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Lang;
use App\Core\Model;

/** Comparticiones de un conjunto con una persona concreta. */
final class Sharing extends Model
{
    public const PERMISSIONS = ['viewer', 'editor'];
    private const MAX_PER_DATASET = 100;

    protected string $table = 'dataset_shares';

    /** Personas con acceso directo a un conjunto propio. */
    public function of(int $datasetId, int $ownerId): array
    {
        $statement = $this->database->prepare(
            'SELECT s.shared_with_id AS user_id, s.permission, u.name, u.email
             FROM dataset_shares s
             INNER JOIN datasets d ON d.id = s.dataset_id
             INNER JOIN users u ON u.id = s.shared_with_id
             WHERE s.dataset_id = ? AND d.owner_id = ? AND s.revoked_at IS NULL
             ORDER BY u.name, u.id',
        );
        $statement->execute([$datasetId, $ownerId]);
        return $statement->fetchAll();
    }

    /** Conjuntos que otras personas han compartido con el usuario. */
    public function with(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT d.id, d.title, s.permission, u.name AS owner_name
             FROM dataset_shares s
             INNER JOIN datasets d ON d.id = s.dataset_id
             INNER JOIN users u ON u.id = d.owner_id
             WHERE s.shared_with_id = ? AND s.revoked_at IS NULL AND d.deleted_at IS NULL
               AND (s.expires_at IS NULL OR s.expires_at > CURRENT_TIMESTAMP)
             ORDER BY d.title, d.id',
        );
        $statement->execute([$userId]);
        return $statement->fetchAll();
    }

    /** Da acceso, o cambia el que ya había. */
    public function grant(int $ownerId, int $datasetId, string $email, string $permission): void
    {
        $this->transaction(function () use ($ownerId, $datasetId, $email, $permission): void {
            $this->lockDataset($ownerId, $datasetId);
            $userId = (int) self::recipient($this->database, $email, $ownerId)['id'];
            $count = $this->database->prepare(
                'SELECT COUNT(*) FROM dataset_shares WHERE dataset_id = ? AND revoked_at IS NULL AND shared_with_id <> ?',
            );
            $count->execute([$datasetId, $userId]);
            if ((int) $count->fetchColumn() >= self::MAX_PER_DATASET) {
                throw new ShareException(Lang::get('sharing.error.limit', ['max' => self::MAX_PER_DATASET]));
            }
            $this->run(
                'INSERT INTO dataset_shares (dataset_id, shared_with_id, permission, shared_by_id) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE permission = VALUES(permission), shared_by_id = VALUES(shared_by_id),
                     created_at = CURRENT_TIMESTAMP, expires_at = NULL, revoked_at = NULL',
                [$datasetId, $userId, $permission, $ownerId],
            );
            self::refreshVisibility($this->database, $datasetId);
            $this->audit($ownerId, 'dataset.shared', $datasetId, ['user_id' => $userId, 'permission' => $permission]);
        });
    }

    /** Quita el acceso. Lo puede pedir el propietario o la propia persona. */
    public function revoke(int $actorId, int $datasetId, int $userId): bool
    {
        return $this->transaction(function () use ($actorId, $datasetId, $userId): bool {
            $statement = $this->database->prepare(
                'UPDATE dataset_shares s INNER JOIN datasets d ON d.id = s.dataset_id
                 SET s.revoked_at = CURRENT_TIMESTAMP
                 WHERE s.dataset_id = ? AND s.shared_with_id = ? AND s.revoked_at IS NULL
                   AND (d.owner_id = ? OR s.shared_with_id = ?)',
            );
            $statement->execute([$datasetId, $userId, $actorId, $actorId]);
            if ($statement->rowCount() === 0) {
                return false;
            }
            self::refreshVisibility($this->database, $datasetId);
            $this->audit($actorId, 'dataset.unshared', $datasetId, ['user_id' => $userId]);
            return true;
        });
    }

    /** Persona activa que puede recibir datos. El mismo error en todos los casos no revela qué cuentas existen. */
    public static function recipient(\PDO $database, string $email, int $exceptId): array
    {
        $statement = $database->prepare(
            "SELECT u.id, u.name FROM users u
             WHERE u.email = ? AND u.id <> ? AND u.status = 'active' AND u.deleted_at IS NULL
               AND EXISTS (
                   SELECT 1 FROM user_roles ur
                   INNER JOIN role_permissions rp ON rp.role_id = ur.role_id
                   INNER JOIN permissions p ON p.id = rp.permission_id
                   WHERE ur.user_id = u.id AND p.code = 'datasets.view_shared')",
        );
        $statement->execute([mb_strtolower(trim($email)), $exceptId]);
        $user = $statement->fetch();
        return $user === false ? throw new ShareException(Lang::get('sharing.error.person')) : $user;
    }

    public static function refreshVisibility(\PDO $database, int $datasetId): void
    {
        $database->prepare(
            "UPDATE datasets d SET d.updated_at = d.updated_at, d.visibility = CASE
                 WHEN d.project_id IS NOT NULL THEN 'project'
                 WHEN EXISTS (SELECT 1 FROM dataset_shares s WHERE s.dataset_id = d.id AND s.revoked_at IS NULL) THEN 'shared'
                 ELSE 'private' END
             WHERE d.id = ?",
        )->execute([$datasetId]);
    }

    private function lockDataset(int $ownerId, int $datasetId): void
    {
        $statement = $this->database->prepare(
            'SELECT id FROM datasets WHERE id = ? AND owner_id = ? AND deleted_at IS NULL FOR UPDATE',
        );
        $statement->execute([$datasetId, $ownerId]);
        if ($statement->fetch() === false) {
            throw new ShareException(Lang::get('datasets.error.not_found'));
        }
    }

    private function transaction(callable $work): mixed
    {
        $this->database->beginTransaction();
        try {
            $result = $work();
            $this->database->commit();
            return $result;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    private function run(string $sql, array $parameters): void
    {
        $this->database->prepare($sql)->execute($parameters);
    }

    private function audit(int $actorId, string $action, int $datasetId, array $metadata): void
    {
        $this->run(
            'INSERT INTO audit_events (actor_id, action, entity_type, entity_id, metadata_json) VALUES (?, ?, ?, ?, ?)',
            [$actorId, $action, 'dataset', $datasetId, json_encode($metadata, JSON_THROW_ON_ERROR)],
        );
    }
}

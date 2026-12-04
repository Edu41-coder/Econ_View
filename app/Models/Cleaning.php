<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Lang;
use App\Core\Model;
use App\Services\ImportException;

/** Trabajos de limpieza de conjuntos que el usuario puede editar. */
final class Cleaning extends Model
{
    protected string $table = 'processing_jobs';

    private const TYPES = [
        'duplicate_rows' => 'dataset',
        'invalid_column_name' => 'column',
        'high_missing_column' => 'column',
        'missing_values' => 'column',
        'invalid_type' => 'column',
    ];

    /** Acciones que admite cada problema; la primera es la predeterminada. */
    public static function actions(array $finding): array
    {
        return match ($finding['finding_type']) {
            'duplicate_rows' => ['keep', 'keep_first_duplicate', 'keep_last_duplicate'],
            'invalid_column_name' => ['keep', 'fill_value', 'drop_column'],
            'invalid_type' => ['keep', 'drop_rows'],
            default => [
                'keep', 'drop_rows', 'drop_column', 'fill_value',
                ...(($finding['details']['numeric'] ?? false) ? ['fill_mean', 'fill_median'] : []),
                'fill_mode', 'fill_forward', 'fill_backward',
            ],
        };
    }

    /** Trabajo de un conjunto que puede editar, siempre que no esté en la papelera. */
    public function findEditable(int $jobId, int $userId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT j.id, j.dataset_id, j.input_version_id, j.status, j.requested_options_json, j.result_manifest_json,
                    d.title, d.owner_id, d.current_version_id
             FROM processing_jobs j
             INNER JOIN datasets d ON d.id = j.dataset_id
             WHERE j.id = ? AND d.deleted_at IS NULL AND ' . Access::SQL . ' >= ?',
        );
        $statement->execute([$jobId, ...Access::values($userId), Access::EDIT]);
        $job = $statement->fetch();
        if ($job === false) {
            return null;
        }
        $job['manifest'] = json_decode((string) $job['result_manifest_json'], true) ?: [];
        $job['options'] = json_decode((string) $job['requested_options_json'], true) ?: [];

        return $job;
    }

    public function findings(int $jobId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, finding_type, column_name, affected_count, details_json
             FROM cleaning_findings WHERE processing_job_id = ? ORDER BY id',
        );
        $statement->execute([$jobId]);
        return array_map(static function (array $finding): array {
            $finding['id'] = (int) $finding['id'];
            $finding['details'] = json_decode((string) $finding['details_json'], true) ?: [];
            return $finding;
        }, $statement->fetchAll());
    }

    public function pendingOf(int $datasetId): ?int
    {
        $statement = $this->database->prepare(
            "SELECT j.id FROM processing_jobs j
             INNER JOIN datasets d ON d.id = j.dataset_id AND d.current_version_id = j.input_version_id
             WHERE j.dataset_id = ? AND j.status = 'awaiting_confirmation' ORDER BY j.id DESC LIMIT 1",
        );
        $statement->execute([$datasetId]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Crea el trabajo. Solo puede haber uno en marcha por usuario. */
    public function start(int $actorId, int $ownerId, int $datasetId, int $versionId, int $threshold): int
    {
        return $this->locked($actorId, $ownerId, function () use ($actorId, $datasetId, $versionId, $threshold): int {
            $this->assertIdle($actorId);
            $this->run(
                "UPDATE processing_jobs SET status = 'cancelled', finished_at = CURRENT_TIMESTAMP
                 WHERE dataset_id = ? AND status = 'awaiting_confirmation'",
                [$datasetId],
            );
            $this->run(
                "INSERT INTO processing_jobs (dataset_id, input_version_id, created_by_id, operation, requested_options_json)
                 SELECT d.id, v.id, ?, 'clean', ? FROM datasets d
                 INNER JOIN dataset_versions v ON v.id = d.current_version_id AND v.dataset_id = d.id
                 WHERE d.id = ? AND v.id = ? AND d.deleted_at IS NULL AND " . Access::SQL . ' >= ?',
                [
                    $actorId, json_encode(['threshold' => $threshold]), $datasetId, $versionId,
                    ...Access::values($actorId), Access::EDIT,
                ],
            );
            $id = (int) $this->database->lastInsertId();
            if ($id === 0) {
                throw new ImportException('changed', Lang::get('cleaning.error.changed'));
            }
            $this->run(
                "UPDATE processing_jobs SET status = 'running', started_at = CURRENT_TIMESTAMP WHERE id = ?",
                [$id],
            );
            $this->audit($actorId, 'cleaning.analyzed', $datasetId);

            return $id;
        });
    }

    /** Guarda el análisis. Sin problemas, el trabajo termina. */
    public function saveAnalysis(int $jobId, array $manifest): void
    {
        $findings = $manifest['findings'] ?? null;
        if (!is_array($findings) || count($findings) > 200) {
            throw new \RuntimeException('El análisis no es válido.');
        }
        $this->database->beginTransaction();
        try {
            foreach ($findings as $finding) {
                $type = $finding['type'] ?? '';
                $column = $finding['column'] ?? null;
                $scope = self::TYPES[$type] ?? null;
                if ($scope === null || ($finding['scope'] ?? '') !== $scope || !is_int($finding['count'] ?? null)
                    || !is_array($finding['details'] ?? null) || !is_string($finding['name'] ?? null)
                    || ($scope === 'column') !== (is_int($column) && $column >= 0 && $column < $manifest['columns'])) {
                    throw new \RuntimeException('El análisis no es válido.');
                }
                $this->run(
                    'INSERT INTO cleaning_findings
                        (processing_job_id, finding_type, scope_type, column_name, affected_count, details_json)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $jobId, $type, $scope, $scope === 'column' ? mb_substr($finding['name'], 0, 200) : null,
                        $finding['count'], self::json(['column' => $column] + $finding['details']),
                    ],
                );
            }
            $this->run(
                "UPDATE processing_jobs SET status = ?, progress = 50, python_version = ?, result_manifest_json = ?,
                        finished_at = IF(? = 'completed', CURRENT_TIMESTAMP, NULL)
                 WHERE id = ? AND status = 'running'",
                [
                    $status = $findings === [] ? 'completed' : 'awaiting_confirmation',
                    mb_substr((string) ($manifest['python'] ?? ''), 0, 50),
                    self::json([
                        'rows' => $manifest['rows'], 'columns' => $manifest['columns'],
                        'total' => (int) ($manifest['total'] ?? 0),
                    ]),
                    $status,
                    $jobId,
                ],
            );
            $this->database->commit();
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    /**
     * Guarda las decisiones y deja el trabajo en marcha.
     *
     * @param array<int, array{action: string, value: ?string}> $decisions Por id de problema.
     */
    public function confirm(int $actorId, array $job, array $decisions): void
    {
        $this->locked($actorId, (int) $job['owner_id'], function () use ($actorId, $job, $decisions): void {
            $this->assertIdle($actorId);
            $statement = $this->database->prepare(
                "UPDATE processing_jobs j INNER JOIN datasets d ON d.id = j.dataset_id
                 SET j.status = 'running', j.started_at = CURRENT_TIMESTAMP
                 WHERE j.id = ? AND j.status = 'awaiting_confirmation' AND d.deleted_at IS NULL
                   AND d.current_version_id = j.input_version_id AND " . Access::SQL . ' >= ?',
            );
            $statement->execute([$job['id'], ...Access::values($actorId), Access::EDIT]);
            if ($statement->rowCount() !== 1) {
                throw new ImportException('changed', Lang::get('cleaning.error.changed'));
            }
            foreach ($decisions as $findingId => $decision) {
                $this->run(
                    'INSERT INTO cleaning_decisions (finding_id, processing_job_id, decided_by_id, action, value_json)
                     VALUES (?, ?, ?, ?, ?)',
                    [
                        $findingId, $job['id'], $actorId, $decision['action'],
                        $decision['value'] === null ? null : json_encode($decision['value'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    ],
                );
            }
        });
    }

    /** Registra la versión nueva y la deja como actual. */
    public function finish(int $actorId, array $job, array $data): void
    {
        $ownerId = (int) $job['owner_id'];
        $this->locked($actorId, $ownerId, function () use ($actorId, $ownerId, $job, $data): void {
            $statement = $this->database->prepare(
                "SELECT 1 FROM processing_jobs j
                 INNER JOIN datasets d ON d.id = j.dataset_id
                 INNER JOIN dataset_versions v ON v.id = j.input_version_id AND v.dataset_id = d.id
                 WHERE j.id = ? AND j.status = 'running' AND d.owner_id = ? AND d.deleted_at IS NULL
                   AND d.current_version_id = v.id AND " . Access::SQL . ' >= ?',
            );
            $statement->execute([$job['id'], $ownerId, ...Access::values($actorId), Access::EDIT]);
            if ($statement->fetch() === false) {
                throw new ImportException('changed', Lang::get('cleaning.error.changed'));
            }
            (new Dataset($this->database))->assertQuota($ownerId, $data['size']);
            $this->run(
                "INSERT INTO dataset_versions
                    (dataset_id, created_by_id, version_number, parent_version_id, storage_path, original_filename,
                     format_code, mime_type, size_bytes, checksum_sha256, row_count, column_count,
                     schema_json, profile_json, stage)
                 SELECT ?, ?, MAX(version_number) + 1, ?, ?, ?, 'csv', 'text/csv', ?, ?, ?, ?, ?, ?, 'cleaned'
                 FROM dataset_versions WHERE dataset_id = ?",
                [
                    $job['dataset_id'], $actorId, $job['input_version_id'], $data['path'], $data['filename'],
                    $data['size'], $data['checksum'], $data['rows'], $data['columns'],
                    self::json(['columns' => $data['headers']]), self::json($data['profile']), $job['dataset_id'],
                ],
            );
            $versionId = (int) $this->database->lastInsertId();
            $this->run('UPDATE datasets SET current_version_id = ? WHERE id = ?', [$versionId, $job['dataset_id']]);
            $this->run(
                'UPDATE cleaning_decisions SET applied_at = CURRENT_TIMESTAMP WHERE processing_job_id = ?',
                [$job['id']],
            );
            $this->run(
                "UPDATE processing_jobs SET status = 'completed', progress = 100, output_version_id = ?,
                        finished_at = CURRENT_TIMESTAMP WHERE id = ?",
                [$versionId, $job['id']],
            );
            $this->audit($actorId, 'cleaning.applied', (int) $job['dataset_id']);
        });
    }

    public function fail(int $jobId, ImportException $error): void
    {
        $this->run(
            "UPDATE processing_jobs SET status = 'failed', error_code = ?, error_message = ?,
                    finished_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'running'",
            [$error->errorCode(), $error->getMessage(), $jobId],
        );
    }

    public function cancel(int $jobId): void
    {
        $this->run(
            "UPDATE processing_jobs SET status = 'cancelled', finished_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = 'awaiting_confirmation'",
            [$jobId],
        );
    }

    private function assertIdle(int $ownerId): void
    {
        // Un trabajo que supera con creces su tiempo se interrumpió.
        $seconds = (int) Config::get('app.python_timeout') + 120;
        $this->run(
            "UPDATE processing_jobs SET status = 'failed', error_code = 'interrupted', finished_at = CURRENT_TIMESTAMP
             WHERE created_by_id = ? AND status = 'running' AND started_at < CURRENT_TIMESTAMP - INTERVAL $seconds SECOND",
            [$ownerId],
        );
        $statement = $this->database->prepare(
            "SELECT COUNT(*) FROM processing_jobs WHERE created_by_id = ? AND status = 'running'",
        );
        $statement->execute([$ownerId]);
        if ((int) $statement->fetchColumn() > 0) {
            throw new ImportException('busy', Lang::get('cleaning.error.busy'));
        }
    }

    /** Bloquea a quien limpia y al propietario de los datos. */
    private function locked(int $actorId, int $ownerId, callable $work): mixed
    {
        $this->database->beginTransaction();
        try {
            $this->run('SELECT id FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE', [$actorId, $ownerId]);
            $result = $work();
            $this->database->commit();
            return $result;
        } catch (\Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    private static function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private function run(string $sql, array $parameters): void
    {
        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);
        $statement->closeCursor();
    }

    private function audit(int $actorId, string $action, int $datasetId): void
    {
        $this->run(
            'INSERT INTO audit_events (actor_id, action, entity_type, entity_id) VALUES (?, ?, ?, ?)',
            [$actorId, $action, 'dataset', $datasetId],
        );
    }
}

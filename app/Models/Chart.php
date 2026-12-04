<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Lang;
use App\Core\Model;
use App\Services\ImportException;

/** Gráficos de conjuntos accesibles. */
final class Chart extends Model
{
    public const TYPES = ['line', 'bar', 'scatter', 'histogram'];
    public const AGGREGATES = ['mean', 'sum'];
    public const MAX_SERIES = 4;
    public const TITLE_LENGTH = 150;
    private const MAX_PER_DATASET = 50;

    protected string $table = 'visualizations';

    /** Gráficos terminados de un conjunto accesible, del más reciente al más antiguo. */
    public function allOf(int $datasetId, int $userId): array
    {
        return $this->select('c.dataset_id = ?', $datasetId, $userId);
    }

    public function find(int $id, int $userId): ?array
    {
        return $this->select('c.id = ?', $id, $userId)[0] ?? null;
    }

    /** Crea el trabajo sobre la versión actual. Solo puede haber uno en marcha por usuario. */
    public function start(int $actorId, array $dataset, string $title, string $type, array $configuration): int
    {
        return $this->locked($actorId, function () use ($actorId, $dataset, $title, $type, $configuration): int {
            $seconds = (int) Config::get('app.python_timeout') + 120;
            $this->run(
                "UPDATE visualizations SET status = 'failed', error_code = 'interrupted'
                 WHERE created_by_id = ? AND status = 'running' AND created_at < CURRENT_TIMESTAMP - INTERVAL $seconds SECOND",
                [$actorId],
            );
            if ($this->count("created_by_id = ? AND status = 'running'", $actorId) > 0) {
                throw self::error('busy');
            }
            if ($this->count("dataset_id = ? AND status = 'completed'", (int) $dataset['id']) >= self::MAX_PER_DATASET) {
                throw new ImportException('limit', Lang::get('charts.error.limit', ['max' => self::MAX_PER_DATASET]));
            }
            $this->run(
                "INSERT INTO visualizations (dataset_id, version_id, created_by_id, title, chart_type, configuration_json)
                 SELECT d.id, v.id, ?, ?, ?, ? FROM datasets d
                 INNER JOIN dataset_versions v ON v.id = d.current_version_id AND v.dataset_id = d.id
                 WHERE d.id = ? AND v.id = ? AND d.deleted_at IS NULL AND " . Access::SQL . ' >= ?',
                [
                    $actorId, $title, $type, self::json($configuration), $dataset['id'], $dataset['version_id'],
                    ...Access::values($actorId), Access::EDIT,
                ],
            );
            $id = (int) $this->database->lastInsertId();
            if ($id === 0) {
                throw self::error('changed');
            }
            $this->run("UPDATE visualizations SET status = 'running' WHERE id = ? AND status = 'queued'", [$id]);

            return $id;
        });
    }

    public function finish(int $actorId, int $id, string $path, array $configuration): void
    {
        $this->locked($actorId, function () use ($actorId, $id, $path, $configuration): void {
            $statement = $this->database->prepare(
                "UPDATE visualizations c
                 INNER JOIN datasets d ON d.id = c.dataset_id
                 INNER JOIN dataset_versions v ON v.id = c.version_id AND v.dataset_id = d.id
                 SET c.status = 'completed', c.storage_path = ?, c.mime_type = 'image/png', c.configuration_json = ?
                 WHERE c.id = ? AND c.status = 'running' AND d.deleted_at IS NULL AND " . Access::SQL . ' >= ?',
            );
            $statement->execute([$path, self::json($configuration), $id, ...Access::values($actorId), Access::EDIT]);
            if ($statement->rowCount() !== 1) {
                throw self::error('changed');
            }
            $this->audit($actorId, 'chart.created', $id);
        });
    }

    public function fail(int $id, ImportException $error): void
    {
        $this->run(
            "UPDATE visualizations SET status = 'failed', error_code = ?, error_message = ?
             WHERE id = ? AND status = 'running'",
            [$error->errorCode(), $error->getMessage(), $id],
        );
    }

    public function delete(int $actorId, int $id): void
    {
        $this->locked($actorId, function () use ($actorId, $id): void {
            $this->run('DELETE FROM visualizations WHERE id = ?', [$id]);
            $this->audit($actorId, 'chart.deleted', $id);
        });
    }

    public static function error(string $code): ImportException
    {
        return new ImportException($code, Lang::get("charts.error.$code"));
    }

    private function select(string $where, int $id, int $userId): array
    {
        $statement = $this->database->prepare(
            "SELECT c.id, c.dataset_id, c.title, c.chart_type, c.storage_path, c.configuration_json, v.version_number,
                    c.created_by_id, d.owner_id, " . Access::SQL . " AS access
             FROM visualizations c
             INNER JOIN datasets d ON d.id = c.dataset_id
             INNER JOIN dataset_versions v ON v.id = c.version_id AND v.dataset_id = d.id
             WHERE $where AND d.deleted_at IS NULL AND c.status = 'completed'
             HAVING access >= ? ORDER BY c.id DESC",
        );
        $statement->execute([...Access::values($userId), $id, Access::VIEW]);
        return array_map(static function (array $chart) use ($userId): array {
            // Lo borra el propietario de los datos, o quien lo creó si aún puede editar.
            $chart['can_delete'] = (int) $chart['owner_id'] === $userId
                || ((int) $chart['created_by_id'] === $userId && (int) $chart['access'] >= Access::EDIT);
            $chart['configuration'] = json_decode((string) $chart['configuration_json'], true) ?: [];
            return $chart;
        }, $statement->fetchAll());
    }

    private function count(string $where, int $value): int
    {
        $statement = $this->database->prepare("SELECT COUNT(*) FROM visualizations WHERE $where");
        $statement->execute([$value]);
        return (int) $statement->fetchColumn();
    }

    private function locked(int $actorId, callable $work): mixed
    {
        $this->database->beginTransaction();
        try {
            $this->run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$actorId]);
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

    private function audit(int $actorId, string $action, int $id): void
    {
        $this->run(
            'INSERT INTO audit_events (actor_id, action, entity_type, entity_id) VALUES (?, ?, ?, ?)',
            [$actorId, $action, 'visualization', $id],
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Lang;
use App\Models\Chart;

/** Dibuja gráficos de la versión actual de un conjunto. */
final class DatasetCharter
{
    private const MAX_IMAGE = 5 * 1024 * 1024;
    private const KINDS = ['number', 'year', 'date', 'text'];

    /** @return array{columns: list<array>, advice: array} Columnas y gráfico recomendado. */
    public static function describe(array $dataset): array
    {
        return self::translate(static fn (): array => PythonRunner::run(
            0,
            ['operation' => 'describe'] + DatasetCleaner::input($dataset),
            static function (array $manifest): array {
                $columns = $manifest['list'] ?? null;
                if (!is_array($columns) || count($columns) !== $manifest['columns']) {
                    throw PythonRunner::error('internal');
                }
                foreach ($columns as $index => $column) {
                    if (($column['index'] ?? null) !== $index || !is_string($column['name'] ?? null)
                        || !in_array($column['kind'] ?? null, self::KINDS, true)) {
                        throw PythonRunner::error('internal');
                    }
                }
                $numeric = array_filter($columns, static fn (array $column): bool => in_array($column['kind'], ['number', 'year'], true));
                if ($numeric === []) {
                    throw Chart::error('no_numeric');
                }
                $advice = $manifest['advice'] ?? null;
                if ($advice !== null && (!in_array($advice['type'] ?? null, Chart::TYPES, true)
                    || !in_array($advice['reason'] ?? null, ['time', 'category', 'two_numbers', 'one_number'], true)
                    || !isset($columns[$advice['y'] ?? -1]) || (isset($advice['x']) && !isset($columns[$advice['x']])))) {
                    throw PythonRunner::error('internal');
                }

                return ['columns' => $columns, 'advice' => $advice];
            },
            'chart',
        ));
    }

    /** @param array{x: ?int, y: list<int>, aggregate: string} $options */
    public static function create(int $actorId, array $dataset, string $title, string $type, array $options): void
    {
        $model = new Chart();
        $id = $model->start($actorId, $dataset, $title, $type, $options);
        try {
            self::translate(static fn (): mixed => PythonRunner::run(
                $id,
                [
                    'operation' => 'draw',
                    'type' => $type,
                    'title' => $title,
                    'footer' => Lang::get('charts.footer', ['name' => $dataset['title'], 'number' => $dataset['version_number']]),
                    'count_axis' => Lang::get('charts.count_axis'),
                    'mean_of' => Lang::get('charts.mean_of'),
                    'sum_of' => Lang::get('charts.sum_of'),
                    'unnamed' => Lang::get('charts.column_number'),
                ] + $options + DatasetCleaner::input($dataset),
                static function (array $manifest, string $image) use ($model, $actorId, $dataset, $id, $options): void {
                    if (!is_file($image) || is_link($image) || filesize($image) > self::MAX_IMAGE
                        || (@getimagesize($image)[2] ?? null) !== IMAGETYPE_PNG || !is_int($manifest['skipped'] ?? null)) {
                        throw PythonRunner::error('internal');
                    }
                    $checksum = (string) hash_file('sha256', $image);
                    $path = DatasetStorage::storeImage($dataset['owner_id'], $image, $checksum);
                    try {
                        $model->finish($actorId, $id, $path, $options + [
                            'skipped' => $manifest['skipped'], 'checksum_sha256' => $checksum,
                        ]);
                    } catch (\Throwable $exception) {
                        DatasetStorage::discard($path);
                        throw $exception;
                    }
                },
                'chart',
            ));
        } catch (\Throwable $exception) {
            $error = $exception instanceof ImportException ? $exception : Chart::error('internal');
            $model->fail($id, $error);
            if ($error !== $exception) {
                error_log((string) $exception);
            }
            throw $error;
        }
    }

    /** Los errores de Python se explican con los textos de los gráficos. */
    private static function translate(callable $work): mixed
    {
        try {
            return $work();
        } catch (ImportException $exception) {
            throw Chart::error($exception->errorCode());
        }
    }
}

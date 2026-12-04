<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Lang;
use App\Core\Response;
use App\Models\Access;
use App\Models\Chart;
use App\Models\Dataset;
use App\Services\DatasetCharter;
use App\Services\DatasetStorage;
use App\Services\ImportException;

/** Gráficos de conjuntos accesibles. */
final class ChartController extends Controller
{
    public function create(): void
    {
        $dataset = $this->datasetOrFail();
        try {
            $info = DatasetCharter::describe($dataset);
        } catch (ImportException $exception) {
            Flash::add('error', $exception->getMessage());
            Response::redirect('/datasets/' . $dataset['id']);
        }
        $this->render('charts/create', [
            'title' => Lang::get('charts.new'),
            'dataset' => $dataset,
            'columns' => $info['columns'],
            'advice' => $info['advice'],
            'breadcrumbs' => [
                ['label' => $dataset['title'], 'url' => '/datasets/' . $dataset['id']],
                ['label' => Lang::get('charts.new'), 'url' => null],
            ],
        ]);
    }

    public function store(): void
    {
        $dataset = $this->datasetOrFail();
        $back = '/datasets/' . $dataset['id'];
        if ($this->index('version', PHP_INT_MAX) !== (int) $dataset['version_id']) {
            $this->reject($back, 'changed');
        }
        $type = $this->text('type');
        $aggregate = $this->text('aggregate');
        $columns = (int) $dataset['column_count'];
        $x = $type === 'histogram' ? null : $this->index('x', $columns - 1);
        $y = [];
        foreach ((array) $this->request->post('y', []) as $value) {
            $y[] = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $columns - 1]]);
        }
        $y = array_values(array_unique($y, SORT_REGULAR));
        $max = in_array($type, ['line', 'bar'], true) ? Chart::MAX_SERIES : 1;
        if (!in_array($type, Chart::TYPES, true) || !in_array($aggregate, Chart::AGGREGATES, true)
            || ($x === null && $type !== 'histogram') || $y === [] || count($y) > $max || in_array(false, $y, true)) {
            $this->reject("$back/charts/new", 'options');
        }
        $title = trim($this->text('title'));
        if ($title === '' || !mb_check_encoding($title, 'UTF-8') || mb_strlen($title) > Chart::TITLE_LENGTH
            || preg_match('/\p{Cc}/u', $title)) {
            $this->reject("$back/charts/new", 'title');
        }
        session_write_close();
        try {
            DatasetCharter::create($this->userId(), $dataset, $title, $type, ['x' => $x, 'y' => $y, 'aggregate' => $aggregate]);
            $error = null;
        } catch (ImportException $exception) {
            $error = $exception;
        } finally {
            session_start();
        }
        if ($error !== null) {
            Flash::add('error', $error->getMessage());
            Response::redirect($error->errorCode() === 'changed' ? $back : "$back/charts/new");
        }
        Flash::add('success', Lang::get('charts.created'));
        Response::redirect($back);
    }

    public function image(): void
    {
        $chart = $this->chartOrFail();
        $file = DatasetStorage::file((string) $chart['storage_path']);
        if (!is_file($file)) {
            throw $this->notFound();
        }
        session_write_close();
        header('Content-Type: image/png');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: private, no-store');
        if ($this->request->input('download') !== null) {
            $name = preg_replace('#[/\\\\]#', '-', (string) $chart['title']) . '.png';
            header('Content-Disposition: attachment; filename="grafico.png"; filename*=UTF-8\'\'' . rawurlencode($name));
        }
        readfile($file);
    }

    public function destroy(): void
    {
        $chart = $this->chartOrFail();
        if (!$chart['can_delete']) {
            throw $this->notFound();
        }
        (new Chart())->delete($this->userId(), (int) $chart['id']);
        DatasetStorage::discard((string) $chart['storage_path']);
        Flash::add('success', Lang::get('charts.deleted'));
        Response::redirect('/datasets/' . $chart['dataset_id']);
    }

    private function reject(string $url, string $code): never
    {
        Flash::add('error', Lang::get("charts.error.$code", ['max' => Chart::TITLE_LENGTH]));
        Response::redirect($url);
    }

    private function text(string $key): string
    {
        $value = $this->request->post($key, '');
        return is_string($value) ? $value : '';
    }

    private function index(string $key, int $max): ?int
    {
        $value = filter_var($this->text($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $max]]);
        return $value === false ? null : $value;
    }

    private function datasetOrFail(): array
    {
        return (new Dataset())->findAccessible($this->routeId(), $this->userId(), Access::EDIT) ?? throw $this->notFound();
    }

    private function chartOrFail(): array
    {
        return (new Chart())->find($this->routeId(), $this->userId()) ?? throw $this->notFound();
    }

    private function routeId(): int
    {
        $id = filter_var($this->request->parameter('id'), FILTER_VALIDATE_INT);
        return $id === false ? throw $this->notFound() : $id;
    }

    private function notFound(): HttpException
    {
        return new HttpException(Lang::get('datasets.error.not_found'), 404);
    }

    private function userId(): int
    {
        return (int) Auth::id();
    }
}

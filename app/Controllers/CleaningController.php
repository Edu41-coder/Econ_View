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
use App\Models\Cleaning;
use App\Models\Dataset;
use App\Services\DatasetCleaner;
use App\Services\ImportException;

/** Limpieza de conjuntos que el usuario puede editar. */
final class CleaningController extends Controller
{
    private const VALUE_LENGTH = 200;

    public function analyze(): void
    {
        $id = $this->routeId();
        $dataset = (new Dataset())->findAccessible($id, $this->userId(), Access::EDIT) ?? throw $this->notFound();
        $threshold = filter_var($this->request->post('threshold'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 99],
        ]);
        if ($threshold === false) {
            Flash::add('error', Lang::get('cleaning.error.threshold'));
            Response::redirect("/datasets/$id");
        }
        try {
            $jobId = $this->withoutSession(fn (): int => DatasetCleaner::analyze($this->userId(), $dataset, $threshold));
        } catch (ImportException $exception) {
            Flash::add('error', $exception->getMessage());
            Response::redirect("/datasets/$id");
        }
        if (((new Cleaning())->findEditable($jobId, $this->userId())['status'] ?? null) === 'completed') {
            Flash::add('success', Lang::get('cleaning.nothing'));
            Response::redirect("/datasets/$id");
        }
        Response::redirect("/cleaning/$jobId");
    }

    public function show(): void
    {
        $job = $this->pendingJob();
        $this->render('cleaning/show', [
            'title' => Lang::get('cleaning.title'),
            'job' => $job,
            'findings' => (new Cleaning())->findings((int) $job['id']),
            'breadcrumbs' => [
                ['label' => $job['title'], 'url' => '/datasets/' . $job['dataset_id']],
                ['label' => Lang::get('cleaning.title'), 'url' => null],
            ],
        ]);
    }

    public function apply(): void
    {
        $job = $this->pendingJob();
        $findings = (new Cleaning())->findings((int) $job['id']);
        $dataset = (new Dataset())->findAccessible((int) $job['dataset_id'], $this->userId(), Access::EDIT) ?? throw $this->notFound();
        $actions = (array) $this->request->post('action', []);
        $values = (array) $this->request->post('value', []);
        $decisions = [];
        $changes = false;
        foreach ($findings as $finding) {
            $action = $actions[$finding['id']] ?? 'keep';
            if (!is_string($action) || !in_array($action, Cleaning::actions($finding), true)) {
                throw new HttpException(Lang::get('cleaning.error.action'), 400);
            }
            $value = null;
            if ($action === 'fill_value') {
                $value = $values[$finding['id']] ?? '';
                $value = is_string($value) ? trim($value) : '';
                if ($value === '' || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > self::VALUE_LENGTH
                    || preg_match('/\p{Cc}/u', $value)) {
                    Flash::add('error', Lang::get('cleaning.error.value', ['max' => self::VALUE_LENGTH]));
                    Response::redirect('/cleaning/' . $job['id']);
                }
            }
            $changes = $changes || $action !== 'keep';
            $decisions[$finding['id']] = ['action' => $action, 'value' => $value];
        }
        if (!$changes) {
            Flash::add('error', Lang::get('cleaning.error.no_changes'));
            Response::redirect('/cleaning/' . $job['id']);
        }
        try {
            $result = $this->withoutSession(
                fn (): array => DatasetCleaner::apply($this->userId(), $job, $dataset, $findings, $decisions),
            );
            Flash::add('success', Lang::get('cleaning.applied', [
                'before' => number_format((float) $dataset['row_count'], 0, ',', '.'),
                'after' => number_format($result['rows'], 0, ',', '.'),
            ]));
        } catch (ImportException $exception) {
            Flash::add('error', $exception->getMessage());
        }
        Response::redirect('/datasets/' . $job['dataset_id']);
    }

    public function cancel(): void
    {
        $job = $this->pendingJob();
        (new Cleaning())->cancel((int) $job['id']);
        Flash::add('success', Lang::get('cleaning.cancelled'));
        Response::redirect('/datasets/' . $job['dataset_id']);
    }

    /** Libera la sesión mientras trabaja Python, para no bloquear otras pestañas. */
    private function withoutSession(callable $work): mixed
    {
        session_write_close();
        try {
            return $work();
        } finally {
            session_start();
        }
    }

    private function pendingJob(): array
    {
        $job = (new Cleaning())->findEditable($this->routeId(), $this->userId()) ?? throw $this->notFound();
        if ($job['status'] !== 'awaiting_confirmation' || $job['current_version_id'] !== $job['input_version_id']) {
            Flash::add('error', Lang::get('cleaning.error.changed'));
            Response::redirect('/datasets/' . $job['dataset_id']);
        }

        return $job;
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

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Lang;
use App\Core\Response;
use App\Models\Folder;
use App\Models\FolderException;

/** Carpetas propias de «Mis datos». */
final class FolderController extends Controller
{
    public function index(): void
    {
        $this->show(null);
    }

    public function open(): void
    {
        $this->show($this->routeId());
    }

    public function store(): void
    {
        $parentId = $this->postedId('parent');
        $this->attempt('folders.created', function () use ($parentId): void {
            (new Folder())->create($this->ownerId(), $parentId, $this->postedText('name'));
        });
        Response::redirect($this->urlOf($parentId));
    }

    public function edit(): void
    {
        $id = $this->routeId();
        $folders = $this->foldersWith($id);
        $excluded = Folder::withDescendants($folders, $id);
        $parentId = $folders[$id]['parent_id'];

        $this->render('folders/edit', [
            'title' => Lang::get('folders.options_of', ['name' => $folders[$id]['name']]),
            'folder' => $folders[$id],
            'targets' => array_values(array_filter(
                Folder::tree($folders),
                static fn (array $folder): bool => !in_array($folder['id'], $excluded, true),
            )),
            'parentName' => $parentId === null ? Lang::get('folders.title') : $folders[$parentId]['name'],
            'breadcrumbs' => $this->breadcrumbs($folders, $id, Lang::get('folders.options')),
        ]);
    }

    public function rename(): void
    {
        $id = $this->routeId();
        $this->foldersWith($id);
        $done = $this->attempt('folders.renamed', function () use ($id): void {
            (new Folder())->rename($this->ownerId(), $id, $this->postedText('name'));
        });
        Response::redirect("/folders/$id" . ($done ? '' : '/edit'));
    }

    public function move(): void
    {
        $id = $this->routeId();
        $this->foldersWith($id);
        $target = $this->postedId('target');
        $done = $this->attempt('folders.moved', function () use ($id, $target): void {
            (new Folder())->move($this->ownerId(), $id, $target);
        });
        // Al arrastrar, se vuelve a la carpeta que se estaba viendo.
        if ($this->request->post('from') !== null) {
            Response::redirect($this->urlOf($this->postedId('from')));
        }
        Response::redirect("/folders/$id" . ($done ? '' : '/edit'));
    }

    public function destroy(): void
    {
        $id = $this->routeId();
        $parentId = $this->foldersWith($id)[$id]['parent_id'];
        $this->attempt('folders.deleted', function () use ($id): void {
            (new Folder())->delete($this->ownerId(), $id);
        });
        Response::redirect($this->urlOf($parentId));
    }

    private function show(?int $id): void
    {
        $model = new Folder();
        $folders = $id === null ? $model->allOf($this->ownerId()) : $this->foldersWith($id);

        $this->render('folders/index', [
            'title' => $id === null ? Lang::get('folders.title') : $folders[$id]['name'],
            'folderId' => $id,
            'folders' => $folders,
            'children' => Folder::children($folders, $id),
            'datasets' => $model->datasetsIn($this->ownerId(), $id),
            'breadcrumbs' => $this->breadcrumbs($folders, $id),
        ]);
    }

    private function breadcrumbs(array $folders, ?int $id, ?string $last = null): array
    {
        $crumbs = [['label' => Lang::get('folders.title'), 'url' => '/folders']];
        foreach (Folder::path($folders, $id) as $folder) {
            $crumbs[] = ['label' => $folder['name'], 'url' => '/folders/' . $folder['id']];
        }
        if ($last !== null) {
            $crumbs[] = ['label' => $last, 'url' => null];
        } else {
            $crumbs[array_key_last($crumbs)]['url'] = null;
        }

        return $crumbs;
    }

    private function attempt(string $success, callable $work): bool
    {
        try {
            $work();
        } catch (FolderException $exception) {
            Flash::add('error', $exception->getMessage());
            return false;
        }
        Flash::add('success', Lang::get($success));
        return true;
    }

    /** Carpetas del usuario; 404 si la indicada no es suya. */
    private function foldersWith(int $id): array
    {
        $folders = (new Folder())->allOf($this->ownerId());
        return isset($folders[$id]) ? $folders : throw $this->notFound();
    }

    private function urlOf(?int $id): string
    {
        $exists = $id !== null && isset((new Folder())->allOf($this->ownerId())[$id]);
        return $exists ? "/folders/$id" : '/folders';
    }

    private function routeId(): int
    {
        $id = filter_var($this->request->parameter('id'), FILTER_VALIDATE_INT);
        return $id === false ? throw $this->notFound() : $id;
    }

    private function postedId(string $key): ?int
    {
        $value = $this->postedText($key);
        if ($value === '') {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT);
        return $id === false ? throw $this->notFound() : $id;
    }

    private function postedText(string $key): string
    {
        $value = $this->request->post($key, '');
        return is_string($value) ? $value : '';
    }

    private function notFound(): HttpException
    {
        return new HttpException(Lang::get('folders.error.not_found'), 404);
    }

    private function ownerId(): int
    {
        return (int) Auth::id();
    }
}

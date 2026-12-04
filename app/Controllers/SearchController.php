<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Lang;
use App\Models\Dataset;
use App\Models\Search;
use App\Services\FileInspector;

/** Buscador de archivos propios y compartidos. */
final class SearchController extends Controller
{
    public function index(): void
    {
        $model = new Search();
        $countries = $model->countries();
        $sources = $model->sources();
        $query = trim($this->text('q'));
        $format = $this->text('format');
        $country = $this->text('country', Search::DEFAULT_COUNTRY);
        $source = $this->text('source');
        $filters = [
            'q' => mb_check_encoding($query, 'UTF-8') ? mb_substr($query, 0, 100) : '',
            'format' => in_array($format, FileInspector::FORMATS, true) ? $format : '',
            'country' => isset($countries[$country]) ? $country : '',
            'year' => Dataset::year($this->text('year')),
            'source' => isset($sources[$source]) ? $source : '',
        ];
        $page = max(1, (int) filter_var($this->text('page', '1'), FILTER_VALIDATE_INT));
        $result = $model->find((int) Auth::id(), $filters, $page);
        $pages = max(1, (int) ceil($result['total'] / Search::PAGE_SIZE));
        $this->render('search/index', [
            'title' => Lang::get('search.title'),
            'filters' => $filters,
            'countries' => $countries,
            'sources' => $sources,
            'total' => $result['total'],
            'rows' => $result['rows'],
            'currentPage' => min($page, $pages),
            'pages' => $pages,
            'userId' => (int) Auth::id(),
        ]);
    }

    private function text(string $key, string $default = ''): string
    {
        $value = $_GET[$key] ?? $default;
        return is_string($value) ? $value : $default;
    }
}

<?php

use App\Core\Lang;
use App\Core\Security;
use App\Models\Dataset;
use App\Models\Search;
use App\Services\FileInspector;

$e = static fn (mixed $value): string => Security::escape($value);
$link = static fn (int $number): string => $e(Security::url('/search') . '?' . http_build_query($filters + ['page' => $number]));
?>
<h1><?= $e($title) ?></h1>
<p><?= $e(Lang::get('search.help')) ?></p>
<form class="card mb-3" method="get" action="<?= $e(Security::url('/search')) ?>">
    <div class="row g-3">
        <div class="col-12">
            <label class="mb-1" for="searchText"><?= $e(Lang::get('search.name')) ?></label>
            <input class="w-100" id="searchText" type="search" name="q" maxlength="100" value="<?= $e($filters['q']) ?>">
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="mb-1" for="searchCountry"><?= $e(Lang::get('details.country')) ?></label>
            <select class="form-select" id="searchCountry" name="country">
                <option value=""><?= $e(Lang::get('search.any_country')) ?></option>
                <?php foreach ($countries as $code => $country): ?>
                    <option value="<?= $e($code) ?>"<?= $code === $filters['country'] ? ' selected' : '' ?>><?= $e($country['name_es']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-sm-6 col-lg-3">
            <label class="mb-1" for="searchSource"><?= $e(Lang::get('details.source')) ?></label>
            <select class="form-select" id="searchSource" name="source">
                <option value=""><?= $e(Lang::get('search.any')) ?></option>
                <?php foreach ($sources as $code => $source): ?>
                    <option value="<?= $e($code) ?>"<?= $code === $filters['source'] ? ' selected' : '' ?>><?= $e($code === Dataset::NO_SOURCE ? Lang::get('details.no_source') : $source['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-3">
            <label class="mb-1" for="searchYear"><?= $e(Lang::get('search.year')) ?></label>
            <input class="w-100" id="searchYear" type="number" name="year" min="<?= Dataset::MIN_YEAR ?>" max="<?= Dataset::MAX_YEAR ?>" value="<?= $e($filters['year'] ?? '') ?>">
        </div>
        <div class="col-6 col-lg-3">
            <label class="mb-1" for="searchFormat"><?= $e(Lang::get('search.format')) ?></label>
            <select class="form-select" id="searchFormat" name="format">
                <option value=""><?= $e(Lang::get('search.any')) ?></option>
                <?php foreach (FileInspector::FORMATS as $format): ?>
                    <option value="<?= $format ?>"<?= $format === $filters['format'] ? ' selected' : '' ?>><?= strtoupper($format) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="form-actions mt-3"><button type="submit"><?= $e(Lang::get('search.submit')) ?></button></div>
</form>
<p role="status"><?= $e(Lang::get('search.total', ['count' => $total])) ?></p>
<?php if ($rows === []): ?>
    <p><?= $e(Lang::get('search.empty')) ?></p>
<?php else: ?>
    <div class="table-wrap table-responsive">
        <table>
            <thead>
                <tr>
                    <?php foreach (['search.name', 'details.country', 'details.years', 'details.source', 'search.format', 'search.owner'] as $key): ?>
                        <th><?= $e(Lang::get($key)) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="text-break"><a href="<?= $e(Security::url('/datasets/' . $row['id'])) ?>"><?= $e($row['title']) ?></a></td>
                        <td><?= $e($row['country'] ?? Lang::get('details.no_country')) ?></td>
                        <td><?= $e(Dataset::yearsText($row)) ?></td>
                        <td><?= $e($row['source_code'] === Dataset::NO_SOURCE ? Lang::get('details.no_source') : $row['source']) ?></td>
                        <td><?= strtoupper($e($row['format_code'])) ?></td>
                        <td class="text-break"><?= $e((int) $row['owner_id'] === $userId ? Lang::get('search.me') : $row['owner_name']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="pagination" aria-label="<?= $e(Lang::get('search.pages')) ?>">
            <?php if ($currentPage > 1): ?><a href="<?= $link($currentPage - 1) ?>"><?= $e(Lang::get('search.previous')) ?></a><?php endif; ?>
            <span><?= $e(Lang::get('search.page', ['page' => $currentPage, 'pages' => $pages])) ?></span>
            <?php if ($currentPage < $pages): ?><a href="<?= $link($currentPage + 1) ?>"><?= $e(Lang::get('search.next')) ?></a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>

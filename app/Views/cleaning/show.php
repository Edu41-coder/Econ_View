<?php

use App\Core\Lang;
use App\Core\Security;
use App\Models\Cleaning;

$e = static fn (mixed $value): string => Security::escape($value);
$number = static fn (mixed $value): string => number_format((float) $value, 0, ',', '.');
$url = $e(Security::url('/cleaning/' . $job['id']));
$token = '<input type="hidden" name="_token" value="' . $e(Security::csrfToken()) . '">';
$action = static function (array $finding, string $name): string {
    $special = "cleaning.action.{$finding['finding_type']}.$name";
    return Lang::get($special) === $special ? Lang::get("cleaning.action.$name") : Lang::get($special);
};
?>
<h1><?= $e($title) ?></h1>
<p class="text-break"><?= $e(Lang::get('cleaning.intro', ['name' => $job['title'], 'rows' => $number($job['manifest']['rows'] ?? 0), 'columns' => $number($job['manifest']['columns'] ?? 0)])) ?></p>
<p><?= $e(Lang::get('cleaning.safe')) ?></p>
<?php if (($job['manifest']['total'] ?? 0) > count($findings)): ?>
    <p><?= $e(Lang::get('cleaning.truncated', ['shown' => count($findings), 'total' => $number($job['manifest']['total'])])) ?></p>
<?php endif; ?>
<form method="post" action="<?= $url ?>" data-confirm="<?= $e(Lang::get('cleaning.confirm')) ?>"
      data-confirm-title="<?= $e(Lang::get('cleaning.apply')) ?>" data-confirm-accept="<?= $e(Lang::get('cleaning.apply')) ?>">
    <?= $token ?>
    <?php foreach ($findings as $finding):
        $id = $finding['id'];
        $column = trim((string) $finding['column_name']);
        $column = $column !== '' ? "«{$column}»" : Lang::get('cleaning.column_number', ['number' => (int) ($finding['details']['column'] ?? 0) + 1]);
        ?>
        <fieldset class="card mb-3" data-finding>
            <p class="mb-1 text-break"><strong><?= $e(Lang::get('cleaning.finding.' . $finding['finding_type'], [
                'column' => $column,
                'count' => $number($finding['affected_count']),
                'percent' => number_format((float) ($finding['details']['percent'] ?? 0), 1, ',', '.'),
            ])) ?></strong></p>
            <?php if (!empty($finding['details']['examples'])): ?>
                <p class="mb-1 text-break"><?= $e(Lang::get('cleaning.examples', ['examples' => implode(' · ', $finding['details']['examples'])])) ?></p>
            <?php endif; ?>
            <label class="mb-1" for="action<?= $id ?>"><?= $e(Lang::get('cleaning.what')) ?></label>
            <select class="form-select" id="action<?= $id ?>" name="action[<?= $id ?>]">
                <?php foreach (Cleaning::actions($finding) as $name): ?>
                    <option value="<?= $name ?>"><?= $e($action($finding, $name)) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (in_array('fill_value', Cleaning::actions($finding), true)): ?>
                <div class="mt-2" data-value>
                    <label class="mb-1" for="value<?= $id ?>"><?= $e(Lang::get($finding['finding_type'] === 'invalid_column_name' ? 'cleaning.new_name' : 'cleaning.value')) ?></label>
                    <input class="w-100" id="value<?= $id ?>" name="value[<?= $id ?>]" maxlength="200" autocomplete="off">
                </div>
            <?php endif; ?>
        </fieldset>
    <?php endforeach; ?>
    <div class="form-actions">
        <button class="btn btn-outline-secondary" type="submit" form="cancelCleaning"><?= $e(Lang::get('cleaning.cancel')) ?></button>
        <button type="submit"><?= $e(Lang::get('cleaning.apply')) ?></button>
    </div>
</form>
<form id="cancelCleaning" method="post" action="<?= $url ?>/cancel"><?= $token ?></form>

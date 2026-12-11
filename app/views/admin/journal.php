<?php
/**
 * @var \app\model\AuditEntry[] $entries
 * @var array<int,string> $users
 * @var array $filters
 * @var int $total @var int $page @var int $pages
 */
use app\model\AuditEntry;

$pageUrl = static fn (int $p): string => query_url('/admin/journal', $filters + ['page' => $p]);
?>
<h1>Journal</h1>

<form class="form-panel" method="get" action="/admin/journal">
    <div class="field">
        <label for="action">Action</label>
        <select id="action" name="action">
            <option value="">Toutes</option>
            <?php foreach (AuditEntry::LABELS as $value => $label) { ?>
                <option value="<?= e($value) ?>"<?= ($filters['action'] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="field">
        <label for="user">Utilisateur (auteur ou compte visé)</label>
        <select id="user" name="user">
            <option value="">Tous</option>
            <?php foreach ($users as $id => $label) { ?>
                <option value="<?= e($id) ?>"<?= ($filters['user'] ?? 0) === $id ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php } ?>
        </select>
    </div>
    <div class="field">
        <label for="du">Du</label>
        <input id="du" name="du" type="date" value="<?= e($filters['du'] ?? '') ?>">
    </div>
    <div class="field">
        <label for="au">Au</label>
        <input id="au" name="au" type="date" value="<?= e($filters['au'] ?? '') ?>">
    </div>
    <button type="submit" class="btn">Filtrer</button>
    <a class="btn btn-secondary" href="/admin/journal">Réinitialiser</a>
</form>

<?php if (!$entries) { ?>
    <p>Aucune entrée pour ces critères.</p>
<?php } else { ?>
    <div style="overflow-x: auto">
    <table>
        <thead><tr><th>Date (UTC)</th><th>Action</th><th>Auteur</th><th>Élément</th><th>Détails</th></tr></thead>
        <tbody>
        <?php foreach ($entries as $entry) { ?>
            <tr>
                <td><?= e(date_fr($entry->createdAt)) ?></td>
                <td><?= e($entry->actionLabel()) ?></td>
                <td><?= e($entry->userName ?? '—') ?></td>
                <td><?= e(AuditEntry::ENTITY_LABELS[$entry->entity] ?? $entry->entity) ?><?= $entry->entityId ? ' #' . e($entry->entityId) : '' ?></td>
                <td><?= e($entry->details ?? '') ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
    </div>

    <nav class="pager" aria-label="Pagination">
        <?php if ($page > 1) { ?><a href="<?= e($pageUrl($page - 1)) ?>">&laquo; Précédent</a><?php } ?>
        <span>Page <?= e($page) ?> / <?= e($pages) ?> (<?= e($total) ?> entrées)</span>
        <?php if ($page < $pages) { ?><a href="<?= e($pageUrl($page + 1)) ?>">Suivant &raquo;</a><?php } ?>
    </nav>
<?php } ?>

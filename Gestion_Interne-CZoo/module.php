<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/permissions.php';
require_once __DIR__ . '/includes/module-data.php';

$module = $module ?? '';
if ($module === '' || !preg_match('/^[a-z0-9-]+$/', $module)) {
    http_response_code(404);
    exit('Module introuvable.');
}
require_permission(module_permission($module));

$db = Database::getInstance();
$pdo = $db->getConnection();
$user = current_user();
$canCreate = has_permission($module . '.create');
$pageData = internal_module_page_data($pdo, $module, $canCreate);
$canCreate = $canCreate && $pageData['fields'] !== [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canCreate) {
        http_response_code(403);
        exit('Création non autorisée.');
    }
    verify_csrf();
    try {
        $pdo->beginTransaction();
        $id = internal_create_module_record($pdo, $module, $_POST, (int) $user['id']);
        $db->recordAudit((int) $user['id'], $user['direction_name'], 'CREATE', $module, (string) $id, 'success');
        $pdo->commit();
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $exception->getMessage());
        redirect_internal($module . '/index.php');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Internal module save failure (' . $module . '): ' . $exception->getMessage());
        flash('error', 'L’enregistrement a échoué. Vérifiez les champs et réessayez.');
        redirect_internal($module . '/index.php');
    }
    flash('success', 'Élément créé.');
    redirect_internal($module . '/index.php');
}

$items = $pageData['items'];
$columns = $pageData['columns'];
$pageTitle = module_label($module);
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div><p class="eyebrow">Gestion métier</p><h1><?= e(module_label($module)) ?></h1><p class="muted">Données accessibles selon les permissions attribuées à votre compte.</p></div>
    <?php if ($canCreate): ?><div class="page-heading-actions"><a class="button primary" href="#create-item">+ Ajouter</a></div><?php endif; ?>
</div>
<section class="panel">
    <div class="panel-heading"><div><h2>Éléments enregistrés</h2><p class="table-caption">Enregistrements disponibles dans ce module.</p></div><span class="badge"><?= count($items) ?></span></div>
    <?php if (!$items): ?><div class="empty-state"><p class="muted">Aucune donnée enregistrée. Aucune donnée fictive n’est affichée.</p></div><?php else: ?>
        <div class="table-wrap"><table><thead><tr><?php foreach ($columns as $column): ?><th><?= e($column['label']) ?></th><?php endforeach; ?></tr></thead><tbody>
        <?php foreach ($items as $item): ?><tr><?php foreach ($columns as $column): ?><td><?php if ($column['key'] === 'download' && has_permission('documents.download')): ?><a href="<?= e(internal_url('documents/download.php?id=' . (int) $item['id'])) ?>">Télécharger</a><?php elseif ($column['key'] === 'download'): ?>Non autorisé<?php else: ?><?= e((string) ($item[$column['key']] ?? '—')) ?><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<?php if ($pageData['generic']): ?><p class="muted">Ce module utilise le registre générique actuel. Son modèle métier détaillé n’est pas défini dans les migrations.</p><?php endif; ?>
<?php if ($module === 'administration' && has_permission('admin.users')): ?>
<p><a class="button" href="<?= e(internal_url('administration/users.php')) ?>">Gérer les comptes directeurs</a></p>
<?php endif; ?>
<?php if ($canCreate): ?>
<section class="panel" id="create-item">
    <h2>Créer un élément</h2>
    <p class="table-caption">Les champs sont enregistrés dans le module <?= e(module_label($module)) ?>.</p>
    <form method="post" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php foreach ($pageData['fields'] as $field): ?>
            <label for="item-<?= e($field['name']) ?>"><?= e($field['label']) ?>
                <?php if ($field['type'] === 'textarea'): ?>
                    <textarea id="item-<?= e($field['name']) ?>" name="<?= e($field['name']) ?>" rows="4"<?= $field['max_length'] ? ' maxlength="' . (int) $field['max_length'] . '"' : '' ?>></textarea>
                <?php elseif ($field['type'] === 'select'): ?>
                    <select id="item-<?= e($field['name']) ?>" name="<?= e($field['name']) ?>"<?= $field['required'] ? ' required' : '' ?>>
                        <option value=""><?= $field['required'] ? 'Sélectionner' : 'Aucun' ?></option>
                        <?php foreach ($field['options'] as $option): ?><option value="<?= e($option['value']) ?>"><?= e($option['label']) ?></option><?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <input id="item-<?= e($field['name']) ?>" name="<?= e($field['name']) ?>" type="<?= e($field['type']) ?>"<?= $field['max_length'] ? ' maxlength="' . (int) $field['max_length'] . '"' : '' ?><?= $field['type'] === 'number' ? ' step="' . e($field['step'] ?? '1') . '"' : '' ?><?= $field['name'] === 'priority' ? ' min="1" max="5"' : ($field['type'] === 'number' && $field['name'] !== 'amount' ? ' min="0"' : '') ?><?= $field['required'] ? ' required' : '' ?>>
                <?php endif; ?>
            </label>
        <?php endforeach; ?>
        <div class="form-actions"><button class="button primary" type="submit">Enregistrer</button></div>
    </form>
</section>
<?php endif; ?>
<?php if (!$canCreate && $pageData['fields'] !== []): ?><p class="muted">Votre rôle autorise la consultation, mais pas la création d’éléments dans ce module.</p><?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php

include('../../../inc/includes.php');

Session::checkLoginUser();

$users_id = (int) ($_GET['users_id'] ?? $_POST['users_id'] ?? 0);
if ($users_id <= 0) {
    Html::displayErrorAndDie('Usuario no válido.', true);
}

$user = new User();
if (!$user->getFromDB($users_id)) {
    Html::displayNotFoundError();
}

$items = PluginDeliverynotesNote::getAssignedItemsForUser($users_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_pdf'])) {
    Session::checkCSRF($_POST);

    $noteType = (string) ($_POST['note_type'] ?? 'delivery');
    $selectedIndexes = array_map('intval', $_POST['selected_items'] ?? []);

    $chosenItems = [];
    foreach ($selectedIndexes as $idx) {
        if (isset($items[$idx])) {
	     $chosenItems[] = $items[$idx];
	}
    }

    $noteTitles = [
	'delivery' => 'Nota de entrega de equipos',
        'exchange' => 'Acta de cambio de equipo',
        'return'   => 'Acta de devolución / regreso de equipo',
    ];
    $docTitle = $noteTitles[$noteType] ?? 'Nota de operación';
    $userName = htmlspecialchars((string) $user->getFriendlyName(), ENT_QUOTES, 'UTF-8');
    $userLogin = htmlspecialchars((string) ($user->fields['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $issueDate = date('d/m/Y H:i');
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars($docTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <style>
            @page { size: letter; margin: 14mm; }
            body { font-family: Arial, sans-serif; color: #1f2937; margin: 0; padding: 20px; font-size: 13px; }
            .toolbar { margin-bottom: 18px; display: flex; gap: 10px; }
            .btn { padding: 8px 14px; border: 1px solid #1f2937; background: #1f2937; color: #fff; text-decoration: none; cursor: pointer; border-radius: 4px; font-size: 13px; }
            .btn-secondary { background: #fff; color: #1f2937; }
            .doc-header { border-bottom: 2px solid #1f2937; padding-bottom: 10px; margin-bottom: 16px; display: flex; justify-content: space-between; }
            .doc-title { margin: 0; font-size: 20px; }
            .meta { margin-bottom: 16px; line-height: 1.5; }
            table.items { width: 100%; border-collapse: collapse; margin-bottom: 28px; }
            table.items th, table.items td { border: 1px solid #9ca3af; padding: 7px 9px; text-align: left; }
            table.items th { background: #f3f4f6; }
            table.items tr { break-inside: avoid; page-break-inside: avoid; }
            .signatures { width: 100%; border-collapse: collapse; margin-top: 36px; break-inside: avoid; page-break-inside: avoid; }
            .signatures td { width: 33.33%; text-align: center; vertical-align: bottom; padding: 36px 12px 6px; border-bottom: 1px solid #374151; }
            .sig-labels td { border-bottom: none; padding-top: 6px; font-size: 12px; color: #4b5563; }
            @media print {
                body { padding: 0; }
                .toolbar { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="toolbar">
            <button type="button" class="btn" onclick="window.print()">Imprimir / Guardar como PDF</button>
            <a href="?users_id=<?= $users_id ?>" class="btn btn-secondary">Volver a selección</a>
        </div>

        <div class="doc-header">
            <div>
                <h1 class="doc-title"><?= htmlspecialchars($docTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <div>Control de activos asignados</div>
            </div>
            <div><strong>Fecha:</strong> <?= htmlspecialchars($issueDate, ENT_QUOTES, 'UTF-8') ?></div>
        </div>

        <div class="meta">
            <div><strong>Usuario:</strong> <?= $userName ?> (<?= $userLogin ?>) — <strong>ID:</strong> <?= $users_id ?></div>
        </div>

        <table class="items">
            <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Nombre</th>
                    <th>Serial</th>
                    <th>Inventario</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($chosenItems)): ?>
                    <tr><td colspan="5">No se seleccionaron equipos para esta nota.</td></tr>
                <?php else: ?>
                    <?php foreach ($chosenItems as $asset): ?>
                        <tr>
                            <td><?= htmlspecialchars($asset['type_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($asset['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($asset['serial'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($asset['otherserial'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($asset['state'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <table class="signatures">
            <tr>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            <tr class="sig-labels">
                <td>Entrega / Soporte TI</td>
                <td>Recibe / Usuario</td>
                <td>Conformidad / Supervisión</td>
            </tr>
        </table>
    </body>
    </html>
    <?php
    exit;

}

Html::header(
    PluginDeliverynotesNote::getTypeName(Session::getPluralNumber()),
    $_SERVER['PHP_SELF'],
    'admin',
    'user'
);

echo '<div class="card">';
echo '<div class="card-header"><h3>Generar nota - ' . htmlspecialchars($user->getFriendlyName(), ENT_QUOTES, 'UTF-8') . '</h3></div>';
echo '<div class="card-body">';
echo '<form method="post" action="" target="_blank">';
echo Html::hidden('users_id', ['value' => $users_id]);

echo '<div class="mb-3">';
echo '<label class="form-label"><strong>Tipo de nota</strong></label>';
echo '<select name="note_type" class="form-select" style="max-width: 320px;">';
echo '<option value="delivery">Nota de entrega</option>';
echo '<option value="exchange">Cambio de equipo</option>';
echo '<option value="return">Regreso / Devolución</option>';
echo '</select>';
echo '</div>';

echo '<h5>Equipos asignados al usuario</h5>';

if (empty($items)) {
    echo '<p>Este usuario no tiene activos asignados actualmente.</p>';
} else {
    echo '<table class="table table-striped table-hover">';
    echo '<thead><tr>';
    echo '<th>Incluir</th>';
    echo '<th>Tipo</th>';
    echo '<th>Nombre</th>';
    echo '<th>Serial</th>';
    echo '<th>Inventario</th>';
    echo '<th>Estado</th>';
    echo '</tr></thead><tbody>';

    foreach ($items as $idx => $asset) {
        echo '<tr>';
        echo '<td><input type="checkbox" name="selected_items[]" value="' . $idx . '" checked></td>';
        echo '<td>' . htmlspecialchars($asset['type_name'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['name'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['serial'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['otherserial'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['state'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
}

echo '<button type="submit" name="generate_pdf" value="1" class="btn btn-primary mt-3">Generar vista / PDF</button>';
echo '</form>';
echo '</div>';
echo '</div>';

Html::footer();

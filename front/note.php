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
        'exit'     => 'Orden de salida de equipos',
        'return'   => 'Acta de devolución / regreso de equipo',
    ];
    $docTitle = $noteTitles[$noteType] ?? 'Nota de operación';

    $userName = htmlspecialchars((string) $user->getFriendlyName(), ENT_QUOTES, 'UTF-8');
    $userLogin = htmlspecialchars((string) ($user->fields['name'] ?? ''), ENT_QUOTES, 'UTF-8');
    $issueDate = date('d/m/Y H:i');

    $introTexts = [
        'delivery' => "Por medio de la presente acta, se hace entrega de los siguientes equipos asignados a {$userName} para el desempeño de sus funciones.",
        'exit'     => "Por medio de la presente orden, se autoriza y hace constar la salida de las instalaciones de la empresa de los siguientes equipos vinculados a {$userName}.",
        'return'   => "Por medio de la presente acta, se hace constar la devolución / regreso de los siguientes equipos por parte de {$userName} al departamento correspondiente.",
    ];
    $introText = htmlspecialchars($introTexts[$noteType] ?? $introTexts['delivery'], ENT_QUOTES, 'UTF-8');

    $closingTexts = [
	            'delivery' => "El trabajador manifiesta que la dotación de equipo aquí entregada es y será propiedad de la empresa en todo momento; en caso de terminación del uso o asignación de un equipo nuevo, se compromete a devolverla, y en caso de daño parcial o total deberá llevarla al departamento correspondiente para su evaluación.",
		            'exit'     => "Se deja constancia de que los equipos detallados quedan autorizados para salir de las instalaciones de la empresa bajo responsabilidad de traslado y custodia, debiendo reportarse cualquier novedad o retorno al área correspondiente.",
			            'return'   => "Se hace constar que los equipos devueltos son entregados al área correspondiente para su revisión física y operativa al momento del registro, quedando asentada su recepción en esta acta.",
    ];
    $closingText = htmlspecialchars($closingTexts[$noteType] ?? $closingTexts['delivery'], ENT_QUOTES, 'UTF-8');

    $logoFile = 'logo.png';
        $logoDiskPath = GLPI_ROOT . '/public/pics/logos/' . basename($logoFile);
        $logoSrc = '';

    if (is_file($logoDiskPath) && is_readable($logoDiskPath)) {
        $ext = strtolower(pathinfo($logoDiskPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'png'  => 'image/png',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
        ];
        $mime = $mimeMap[$ext] ?? 'image/png';
        $logoSrc = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoDiskPath));
    }
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars($docTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <style>
	    @page { size: letter; margin: 12mm; }
	    * { box-sizing: border-box; } 
            body { font-family: Arial, sans-serif; color: #1f2937; margin: 0; padding: 0; font-size: 12.5px; }
            .toolbar { margin-bottom: 18px; display: flex; gap: 10px; }
            .btn { padding: 8px 14px; border: 1px solid #002cb1; background: #002cb1; color: #fff; text-decoration: none; cursor: pointer; border-radius: 4px; font-size: 13px; }
            .btn-secondary { background: #fff; color: #1f2937; border-color: #9ca3af; }
            .doc-header { border-bottom: 2px solid #002cb1; padding-bottom: 12px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
            .header-left { display: flex; align-items: center; gap: 14px; }
            .doc-logo { max-height: 56px; max-width: 170px; object-fit: contain; }
            .doc-title { margin: 0; font-size: 20px; color: #111827; }
            .header-right { text-align: right; font-size: 12.5px; }
            .meta { margin-bottom: 12px; line-height: 1.5; }
	    .intro { margin-bottom: 16px; line-height: 1.5; }
	    .closing-note { margin: 14px 0 24px; line-height: 1.5; font-size: 12.5px; color: #374151; break-inside: avoid; page-break-inside: avoid; }
            table.items { width: 100%; border-collapse: collapse; margin-bottom: 18px; table-layout: fixed; }
            table.items th, table.items td { border: 1px solid #9ca3af; padding: 6px 8px; text-align: left; word-wrap: break-word; overflow-wrap: break-word; }
            table.items th { background: #f3f4f6; }
            table.items tr { break-inside: avoid; page-break-inside: avoid; }
            .signatures { width: 100%; border-collapse: collapse; margin-top: 28px; break-inside: avoid; page-break-inside: avoid; }
            .signatures td { width: 33.33%; text-align: center; vertical-align: bottom; padding: 28px 10px 6px; border: none; }
            .sig-line { width: 190px; max-width: 100%; height: 1px; border-bottom: 1px solid #1f2937; margin: 0 auto 7px; }
            .sig-label { font-size: 12px; color: #374151; }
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
            <div class="header-left">
		<?php if ($logoSrc !== ''): ?>
		    <img src="<?= $logoSrc ?>" alt="Logo" class="doc-logo">
		<?php endif; ?>
		<div>
		    <h1 class="doc-title"><?= htmlspecialchars($docTitle, ENT_QUOTES, 'UTF-8') ?></h1>
		    <div>Control de activos asignados</div>
                </div>
            </div>
            <div class="header-right">
	        <div><strong>Fecha:</strong> <?= htmlspecialchars($issueDate, ENT_QUOTES, 'UTF-8') ?></div>
	    </div>
	</div>

	<div class="meta">
	    <div><strong>Usuario:</strong> <?= $userName ?> (<?= $userLogin ?>) — <strong>ID:</strong> <?= $users_id ?></div>
	</div>

	<p class="intro"><?= $introText ?></p>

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

	<p class="closing-note"><?= $closingText ?></p>

        <table class="signatures">
            <tr>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-label">Entrega / Soporte TI</div>
                </td>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-label">Recibe / Usuario</div>
                </td>
                <td>
                    <div class="sig-line"></div>
                    <div class="sig-label">Conformidad / Supervisión</div>
                </td>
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
echo '<option value="exit">Orden de salida</option>';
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

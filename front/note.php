<?php

include('../../../inc/includes.php');

Session::checkLoginUser();

Session::checkRight('user', READ);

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
    $itemCount = count($chosenItems);
    $isCompact = $itemCount >= 7;
    $isRoomy = $itemCount <= 4;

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
        'exit'     => "Por medio de la presente orden, se autoriza la salida de las instalaciones de la empresa de los siguientes equipos asignados a {$userName}.",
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

    $companyRif = 'RIF: J-30898736-0';
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars($docTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <style>
            @page { size: letter; margin: 10mm; }
            * { box-sizing: border-box; }
            body {
                font-family: Arial, sans-serif;
                color: #1f2937;
                margin: 0;
                padding: 20px;
                font-size: 18px;
            }
            .page-sheet.compact-sheet .meta,
            .page-sheet.compact-sheet .intro,
            .page-sheet.compact-sheet .closing-note {
                margin: 10px 0;
            }
            .page-sheet.compact-sheet table.items {
                margin-top: 10px;
                margin-bottom: 10px;
            }
            .doc-bottom {
                margin-top: 12px;
                padding-top: 10px;
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .toolbar { margin-bottom: 16px; display: flex; gap: 10px; }
            .btn { padding: 8px 14px; border: 1px solid #002cb1; background: #002cb1; color: #fff; text-decoration: none; cursor: pointer; border-radius: 4px; font-size: 13px; }
            .btn-secondary { background: #fff; color: #1f2937; border-color: #9ca3af; }
            .doc-header { border-bottom: 2px solid #002cb1; padding-bottom: 30px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
            .header-left { display: flex; align-items: center; gap: 14px; }
            .doc-logo { max-height: 54px; max-width: 160px; object-fit: contain; }
            .doc-title { margin: 0; font-size: 25px; color: #111827; }
            .header-right { text-align: right; font-size: 14px; }
            .meta { margin: 50px 0 50px; line-height: 1.6; font-size: 18px; }
            .intro { margin: 0 0 50px; line-height: 1.65; font-size: 18px; }
            table.items { width: 100%; border-collapse: collapse; margin-top: 50px; margin-bottom: 50px; table-layout: fixed; }
            table.items th, table.items td { border: 1px solid #9ca3af; padding: 8px 8px; text-align: left; word-wrap: break-word; overflow-wrap: break-word; font-size: 12.5px; }
            table.items th {
                background: #e8efff;
                color: #002cb1;
                font-weight: 700;
                border-bottom: 2px solid #002cb1;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            table.items tr { break-inside: avoid; page-break-inside: avoid; }
            .closing-note { margin: 50px 0 50px; line-height: 1.65; font-size: 18px; color: #374151; break-inside: avoid; page-break-inside: avoid; }
            .footer-brand {
                padding: 12px 0;
                border-top: 1px solid #d1d5db;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
            }
            .footer-brand-logo {
                max-height: 92px;
                max-width: 260px;
                object-fit: contain;
            }
            .footer-rif {
                font-size: 15px;
                font-weight: bold;
                color: #1f2937;
                text-align: right;
            }
            .signatures { width: 100%; border-collapse: collapse; margin-top: 28px; }
            .signatures td { width: 33.33%; text-align: center; vertical-align: bottom; padding: 24px 10px 4px; border: none; }
            .sig-line { width: 185px; max-width: 100%; height: 1px; border-bottom: 1px solid #1f2937; margin: 0 auto 7px; }
            .sig-label { font-size: 13.5px; color: #374151; }
            @media print {
                body { padding: 0; }
                .toolbar { display: none; }
                .page-sheet.roomy-sheet,
                .page-sheet.spacious-sheet,
                .page-sheet.compact-sheet {
                    min-height: 259mm;
                    display: grid;
                    grid-template-columns: minmax(0, 1fr);
                    grid-template-rows: auto auto auto minmax(min-content, 1fr) auto;
                }
                .doc-header { padding-bottom: 16px; margin-bottom: 12px; gap: 12px; }
                .header-left { gap: 12px; }
                .doc-logo { max-height: 50px; max-width: 145px; }
                .doc-title { font-size: 22px; }
                .header-right { font-size: 12px; }
                .meta { margin: 18px 0; line-height: 1.45; font-size: 14px; }
                .intro { margin: 0 0 18px; line-height: 1.5; font-size: 14px; }
                table.items { height: 100%; margin: 0; break-after: avoid-page; page-break-after: avoid; }
                table.items th,
                table.items td { padding: 7px; font-size: 12px; line-height: 1.3; vertical-align: middle; }
                .closing-section { padding-top: 4mm; break-inside: avoid-page; page-break-inside: avoid; }
                .closing-note { margin: 14px 0; line-height: 1.5; font-size: 13px; }
                .doc-bottom { margin-top: 12px; padding-top: 10px; }
                .footer-brand { padding: 10px 0; gap: 12px; }
                .footer-brand-logo { max-height: 68px; max-width: 210px; }
                .footer-rif { font-size: 13px; }
                .signatures { margin-top: 20px; }
                .signatures td { padding: 26px 8px 4px; }
                .sig-line { width: 175px; margin-bottom: 6px; }
                .sig-label { font-size: 12px; }
                .page-sheet.roomy-sheet .doc-header { padding-bottom: 20px; margin-bottom: 16px; gap: 16px; }
                .page-sheet.roomy-sheet .header-left { gap: 16px; }
                .page-sheet.roomy-sheet .doc-logo { max-height: 68px; max-width: 190px; }
                .page-sheet.roomy-sheet .doc-title { font-size: 28px; }
                .page-sheet.roomy-sheet .header-right { font-size: 14px; }
                .page-sheet.roomy-sheet .meta { margin: 22px 0; line-height: 1.5; font-size: 16px; }
                .page-sheet.roomy-sheet .intro { margin: 0 0 22px; line-height: 1.55; font-size: 16px; }
                .page-sheet.roomy-sheet table.items th,
                .page-sheet.roomy-sheet table.items td { padding: 12px 9px; font-size: 14px; line-height: 1.35; }
                .page-sheet.roomy-sheet .closing-note { margin: 18px 0; line-height: 1.55; font-size: 15px; }
                .page-sheet.roomy-sheet .doc-bottom { margin-top: 16px; padding-top: 12px; }
                .page-sheet.roomy-sheet .footer-brand { padding: 12px 0; gap: 16px; }
                .page-sheet.roomy-sheet .footer-brand-logo { max-height: 90px; max-width: 260px; }
                .page-sheet.roomy-sheet .footer-rif { font-size: 14px; }
                .page-sheet.roomy-sheet .signatures { margin-top: 28px; }
                .page-sheet.roomy-sheet .signatures td { padding: 32px 10px 4px; }
                .page-sheet.roomy-sheet .sig-line { width: 200px; margin-bottom: 8px; }
                .page-sheet.roomy-sheet .sig-label { font-size: 14px; }
                .page-sheet.compact-sheet .doc-header { padding-bottom: 8px; margin-bottom: 8px; gap: 10px; }
                .page-sheet.compact-sheet .header-left { gap: 8px; }
                .page-sheet.compact-sheet .doc-logo { max-height: 42px; max-width: 125px; }
                .page-sheet.compact-sheet .doc-title { font-size: 18px; }
                .page-sheet.compact-sheet .header-right { font-size: 11px; }
                .page-sheet.compact-sheet .meta { margin: 8px 0; line-height: 1.3; font-size: 12px; }
                .page-sheet.compact-sheet .intro { margin: 8px 0 10px; line-height: 1.35; font-size: 12px; }
                .page-sheet.compact-sheet table.items { margin: 0; }
                .page-sheet.compact-sheet .closing-section { padding-top: 2mm; }
                .page-sheet.compact-sheet table.items th,
                .page-sheet.compact-sheet table.items td { padding: 4px 5px; font-size: 9.5px; line-height: 1.2; }
                .page-sheet.compact-sheet .closing-note { margin: 8px 0; line-height: 1.35; font-size: 11px; }
                .page-sheet.compact-sheet .doc-bottom { margin-top: 8px; padding-top: 6px; }
                .page-sheet.compact-sheet .footer-brand { padding: 6px 0; gap: 8px; }
                .page-sheet.compact-sheet .footer-brand-logo { max-height: 48px; max-width: 180px; }
                .page-sheet.compact-sheet .footer-rif { font-size: 11px; }
                .page-sheet.compact-sheet .signatures { margin-top: 12px; }
                .page-sheet.compact-sheet .signatures td { padding: 18px 6px 2px; }
                .page-sheet.compact-sheet .sig-line { width: 150px; margin-bottom: 4px; }
                .page-sheet.compact-sheet .sig-label { font-size: 10px; }
            }
        </style>
    </head>
    <body>
        <div class="toolbar">
            <button type="button" class="btn" onclick="window.print()">Imprimir / Guardar como PDF</button>
            <a href="?users_id=<?= $users_id ?>" class="btn btn-secondary">Volver a selección</a>
        </div>

        <div class="page-sheet<?= $isCompact ? ' compact-sheet' : ($isRoomy ? ' roomy-sheet' : ' spacious-sheet') ?>">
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
                <colgroup>
                    <col style="width: 12%">
                    <col style="width: 23%">
                    <col style="width: 13%">
                    <col style="width: 15%">
                    <col style="width: 22%">
                    <col style="width: 15%">
                </colgroup>
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Nombre</th>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Serial</th>
                        <th>Lugar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($chosenItems)): ?>
                        <tr><td colspan="6">No se seleccionaron equipos para esta nota.</td></tr>
                    <?php else: ?>
                        <?php foreach ($chosenItems as $asset): ?>
                            <tr>
                                <td><?= htmlspecialchars($asset['type_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($asset['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($asset['manufacturer'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($asset['model'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($asset['serial'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($asset['location'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="closing-section">
                <p class="closing-note"><?= $closingText ?></p>

                <div class="doc-bottom">
                    <div class="footer-brand">
                        <?php if ($logoSrc !== ''): ?>
                            <img src="<?= $logoSrc ?>" alt="Logo empresa" class="footer-brand-logo">
                        <?php endif; ?>
                        <div class="footer-rif"><?= htmlspecialchars($companyRif, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>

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
                </div>
            </div>
        </div>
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
echo Html::hidden('_glpi_csrf_token', ['value' => Session::getNewCSRFToken()]);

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
    echo '<th>Marca</th>';
    echo '<th>Modelo</th>';
    echo '<th>Serial</th>';
    echo '<th>Lugar</th>';
    echo '</tr></thead><tbody>';

    foreach ($items as $idx => $asset) {
        echo '<tr>';
        echo '<td><input type="checkbox" name="selected_items[]" value="' . $idx . '" checked></td>';
        echo '<td>' . htmlspecialchars($asset['type_name'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['name'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['manufacturer'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['model'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['serial'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars($asset['location'] ?? '', ENT_QUOTES, 'UTF-8') . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
}

echo '<button type="submit" name="generate_pdf" value="1" class="btn btn-primary mt-3">Generar vista / PDF</button>';
echo '</form>';
echo '</div>';
echo '</div>';

Html::footer();

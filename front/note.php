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

Html::header(
    PluginDeliverynotesNote::getTypeName(Session::getPluralNumber()),
    $_SERVER['PHP_SELF'],
    'admin',
    'user'
);

$items = PluginDeliverynotesNote::getAssignedItemsForUser($users_id);

echo '<div class="card">';
echo '<div class="card-header"><h3>Generar nota - ' . htmlspecialchars($user->getFriendlyName(), ENT_QUOTES, 'UTF-8') . '</h3></div>';
echo '<div class="card-body">';
echo '<form method="post" action="">';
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

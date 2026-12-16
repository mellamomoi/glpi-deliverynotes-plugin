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

echo '<div class="card">';
echo '<div class="card-header"><h3>Notas de entrega - ' . htmlspecialchars($user->getFriendlyName(), ENT_QUOTES, 'UTF-8') . '</h3></div>';
echo '<div class="card-body">';
echo '<p><strong>ID Usuario:</strong> ' . $users_id . '</p>';
echo '<p><strong>Login:</strong> ' . htmlspecialchars((string) $user->fields['name'], ENT_QUOTES, 'UTF-8') . '</p>';
echo '<p>Aquí cargaremos los equipos asignados y el selector de tipo de nota.</p>';
echo '</div>';
echo '</div>';

Html::footer();

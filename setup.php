<?php

define('PLUGIN_DELIVERYNOTES_VERSION', '1.0.1');
define('PLUGIN_DELIVERYNOTES_MIN_GLPI', '11.0.0');
define('PLUGIN_DELIVERYNOTES_MAX_GLPI', '13.0.0');

function plugin_init_deliverynotes(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['deliverynotes'] = true;

    include_once __DIR__ . '/inc/note.class.php';

    Plugin::registerClass(PluginDeliverynotesNote::class,[
	    'addtabon' => [User::class],
    ]);
}

function plugin_version_deliverynotes(): array
{
    return [
	    'name'           => 'Delivery Notes',
	    'version'        => PLUGIN_DELIVERYNOTES_VERSION,
	    'author'         => 'Miguel Rodriguez',
	    'license'        => 'GPLv2+',
	    'homepage'       => 'https://github.com/mellamomoi/glpi-deliverynotes-plugin',
	    'requirements'   => [
		'glpi' => [
			'min' => PLUGIN_DELIVERYNOTES_MIN_GLPI,
			'max' => PLUGIN_DELIVERYNOTES_MAX_GLPI,
		    ],
	    ],
	];
}

function plugin_deliverynotes_check_prerequisites(): bool
{
    if (version_compare(GLPI_VERSION, PLUGIN_DELIVERYNOTES_MIN_GLPI, '<') || version_compare(GLPI_VERSION, PLUGIN_DELIVERYNOTES_MAX_GLPI, '>=')) {
	    echo 'This plugin requires GLPI ' . PLUGIN_DELIVERYNOTES_MIN_GLPI . ' to < ' . PLUGIN_DELIVERYNOTES_MAX_GLPI;
	    return false;
	}

	return true;
}

function plugin_deliverynotes_check_config(bool $verbose = false): bool
{
    return true;
}

function plugin_deliverynotes_install(): bool
{
    return true;
}

function plugin_deliverynotes_uninstall(): bool
{
    return true;
}

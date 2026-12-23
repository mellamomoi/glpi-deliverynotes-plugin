<?php

class PluginDeliverynotesNote extends CommonDBTM
{
    private const AUDITABLE_ASSETS_TABLE = 'glpi_plugin_auditableassets_assets';

    public static function getTypeName($nb = 0): string
    {
            return _n('Nota de entrega', 'Notas de entrega', $nb, 'deliverynotes');
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
	    if ($item instanceof User && $item->getID() > 0) {
            return self::createTabEntry(self::getTypeName(Session::getPluralNumber()), 0, null, 'ti ti-file-text');
	    }

	    return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
	    if ($item instanceof User && $item->getID() > 0 && Session::haveRight('user', READ)) {
		global $CFG_GLPI;
		$rootDoc = rtrim((string) ($CFG_GLPI['root_doc'] ?? ''), '/');
		$pluginDir = trim(Plugin::getPhpDir('deliverynotes', false), '/');
		$url = $rootDoc . '/' . $pluginDir . '/front/note.php?users_id=' . (int) $item->getID();
	        echo '<div class="center" style="padding: 20px;">';
		echo '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" class="btn btn-primary">';
		echo 'Generar nota de entrega / salida / regreso';
		echo '</a>';
	        echo '</div>';
	        return true;
	    }

	    return false;
    }

    public static function getAssignedItemsForUser(int $users_id): array
    {
	    global $DB;

	    if ($users_id <= 0) {
	        return [];
            }

	    if (!$DB->tableExists(self::AUDITABLE_ASSETS_TABLE)) {
	        throw new RuntimeException(
	            'Auditable Assets debe estar instalado antes de generar notas de entrega.'
	        );
	    }

	    $types = [
	        Computer::class,
		Monitor::class,
		Printer::class,
		NetworkEquipment::class,
		Phone::class,
		Peripheral::class,
	    ];

	    $states = [];
	    foreach ($DB->request(['FROM' => 'glpi_states']) as $state) {
	        $states[(int) $state['id']] = (string) $state['name'];
	    }

	    $manufacturers = [];
	        if ($DB->tableExists('glpi_manufacturers')) {
	            foreach ($DB->request(['FROM' => 'glpi_manufacturers']) as $mRow) {
			    $manufacturers[(int) $mRow['id']] = (string) ($mRow['name'] ?? '');
		    }
	        }

            $locations = [];
	        if ($DB->tableExists('glpi_locations')) {
		    foreach ($DB->request(['FROM' => 'glpi_locations']) as $lRow) {
			    $locations[(int) $lRow['id']] = (string) ($lRow['completename'] ?: ($lRow['name'] ?? ''));
		    }
	    }

	    $items = [];

	    foreach ($types as $itemtype) {
	        if (!$DB->tableExists($itemtype::getTable())) {
	            continue;
		}

		$auditableIds = [];
		foreach ($DB->request([
		    'SELECT' => ['items_id'],
		    'FROM'   => self::AUDITABLE_ASSETS_TABLE,
		    'WHERE'  => [
		        'itemtype'     => $itemtype,
		        'is_auditable' => 1,
		    ],
		]) as $auditRow) {
		    $auditableIds[] = (int) $auditRow['items_id'];
		}

		if ($auditableIds === []) {
		    continue;
		}

		$modelColumn = getForeignKeyFieldForItemType($itemtype . 'Model');
	        $modelTable  = getTableForItemType($itemtype . 'Model');
	        $models      = [];

	        if ($modelColumn !== '' && $DB->fieldExists($itemtype::getTable(), $modelColumn) && $DB->tableExists($modelTable)) {
	            foreach ($DB->request(['FROM' => $modelTable]) as $mRow) {
	                    $models[(int) $mRow['id']] = (string) ($mRow['name'] ?? '');
                    }
		}

		$hasManufacturer = $DB->fieldExists($itemtype::getTable(), 'manufacturers_id');
	        $hasLocation     = $DB->fieldExists($itemtype::getTable(), 'locations_id');

	        $criteria = [
	            'FROM'  => $itemtype::getTable(),
	            'WHERE' => [
	                'users_id'   => $users_id,
	                'is_deleted' => 0,
	                'id'         => $auditableIds,
		    ],
		];

	        if ($DB->fieldExists($itemtype::getTable(), 'is_template')) {
	            $criteria['WHERE']['is_template'] = 0;
	        }

	        foreach ($DB->request($criteria) as $row) {
	            $stateId        = (int) ($row['states_id'] ?? 0);
		    $modelId        = ($modelColumn !== '' && isset($row[$modelColumn])) ? (int) $row[$modelColumn] : 0;
		    $manufacturerId = ($hasManufacturer && isset($row['manufacturers_id'])) ? (int) $row['manufacturers_id'] : 0;
		    $locationId     = ($hasLocation && isset($row['locations_id'])) ? (int) $row['locations_id'] : 0;
		      
		    $items[] = [
	                'itemtype'    => $itemtype,
	                'type_name'   => $itemtype::getTypeName(1),
		        'id'          => (int) $row['id'],
			'name'        => (string) ($row['name'] ?? ''),
		        'manufacturer' => $manufacturers[$manufacturerId] ?? '',
		        'model'        => $models[$modelId] ?? '',
		        'serial'       => (string) ($row['serial'] ?? ''),
		        'otherserial'  => (string) ($row['otherserial'] ?? ''),
		        'location'     => $locations[$locationId] ?? '',
		        'state'        => $states[$stateId] ?? '',	
		    ];
		}
            }

	    return $items;
    }
}

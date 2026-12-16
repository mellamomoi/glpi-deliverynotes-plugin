<?php

class PluginDeliverynotesNote extends CommonDBTM
{
    public static function getTypeName($nb = 0): string
    {
            return _n('Nota de entrega', 'Notas de entrega', $nb, 'deliverynotes');
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
	    if ($item instanceof User && $item->getID() > 0) {
	    	return self::createTabEntry(self::getTypeName(Session::getPluralNumber()));
	    }

	    return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
	    if ($item instanceof User && $item->getID() > 0) {
		$url = Plugin::getPhpDir('deliverynotes', false) . '/front/note.php?users_id=' . (int) $item->getID();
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

	    $items = [];

	    foreach ($types as $itemtype) {
	        if (!$DB->tableExists($itemtype::getTable())) {
	            continue;
	        }

	        $criteria = [
	            'FROM'  => $itemtype::getTable(),
	            'WHERE' => [
	                'users_id'   => $users_id,
	                'is_deleted' => 0,
		    ],
		];

	        if ($DB->fieldExists($itemtype::getTable(), 'is_template')) {
	            $criteria['WHERE']['is_template'] = 0;
	        }

	        foreach ($DB->request($criteria) as $row) {
	            $stateId = (int) ($row['states_id'] ?? 0);
	            $items[] = [
	                'itemtype'    => $itemtype,
	                'type_name'   => $itemtype::getTypeName(1),
		        'id'          => (int) $row['id'],
		        'name'        => (string) ($row['name'] ?? ''),
		        'serial'      => (string) ($row['serial'] ?? ''),
		        'otherserial' => (string) ($row['otherserial'] ?? ''),
		        'state'       => $states[$stateId] ?? '',
		    ];
		}
            }

	    return $items;
    }
}

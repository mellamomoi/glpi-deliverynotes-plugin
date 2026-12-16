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
		echo 'Generar nota de entrega / cambio / regreso';
		echo '</a>';
	        echo '</div>';
	        return true;
	    }

	    return false;
     }
}

<?php
/**
 * Exécuté à la désactivation du plugin.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Deactivator {

    /**
     * Nettoyage à la désactivation (sans supprimer les données).
     */
    public static function deactivate() {
        flush_rewrite_rules();
    }
}

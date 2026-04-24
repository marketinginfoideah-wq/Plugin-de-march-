<?php
/**
 * Gestion de l'internationalisation du plugin.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_i18n {

    /**
     * Charge le fichier de traduction du plugin.
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'market-behavior-engine',
            false,
            dirname( MBE_PLUGIN_BASENAME ) . '/languages/'
        );
    }
}

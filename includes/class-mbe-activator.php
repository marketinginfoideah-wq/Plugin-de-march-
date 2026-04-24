<?php
/**
 * Exécuté à l'activation du plugin.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Activator {

    /**
     * Routine d'activation : crée les options par défaut.
     */
    public static function activate() {
        if ( ! current_user_can( 'activate_plugins' ) ) {
            return;
        }

        // Insérer les options par défaut si elles n'existent pas
        $default_ui_settings = array(
            'primary_color'     => '#f59e0b',
            'secondary_color'   => '#1f2937',
            'accent_color'      => '#10b981',
            'font_family'       => 'Inter',
            'border_radius'     => '12',
            // Note: currency is now handled by WooCommerce natively
            'label_persons'     => 'Nombre de personnes',
            'label_budget'      => 'Votre budget',
            'label_ingredients' => 'Choisissez vos ingrédients',
            'label_total'       => 'Total estimé',
        );

        add_option( 'mbe_ui_settings', $default_ui_settings );
        add_option( 'mbe_version', MBE_VERSION );

        // Flush rewrite rules
        flush_rewrite_rules();
    }
}

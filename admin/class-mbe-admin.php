<?php
/**
 * Classe admin principale : assets et liens.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Admin {

    /**
     * Enqueue les styles admin.
     *
     * @param string $hook Page actuelle.
     */
    public function enqueue_styles( $hook ) {
        wp_enqueue_style(
            'mbe-admin',
            MBE_PLUGIN_URL . 'admin/css/mbe-admin.css',
            array(),
            time() // Cache buster
        );
    }

    /**
     * Enqueue les scripts admin.
     *
     * @param string $hook Page actuelle.
     */
    public function enqueue_scripts( $hook ) {
        wp_enqueue_script(
            'mbe-admin',
            MBE_PLUGIN_URL . 'admin/js/mbe-admin.js',
            array( 'jquery', 'select2' ),
            MBE_VERSION,
            true
        );

        wp_localize_script( 'mbe-admin', 'mbeAdminData', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'mbe_admin_nonce' ),
            'currency' => get_woocommerce_currency_symbol(), // Devise WC dynamique
            'i18n'     => array(
                'search_placeholder' => __( 'Rechercher un produit...', 'market-behavior-engine' ),
                'add_ingredient'     => __( 'Ajouter ingrédient', 'market-behavior-engine' ),
                'remove'             => __( 'Supprimer', 'market-behavior-engine' ),
                'required'           => __( 'Obligatoire', 'market-behavior-engine' ),
            ),
        ) );
    }

    /**
     * Ajoute un lien "Réglages" dans la liste des plugins.
     *
     * @param array $links Liens actuels.
     * @return array
     */
    public function add_plugin_action_links( $links ) {
        $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=mbe-settings' ) ) . '">'
                       . __( 'Réglages', 'market-behavior-engine' )
                       . '</a>';
        array_unshift( $links, $settings_link );
        return $links;
    }
}

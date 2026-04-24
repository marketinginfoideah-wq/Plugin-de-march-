<?php
/**
 * Exécuté à la désinstallation complète du plugin.
 * Supprime toutes les données créées par MBE.
 *
 * @package MarketBehaviorEngine
 */

// Sécurité
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Supprimer les options du plugin
delete_option( 'mbe_ui_settings' );
delete_option( 'mbe_version' );

// Supprimer les métadonnées des produits
$meta_keys = array(
    '_mbe_behavior',
    '_mbe_min_price',
    '_mbe_price_step',
    '_mbe_price_mode',
    '_mbe_price_presets',
    '_mbe_ingredients',
    '_mbe_default_persons',
    '_mbe_max_persons',
);

foreach ( $meta_keys as $key ) {
    delete_post_meta_by_key( $key );
}

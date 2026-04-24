<?php
/**
 * Moteur de tarification flexible pour les produits "Marché".
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Market_Engine {

    /**
     * Valide la soumission d'une tarification par l'utilisateur.
     *
     * @param float $price         Prix calculé (non utilisé directement pour la validation ici).
     * @param int   $product_id    ID du produit.
     * @return true|WP_Error
     */
    public function validate_price( $price, $product_id ) {
        if ( ! isset( $_POST['mbe_strategy_id'] ) ) {
            return new WP_Error( 'mbe_no_strategy', __( 'Aucune stratégie sélectionnée.', 'market-behavior-engine' ) );
        }
        
        $strat_id = sanitize_text_field( wp_unslash( $_POST['mbe_strategy_id'] ) );
        $registry = MBE_Pricing_Registry::get_instance();
        $strategy = $registry->get_strategy( $strat_id );
        
        if ( ! $strategy ) {
            return new WP_Error( 'mbe_invalid_strategy', __( 'Stratégie invalide.', 'market-behavior-engine' ) );
        }
        
        $request_data = $_POST['mbe_data'] ?? array();
        return $strategy->validate_request( $request_data, $product_id, null );
    }

    /**
     * Retourne le prix personnalisé depuis les données POST via la stratégie active.
     *
     * @return float|false
     */
    public function get_custom_price_from_request() {
        if ( ! isset( $_POST['mbe_strategy_id'] ) ) {
            return false;
        }
        
        $strat_id = sanitize_text_field( wp_unslash( $_POST['mbe_strategy_id'] ) );
        $registry = MBE_Pricing_Registry::get_instance();
        $strategy = $registry->get_strategy( $strat_id );
        
        if ( ! $strategy ) return false;
        
        $product_id = absint( $_POST['add-to-cart'] ?? 0 );
        if ( ! $product_id ) {
            // Dans certains cas add-to-cart peut être en array ou vide si ajax, on essaye de récupérer un post id
            $product_id = absint( $_POST['product_id'] ?? 0 );
        }
        if ( ! $product_id ) return false;
        
        $prod_strats = MBE_Product_Manager::get_product_strategies( $product_id );
        $strategy_data = $prod_strats['data'][$strat_id] ?? array();
        $request_data = $_POST['mbe_data'] ?? array();
        
        $price = $strategy->calculate_price( $request_data, $product_id, $strategy_data, null );
        return $price;
    }

    /**
     * Construit les données MBE pour un produit marché.
     *
     * @param float $price      Prix validé.
     * @param int   $product_id ID produit.
     * @return array
     */
    public function build_cart_data( $price, $product_id ) {
        $strat_id = sanitize_text_field( wp_unslash( $_POST['mbe_strategy_id'] ) );
        $registry = MBE_Pricing_Registry::get_instance();
        $strategy = $registry->get_strategy( $strat_id );
        
        $prod_strats = MBE_Product_Manager::get_product_strategies( $product_id );
        $strategy_data = $prod_strats['data'][$strat_id] ?? array();
        $request_data = $_POST['mbe_data'] ?? array();
        
        $cart_meta = $strategy->get_cart_item_metadata( $request_data, $product_id, $strategy_data, null );
        $cart_meta['product_id'] = $product_id;

        return array(
            'custom_price' => $price,
            'market_type'  => 'market',
            'metadata'     => $cart_meta,
        );
    }
}

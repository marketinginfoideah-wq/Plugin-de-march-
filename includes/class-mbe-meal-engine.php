<?php
/**
 * Moteur de composition de repas / ingrédients.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Meal_Engine {

    /**
     * Retourne les ingrédients sélectionnés depuis les données POST.
     *
     * @param int $product_id ID du produit repas.
     * @return array|WP_Error
     */
    public function get_selected_ingredients_from_request( $product_id ) {
        $settings    = MBE_Product_Manager::get_meal_settings( $product_id );
        $configured  = $settings['ingredients'];
        $persons     = isset( $_POST['mbe_persons'] ) ? absint( wp_unslash( $_POST['mbe_persons'] ) ) : 1;
        $persons     = max( 1, min( $persons, $settings['max_persons'] ) );

        $selected_ids = isset( $_POST['mbe_ingredients'] ) && is_array( $_POST['mbe_ingredients'] )
            ? array_map( 'absint', wp_unslash( $_POST['mbe_ingredients'] ) )
            : array();
            
        $request_data = $_POST['mbe_data'] ?? array();
        $strat_ids = isset($_POST['mbe_ing_strategy_id']) && is_array($_POST['mbe_ing_strategy_id']) 
            ? array_map('sanitize_text_field', wp_unslash($_POST['mbe_ing_strategy_id']))
            : array();

        $selected_ingredients = array();
        $total_price          = 0.0;
        $registry             = MBE_Pricing_Registry::get_instance();

        foreach ( $configured as $ingredient ) {
            $pid      = absint( $ingredient['product_id'] );
            $required = ! empty( $ingredient['required'] );

            if ( ! $required && ! in_array( $pid, $selected_ids, true ) ) {
                continue;
            }
            
            $strat_id = $strat_ids[$pid] ?? '';
            if (empty($strat_id) && !empty($ingredient['active_strategies'])) {
                $strat_id = $ingredient['active_strategies'][0];
            }
            
            $strategy = $registry->get_strategy( $strat_id );
            
            if ( ! $strategy ) {
                 continue; // Si aucune stratégie valide, on passe
            }
            
            $admin_price = floatval( $ingredient['base_price'] ?? 0 );
            if ( $admin_price > 0 ) {
                $base_price = $admin_price;
            } else {
                $wc_product = wc_get_product( $pid );
                $base_price = $wc_product ? floatval( $wc_product->get_price() ) : 0;
            }
            
            $strategy_data = $ingredient['strategies_data'][$strat_id] ?? array();
            $strategy_data['base_price'] = $base_price;
            
            $line_price = $strategy->calculate_price( $request_data, $pid, $strategy_data, $pid );
            $meta = $strategy->get_cart_item_metadata( $request_data, $pid, $strategy_data, $pid );
            $meta['product_id'] = $pid;

            $wc_product = $wc_product ?? wc_get_product( $pid );

            $selected_ingredients[] = array(
                'product_id' => $pid,
                'name'       => $ingredient['name'] ?: ( $wc_product ? $wc_product->get_name() : '' ),
                'price'      => $base_price,
                'line_price' => $line_price,
                'required'   => $required,
                'strategy'   => $strat_id,
                'metadata'   => $meta
            );

            $total_price += $line_price;
        }

        return array(
            'ingredients' => $selected_ingredients,
            'persons'     => $persons,
            'total_price' => $total_price * $persons,
        );
    }

    /**
     * Valide les données du repas.
     *
     * @param array $meal_data Données retournées par get_selected_ingredients_from_request.
     * @return true|WP_Error
     */
    public function validate_meal( $meal_data ) {
        if ( is_wp_error( $meal_data ) ) {
            return $meal_data;
        }

        if ( empty( $meal_data['ingredients'] ) ) {
            return new WP_Error(
                'mbe_no_ingredients',
                __( 'Veuillez sélectionner au moins un ingrédient.', 'market-behavior-engine' )
            );
        }

        if ( $meal_data['total_price'] <= 0 ) {
            return new WP_Error(
                'mbe_invalid_meal_price',
                __( 'Le total du repas ne peut pas être nul.', 'market-behavior-engine' )
            );
        }

        return true;
    }

    /**
     * Construit les données MBE pour un produit repas.
     *
     * @param array $meal_data
     * @return array
     */
    public function build_cart_data( $meal_data ) {
        return array(
            'custom_price' => $meal_data['total_price'],
            'market_type'  => 'meal',
            'metadata'     => array(
                'persons'     => $meal_data['persons'],
                'ingredients' => $meal_data['ingredients'],
            ),
        );
    }

    /**
     * AJAX : Retourne le prix actuel d'un produit-ingrédient.
     */
    public function ajax_get_ingredient_price() {
        check_ajax_referer( 'mbe_nonce', 'nonce' );

        $product_id = absint( $_POST['product_id'] ?? 0 );
        if ( ! $product_id ) {
            wp_send_json_error( array( 'message' => 'ID manquant' ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error( array( 'message' => 'Produit introuvable' ) );
        }

        wp_send_json_success( array(
            'price' => floatval( $product->get_price() ),
            'name'  => $product->get_name(),
        ) );
    }
}

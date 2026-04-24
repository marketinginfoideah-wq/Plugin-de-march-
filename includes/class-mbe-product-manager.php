<?php
/**
 * Gère la lecture/écriture des métadonnées MBE sur les produits WooCommerce.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Product_Manager {

    // Comportements disponibles
    const BEHAVIOR_NORMAL = 'normal';
    const BEHAVIOR_MARKET = 'market';
    const BEHAVIOR_MEAL   = 'meal';

    // Clés de métadonnées
    const META_BEHAVIOR         = '_mbe_behavior';
    const META_INGREDIENTS      = '_mbe_ingredients';
    const META_DEFAULT_PERSONS  = '_mbe_default_persons';
    const META_MAX_PERSONS      = '_mbe_max_persons';
    
    // Stratégies de tarification
    const META_ACTIVE_STRATEGIES = '_mbe_active_strategies';
    const META_STRATEGIES_DATA   = '_mbe_strategies_data';

    /**
     * Retourne le comportement MBE d'un produit.
     *
     * @param int $product_id ID du produit.
     * @return string
     */
    public static function get_behavior( $product_id ) {
        $behavior = get_post_meta( $product_id, self::META_BEHAVIOR, true );
        return in_array( $behavior, array( self::BEHAVIOR_MARKET, self::BEHAVIOR_MEAL ), true )
            ? $behavior
            : self::BEHAVIOR_NORMAL;
    }

    /**
     * Vérifie si un produit est de type "marché".
     *
     * @param int $product_id
     * @return bool
     */
    public static function is_market_product( $product_id ) {
        return self::BEHAVIOR_MARKET === self::get_behavior( $product_id );
    }

    /**
     * Vérifie si un produit est de type "repas".
     *
     * @param int $product_id
     * @return bool
     */
    public static function is_meal_product( $product_id ) {
        return self::BEHAVIOR_MEAL === self::get_behavior( $product_id );
    }

    /**
     * Est-ce un produit MBE (market ou meal)?
     *
     * @param int $product_id
     * @return bool
     */
    public static function is_mbe_product( $product_id ) {
        return self::BEHAVIOR_NORMAL !== self::get_behavior( $product_id );
    }

    /**
     * Retourne les paramètres complets d'un produit marché (obsolète, redirige ou supprimé).
     * @deprecated
     */
    public static function get_market_settings( $product_id ) {
        return array();
    }

    /**
     * Retourne les paramètres complets d'un produit repas.
     *
     * @param int $product_id
     * @return array
     */
    public static function get_meal_settings( $product_id ) {
        $raw_ingredients = get_post_meta( $product_id, self::META_INGREDIENTS, true );
        $ingredients = is_array( $raw_ingredients ) ? $raw_ingredients : array();

        return array(
            'ingredients'     => $ingredients,
            'default_persons' => absint( get_post_meta( $product_id, self::META_DEFAULT_PERSONS, true ) ) ?: 1,
            'max_persons'     => absint( get_post_meta( $product_id, self::META_MAX_PERSONS, true ) ) ?: 10,
        );
    }

    /**
     * Renvoie les stratégies activées pour ce produit et leurs données.
     */
    public static function get_product_strategies( $product_id ) {
        $active = get_post_meta( $product_id, self::META_ACTIVE_STRATEGIES, true );
        if ( ! is_array($active) ) $active = array();

        $data = get_post_meta( $product_id, self::META_STRATEGIES_DATA, true );
        if ( ! is_array($data) ) $data = array();

        return array(
            'active' => $active,
            'data'   => $data,
        );
    }

    /**
     * Obsolete methods to maintain backwards compat slightly during refactor
     */
    public static function get_unit_settings( $product_id ) { return array(); }
    public static function has_unit_selling( $product_id ) { 
        $strats = self::get_product_strategies($product_id);
        return in_array('linear', $strats['active']);
    }

    /**
     * Parse une chaîne de presets séparés par des virgules en tableau de floats.
     *
     * @param string $raw
     * @return array
     */
    public static function parse_presets( $raw ) {
        if ( empty( $raw ) ) {
            return array();
        }
        $parts = explode( ',', $raw );
        return array_map( 'floatval', array_filter( array_map( 'trim', $parts ) ) );
    }

    /**
     * Sauvegarde les métadonnées du produit depuis l'écran admin.
     *
     * @param int   $product_id
     * @param array $data Données POST sanitisées.
     */
    public static function save_product_meta( $product_id, $data ) {
        $behavior = isset( $data['mbe_behavior'] )
            ? sanitize_key( $data['mbe_behavior'] )
            : self::BEHAVIOR_NORMAL;

        update_post_meta( $product_id, self::META_BEHAVIOR, $behavior );

        // Sauvegarde des stratégies pour le produit (sauf s'il est de type Repas où les stratégies sont sur les ingrédients)
        if ( self::BEHAVIOR_MEAL !== $behavior ) {
            $active_strategies = isset( $data['mbe_active_strategies'] ) && is_array( $data['mbe_active_strategies'] )
                ? array_map( 'sanitize_key', $data['mbe_active_strategies'] )
                : array();
            
            update_post_meta( $product_id, self::META_ACTIVE_STRATEGIES, $active_strategies );

            $strategies_data = array();
            $registry = MBE_Pricing_Registry::get_instance();
            foreach ( $active_strategies as $strat_id ) {
                $strategy = $registry->get_strategy( $strat_id );
                if ( $strategy ) {
                    $raw_data = $data['mbe_strategies'][$strat_id] ?? array();
                    $strategies_data[$strat_id] = $strategy->save_admin_options( $raw_data, $product_id, null );
                }
            }
            update_post_meta( $product_id, self::META_STRATEGIES_DATA, $strategies_data );
        }

        if ( self::BEHAVIOR_MEAL === $behavior ) {
            $ingredients = self::sanitize_ingredients( $data['mbe_ingredients'] ?? array() );
            $def_p = absint( $data['mbe_default_persons'] ?? 1 );
            update_post_meta( $product_id, self::META_INGREDIENTS, $ingredients );
            update_post_meta( $product_id, self::META_DEFAULT_PERSONS, $def_p );
            update_post_meta( $product_id, self::META_MAX_PERSONS, absint( $data['mbe_max_persons'] ?? 10 ) );
            
            $meal_price = 0;
            foreach ( $ingredients as $ing ) {
                if ( ! empty($ing['required']) ) {
                    $pid = $ing['product_id'];
                    $wc_product = wc_get_product( $pid );
                    $base_price = $wc_product ? floatval( $wc_product->get_price() ) : 0;
                    
                    $line_price = 0;
                    $strat_id = !empty($ing['active_strategies']) ? $ing['active_strategies'][0] : '';
                    if ($strat_id === 'linear') {
                        $qty = floatval($ing['strategies_data']['linear']['unit_default'] ?? 1);
                        $line_price = $base_price * $qty;
                    } elseif ($strat_id === 'tiered' || $strat_id === 'variants') {
                        $opts = $ing['strategies_data'][$strat_id][$strat_id === 'tiered' ? 'tiers' : 'variants'] ?? array();
                        if (!empty($opts)) {
                            $line_price = floatval($opts[0]['price']);
                        }
                    } else {
                        $line_price = $base_price;
                    }
                    $meal_price += $line_price;
                }
            }
            
            $meal_price = $meal_price; // Prix par personne * $def_p
            if ( $meal_price > 0 ) {
                update_post_meta( $product_id, '_price', $meal_price * $def_p );
                update_post_meta( $product_id, '_regular_price', $meal_price * $def_p );
            }
            
            // Clean up old product strategies for meals to avoid confusion
            delete_post_meta( $product_id, self::META_ACTIVE_STRATEGIES );
            delete_post_meta( $product_id, self::META_STRATEGIES_DATA );
        }
    }

    /**
     * Sanitise un tableau d'ingrédients (Repas).
     *
     * @param array $raw
     * @return array
     */
    private static function sanitize_ingredients( $raw ) {
        if ( ! is_array( $raw ) ) {
            return array();
        }

        $clean = array();
        $registry = MBE_Pricing_Registry::get_instance();

        foreach ( $raw as $index => $item ) {
            if ( empty( $item['product_id'] ) ) {
                continue;
            }

            $active_strats = isset( $item['active_strategies'] ) && is_array( $item['active_strategies'] )
                ? array_map( 'sanitize_key', $item['active_strategies'] )
                : array();

            $strats_data = array();
            foreach ( $active_strats as $strat_id ) {
                $strategy = $registry->get_strategy( $strat_id );
                if ( $strategy ) {
                    $raw_data = $item['strategies'][$strat_id] ?? array();
                    $strats_data[$strat_id] = $strategy->save_admin_options( $raw_data, $item['product_id'], $index );
                }
            }

            $clean[] = array(
                'product_id'        => absint( $item['product_id'] ),
                'name'              => sanitize_text_field( $item['name'] ?? '' ),
                'qty_per_person'    => floatval( $item['qty_per_person'] ?? 1 ),
                'required'          => ! empty( $item['required'] ) ? 1 : 0,
                // Nouvelles métadonnées Stratégies
                'active_strategies' => $active_strats,
                'strategies_data'   => $strats_data,
            );
        }
        return $clean;
    }
}

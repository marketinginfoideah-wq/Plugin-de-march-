<?php
/**
 * Gère tous les overrides du panier WooCommerce.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Cart_Manager {

    /**
     * @var MBE_Market_Engine
     */
    private $market_engine;

    /**
     * @var MBE_Meal_Engine
     */
    private $meal_engine;

    public function __construct() {
        $this->market_engine = new MBE_Market_Engine();
        $this->meal_engine   = new MBE_Meal_Engine();

        // Support natif des décimales pour les unités (kg, L, etc.)
        add_filter( 'woocommerce_stock_amount', array( $this, 'allow_decimal_quantities' ) );
        add_filter( 'woocommerce_quantity_input_args', array( $this, 'unit_quantity_input_args' ), 10, 2 );
        add_filter( 'woocommerce_cart_item_name', array( $this, 'append_unit_to_cart_name' ), 10, 3 );
    }

    // -------------------------------------------------------------------------
    // HOOK : woocommerce_add_to_cart_validation
    // -------------------------------------------------------------------------

    /**
     * Valide les données MBE avant l'ajout au panier.
     *
     * @param bool $passed     Validation actuelle.
     * @param int  $product_id ID du produit.
     * @param int  $quantity   Quantité.
     * @return bool
     */
    public function validate_cart_item( $passed, $product_id, $quantity ) {
        if ( ! MBE_Product_Manager::is_mbe_product( $product_id ) ) {
            return $passed;
        }

        $behavior = MBE_Product_Manager::get_behavior( $product_id );

        if ( MBE_Product_Manager::BEHAVIOR_MARKET === $behavior ) {
            $price = $this->market_engine->get_custom_price_from_request();
            if ( false === $price ) {
                wc_add_notice( __( 'Veuillez saisir un montant.', 'market-behavior-engine' ), 'error' );
                return false;
            }
            $result = $this->market_engine->validate_price( $price, $product_id );
            if ( is_wp_error( $result ) ) {
                wc_add_notice( $result->get_error_message(), 'error' );
                return false;
            }
        }

        if ( MBE_Product_Manager::BEHAVIOR_MEAL === $behavior ) {
            $meal_data = $this->meal_engine->get_selected_ingredients_from_request( $product_id );
            $result    = $this->meal_engine->validate_meal( $meal_data );
            if ( is_wp_error( $result ) ) {
                wc_add_notice( $result->get_error_message(), 'error' );
                return false;
            }
        }

        return $passed;
    }

    // -------------------------------------------------------------------------
    // HOOK : woocommerce_add_cart_item_data
    // -------------------------------------------------------------------------

    /**
     * Injecte les données MBE dans les données de l'article du panier.
     *
     * @param array $cart_item_data Données existantes de l'article.
     * @param int   $product_id     ID du produit.
     * @param int   $variation_id   ID de la variation.
     * @return array
     */
    public function add_cart_item_data( $cart_item_data, $product_id, $variation_id ) {
        if ( ! MBE_Product_Manager::is_mbe_product( $product_id ) ) {
            return $cart_item_data;
        }

        $behavior = MBE_Product_Manager::get_behavior( $product_id );

        if ( MBE_Product_Manager::BEHAVIOR_MARKET === $behavior ) {
            $price = $this->market_engine->get_custom_price_from_request();
            if ( false !== $price ) {
                $cart_item_data['mbe_data'] = $this->market_engine->build_cart_data( $price, $product_id );
            }
        }

        if ( MBE_Product_Manager::BEHAVIOR_MEAL === $behavior ) {
            $meal_data = $this->meal_engine->get_selected_ingredients_from_request( $product_id );
            $validation = $this->meal_engine->validate_meal( $meal_data );
            if ( ! is_wp_error( $validation ) ) {
                $cart_item_data['mbe_data'] = $this->meal_engine->build_cart_data( $meal_data );
            }
        }

        // Clé unique pour forcer un nouvel article dans le panier même produit
        if ( ! empty( $cart_item_data['mbe_data'] ) ) {
            $cart_item_data['mbe_unique_key'] = md5( wp_json_encode( $cart_item_data['mbe_data'] ) . microtime() );
        }

        return $cart_item_data;
    }

    // -------------------------------------------------------------------------
    // HOOK : woocommerce_before_calculate_totals
    // -------------------------------------------------------------------------

    /**
     * Applique le prix personnalisé MBE avant le calcul des totaux du panier.
     *
     * @param WC_Cart $cart Instance du panier.
     */
    public function set_custom_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        foreach ( $cart->get_cart() as $cart_item ) {
            if ( ! isset( $cart_item['mbe_data']['custom_price'] ) ) {
                continue;
            }

            $custom_price = floatval( $cart_item['mbe_data']['custom_price'] );
            if ( $custom_price > 0 ) {
                $cart_item['data']->set_price( $custom_price );
            }
        }
    }

    // -------------------------------------------------------------------------
    // HOOK : woocommerce_get_item_data
    // -------------------------------------------------------------------------

    public function display_cart_item_data( $item_data, $cart_item ) {
        if ( ! isset( $cart_item['mbe_data'] ) ) {
            return $item_data;
        }

        $mbe      = $cart_item['mbe_data'];
        $settings = get_option( 'mbe_ui_settings', array() );
        $currency = get_woocommerce_currency_symbol();

        if ( 'meal' === $mbe['market_type'] && ! empty( $mbe['metadata']['ingredients'] ) ) {
            $persons = $mbe['metadata']['persons'] ?? 1;
            $item_data[] = array(
                'key'   => __( 'Personnes', 'market-behavior-engine' ),
                'value' => esc_html( $persons ),
            );

            foreach ( $mbe['metadata']['ingredients'] as $ingredient ) {
                $meta = $ingredient['metadata'] ?? array();
                $meta_str = '';
                if ( isset($meta['variant_name']) ) {
                    $meta_str = $meta['variant_name'];
                } elseif ( isset($meta['amount']) ) {
                    $meta_str = number_format($meta['amount'], 0, ',', ' ') . ' ' . $currency;
                } elseif ( isset($meta['qty']) ) {
                    $meta_str = $meta['qty'] . ' ' . ($meta['unit_label'] ?? '');
                }

                $line = sprintf(
                    '%s (%s) = %s %s',
                    esc_html( $ingredient['name'] ),
                    esc_html( trim($meta_str) ),
                    number_format( $ingredient['line_price'], 0, ',', ' ' ),
                    esc_html( $currency )
                );
                $item_data[] = array(
                    'key'   => '↳',
                    'value' => $line,
                );
            }
        }

        if ( 'market' === $mbe['market_type'] ) {
            $meta = $mbe['metadata'] ?? array();
            $meta_str = '';
            if ( isset($meta['variant_name']) ) {
                $meta_str = $meta['variant_name'];
            } elseif ( isset($meta['amount']) ) {
                $meta_str = number_format($meta['amount'], 0, ',', ' ') . ' ' . $currency;
            } elseif ( isset($meta['qty']) ) {
                $meta_str = $meta['qty'] . ' ' . ($meta['unit_label'] ?? '');
            }
            
            if (!empty($meta_str)) {
                $item_data[] = array(
                    'key'   => __( 'Choix sélectionné', 'market-behavior-engine' ),
                    'value' => esc_html( trim($meta_str) ),
                );
            }

            $item_data[] = array(
                'key'   => __( 'Prix personnalisé', 'market-behavior-engine' ),
                'value' => number_format( $mbe['custom_price'], 0, ',', ' ' ) . ' ' . esc_html( $currency ),
            );
        }

        return $item_data;
    }

    // -------------------------------------------------------------------------
    // HOOK : woocommerce_checkout_create_order_line_item
    // -------------------------------------------------------------------------

    /**
     * Sauvegarde les métadonnées MBE dans chaque ligne de commande.
     *
     * @param WC_Order_Item_Product $item          Article de la commande.
     * @param string                $cart_item_key Clé panier.
     * @param array                 $values        Données du panier.
     * @param WC_Order              $order         La commande.
     */
    public function save_order_item_meta( $item, $cart_item_key, $values, $order ) {
        if ( ! isset( $values['mbe_data'] ) ) {
            return;
        }

        $mbe      = $values['mbe_data'];
        $currency = get_woocommerce_currency_symbol();

        // Sauvegarder le type de comportement
        $item->add_meta_data( '_mbe_market_type', $mbe['market_type'], true );

        // Prix personnalisé
        if ( isset( $mbe['custom_price'] ) ) {
            $item->add_meta_data( '_mbe_custom_price', $mbe['custom_price'], true );
        }

        if ( 'market' === $mbe['market_type'] && ! empty( $mbe['metadata'] ) ) {
            $meta = $mbe['metadata'];
            if ( isset($meta['variant_name']) ) {
                 $item->add_meta_data( 'Variante', $meta['variant_name'] );
            } elseif ( isset($meta['amount']) ) {
                 $item->add_meta_data( 'Budget', number_format($meta['amount'], 0, ',', ' ') . ' ' . $currency );
            } elseif ( isset($meta['qty']) ) {
                 $item->add_meta_data( 'Quantité', $meta['qty'] . ' ' . ($meta['unit_label'] ?? '') );
            }
        }

        // Pour un repas, sauvegarder les ingrédients
        if ( 'meal' === $mbe['market_type'] && ! empty( $mbe['metadata']['ingredients'] ) ) {
            $item->add_meta_data( '_mbe_persons', $mbe['metadata']['persons'] ?? 1, true );

            foreach ( $mbe['metadata']['ingredients'] as $ingredient ) {
                $meta = $ingredient['metadata'] ?? array();
                $meta_str = '';
                if ( isset($meta['variant_name']) ) {
                    $meta_str = $meta['variant_name'];
                } elseif ( isset($meta['amount']) ) {
                    $meta_str = number_format($meta['amount'], 0, ',', ' ') . ' ' . $currency;
                } elseif ( isset($meta['qty']) ) {
                    $meta_str = $meta['qty'] . ' ' . ($meta['unit_label'] ?? '');
                }

                $label = sprintf(
                    '%s (%s)',
                    $ingredient['name'],
                    trim($meta_str)
                );
                $value = number_format( $ingredient['line_price'], 0, ',', ' ' ) . ' ' . $currency;
                $item->add_meta_data( $label, $value );
            }
        }
    }

    // -------------------------------------------------------------------------
    // SUPPORT DES DÉCIMALES (UNITÉS)
    // -------------------------------------------------------------------------

    /**
     * Permet à WooCommerce d'accepter les quantités fractionnelles (floats).
     */
    public function allow_decimal_quantities( $val ) {
        return is_numeric( $val ) ? floatval( $val ) : $val;
    }

    /**
     * Modifie le champ quantité natif (ex: dans le panier) pour respecter
     * le pas d'incrément (step) et les limites min/max du produit.
     */
    public function unit_quantity_input_args( $args, $product ) {
        if ( ! $product ) {
            return $args;
        }

        $product_id = $product->get_id();
        if ( MBE_Product_Manager::has_unit_selling( $product_id ) ) {
            $unit = MBE_Product_Manager::get_unit_settings( $product_id );
            $args['step']      = $unit['step'];
            $args['min_value'] = $unit['min'];
            if ( $unit['max'] ) {
                $args['max_value'] = $unit['max'];
            }
        }
        return $args;
    }

    /**
     * Ajoute le nom de l'unité au produit dans le panier (ex: "Tomate (kg)").
     */
    public function append_unit_to_cart_name( $name, $cart_item, $cart_item_key ) {
        $product_id = $cart_item['product_id'];
        if ( MBE_Product_Manager::has_unit_selling( $product_id ) ) {
            $unit = MBE_Product_Manager::get_unit_settings( $product_id );
            if ( ! empty( $unit['type'] ) && 'piece' !== $unit['type'] ) {
                $name .= sprintf( ' <small class="mbe-unit-cart-label">(vendu au %s)</small>', esc_html( $unit['type'] ) );
            }
        }
        return $name;
    }
}


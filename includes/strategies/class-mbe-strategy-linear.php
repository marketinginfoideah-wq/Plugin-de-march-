<?php
/**
 * Stratégie Linéaire (Multiplication classique).
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes/strategies
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Strategy_Linear implements MBE_Pricing_Strategy_Interface {

    public function get_id() {
        return 'linear';
    }

    public function get_label() {
        return __( 'Multiplication classique (Vente par unité)', 'market-behavior-engine' );
    }

    public function render_admin_options( $product_id, $ingredient_id, $current_data ) {
        $prefix = $ingredient_id ? "mbe_ingredients[{$ingredient_id}][strategies][linear]" : "mbe_strategies[linear]";
        $unit   = $current_data['unit_type'] ?? 'kg';
        $min    = $current_data['unit_min'] ?? 1;
        $max    = $current_data['unit_max'] ?? 100;
        $step   = $current_data['unit_step'] ?? 1;
        $default= $current_data['unit_default'] ?? 1;
        
        $units = array(
            'kg'      => __( 'Kilogramme (kg)', 'market-behavior-engine' ),
            'g'       => __( 'Gramme (g)', 'market-behavior-engine' ),
            'L'       => __( 'Litre (L)', 'market-behavior-engine' ),
            'dL'      => __( 'Décilitre (dL)', 'market-behavior-engine' ),
            'cL'      => __( 'Centilitre (cL)', 'market-behavior-engine' ),
            'cm'      => __( 'Centimètre (cm)', 'market-behavior-engine' ),
            'm'       => __( 'Mètre (m)', 'market-behavior-engine' ),
            'piece'   => __( 'Pièce / unité', 'market-behavior-engine' ),
            'portion' => __( 'Portion', 'market-behavior-engine' ),
            'sachet'  => __( 'Sachet', 'market-behavior-engine' ),
            'boite'   => __( 'Boîte', 'market-behavior-engine' ),
            'paquet'  => __( 'Paquet', 'market-behavior-engine' ),
            'tas'     => __( 'Tas', 'market-behavior-engine' ),
            'panier'  => __( 'Panier', 'market-behavior-engine' ),
            'sceau'   => __( 'Sceau', 'market-behavior-engine' ),
        );
        ?>
        <div class="mbe-strategy-options mbe-strategy-linear" data-strategy="linear">
            <div class="mbe-strat-fields">
                <p class="form-field">
                    <label><?php esc_html_e( 'Unité de mesure', 'market-behavior-engine' ); ?></label>
                    <select name="<?php echo esc_attr($prefix); ?>[unit_type]">
                        <?php foreach ( $units as $k => $l ) : ?>
                            <option value="<?php echo esc_attr($k); ?>" <?php selected( $unit, $k ); ?>><?php echo esc_html($l); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p class="form-field">
                    <label><?php esc_html_e( 'Pas d\'incrémentation', 'market-behavior-engine' ); ?></label>
                    <input type="number" name="<?php echo esc_attr($prefix); ?>[unit_step]" value="<?php echo esc_attr($step); ?>" step="0.01" min="0.01" class="short" />
                </p>
                <p class="form-field">
                    <label><?php esc_html_e( 'Quantité min', 'market-behavior-engine' ); ?></label>
                    <input type="number" name="<?php echo esc_attr($prefix); ?>[unit_min]" value="<?php echo esc_attr($min); ?>" step="0.01" class="short" placeholder="Min" />
                </p>
                <p class="form-field">
                    <label><?php esc_html_e( 'Quantité max', 'market-behavior-engine' ); ?></label>
                    <input type="number" name="<?php echo esc_attr($prefix); ?>[unit_max]" value="<?php echo esc_attr($max); ?>" step="0.01" class="short" placeholder="Max" />
                </p>
            </div>
        </div>
        <?php
    }

    public function save_admin_options( $post_data, $product_id, $ingredient_id ) {
        return array(
            'unit_type'    => sanitize_text_field( $post_data['unit_type'] ?? 'kg' ),
            'unit_step'    => max( 0.01, floatval( $post_data['unit_step'] ?? 1 ) ),
            'unit_min'     => max( 0.01, floatval( $post_data['unit_min'] ?? 1 ) ),
            'unit_max'     => max( 0.01, floatval( $post_data['unit_max'] ?? 100 ) ),
            'unit_default' => max( 0.01, floatval( $post_data['unit_default'] ?? 1 ) ),
        );
    }

    public function render_frontend_ui( $product_id, $ingredient_id, $strategy_data ) {
        $input_name = $ingredient_id ? "mbe_data[ingredients][{$ingredient_id}][linear_qty]" : "mbe_data[product][linear_qty]";
        $min = $strategy_data['unit_min'] ?? 1;
        $max = $strategy_data['unit_max'] ?? 100;
        $step = $strategy_data['unit_step'] ?? 1;
        $unit = $strategy_data['unit_type'] ?? 'kg';
        
        $base_price = $strategy_data['base_price'] ?? 0;
        if ( ! $ingredient_id && ! $base_price ) {
            $product = wc_get_product( $product_id );
            $base_price = $product ? floatval( $product->get_price() ) : 0;
        }

        ?>
        <div class="mbe-strategy-ui mbe-strategy-ui-linear" data-base-price="<?php echo esc_attr($base_price); ?>">
            <div class="mbe-unit-selector__controls">
                <button type="button" class="mbe-unit-btn mbe-linear-minus">−</button>
                <div class="mbe-unit-qty-wrapper">
                    <input type="number" name="<?php echo esc_attr($input_name); ?>" class="mbe-linear-input" value="<?php echo esc_attr($min); ?>" min="<?php echo esc_attr($min); ?>" max="<?php echo esc_attr($max); ?>" step="<?php echo esc_attr($step); ?>" />
                    <span class="mbe-unit-type-badge"><?php echo esc_html($unit); ?></span>
                </div>
                <button type="button" class="mbe-unit-btn mbe-linear-plus">+</button>
            </div>
        </div>
        <?php
    }

    public function validate_request( $request_data, $product_id, $ingredient_id ) {
        $qty = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['linear_qty'] ?? 0) : ($request_data['product']['linear_qty'] ?? 0);
        $qty = floatval( wp_unslash( $qty ) );
        if ( $qty <= 0 ) {
            return new WP_Error( 'mbe_invalid_qty', __( 'La quantité doit être supérieure à 0', 'market-behavior-engine' ) );
        }
        return true;
    }

    public function calculate_price( $request_data, $product_id, $strategy_data, $ingredient_id ) {
        $qty = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['linear_qty'] ?? 0) : ($request_data['product']['linear_qty'] ?? 0);
        $qty = floatval( wp_unslash( $qty ) );
        
        // Trouver le base price
        $base_price = 0;
        if ( $ingredient_id ) {
           // À gérer dans le Meal Engine
           // Pour le moment on renvoie juste la qt car le Meal Engine multipliera par le base_price
           // ou on lui passe le base_price via request_data param.
           // Mais le contrat d'interface demande de renvoyer le PRIX TOTAL pour cette stratégie.
            $base_price = floatval( $request_data['ingredients'][$ingredient_id]['base_price'] ?? 0 );
        } else {
            $product = wc_get_product( $product_id );
            $base_price = $product ? floatval( $product->get_price() ) : 0;
        }

        return $base_price * $qty;
    }

    public function get_cart_item_metadata( $request_data, $product_id, $strategy_data, $ingredient_id = null ) {
        $qty = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['linear_qty'] ?? 0) : ($request_data['product']['linear_qty'] ?? 0);
        $unit = $strategy_data['unit_type'] ?? '';
        return array(
            'strategy_id' => 'linear',
            'qty'         => floatval( $qty ),
            'unit_label'  => $unit,
        );
    }
}

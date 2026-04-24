<?php
/**
 * Stratégie Paliers Manuels.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes/strategies
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Strategy_Tiered implements MBE_Pricing_Strategy_Interface {

    public function get_id() {
        return 'tiered';
    }

    public function get_label() {
        return __( 'Paliers Manuels', 'market-behavior-engine' );
    }

    public function render_admin_options( $product_id, $ingredient_id, $current_data ) {
        $prefix = $ingredient_id ? "mbe_ingredients[{$ingredient_id}][strategies][tiered]" : "mbe_strategies[tiered]";
        $tiers = isset($current_data['tiers']) && is_array($current_data['tiers']) ? $current_data['tiers'] : array();
        $unit_label = $current_data['unit_label'] ?? 'L';
        
        $units = array(
            'L'       => __( 'Litre (L)', 'market-behavior-engine' ),
            'kg'      => __( 'Kilogramme (kg)', 'market-behavior-engine' ),
            'g'       => __( 'Gramme (g)', 'market-behavior-engine' ),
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
        <div class="mbe-strategy-options mbe-strategy-tiered" data-strategy="tiered">
            <div class="mbe-strat-fields">
                <p class="form-field">
                    <label><?php esc_html_e( 'Libellé de l\'unité', 'market-behavior-engine' ); ?></label>
                    <select name="<?php echo esc_attr($prefix); ?>[unit_label]" class="short">
                        <?php foreach ( $units as $k => $l ) : ?>
                            <option value="<?php echo esc_attr($k); ?>" <?php selected( $unit_label, $k ); ?>><?php echo esc_html($l); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
            </div>
            <div class="mbe-tiers-container">
                <h4><?php esc_html_e( 'Vos Paliers (Quantité → Prix)', 'market-behavior-engine' ); ?></h4>
                <div class="mbe-tiers-list">
                    <?php if ( empty($tiers) ) : ?>
                        <div class="mbe-tier-row">
                            <input type="number" name="<?php echo esc_attr($prefix); ?>[tiers][0][qty]" value="1" step="0.01" placeholder="Quantité" style="flex:1; min-width:0;" />
                            <input type="number" name="<?php echo esc_attr($prefix); ?>[tiers][0][price]" value="" step="1" placeholder="Prix" style="width:100px; flex-shrink:0;" />
                            <button type="button" class="button mbe-remove-tier" title="Supprimer" style="flex-shrink:0; padding:0 8px;">✕</button>
                        </div>
                    <?php else : ?>
                        <?php foreach($tiers as $index => $tier) : ?>
                        <div class="mbe-tier-row">
                            <input type="number" name="<?php echo esc_attr($prefix); ?>[tiers][<?php echo esc_attr($index); ?>][qty]" value="<?php echo esc_attr($tier['qty']); ?>" step="0.01" placeholder="Quantité" style="flex:1; min-width:0;" />
                            <input type="number" name="<?php echo esc_attr($prefix); ?>[tiers][<?php echo esc_attr($index); ?>][price]" value="<?php echo esc_attr($tier['price']); ?>" step="1" placeholder="Prix" style="width:100px; flex-shrink:0;" />
                            <button type="button" class="button mbe-remove-tier" title="Supprimer" style="flex-shrink:0; padding:0 8px;">✕</button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="button button-secondary mbe-add-tier" data-prefix="<?php echo esc_attr($prefix); ?>" style="margin-top:6px;">+ <?php esc_html_e('Ajouter un palier', 'market-behavior-engine'); ?></button>
            </div>
        </div>
        <?php
    }

    public function save_admin_options( $post_data, $product_id, $ingredient_id ) {
        $clean_tiers = array();
        if ( isset($post_data['tiers']) && is_array($post_data['tiers']) ) {
            foreach ( $post_data['tiers'] as $tier ) {
                $qty = floatval($tier['qty'] ?? 0);
                $price = floatval($tier['price'] ?? 0);
                if ( $qty > 0 ) {
                    $clean_tiers[] = array('qty' => $qty, 'price' => $price);
                }
            }
        }
        return array(
            'unit_label' => sanitize_text_field( $post_data['unit_label'] ?? 'Unité' ),
            'tiers'      => $clean_tiers,
        );
    }

    public function render_frontend_ui( $product_id, $ingredient_id, $strategy_data ) {
        $input_name = $ingredient_id ? "mbe_data[ingredients][{$ingredient_id}][tiered]" : "mbe_data[product][tiered]";
        $tiers = $strategy_data['tiers'] ?? array();
        $unit_label = $strategy_data['unit_label'] ?? '';
        $currency = get_woocommerce_currency_symbol();
        if ( empty($tiers) ) return;
        ?>
        <div class="mbe-strategy-ui mbe-strategy-ui-tiered">
            <div class="mbe-tiers-grid">
                <?php foreach($tiers as $tier) : ?>
                    <label class="mbe-tier-label">
                        <input type="radio" name="<?php echo esc_attr($input_name); ?>" value="<?php echo esc_attr($tier['qty']); ?>" data-price="<?php echo esc_attr($tier['price']); ?>" />
                        <span class="mbe-tier-box">
                            <span class="mbe-tier-qty"><?php echo esc_html($tier['qty'] . ' ' . $unit_label); ?></span>
                            <span class="mbe-tier-price"><?php echo esc_html(number_format($tier['price'], 0, ',', ' ') . ' ' . $currency); ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    public function validate_request( $request_data, $product_id, $ingredient_id ) {
        $val = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['tiered'] ?? 0) : ($request_data['product']['tiered'] ?? 0);
        $val = floatval( wp_unslash( $val ) );
        if ( $val <= 0 ) {
            return new WP_Error( 'mbe_invalid_tier', __( 'Veuillez sélectionner une quantité valide', 'market-behavior-engine' ) );
        }
        return true;
    }

    public function calculate_price( $request_data, $product_id, $strategy_data, $ingredient_id ) {
        $qty = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['tiered'] ?? 0) : ($request_data['product']['tiered'] ?? 0);
        $qty = floatval( wp_unslash( $qty ) );
        $tiers = $strategy_data['tiers'] ?? array();
        foreach ( $tiers as $tier ) {
            if ( abs(floatval($tier['qty']) - $qty) < 0.001 ) {
                return floatval($tier['price']);
            }
        }
        return 0; // Palier non trouvé
    }

    public function get_cart_item_metadata( $request_data, $product_id, $strategy_data, $ingredient_id = null ) {
        $qty = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['tiered'] ?? 0) : ($request_data['product']['tiered'] ?? 0);
        $qty = floatval( wp_unslash( $qty ) );
        $unit = $strategy_data['unit_label'] ?? '';
        return array(
            'strategy_id' => 'tiered',
            'qty'         => $qty,
            'unit_label'  => $unit,
        );
    }
}

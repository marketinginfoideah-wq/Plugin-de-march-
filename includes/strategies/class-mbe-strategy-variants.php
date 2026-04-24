<?php
/**
 * Stratégie Variantes de Marché.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes/strategies
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Strategy_Variants implements MBE_Pricing_Strategy_Interface {

    public function get_id() {
        return 'variants';
    }

    public function get_label() {
        return __( 'Variantes de Marché (Tas, Bassine...)', 'market-behavior-engine' );
    }

    public function render_admin_options( $product_id, $ingredient_id, $current_data ) {
        $prefix = $ingredient_id ? "mbe_ingredients[{$ingredient_id}][strategies][variants]" : "mbe_strategies[variants]";
        
        // Les données sont stockées dans $current_data['variants'] par save_admin_options
        $variants = $current_data['variants'] ?? array();

        ?>
        <div class="mbe-strategy-options mbe-strategy-variants" data-strategy="variants">
            <div class="mbe-variants-container">
                <h4><?php esc_html_e( 'Vos Variantes (Libellé → Prix)', 'market-behavior-engine' ); ?></h4>
                <datalist id="mbe_variant_presets">
                    <option value="Tas"></option>
                    <option value="Bol"></option>
                    <option value="Panier"></option>
                    <option value="Bassine"></option>
                    <option value="Sachet"></option>
                    <option value="Carton"></option>
                    <option value="Pièce"></option>
                    <option value="Kg"></option>
                    <option value="Litre"></option>
                </datalist>

                <div class="mbe-variants-list">
                    <?php if ( empty($variants) ) : ?>
                        <div class="mbe-variant-row">
                            <input type="text" list="mbe_variant_presets" name="<?php echo esc_attr($prefix); ?>[0][label]" value="" placeholder="Libellé (ex: 1 Tas)" style="flex:1; min-width:0;" />
                            <input type="number" name="<?php echo esc_attr($prefix); ?>[0][price]" value="" step="1" placeholder="Prix" style="width:100px; flex-shrink:0;" />
                            <button type="button" class="button mbe-remove-variant" title="Supprimer" style="flex-shrink:0; padding:0 8px;">✕</button>
                        </div>
                    <?php else : ?>
                        <?php foreach($variants as $index => $variant) : ?>
                        <div class="mbe-variant-row">
                            <input type="hidden" name="<?php echo esc_attr($prefix); ?>[<?php echo esc_attr($index); ?>][id]" value="<?php echo esc_attr($variant['id'] ?? ''); ?>" />
                            <input type="text" list="mbe_variant_presets" name="<?php echo esc_attr($prefix); ?>[<?php echo esc_attr($index); ?>][label]" value="<?php echo esc_attr($variant['label'] ?? ''); ?>" placeholder="Libellé (ex: 1 Tas)" style="flex:1; min-width:0;" />
                            <input type="number" name="<?php echo esc_attr($prefix); ?>[<?php echo esc_attr($index); ?>][price]" value="<?php echo esc_attr($variant['price'] ?? ''); ?>" step="1" placeholder="Prix" style="width:100px; flex-shrink:0;" />
                            <button type="button" class="button mbe-remove-variant" title="Supprimer" style="flex-shrink:0; padding:0 8px;">✕</button>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="button button-secondary mbe-add-variant" data-prefix="<?php echo esc_attr($prefix); ?>" style="margin-top:6px;">+ <?php esc_html_e('Ajouter une variante', 'market-behavior-engine'); ?></button>
            </div>
        </div>
        <?php
    }

    public function save_admin_options( $post_data, $product_id, $ingredient_id ) {
        $clean_variants = array();
        
        // $post_data est directement le tableau indexé car le nom est prefix[idx]
        if ( is_array($post_data) ) {
            foreach ( $post_data as $key => $variant ) {
                // On s'assure que c'est une ligne de variante (clé numérique ou '0')
                if ( ! is_array($variant) || $key === 'variants' ) continue;

                $label = sanitize_text_field($variant['label'] ?? '');
                $price = floatval($variant['price'] ?? 0);
                $id    = sanitize_text_field($variant['id'] ?? '');

                if ( empty($id) && !empty($label) ) {
                    $id = sanitize_title($label) . '_' . uniqid();
                }

                if ( !empty($label) && $price > 0 ) {
                    $clean_variants[] = array(
                        'id'    => $id,
                        'label' => $label, 
                        'price' => $price
                    );
                }
            }
        }

        return array(
            'variants' => $clean_variants,
        );
    }

    public function render_frontend_ui( $product_id, $ingredient_id, $strategy_data ) {
        $input_name = $ingredient_id ? "mbe_data[ingredients][{$ingredient_id}][variants]" : "mbe_data[product][variants]";
        
        $variants = $strategy_data['variants'] ?? array();
        $currency = get_woocommerce_currency_symbol();

        if ( empty($variants) ) {
            if ( is_user_logged_in() && current_user_can('edit_products') ) {
                echo '<p style="color:#d97706; font-size:11px; padding:4px; border:1px dashed #fbbf24; border-radius:4px; margin:0;">';
                echo '⚠ ' . esc_html__('Stratégie "Variante" active mais aucune variante (Tares/Poids) n\'est enregistrée.', 'market-behavior-engine');
                echo '</p>';
            }
            return;
        }
        ?>
        <div class="mbe-strategy-ui mbe-strategy-ui-variants">
            <div class="mbe-variants-grid">
                <?php 
                $first = true;
                foreach($variants as $variant) : 
                    if ( ! is_array($variant) ) continue;
                    $checked = $first ? 'checked' : '';
                    $first = false;
                ?>
                    <label class="mbe-variant-label">
                        <input type="radio" name="<?php echo esc_attr($input_name); ?>" value="<?php echo esc_attr($variant['id']); ?>" data-price="<?php echo esc_attr($variant['price']); ?>" <?php echo $checked; ?> />
                        <span class="mbe-variant-box">
                            <span class="mbe-variant-name"><?php echo esc_html($variant['label']); ?></span>
                            <span class="mbe-variant-price"><?php echo esc_html(number_format($variant['price'], 0, ',', ' ') . ' ' . $currency); ?></span>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    public function validate_request( $request_data, $product_id, $ingredient_id ) {
        $val = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['variants'] ?? '') : ($request_data['product']['variants'] ?? '');
        $val = sanitize_text_field( wp_unslash( $val ) );
        if ( empty( $val ) ) {
            return new WP_Error( 'mbe_invalid_variant', __( 'Veuillez sélectionner une variante', 'market-behavior-engine' ) );
        }
        return true;
    }

    public function calculate_price( $request_data, $product_id, $strategy_data, $ingredient_id ) {
        $val = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['variants'] ?? '') : ($request_data['product']['variants'] ?? '');
        $val = sanitize_text_field( wp_unslash( $val ) );
        $variants = $strategy_data['variants'] ?? array();
        foreach ( $variants as $variant ) {
            if ( $variant['id'] === $val ) {
                return floatval($variant['price']);
            }
        }
        return 0; // Variante non trouvée
    }

    public function get_cart_item_metadata( $request_data, $product_id, $strategy_data, $ingredient_id = null ) {
        $raw = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['variants'] ?? '') : ($request_data['product']['variants'] ?? '');
        $val = sanitize_text_field( wp_unslash( $raw ) );
        $variants = $strategy_data['variants'] ?? array();
        $label = '';
        foreach ( $variants as $variant ) {
            if ( $variant['id'] === $val ) {
                $label = $variant['label'];
                break;
            }
        }
        return array(
            'strategy_id' => 'variants',
            'qty'         => 1, // Fixe pour variante
            'unit_label'  => $label,
            'variant_id'  => $val,
            'variant_name'=> $label,
        );
    }
}

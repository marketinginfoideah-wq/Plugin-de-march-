<?php
/**
 * Stratégie Budget Libre.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes/strategies
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Strategy_Free_Budget implements MBE_Pricing_Strategy_Interface {

    public function get_id() {
        return 'free_budget';
    }

    public function get_label() {
        return __( 'Budget Libre', 'market-behavior-engine' );
    }

    public function render_admin_options( $product_id, $ingredient_id, $current_data ) {
        $prefix = $ingredient_id ? "mbe_ingredients[{$ingredient_id}][strategies][free_budget]" : "mbe_strategies[free_budget]";
        $min_price = $current_data['min_price'] ?? 0;
        $price_step = $current_data['price_step'] ?? 50;
        $presets = $current_data['presets'] ?? '';
        $currency = get_woocommerce_currency_symbol();

        ?>
        <div class="mbe-strategy-options mbe-strategy-free-budget" data-strategy="free_budget">
            <div class="mbe-strat-fields">
                <p class="form-field">
                    <label><?php esc_html_e( 'Prix/Budget Minimum', 'market-behavior-engine' ); ?></label>
                    <input type="number" name="<?php echo esc_attr($prefix); ?>[min_price]" value="<?php echo esc_attr($min_price); ?>" step="1" class="short" />
                </p>
                <p class="form-field">
                    <label><?php esc_html_e( 'Pas d\'incrément', 'market-behavior-engine' ); ?></label>
                    <input type="number" name="<?php echo esc_attr($prefix); ?>[price_step]" value="<?php echo esc_attr($price_step); ?>" step="1" class="short" />
                    <span class="description"><?php echo sprintf( esc_html__( 'Ex: 50 %s', 'market-behavior-engine' ), esc_html($currency) ); ?></span>
                </p>
                <p class="form-field">
                    <label><?php esc_html_e( 'Portions suggérées (virgule)', 'market-behavior-engine' ); ?></label>
                    <input type="text" name="<?php echo esc_attr($prefix); ?>[presets]" value="<?php echo esc_attr($presets); ?>" class="regular-text" placeholder="100,200,500" />
                </p>
            </div>
        </div>
        <?php
    }

    public function save_admin_options( $post_data, $product_id, $ingredient_id ) {
        return array(
            'min_price'  => floatval( $post_data['min_price'] ?? 0 ),
            'price_step' => floatval( $post_data['price_step'] ?? 0 ),
            'presets'    => sanitize_text_field( $post_data['presets'] ?? '' ),
        );
    }

    public function render_frontend_ui( $product_id, $ingredient_id, $strategy_data ) {
        $input_name = $ingredient_id ? "mbe_data[ingredients][{$ingredient_id}][free_budget]" : "mbe_data[product][free_budget]";
        $currency = get_woocommerce_currency_symbol();
        $presets_raw = $strategy_data['presets'] ?? '';
        $presets = !empty($presets_raw) ? array_map('trim', explode(',', $presets_raw)) : array();
        
        ?>
        <div class="mbe-strategy-ui mbe-strategy-ui-free-budget">
            <?php if ( ! empty($presets) ) : ?>
                <div class="mbe-presets">
                    <?php foreach($presets as $p) : 
                        $val = floatval($p);
                        if ( $val <= 0 ) continue;
                    ?>
                        <button type="button" class="mbe-preset-btn" data-value="<?php echo esc_attr($val); ?>">
                            +<?php echo esc_html( number_format($val, 0, ',', ' ') . ' ' . $currency ); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="mbe-price-input-group">
                <button type="button" class="mbe-step-btn mbe-budget-minus">−</button>
                <div class="mbe-input-container">
                    <input type="number" name="<?php echo esc_attr($input_name); ?>" class="mbe-price-input mbe-budget-input" 
                           min="<?php echo esc_attr($strategy_data['min_price'] ?? 0); ?>" 
                           step="<?php echo esc_attr($strategy_data['price_step'] ?? 1); ?>" 
                           placeholder="<?php esc_attr_e( 'Votre budget', 'market-behavior-engine' ); ?>" />
                    <span class="mbe-currency-badge"><?php echo esc_html($currency); ?></span>
                </div>
                <button type="button" class="mbe-step-btn mbe-budget-plus">+</button>
            </div>
            <div class="mbe-budget-validation"></div>
        </div>
        <?php
    }

    public function validate_request( $request_data, $product_id, $ingredient_id ) {
        $val = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['free_budget'] ?? 0) : ($request_data['product']['free_budget'] ?? 0);
        $val = floatval( wp_unslash( $val ) );
        if ( $val <= 0 ) {
            return new WP_Error( 'mbe_invalid_budget', __( 'Le budget doit être supérieur à 0', 'market-behavior-engine' ) );
        }
        return true;
    }

    public function calculate_price( $request_data, $product_id, $strategy_data, $ingredient_id ) {
        $val = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['free_budget'] ?? 0) : ($request_data['product']['free_budget'] ?? 0);
        return floatval( wp_unslash( $val ) );
    }

    public function get_cart_item_metadata( $request_data, $product_id, $strategy_data, $ingredient_id = null ) {
        $val = $ingredient_id ? ($request_data['ingredients'][$ingredient_id]['free_budget'] ?? 0) : ($request_data['product']['free_budget'] ?? 0);
        $val = floatval( wp_unslash( $val ) );
        return array(
            'strategy_id' => 'free_budget',
            'amount'      => $val,
            'unit_label'  => __( 'Budget', 'market-behavior-engine' ),
        );
    }
}

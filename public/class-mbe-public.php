<?php
/**
 * Gère le frontend public : assets, rendu des interfaces produit.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/public
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Public {

    /**
     * Enregistre les widgets Elementor.
     *
     * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
     */
    public function register_elementor_widgets( $widgets_manager ) {
        if ( file_exists( MBE_PLUGIN_DIR . 'includes/integrations/class-mbe-elementor-widget.php' ) ) {
            require_once MBE_PLUGIN_DIR . 'includes/integrations/class-mbe-elementor-widget.php';
            if ( class_exists( 'MBE_Elementor_Product_Widget' ) ) {
                $widgets_manager->register( new \MBE_Elementor_Product_Widget() );
            }
        }
    }

    /**
     * Enqueue les styles frontend si nécessaire.
     */
    public function enqueue_styles() {
        if ( ! is_product() && ! is_cart() && ! is_checkout() ) {
            return;
        }

        // Charger la police Google depuis les réglages
        $options     = get_option( 'mbe_ui_settings', array() );
        $font_family = $options['font_family'] ?? 'Inter';
        $font_slug   = str_replace( ' ', '+', $font_family );

        wp_enqueue_style(
            'mbe-google-fonts',
            "https://fonts.googleapis.com/css2?family={$font_slug}:wght@300;400;500;600;700&display=swap",
            array(),
            null
        );

        wp_enqueue_style(
            'mbe-public',
            MBE_PLUGIN_URL . 'public/css/mbe-public.css',
            array(),
            MBE_VERSION
        );

        // Injecter les variables CSS dynamiques depuis les réglages
        $this->inject_css_variables( $options );
    }

    /**
     * Injecte les variables CSS calculées depuis les réglages admin.
     *
     * @param array $options Options UI.
     */
    private function inject_css_variables( $options ) {
        $primary           = $options['primary_color']     ?? '#000000';
        $secondary         = $options['secondary_color']   ?? '#4b5563';
        $accent            = $options['accent_color']      ?? '#10b981';
        $button_text_color = $options['button_text_color'] ?? '#ffffff';
        $title_color       = $options['title_color']       ?? '#111827';
        $text_color        = $options['text_color']        ?? '#374151';
        $panel_bg_color    = $options['panel_bg_color']    ?? '#ffffff';
        $font_family       = $options['font_family']       ?? 'Inter';
        $border_radius     = absint( $options['border_radius'] ?? 12 );

        $css = ":root {
            --mbe-primary: {$primary};
            --mbe-secondary: {$secondary};
            --mbe-accent: {$accent};
            --mbe-btn-text: {$button_text_color};
            --mbe-title-color: {$title_color};
            --mbe-text-color: {$text_color};
            --mbe-panel-bg: {$panel_bg_color};
            --mbe-font: '{$font_family}', sans-serif;
            --mbe-radius: {$border_radius}px;
        }";

        wp_add_inline_style( 'mbe-public', $css );
    }

    /**
     * Enqueue les scripts frontend.
     */
    public function enqueue_scripts() {
        if ( ! is_product() ) {
            return;
        }

        wp_enqueue_script(
            'mbe-public',
            MBE_PLUGIN_URL . 'public/js/mbe-public.js',
            array( 'jquery' ),
            MBE_VERSION,
            true
        );

        $options = get_option( 'mbe_ui_settings', array() );

        $currency_symbol = get_woocommerce_currency_symbol();
        $label_persons   = isset( $options['label_persons'] )   ? $options['label_persons']   : __( 'Nombre de personnes', 'market-behavior-engine' );
        $label_budget    = isset( $options['label_budget'] )    ? $options['label_budget']     : __( 'Votre budget', 'market-behavior-engine' );
        $label_total     = isset( $options['label_total'] )     ? $options['label_total']      : __( 'Total estimé', 'market-behavior-engine' );

        wp_localize_script( 'mbe-public', 'mbeData', array(
            'ajax_url'      => admin_url( 'admin-ajax.php' ),
            'nonce'         => wp_create_nonce( 'mbe_nonce' ),
            'currency'      => $currency_symbol,
            'label_persons' => $label_persons,
            'label_budget'  => $label_budget,
            'label_total'   => $label_total,
            'i18n'          => array(
                'min_price_error'  => __( 'Le montant est inférieur au minimum.', 'market-behavior-engine' ),
                'amount_required'  => __( 'Veuillez saisir un montant.', 'market-behavior-engine' ),
                'ingredient_error' => __( 'Veuillez sélectionner au moins un ingrédient.', 'market-behavior-engine' ),
                'persons_label'    => __( 'personne(s)', 'market-behavior-engine' ),
            ),
        ) );
    }

    /**
     * Rend l'interface MBE avant le bouton « Ajouter au panier ».
     * Affiche :
     *  - L'interface Marché ou Repas si le comportement MBE est actif
     */
    public function render_market_interface() {
        global $product;

        if ( ! $product ) {
            return;
        }

        $product_id = $product->get_id();
        $options    = get_option( 'mbe_ui_settings', array() );

        // ── Interface MBE spécifique (Marché / Repas) ──
        if ( ! MBE_Product_Manager::is_mbe_product( $product_id ) ) {
            return;
        }

        $behavior = MBE_Product_Manager::get_behavior( $product_id );

        if ( MBE_Product_Manager::BEHAVIOR_MARKET === $behavior ) {
            $this->render_market_ui( $product_id, $options );
        } elseif ( MBE_Product_Manager::BEHAVIOR_MEAL === $behavior ) {
            $this->render_meal_ui( $product_id, $options );
        }
    }

    /**
     * Rend l'interface pour un Produit à Tarification Avancée (Marché).
     * Parse les stratégies actives et affiche des Tabs.
     *
     * @param int   $product_id ID produit.
     * @param array $options    Réglages UI.
     */
    private function render_market_ui( $product_id, $options ) {
        $prod_strats = MBE_Product_Manager::get_product_strategies( $product_id );
        $active_strats = $prod_strats['active'];
        $strats_data = $prod_strats['data'];
        
        if ( empty($active_strats) ) {
            return;
        }

        $registry = MBE_Pricing_Registry::get_instance();
        $opts = get_option( 'mbe_ui_settings', array() );
        $template = $opts['template_slug'] ?? 'classic';
        ?>
        <div class="mbe-market-ui mbe-template-<?php echo esc_attr( $template ); ?>" data-product-id="<?php echo esc_attr( $product_id ); ?>">
            <input type="hidden" name="mbe_strategy_id" id="mbe_strategy_id" value="<?php echo esc_attr( $active_strats[0] ); ?>" />

            <div class="mbe-market-card">
                <?php if ( count($active_strats) > 1 ) : ?>
                    <div class="mbe-strategy-tabs">
                        <?php foreach ( $active_strats as $index => $strat_id ) : 
                            $strategy = $registry->get_strategy( $strat_id );
                            if ( ! $strategy ) continue;
                            $active_class = $index === 0 ? 'mbe-tab-active' : '';
                        ?>
                            <button type="button" class="mbe-tab-btn <?php echo esc_attr($active_class); ?>" data-target="mbe_strat_ui_<?php echo esc_attr($strat_id); ?>" data-strategy-id="<?php echo esc_attr($strat_id); ?>">
                                <?php echo esc_html($strategy->get_label()); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="mbe-strategy-panels">
                    <?php foreach ( $active_strats as $index => $strat_id ) : 
                        $strategy = $registry->get_strategy( $strat_id );
                        if ( ! $strategy ) continue;
                        $display = $index === 0 ? 'block' : 'none';
                        $data = $strats_data[$strat_id] ?? array();
                    ?>
                        <div id="mbe_strat_ui_<?php echo esc_attr($strat_id); ?>" class="mbe-strategy-panel" style="display: <?php echo esc_attr($display); ?>;">
                            <?php $strategy->render_frontend_ui( $product_id, null, $data ); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Rend l'interface pour un Produit Repas.
     *
     * @param int   $product_id ID produit.
     * @param array $options    Réglages UI.
     */
    private function render_meal_ui( $product_id, $options ) {
        $settings        = MBE_Product_Manager::get_meal_settings( $product_id );
        $ingredients_cfg = $settings['ingredients'];
        $default_persons = $settings['default_persons'];
        $max_persons     = $settings['max_persons'];
        $currency = get_woocommerce_currency_symbol();

        if ( empty( $ingredients_cfg ) ) {
            echo '<p class="mbe-notice">' . esc_html__( 'Aucun ingrédient configuré pour ce repas.', 'market-behavior-engine' ) . '</p>';
            return;
        }

        // Calcul du total initial (tous les ingrédients, 1 personne)
        $initial_total = 0.0;
        foreach ( $ingredients_cfg as $ing ) {
            $pid = absint( $ing['product_id'] );
            $p   = wc_get_product( $pid );
            $price = $p ? floatval( $p->get_price() ) : floatval( $ing['base_price'] );
            $initial_total += $price * floatval( $ing['qty_per_person'] ?: 1 ) * $default_persons;
        }
        $opts = get_option( 'mbe_ui_settings', array() );
        $template = $opts['template_slug'] ?? 'classic';
        ?>
        <div class="mbe-meal-ui mbe-template-<?php echo esc_attr( $template ); ?>" data-product-id="<?php echo esc_attr( $product_id ); ?>"
             data-max-persons="<?php echo esc_attr( $max_persons ); ?>">

            <?php if ( 'wizard-step' === $template ) : ?>
                <div class="mbe-wizard-progress">
                    <div class="mbe-progress-bar" style="width: 33.33%"></div>
                    <span class="mbe-step-indicator"><?php esc_html_e( 'Étape 1/3', 'market-behavior-engine' ); ?></span>
                </div>
            <?php endif; ?>

            <!-- SÉLECTEUR NOMBRE DE PERSONNES (STEP 1) -->
            <div class="mbe-meal-persons mbe-step-block" data-step="1">
                <div class="mbe-meal-persons__header">
                    <span class="mbe-icon">👥</span>
                    <h3><?php echo esc_html( $options['label_persons'] ?? __( 'Nombre de personnes', 'market-behavior-engine' ) ); ?></h3>
                </div>
                <div class="mbe-persons-stepper">
                    <button type="button" class="mbe-stepper-btn mbe-persons-minus" aria-label="Moins">−</button>
                    <div class="mbe-persons-display">
                        <span id="mbe_persons_value"><?php echo esc_html( $default_persons ); ?></span>
                        <span class="mbe-persons-label"><?php esc_html_e( 'pers.', 'market-behavior-engine' ); ?></span>
                    </div>
                    <button type="button" class="mbe-stepper-btn mbe-persons-plus" aria-label="Plus">+</button>
                </div>
                <input type="hidden" name="mbe_persons" id="mbe_persons" value="<?php echo esc_attr( $default_persons ); ?>" />
                
                <?php if ( 'wizard-step' === $template ) : ?>
                    <div class="mbe-wizard-actions">
                        <button type="button" class="mbe-wizard-next button alt"><?php esc_html_e( 'Choisir les ingrédients', 'market-behavior-engine' ); ?> →</button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- LISTE DES INGRÉDIENTS (STEP 2) -->
            <div class="mbe-ingredients-section mbe-step-block" data-step="2">
                <div class="mbe-ingredients-header">
                    <span class="mbe-icon">🧺</span>
                    <h3><?php echo esc_html( $options['label_ingredients'] ?? __( 'Ingrédients', 'market-behavior-engine' ) ); ?></h3>
                </div>

                <div class="mbe-ingredients-list" id="mbe_ingredients_list">
                    <?php foreach ( $ingredients_cfg as $ingredient ) :
                        $pid        = absint( $ingredient['product_id'] );
                        $wc_product = wc_get_product( $pid );
                        $name       = $ingredient['name'] ?: ( $wc_product ? $wc_product->get_name() : '' );

                        // ✅ FIX PRIX : Base admin prioritaire, sinon prix WooCommerce
                        $admin_price = floatval( $ingredient['base_price'] ?? 0 );
                        $base_price  = $admin_price > 0
                            ? $admin_price
                            : ( $wc_product ? floatval( $wc_product->get_price() ) : 0 );
                        
                        $required = !empty( $ingredient['required'] );
                        $qty_pp   = floatval( $ingredient['qty_per_person'] ?? 1 );

                        // Stratégies de l'ingrédient
                        $active_strats = $ingredient['active_strategies'] ?? array();
                        $strats_data = $ingredient['strategies_data'] ?? array();
                        $registry = MBE_Pricing_Registry::get_instance();

                        $checked    = $required ? 'checked disabled' : 'checked';
                    ?>
                        <div class="mbe-ingredient-item <?php echo $required ? 'mbe-ingredient--required' : ''; ?>"
                             data-product-id="<?php echo esc_attr( $pid ); ?>"
                             data-qty-per-person="<?php echo esc_attr( $qty_pp ); ?>">

                            <div class="mbe-ingredient-content">
                                <!-- Checkbox + Nom -->
                                <label class="mbe-ingredient-label-part">
                                    <div class="mbe-ingredient-check">
                                        <input type="checkbox"
                                               name="mbe_ingredients[]"
                                               value="<?php echo esc_attr( $pid ); ?>"
                                               class="mbe-ingredient-checkbox"
                                               <?php echo esc_attr( $checked ); ?> />
                                        <span class="mbe-checkbox-custom"></span>
                                    </div>
                                    <div class="mbe-ingredient-info">
                                        <span class="mbe-ingredient-name">
                                            <?php echo esc_html( $name ); ?>
                                            <?php if ( $required ) : ?>
                                                <span class="mbe-required-badge"><?php esc_html_e( 'Requis', 'market-behavior-engine' ); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </label>

                                <?php if ( ! empty( $active_strats ) ) : ?>
                                    <div class="mbe-ingredient-strategies">
                                        <input type="hidden" name="mbe_ing_strategy_id[<?php echo esc_attr( $pid ); ?>]" class="mbe-ing-active-strategy" value="<?php echo esc_attr( $active_strats[0] ); ?>" />
                                        
                                        <?php if ( count( $active_strats ) > 1 ) : ?>
                                            <div class="mbe-ing-strategy-tabs">
                                                <?php foreach ( $active_strats as $idx => $strat_id ) : 
                                                    $strategy = $registry->get_strategy( $strat_id );
                                                    if ( ! $strategy ) continue;
                                                    $active_class = $idx === 0 ? 'mbe-tab-active' : '';
                                                ?>
                                                    <button type="button" class="mbe-ing-tab-btn <?php echo esc_attr($active_class); ?>" data-target="mbe_ing_<?php echo esc_attr($pid); ?>_strat_<?php echo esc_attr($strat_id); ?>" data-strategy-id="<?php echo esc_attr($strat_id); ?>">
                                                        <?php echo esc_html($strategy->get_label()); ?>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>

                                        <div class="mbe-ing-strategy-panels">
                                            <?php foreach ( $active_strats as $idx => $strat_id ) : 
                                                $strategy = $registry->get_strategy( $strat_id );
                                                if ( ! $strategy ) continue;
                                                $display = $idx === 0 ? 'block' : 'none';
                                                $data = $strats_data[$strat_id] ?? array();
                                                $data['base_price'] = $base_price;
                                            ?>
                                                <div id="mbe_ing_<?php echo esc_attr($pid); ?>_strat_<?php echo esc_attr($strat_id); ?>" class="mbe-ing-strategy-panel" style="display: <?php echo esc_attr($display); ?>;">
                                                    <?php $strategy->render_frontend_ui( null, $pid, $data ); ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php else : ?>
                                    <p style="font-size: 13px; color: #dc2626;"><?php esc_html_e( 'Aucune stratégie de tarification configurée.', 'market-behavior-engine' ); ?></p>
                                <?php endif; ?>

                                <!-- Prix ligne calculé par le script -->
                                <div class="mbe-ing-line-total">
                                    <span class="mbe-ing-line-price-display">0</span>
                                    <span class="mbe-ing-currency"><?php echo esc_html( $currency ); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ( 'wizard-step' === $template ) : ?>
                    <div class="mbe-wizard-actions">
                        <button type="button" class="mbe-wizard-prev button"><?php esc_html_e( '← Précédent', 'market-behavior-engine' ); ?></button>
                        <button type="button" class="mbe-wizard-next button alt"><?php esc_html_e( 'Voir le total', 'market-behavior-engine' ); ?> →</button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- TOTAL EN TEMPS RÉEL (STEP 3) -->
            <div class="mbe-meal-total mbe-step-block" data-step="3">
                <div class="mbe-meal-total__label">
                    <span class="mbe-icon">💰</span>
                    <?php echo esc_html( $options['label_total'] ?? __( 'Total estimé', 'market-behavior-engine' ) ); ?>
                </div>
                <div class="mbe-meal-total__amount">
                    <span id="mbe_meal_total"><?php echo esc_html( number_format( $initial_total, 0, ',', ' ' ) ); ?></span>
                    <span class="mbe-total-currency"><?php echo esc_html( $currency ); ?></span>
                </div>

                <?php if ( 'wizard-step' === $template ) : ?>
                    <div class="mbe-wizard-actions">
                        <button type="button" class="mbe-wizard-prev button"><?php esc_html_e( '← Modifier mes choix', 'market-behavior-engine' ); ?></button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}

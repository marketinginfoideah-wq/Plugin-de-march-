<?php
/**
 * Onglet "Market Settings" sur la fiche produit WooCommerce.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Product_Tab {

    /**
     * Ajoute l'onglet "Market Settings" dans les onglets de données produit.
     *
     * @param array $tabs Onglets existants.
     * @return array
     */
    public function add_market_tab( $tabs ) {
        $tabs['mbe_market'] = array(
            'label'    => __( '🛒 Market Settings', 'market-behavior-engine' ),
            'target'   => 'mbe_market_data',
            'class'    => array( 'show_if_simple', 'show_if_variable', 'show_if_grouped', 'show_if_external' ),
            'priority' => 80,
        );
        return $tabs;
    }

    /**
     * Affiche le contenu de l'onglet Market Settings.
     */
    public function render_market_panel() {
        global $post;
        $product_id = $post->ID;
        $behavior   = MBE_Product_Manager::get_behavior( $product_id );
        $market     = MBE_Product_Manager::get_market_settings( $product_id );
        $meal       = MBE_Product_Manager::get_meal_settings( $product_id );
        $unit       = MBE_Product_Manager::get_unit_settings( $product_id );
        ?>
        <div id="mbe_market_data" class="panel woocommerce_options_panel mbe-panel">

            <!-- EN-TÊTE DU PANEL -->
            <div class="mbe-panel-header" style="display: flex; align-items: center; gap: 16px;">
                <div class="mbe-header-anim-icon">🛒</div>
                <div>
                    <h2><?php esc_html_e( 'Market Behavior Engine', 'market-behavior-engine' ); ?></h2>
                    <p class="description" style="color: rgba(255,255,255,0.75);"><?php esc_html_e( 'Configurez le comportement tarifaire de ce produit sur le marché.', 'market-behavior-engine' ); ?></p>
                </div>
            </div>

            <div class="mbe-panel-body">

                <!-- ===== TYPE DE PRODUIT ===== -->
                <div class="mbe-behavior-group">
                    <p class="form-field">
                        <label for="mbe_behavior"><?php esc_html_e( 'Type de Produit', 'market-behavior-engine' ); ?></label>
                        <select id="mbe_behavior" name="mbe_behavior" class="wc-enhanced-select">
                            <option value="normal" <?php selected( $behavior, 'normal' ); ?>><?php esc_html_e( '— Standard WooCommerce —', 'market-behavior-engine' ); ?></option>
                            <option value="market" <?php selected( $behavior, 'market' ); ?>><?php esc_html_e( '🏪 Produit à Tarification Avancée', 'market-behavior-engine' ); ?></option>
                            <option value="meal"   <?php selected( $behavior, 'meal' );   ?>><?php esc_html_e( '🍲 Produit Repas (composition ingrédients)', 'market-behavior-engine' ); ?></option>
                        </select>
                    </p>
                </div>

                <!-- ===== SECTION STRATÉGIES (PRODUIT MARCHÉ) ===== -->
                <div id="mbe_section_strategies" class="mbe-section" style="<?php echo 'market' !== $behavior ? 'display:none;' : ''; ?>">
                    <h3 class="mbe-section-title"><?php esc_html_e( '💳 Stratégies de tarification actives', 'market-behavior-engine' ); ?></h3>

                    <?php
                    $registry    = MBE_Pricing_Registry::get_instance();
                    $all_strats  = $registry->get_all_strategies();
                    $prod_strats = MBE_Product_Manager::get_product_strategies( $product_id );
                    $active_strats = $prod_strats['active'];
                    $strats_data   = $prod_strats['data'];
                    ?>

                    <!-- Toggles des stratégies -->
                    <div class="mbe-strategies-toggles options_group">
                        <?php foreach ( $all_strats as $strat_id => $strategy ) : ?>
                            <p class="form-field">
                                <input type="checkbox"
                                       id="mbe_active_strategy_<?php echo esc_attr( $strat_id ); ?>"
                                       name="mbe_active_strategies[]"
                                       value="<?php echo esc_attr( $strat_id ); ?>"
                                       class="mbe-strategy-toggle"
                                       data-target="mbe_strategy_params_<?php echo esc_attr( $strat_id ); ?>"
                                       <?php checked( in_array( $strat_id, $active_strats, true ) ); ?> />
                                <label for="mbe_active_strategy_<?php echo esc_attr( $strat_id ); ?>">
                                    <?php echo esc_html( $strategy->get_label() ); ?>
                                </label>
                            </p>
                        <?php endforeach; ?>
                    </div>

                    <!-- Paramètres des stratégies -->
                    <div class="mbe-strategies-params">
                        <?php foreach ( $all_strats as $strat_id => $strategy ) : ?>
                            <div id="mbe_strategy_params_<?php echo esc_attr( $strat_id ); ?>"
                                 class="mbe-strategy-param-block options_group"
                                 style="<?php echo in_array( $strat_id, $active_strats, true ) ? '' : 'display:none;'; ?>">
                                <h4><?php echo sprintf( esc_html__( 'Paramètres : %s', 'market-behavior-engine' ), esc_html( $strategy->get_label() ) ); ?></h4>
                                <?php
                                $data = $strats_data[ $strat_id ] ?? array();
                                $strategy->render_admin_options( $product_id, null, $data );
                                ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ===== SECTION REPAS ===== -->
                <div id="mbe_section_meal" class="mbe-section" style="<?php echo 'meal' !== $behavior ? 'display:none;' : ''; ?>">
                    <h3 class="mbe-section-title"><?php esc_html_e( '🍲 Paramètres Produit Repas', 'market-behavior-engine' ); ?></h3>

                    <!-- Paramètres personnes -->
                    <div class="options_group">
                        <p class="form-field">
                            <label for="mbe_default_persons"><?php esc_html_e( 'Nombre de personnes par défaut', 'market-behavior-engine' ); ?></label>
                            <input type="number" id="mbe_default_persons" name="mbe_default_persons"
                                   value="<?php echo esc_attr( $meal['default_persons'] ); ?>"
                                   min="1" step="1" class="short" />
                        </p>
                        <p class="form-field">
                            <label for="mbe_max_persons"><?php esc_html_e( 'Nombre maximum de personnes', 'market-behavior-engine' ); ?></label>
                            <input type="number" id="mbe_max_persons" name="mbe_max_persons"
                                   value="<?php echo esc_attr( $meal['max_persons'] ); ?>"
                                   min="1" step="1" class="short" />
                        </p>
                    </div>

                    <!-- Tableau des ingrédients -->
                    <div class="mbe-ingredients-section">
                        <h4><?php esc_html_e( 'Ingrédients', 'market-behavior-engine' ); ?></h4>
                        <p class="description"><?php esc_html_e( 'Sélectionnez les produits WooCommerce qui composent ce repas.', 'market-behavior-engine' ); ?></p>

                        <table class="widefat mbe-ingredients-table" id="mbe_ingredients_table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Produit (ingrédient)', 'market-behavior-engine' ); ?></th>
                                    <th><?php esc_html_e( 'Qté / pers.', 'market-behavior-engine' ); ?></th>
                                    <th><?php esc_html_e( 'Obligatoire', 'market-behavior-engine' ); ?></th>
                                    <th><?php esc_html_e( 'Stratégies de Tarification', 'market-behavior-engine' ); ?></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="mbe_ingredients_body">
                                <?php foreach ( $meal['ingredients'] as $index => $ingredient ) : ?>
                                    <?php $this->render_ingredient_row( $index, $ingredient ); ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <button type="button" id="mbe_add_ingredient" class="button button-secondary mbe-btn-add">
                            ➕ <?php esc_html_e( 'Ajouter un ingrédient', 'market-behavior-engine' ); ?>
                        </button>
                    </div>
                </div>

            </div><!-- .mbe-panel-body -->

            <?php wp_nonce_field( 'mbe_save_product_meta', 'mbe_product_nonce' ); ?>
        </div>

        <script type="text/template" id="tmpl-mbe-ingredient-row">
            <?php
            ob_start();
            $this->render_ingredient_row( 'MBE_INDEX_PLACEHOLDER', array() );
            $row_template = ob_get_clean();
            echo $row_template;
            ?>
        </script>
        <?php
    }

    /**
     * Affiche une ligne d'ingrédient dans le tableau.
     *
     * @param int|string $index      Index de la ligne.
     * @param array      $ingredient Données de l'ingrédient.
     */
    private function render_ingredient_row( $index, $ingredient ) {
        $pid    = absint( $ingredient['product_id'] ?? 0 );
        $name   = esc_html( $ingredient['name'] ?? '' );
        $qty_pp = floatval( $ingredient['qty_per_person'] ?? 1 );

        if ( ! $name && $pid ) {
            $p    = wc_get_product( $pid );
            $name = $p ? esc_html( $p->get_name() ) : '';
        }

        $registry      = MBE_Pricing_Registry::get_instance();
        $all_strats    = $registry->get_all_strategies();
        $active_strats = $ingredient['active_strategies'] ?? array();
        $strats_data   = $ingredient['strategies_data'] ?? array();
        ?>
        <tr class="mbe-ingredient-row">

            <!-- Colonne : Produit -->
            <td>
                <input type="hidden" class="mbe-ingredient-id"
                       name="mbe_ingredients[<?php echo esc_attr( $index ); ?>][product_id]"
                       value="<?php echo esc_attr( $pid ); ?>" />
                <input type="hidden" class="mbe-ingredient-name"
                       name="mbe_ingredients[<?php echo esc_attr( $index ); ?>][name]"
                       value="<?php echo esc_attr( $name ); ?>" />
                <span class="mbe-ingredient-display">
                    <?php echo $name ?: '<em>' . esc_html__( 'Sélectionner un produit', 'market-behavior-engine' ) . '</em>'; ?>
                </span>
                <button type="button" class="button-link mbe-pick-product"><?php esc_html_e( 'Changer', 'market-behavior-engine' ); ?></button>
            </td>

            <!-- Colonne : Quantité par personne -->
            <td>
                <input type="number"
                       name="mbe_ingredients[<?php echo esc_attr( $index ); ?>][qty_per_person]"
                       value="<?php echo esc_attr( $qty_pp ); ?>"
                       min="0.01" step="0.01" placeholder="1" />
            </td>

            <!-- Colonne : Obligatoire -->
            <td>
                <input type="checkbox"
                       name="mbe_ingredients[<?php echo esc_attr( $index ); ?>][required]"
                       value="1"
                       <?php checked( ! empty( $ingredient['required'] ) ); ?> />
            </td>

            <!-- Colonne : Stratégies de tarification -->
            <td class="mbe-ingredient-strategies-td">
                <div class="mbe-ingredient-strats-wrap">
                    <?php foreach ( $all_strats as $strat_id => $strategy ) :
                        $cb_id = 'mbe_ing_cb_' . esc_attr( $index ) . '_' . esc_attr( $strat_id );
                        $is_active = in_array( $strat_id, $active_strats, true );
                    ?>
                        <div class="mbe-strategy-item-container">
                            <div class="mbe-ing-strat-toggle-row">
                                <input type="checkbox"
                                       id="<?php echo $cb_id; ?>"
                                       name="mbe_ingredients[<?php echo esc_attr( $index ); ?>][active_strategies][]"
                                       value="<?php echo esc_attr( $strat_id ); ?>"
                                       class="mbe-strategy-toggle"
                                       data-target="mbe_ing_<?php echo esc_attr( $index ); ?>_strat_<?php echo esc_attr( $strat_id ); ?>"
                                       <?php checked( $is_active ); ?> />
                                <label for="<?php echo $cb_id; ?>" class="mbe-ing-strat-label">
                                    <?php echo esc_html( $strategy->get_label() ); ?>
                                </label>
                            </div>
                            
                            <div id="mbe_ing_<?php echo esc_attr( $index ); ?>_strat_<?php echo esc_attr( $strat_id ); ?>"
                                 class="mbe-ing-strat-param-block"
                                 style="<?php echo $is_active ? '' : 'display:none;'; ?>">
                                <?php
                                $data = $strats_data[ $strat_id ] ?? array();
                                $strategy->render_admin_options( null, $index, $data );
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </td>

            <!-- Colonne : Supprimer -->
            <td>
                <button type="button" class="button mbe-remove-ingredient" title="<?php esc_attr_e( 'Supprimer', 'market-behavior-engine' ); ?>">✕</button>
            </td>

        </tr>
        <?php
    }

    /**
     * Sauvegarde les métadonnées de l'onglet Market Settings.
     *
     * @param int $product_id ID du produit.
     */
    public function save_market_meta( $product_id ) {
        if ( ! isset( $_POST['mbe_product_nonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mbe_product_nonce'] ) ), 'mbe_save_product_meta' ) ) {
            return;
        }

        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $product_id ) ) {
            return;
        }

        MBE_Product_Manager::save_product_meta( $product_id, $_POST );
    }

    /**
     * AJAX : Recherche des produits / ingrédients pour l'admin.
     */
    public function ajax_search_ingredients() {
        check_ajax_referer( 'mbe_admin_nonce', 'nonce' );

        if ( ! current_user_can( 'edit_products' ) ) {
            wp_send_json_error( array( 'message' => 'Unauthorized' ) );
        }

        $term = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) );

        $query = new WP_Query( array(
            'post_type'      => 'product',
            'posts_per_page' => 20,
            's'              => $term,
            'post_status'    => 'publish',
            'fields'         => 'ids',
        ) );

        $results = array();
        foreach ( $query->posts as $pid ) {
            $p = wc_get_product( $pid );
            if ( $p ) {
                $results[] = array(
                    'id'    => $pid,
                    'text'  => $p->get_name() . ' (' . wc_price( $p->get_price() ) . ')',
                    'price' => floatval( $p->get_price() ),
                    'name'  => $p->get_name(),
                );
            }
        }

        wp_send_json( array( 'results' => $results ) );
    }
}

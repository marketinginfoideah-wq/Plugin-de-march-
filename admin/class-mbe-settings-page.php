<?php
/**
 * Page de réglages globaux "Market UI Settings".
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/admin
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Settings_Page {

    /**
     * Ajoute la page de réglages dans le menu admin.
     */
    public function add_settings_page() {
        add_menu_page(
            __( 'Market Behavior Engine', 'market-behavior-engine' ),
            __( 'Market Engine', 'market-behavior-engine' ),
            'manage_woocommerce',
            'mbe-settings',
            array( $this, 'render_settings_page' ),
            'dashicons-store',
            58
        );

        add_submenu_page(
            'mbe-settings',
            __( 'Réglages UI', 'market-behavior-engine' ),
            __( 'Réglages UI', 'market-behavior-engine' ),
            'manage_woocommerce',
            'mbe-settings',
            array( $this, 'render_settings_page' )
        );

        add_submenu_page(
            'mbe-settings',
            __( 'Documentation MBE', 'market-behavior-engine' ),
            __( '📖 Guide d\'utilisation', 'market-behavior-engine' ),
            'manage_woocommerce',
            'mbe-documentation',
            array( $this, 'render_documentation_page' )
        );
    }

    /**
     * Affiche la page de documentation.
     */
    public function render_documentation_page() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        include MBE_PLUGIN_DIR . 'admin/views/html-mbe-documentation.php';
    }

    /**
     * Enregistre les sections et champs des réglages.
     */
    public function register_settings() {
        register_setting(
            'mbe_settings_group',
            'mbe_ui_settings',
            array( $this, 'sanitize_settings' )
        );

        // Section: Couleurs
        add_settings_section( 'mbe_colors', __( '🎨 Couleurs', 'market-behavior-engine' ), null, 'mbe-settings' );
        add_settings_field( 'primary_color',   __( 'Couleur principale', 'market-behavior-engine' ),          array( $this, 'field_color' ), 'mbe-settings', 'mbe_colors', array( 'key' => 'primary_color',   'default' => '#f59e0b' ) );
        add_settings_field( 'button_text_color', __( 'Couleur texte bouton', 'market-behavior-engine' ),      array( $this, 'field_color' ), 'mbe-settings', 'mbe_colors', array( 'key' => 'button_text_color', 'default' => '#ffffff' ) );
        add_settings_field( 'secondary_color', __( 'Couleur secondaire', 'market-behavior-engine' ),          array( $this, 'field_color' ), 'mbe-settings', 'mbe_colors', array( 'key' => 'secondary_color', 'default' => '#4b5563' ) );
        add_settings_field( 'accent_color',    __( 'Couleur d\'accent', 'market-behavior-engine' ),           array( $this, 'field_color' ), 'mbe-settings', 'mbe_colors', array( 'key' => 'accent_color',    'default' => '#10b981' ) );
        add_settings_field( 'title_color',     __( 'Couleur des titres', 'market-behavior-engine' ),          array( $this, 'field_color' ), 'mbe-settings', 'mbe_colors', array( 'key' => 'title_color',     'default' => '#111827' ) );
        add_settings_field( 'text_color',      __( 'Couleur du texte', 'market-behavior-engine' ),            array( $this, 'field_color' ), 'mbe-settings', 'mbe_colors', array( 'key' => 'text_color',      'default' => '#374151' ) );
        add_settings_field( 'panel_bg_color',  __( 'Arrière-plan (panneaux)', 'market-behavior-engine' ),     array( $this, 'field_color' ), 'mbe-settings', 'mbe_colors', array( 'key' => 'panel_bg_color',  'default' => '#ffffff' ) );

        // Section: Typographie
        add_settings_section( 'mbe_typography', __( '✏️ Typographie', 'market-behavior-engine' ), null, 'mbe-settings' );
        add_settings_field( 'font_family',   __( 'Police de caractères', 'market-behavior-engine' ),     array( $this, 'field_font' ),   'mbe-settings', 'mbe_typography', array( 'key' => 'font_family' ) );
        add_settings_field( 'border_radius', __( 'Arrondi des coins (px)', 'market-behavior-engine' ), array( $this, 'field_number' ), 'mbe-settings', 'mbe_typography', array( 'key' => 'border_radius', 'default' => '12', 'min' => '0', 'max' => '32' ) );

        // Section: Templates
        add_settings_section( 'mbe_templates', __( '🖼️ Templates & Design', 'market-behavior-engine' ), null, 'mbe-settings' );
        add_settings_field( 'template_slug', __( 'Choisir un Template', 'market-behavior-engine' ), array( $this, 'field_template_selector' ), 'mbe-settings', 'mbe_templates', array( 'key' => 'template_slug', 'default' => 'classic' ) );

        // Section: Labels
        add_settings_section( 'mbe_labels', __( '🏷️ Labels & Textes', 'market-behavior-engine' ), null, 'mbe-settings' );
        add_settings_field( 'label_persons',     __( 'Label "Nb. personnes"', 'market-behavior-engine' ),   array( $this, 'field_text' ), 'mbe-settings', 'mbe_labels', array( 'key' => 'label_persons',     'default' => 'Nombre de personnes' ) );
        add_settings_field( 'label_budget',      __( 'Label "Budget"', 'market-behavior-engine' ),           array( $this, 'field_text' ), 'mbe-settings', 'mbe_labels', array( 'key' => 'label_budget',      'default' => 'Votre budget' ) );
        add_settings_field( 'label_ingredients', __( 'Label "Ingrédients"', 'market-behavior-engine' ),      array( $this, 'field_text' ), 'mbe-settings', 'mbe_labels', array( 'key' => 'label_ingredients', 'default' => 'Choisissez vos ingrédients' ) );
        add_settings_field( 'label_total',       __( 'Label "Total"', 'market-behavior-engine' ),            array( $this, 'field_text' ), 'mbe-settings', 'mbe_labels', array( 'key' => 'label_total',       'default' => 'Total estimé' ) );
    }

    /**
     * Retourne la liste des templates disponibles.
     */
    public function get_templates() {
        return array(
            'classic' => array(
                'label'       => __( 'Classic Standard', 'market-behavior-engine' ),
                'description' => __( 'Disposition verticale classique, idéale pour tout type de produit.', 'market-behavior-engine' ),
                'premium'     => false,
            ),
            'modern-glass' => array(
                'label'       => __( 'Modern Grid (Glass)', 'market-behavior-engine' ),
                'description' => __( 'Affichage en grille sur 2 colonnes avec effet de transparence.', 'market-behavior-engine' ),
                'premium'     => false,
            ),
            'minimalist' => array(
                'label'       => __( 'Minimalist List', 'market-behavior-engine' ),
                'description' => __( 'Focus sur le texte, idéal pour les menus épurés.', 'market-behavior-engine' ),
                'premium'     => false,
            ),
            'premium-dark' => array(
                'label'       => __( 'Gold & Sidebar (Premium)', 'market-behavior-engine' ),
                'description' => __( 'Structure en 2 colonnes (Paramètres à gauche, Ingrédients à droite).', 'market-behavior-engine' ),
                'premium'     => true,
            ),
            'neumorphic' => array(
                'label'       => __( 'Neumorphic Cards (Premium)', 'market-behavior-engine' ),
                'description' => __( 'Cartes flottantes avec ombres douces et reliefs.', 'market-behavior-engine' ),
                'premium'     => true,
            ),
            'sidebar-cards' => array(
                'label'       => __( 'Full Dashboard (Premium)', 'market-behavior-engine' ),
                'description' => __( 'Mise en page type application/SaaS complète.', 'market-behavior-engine' ),
                'premium'     => true,
            ),
            'wizard-step' => array(
                'label'       => __( 'Wizard Step-by-Step (Premium)', 'market-behavior-engine' ),
                'description' => __( 'Processus guidé en 3 étapes (Personnes -> Choix -> Total).', 'market-behavior-engine' ),
                'premium'     => true,
            ),
        );
    }

    /**
     * Affiche le sélecteur visuel de templates.
     */
    public function field_template_selector( $args ) {
        $options = get_option( 'mbe_ui_settings', array() );
        $current = $options[ $args['key'] ] ?? $args['default'];
        $templates = $this->get_templates();
        ?>
        <div class="mbe-template-selector-grid">
            <?php foreach ( $templates as $slug => $data ) : 
                $is_active = ( $current === $slug );
                $locked_class = $data['premium'] ? 'mbe-template-locked' : '';
                $checked = $is_active ? 'checked' : '';
            ?>
                <label class="mbe-template-option <?php echo $is_active ? 'is-selected' : ''; ?> <?php echo $locked_class; ?>">
                    <input type="radio" name="mbe_ui_settings[template_slug]" value="<?php echo esc_attr($slug); ?>" <?php echo $checked; ?> style="display:none;" />
                    <div class="mbe-template-card">
                        <div class="mbe-template-preview mbe-preview-<?php echo esc_attr($slug); ?>">
                            <?php if ( $data['premium'] ) : ?>
                                <span class="mbe-premium-badge">PREMIUM ✨</span>
                            <?php endif; ?>
                            <div class="mbe-mockup">
                                <span></span><span></span><span></span>
                            </div>
                        </div>
                        <div class="mbe-template-info">
                            <strong><?php echo esc_html( $data['label'] ); ?></strong>
                            <p><?php echo esc_html( $data['description'] ); ?></p>
                        </div>
                    </div>
                </label>
            <?php endforeach; ?>
        </div>
        <style>
            .mbe-template-selector-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 20px;
                padding: 10px 0;
            }
            .mbe-template-option {
                cursor: pointer;
                border: 2px solid transparent;
                border-radius: 12px;
                transition: all 0.3s ease;
                background: #f9fafb;
                overflow: hidden;
                display: block;
            }
            .mbe-template-option.is-selected {
                border-color: #f59e0b;
                background: #fffbeb;
                box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            }
            .mbe-template-card {
                height: 100%;
                display: flex;
                flex-direction: column;
            }
            .mbe-template-preview {
                height: 120px;
                background: #e5e7eb;
                position: relative;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .mbe-preview-classic { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
            .mbe-preview-modern-glass { background: linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%); }
            .mbe-preview-minimalist { background: #f3f4f6; }
            .mbe-preview-premium-dark { background: #111827; }
            .mbe-preview-neumorphic { background: #e0e5ec; }
            .mbe-preview-sidebar-cards { background: linear-gradient(135deg, #10b981 0%, #059669 100%); }
            
            .mbe-premium-badge {
                position: absolute;
                top: 8px;
                right: 8px;
                background: #111827;
                color: #fbbf24;
                font-size: 9px;
                font-weight: 800;
                padding: 3px 6px;
                border-radius: 4px;
                letter-spacing: 1px;
            }
            .mbe-template-info {
                padding: 12px;
            }
            .mbe-template-info strong {
                display: block;
                font-size: 13px;
                margin-bottom: 4px;
            }
            .mbe-template-info p {
                font-size: 11px;
                color: #6b7280;
                margin: 0;
                line-height: 1.4;
            }
            .mbe-mockup {
                width: 100%;
                height: 60px;
                background: rgba(255,255,255,0.2);
                border-radius: 6px;
                padding: 8px;
                display: flex;
                flex-direction: column;
                gap: 5px;
            }
            .mbe-mockup span {
                height: 6px;
                width: 80%;
                background: rgba(255,255,255,0.4);
                border-radius: 3px;
            }
            .mbe-mockup span:nth-child(2) { width: 50%; }
            .mbe-mockup span:last-child { height: 12px; width: 100%; background: rgba(255,255,255,0.6); margin-top: auto; }
            
            .mbe-template-locked {
                position: relative;
            }
            .mbe-template-locked:after {
                content: '🔒';
                position: absolute;
                bottom: 8px;
                right: 8px;
                font-size: 14px;
            }
        </style>
        <?php
    }

    /**
     * Affiche la page de réglages.
     */
    public function render_settings_page() {
        $options = get_option( 'mbe_ui_settings', array() );
        ?>
        <div class="wrap mbe-settings-wrap">

            <!-- EN-TÊTE -->
            <div class="mbe-settings-header">
                <div class="mbe-settings-header-left">
                    <h1 style="display: flex; align-items: center; gap: 16px;">
                        <span class="mbe-header-anim-icon-large">🛍️</span>
                        <span style="display: flex; align-items: center; gap: 10px;">
                            <?php esc_html_e( 'Market Behavior Engine', 'market-behavior-engine' ); ?>
                            <span class="mbe-version">v<?php echo esc_html( MBE_VERSION ); ?></span>
                        </span>
                    </h1>
                    <p><?php esc_html_e( 'Configurez l\'apparence et les textes de vos interfaces marché.', 'market-behavior-engine' ); ?></p>
                </div>

                <!-- Signature Donald Lucide -->
                <div class="mbe-donad-badge">
                    <div class="mbe-donad-icon">DL</div>
                    <div class="mbe-donad-text">
                        <span class="mbe-donad-name">Donald Lucide</span>
                        <span class="mbe-donad-sub"><?php esc_html_e( 'Agence IDEAH COMMUNICATION (IDEAH Group)', 'market-behavior-engine' ); ?></span>
                    </div>
                </div>
            </div>

            <!-- GRILLE PRINCIPALE -->
            <div class="mbe-settings-grid">

                <!-- COLONNE FORMULAIRE -->
                <div class="mbe-settings-main">
                    <form method="post" action="options.php">
                        <?php
                        settings_fields( 'mbe_settings_group' );
                        do_settings_sections( 'mbe-settings' );
                        submit_button( __( '💾 Enregistrer les réglages', 'market-behavior-engine' ) );
                        ?>
                    </form>
                </div>

                <!-- SIDEBAR -->
                <div class="mbe-settings-sidebar">

                    <!-- Types de produits -->
                    <div class="mbe-info-card">
                        <h3>📦 <?php esc_html_e( 'Types de produits', 'market-behavior-engine' ); ?></h3>
                        <ul>
                            <li>
                                <strong>🏪 <?php esc_html_e( 'Tarification Avancée', 'market-behavior-engine' ); ?></strong>
                                <?php esc_html_e( 'Paliers, variantes ou budget libre.', 'market-behavior-engine' ); ?>
                            </li>
                            <li>
                                <strong>🍲 <?php esc_html_e( 'Produit Repas', 'market-behavior-engine' ); ?></strong>
                                <?php esc_html_e( 'Composition d\'ingrédients avec prix calculé.', 'market-behavior-engine' ); ?>
                            </li>
                            <li>
                                <strong>⚙️ <?php esc_html_e( 'Standard WooCommerce', 'market-behavior-engine' ); ?></strong>
                                <?php esc_html_e( 'Comportement normal, sans modification.', 'market-behavior-engine' ); ?>
                            </li>
                        </ul>
                    </div>

                    <!-- Devise WooCommerce -->
                    <div class="mbe-info-card">
                        <h3>💱 <?php esc_html_e( 'Devise WooCommerce', 'market-behavior-engine' ); ?></h3>
                        <p style="font-size:12px; color:#6b7280; margin:0 0 8px;">
                            <?php esc_html_e( 'Récupérée automatiquement depuis WooCommerce.', 'market-behavior-engine' ); ?>
                        </p>
                        <div class="mbe-currency-display">
                            <span class="mbe-currency-symbol"><?php echo esc_html( get_woocommerce_currency_symbol() ); ?></span>
                            <div>
                                <div class="mbe-currency-name"><?php echo esc_html( get_woocommerce_currency() ); ?></div>
                                <div class="mbe-currency-note"><?php esc_html_e( 'Utilisé sur tout le site', 'market-behavior-engine' ); ?></div>
                            </div>
                        </div>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=general' ) ); ?>"
                           class="button" style="margin-top:10px; width:100%; text-align:center; display:block;">
                            ⚙️ <?php esc_html_e( 'Modifier la devise', 'market-behavior-engine' ); ?>
                        </a>
                    </div>

                    <!-- Card signature Donald Lucide -->
                    <div class="mbe-info-card mbe-donad-sidebar-card">
                        <div class="mbe-donad-logo">DL</div>
                        <h3>Donald Lucide</h3>
                        <p class="mbe-donad-sub-title"><?php esc_html_e( 'IDEAH COMMUNICATION | IDEAH Group', 'market-behavior-engine' ); ?></p>

                        <div class="mbe-donad-divider"></div>

                        <div class="mbe-donad-info-line">
                            <span>🔌</span>
                            <span><?php esc_html_e( 'Plugin :', 'market-behavior-engine' ); ?> <strong>Market Behavior Engine</strong></span>
                        </div>
                        <div class="mbe-donad-info-line">
                            <span>📦</span>
                            <span><?php esc_html_e( 'Version :', 'market-behavior-engine' ); ?> <strong>v<?php echo esc_html( MBE_VERSION ); ?></strong></span>
                        </div>
                        <div class="mbe-donad-info-line">
                            <span>⚡</span>
                            <span><?php esc_html_e( 'Compatible :', 'market-behavior-engine' ); ?> <strong>WooCommerce</strong></span>
                        </div>
                    </div>

                </div><!-- /.mbe-settings-sidebar -->

            </div><!-- /.mbe-settings-grid -->

        </div><!-- /.mbe-settings-wrap -->
        <?php
    }

    /**
     * Champ couleur.
     */
    public function field_color( $args ) {
        $options = get_option( 'mbe_ui_settings', array() );
        $key     = $args['key'];
        $value   = $options[ $key ] ?? $args['default'];
        echo '<div style="display:flex;align-items:center;gap:10px;">';
        echo '<input type="color" id="mbe_' . esc_attr( $key ) . '" name="mbe_ui_settings[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" />';
        echo '<span class="mbe-color-preview" style="background:' . esc_attr( $value ) . '"></span>';
        echo '<code style="font-size:12px;color:#6b7280;">' . esc_html( $value ) . '</code>';
        echo '</div>';
    }

    /**
     * Champ texte.
     */
    public function field_text( $args ) {
        $options = get_option( 'mbe_ui_settings', array() );
        $key     = $args['key'];
        $value   = $options[ $key ] ?? ( $args['default'] ?? '' );
        echo '<input type="text" id="mbe_' . esc_attr( $key ) . '" name="mbe_ui_settings[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" class="regular-text" />';
    }

    /**
     * Champ numérique.
     */
    public function field_number( $args ) {
        $options = get_option( 'mbe_ui_settings', array() );
        $key     = $args['key'];
        $value   = $options[ $key ] ?? ( $args['default'] ?? '' );
        $min     = $args['min'] ?? '0';
        $max     = $args['max'] ?? '';
        echo '<input type="number" id="mbe_' . esc_attr( $key ) . '" name="mbe_ui_settings[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" min="' . esc_attr( $min ) . '" max="' . esc_attr( $max ) . '" class="small-text" />';
    }

    /**
     * Champ sélection de police.
     */
    public function field_font( $args ) {
        $options = get_option( 'mbe_ui_settings', array() );
        $key     = $args['key'];
        $value   = $options[ $key ] ?? 'Inter';
        $fonts   = array( 'Inter', 'Roboto', 'Poppins', 'Outfit', 'Nunito', 'Lato', 'Open Sans' );
        echo '<select id="mbe_' . esc_attr( $key ) . '" name="mbe_ui_settings[' . esc_attr( $key ) . ']" style="min-width:180px;">';
        foreach ( $fonts as $font ) {
            echo '<option value="' . esc_attr( $font ) . '" ' . selected( $value, $font, false ) . '>' . esc_html( $font ) . '</option>';
        }
        echo '</select>';
    }

    /**
     * Sanitise les données des réglages.
     *
     * @param array $input Données du formulaire.
     * @return array
     */
    public function sanitize_settings( $input ) {
        $clean = array();

        $color_keys = array( 'primary_color', 'secondary_color', 'accent_color', 'button_text_color', 'title_color', 'text_color', 'panel_bg_color' );
        foreach ( $color_keys as $k ) {
            if ( isset( $input[ $k ] ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $input[ $k ] ) ) {
                $clean[ $k ] = $input[ $k ];
            }
        }

        $text_keys = array( 'label_persons', 'label_budget', 'label_ingredients', 'label_total' );
        foreach ( $text_keys as $k ) {
            $clean[ $k ] = sanitize_text_field( $input[ $k ] ?? '' );
        }

        $allowed_fonts = array( 'Inter', 'Roboto', 'Poppins', 'Outfit', 'Nunito', 'Lato', 'Open Sans' );
        $clean['font_family'] = in_array( $input['font_family'] ?? '', $allowed_fonts, true )
            ? $input['font_family']
            : 'Inter';

        $clean['border_radius'] = absint( $input['border_radius'] ?? 12 );

        $allowed_templates = array_keys( $this->get_templates() );
        $clean['template_slug'] = in_array( $input['template_slug'] ?? '', $allowed_templates, true )
            ? $input['template_slug']
            : 'classic';

        return $clean;
    }
}

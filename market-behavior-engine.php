<?php
/**
 * Plugin Name:       Market Behavior Engine
 * Plugin URI:        https://marchedantokapa.com
 * Description:       Simule le comportement d'achat au marché africain dans WooCommerce : prix flexible, composition de repas par ingrédients, ajustement par nombre de personnes.
 * Version:           1.1.7
 * Author:            Donald Lucide (IDEAH COMMUNICATION)
 * Author URI:        https://marchedantokapa.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       market-behavior-engine
 * Domain Path:       /languages
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * WC tested up to:   9.0
 *
 * @package MarketBehaviorEngine
 */

// Sécurité : empêcher l'accès direct
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Déclarer compatibilité HPOS WooCommerce
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

// Constantes du plugin
define( 'MBE_VERSION', '1.1.7' );
define( 'MBE_PLUGIN_FILE', __FILE__ );
define( 'MBE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MBE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MBE_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Chargement anticipé des classes nécessaires aux hooks d'activation
// (doit se faire AVANT register_activation_hook/register_deactivation_hook)
require_once MBE_PLUGIN_DIR . 'includes/class-mbe-activator.php';
require_once MBE_PLUGIN_DIR . 'includes/class-mbe-deactivator.php';

/**
 * Classe principale du plugin Market Behavior Engine.
 *
 * @since 1.0.0
 */
final class Market_Behavior_Engine {

    /**
     * Instance unique (Singleton).
     *
     * @var Market_Behavior_Engine
     */
    private static $instance = null;

    /**
     * Le loader qui orchestre tous les hooks.
     *
     * @var MBE_Loader
     */
    protected $loader;

    /**
     * Retourne l'instance unique du plugin.
     *
     * @return Market_Behavior_Engine
     */
    public static function get_instance() {
        if ( is_null( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructeur privé.
     */
    private function __construct() {
        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
        $this->define_public_hooks();
    }

    /**
     * Charge toutes les dépendances du plugin.
     */
    private function load_dependencies() {
        require_once MBE_PLUGIN_DIR . 'includes/class-mbe-loader.php';
        require_once MBE_PLUGIN_DIR . 'includes/class-mbe-i18n.php';
        
        // Architecture Pricing Strategies
        require_once MBE_PLUGIN_DIR . 'includes/strategies/class-mbe-strategy-interface.php';
        require_once MBE_PLUGIN_DIR . 'includes/strategies/class-mbe-pricing-registry.php';

        // activator & deactivator sont déjà chargés en dehors de la classe
        require_once MBE_PLUGIN_DIR . 'includes/class-mbe-product-manager.php';
        require_once MBE_PLUGIN_DIR . 'includes/class-mbe-market-engine.php';
        require_once MBE_PLUGIN_DIR . 'includes/class-mbe-meal-engine.php';
        require_once MBE_PLUGIN_DIR . 'includes/class-mbe-cart-manager.php';
        require_once MBE_PLUGIN_DIR . 'admin/class-mbe-admin.php';
        require_once MBE_PLUGIN_DIR . 'admin/class-mbe-product-tab.php';
        require_once MBE_PLUGIN_DIR . 'admin/class-mbe-settings-page.php';
        require_once MBE_PLUGIN_DIR . 'public/class-mbe-public.php';

        $this->loader = new MBE_Loader();
    }

    /**
     * Définit la locale pour l'internationalisation.
     */
    private function set_locale() {
        $i18n = new MBE_i18n();
        $this->loader->add_action( 'plugins_loaded', $i18n, 'load_plugin_textdomain' );
    }

    /**
     * Enregistre tous les hooks liés à l'admin.
     */
    private function define_admin_hooks() {
        $admin       = new MBE_Admin();
        $product_tab = new MBE_Product_Tab();
        $settings    = new MBE_Settings_Page();

        // Admin assets
        $this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_styles' );
        $this->loader->add_action( 'admin_enqueue_scripts', $admin, 'enqueue_scripts' );

        // Menu admin
        $this->loader->add_action( 'admin_menu', $settings, 'add_settings_page' );
        $this->loader->add_action( 'admin_init', $settings, 'register_settings' );

        // Lien Réglages dans la liste des plugins
        $this->loader->add_filter( 'plugin_action_links_' . MBE_PLUGIN_BASENAME, $admin, 'add_plugin_action_links' );

        // Onglet produit
        $this->loader->add_filter( 'woocommerce_product_data_tabs', $product_tab, 'add_market_tab' );
        $this->loader->add_action( 'woocommerce_product_data_panels', $product_tab, 'render_market_panel' );
        $this->loader->add_action( 'woocommerce_process_product_meta', $product_tab, 'save_market_meta' );

        // AJAX admin : chargement des produits ingrédients
        $this->loader->add_action( 'wp_ajax_mbe_search_ingredients', $product_tab, 'ajax_search_ingredients' );
    }

    /**
     * Enregistre tous les hooks liés au frontend.
     */
    private function define_public_hooks() {
        $public        = new MBE_Public();
        $cart_manager  = new MBE_Cart_Manager();
        $market_engine = new MBE_Market_Engine();
        $meal_engine   = new MBE_Meal_Engine();

        // Public assets
        $this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_styles' );
        $this->loader->add_action( 'wp_enqueue_scripts', $public, 'enqueue_scripts' );

        // Interface produit frontend
        $this->loader->add_action( 'woocommerce_before_add_to_cart_button', $public, 'render_market_interface' );

        // Hooks WooCommerce panier
        $this->loader->add_filter( 'woocommerce_add_cart_item_data', $cart_manager, 'add_cart_item_data', 10, 3 );
        $this->loader->add_action( 'woocommerce_before_calculate_totals', $cart_manager, 'set_custom_price', 10, 1 );
        $this->loader->add_filter( 'woocommerce_get_item_data', $cart_manager, 'display_cart_item_data', 10, 2 );
        $this->loader->add_filter( 'woocommerce_add_to_cart_validation', $cart_manager, 'validate_cart_item', 10, 3 );

        // Sauvegarder les données dans la commande
        $this->loader->add_action( 'woocommerce_checkout_create_order_line_item', $cart_manager, 'save_order_item_meta', 10, 4 );

        // AJAX frontend
        $this->loader->add_action( 'wp_ajax_mbe_get_ingredient_price', $meal_engine, 'ajax_get_ingredient_price' );
        $this->loader->add_action( 'wp_ajax_nopriv_mbe_get_ingredient_price', $meal_engine, 'ajax_get_ingredient_price' );

        // Intégration Elementor
        $this->loader->add_action( 'elementor/widgets/register', $public, 'register_elementor_widgets' );
    }

    /**
     * Lance l'exécution du plugin.
     */
    public function run() {
        $this->loader->run();
    }
}

/**
 * Hooks d'activation / désactivation.
 */
register_activation_hook( __FILE__, array( 'MBE_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'MBE_Deactivator', 'deactivate' ) );

/**
 * Initialise le plugin après que les plugins sont chargés.
 */
function mbe_run_plugin() {
    // Vérifier que WooCommerce est actif
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-error"><p>' .
                 esc_html__( 'Market Behavior Engine nécessite WooCommerce pour fonctionner. Veuillez installer et activer WooCommerce.', 'market-behavior-engine' ) .
                 '</p></div>';
        } );
        return;
    }

    $plugin = Market_Behavior_Engine::get_instance();
    $plugin->run();
}
add_action( 'plugins_loaded', 'mbe_run_plugin' );

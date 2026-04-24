<?php
/**
 * Registre des stratégies de tarification MBE.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes/strategies
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Pricing_Registry {

    /**
     * @var MBE_Pricing_Strategy_Interface[]
     */
    private $strategies = array();

    /**
     * @var MBE_Pricing_Registry
     */
    private static $instance = null;

    /**
     * Constructeur privé (Singleton).
     */
    private function __construct() {
        $this->register_core_strategies();
    }

    /**
     * Retourne l'instance unique du registre.
     *
     * @return MBE_Pricing_Registry
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Charge et instancie les stratégies de base du système.
     */
    private function register_core_strategies() {
        // Linear
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'strategies/class-mbe-strategy-linear.php';
        $this->register( new MBE_Strategy_Linear() );

        // Free Budget
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'strategies/class-mbe-strategy-free-budget.php';
        $this->register( new MBE_Strategy_Free_Budget() );

        // Tiered
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'strategies/class-mbe-strategy-tiered.php';
        $this->register( new MBE_Strategy_Tiered() );

        // Variants
        require_once plugin_dir_path( dirname( __FILE__ ) ) . 'strategies/class-mbe-strategy-variants.php';
        $this->register( new MBE_Strategy_Variants() );
    }

    /**
     * Enregistre une nouvelle stratégie (permet l'extensibilité par des plugins tiers).
     *
     * @param MBE_Pricing_Strategy_Interface $strategy
     */
    public function register( MBE_Pricing_Strategy_Interface $strategy ) {
        $this->strategies[ $strategy->get_id() ] = $strategy;
    }

    /**
     * Retourne toutes les stratégies enregistrées.
     *
     * @return MBE_Pricing_Strategy_Interface[]
     */
    public function get_all_strategies() {
        return $this->strategies;
    }

    /**
     * Récupère une stratégie par son ID.
     *
     * @param string $id
     * @return MBE_Pricing_Strategy_Interface|null
     */
    public function get_strategy( $id ) {
        return isset( $this->strategies[ $id ] ) ? $this->strategies[ $id ] : null;
    }
}

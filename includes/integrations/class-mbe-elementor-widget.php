<?php
/**
 * Widget Elementor pour Market Behavior Engine.
 *
 * @package MarketBehaviorEngine
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * MBE_Elementor_Product_Widget
 */
class MBE_Elementor_Product_Widget extends \Elementor\Widget_Base {

    /**
     * Nom du widget.
     *
     * @return string
     */
    public function get_name() {
        return 'mbe_market_ui';
    }

    /**
     * Titre du widget.
     *
     * @return string
     */
    public function get_title() {
        return __( 'Market Engine UI', 'market-behavior-engine' );
    }

    /**
     * Icône du widget.
     *
     * @return string
     */
    public function get_icon() {
        return 'eicon-price-list';
    }

    /**
     * Catégorie du widget.
     *
     * @return array
     */
    public function get_categories() {
        return [ 'general', 'woocommerce-elements-single' ];
    }

    /**
     * Rendu du contenu en front-end et éditeur Elementor.
     */
    protected function render() {
        global $product;

        // Assurez-nous que nous avons un produit Woocommerce
        if ( ! is_a( $product, 'WC_Product' ) ) {
            // Tenter de récupérer l'ID via le constructeur de thème/le post
            $product_id = get_the_ID();
            $product = wc_get_product( $product_id );
        }

        if ( ! is_a( $product, 'WC_Product' ) ) {
            echo '<div class="mbe-elementor-placeholder" style="padding: 20px; border: 2px dashed #e2e8f0; text-align: center; color: #64748b;">';
            echo esc_html__( 'Veuillez placer ce widget sur une page Produit WooCommerce.', 'market-behavior-engine' );
            echo '</div>';
            return;
        }

        // Vérifier si le modèle public est disponible
        if ( class_exists( 'MBE_Public' ) ) {
            $mbe_public = new MBE_Public();
            // L'appel direct (sans args) va générer le HTML de l'interface pour ce produit.
            echo '<div class="mbe-elementor-wrapper">';
            $mbe_public->render_market_interface();
            echo '</div>';
        }
    }
}

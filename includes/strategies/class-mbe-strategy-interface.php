<?php
/**
 * Interface pour les stratégies de tarification du Market Behavior Engine.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes/strategies
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

interface MBE_Pricing_Strategy_Interface {

    /**
     * Retourne l'identifiant unique de la stratégie.
     * Exemple : 'linear', 'free_budget', 'tiered', 'variants'
     *
     * @return string
     */
    public function get_id();

    /**
     * Retourne le nom affiché dans l'administration.
     *
     * @return string
     */
    public function get_label();

    /**
     * Affiche les options de configuration dans l'administration.
     *
     * @param int      $product_id ID du produit WooCommerce.
     * @param int|null $ingredient_id ID de l'ingrédient (si dans le scope d'un repas), null sinon.
     * @param array    $current_data Les données déjà sauvegardées pour cette stratégie.
     */
    public function render_admin_options( $product_id, $ingredient_id, $current_data );

    /**
     * Valide et prépare les données sauvegardées depuis le POST admin.
     *
     * @param array    $post_data Les données brutes POSTées.
     * @param int      $product_id L'ID du produit.
     * @param int|null $ingredient_id L'ID de l'ingrédient (si présent).
     * @return array Données propres à sauvegarder dans post_meta.
     */
    public function save_admin_options( $post_data, $product_id, $ingredient_id );

    /**
     * Affiche l'interface client (Frontend) pour cette stratégie.
     *
     * @param int      $product_id ID du produit.
     * @param int|null $ingredient_id ID de l'ingrédient (si repas).
     * @param array    $strategy_data Les données configurées par l'admin.
     */
    public function render_frontend_ui( $product_id, $ingredient_id, $strategy_data );

    /**
     * Intercepte et valide la requête d'ajout au panier.
     *
     * @param array    $request_data Les données (ex: $_POST).
     * @param int      $product_id
     * @param int|null $ingredient_id
     * @return true|WP_Error Retourne true si valide, une erreur sinon.
     */
    public function validate_request( $request_data, $product_id, $ingredient_id );

    /**
     * Calcule le prix final de l'article en fonction de la stratégie.
     *
     * @param array    $request_data
     * @param int      $product_id
     * @param array    $strategy_data
     * @param int|null $ingredient_id
     * @return float
     */
    public function calculate_price( $request_data, $product_id, $strategy_data, $ingredient_id );

    /**
     * Retourne les métadonnées pour le panier (ex: nom de l'unité, variante choisie).
     *
     * @param array    $request_data
     * @param int      $product_id
     * @param int|null $ingredient_id
     * @return array
     */
    public function get_cart_item_metadata( $request_data, $product_id, $strategy_data, $ingredient_id );
}

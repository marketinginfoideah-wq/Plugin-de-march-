<?php
/**
 * Orchestre l'enregistrement de tous les hooks du plugin.
 *
 * @package MarketBehaviorEngine
 * @subpackage MarketBehaviorEngine/includes
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class MBE_Loader {

    /**
     * Tableau des actions enregistrées.
     *
     * @var array
     */
    protected $actions = array();

    /**
     * Tableau des filtres enregistrés.
     *
     * @var array
     */
    protected $filters = array();

    /**
     * Ajoute une action dans la file d'attente.
     *
     * @param string $hook      Le nom du hook WordPress.
     * @param object $component L'instance de la classe.
     * @param string $callback  La méthode à appeler.
     * @param int    $priority  Priorité d'exécution.
     * @param int    $accepted_args Nombre d'arguments acceptés.
     */
    public function add_action( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->actions = $this->add( $this->actions, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Ajoute un filtre dans la file d'attente.
     *
     * @param string $hook      Le nom du hook WordPress.
     * @param object $component L'instance de la classe.
     * @param string $callback  La méthode à appeler.
     * @param int    $priority  Priorité d'exécution.
     * @param int    $accepted_args Nombre d'arguments acceptés.
     */
    public function add_filter( $hook, $component, $callback, $priority = 10, $accepted_args = 1 ) {
        $this->filters = $this->add( $this->filters, $hook, $component, $callback, $priority, $accepted_args );
    }

    /**
     * Utilitaire interne d'ajout de hook.
     */
    private function add( $hooks, $hook, $component, $callback, $priority, $accepted_args ) {
        $hooks[] = array(
            'hook'          => $hook,
            'component'     => $component,
            'callback'      => $callback,
            'priority'      => $priority,
            'accepted_args' => $accepted_args,
        );
        return $hooks;
    }

    /**
     * Enregistre tous les hooks auprès de WordPress.
     */
    public function run() {
        foreach ( $this->filters as $hook ) {
            add_filter(
                $hook['hook'],
                array( $hook['component'], $hook['callback'] ),
                $hook['priority'],
                $hook['accepted_args']
            );
        }

        foreach ( $this->actions as $hook ) {
            add_action(
                $hook['hook'],
                array( $hook['component'], $hook['callback'] ),
                $hook['priority'],
                $hook['accepted_args']
            );
        }
    }
}

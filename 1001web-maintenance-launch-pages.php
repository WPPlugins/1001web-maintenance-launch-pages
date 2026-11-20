<?php
/**
 * Plugin Name: 1001Web Maintenance & Launch Pages
 * Plugin URI: https://maintenancegenius.ca
 * Description: Maintenance and coming soon pages for safe updates: suspends cache plugins, checks the 503 visitors get, flags pages that broke.
 * Version: 2.9.184
 * Author: 1001Web.ca
 * Author URI: https://www.1001web.ca
 * Text Domain: 1001web-maintenance-launch-pages
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * 
 * ============================================
 * ARCHITECTURE
 * ============================================
 * Une classe = une responsabilité, chargement via bootstrap unique.
 *
 * Structure:
 * - 1001web-maintenance-launch-pages.php : Bootstrap (ce fichier)
 * - includes/class-settings.php : Defaults centralisés
 * - includes/class-main.php : Logique maintenance
 * - includes/class-admin.php : Interface admin
 * - includes/class-ajax.php : Handlers AJAX
 * - includes/class-frontend.php : Page maintenance
 * - templates/admin-page.php : Template HTML admin
 * - assets/js/admin.js : JavaScript admin
 * - assets/css/admin.css : Styles admin
 * ============================================
 */

// Sécurité: empêcher l'accès direct
if (!defined('ABSPATH')) {
    exit;
}

// ============================================
// CONSTANTES
// ============================================
define('MGENIUS_VERSION', '2.9.184');
define('MGENIUS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('MGENIUS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MGENIUS_PLUGIN_FILE', __FILE__);

// Cache Guard : pendant la maintenance, coupe la mise en cache des pages des
// la lecture du plugin, avant les plugins de cache (aucun fichier ecrit).
require_once MGENIUS_PLUGIN_DIR . 'includes/class-cache-guard.php';
MGENIUS_Cache_Guard::run();

// ============================================
// CHARGEMENT DES TRADUCTIONS
// ============================================
// WP 6.7+ charge les traductions JIT automatiquement via l'en-tête Text Domain.
// Le plugin n'embarque pas /languages (translate.wordpress.org s'en charge)
// et n'appelle donc pas load_plugin_textdomain, inutile depuis WP 4.6.

// ============================================
// AUTOLOAD DES CLASSES
// ============================================
function mgenius_load_classes() {
    $classes = [
        'class-settings.php',
        'class-support.php',     // Assistance guidée + rapport système
        'class-healthcheck.php', // Vérification de sortie de maintenance
        'class-notifier.php',    // Courriels « prévenez-moi » (v2.9.182)
        'class-main.php',
        'class-admin.php',
        'class-ajax.php',
        // class-frontend.php est chargé à la demande
    ];

    foreach ($classes as $class) {
        require_once MGENIUS_PLUGIN_DIR . 'includes/' . $class;
    }
}

// ============================================
// INITIALISATION
// ============================================
function mgenius_init() {
    // Charger les classes
    mgenius_load_classes();

    // Initialiser les modules
    MGENIUS_Main::init();


    // Admin seulement
    if (is_admin()) {
        $diag_file = MGENIUS_PLUGIN_DIR . 'includes/class-diagnostic.php';
        if (file_exists($diag_file)) {
            require_once $diag_file;
            MGENIUS_Diagnostic::init();
        }
        MGENIUS_Admin::init();
        MGENIUS_Support::init(); // wizard d'assistance + rapport système
    } else {
        // Admin bar toggle sur le frontend
        MGENIUS_Admin::init_admin_bar();
    }
}

// Initialiser AJAX séparément (doit être fait tôt)
function mgenius_init_ajax() {
    mgenius_load_classes();
    MGENIUS_Ajax::init();
}

// Démarrer le plugin sur `init` (compatibilité textdomain WP 6.7+).
add_action('init', 'mgenius_init', 1);
add_action('init', 'mgenius_init_ajax', 1);

// ============================================
// HOOK D'ACTIVATION (doit être au top level)
// ============================================
register_activation_hook(__FILE__, 'mgenius_on_activation');
function mgenius_on_activation($network_wide = false) {
    // v2.9.180 — multisite non supporte (le .htaccess et les plugins de cache
    // sont partages par tout le reseau) : l'activation sur le reseau est
    // refusee avec une explication, plutot que de laisser un comportement
    // indefini. v2.9.182 — l'activation site par site l'est aussi.
    if (is_multisite()) {
        deactivate_plugins(plugin_basename(__FILE__), true, (bool) $network_wide);
        wp_die(
            esc_html__('1001Web Maintenance & Launch Pages cannot be activated on a multisite network: the .htaccess file and the cache plugins are shared by every site of the network, so the plugin is not supported there. It was not activated.', '1001web-maintenance-launch-pages'),
            esc_html__('Plugin not activated', '1001web-maintenance-launch-pages'),
            array('back_link' => true)
        );
    }
    mgenius_load_classes();
    MGENIUS_Main::on_activation();
}

// Desactivation : caches et .htaccess restaures.
register_deactivation_hook(__FILE__, 'mgenius_on_deactivation');
function mgenius_on_deactivation() {
    mgenius_load_classes();
    MGENIUS_Main::on_deactivation();
}

// ============================================
// HOOKS DE DÉSINSTALLATION
// ============================================
// Le fichier uninstall.php gère le nettoyage

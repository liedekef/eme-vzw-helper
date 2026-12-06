<?php
/**
 * Plugin Name:       EME VZW Helper
 * Plugin URI:        https://github.com/liedekef/eme-vzw-helper
 * Update URI:        https://github.com/liedekef/eme-vzw-helper
 * Description:       VZW compliance checklist, wettelijke publicaties (Formulier 1 & 2), statutenwijziging, bestuursbeheer en vrijwilligersregister als uitbreiding op Events Made Easy.
 * Version:           1.1.4
 * Author:            Franky Van Liedekerke
 * Author URI:        https://www.e-dynamics.be
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eme-vzw-helper
 * Requires at least: 6.0
 * Requires PHP:      8.2
 * Requires Plugins:  events-made-easy
 */

defined( 'ABSPATH' ) || exit;

define( 'EME_VZW_VERSION', '1.1.4' );
define( 'EME_VZW_FILE',    __FILE__ );
define( 'EME_VZW_DIR',     plugin_dir_path( __FILE__ ) );
define( 'EME_VZW_URL',     plugin_dir_url( __FILE__ ) );

spl_autoload_register( function ( string $class ): void {
    $prefix = 'EMEVzw\\';
    if ( strncmp( $prefix, $class, strlen( $prefix ) ) !== 0 ) return;
    $file = EME_VZW_DIR . 'includes/' . str_replace( '\\', DIRECTORY_SEPARATOR, substr( $class, strlen( $prefix ) ) ) . '.php';
    if ( file_exists( $file ) ) require_once $file;
} );

function eme_vzw_helper_init(): void {
    if ( ! function_exists( 'eme_get_event' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>'
                . esc_html__( 'EME VZW Helper vereist de plugin Events Made Easy.', 'eme-vzw-helper' )
                . '</p></div>';
        } );
        return;
    }
    EMEVzw\Admin\Menu::init();
    EMEVzw\Config::init();
    EMEVzw\EmeSync::init();
    EMEVzw\Checklist::init();
    EMEVzw\Publications::init();
    EMEVzw\Volunteers::init();
    EMEVzw\Notifications::init();
    EMEVzw\Assets::init();
}
add_action( 'plugins_loaded', 'eme_vzw_helper_init' );

/* ------------------------------------------------------------------
 * DB schema upgrades.
 *
 * The activation hook does not fire on silent plugin updates, so the DB
 * version is checked on every request and the schema is upgraded when it
 * lags behind. Priority 5 => before the rest of the plugin is loaded.
 * ------------------------------------------------------------------ */
add_action( 'plugins_loaded', [ 'EMEVzw\\Installer', 'maybe_upgrade' ], 5 );
add_action( 'wp_initialize_site', [ 'EMEVzw\\Installer', 'new_site' ], 900, 2 );

register_activation_hook( __FILE__, [ 'EMEVzw\\Installer', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'EMEVzw\\Installer', 'deactivate' ] );
register_uninstall_hook( __FILE__, [ 'EMEVzw\\Installer', 'uninstall' ] );

/* ------------------------------------------------------------------
 * Extra links on the plugins overview page
 * ------------------------------------------------------------------ */
function eme_vzw_helper_plugin_row_meta( $links, $file ) {
    if ( strpos( $file, 'eme-vzw-helper.php' ) !== false ) {
        $new_links = [
            'donate Paypal'     => '<a href="https://www.paypal.com/donate/?business=SMGDS4GLCYWNG&no_recurring=0&currency_code=EUR">Donate (Paypal)</a>',
            'Github Sponsoring' => '<a href="https://github.com/sponsors/liedekef">Github sponsoring</a>',
            'Support'           => '<a href="https://github.com/liedekef/eme-vzw-helper">Support</a>',
        ];
        $links = array_merge( $links, $new_links );
    }
    return $links;
}
add_filter( 'plugin_row_meta', 'eme_vzw_helper_plugin_row_meta', 10, 2 );

// BEGIN NOT FOR WP
require_once __DIR__ . '/includes/class-eme-updater.php';
new \EmeVzwHelper\EME_GitHub_Updater( __FILE__, 'liedekef', 'eme-vzw-helper' );
// END NOT FOR WP

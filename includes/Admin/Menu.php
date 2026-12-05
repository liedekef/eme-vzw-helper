<?php
namespace EMEVzw\Admin;

defined( 'ABSPATH' ) || exit;

use EMEVzw\Capabilities;

class Menu {
    public static function init(): void {
        add_action( 'admin_menu', [ __CLASS__, 'register' ] );
    }

    public static function register(): void {
        add_menu_page(
            __( 'EME VZW Helper', 'eme-vzw-helper' ),
            __( 'EME VZW Helper', 'eme-vzw-helper' ),
            Capabilities::menu_cap( 'dashboard' ),
            'emevzwhelper',
            [ __CLASS__, 'page_dashboard' ],
            'dashicons-groups',
            57
        );

        $subpages = [
            [ 'emevzwhelper',              __( 'Dashboard', 'eme-vzw-helper' ),             'dashboard',    [ __CLASS__, 'page_dashboard' ] ],
            [ 'emevzwhelper-checklist',    __( 'Compliance Checklist', 'eme-vzw-helper' ),  'checklist',    [ __CLASS__, 'page_checklist' ] ],
            [ 'emevzwhelper-publications', __( 'Publicaties', 'eme-vzw-helper' ),           'publications', [ __CLASS__, 'page_publications' ] ],
            [ 'emevzwhelper-board',        __( 'Bestuur', 'eme-vzw-helper' ),               'board',        [ __CLASS__, 'page_board' ] ],
            [ 'emevzwhelper-volunteers',   __( 'Vrijwilligers', 'eme-vzw-helper' ),         'volunteers',   [ __CLASS__, 'page_volunteers' ] ],
            [ 'emevzwhelper-config',       __( 'Instellingen', 'eme-vzw-helper' ),          'settings',     [ __CLASS__, 'page_config' ] ],
        ];
        foreach ( $subpages as [ $slug, $title, $page_key, $callback ] ) {
            add_submenu_page( 'emevzwhelper', $title, $title, Capabilities::menu_cap( $page_key ), $slug, $callback );
        }
    }

    private static function load_template( string $name, string $page_key ): void {
        Capabilities::require_view( $page_key );
        $form_disabled = Capabilities::can_manage( $page_key ) ? '' : 'disabled="disabled"';
        $f = EME_VZW_DIR . 'templates/' . $name . '.php';
        if ( file_exists( $f ) ) {
            include $f;
        } else {
            echo "<div class='wrap'><p>Template " . esc_html( $name ) . " niet gevonden.</p></div>";
        }
    }

    public static function page_dashboard():   void { self::load_template( 'dashboard', 'dashboard' ); }
    public static function page_checklist():   void { self::load_template( 'checklist', 'checklist' ); }
    public static function page_publications():void { self::load_template( 'publications', 'publications' ); }
    public static function page_board():       void { self::load_template( 'board', 'board' ); }
    public static function page_volunteers():  void { self::load_template( 'volunteers', 'volunteers' ); }
    public static function page_config():      void { self::load_template( 'config', 'settings' ); }
}

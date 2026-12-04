<?php
namespace EMEVzw;

defined( 'ABSPATH' ) || exit;

class Assets {
    public static function init(): void {
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
    }

    public static function enqueue( string $hook ): void {
        if ( strpos( $hook, 'emevzwhelper' ) === false ) return;
        $config = Config::get();
        wp_enqueue_script( 'emeaccounting-select', EME_PLUGIN_URL . 'js/snapselect/snapselect.min.js', [], EME_VERSION, true );
        wp_enqueue_style( 'emeaccounting-select-css', EME_PLUGIN_URL . 'js/snapselect/snapselect.min.css', [], EME_VERSION );
        wp_enqueue_style( 'eme-vzw-helper', EME_VZW_URL . 'assets/css/admin.css', [], EME_VZW_VERSION );
        wp_enqueue_script( 'eme-vzw-helper', EME_VZW_URL . 'assets/js/admin.js', [ ], EME_VZW_VERSION, true );
        wp_localize_script( 'eme-vzw-helper', 'emeVzw', [
            'nonce'   => wp_create_nonce( 'eme_vzw_nonce' ),
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'i18n'    => [
                'confirm_delete_pub' => __( 'Publicatie verwijderen?', 'eme-vzw-helper' ),
                'confirm_delete'     => __( 'Bestuurder deactiveren? Je kan dit ongedaan maken via "Heractiveer".', 'eme-vzw-helper' ),
                'confirm_reactivate' => __( 'Bestuurder terug activeren?', 'eme-vzw-helper' ),
                'confirm_purge'      => __( 'Bestuurder DEFINITIEF verwijderen? Dit kan niet ongedaan worden gemaakt.', 'eme-vzw-helper' ),
                'purge'              => __( 'Definitief verwijderen', 'eme-vzw-helper' ),
                'cancel'             => __( 'Annuleren', 'eme-vzw-helper' ),
                'currency'           => $config->currency,
                'save'           => __( 'Opslaan', 'eme-vzw-helper' ),
                'saving'         => __( 'Opslaan…', 'eme-vzw-helper' ),
                'saved'          => __( 'Opgeslagen', 'eme-vzw-helper' ),
                'vol_over_limit'     => __( 'Dit overschrijdt een plafond. Bij overschrijding gelden de gewone regels (RSZ/fiscaal) voor alle prestaties van dit kalenderjaar.', 'eme-vzw-helper' ),
                'vol_save_anyway'    => __( 'Toch opslaan', 'eme-vzw-helper' ),
                'vol_confirm_delete' => __( 'Deze rij verwijderen uit het register?', 'eme-vzw-helper' ),
                'vol_imported'       => __( 'Nieuwe voorstellen:', 'eme-vzw-helper' ),
                'pleasewait'     => __( 'Wachten aub', 'eme-vzw-helper' ),
                'emeadminnonce'  => wp_create_nonce( 'eme_admin' ),
                'link_search'    => __( 'Zoeken naar EME-koppelingen…', 'eme-vzw-helper' ),
                'link_none'      => __( 'Geen kandidaatkoppelingen gevonden.', 'eme-vzw-helper' ),
                'link_board'     => __( 'Bestuurder', 'eme-vzw-helper' ),
                'link_candidate' => __( 'EME-persoon', 'eme-vzw-helper' ),
                'link_confirm'   => __( 'Bevestig koppelingen', 'eme-vzw-helper' ),
                'link_select'    => __( 'Kies eerst minstens één EME-persoon.', 'eme-vzw-helper' ),
                'link_saved'     => __( '%d koppeling(en) bewaard.', 'eme-vzw-helper' ),
                'sync_done'      => __( '%d bestuurders staan nu in de EME-groep.', 'eme-vzw-helper' ),
            ],
        ] );
    }
}

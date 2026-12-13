<?php
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery WordPress.DB.DirectDatabaseQuery.NoCaching
namespace EMEVzw;

defined( 'ABSPATH' ) || exit;

class Config {

    public static function init(): void {
        add_action( 'wp_ajax_eme_vzw_save_config',         [ __CLASS__, 'ajax_save' ] );
        add_action( 'wp_ajax_eme_vzw_save_board_member',   [ __CLASS__, 'ajax_save_board' ] );
        add_action( 'wp_ajax_eme_vzw_delete_board_member', [ __CLASS__, 'ajax_delete_board' ] );
        add_action( 'wp_ajax_eme_vzw_purge_board_member',  [ __CLASS__, 'ajax_purge_board' ] );
        add_action( 'wp_ajax_eme_vzw_snapselect_searchemeperson', 'eme_ajax_chooseperson_snapselect' );

        // Bijlagen bij bestuurders.
        add_action( 'wp_ajax_eme_vzw_del_board_attachment',   [ __CLASS__, 'ajax_delete_board_attachment' ] );
        add_action( 'wp_ajax_' . EMEFileAttachments::DOWNLOAD_ACTION, [ __CLASS__, 'ajax_download_board_attachment' ] );

        $upload = wp_upload_dir();
        self::$attachments = new EMEFileAttachments(
            $upload['basedir'] . '/eme-vzw-helper',
            $upload['baseurl'] . '/eme-vzw-helper'
        );
        self::$attachments->protect();
    }

    private const OPTION_NAME = 'emevzw_helper_settings';

    /** @var EMEFileAttachments */
    private static EMEFileAttachments $attachments;

    /**
     * Officiële wettelijke hoedanigheden (wet 4 mei 2023 + WVV).
     * Sleutel = waarde opgeslagen in DB, label = vertaalde weergavenaam.
     */
    public static function legal_capacities(): array {
        return [
            'bestuurder'                                             => __( 'Bestuurder', 'eme-vzw-helper' ),
            'zaakvoerder'                                            => __( 'Zaakvoerder', 'eme-vzw-helper' ),
            'vaste vertegenwoordiger rechtspersoon'                  => __( 'Vaste vertegenwoordiger rechtspersoon', 'eme-vzw-helper' ),
            'plaatsvervangend vaste vertegenwoordiger rechtspersoon' => __( 'Plaatsvervangend vaste vertegenwoordiger rechtspersoon', 'eme-vzw-helper' ),
            'lid van de toezichtraad'                                => __( 'Lid van de toezichtraad', 'eme-vzw-helper' ),
            'lid van het directiecomité'                             => __( 'Lid van het directiecomité', 'eme-vzw-helper' ),
            'lid van de directieraad'                                => __( 'Lid van de directieraad', 'eme-vzw-helper' ),
            'vereffenaar'                                            => __( 'Vereffenaar', 'eme-vzw-helper' ),
            'wettelijk vertegenwoordiger'                            => __( 'Wettelijk vertegenwoordiger', 'eme-vzw-helper' ),
        ];
    }

    /**
     * Interne functies (optioneel, voor vertegenwoordiging en weergave).
     * Sleutel = waarde opgeslagen in DB, label = vertaalde weergavenaam.
     */
    public static function function_titles(): array {
        return [
            ''                     => __( '— Geen —', 'eme-vzw-helper' ),
            'voorzitter'           => __( 'Voorzitter', 'eme-vzw-helper' ),
            'ondervoorzitter'      => __( 'Ondervoorzitter', 'eme-vzw-helper' ),
            'secretaris'           => __( 'Secretaris', 'eme-vzw-helper' ),
            'penningmeester'       => __( 'Penningmeester', 'eme-vzw-helper' ),
            'dagelijks bestuurder' => __( 'Dagelijks bestuurder', 'eme-vzw-helper' ),
        ];
    }

    /**
     * Vertaal een DB-sleutel naar het gelokaliseerde label.
     * Geeft de sleutel zelf terug als er geen match is (veilige fallback).
     */
    public static function legal_capacity_label( string $key ): string {
        return self::legal_capacities()[ $key ] ?? $key;
    }

    public static function function_title_label( string $key ): string {
        return self::function_titles()[ $key ] ?? $key;
    }

    public static function get(): object {
        $defaults = [
            'vzw_name'             => '',
            'vzw_shortname'       => '',
            'vzw_number'         => '',
            'vzw_legal_form'     => 'Vereniging Zonder Winstoogmerk (VZW)',
            'vzw_legal_short_form' => 'VZW',
            'street'             => '',
            'house_number'       => '',
            'house_bus'         => '',
            'postal_code'       => '',
            'city'              => '',
            'country'          => 'België',
            'website'          => '',
            'email'            => '',
            'court'            => '',
            'court_address'    => '',
            'fiscal_year_start_mm' => 1,
            'fiscal_year_start_dd' => 1,
            'fiscal_year_end_mm'   => 12,
            'fiscal_year_end_dd' => 31,
            'currency'         => 'EUR',
            'ubo_last_confirmed'  => null,
            'rpb_last_confirmed'  => null,
            'board_mandate_end'=> null,
            'notification_email' => '',
            'vat_liable'         => 0,
        ];
        return (object) wp_parse_args( get_option( self::OPTION_NAME, [] ), array_merge( $defaults, EmeSync::defaults() ) );
    }

    public static function get_active_board_members(): array {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT * FROM `{$wpdb->prefix}emevzw_board`
             WHERE is_active = 1
             ORDER BY last_name"
        );
    }

    /**
     * Effectief einde van het mandaat van een bestuurder: zijn eigen einddatum,
     * anders de algemene einddatum uit de instellingen (Y-m-d) of null.
     */
    public static function mandate_end_of( object $member ): ?string {
        return $member->end_date ?: ( self::get()->board_mandate_end ?: null );
    }

    /**
     * Vroegste einde van alle actieve mandaten (Y-m-d), of null.
     * Valt terug op de algemene einddatum als er geen actieve bestuurders zijn.
     */
    public static function earliest_mandate_end(): ?string {
        $ends = array_filter( array_map( [ __CLASS__, 'mandate_end_of' ], self::get_active_board_members() ) );
        if ( ! $ends ) {
            return self::get()->board_mandate_end ?: null;
        }
        return min( $ends );
    }

    /**
     * ID-kaart vervalstatus voor een bestuurder.
     * Retourneert ['expired' => bool, 'days' => int|null, 'within_90' => bool].
     * days > 0 = dagen nog te gaan, days < 0 = al verlopen.
     */
    public static function id_card_status( object $member ): array {
        $result = [ 'expired' => false, 'days' => null, 'within_90' => false ];
        $date = $member->id_card_valid_until ?? null;
        if ( ! $date ) {
            return $result;
        }
        $today  = new \DateTime( current_time( 'Y-m-d' ) );
        $until  = new \DateTime( $date );
        $diff   = $today->diff( $until );
        $days   = (int) $diff->format( '%r%a' );
        $result['days']       = $days;
        $result['expired']    = $days < 0;
        $result['within_90']  = $days >= 0 && $days <= 90;
        return $result;
    }

    /**
     * Alle actieve bestuurders wier ID-kaart verloopt binnen 90 dagen (of al verlopen is).
     */
    public static function get_id_card_expiring(): array {
        $out = [];
        foreach ( self::get_active_board_members() as $m ) {
            $status = self::id_card_status( $m );
            if ( $status['days'] !== null && ( $status['expired'] || $status['within_90'] ) ) {
                $out[] = $m;
            }
        }
        usort( $out, function( $a, $b ) {
            $da = $a->id_card_valid_until ?? '';
            $db = $b->id_card_valid_until ?? '';
            return strcmp( $da, $db );
        } );
        return $out;
    }

    /**
     * Alle bestuurders, ongeacht is_active, gesorteerd:
     * actieve leden eerst, daarna inactieve, beide alfabetisch op achternaam.
     */
    public static function get_all_board_members(): array {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT * FROM `{$wpdb->prefix}emevzw_board`
             ORDER BY is_active DESC, last_name"
        );
    }

    public static function get_board_member( int $id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM `{$wpdb->prefix}emevzw_board` WHERE id = %d",
            $id
        ) );
    }

    /**
     * Actieve bestuurders met functie secretaris/voorzitter
     */
    public static function get_legal_representatives(): array {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT * FROM `{$wpdb->prefix}emevzw_board`
             WHERE is_active = 1
             AND function_title IN ('voorzitter','president','chair','secretaris','secretary')
             ORDER BY last_name"
        );
    }

    public static function save( array $data ): int|\WP_Error {
        if ( array_key_exists( 'delete_on_uninstall', $data ) ) {
            update_option( 'emevzw_helper_delete_on_uninstall', sanitize_key( (string) $data['delete_on_uninstall'] ) );
        }

        $current = (array) get_option( self::OPTION_NAME, [] );

        $row = [
            'vzw_name'             => array_key_exists( 'vzw_name', $data ) ? eme_sanitize_request( $data['vzw_name'] ?? '' ) : ( $current['vzw_name'] ?? '' ),
            'vzw_shortname'        => array_key_exists( 'vzw_shortname', $data ) ? eme_sanitize_request( $data['vzw_shortname'] ?? '' ) : ( $current['vzw_shortname'] ?? '' ),
            'vzw_number'           => array_key_exists( 'vzw_number', $data ) ? eme_sanitize_request( $data['vzw_number'] ?? '' ) : ( $current['vzw_number'] ?? '' ),
            'vzw_legal_form'       => array_key_exists( 'vzw_legal_form', $data ) ? eme_sanitize_request( $data['vzw_legal_form'] ?? 'Vereniging Zonder Winstoogmerk (VZW)' ) : ( $current['vzw_legal_form'] ?? 'Vereniging Zonder Winstoogmerk (VZW)' ),
            'vzw_legal_short_form' => array_key_exists( 'vzw_legal_short_form', $data ) ? eme_sanitize_request( $data['vzw_legal_short_form'] ?? 'VZW' ) : ( $current['vzw_legal_short_form'] ?? 'VZW' ),
            'street'               => array_key_exists( 'street', $data ) ? eme_sanitize_request( $data['street'] ?? '' ) : ( $current['street'] ?? '' ),
            'house_number'         => array_key_exists( 'house_number', $data ) ? eme_sanitize_request( $data['house_number'] ?? '' ) : ( $current['house_number'] ?? '' ),
            'house_bus'            => array_key_exists( 'house_bus', $data ) ? eme_sanitize_request( $data['house_bus'] ?? '' ) : ( $current['house_bus'] ?? '' ),
            'postal_code'          => array_key_exists( 'postal_code', $data ) ? eme_sanitize_request( $data['postal_code'] ?? '' ) : ( $current['postal_code'] ?? '' ),
            'city'                 => array_key_exists( 'city', $data ) ? eme_sanitize_request( $data['city'] ?? '' ) : ( $current['city'] ?? '' ),
            'country'              => array_key_exists( 'country', $data ) ? eme_sanitize_request( $data['country'] ?? 'België' ) : ( $current['country'] ?? 'België' ),
            'website'              => array_key_exists( 'website', $data ) ? eme_sanitize_request( $data['website'] ?? '' ) : ( $current['website'] ?? '' ),
            'email'                => array_key_exists( 'email', $data ) ? eme_sanitize_request( $data['email'] ?? '' ) : ( $current['email'] ?? '' ),
            'court'                => array_key_exists( 'court', $data ) ? eme_sanitize_request( $data['court'] ?? '' ) : ( $current['court'] ?? '' ),
            'court_address'       => array_key_exists( 'court_address', $data ) ? eme_sanitize_request( $data['court_address'] ?? '' ) : ( $current['court_address'] ?? '' ),
            'currency'             => 'EUR',
            'fiscal_year_start_mm' => array_key_exists( 'fiscal_year_start_mm', $data ) ? max( 1, min( 12, (int) ( $data['fiscal_year_start_mm'] ?? 1 ) ) ) : (int) ( $current['fiscal_year_start_mm'] ?? 1 ),
            'fiscal_year_start_dd' => array_key_exists( 'fiscal_year_start_dd', $data ) ? max( 1, min( 31, (int) ( $data['fiscal_year_start_dd'] ?? 1 ) ) ) : (int) ( $current['fiscal_year_start_dd'] ?? 1 ),
            'fiscal_year_end_mm'   => array_key_exists( 'fiscal_year_end_mm', $data ) ? max( 1, min( 12, (int) ( $data['fiscal_year_end_mm'] ?? 12 ) ) ) : (int) ( $current['fiscal_year_end_mm'] ?? 12 ),
            'fiscal_year_end_dd'   => array_key_exists( 'fiscal_year_end_dd', $data ) ? max( 1, min( 31, (int) ( $data['fiscal_year_end_dd'] ?? 31 ) ) ) : (int) ( $current['fiscal_year_end_dd'] ?? 31 ),
            'ubo_last_confirmed'   => array_key_exists( 'ubo_last_confirmed', $data ) ? ( ! empty( $data['ubo_last_confirmed'] ) ? eme_sanitize_request( $data['ubo_last_confirmed'] ) : null ) : ( $current['ubo_last_confirmed'] ?? null ),
            'rpb_last_confirmed'   => array_key_exists( 'rpb_last_confirmed', $data ) ? ( ! empty( $data['rpb_last_confirmed'] ) ? eme_sanitize_request( $data['rpb_last_confirmed'] ) : null ) : ( $current['rpb_last_confirmed'] ?? null ),
            'board_mandate_end'    => array_key_exists( 'board_mandate_end', $data ) ? ( ! empty( $data['board_mandate_end'] ) ? eme_sanitize_request( $data['board_mandate_end'] ) : null ) : ( $current['board_mandate_end'] ?? null ),
            'notification_email'   => array_key_exists( 'notification_email', $data ) ? eme_sanitize_email( $data['notification_email'] ?? '' ) : ( $current['notification_email'] ?? '' ),
            'vat_liable'           => array_key_exists( 'vat_liable', $data ) ? (int) (bool) ( $data['vat_liable'] ?? 0 ) : (int) (bool) ( $current['vat_liable'] ?? 0 ),
            'board_sync_enabled'   => array_key_exists( 'board_sync_enabled', $data ) ? (int) (bool) ( $data['board_sync_enabled'] ?? 0 ) : (int) (bool) ( $current['board_sync_enabled'] ?? 0 ),
            'board_sync_group_id'  => array_key_exists( 'board_sync_group_id', $data ) ? (int) ( $data['board_sync_group_id'] ?? 0 ) : (int) ( $current['board_sync_group_id'] ?? 0 ),
        ];

        update_option( self::OPTION_NAME, $row );
        EmeSync::sync_to_group();
        return 1;
    }

    public static function save_board_member( array $data ): int|\WP_Error {
        global $wpdb;
        $id = isset( $data['id'] ) ? (int) $data['id'] : 0;
        $row = [

            'first_name'           => eme_sanitize_request( $data['first_name'] ?? '' ),
            'last_name'            => eme_sanitize_request( $data['last_name'] ?? '' ),
            'national_id'          => eme_sanitize_request( $data['national_id'] ?? '' ),
            'birth_place'          => eme_sanitize_request( $data['birth_place'] ?? '' ),
            'birth_date'           => ! empty( $data['birth_date'] ) ? eme_sanitize_request( $data['birth_date'] ) : null,
            'street'               => eme_sanitize_request( $data['street'] ?? '' ),
            'house_number'         => eme_sanitize_request( $data['house_number'] ?? '' ),
            'house_bus'            => eme_sanitize_request( $data['house_bus'] ?? '' ),
            'postal_code'          => eme_sanitize_request( $data['postal_code'] ?? '' ),
            'city'                 => eme_sanitize_request( $data['city'] ?? '' ),
            'country'              => eme_sanitize_request( $data['country'] ?? 'België' ),
            'legal_capacity'       => eme_sanitize_request( $data['legal_capacity'] ?? 'bestuurder' ),
            'function_title'       => eme_sanitize_request( $data['function_title'] ?? '' ),
            'email'                => sanitize_email( $data['email'] ?? '' ),
            'phone'                => eme_sanitize_request( $data['phone'] ?? '' ),
            'appointed_date'       => ! empty( $data['appointed_date'] ) ? eme_sanitize_request( $data['appointed_date'] ) : null,
            'appointment_av_date'  => ! empty( $data['appointment_av_date'] ) ? eme_sanitize_request( $data['appointment_av_date'] ) : null,
            'end_date'             => ! empty( $data['end_date'] ) ? eme_sanitize_request( $data['end_date'] ) : null,
            'id_card_valid_until'  => ! empty( $data['id_card_valid_until'] ) ? eme_sanitize_request( $data['id_card_valid_until'] ) : null,
            'no_management_ban'    => (int) (bool) ( $data['no_management_ban'] ?? 0 ),
            'is_active'            => (int) (bool) ( $data['is_active'] ?? 1 ),
            'is_legal_entity'      => (int) (bool) ( $data['is_legal_entity'] ?? 0 ),
            'legal_name'           => eme_sanitize_request( $data['legal_name'] ?? '' ),
            'legal_number'         => eme_sanitize_request( $data['legal_number'] ?? '' ),
            'legal_representative' => eme_sanitize_request( $data['legal_representative'] ?? '' ),
            'notes'                => eme_sanitize_request( $data['notes'] ?? '' ),
        ];

        // De koppeling wordt enkel aangepast als het veld effectief werd meegestuurd.
        if ( array_key_exists( 'person_id', $data ) ) {
            $person_id = (int) eme_sanitize_request( $data['person_id'] );
            if ( $person_id && function_exists( 'eme_get_person' ) && ! eme_get_person( $person_id ) ) {
                $person_id = 0;
            }
            if ( $person_id && $id > 0 ) {
                $other = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM `{$wpdb->prefix}emevzw_board` WHERE person_id = %d AND id != %d LIMIT 1", //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    $person_id,
                    $id
                ) );
                if ( $other ) $person_id = 0;
            }
            $row['person_id'] = ( $person_id && ! $row['is_legal_entity'] ) ? $person_id : null;
        }

        if ( $id > 0 ) {
            $wpdb->update( $wpdb->prefix . 'emevzw_board', $row, [ 'id' => $id ], null, [ '%d' ] );
            EmeSync::sync_to_group();
            self::$attachments->upload( $id, 'boardmember', 'files' );
            self::$attachments->upload( $id, 'boardmember', 'idcard' );
            return $id;
        }
        $wpdb->insert( $wpdb->prefix . 'emevzw_board', $row );
        $new_id = (int) $wpdb->insert_id;
        EmeSync::sync_to_group();
        self::$attachments->upload( $new_id, 'boardmember', 'files' );
        self::$attachments->upload( $new_id, 'boardmember', 'idcard' );
        return $new_id;
    }

    public static function get_attachments(): EMEFileAttachments {
        return self::$attachments;
    }

    public static function ajax_save(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'settings' ) ) wp_send_json_error();
        $r = self::save( $_POST );
        is_wp_error( $r ) ? wp_send_json_error( $r->get_error_message() ) : wp_send_json_success( [ 'id' => $r ] );
    }

    public static function ajax_save_board(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'board' ) ) wp_send_json_error();
        $r = self::save_board_member( $_POST );
        is_wp_error( $r ) ? wp_send_json_error( $r->get_error_message() ) : wp_send_json_success( [ 'id' => $r ] );
    }

    public static function ajax_delete_board(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'board' ) ) wp_send_json_error();
        global $wpdb;
        // Soft delete: is_active = 0, mandaat leegmaken
        $wpdb->update(
            $wpdb->prefix . 'emevzw_board',
            [ 'is_active' => 0 ],
            [ 'id' => (int) eme_sanitize_request( $_POST['id'] ?? 0 ) ] //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        );
        EmeSync::sync_to_group();
        wp_send_json_success();
    }

    public static function ajax_purge_board(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'board' ) ) wp_send_json_error();
        global $wpdb;
        // Hard delete: enkel toegestaan als de bestuurder reeds inactief is
        $id = (int) eme_sanitize_request( $_POST['id'] ?? 0 ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $member = $wpdb->get_row( $wpdb->prepare(
            "SELECT is_active FROM `{$wpdb->prefix}emevzw_board` WHERE id = %d", $id
        ) );
        if ( ! $member || (int) $member->is_active === 1 ) {
            wp_send_json_error( 'Kan enkel inactieve bestuurders definitief verwijderen.' );
        }
        $wpdb->delete( $wpdb->prefix . 'emevzw_board', [ 'id' => $id ], [ '%d' ] );
        self::$attachments->delete_all( $id, 'boardmember' );
        EmeSync::sync_to_group();
        wp_send_json_success();
    }

    public static function ajax_delete_board_attachment(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'board' ) ) wp_send_json_error();
        self::$attachments->ajax_delete();
    }

    public static function ajax_download_board_attachment(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'board' ) ) wp_die( esc_html__( 'Geen rechten.', 'eme-vzw-helper' ), '', [ 'response' => 403 ] );
        self::$attachments->ajax_download();
    }

    private static function isValidCurrencyCode($currency) {
        $currencies = \ResourceBundle::create('curr', 'ICUDATA-curr', false);
        if ($currencies === null) {
            return false;
        }

        $currencyInfo = $currencies->get('Currencies');
        return $currencyInfo !== null && $currencyInfo->get($currency) !== null;
    }

}

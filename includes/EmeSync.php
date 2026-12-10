<?php
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery WordPress.DB.DirectDatabaseQuery.NoCaching
namespace EMEVzw;

defined( 'ABSPATH' ) || exit;

/**
 * Unidirectional coupling between the board register (source of truth) and
 * Events Made Easy (people + one static group used for mailings).
 */
class EmeSync {

    public static function init(): void {
        add_action( 'wp_ajax_eme_vzw_suggest_board_links', [ __CLASS__, 'ajax_suggest_links' ] );
        add_action( 'wp_ajax_eme_vzw_confirm_board_links', [ __CLASS__, 'ajax_confirm_links' ] );
        add_action( 'wp_ajax_eme_vzw_sync_board_group',    [ __CLASS__, 'ajax_sync_group' ] );
    }

    public static function defaults(): array {
        return [
            'board_sync_enabled'  => 0,
            'board_sync_group_id' => 0,
        ];
    }

    public static function group_options(): array {
        if ( ! function_exists( 'eme_get_static_groups' ) ) return [];
        return eme_get_static_groups();
    }

    /**
     * Sync the active, linked board members onto the selected EME group.
     * Only add/remove differences; other groups are never touched.
     */
    public static function sync_to_group(): int {
        $config = Config::get();
        if ( empty( $config->board_sync_enabled ) || empty( $config->board_sync_group_id ) ) return 0;
        if ( ! function_exists( 'eme_update_grouppersons' ) || ! function_exists( 'eme_get_person' ) ) return 0;

        $group = function_exists( 'eme_get_group' ) ? eme_get_group( (int) $config->board_sync_group_id ) : null;
        if ( empty( $group ) || ( $group['type'] ?? '' ) !== 'static' ) return 0;

        $ids = [];
        foreach ( Config::get_active_board_members() as $member ) {
            if ( empty( $member->person_id ) || (int) $member->is_legal_entity ) continue;
            if ( ! eme_get_person( (int) $member->person_id ) ) continue;
            $ids[] = (int) $member->person_id;
        }
        $ids = array_values( array_unique( $ids ) );

        eme_update_grouppersons( (int) $config->board_sync_group_id, $ids );
        return count( $ids );
    }

    /**
     * Fields whose copy in the board register no longer matches the EME person.
     * Never writes anything back: the board copy is authoritative.
     */
    public static function deviations( object $member ): array {
        if ( empty( $member->person_id ) || ! function_exists( 'eme_get_person' ) ) return [];
        $person = eme_get_person( (int) $member->person_id );
        if ( ! $person ) return [];

        $diff = [];
        if ( ! self::same( $member->email ?? '', $person['email'] ?? '' ) ) {
            $diff[] = __( 'E-mail', 'eme-vzw-helper' );
        }
        if ( self::digits( $member->phone ?? '' ) !== self::digits( $person['phone'] ?? '' ) ) {
            $diff[] = __( 'Telefoon', 'eme-vzw-helper' );
        }
        if ( self::normalize_address( self::address( $member ) ) !== self::normalize_address( trim( ( $person['address1'] ?? '' ) . ' ' . ( $person['address2'] ?? '' ) ) ) ) {
            $diff[] = __( 'Adres', 'eme-vzw-helper' );
        }
        if ( ! self::same( $member->postal_code ?? '', $person['zip'] ?? '' ) ) {
            $diff[] = __( 'Postcode', 'eme-vzw-helper' );
        }
        if ( ! self::same( $member->city ?? '', $person['city'] ?? '' ) ) {
            $diff[] = __( 'Gemeente', 'eme-vzw-helper' );
        }
        return $diff;
    }

    private static function address( object $member ): string {
        return trim( ( $member->street ?? '' ) . ' ' . ( $member->house_number ?? '' ) . ' ' . ( $member->house_bus ?? '' ) );
    }

    private static function same( $left, $right ): bool {
        return self::normalize( $left ) === self::normalize( $right );
    }

    private static function normalize( $value ): string {
        $value = mb_strtolower( trim( (string) $value ) );
        return preg_replace( '/\s+/u', ' ', $value ) ?? '';
    }

    private static function normalize_address( $value ): string {
        $value = self::normalize( $value );
        $value = preg_replace( '/\bbus\b/', ' ', $value ) ?? $value;
        $value = str_replace( [ '/', '-', ',' ], ' ', $value );
        return preg_replace( '/\s+/u', ' ', trim( $value ) ) ?? '';
    }

    private static function digits( $value ): string {
        $digits = preg_replace( '/\D+/', '', (string) $value ) ?? '';
        // 0475/12.34.56 en +32 475 12 34 56 zijn hetzelfde nummer.
        return strlen( $digits ) > 9 ? substr( $digits, -9 ) : $digits;
    }

    private static function count_unlinked_boardmembers(): int {
        global $wpdb;
        $table   = "{$wpdb->prefix}emevzw_board";
        return $wpdb->get_var(
            "SELECT COUNT(*) FROM `$table`
             WHERE person_id IS NULL AND is_legal_entity = 0 AND is_active = 1"
        );
    }

    /**
     * Candidate EME person for board rows without a link, via EME's own
     * name/e-mail matching. Nothing is written until explicitly confirmed.
     */
    public static function suggest_links(): array {
        global $wpdb;
        if ( ! function_exists( 'eme_get_matching_person' ) ) return [];

        $table   = "{$wpdb->prefix}emevzw_board";
        $members = $wpdb->get_results(
            "SELECT id, first_name, last_name, email FROM `$table`
             WHERE person_id IS NULL AND is_legal_entity = 0 AND is_active = 1
             ORDER BY last_name, first_name"
        );

        $items = [];
        foreach ( $members as $member ) {
            $candidates = [];

            $person = eme_get_matching_person( $member->last_name, $member->first_name, $member->email );
            if ($person) {
                $person_id = (int) $person['person_id'];
                if ( ! isset( $candidates[ $person_id ] ) ) {
                    $candidates[ $person_id ] = $person;
                }
            }
            if ( ! $candidates ) continue;

            $choices = [];
            foreach ( $candidates as $person_id => $person ) {
                $name = trim( ( $person['firstname'] ?? '' ) . ' ' . ( $person['lastname'] ?? '' ) );
                $choices[] = [
                    'person_id' => $person_id,
                    'label'     => sprintf(
                        /* translators: 1: EME person name, 2: person id, 3: e-mail address */
                        __( '%1$s (#%2$d) — %3$s', 'eme-vzw-helper' ),
                        $name ?: __( '(naamloos)', 'eme-vzw-helper' ),
                        $person_id,
                        $person['email'] ?? ''
                    ),
                ];
            }
            if ( ! $choices ) continue;

            $items[] = [
                'board_id'   => (int) $member->id,
                'board_name' => trim( $member->first_name . ' ' . $member->last_name ),
                'choices'    => $choices,
            ];
        }
        return $items;
    }

    public static function apply_links( array $links ): int {
        global $wpdb;
        if ( ! function_exists( 'eme_get_person' ) ) return 0;

        $table = "{$wpdb->prefix}emevzw_board";
        $count = 0;
        $used  = [];

        foreach ( $links as $link ) {
            if ( ! is_array( $link ) ) continue;
            $board_id  = (int) eme_sanitize_request( $link['board_id'] ?? 0 );
            $person_id = (int) eme_sanitize_request( $link['person_id'] ?? 0 );
            if ( ! $board_id || ! $person_id || isset( $used[ $person_id ] ) ) continue;

            $member = Config::get_board_member( $board_id );
            if ( ! $member || (int) $member->is_legal_entity || ! eme_get_person( $person_id ) ) continue;

            $other = $wpdb->get_var( $wpdb->prepare(
                "SELECT id FROM `$table` WHERE person_id = %d AND id != %d LIMIT 1", //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                $person_id,
                $board_id
            ) );
            if ( $other ) continue;

            $wpdb->update( $table, [ 'person_id' => $person_id ], [ 'id' => $board_id ], [ '%d' ], [ '%d' ] );
            $used[ $person_id ] = true;
            $count++;
        }

        if ( $count ) self::sync_to_group();
        return $count;
    }

    public static function ajax_suggest_links(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'board' ) ) wp_send_json_error();
        $count_unlinked = self::count_unlinked_boardmembers();
        $suggested = [];
        if ($count_unlinked) {
            $suggested = self::suggest_links();
        }
        wp_send_json_success( [ 'items' => $suggested, 'count_unlinked' => $count_unlinked ] );
    }

    public static function ajax_confirm_links(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'board' ) ) wp_send_json_error();
        $links = isset( $_POST['links'] ) && is_array( $_POST['links'] ) ? $_POST['links'] : []; //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        wp_send_json_success( [ 'linked' => self::apply_links( $links ) ] );
    }

    public static function ajax_sync_group(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! Capabilities::can_manage( 'board' ) ) wp_send_json_error();
        wp_send_json_success( [ 'members' => self::sync_to_group() ] );
    }
}

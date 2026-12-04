<?php
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery WordPress.DB.DirectDatabaseQuery.NoCaching WordPress.DB.PreparedSQL.InterpolatedNotPrepared
namespace EMEVzw;

defined( 'ABSPATH' ) || exit;

/**
 * Register of volunteer compensations (vrijwilligersvergoedingen).
 *
 * One row = one compensation of one EME person for one activity. The persons
 * themselves stay in EME (we only store person_id and a name snapshot, so the
 * list stays nominative when a person is removed from EME). The ceilings
 * (per day / per calendar year, per person) are settings, because they are
 * indexed every year.
 *
 * Status: proposed = imported from an EME task signup, not yet confirmed (does
 * not count), confirmed = counts for the ceilings, ignored = hidden, but kept so
 * an imported signup is not imported again.
 */
class Volunteers {

    public static function init(): void {
        add_action( 'wp_ajax_eme_vzw_save_vol',         [ __CLASS__, 'ajax_save' ] );
        add_action( 'wp_ajax_eme_vzw_confirm_vol',      [ __CLASS__, 'ajax_confirm' ] );
        add_action( 'wp_ajax_eme_vzw_delete_vol',       [ __CLASS__, 'ajax_delete' ] );
        add_action( 'wp_ajax_eme_vzw_import_vol_tasks', [ __CLASS__, 'ajax_import_tasks' ] );
        add_action( 'admin_post_eme_vzw_export_vol',    [ __CLASS__, 'export_csv' ] );
    }

    /** Default settings (merged into Config::get(), like EmeSync::defaults()). */
    public static function defaults(): array {
        return [
            'vol_day_limit'       => 0,
            'vol_year_limit'      => 0,
            'vol_limits_year'     => null,
            'vol_limits_url'      => 'https://www.securex.be/nl/lex4you/werkgever/actuele-bedragen/sociaalrechtelijke-bedragen/vergoedingen-voor-vrijwilligerswerk',
            'vol_task_categories' => [],
            'vol_group_id'        => 0,
        ];
    }

    public static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'emevzw_vol_comp';
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ------------------------------------------------------------------ */

    /** Ceilings from the settings: [ 'day' => float, 'year' => float ] (0 = not set). */
    public static function limits(): array {
        $c = Config::get();
        return [ 'day' => (float) $c->vol_day_limit, 'year' => (float) $c->vol_year_limit ];
    }

    private static function guard(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Geen toegang.', 'eme-vzw-helper' ) );
        }
    }

    private static function valid_date( $d ): string {
        $d  = is_string( $d ) ? $d : '';
        $dt = \DateTime::createFromFormat( 'Y-m-d', $d );
        return ( $dt && $dt->format( 'Y-m-d' ) === $d ) ? $d : '';
    }

    private static function parse_amount( $v ): float {
        return round( (float) str_replace( ',', '.', (string) $v ), 2 );
    }

    private static function money( float $v ): string {
        return '€ ' . number_format_i18n( $v, 2 );
    }

    /** Split a total in equal parts of whole cents (the first persons get the remaining cents). */
    public static function split_amount( float $total, int $n ): array {
        $cents = (int) round( $total * 100 );
        $base  = intdiv( $cents, $n );
        $rest  = $cents % $n;
        $out   = [];
        for ( $i = 0; $i < $n; $i++ ) {
            $out[] = ( $base + ( $i < $rest ? 1 : 0 ) ) / 100;
        }
        return $out;
    }

    private static function person_name( int $person_id ): string {
        $p = eme_get_person( $person_id );
        return $p ? trim( ( $p['firstname'] ?? '' ) . ' ' . ( $p['lastname'] ?? '' ) ) : '';
    }

    /**
     * Messages for every ceiling that would be exceeded when $amount is added for
     * $person_id on $date. The day ceiling is checked on the start date of the
     * activity, the year ceiling on the calendar year of that date.
     */
    private static function limit_warnings( int $person_id, string $name, float $amount, string $date, int $exclude_id = 0 ): array {
        global $wpdb;
        if ( $amount <= 0 ) {
            return [];
        }
        $lim = self::limits();
        $t   = self::table();
        $out = [];
        if ( $lim['day'] > 0 ) {
            $day = (float) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0) FROM $t WHERE status='confirmed' AND person_id=%d AND start_date=%s AND id<>%d",
                $person_id, $date, $exclude_id
            ) );
            if ( $day + $amount > $lim['day'] ) {
                $out[] = sprintf(
                    /* translators: 1 name, 2 total that day, 3 day ceiling, 4 date */
                    __( '%1$s: %2$s op %4$s, dagplafond is %3$s.', 'eme-vzw-helper' ),
                    $name, self::money( $day + $amount ), self::money( $lim['day'] ), date_i18n( 'd/m/Y', strtotime( $date ) )
                );
            }
        }
        if ( $lim['year'] > 0 ) {
            $year  = (int) substr( $date, 0, 4 );
            $total = (float) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0) FROM $t WHERE status='confirmed' AND person_id=%d AND start_date BETWEEN %s AND %s AND id<>%d",
                $person_id, "$year-01-01", "$year-12-31", $exclude_id
            ) );
            if ( $total + $amount > $lim['year'] ) {
                $out[] = sprintf(
                    /* translators: 1 name, 2 total that year, 3 year ceiling, 4 year */
                    __( '%1$s: %2$s in %4$d, jaarplafond is %3$s.', 'eme-vzw-helper' ),
                    $name, self::money( $total + $amount ), self::money( $lim['year'] ), $year
                );
            }
        }
        return $out;
    }

    /* ------------------------------------------------------------------
     * Queries for the page
     * ------------------------------------------------------------------ */

    /** Confirmed totals per person for a calendar year. */
    public static function year_totals( int $year ): array {
        global $wpdb;
        $t = self::table();
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT person_id, MAX(person_name) AS person_name, COUNT(*) AS entries, SUM(amount) AS total
             FROM $t WHERE status='confirmed' AND start_date BETWEEN %s AND %s
             GROUP BY person_id ORDER BY person_name",
            "$year-01-01", "$year-12-31"
        ) );
    }

    /** person_id => number of days on which the day ceiling was exceeded. */
    public static function days_over_limit( int $year ): array {
        global $wpdb;
        $limit = self::limits()['day'];
        if ( $limit <= 0 ) {
            return [];
        }
        $t    = self::table();
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT person_id, COUNT(*) AS days FROM (
                SELECT person_id, start_date FROM $t
                WHERE status='confirmed' AND start_date BETWEEN %s AND %s
                GROUP BY person_id, start_date HAVING SUM(amount) > %f
             ) d GROUP BY person_id",
            "$year-01-01", "$year-12-31", $limit
        ) );
        $out = [];
        foreach ( $rows as $r ) {
            $out[ (int) $r->person_id ] = (int) $r->days;
        }
        return $out;
    }

    public static function get_rows( int $year, string $status ): array {
        global $wpdb;
        $t = self::table();
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $t WHERE status=%s AND start_date BETWEEN %s AND %s ORDER BY start_date DESC, person_name",
            $status, "$year-01-01", "$year-12-31"
        ) );
    }

    public static function categories(): array {
        global $wpdb;
        return $wpdb->get_col( 'SELECT DISTINCT category FROM ' . self::table() . " WHERE category <> '' ORDER BY category" );
    }

    /** Which of $person_ids are member of the EME group (setting vol_group_id). */
    public static function persons_in_group( array $person_ids, int $group_id ): array {
        global $wpdb;
        $person_ids = array_values( array_filter( array_map( 'intval', $person_ids ) ) );
        if ( ! $group_id || ! $person_ids ) {
            return [];
        }
        $in = implode( ',', $person_ids );
        return array_map( 'intval', $wpdb->get_col( $wpdb->prepare(
            'SELECT person_id FROM ' . EME_DB_PREFIX . EME_USERGROUPS_TBNAME . " WHERE group_id=%d AND person_id IN ($in)",
            $group_id
        ) ) );
    }

    /* ------------------------------------------------------------------
     * AJAX
     * ------------------------------------------------------------------ */

    public static function ajax_save(): void {
        global $wpdb;
        self::guard();
        $persons = array_values( array_unique( array_filter( array_map( 'intval', (array) ( $_POST['persons'] ?? [] ) ) ) ) ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $start   = self::valid_date( eme_sanitize_request( $_POST['start_date'] ?? '' ) ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $end     = self::valid_date( eme_sanitize_request( $_POST['end_date'] ?? '' ) ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $amount  = self::parse_amount( $_POST['amount'] ?? 0 ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $each    = ( $_POST['mode'] ?? 'split' ) === 'each';
        if ( ! $persons ) {
            wp_send_json_error( __( 'Kies minstens één persoon.', 'eme-vzw-helper' ) );
        }
        if ( ! $start ) {
            wp_send_json_error( __( 'Geef een geldige begindatum op.', 'eme-vzw-helper' ) );
        }
        if ( $end && $end < $start ) {
            wp_send_json_error( __( 'De einddatum ligt vóór de begindatum.', 'eme-vzw-helper' ) );
        }
        if ( $amount < 0 ) {
            wp_send_json_error( __( 'Het bedrag mag niet negatief zijn.', 'eme-vzw-helper' ) );
        }
        $names = [];
        foreach ( $persons as $pid ) {
            $names[ $pid ] = self::person_name( $pid );
            if ( $names[ $pid ] === '' ) {
                wp_send_json_error( __( 'Onbekende persoon.', 'eme-vzw-helper' ) );
            }
        }
        $amounts = $each ? array_fill( 0, count( $persons ), $amount ) : self::split_amount( $amount, count( $persons ) );

        if ( empty( $_POST['force'] ) ) {
            $warnings = [];
            foreach ( $persons as $i => $pid ) {
                $warnings = array_merge( $warnings, self::limit_warnings( $pid, $names[ $pid ], $amounts[ $i ], $start ) );
            }
            if ( $warnings ) {
                wp_send_json_error( [ 'confirm' => $warnings ] );
            }
        }

        $category = mb_substr( (string) eme_sanitize_request( $_POST['category'] ?? '' ), 0, 80 ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $label    = mb_substr( (string) eme_sanitize_request( $_POST['label'] ?? '' ), 0, 150 ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        foreach ( $persons as $i => $pid ) {
            $wpdb->insert( self::table(), [
                'person_id'   => $pid,
                'person_name' => mb_substr( $names[ $pid ], 0, 160 ),
                'category'    => $category,
                'label'       => $label,
                'start_date'  => $start,
                'end_date'    => $end ?: null,
                'amount'      => $amounts[ $i ],
                'status'      => 'confirmed',
                'created_by'  => get_current_user_id(),
            ] );
        }
        wp_send_json_success( [ 'count' => count( $persons ) ] );
    }

    /** Confirm a proposed row (imported from a task signup) with its amount. */
    public static function ajax_confirm(): void {
        global $wpdb;
        self::guard();
        $id     = (int) ( $_POST['id'] ?? 0 );
        $amount = self::parse_amount( $_POST['amount'] ?? 0 ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $row    = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . " WHERE id=%d AND status='proposed'", $id ) );
        if ( ! $row || $amount < 0 ) {
            wp_send_json_error( __( 'Ongeldige gegevens.', 'eme-vzw-helper' ) );
        }
        if ( empty( $_POST['force'] ) ) {
            $warnings = self::limit_warnings( (int) $row->person_id, $row->person_name, $amount, $row->start_date, $id );
            if ( $warnings ) {
                wp_send_json_error( [ 'confirm' => $warnings ] );
            }
        }
        $wpdb->update( self::table(), [ 'amount' => $amount, 'status' => 'confirmed' ], [ 'id' => $id ], [ '%f', '%s' ], [ '%d' ] );
        wp_send_json_success();
    }

    /** Rows made from a task signup are ignored (so they are not imported again), manual rows are deleted. */
    public static function ajax_delete(): void {
        global $wpdb;
        self::guard();
        $id  = (int) ( $_POST['id'] ?? 0 );
        $row = $wpdb->get_row( $wpdb->prepare( 'SELECT id, task_signup_id FROM ' . self::table() . ' WHERE id=%d', $id ) );
        if ( ! $row ) {
            wp_send_json_error( __( 'Niet gevonden.', 'eme-vzw-helper' ) );
        }
        if ( $row->task_signup_id ) {
            $wpdb->update( self::table(), [ 'status' => 'ignored', 'amount' => 0 ], [ 'id' => $id ], [ '%s', '%f' ], [ '%d' ] );
        } else {
            $wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
        }
        wp_send_json_success();
    }

    /**
     * Import past EME task signups of events in the chosen categories (settings)
     * as proposals. A signup is not proof of presence, so nothing counts until it is confirmed.
     */
    public static function ajax_import_tasks(): void {
        global $wpdb;
        self::guard();
        $cats = array_filter( array_map( 'intval', (array) Config::get()->vol_task_categories ) );
        if ( ! $cats ) {
            wp_send_json_error( __( 'Kies eerst in de Instellingen de event-categorieën waarvan taakinschrijvingen vrijwilligerswerk zijn.', 'eme-vzw-helper' ) );
        }
        $from = self::valid_date( eme_sanitize_request( $_POST['from'] ?? '' ) ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        if ( ! $from ) {
            wp_send_json_error( __( 'Geef een geldige startdatum op.', 'eme-vzw-helper' ) );
        }
        $find = implode( ' OR ', array_map( fn( $c ) => $wpdb->prepare( 'FIND_IN_SET(%d, e.event_category_ids)', $c ), $cats ) );
        $p    = EME_DB_PREFIX;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT s.id AS signup_id, s.person_id, t.name AS task_name, t.task_start, t.task_end, e.event_name, p.lastname, p.firstname
             FROM {$p}" . EME_TASK_SIGNUPS_TBNAME . " s
             JOIN {$p}" . EME_TASKS_TBNAME . " t ON t.task_id = s.task_id
             JOIN {$p}" . EME_EVENTS_TBNAME . " e ON e.event_id = s.event_id
             JOIN {$p}" . EME_PEOPLE_TBNAME . " p ON p.person_id = s.person_id
             WHERE s.signup_status = 1 AND t.task_start >= %s AND t.task_start < %s AND ($find)",
            $from . ' 00:00:00', current_time( 'mysql' )
        ) );
        $added = 0;
        foreach ( $rows as $r ) {
            $start = substr( (string) $r->task_start, 0, 10 );
            $end   = substr( (string) $r->task_end, 0, 10 );
            if ( ! $start || $start === '0000-00-00' ) {
                continue;
            }
            $ok = $wpdb->query( $wpdb->prepare(
                'INSERT IGNORE INTO ' . self::table() . ' (person_id, person_name, category, label, start_date, end_date, amount, status, task_signup_id, created_by)
                 VALUES (%d, %s, %s, %s, %s, %s, 0, %s, %d, %d)',
                $r->person_id,
                mb_substr( trim( $r->firstname . ' ' . $r->lastname ), 0, 160 ),
                __( 'Taak', 'eme-vzw-helper' ),
                mb_substr( eme_translate( $r->event_name ) . ' – ' . $r->task_name, 0, 150 ),
                $start,
                ( $end && $end !== $start ) ? $end : $start,
                'proposed',
                $r->signup_id,
                get_current_user_id()
            ) );
            $added += (int) $ok;
        }
        wp_send_json_success( [ 'count' => $added ] );
    }

    /* ------------------------------------------------------------------
     * CSV export (the nominative list)
     * ------------------------------------------------------------------ */

    private static function csv_safe( string $v ): string {
        return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v;
    }

    public static function export_csv(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Geen toegang.', 'eme-vzw-helper' ), 403 );
        }
        check_admin_referer( 'eme_vzw_export_vol' );
        $year = (int) ( $_GET['year'] ?? current_time( 'Y' ) );
        $rows = self::get_rows( $year, 'confirmed' );
        usort( $rows, fn( $a, $b ) => [ $a->person_name, $a->start_date ] <=> [ $b->person_name, $b->start_date ] );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="vrijwilligersvergoedingen-' . $year . '.csv"' );
        $out = fopen( 'php://output', 'w' );
        fwrite( $out, "\xEF\xBB\xBF" ); // BOM, so Excel reads UTF-8
        fputcsv( $out, [ 'Naam', 'Categorie', 'Omschrijving', 'Begindatum', 'Einddatum', 'Bedrag (EUR)' ], ';', '"', '' );
        foreach ( $rows as $r ) {
            fputcsv( $out, [
                self::csv_safe( $r->person_name ),
                self::csv_safe( $r->category ),
                self::csv_safe( $r->label ),
                $r->start_date,
                $r->end_date ?: '',
                number_format( (float) $r->amount, 2, ',', '' ),
            ], ';', '"', '' );
        }
        fclose( $out );
        exit;
    }
}

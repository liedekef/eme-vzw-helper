<?php
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery WordPress.DB.DirectDatabaseQuery.NoCaching
namespace EMEVzw;

defined( 'ABSPATH' ) || exit;

class Statuten {
    const DEF_VERSION = 3;

    const WVV_LINKS = [
        'naam'                  => '2-20',
        'zetel'                 => '2-4',
        'doel'                  => '1-2',
        'duur'                  => '2-111',
        'soorten'               => '9-3',
        'aantal'                => '1-2',
        'toetreding'            => '9-3',
        'rechten'               => '9-3',
        'ontslag'               => '9-23',
        'uitsluiting'           => '9-23',
        'bezit'                 => '9-23',
        't_toetreding'          => '9-3',
        't_rechten'             => '9-3',
        't_bijdrage'            => '9-3',
        't_einde'               => '9-3',
        'av_bevoegdheden'       => '9-12',
        'av_wanneer'            => '9-13',
        'av_oproeping'          => '9-14',
        'av_verloop'            => '9-18',
        'av_quorum'             => '9-21',
        'av_stemming'           => '9-17',
        'b_samenstelling'       => '9-5',
        'b_cooptatie'           => '9-6',
        'b_bevoegdheden'        => '9-7',
        'b_reglement'           => '2-32',
        'b_vertegenwoordiging'  => '9-7',
        'b_stemming'            => '9-9',
        'b_belang'              => '9-8',
        'b_verslag'             => '9-9',
        'b_einde'               => '9-12',
        'dagelijks'             => '9-10',
        'aansprakelijkheid'     => '2-56',
        'jaarrekening'          => '3-47',
        'commissaris'           => '3-47',
        'ontbinding'            => '2-110',
        'gerechtelijk'          => '2-113',
        'rechtswege'            => '2-111',
        'bestemming'            => '2-132',
    ];

    public static function init(): void {
        add_action( 'admin_post_emevzw_statuten', [ __CLASS__, 'handle' ] );
        add_action( 'wp_ajax_emevzw_statuten_article', [ __CLASS__, 'ajax_article' ] );
        add_action( 'wp_ajax_eme_vzw_download_statuten_pdf', [ __CLASS__, 'ajax_download_pdf' ] );
    }

    public static function definition(): array {
        static $def = null;
        return $def ??= require __DIR__ . '/statuten-definition.php';
    }

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'emevzw_statuten';
    }

    public static function all(): array {
        global $wpdb;
        return $wpdb->get_results( 'SELECT id, name, status, updated_at FROM ' . self::table() . ' ORDER BY updated_at DESC' );
    }

    public static function get( int $id ): ?object {
        global $wpdb;
        $v = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
        if ( ! $v ) return null;
        foreach ( [ 'answers', 'overrides', 'custom' ] as $k ) {
            $v->$k = json_decode( (string) $v->$k, true ) ?: [];
        }
        return $v;
    }

    /** Saved answers, completed with defaults (also covers fields added later). */
    public static function answers( array $saved ): array {
        $config = Config::get();
        $init   = [ 'name' => $config->vzw_name, 'short' => $config->vzw_shortname ];
        $out    = [];
        foreach ( self::definition() as $chapter ) {
            foreach ( $chapter['questions'] as $q ) {
                foreach ( $q['fields'] as $key => $f ) {
                    $default     = $init[ $key ] ?? $f['default'] ?? ( $f['type'] === 'select' ? array_key_first( $f['options'] ) : '' );
                    $out[ $key ] = $saved[ $key ] ?? $default;
                }
            }
        }
        return $out;
    }

    /**
     * Resolve all articles of a variant, in order and numbered.
     * Returns chapter key => list of [ key, nr, title, text, generated, custom, stale ]
     */
    public static function build( object $v ): array {
        $a    = self::answers( $v->answers );
        $out  = [];
        $nrs  = [];
        $nr   = 0;
        foreach ( self::definition() as $ckey => $chapter ) {
            $list = [];
            foreach ( $chapter['questions'] as $q ) {
                foreach ( $q['articles'] as $key => $art ) {
                    $gen = self::clean( $art['text']( $a ) );
                    $ovr = $v->overrides[ $key ] ?? null;
                    // hidden by the answers: also hides an own text (which stays stored)
                    if ( $gen === '' ) continue;
                    $list[] = [
                        'key' => $key, 'title' => $art['title'], 'custom' => false,
                        'generated' => $gen, 'text' => $ovr['text'] ?? $gen,
                        'stale' => $ovr && $ovr['base'] !== md5( $gen ),
                    ];
                }
            }
            // own articles: after their anchor, or at the end of the chapter when the anchor is hidden
            foreach ( $v->custom as $c ) {
                if ( $c['chapter'] !== $ckey ) continue;
                $pos = count( $list );
                foreach ( $list as $i => $item ) {
                    if ( $item['key'] === $c['after'] ) { $pos = $i + 1; break; }
                }
                array_splice( $list, $pos, 0, [ [
                    'key' => $c['id'], 'title' => $c['title'], 'custom' => true,
                    'generated' => '', 'text' => $c['text'], 'stale' => false,
                ] ] );
            }
            foreach ( $list as &$item ) {
                $item['nr']          = ++$nr;
                $nrs[ $item['key'] ] = $nr;
            }
            unset( $item );
            $out[ $ckey ] = $list;
        }
        $terms = [
            '{reglement}'     => trim( (string) ( $a['rules_name'] ?? '' ) ) ?: 'intern reglement',
            '{clubreglement}' => trim( (string) ( $a['club_rules_name'] ?? '' ) ) ?: 'clubreglement',
        ];
        $resolve = static function ( string $text ) use ( $nrs, $terms ): string {
            $text = preg_replace_callback(
                '/\{art:([a-z0-9_]+)\}/',
                static fn( $m ) => (string) ( $nrs[ $m[1] ] ?? '?' ),
                $text
            );
            return strtr( $text, $terms );
        };
        foreach ( $out as &$list ) {
            foreach ( $list as &$item ) {
                $item['shown']           = $resolve( $item['text'] );
                $item['generated_shown'] = $resolve( $item['generated'] );
            }
        }
        return $out;
    }

    /**
     * Statutes as data: list of [ 'nr' => roman, 'title', 'articles' => [ [ 'nr', 'title', 'text' ] ] ].
     * Approved statutes return their snapshot.
     */
    public static function structure( object $v ): array {
        if ( ( $v->status ?? '' ) === 'approved' ) {
            return json_decode( (string) $v->final_text, true ) ?: [];
        }
        $def = self::definition();
        $out = [];
        foreach ( self::build( $v ) as $ckey => $list ) {
            if ( ! $list ) continue;
            $out[] = [
                'nr'       => self::intToRomanNumeral( count( $out ) + 1 ),
                'title'    => $def[ $ckey ]['title'],
                'articles' => array_map( fn( $i ) => [ 'nr' => $i['nr'], 'title' => $i['title'], 'text' => $i['shown'] ], $list ),
            ];
        }
        return $out;
    }

    private static function intToRomanNumeral( int $num ): string {
        if ( class_exists( \NumberFormatter::class ) ) {
            static $nf = null;
            if ( $nf === null ) {
                $nf = new \NumberFormatter( 'en@numbers=roman', \NumberFormatter::DECIMAL );
            }
            return $nf->format( $num );
        }
        $roman = [ 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII', 'XIII', 'XIV', 'XV' ];
        return $roman[ $num - 1 ] ?? (string) $num;
    }

    public static function full_text( object $v ): string {
        $chapters = self::structure( $v );
        $txt = "STATUTEN\n";
        foreach ( $chapters as $c ) {
            $txt .= "\n" . $c['nr'] . '. ' . mb_strtoupper( $c['title'] ) . "\n";
            foreach ( $c['articles'] as $art ) {
                $txt .= "\nArtikel {$art['nr']}. {$art['title']}\n{$art['text']}\n";
            }
        }
        return $txt;
    }

    private static function clean( $value ): string {
        return trim( str_replace( "\r\n", "\n", sanitize_textarea_field( (string) $value ) ) );
    }

    public static function handle(): void {
        global $wpdb;
        if ( ! Capabilities::can_manage( 'statuten' ) ) wp_die( esc_html__( 'Geen rechten.', 'eme-vzw-helper' ), 403 );
        check_admin_referer( 'emevzw_statuten' );

        $post    = wp_unslash( $_POST );
        $do      = sanitize_key( $post['do'] ?? '' );
        $id      = absint( $post['id'] ?? 0 );
        $v       = $id ? self::get( $id ) : null;
        $chapter = sanitize_key( $post['chapter'] ?? '' );
        $args    = [ 'page' => 'emevzwhelper-statuten' ];

        if ( $do === 'new' ) {
            $wpdb->insert( self::table(), [ 'name' => self::clean( $post['name'] ?? '' ) ?: 'Ontwerp ' . wp_date( 'd/m/Y H:i' ), 'def_version' => self::DEF_VERSION ] );
            $args['id'] = $wpdb->insert_id;
        } elseif ( $v && $do === 'copy' ) {
            $wpdb->insert( self::table(), [
                'name' => $v->name . ' (kopie)', 'def_version' => self::DEF_VERSION,
                'answers' => wp_json_encode( $v->answers ), 'overrides' => wp_json_encode( $v->overrides ), 'custom' => wp_json_encode( $v->custom ),
            ] );
            $args['id'] = $wpdb->insert_id;
        } elseif ( $v && $do === 'delete' ) {
            $wpdb->delete( self::table(), [ 'id' => $id ] );
        } elseif ( $v && $v->status === 'draft' && $do === 'approve' ) {
            // snapshot: later template changes must never alter approved statuten
            $wpdb->update( self::table(), [ 'status' => 'approved', 'final_text' => wp_json_encode( self::structure( $v ) ) ], [ 'id' => $id ] );
            $args['id'] = $id;
        } elseif ( $v && $v->status === 'draft' && $do === 'save' && isset( self::definition()[ $chapter ] ) ) {
            self::save_chapter( $v, $chapter, $post );
            $redirect = sanitize_key( $post['redirect_chapter'] ?? '' );
            if ( $redirect === 'toegetreden' && ( $v->answers['associates'] ?? 'no' ) !== 'yes' ) {
                $redirect = 'leden';
            }
            if ( $redirect !== 'preview' && ! isset( self::definition()[ $redirect ] ) ) {
                $redirect = $chapter;
            }
            $args += [ 'id' => $id, 'chapter' => $redirect, 'saved' => 1 ];
        }
        wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
        exit;
    }

    /** Merge the posted fields of one chapter into the answers of a variant. */
    private static function apply_answers( object $v, string $chapter, array $post ): void {
        foreach ( self::definition()[ $chapter ]['questions'] as $q ) {
            foreach ( $q['fields'] as $key => $f ) {
                if ( ! isset( $post['a'][ $key ] ) ) continue;
                $val = self::clean( $post['a'][ $key ] );
                if ( $f['type'] === 'number' ) $val = max( $f['min'] ?? 0, (int) $val );
                if ( $f['type'] === 'select' && ! isset( $f['options'][ $val ] ) ) continue;
                if ( $f['type'] === 'date' && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $val ) ) $val = '';
                $v->answers[ $key ] = $val;
            }
        }
    }

    /** Text of one article, based on the (not yet saved) answers in the form. */
    public static function ajax_article(): void {
        check_ajax_referer( 'emevzw_statuten' );
        Capabilities::require_manage_ajax( 'statuten' );
        $post    = wp_unslash( $_POST );
        $v       = self::get( absint( $post['id'] ?? 0 ) );
        $chapter = sanitize_key( $post['chapter'] ?? '' );
        $key     = sanitize_key( $post['key'] ?? '' );
        if ( ! $v || $v->status !== 'draft' || ! isset( self::definition()[ $chapter ] ) ) wp_send_json_error();

        self::apply_answers( $v, $chapter, $post );
        foreach ( self::build( $v )[ $chapter ] as $item ) {
            if ( $item['key'] !== $key ) continue;
            wp_send_json_success( [
                'active'    => true,
                'nr'        => $item['nr'],
                'own'       => isset( $v->overrides[ $key ] ),
                'stale'     => $item['stale'],
                'generated'  => $item['generated_shown'],
                'base'       => md5( $item['generated'] ),
                'shown_base' => md5( $item['generated_shown'] ),
            ] );
        }
        wp_send_json_success( [ 'active' => false ] );
    }

    public static function ajax_download_pdf(): void {
        check_ajax_referer( 'eme_vzw_nonce', 'nonce' );
        Capabilities::require_view_ajax( 'statuten' );

        $id = absint( $_GET['id'] ?? 0 ); //phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        if ( $id <= 0 ) {
            wp_die( esc_html__( 'Ongeldige statuten-ID.', 'eme-vzw-helper' ), 400 );
        }

        try {
            PdfGenerator::generate_statuten( $id, 'I' );
            exit;
        } catch ( \Throwable $e ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( 'EME VZW Statuten PDF Error: ' . $e->getMessage() ); //phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            }
            wp_die( esc_html__( 'Fout bij genereren statuten: ', 'eme-vzw-helper' ) . esc_html( $e->getMessage() ) );
        }
    }

    private static function save_chapter( object $v, string $chapter, array $post ): void {
        global $wpdb;
        $def = self::definition()[ $chapter ];
        self::apply_answers( $v, $chapter, $post );
        $current = array_column( self::build( $v )[ $chapter ], null, 'key' );
        foreach ( $def['questions'] as $q ) {
            foreach ( array_keys( $q['articles'] ) as $key ) {
                if ( ! isset( $post['text'][ $key ], $post['base'][ $key ] ) ) continue;
                $text = self::clean( $post['text'][ $key ] );
                $base = sanitize_key( $post['base'][ $key ] );
                // empty, or untouched generated text => keep following the template
                $shown_base = sanitize_key( $post['shown_base'][ $key ] ?? '' );
                if ( $text === '' || ( $shown_base && md5( $text ) === $shown_base ) || ( isset( $current[ $key ] ) && $text === $current[ $key ]['generated_shown'] ) ) {
                    unset( $v->overrides[ $key ] );
                    continue;
                }
                // The editor shows resolved article numbers; preserve an unchanged override in its stored form.
                if ( isset( $v->overrides[ $key ], $current[ $key ] ) && $text === $current[ $key ]['shown'] ) continue;
                $v->overrides[ $key ] = [ 'text' => $text, 'base' => $base ];
            }
        }

        // "reviewed" accepts the current template as the new base of an own text
        if ( ! empty( $post['reviewed'] ) && is_array( $post['reviewed'] ) ) {
            $a = self::answers( $v->answers );
            foreach ( $def['questions'] as $q ) {
                foreach ( $q['articles'] as $key => $art ) {
                    if ( isset( $post['reviewed'][ $key ], $v->overrides[ $key ] ) ) {
                        $v->overrides[ $key ]['base'] = md5( self::clean( $art['text']( $a ) ) );
                    }
                }
            }
        }

        $custom = array_values( array_filter( $v->custom, fn( $c ) => $c['chapter'] !== $chapter ) );
        foreach ( (array) ( $post['custom'] ?? [] ) as $c ) {
            $title = self::clean( $c['title'] ?? '' );
            $text  = self::clean( $c['text'] ?? '' );
            if ( $title === '' && $text === '' ) continue;
            $custom[] = [
                'id'      => sanitize_key( $c['id'] ?? '' ) ?: 'c_' . strtolower( wp_generate_password( 8, false ) ),
                'chapter' => $chapter,
                'after'   => sanitize_key( $c['after'] ?? '' ),
                'title'   => $title,
                'text'    => $text,
            ];
        }

        $wpdb->update( self::table(), [
            'name'      => self::clean( $post['name'] ?? '' ) ?: $v->name,
            'answers'   => wp_json_encode( $v->answers ),
            'overrides' => wp_json_encode( $v->overrides ),
            'custom'    => wp_json_encode( $custom ),
        ], [ 'id' => $v->id ] );
    }
}

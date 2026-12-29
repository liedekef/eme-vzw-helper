<?php
// phpcs:ignoreFile WordPress.DB.DirectDatabaseQuery.DirectQuery WordPress.DB.DirectDatabaseQuery.NoCaching WordPress.DB.DirectDatabaseQuery.SchemaChange
namespace EMEVzw;

defined( 'ABSPATH' ) || exit;

class Installer {

    const DB_VERSION_OPTION = 'emevzw_db_version';
    const DB_VERSION        = '17';

    /**
     * Activation hook. WordPress calls it once, also for a network activation
     * (then with $network_wide = true), so loop over all sites ourselves.
     */
    public static function activate( bool $network_wide = false ): void {
        if ( is_multisite() && $network_wide ) {
            foreach ( get_sites( [ 'fields' => 'ids' ] ) as $site_id ) {
                switch_to_blog( $site_id );
                try {
                    self::activate_site();
                } finally {
                    restore_current_blog();
                }
            }
            return;
        }
        self::activate_site();
    }

    private static function activate_site(): void {
        self::install_site();
        Capabilities::add_caps_to_admin();
        //flush_rewrite_rules();
        if ( ! wp_next_scheduled( 'eme_vzw_daily_check' ) ) {
            wp_schedule_event( time(), 'daily', 'eme_vzw_daily_check' );
        }
    }

    /**
     * Keep the schema in sync on every request.
     *
     * The activation hook does not fire on silent plugin updates, so this version
     * check is the only place where an update is picked up. Same approach as EME:
     * a named MySQL lock keeps parallel requests (cron, other tabs) from
     * upgrading concurrently.
     */
    public static function maybe_upgrade(): void {
        if ( (int) get_option( self::DB_VERSION_OPTION, '0' ) === (int) self::DB_VERSION ) {
            return;
        }
        self::install_site();
        Capabilities::add_caps_to_admin();
    }

    /**
     * Create the tables and apply pending migrations for the current site.
     * Guarded by a named lock, so parallel requests don't upgrade concurrently.
     */
    private static function install_site(): void {
        global $wpdb;

        $lock_name = 'emevzw_db_upgrade_' . $wpdb->prefix;
        $got_lock  = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 30)', $lock_name ) );
        if ( $got_lock != 1 ) {
            // another request is already performing the upgrade, let it finish
            return;
        }

        try {
            $current_version = (int) get_option( self::DB_VERSION_OPTION, '0' );
            self::create_tables();
            if ( $current_version && $current_version < (int) self::DB_VERSION ) {
                self::migrate( $current_version );
            }
            update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
        } finally {
            $wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
        }
    }

    /**
     * A new site was created in the network: install the schema for it.
     */
    public static function new_site( \WP_Site $new_site, array $args = [] ): void {
        if ( ! is_multisite() ) return;
        if ( ! function_exists( 'is_plugin_active_for_network' ) ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if ( ! is_plugin_active_for_network( plugin_basename( EME_VZW_FILE ) ) ) return;

        switch_to_blog( $new_site->blog_id );
        try {
            self::install_site();
            Capabilities::add_caps_to_admin();
        } finally {
            restore_current_blog();
        }
    }

    /**
     * Run migrations for version upgrades.
     *
     * @param int $current_version The version currently stored in the options.
     *                             0 means "not installed yet": create_tables()
     *                             already made the current schema, so there is
     *                             nothing to migrate.
     */
    private static function migrate( int $current_version ): void {
        global $wpdb;

        if ( $current_version < 6 ) {
            $wpdb->query( "ALTER TABLE {$wpdb->prefix}emevzw_publications DROP COLUMN IF EXISTS type" );
        }

        if ( $current_version < 8 ) {
            $table   = "{$wpdb->prefix}emevzw_board";
            $columns = $wpdb->get_col( "DESCRIBE `$table`", 0 ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if ( ! in_array( 'person_id', $columns, true ) ) {
                $wpdb->query( "ALTER TABLE `$table` ADD COLUMN person_id BIGINT UNSIGNED DEFAULT NULL AFTER id, ADD KEY idx_person_id (person_id)" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            }
        }

        if ( $current_version < 10 ) {
            $table   = "{$wpdb->prefix}emevzw_vol_comp";
            $columns = $wpdb->get_col( "DESCRIBE `$table`", 0 ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if ( is_array( $columns ) && ! empty( $columns ) ) {
                if ( ! in_array( 'comp_type', $columns, true ) ) {
                    $wpdb->query( "ALTER TABLE `$table` ADD COLUMN comp_type VARCHAR(20) NOT NULL DEFAULT 'forfait' AFTER label" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                }
                if ( ! in_array( 'travel_mode', $columns, true ) ) {
                    $wpdb->query( "ALTER TABLE `$table` ADD COLUMN travel_mode VARCHAR(10) NOT NULL DEFAULT '' AFTER comp_type" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                }
                if ( ! in_array( 'km', $columns, true ) ) {
                    $wpdb->query( "ALTER TABLE `$table` ADD COLUMN km DECIMAL(8,2) DEFAULT NULL AFTER travel_mode" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                }
                if ( ! in_array( 'km_rate', $columns, true ) ) {
                    $wpdb->query( "ALTER TABLE `$table` ADD COLUMN km_rate DECIMAL(8,4) DEFAULT NULL AFTER km" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                }
            }
        }

        // v12: person_email snapshot; fill existing rows from the current EME person.
        if ( $current_version < 12 ) {
            $table   = "{$wpdb->prefix}emevzw_vol_comp";
            $columns = $wpdb->get_col( "DESCRIBE `$table`", 0 ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if ( is_array( $columns ) && ! empty( $columns ) ) {
                if ( ! in_array( 'person_email', $columns, true ) ) {
                    $wpdb->query( "ALTER TABLE `$table` ADD COLUMN person_email VARCHAR(190) NOT NULL DEFAULT '' AFTER person_name" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                }
                if ( defined( 'EME_DB_PREFIX' ) && defined( 'EME_PEOPLE_TBNAME' ) ) {
                    $people = EME_DB_PREFIX . EME_PEOPLE_TBNAME;
                    $wpdb->query( "UPDATE `$table` v JOIN `$people` p ON p.person_id = v.person_id SET v.person_email = LEFT(p.email, 190) WHERE v.person_email = ''" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                }
            }
        }

        // v13: volunteer register moved to eme-accounting (fresh start). Drop old table/data and stale caps/settings.
        if ( $current_version < 13 ) {
            $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}emevzw_vol_comp" ); // phpcs:ignore
            $settings = get_option( 'emevzw_helper_settings', [] );
            if ( is_array( $settings ) ) {
                unset( $settings['vol_group_id'], $settings['vol_task_categories'] );
                update_option( 'emevzw_helper_settings', $settings );
            }
            foreach ( wp_roles()->roles as $role_slug => $role_data ) {
                $role = get_role( $role_slug );
                if ( ! $role ) {
                    continue;
                }
                $role->remove_cap( 'emevzw_view_volunteers' );
                $role->remove_cap( 'emevzw_manage_volunteers' );
            }
        }

        // v14: vrijwilligersinstellingen verhuisden naar eme-accounting. Ruim
        // de resterende vol_* keys op uit de helper settings.
        if ( $current_version < 14 ) {
            $settings = get_option( 'emevzw_helper_settings', [] );
            if ( is_array( $settings ) ) {
                foreach ( [ 'vol_day_limit', 'vol_year_limit', 'vol_limits_year', 'vol_limits_url',
                            'vol_km_rate_car', 'vol_km_rate_bike', 'vol_group_id', 'vol_task_categories' ] as $key ) {
                    unset( $settings[ $key ] );
                }
                update_option( 'emevzw_helper_settings', $settings );
            }
        }

        // v15: ID-kaart vervaldatum per bestuurder.
        if ( $current_version < 15 ) {
            $table   = "{$wpdb->prefix}emevzw_board";
            $columns = $wpdb->get_col( "DESCRIBE `$table`", 0 ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            if ( is_array( $columns ) && ! in_array( 'id_card_valid_until', $columns, true ) ) {
                $wpdb->query( "ALTER TABLE `$table` ADD COLUMN id_card_valid_until DATE DEFAULT NULL AFTER end_date" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            }
        }

    }

    public static function deactivate( bool $network_deactivating = false ): void {
        //flush_rewrite_rules();
        if ( is_multisite() && $network_deactivating ) {
            foreach ( get_sites( [ 'fields' => 'ids' ] ) as $site_id ) {
                switch_to_blog( $site_id );
                try {
                    self::deactivate_site();
                } finally {
                    restore_current_blog();
                }
            }
            return;
        }
        self::deactivate_site();
    }

    private static function deactivate_site(): void {
        wp_clear_scheduled_hook( 'eme_vzw_daily_check' );
    }

    public static function uninstall(): void {
        $delete_data = get_option( 'emevzw_helper_delete_on_uninstall', 'no' );

        if ( is_multisite() ) {
            foreach ( get_sites( [ 'fields' => 'ids' ] ) as $site_id ) {
                switch_to_blog( $site_id );
                try {
                    self::uninstall_site( $delete_data === 'yes' );
                } finally {
                    restore_current_blog();
                }
            }
            return;
        }
        self::uninstall_site( $delete_data === 'yes' );
    }

    private static function uninstall_site( bool $delete_data ): void {
        if ( $delete_data ) {
            self::drop_tables();
            delete_option( 'emevzw_helper_settings' );
            delete_option( 'emevzw_helper_delete_on_uninstall' );
            delete_option( self::DB_VERSION_OPTION );
        }
        Capabilities::remove_all_caps();
        self::deactivate_site();
    }

    public static function create_tables(): void {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        // ── Board members ───────────────────────────────────────────────
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}emevzw_board (
            id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
            person_id       BIGINT UNSIGNED          DEFAULT NULL,
            first_name      VARCHAR(100)    NOT NULL DEFAULT '',
            last_name       VARCHAR(100)    NOT NULL DEFAULT '',
            national_id     VARCHAR(20)     NOT NULL DEFAULT '',
            birth_place     VARCHAR(100)    NOT NULL DEFAULT '',
            birth_date      DATE                     DEFAULT NULL,
            street          VARCHAR(200)    NOT NULL DEFAULT '',
            house_number    VARCHAR(10)     NOT NULL DEFAULT '',
            house_bus       VARCHAR(10)     NOT NULL DEFAULT '',
            postal_code     VARCHAR(10)     NOT NULL DEFAULT '',
            city            VARCHAR(100)    NOT NULL DEFAULT '',
            country         VARCHAR(100)    NOT NULL DEFAULT 'België',
            function_title  VARCHAR(100)    NOT NULL DEFAULT '',
            legal_capacity  VARCHAR(100)    NOT NULL DEFAULT 'bestuurder',
            start_date      DATE                     DEFAULT NULL,
            end_date        DATE                     DEFAULT NULL,
            is_active       TINYINT(1)      NOT NULL DEFAULT 1,
            email           VARCHAR(200)    NOT NULL DEFAULT '',
            phone           VARCHAR(30)     NOT NULL DEFAULT '',
            is_legal_entity TINYINT(1)      NOT NULL DEFAULT 0,
            entity_name     VARCHAR(200)    NOT NULL DEFAULT '',
            entity_number   VARCHAR(20)     NOT NULL DEFAULT '',
            entity_rep      VARCHAR(200)    NOT NULL DEFAULT '',
            notes           TEXT,
            created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_active (is_active),
            KEY idx_person_id (person_id)
        ) $charset;" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        // ── Compliance check log ────────────────────────────────────────
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}emevzw_checks (
            id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
            fiscal_year     SMALLINT UNSIGNED        DEFAULT NULL,
            check_key       VARCHAR(80)     NOT NULL,
            is_done         TINYINT(1)      NOT NULL DEFAULT 0,
            done_date       DATE                     DEFAULT NULL,
            notes           TEXT,
            done_by         BIGINT UNSIGNED          DEFAULT NULL,
            updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_year_key (fiscal_year, check_key),
            KEY idx_year (fiscal_year)
        ) $charset;" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        // ── Statutenvarianten ───────────────────────────────────────────
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}emevzw_statuten (
            id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
            name            VARCHAR(200)    NOT NULL DEFAULT '',
            status          ENUM('draft','approved') NOT NULL DEFAULT 'draft',
            def_version     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            answers         MEDIUMTEXT,
            overrides       MEDIUMTEXT,
            custom          MEDIUMTEXT,
            final_text      MEDIUMTEXT,
            updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset;" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        // ── Publication log (formulier 1, 2, statutenwijziging) ──────────
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}emevzw_publications (
            id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
            av_date         DATE            NOT NULL,
            av_location     VARCHAR(255)    NOT NULL DEFAULT '',
            statute_text    TEXT,
            submitted_date  DATE                     DEFAULT NULL,
            published_date  DATE                     DEFAULT NULL,
            bs_payment_ref  VARCHAR(50)     NOT NULL DEFAULT '',
            bs_payment_date DATE                     DEFAULT NULL,
            bs_payment_amount DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
            status          ENUM('draft','submitted','published') NOT NULL DEFAULT 'draft',
            form1_pdf_url   VARCHAR(500)    NOT NULL DEFAULT '',
            form2_pdf_url   VARCHAR(500)    NOT NULL DEFAULT '',
            extract_pdf_url VARCHAR(500)    NOT NULL DEFAULT '',
            notes           TEXT,
            created_by      BIGINT UNSIGNED              DEFAULT NULL,
            created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status)
        ) $charset;" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        // ── Publication board members (who changed in this publication) ──
        $wpdb->query( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}emevzw_pub_board (
            id              INT UNSIGNED    NOT NULL AUTO_INCREMENT,
            publication_id  INT UNSIGNED    NOT NULL,
            board_id        INT UNSIGNED    NOT NULL,
            change_type     ENUM('B','E') NOT NULL DEFAULT 'B',
            effective_date  DATE                     DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_pub (publication_id)
        ) $charset;" ); //phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        // change_type: B = Benoeming, E = Einde/ontslag
    }

    private static function drop_tables(): void {
        global $wpdb;
        foreach ( [ 'emevzw_statuten','emevzw_pub_board','emevzw_publications','emevzw_checks','emevzw_board' ] as $t ) {
            $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$t}" ); // phpcs:ignore
        }
    }
}

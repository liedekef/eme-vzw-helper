<?php
namespace EMEVzw;

defined( 'ABSPATH' ) || exit;

class Capabilities {

    public const PAGES = [
        'dashboard'    => 'Dashboard',
        'checklist'    => 'Compliance checklist',
        'publications' => 'Publicaties',
        'board'        => 'Bestuur',
        'volunteers'   => 'Vrijwilligers',
        'settings'     => 'Instellingen',
    ];

    public const PROFILES = [
        'none' => [
            'label'       => '— Geen toegang —',
            'description' => 'Geen enkel onderdeel van EME VZW Helper is zichtbaar.',
            'caps'        => [],
        ],
        'viewer' => [
            'label'       => '👁 Alleen lezen',
            'description' => 'Kan alle pagina\'s bekijken maar niets wijzigen.',
            'caps'        => [
                'dashboard'    => 'view',
                'checklist'    => 'view',
                'publications' => 'view',
                'board'        => 'view',
                'volunteers'   => 'view',
                'settings'     => 'none',
            ],
        ],
        'volunteer_admin' => [
            'label'       => '🤝 Vrijwilligersbeheer',
            'description' => 'Kan vrijwilligersvergoedingen beheren. Overige pagina\'s enkel lezen, geen instellingen.',
            'caps'        => [
                'dashboard'    => 'view',
                'checklist'    => 'view',
                'publications' => 'view',
                'board'        => 'view',
                'volunteers'   => 'manage',
                'settings'     => 'none',
            ],
        ],
        'manager' => [
            'label'       => '🏢 Beheerder',
            'description' => 'Volledig beheer van alle pagina\'s inclusief instellingen.',
            'caps'        => [
                'dashboard'    => 'manage',
                'checklist'    => 'manage',
                'publications' => 'manage',
                'board'        => 'manage',
                'volunteers'   => 'manage',
                'settings'     => 'manage',
            ],
        ],
        'custom' => [
            'label'       => '⚙️ Aangepast',
            'description' => 'Handmatig per pagina ingesteld.',
            'caps'        => [],
        ],
    ];

    public static function cap_view( string $page ): string {
        return 'emevzw_view_' . $page;
    }

    public static function cap_manage( string $page ): string {
        return 'emevzw_manage_' . $page;
    }

    public static function menu_cap( string $page ): string {
        if ( current_user_can( 'manage_options' ) ) {
            return 'manage_options';
        }
        return self::cap_view( $page );
    }

    public static function can_view( string $page ): bool {
        return current_user_can( 'manage_options' )
            || current_user_can( self::cap_view( $page ) )
            || current_user_can( self::cap_manage( $page ) );
    }

    public static function can_manage( string $page ): bool {
        return current_user_can( 'manage_options' )
            || current_user_can( self::cap_manage( $page ) );
    }

    public static function require_view( string $page ): void {
        if ( ! self::can_view( $page ) ) {
            wp_die(
                esc_html__( 'U heeft geen toegang tot deze pagina.', 'eme-vzw-helper' ),
                esc_html__( 'Toegang geweigerd', 'eme-vzw-helper' ),
                [ 'response' => 403 ]
            );
        }
    }

    public static function require_manage_ajax( string $page ): void {
        if ( ! self::can_manage( $page ) ) {
            wp_send_json_error( __( 'Geen rechten.', 'eme-vzw-helper' ) );
        }
    }

    public static function require_view_ajax( string $page ): void {
        if ( ! self::can_view( $page ) ) {
            wp_send_json_error( __( 'Geen rechten.', 'eme-vzw-helper' ) );
        }
    }

    public static function detect_profile( string $role_slug ): string {
        $role_data = wp_roles()->roles[ $role_slug ] ?? null;
        if ( ! $role_data ) {
            return 'none';
        }
        $current = self::caps_to_page_levels( $role_data['capabilities'] ?? [] );
        // Administrator defaults to full manager when no VZW caps were assigned yet.
        if ( $role_slug === 'administrator' ) {
            $all_none = true;
            foreach ( $current as $level ) {
                if ( $level !== 'none' ) { $all_none = false; break; }
            }
            if ( $all_none ) {
                return 'manager';
            }
        }
        foreach ( self::PROFILES as $profile_slug => $profile ) {
            if ( $profile_slug === 'custom' ) {
                continue;
            }
            if ( $current === self::profile_to_page_levels( $profile_slug ) ) {
                return $profile_slug;
            }
        }
        return 'custom';
    }

    private static function caps_to_page_levels( array $caps ): array {
        $levels = [];
        foreach ( array_keys( self::PAGES ) as $page ) {
            if ( ! empty( $caps[ self::cap_manage( $page ) ] ) ) {
                $levels[ $page ] = 'manage';
            } elseif ( ! empty( $caps[ self::cap_view( $page ) ] ) ) {
                $levels[ $page ] = 'view';
            } else {
                $levels[ $page ] = 'none';
            }
        }
        ksort( $levels );
        return $levels;
    }

    private static function profile_to_page_levels( string $profile_slug ): array {
        $template = self::PROFILES[ $profile_slug ]['caps'] ?? [];
        $levels   = [];
        foreach ( array_keys( self::PAGES ) as $page ) {
            $levels[ $page ] = $template[ $page ] ?? 'none';
        }
        ksort( $levels );
        return $levels;
    }

    public static function add_caps_to_admin(): void {
        self::apply_profile_to_role( 'administrator', 'manager' );
    }

    public static function apply_profile_to_role( string $role_slug, string $profile_slug ): void {
        $role = get_role( $role_slug );
        if ( ! $role || ! isset( self::PROFILES[ $profile_slug ] ) || $profile_slug === 'custom' ) {
            return;
        }
        foreach ( array_keys( self::PAGES ) as $page ) {
            self::apply_level( $role, $page, self::PROFILES[ $profile_slug ]['caps'][ $page ] ?? 'none' );
        }
    }

    public static function apply_page_levels_to_role( string $role_slug, array $levels ): void {
        $role = get_role( $role_slug );
        if ( ! $role ) {
            return;
        }
        foreach ( array_keys( self::PAGES ) as $page ) {
            self::apply_level( $role, $page, $levels[ $page ] ?? 'none' );
        }
    }

    private static function apply_level( \WP_Role $role, string $page, string $level ): void {
        $cap_view   = self::cap_view( $page );
        $cap_manage = self::cap_manage( $page );
        if ( ! str_starts_with( $cap_view, 'emevzw_' ) || ! str_starts_with( $cap_manage, 'emevzw_' ) ) {
            return;
        }
        switch ( $level ) {
            case 'manage':
                $role->add_cap( $cap_view, true );
                $role->add_cap( $cap_manage, true );
                break;
            case 'view':
                $role->add_cap( $cap_view, true );
                $role->remove_cap( $cap_manage );
                break;
            default:
                $role->remove_cap( $cap_view );
                $role->remove_cap( $cap_manage );
                break;
        }
    }

    public static function handle_save(): void {
        if ( ! current_user_can( 'manage_options' ) && ! self::can_manage( 'settings' ) ) {
            wp_die( esc_html__( 'Geen rechten.', 'eme-vzw-helper' ) );
        }
        $all_roles = array_keys( wp_roles()->roles );
        foreach ( $all_roles as $role_slug ) {
            $profile = sanitize_key( $_POST['emevzw_profile'][ $role_slug ] ?? 'none' );
            if ( $profile === 'custom' ) {
                $raw    = (array) ( $_POST['emevzw_caps'][ $role_slug ] ?? [] );
                $levels = [];
                foreach ( array_keys( self::PAGES ) as $page ) {
                    $v = sanitize_key( $raw[ $page ] ?? 'none' );
                    $levels[ $page ] = in_array( $v, [ 'none', 'view', 'manage' ], true ) ? $v : 'none';
                }
                self::apply_page_levels_to_role( $role_slug, $levels );
            } else {
                if ( ! isset( self::PROFILES[ $profile ] ) ) {
                    $profile = 'none';
                }
                self::apply_profile_to_role( $role_slug, $profile );
            }
        }
    }

    public static function remove_all_caps(): void {
        global $wp_roles;
        if ( ! isset( $wp_roles ) ) {
            $wp_roles = new \WP_Roles();
        }
        foreach ( array_keys( $wp_roles->roles ) as $slug ) {
            $role = get_role( $slug );
            if ( ! $role ) {
                continue;
            }
            foreach ( array_keys( self::PAGES ) as $page ) {
                $cap_view   = self::cap_view( $page );
                $cap_manage = self::cap_manage( $page );
                if ( str_starts_with( $cap_view, 'emevzw_' ) ) {
                    $role->remove_cap( $cap_view );
                }
                if ( str_starts_with( $cap_manage, 'emevzw_' ) ) {
                    $role->remove_cap( $cap_manage );
                }
            }
        }
    }
}

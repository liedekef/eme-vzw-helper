<?php
namespace EMEVzw;

defined( 'ABSPATH' ) || exit;

class Notifications {

    public static function init(): void {
        add_action( 'eme_vzw_daily_check', [ __CLASS__, 'run_checks' ] );
    }

    public static function run_checks(): void {
        $config = Config::get();
        if ( ! $config || ! $config->notification_email ) return;

        $today    = new \DateTime( current_time( 'Y-m-d' ) );
        $warnings = [];
        $sent_log = get_option( 'emevzw_notification_sent', [] ); // ['key' => timestamp]

        $week_ago = time() - ( 7 * DAY_IN_SECONDS );

        // Einde bestuursmandaat: één herinnering per einddatum (vanaf 90 dagen vooraf),
        // en wekelijks zolang het mandaat verlopen is en de datum niet is aangepast
        $earliest = Config::earliest_mandate_end();
        if ( $earliest ) {
            $days     = (int) $today->diff( new \DateTime( $earliest ) )->format( '%r%a' ); // negatief = al verlopen
            $date_txt = date_i18n( 'd/m/Y', strtotime( $earliest ) );
            if ( $days < 0 ) {
                if ( empty( $sent_log['board_mandate_expired'] ) || $sent_log['board_mandate_expired'] < $week_ago ) {
                    $warnings['board_mandate_expired'] = sprintf(
                        // translators: %s is the end date of the mandate.
                        __( 'Bestuursmandaat is verlopen op %s. Leg de herbenoeming neer en publiceer ze.', 'eme-vzw-helper' ),
                        $date_txt
                    );
                }
            } elseif ( $days <= 90 ) {
                // In de log staat de einddatum waarvoor al gemaild is: na een verlenging (nieuwe datum) komt er dus weer één herinnering.
                if ( ( $sent_log['board_mandate'] ?? '' ) !== $earliest ) {
                    $warnings['board_mandate'] = sprintf(
                        // translators: %1$s is the end date of the mandate, %2$d the number of days left.
                        __( 'Bestuursmandaat loopt af op %1$s (nog %2$d dagen). Plan de algemene vergadering, controleer JustBan en vergeet de UBO-update niet.', 'eme-vzw-helper' ),
                        $date_txt,
                        $days
                    );
                }
            }
        }

        // ID-kaart verval: alarm 90 dagen voor vervaldatum, en bij verlopen kaart
        $expiring = Config::get_id_card_expiring();
        if ( $expiring ) {
            $idcard_lines = [];
            foreach ( $expiring as $m ) {
                $status   = Config::id_card_status( $m );
                $date_txt = date_i18n( 'd/m/Y', strtotime( $m->id_card_valid_until ) );
                $name     = trim( $m->first_name . ' ' . $m->last_name );
                $key      = 'idcard_' . (int) $m->id;
                if ( ( $sent_log[ $key ] ?? '' ) !== $m->id_card_valid_until ) {
                    if ( $status['expired'] ) {
                        $idcard_lines[] = sprintf(
                            // translators: %1$s = naam bestuurder, %2$s = vervaldatum
                            __( 'ID-kaart van %1$s is verlopen op %2$s. Vraag een nieuwe kopie bij de bestuurder.', 'eme-vzw-helper' ),
                            $name,
                            $date_txt
                        );
                    } else {
                        $idcard_lines[] = sprintf(
                            // translators: %1$s = naam bestuurder, %2$s = vervaldatum, %3$d = dagen nog te gaan
                            __( 'ID-kaart van %1$s verloopt op %2$s (nog %3$d dagen). Vraag tijdig een nieuwe kopie.', 'eme-vzw-helper' ),
                            $name,
                            $date_txt,
                            $status['days']
                        );
                    }
                }
                $sent_log[ $key ] = $m->id_card_valid_until;
            }
            if ( $idcard_lines ) {
                $warnings['idcard'] = implode( "\n", $idcard_lines );
            }
        }

        // UBO jaarlijkse bevestiging
        if ( $config->ubo_last_confirmed ) {
            $last = new \DateTime( $config->ubo_last_confirmed );
            $diff = $last->diff( $today );
            if ( $diff->days >= 335 ) {
                if ( empty( $sent_log['ubo'] ) || $sent_log['ubo'] < $week_ago ) {
                    $warnings['ubo'] = __( 'UBO-register: jaarlijkse bevestiging vereist. Laatste bevestiging was meer dan 11 maanden geleden.', 'eme-vzw-helper' );
                }
            }
        }

        // Patrimoniumtaks (14 dagen voor 31 maart)
        $march31 = new \DateTime( $today->format( 'Y' ) . '-03-31' );
        if ( $today <= $march31 ) {
            $diff = $today->diff( $march31 );
            if ( $diff->days <= 14 ) {
                if ( empty( $sent_log['patrimony'] ) || $sent_log['patrimony'] < $week_ago ) {
                    $warnings['patrimony'] = __( 'Aangifte Patrimoniumtaks: deadline is 31 maart.', 'eme-vzw-helper' );
                }
            }
        }

        if ( empty( $warnings ) ) return;

        wp_mail(
            $config->notification_email,
            // translators: %s is the name of the VZW.
            sprintf( __( '[%s] VZW Compliance – Actie vereist', 'eme-vzw-helper' ), $config->vzw_name ),
            implode( "\n\n", $warnings ) . "\n\n" . admin_url( 'admin.php?page=emevzwhelper' )
        );

        // Log de verzonden warnings
        foreach ( array_keys( $warnings ) as $key ) {
            if ( str_starts_with( $key, 'idcard_' ) ) {
                continue; // idcard keys houden de vervaldatum, zie hieronder
            }
            $sent_log[ $key ] = time();
        }
        // afwijking voor board_mandate: datum: één herinnering per einddatum
        if ( isset( $warnings['board_mandate'] ) ) {
            $sent_log['board_mandate'] = $earliest;
        }
        // idcard: één herinnering per vervaldatum per bestuurder
        if ( isset( $warnings['idcard'] ) ) {
            foreach ( $expiring as $m ) {
                $key = 'idcard_' . (int) $m->id;
                if ( isset( $sent_log[ $key ] ) ) {
                    $sent_log[ $key ] = $m->id_card_valid_until;
                }
            }
        }
        update_option( 'emevzw_notification_sent', $sent_log );
    }
}

<?php
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
defined( 'ABSPATH' ) || exit;

use EMEVzw\Capabilities;

$config = EMEVzw\Config::get();
$emevzw_helper_delete_on_uninstall = get_option('emevzw_helper_delete_on_uninstall');
$eme_groups = EMEVzw\EmeSync::group_options();

if ( isset( $_POST['emevzw_access_nonce'] )
    && Capabilities::can_manage( 'settings' )
    && check_admin_referer( 'emevzw_access_save', 'emevzw_access_nonce' ) ) {
    Capabilities::handle_save();
    echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Toegangsrechten opgeslagen.', 'eme-vzw-helper' ) . '</p></div>';
}

$active_tab = sanitize_key( $_GET['tab'] ?? 'general' );
$base_url   = admin_url( 'admin.php?page=emevzwhelper-config' );
?>
<div class="wrap vzw-wrap">
<h1><?php esc_html_e( 'Instellingen VZW', 'eme-vzw-helper' ); ?></h1>

<nav class="nav-tab-wrapper wp-clearfix" style="margin-bottom:1.5em">
    <a href="<?php echo esc_url( add_query_arg( 'tab', 'general', $base_url ) ); ?>" class="nav-tab <?php echo $active_tab === 'general' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Algemeen', 'eme-vzw-helper' ); ?></a>
    <a href="<?php echo esc_url( add_query_arg( 'tab', 'fiscal', $base_url ) ); ?>" class="nav-tab <?php echo $active_tab === 'fiscal' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Boekjaar en valuta', 'eme-vzw-helper' ); ?></a>
    <a href="<?php echo esc_url( add_query_arg( 'tab', 'deadlines', $base_url ) ); ?>" class="nav-tab <?php echo $active_tab === 'deadlines' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Deadlines', 'eme-vzw-helper' ); ?></a>
    <a href="<?php echo esc_url( add_query_arg( 'tab', 'board', $base_url ) ); ?>" class="nav-tab <?php echo $active_tab === 'board' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Bestuur', 'eme-vzw-helper' ); ?></a>
    <a href="<?php echo esc_url( add_query_arg( 'tab', 'volunteers', $base_url ) ); ?>" class="nav-tab <?php echo $active_tab === 'volunteers' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Vrijwilligers', 'eme-vzw-helper' ); ?></a>
    <a href="<?php echo esc_url( add_query_arg( 'tab', 'access', $base_url ) ); ?>" class="nav-tab <?php echo $active_tab === 'access' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Toegangsbeheer', 'eme-vzw-helper' ); ?></a>
    <a href="<?php echo esc_url( add_query_arg( 'tab', 'advanced', $base_url ) ); ?>" class="nav-tab <?php echo $active_tab === 'advanced' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Geavanceerd', 'eme-vzw-helper' ); ?></a>
</nav>

<?php if ( $active_tab === 'access' ) : ?>

<div class="eme-acc-form-box vzw-form-box">
    <h2><?php esc_html_e( 'Toegangsbeheer', 'eme-vzw-helper' ); ?></h2>
    <p class="description">
        <?php esc_html_e( 'Kies per WordPress-rol een profiel. "Aangepast" opent de detailmatrix per pagina (lezen / beheren).', 'eme-vzw-helper' ); ?>
        <br>
        <strong><?php esc_html_e( 'Opmerking:', 'eme-vzw-helper' ); ?></strong>
        <?php esc_html_e( 'Gebruikers met de WordPress-capaciteit "manage_options" (doorgaans beheerders) hebben altijd volledige toegang, ongeacht deze instellingen.', 'eme-vzw-helper' ); ?>
    </p>

    <form method="post">
        <?php wp_nonce_field( 'emevzw_access_save', 'emevzw_access_nonce' ); ?>
        <input type="hidden" name="tab" value="access">

        <table class="widefat striped" style="max-width:980px;margin-top:1em">
            <thead>
                <tr>
                    <th style="width:180px"><?php esc_html_e( 'Rol', 'eme-vzw-helper' ); ?></th>
                    <th style="width:260px"><?php esc_html_e( 'Profiel', 'eme-vzw-helper' ); ?></th>
                    <th><?php esc_html_e( 'Detailinstellingen', 'eme-vzw-helper' ); ?></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ( wp_roles()->roles as $role_slug => $role_data ) :
                $role_label     = translate_user_role( $role_data['name'] );
                $current_profile = Capabilities::detect_profile( $role_slug );
                $is_custom       = ( $current_profile === 'custom' );
                $role_obj        = get_role( $role_slug );
                $custom_open     = $is_custom;
            ?>
                <tr data-role="<?php echo esc_attr( $role_slug ); ?>">
                    <td>
                        <strong><?php echo esc_html( $role_label ); ?></strong><br>
                        <code style="font-size:11px"><?php echo esc_html( $role_slug ); ?></code>
                    </td>
                    <td>
                        <select name="emevzw_profile[<?php echo esc_attr( $role_slug ); ?>]"
                                class="emevzw-profile-select"
                                data-role="<?php echo esc_attr( $role_slug ); ?>"
                                style="width:100%;max-width:240px">
                            <?php foreach ( Capabilities::PROFILES as $slug => $profile ) : ?>
                                <option value="<?php echo esc_attr( $slug ); ?>"
                                    <?php selected( $current_profile, $slug ); ?>>
                                    <?php echo esc_html( $profile['label'] ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description emevzw-profile-desc" style="margin:4px 0 0">
                            <?php echo esc_html( Capabilities::PROFILES[ $current_profile ]['description'] ?? '' ); ?>
                        </p>
                    </td>
                    <td>
                        <details class="emevzw-custom-details" <?php echo $custom_open ? 'open' : ''; ?>>
                            <summary style="cursor:pointer;color:#2271b1">
                                <?php esc_html_e( 'Per-pagina instellingen', 'eme-vzw-helper' ); ?>
                                <?php if ( $is_custom ) : ?>
                                    <span style="color:#d63638;font-size:11px;margin-left:6px">
                                        (<?php esc_html_e( 'aangepast', 'eme-vzw-helper' ); ?>)
                                    </span>
                                <?php endif; ?>
                            </summary>
                            <table class="widefat" style="margin-top:8px;max-width:520px">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e( 'Pagina', 'eme-vzw-helper' ); ?></th>
                                        <th style="width:130px"><?php esc_html_e( 'Niveau', 'eme-vzw-helper' ); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ( Capabilities::PAGES as $page => $page_label ) :
                                    $can_view    = $role_obj && $role_obj->has_cap( Capabilities::cap_view( $page ) );
                                    $can_manage  = $role_obj && $role_obj->has_cap( Capabilities::cap_manage( $page ) );
                                    $level = $can_manage ? 'manage' : ( $can_view ? 'view' : 'none' );
                                ?>
                                    <tr>
                                        <td><?php echo esc_html( $page_label ); ?></td>
                                        <td>
                                            <select name="emevzw_caps[<?php echo esc_attr( $role_slug ); ?>][<?php echo esc_attr( $page ); ?>]"
                                                    style="width:100%">
                                                <option value="none"   <?php selected( $level, 'none' ); ?>><?php esc_html_e( '— Geen —', 'eme-vzw-helper' ); ?></option>
                                                <option value="view"   <?php selected( $level, 'view' ); ?>><?php esc_html_e( 'Lezen', 'eme-vzw-helper' ); ?></option>
                                                <option value="manage" <?php selected( $level, 'manage' ); ?>><?php esc_html_e( 'Beheren', 'eme-vzw-helper' ); ?></option>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <p style="margin-top:1em">
            <button type="submit" class="button button-primary"><?php esc_html_e( 'Toegangsrechten opslaan', 'eme-vzw-helper' ); ?></button>
        </p>
    </form>
</div>

<script>
(function () {
    const profiles = <?php echo wp_json_encode(
        array_map( fn( $p ) => [
            'label'       => $p['label'],
            'description' => $p['description'],
            'caps'        => $p['caps'] ?? [],
        ], Capabilities::PROFILES )
    ); ?>;

    function syncRow(select) {
        const row   = select.closest('tr');
        const slug  = select.value;
        const desc  = row.querySelector('.emevzw-profile-desc');
        const caps  = profiles[slug]?.caps ?? {};
        const isCustom = (slug === 'custom');
        if (desc) desc.textContent = profiles[slug]?.description ?? '';
        row.querySelectorAll('select[name^="emevzw_caps"]').forEach(sel => {
            const m = sel.name.match(/\[([^\]]+)\]$/);
            if (!m) return;
            const page = m[1];
            if (!isCustom && caps[page] !== undefined) {
                sel.value = caps[page];
            }
            sel.disabled = !isCustom;
        });
    }

    document.querySelectorAll('.emevzw-profile-select').forEach(select => {
        syncRow(select);
        select.addEventListener('change', () => syncRow(select));
    });
})();
</script>

<?php else : ?>

<div class="vzw-form-box">
<form id="vzw-config-form">

<?php if ( $active_tab === 'general' ) : ?>

<h2><?php esc_html_e( 'Identificatie', 'eme-vzw-helper' ); ?></h2>

<div class="vzw-row">
    <div class="vzw-field" style="flex:2;min-width:260px">
        <label for="vzw_name"><?php esc_html_e( 'Naam VZW', 'eme-vzw-helper' ); ?> *</label>
        <input type="text" id="vzw_name" name="vzw_name" required value="<?php echo esc_attr( $config->vzw_name ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:150px">
        <label for="vzw_shortname"><?php esc_html_e( 'Afkorting naam', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="vzw_shortname" name="vzw_shortname" value="<?php echo esc_attr( $config->vzw_shortname ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:160px">
        <label for="vzw_number"><?php esc_html_e( 'Ondernemingsnummer', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="vzw_number" name="vzw_number" value="<?php echo esc_attr( $config->vzw_number ?? '' ); ?>" placeholder="0000.000.000">
    </div>
    <div class="vzw-field" style="max-width:275px">
        <label for="vzw_legal_form"><?php esc_html_e( 'Rechtsvorm', 'eme-vzw-helper' ); ?> <button type="button" class="vzw-help-btn" command="show-modal" commandfor="vzw-help-legal-form">?</button></label>
        <input type="text" id="vzw_legal_form" name="vzw_legal_form" value="<?php echo esc_attr( $config->vzw_legal_form ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:180px">
        <label for="vzw_legal_short_form"><?php esc_html_e( 'Rechtsvorm (afkorting)', 'eme-vzw-helper' ); ?> <button type="button" class="vzw-help-btn" command="show-modal" commandfor="vzw-help-legal-form">?</button></label>
        <input type="text" id="vzw_legal_short_form" name="vzw_legal_short_form" value="<?php echo esc_attr( $config->vzw_legal_short_form ?? '' ); ?>">
    </div>
</div>
<dialog id="vzw-help-legal-form" class="vzw-help-dialog">
    <h4><?php esc_html_e( 'Rechtsvorm', 'eme-vzw-helper' ); ?></h4>
    <p><?php esc_html_e( 'De wettelijke vermelding voor de rechtsvorm van een VZW is "Vereniging zonder winstoogmerk (VZW)".', 'eme-vzw-helper' ); ?></p>
    <p><?php esc_html_e( 'De wettelijke afkorting hiervan is "VZW".', 'eme-vzw-helper' ); ?></p>
    <p><?php esc_html_e( 'Verander dit enkel indien noodzakelijk.', 'eme-vzw-helper' ); ?></p>
    <div class="dialog-footer"><button type="button" commandfor="vzw-help-legal-form" command="close"><?php esc_html_e( 'Sluiten', 'eme-vzw-helper' ); ?></button></div>
</dialog>

<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label for="street"><?php esc_html_e( 'Straat', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="street" name="street" value="<?php echo esc_attr( $config->street ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:80px">
        <label for="house_number"><?php esc_html_e( 'Nr.', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="house_number" name="house_number" value="<?php echo esc_attr( $config->house_number ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:50px">
        <label for="house_bus"><?php esc_html_e( 'Bus', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="house_bus" name="house_bus" value="<?php echo esc_attr( $config->house_bus ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:70px">
        <label for="postal_code"><?php esc_html_e( 'Postcode', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="postal_code" name="postal_code" value="<?php echo esc_attr( $config->postal_code ?? '' ); ?>">
    </div>
    <div class="vzw-field">
        <label for="city"><?php esc_html_e( 'Gemeente', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="city" name="city" value="<?php echo esc_attr( $config->city ?? '' ); ?>">
    </div>
</div>

<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label for="website"><?php esc_html_e( 'Website', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="website" name="website" value="<?php echo esc_attr( $config->website ?? '' ); ?>">
    </div>
    <div class="vzw-field">
        <label for="email"><?php esc_html_e( 'E-mail', 'eme-vzw-helper' ); ?></label>
        <input type="email" id="email" name="email" value="<?php echo esc_attr( $config->email ?? '' ); ?>">
    </div>
</div>

<div class="vzw-row">
    <div class="vzw-field">
        <input type="hidden" name="vat_liable" value="0">
        <label><input type="checkbox" name="vat_liable" value="1" <?php echo checked( 1, (int) ( $config->vat_liable ?? 0 ), false ); ?>> <?php esc_html_e( 'De vereniging is BTW-plichtig', 'eme-vzw-helper' ); ?></label>
        <span class="description"><?php esc_html_e( 'Vink aan als de VZW onderworpen is aan de BTW-aangifte. Hierdoor verschijnen BTW-deadlines in het dashboard.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>

<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label for="court"><?php esc_html_e( 'Bevoegde Ondernemingsrechtbank', 'eme-vzw-helper' ); ?> <button type="button" class="vzw-help-btn" command="show-modal" commandfor="vzw-help-rpr">?</button></label>
        <input type="text" id="court" name="court" value="<?php echo esc_attr( $config->court ?? '' ); ?>" placeholder="Ondernemingsrechtbank">
        <p class="description"><?php esc_html_e( 'Voorbeeld: "RPR Antwerpen, afdeling Mechelen". Klik op het help-icoontje voor de correcte vereiste vermelding.', 'eme-vzw-helper' ); ?></p>
    </div>
    <div class="vzw-field" style="flex:2">
        <label for="court_address"><?php esc_html_e( 'Adres rechtbank', 'eme-vzw-helper' ); ?></label>
        <input type="text" id="court_address" name="court_address" value="<?php echo esc_attr( $config->court_address ?? '' ); ?>" placeholder="Straat, postcode, stad">
    </div>
</div>
<dialog id="vzw-help-rpr" class="vzw-help-dialog">
    <h4><?php esc_html_e( 'Wat betekent RPR?', 'eme-vzw-helper' ); ?></h4>
    <p><?php esc_html_e( 'RPR is de afkorting voor rechtspersonenregister. De plaats die na RPR weergegeven wordt, geeft aan onder welk gerechtelijk arrondissement een rechtspersoon valt of maw welke ondernemingsrechtbank of rechtbank van koophandel bevoegd is.', 'eme-vzw-helper' ); ?></p>
    <p><?php esc_html_e( 'Artikel 2:20 van het Wetboek van vennootschappen en verenigingen (WVV) verplicht rechtspersonen om op al hun uitgaande correspondentie (zoals facturen) het woord rechtspersonenregister of RPR, gevolgd door de rechtbank van de zetel van de rechtspersoon, te vermelden.', 'eme-vzw-helper' ); ?></p>
    <h4><?php esc_html_e( 'Welk RPR moet ik op gebruiken?', 'eme-vzw-helper' ); ?></h4>
    <p>De indeling van deze rechtbanken van koophandel is de volgende:<br></p>
    <ul style='list-style: unset; padding-left: 10px'>
    <li><b>Antwerpen</b>, met afdelingen Antwerpen, Hasselt, Mechelen, Tongeren en Turnhout</li>
    <li><b>Brussel</b></li>
    <li><b>Gent</b>, met afdelingen Brugge, Dendermonde, Gent, Ieper, Kortrijk, Oostende, Oudenaarde en Veurne</li>
    <li><b>Leuven</b></li>
    <li><b>Nijvel</b></li>
    <li><b>Bergen-Charleroi</b>, met afdelingen Bergen, Charleroi en Doornik</li>
    <li><b>Luik</b>, met afdelingen Arlon, Dinant, Hoei, Luik, Marche-en-Famenne, Namen, Neufchâteau en Verviers</li>
    <li><b>Eupen</b></li>
    </ul>
    <h4><?php esc_html_e( 'Officiële vermelding', 'eme-vzw-helper' ); ?></h4>
    <p>Gbruik "RPR" gevolgt door de locatie, met eventueel de afdeling. Een paar voorbeelden:<br></p>
    <ul style='list-style: unset; padding-left: 10px'>
    <li>RPR Gent, Afdeling Dendermonde</li>
    <li>RPR Leuven</li>
    </ul>
    <div class="dialog-footer"><button type="button" commandfor="vzw-help-rpr" command="close"><?php esc_html_e( 'Sluiten', 'eme-vzw-helper' ); ?></button></div>
</dialog>

<?php elseif ( $active_tab === 'fiscal' ) : ?>

<h2><?php esc_html_e( 'Boekjaar en valuta', 'eme-vzw-helper' ); ?></h2>
<div class="vzw-row">
    <div class="vzw-field" style="max-width:80px"><label for="fiscal_year_start_dd"><?php esc_html_e( 'Start dag', 'eme-vzw-helper' ); ?></label><input type="number" id="fiscal_year_start_dd" name="fiscal_year_start_dd" value="<?php echo (int) ( $config->fiscal_year_start_dd ?? 1 ); ?>" min="1" max="31"></div>
    <div class="vzw-field" style="max-width:80px"><label for="fiscal_year_start_mm"><?php esc_html_e( 'Start maand', 'eme-vzw-helper' ); ?></label><input type="number" id="fiscal_year_start_mm" name="fiscal_year_start_mm" value="<?php echo (int) ( $config->fiscal_year_start_mm ?? 1 ); ?>" min="1" max="12"></div>
    <div class="vzw-field" style="max-width:80px"><label for="fiscal_year_end_dd"><?php esc_html_e( 'Einde dag', 'eme-vzw-helper' ); ?></label><input type="number" id="fiscal_year_end_dd" name="fiscal_year_end_dd" value="<?php echo (int) ( $config->fiscal_year_end_dd ?? 31 ); ?>" min="1" max="31"></div>
    <div class="vzw-field" style="max-width:80px"><label for="fiscal_year_end_mm"><?php esc_html_e( 'Einde maand', 'eme-vzw-helper' ); ?></label><input type="number" id="fiscal_year_end_mm" name="fiscal_year_end_mm" value="<?php echo (int) ( $config->fiscal_year_end_mm ?? 12 ); ?>" min="1" max="12"></div>
</div>
<div class="vzw-row">
    <div class="vzw-field" style="width:160px">
        <label for="currency"><?php esc_html_e( 'Valuta', 'eme-vzw-helper' ); ?></label>
        <input type="text" readonly="readonly" id="currency" name="currency" value="<?php echo esc_attr( $config->currency ?? 'EUR' ); ?>" maxlength="3" style="width:60px">
        <p class="description"><?php esc_html_e( 'Valutacode. Enkel EUR is toegelaten.', 'eme-vzw-helper' ); ?></p>
    </div>
</div>

<?php elseif ( $active_tab === 'deadlines' ) : ?>

<h2><?php esc_html_e( 'Deadlines', 'eme-vzw-helper' ); ?></h2>
<div class="vzw-row">
    <div class="vzw-field">
        <label for="board_mandate_end"><?php esc_html_e( 'Einde bestuursmandaat', 'eme-vzw-helper' ); ?></label>
        <input type="date" id="board_mandate_end" name="board_mandate_end" value="<?php echo esc_attr( $config->board_mandate_end ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'Standaard einde van het mandaat voor bestuurders zonder eigen einddatum. Herinnering 90 dagen op voorhand, en wekelijks na het verlopen.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label for="ubo_last_confirmed"><?php esc_html_e( 'UBO-register laatste bevestiging', 'eme-vzw-helper' ); ?></label>
        <input type="date" id="ubo_last_confirmed" name="ubo_last_confirmed" value="<?php echo esc_attr( $config->ubo_last_confirmed ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'Jaarlijkse bevestiging vereist. Herinnering bij > 11 maanden.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label for="rpb_last_confirmed"><?php esc_html_e( 'RPB – datum laatste aangifte', 'eme-vzw-helper' ); ?></label>
        <input type="date" id="rpb_last_confirmed" name="rpb_last_confirmed" value="<?php echo esc_attr( $config->rpb_last_confirmed ?? '' ); ?>">
        <span class="description"><?php printf( //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            esc_html__( 'Datum waarop de aangifte rechtspersonenbelasting werd ingediend. De volgende deadline wordt automatisch berekend op het einde van 7 maanden na afsluiting vorig boekjaar. Deze termijn kan afwijken, zie %s', 'eme-vzw-helper' ),
            "<a href='https://financien.belgium.be/nl/E-services/biztax/indieningstermijnen-aangiften'>" . esc_html__( 'Indieningstermijnen aangiften', 'eme-vzw-helper' ) . "</a>"
        ); ?></span>
    </div>
    <div class="vzw-field">
        <label for="notification_email"><?php esc_html_e( 'E-mail voor herinneringen', 'eme-vzw-helper' ); ?></label>
        <input type="email" id="notification_email" name="notification_email" value="<?php echo esc_attr( $config->notification_email ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'Herinneringen worden max 1 keer per week verstuurd.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>

<?php elseif ( $active_tab === 'board' ) : ?>

<h2><?php esc_html_e( 'Bestuur', 'eme-vzw-helper' ); ?></h2>
<fieldset style="border: 1px solid; padding: 0px 10px;">
<h3><?php esc_html_e( 'Koppeling met Events Made Easy', 'eme-vzw-helper' ); ?></h3>
<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <input type="hidden" name="board_sync_enabled" value="0">
        <label><input type="checkbox" name="board_sync_enabled" value="1" <?php echo checked( 1, (int) ( $config->board_sync_enabled ?? 0 ), false ); ?>> <?php esc_html_e( 'Actieve bestuurders met een EME-groep syncen', 'eme-vzw-helper' ); ?></label>
        <span class="description"><?php esc_html_e( 'De helper is de bron: enkel actieve bestuurders met een gekoppelde EME-persoon komen in de groep. Bij elke wijziging worden toevoegingen en verwijderingen automatisch doorgevoerd. Rechtspersonen blijven buiten de groep.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label for="board_sync_group_id"><?php esc_html_e( 'Doelgroep in EME', 'eme-vzw-helper' ); ?></label>
        <select id="board_sync_group_id" name="board_sync_group_id">
            <option value="0"><?php esc_html_e( '— Geen —', 'eme-vzw-helper' ); ?></option>
            <?php foreach ( $eme_groups as $group ): ?>
            <option value="<?php echo (int) $group['group_id']; ?>" <?php echo selected( (int) ( $config->board_sync_group_id ?? 0 ), (int) $group['group_id'], false ); ?>><?php echo esc_html( $group['name'] ); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="description"><?php esc_html_e( 'Enkel statische groepen. De gekozen groep wordt door de helper beheerd: wie niet in de sync zit, wordt verwijderd. Bij een andere keuze blijft de vorige groep ongewijzigd.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>
</fieldset>

<?php elseif ( $active_tab === 'volunteers' ) : ?>

<h2><?php esc_html_e( 'Vrijwilligersvergoedingen', 'eme-vzw-helper' ); ?></h2>
<div class="vzw-row">
    <div class="vzw-field">
        <label for="vol_day_limit"><?php esc_html_e( 'Dagplafond forfait (€ per vrijwilliger)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.01" min="0" id="vol_day_limit" name="vol_day_limit" value="<?php echo esc_attr( $config->vol_day_limit ?? 0 ); ?>">
    </div>
    <div class="vzw-field">
        <label for="vol_year_limit"><?php esc_html_e( 'Jaarplafond forfait (€ per vrijwilliger)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.01" min="0" id="vol_year_limit" name="vol_year_limit" value="<?php echo esc_attr( $config->vol_year_limit ?? 0 ); ?>">
    </div>
    <div class="vzw-field">
        <label for="vol_km_rate_car"><?php esc_html_e( 'Max. kilometertarief auto (€/km)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.0001" min="0" id="vol_km_rate_car" name="vol_km_rate_car" value="<?php echo esc_attr( $config->vol_km_rate_car ?? 0 ); ?>">
        <span class="description"><?php esc_html_e( 'Maximum per km; per vergoeding mag je een lager tarief ingeven.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label for="vol_km_rate_bike"><?php esc_html_e( 'Max. kilometertarief fiets (€/km)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.0001" min="0" id="vol_km_rate_bike" name="vol_km_rate_bike" value="<?php echo esc_attr( $config->vol_km_rate_bike ?? 0 ); ?>">
        <span class="description"><?php esc_html_e( 'Maximum per km; per vergoeding mag je een lager tarief ingeven.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label for="vol_limits_year"><?php esc_html_e( 'Plafonds/tarieven gelden voor jaar', 'eme-vzw-helper' ); ?></label>
        <input type="number" min="2000" max="2100" id="vol_limits_year" name="vol_limits_year" value="<?php echo esc_attr( $config->vol_limits_year ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'De forfaitplafonds en kilometertarieven worden jaarlijks geïndexeerd. Zodra dit jaar ouder is dan het huidige, krijg je een melding op de pagina Vrijwilligers.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field" style="flex:2">
        <label for="vol_limits_url"><?php esc_html_e( 'Link om de actuele bedragen op te zoeken', 'eme-vzw-helper' ); ?></label>
        <input type="url" id="vol_limits_url" name="vol_limits_url" value="<?php echo esc_attr( $config->vol_limits_url ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'De dag-/jaarplafonds gelden enkel voor de forfaitaire vergoeding. Kilometervergoeding (auto/fiets, max tarief) en openbaar vervoer (met bewijs) vallen onder één gezamenlijk jaarmaximum = 2000 × max. km-tarief auto. Werkelijke kostenvergoedingen (met bewijs) vallen niet onder deze forfaitplafonds.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>

<div class="vzw-row">
    <div class="vzw-field">
        <label for="vol_group_id"><?php esc_html_e( 'EME-groep van de vrijwilligers (optioneel)', 'eme-vzw-helper' ); ?></label>
        <select id="vol_group_id" name="vol_group_id">
            <option value="0"><?php esc_html_e( '— Geen —', 'eme-vzw-helper' ); ?></option>
            <?php foreach ( $eme_groups as $group ): ?>
            <option value="<?php echo (int) $group['group_id']; ?>" <?php echo selected( (int) ( $config->vol_group_id ?? 0 ), (int) $group['group_id'], false ); ?>><?php echo esc_html( $group['name'] ); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="description"><?php esc_html_e( 'Enkel om te waarschuwen als iemand een vergoeding krijgt maar niet in deze groep zit. Er wordt niets naar EME geschreven.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>

<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label><?php esc_html_e( 'Taakinschrijvingen importeren uit deze event-categorieën', 'eme-vzw-helper' ); ?></label>
        <?php foreach ( eme_get_categories() as $cat ): ?>
        <label style="display:inline-flex;align-items:center;gap:4px;margin-right:12px">
            <input type="checkbox" name="vol_task_categories[]" value="<?php echo (int) $cat['category_id']; ?>" <?php echo checked( in_array( (int) $cat['category_id'], array_map( 'intval', (array) ( $config->vol_task_categories ?? [] ) ), true ), true, false ); ?>>
            <?php echo esc_html( $cat['category_name'] ); ?>
        </label>
        <?php endforeach; ?>
        <span class="description"><?php esc_html_e( 'Alleen taken van events in de aangevinkte categorieën kunnen als voorstel geïmporteerd worden. Niets aangevinkt = geen import.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>

</fieldset>

<?php elseif ( $active_tab === 'advanced' ) : ?>

<h2 style="color:#d63638"><?php esc_html_e( 'Gevaarzone', 'eme-vzw-helper' ); ?></h2>
<div class="vzw-row" style="border: 1px solid #d63638; padding: 10px; margin-top: 10px;">
    <div class="vzw-field">
        <label for="delete_on_uninstall"><?php esc_html_e( 'Data verwijderen bij deactivatie', 'eme-vzw-helper' ); ?></label>
        <select id="delete_on_uninstall" name="delete_on_uninstall">
            <option value="no"  <?php echo selected( 'no',  $emevzw_helper_delete_on_uninstall, false ); ?>><?php esc_html_e( 'Nee – data bewaren (aanbevolen)', 'eme-vzw-helper' ); ?></option>
            <option value="yes" <?php echo selected( 'yes', $emevzw_helper_delete_on_uninstall, false ); ?>><?php esc_html_e( 'Ja – ALLE data verwijderen bij uninstall', 'eme-vzw-helper' ); ?></option>
        </select>
        <p class="description" style="color:#d63638"><?php esc_html_e( 'LET OP: "Ja" verwijdert permanent alle instellingen en tabellen!', 'eme-vzw-helper' ); ?></p>
    </div>
</div>

<?php endif; ?>

<p><button type="submit" class="button button-primary submit-btn"><?php esc_html_e( 'Instellingen opslaan', 'eme-vzw-helper' ); ?></button></p>
</form>
</div>

<?php if ( $active_tab === 'general' ) : ?>
<?php require(EME_VZW_DIR . 'templates/usefull_links.php'); ?>
<?php endif; ?>

<?php endif; ?>
</div>

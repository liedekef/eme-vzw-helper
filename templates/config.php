<?php
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
defined( 'ABSPATH' ) || exit;
$config = EMEVzw\Config::get();
$emevzw_helper_delete_on_uninstall = get_option('emevzw_helper_delete_on_uninstall');
$eme_groups = EMEVzw\EmeSync::group_options();
?>
<div class="wrap vzw-wrap">
<h1><?php esc_html_e( 'Instellingen VZW', 'eme-vzw-helper' ); ?></h1>

<div class="vzw-form-box">
<h2><?php esc_html_e( 'Identificatie', 'eme-vzw-helper' ); ?></h2>
<form id="vzw-config-form">

<div class="vzw-row">
    <div class="vzw-field" style="flex:2;min-width:260px">
        <label><?php esc_html_e( 'Naam VZW', 'eme-vzw-helper' ); ?> *</label>
        <input type="text" name="vzw_name" required value="<?php echo esc_attr( $config->vzw_name ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:150px">
        <label><?php esc_html_e( 'Afkorting naam', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="vzw_shortname" value="<?php echo esc_attr( $config->vzw_shortname ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:160px">
        <label><?php esc_html_e( 'Ondernemingsnummer', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="vzw_number" value="<?php echo esc_attr( $config->vzw_number ?? '' ); ?>" placeholder="0000.000.000">
    </div>
    <div class="vzw-field" style="max-width:275px">
        <label>
            <?php esc_html_e( 'Rechtsvorm', 'eme-vzw-helper' ); ?>
            <button type="button" class="vzw-help-btn" command="show-modal" commandfor="vzw-help-legal-form">?</button>
        </label>
        <input type="text" name="vzw_legal_form" value="<?php echo esc_attr( $config->vzw_legal_form ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:180px">
        <label>
            <?php esc_html_e( 'Rechtsvorm (afkorting)', 'eme-vzw-helper' ); ?>
            <button type="button" class="vzw-help-btn" command="show-modal" commandfor="vzw-help-legal-form">?</button>
        </label>
        <input type="text" name="vzw_legal_short_form" value="<?php echo esc_attr( $config->vzw_legal_short_form ?? '' ); ?>">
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
        <label><?php esc_html_e( 'Straat', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="street" value="<?php echo esc_attr( $config->street ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:80px">
        <label><?php esc_html_e( 'Nr.', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="house_number" value="<?php echo esc_attr( $config->house_number ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:50px">
        <label><?php esc_html_e( 'Bus', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="house_bus" value="<?php echo esc_attr( $config->house_bus ?? '' ); ?>">
    </div>
    <div class="vzw-field" style="max-width:70px">
        <label><?php esc_html_e( 'Postcode', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="postal_code" value="<?php echo esc_attr( $config->postal_code ?? '' ); ?>">
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'Gemeente', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="city" value="<?php echo esc_attr( $config->city ?? '' ); ?>">
    </div>
</div>

<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label><?php esc_html_e( 'Website', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="website" value="<?php echo esc_attr( $config->website ?? '' ); ?>">
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'E-mail', 'eme-vzw-helper' ); ?></label>
        <input type="email" name="email" value="<?php echo esc_attr( $config->email ?? '' ); ?>">
    </div>
</div>

<div class="vzw-row">
    <div class="vzw-field">
        <label>
            <input type="checkbox" name="vat_liable" value="1" <?php echo checked( 1, (int) ( $config->vat_liable ?? 0 ), false ); ?>>
            <?php esc_html_e( 'De vereniging is BTW-plichtig', 'eme-vzw-helper' ); ?>
        </label>
        <span class="description"><?php esc_html_e( 'Vink aan als de VZW onderworpen is aan de BTW-aangifte. Hierdoor verschijnen BTW-deadlines in het dashboard.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>

<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label>
            <?php esc_html_e( 'Bevoegde Ondernemingsrechtbank', 'eme-vzw-helper' ); ?>
            <button type="button" class="vzw-help-btn" command="show-modal" commandfor="vzw-help-rpr">?</button>
        </label>
        <input type="text" name="court" value="<?php echo esc_attr( $config->court ?? '' ); ?>" placeholder="Ondernemingsrechtbank">
        <p class="description"><?php esc_html_e( 'Voorbeeld: "RPR Antwerpen, afdeling Mechelen". Klik op het help-icoontje voor de correcte vereiste vermelding.', 'eme-vzw-helper' ); ?></p>
    </div>
    <div class="vzw-field" style="flex:2">
        <label><?php esc_html_e( 'Adres rechtbank', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="court_address" value="<?php echo esc_attr( $config->court_address ?? '' ); ?>" placeholder="Straat, postcode, stad">
    </div>
</div>
<dialog id="vzw-help-rpr" class="vzw-help-dialog">
    <h4><?php esc_html_e( 'Wat betekent RPR?', 'eme-vzw-helper' ); ?></h4>
    <p><?php esc_html_e( 'RPR is de afkorting voor rechtspersonenregister. De plaats die na RPR weergegeven wordt, geeft aan onder welk gerechtelijk arrondissement een rechtspersoon valt of maw welke ondernemingsrechtbank of rechtbank van koophandel bevoegd is.', 'eme-vzw-helper' ); ?></p>
    <p><?php esc_html_e( 'Artikel 2:20 van het Wetboek van vennootschappen en verenigingen (WVV) verplicht rechtspersonen om op al hun uitgaande correspondentie (zoals facturen) het woord rechtspersonenregister of RPR, gevolgd door de rechtbank van de zetel van de rechtspersoon, te vermelden.', 'eme-vzw-helper' ); ?></p>
    <h4><?php esc_html_e( 'Welk RPR moet ik op gebruiken?', 'eme-vzw-helper' ); ?></h4>
<p>
De indeling van deze rechtbanken van koophandel is de volgende:<br>
</p>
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
</p>
    <h4><?php esc_html_e( 'Officiële vermelding', 'eme-vzw-helper' ); ?></h4>
<p>
Gbruik "RPR" gevolgt door de locatie, met eventueel de afdeling. Een paar voorbeelden:<br>
<ul style='list-style: unset; padding-left: 10px'>
<li>RPR Gent, Afdeling Dendermonde</li>
<li>RPR Leuven</li>
</ul>
</p>
    <div class="dialog-footer"><button type="button" commandfor="vzw-help-rpr" command="close"><?php esc_html_e( 'Sluiten', 'eme-vzw-helper' ); ?></button></div>
</dialog>

<h3><?php esc_html_e( 'Boekjaar en valuta', 'eme-vzw-helper' ); ?></h3>
<div class="vzw-row">
    <div class="vzw-field" style="max-width:80px">
        <label><?php esc_html_e( 'Start dag', 'eme-vzw-helper' ); ?></label>
        <input type="number" name="fiscal_year_start_dd" value="<?php echo (int) ( $config->fiscal_year_start_dd ?? 1 ); ?>" min="1" max="31">
    </div>
    <div class="vzw-field" style="max-width:80px">
        <label><?php esc_html_e( 'Start maand', 'eme-vzw-helper' ); ?></label>
        <input type="number" name="fiscal_year_start_mm" value="<?php echo (int) ( $config->fiscal_year_start_mm ?? 1 ); ?>" min="1" max="12">
    </div>
    <div class="vzw-field" style="max-width:80px">
        <label><?php esc_html_e( 'Einde dag', 'eme-vzw-helper' ); ?></label>
        <input type="number" name="fiscal_year_end_dd" value="<?php echo (int) ( $config->fiscal_year_end_dd ?? 31 ); ?>" min="1" max="31">
    </div>
    <div class="vzw-field" style="max-width:80px">
        <label><?php esc_html_e( 'Einde maand', 'eme-vzw-helper' ); ?></label>
        <input type="number" name="fiscal_year_end_mm" value="<?php echo (int) ( $config->fiscal_year_end_mm ?? 12 ); ?>" min="1" max="12">
    </div>
</div>
<div class="vzw-row">
    <div class="vzw-field" style="width:160px">
        <label><?php esc_html_e( 'Valuta', 'eme-vzw-helper' ); ?></label>
        <input type="text" readonly="readonly" name="currency" value="<?php echo esc_attr( $config->currency ?? 'EUR' ); ?>" maxlength="3" style="width:60px">
        <p class="description"><?php esc_html_e( 'Valutacode. Enkel EUR is toegelaten.', 'eme-vzw-helper' ); ?></p>
    </div>
</div>

<h3><?php esc_html_e( 'Deadlines', 'eme-vzw-helper' ); ?></h3>
<div class="vzw-row">
    <div class="vzw-field">
        <label><?php esc_html_e( 'Einde bestuursmandaat', 'eme-vzw-helper' ); ?></label>
        <input type="date" name="board_mandate_end" value="<?php echo esc_attr( $config->board_mandate_end ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'Standaard einde van het mandaat voor bestuurders zonder eigen einddatum. Herinnering 90 dagen op voorhand, en wekelijks na het verlopen.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'UBO-register laatste bevestiging', 'eme-vzw-helper' ); ?></label>
        <input type="date" name="ubo_last_confirmed" value="<?php echo esc_attr( $config->ubo_last_confirmed ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'Jaarlijkse bevestiging vereist. Herinnering bij > 11 maanden.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'RPB – datum laatste aangifte', 'eme-vzw-helper' ); ?></label>
        <input type="date" name="rpb_last_confirmed" value="<?php echo esc_attr( $config->rpb_last_confirmed ?? '' ); ?>">
        <span class="description"><?php printf( //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            // translators: %s is the link to the official filing deadlines page.
            esc_html__( 'Datum waarop de aangifte rechtspersonenbelasting werd ingediend. De volgende deadline wordt automatisch berekend op het einde van 7 maanden na afsluiting vorig boekjaar. Deze termijn kan afwijken, zie %s', 'eme-vzw-helper' ),
            "<a href='https://financien.belgium.be/nl/E-services/biztax/indieningstermijnen-aangiften'>" . esc_html__( 'Indieningstermijnen aangiften', 'eme-vzw-helper' ) . "</a>"
        ); ?></span>
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'E-mail voor herinneringen', 'eme-vzw-helper' ); ?></label>
        <input type="email" name="notification_email" value="<?php echo esc_attr( $config->notification_email ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'Herinneringen worden max 1 keer per week verstuurd.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>

<h3><?php esc_html_e( 'Vrijwilligersvergoedingen', 'eme-vzw-helper' ); ?></h3>
<div class="vzw-row">
    <div class="vzw-field">
        <label><?php esc_html_e( 'Dagplafond forfait (€ per vrijwilliger)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.01" min="0" name="vol_day_limit" value="<?php echo esc_attr( $config->vol_day_limit ?? 0 ); ?>">
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'Jaarplafond forfait (€ per vrijwilliger)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.01" min="0" name="vol_year_limit" value="<?php echo esc_attr( $config->vol_year_limit ?? 0 ); ?>">
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'Max. kilometertarief auto (€/km)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.0001" min="0" name="vol_km_rate_car" value="<?php echo esc_attr( $config->vol_km_rate_car ?? 0 ); ?>">
        <span class="description"><?php esc_html_e( 'Maximum per km; per vergoeding mag je een lager tarief ingeven.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'Max. kilometertarief fiets (€/km)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.0001" min="0" name="vol_km_rate_bike" value="<?php echo esc_attr( $config->vol_km_rate_bike ?? 0 ); ?>">
        <span class="description"><?php esc_html_e( 'Maximum per km; per vergoeding mag je een lager tarief ingeven.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'Plafonds/tarieven gelden voor jaar', 'eme-vzw-helper' ); ?></label>
        <input type="number" min="2000" max="2100" name="vol_limits_year" value="<?php echo esc_attr( $config->vol_limits_year ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'De forfaitplafonds en kilometertarieven worden jaarlijks geïndexeerd. Zodra dit jaar ouder is dan het huidige, krijg je een melding op de pagina Vrijwilligers.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field" style="flex:2">
        <label><?php esc_html_e( 'Link om de actuele bedragen op te zoeken', 'eme-vzw-helper' ); ?></label>
        <input type="url" name="vol_limits_url" value="<?php echo esc_attr( $config->vol_limits_url ?? '' ); ?>">
        <span class="description"><?php esc_html_e( 'De dag-/jaarplafonds gelden enkel voor de forfaitaire vergoeding. Kilometervergoeding (auto/fiets, max tarief) en openbaar vervoer (met bewijs) vallen onder één gezamenlijk jaarmaximum = 2000 × max. km-tarief auto. Werkelijke kostenvergoedingen (met bewijs) vallen niet onder deze forfaitplafonds.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>

<fieldset style="border: 1px solid; padding: 0px 10px;">
<h3><?php esc_html_e( 'Koppeling met Events Made Easy', 'eme-vzw-helper' ); ?></h3>
<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label>
            <input type="checkbox" name="board_sync_enabled" value="1" <?php echo checked( 1, (int) ( $config->board_sync_enabled ?? 0 ), false ); ?>>
            <?php esc_html_e( 'Actieve bestuurders met een EME-groep syncen', 'eme-vzw-helper' ); ?>
        </label>
        <span class="description"><?php esc_html_e( 'De helper is de bron: enkel actieve bestuurders met een gekoppelde EME-persoon komen in de groep. Bij elke wijziging worden toevoegingen en verwijderingen automatisch doorgevoerd. Rechtspersonen blijven buiten de groep.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'Doelgroep in EME', 'eme-vzw-helper' ); ?></label>
        <select name="board_sync_group_id">
            <option value="0"><?php esc_html_e( '— Geen —', 'eme-vzw-helper' ); ?></option>
            <?php foreach ( $eme_groups as $group ): ?>
            <option value="<?php echo (int) $group['group_id']; ?>" <?php echo selected( (int) ( $config->board_sync_group_id ?? 0 ), (int) $group['group_id'], false ); ?>><?php echo esc_html( $group['name'] ); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="description"><?php esc_html_e( 'Enkel statische groepen. De gekozen groep wordt door de helper beheerd: wie niet in de sync zit, wordt verwijderd. Bij een andere keuze blijft de vorige groep ongewijzigd.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>
<div class="vzw-row">
    <div class="vzw-field">
        <label><?php esc_html_e( 'EME-groep van de vrijwilligers (optioneel)', 'eme-vzw-helper' ); ?></label>
        <select name="vol_group_id">
            <option value="0"><?php esc_html_e( '— Geen —', 'eme-vzw-helper' ); ?></option>
            <?php foreach ( $eme_groups as $g ): ?>
            <option value="<?php echo (int) $g['group_id']; ?>" <?php echo selected( (int) ( $config->vol_group_id ?? 0 ), (int) $g['group_id'], false ); ?>><?php echo esc_html( $g['name'] ); ?></option>
            <?php endforeach; ?>
        </select>
        <span class="description"><?php esc_html_e( 'Enkel om te waarschuwen als iemand een vergoeding krijgt maar niet in deze groep zit. Er wordt niets naar EME geschreven.', 'eme-vzw-helper' ); ?></span>
    </div>
    <div class="vzw-field" style="flex:2">
        <label><?php esc_html_e( 'Taakinschrijvingen van vrijwilligers importeren uit deze event-categorieën', 'eme-vzw-helper' ); ?></label>
        <?php $vol_cats = array_map( 'intval', (array) ( $config->vol_task_categories ?? [] ) ); ?>
        <?php foreach ( eme_get_categories() as $cat ): ?>
        <label style="display:inline-flex;align-items:center;gap:4px;margin-right:12px">
            <input type="checkbox" name="vol_task_categories[]" value="<?php echo (int) $cat['category_id']; ?>" <?php echo checked( in_array( (int) $cat['category_id'], $vol_cats, true ), true, false ); ?>>
            <?php echo esc_html( $cat['category_name'] ); ?>
        </label>
        <?php endforeach; ?>
        <span class="description"><?php esc_html_e( 'Alleen taken van events in de aangevinkte categorieën kunnen als voorstel geïmporteerd worden. Niets aangevinkt = geen import.', 'eme-vzw-helper' ); ?></span>
    </div>
</div>
</fieldset>

<div class="vzw-row" style="border: 1px solid #d63638; padding: 10px; margin-top: 10px;">
    <div class="vzw-field">
    <h2 style="color:#d63638"><?php esc_html_e( 'Gevaarzone', 'eme-vzw-helper' ); ?></h2>
    <label><?php esc_html_e( 'Data verwijderen bij deactivatie', 'eme-vzw-helper' ); ?></label>
        <select name="delete_on_uninstall">
            <option value="no"  <?php echo selected( 'no',  $emevzw_helper_delete_on_uninstall, false ); ?>><?php esc_html_e( 'Nee – data bewaren (aanbevolen)', 'eme-vzw-helper' ); ?></option>
            <option value="yes" <?php echo selected( 'yes', $emevzw_helper_delete_on_uninstall, false ); ?>><?php esc_html_e( 'Ja – ALLE data verwijderen bij uninstall', 'eme-vzw-helper' ); ?></option>
        </select>
        <p class="description" style="color:#d63638"><?php esc_html_e( 'LET OP: "Ja" verwijdert permanent alle instellingen en tabellen!', 'eme-vzw-helper' ); ?></p>
    </div>
</div>

<p><button type="submit" class="button button-primary submit-btn"><?php esc_html_e( 'Instellingen opslaan', 'eme-vzw-helper' ); ?></button></p>
</form>

</div>

<?php require(EME_VZW_DIR . 'templates/usefull_links.php'); ?>

</div>

<?php
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
defined( 'ABSPATH' ) || exit;

use EMEVzw\Volunteers;

$cfg       = EMEVzw\Config::get();
$year      = isset( $_GET['year'] ) ? (int) $_GET['year'] : (int) current_time( 'Y' ); //phpcs:ignore WordPress.Security.NonceVerification
$lim       = Volunteers::limits();
$km_rates  = Volunteers::km_rates();
$proposed  = Volunteers::get_rows( $year, 'proposed' );
$settings  = admin_url( 'admin.php?page=emevzwhelper-config' );
$this_year = (int) current_time( 'Y' );
$types     = Volunteers::comp_types();
$modes     = Volunteers::travel_modes();
?>
<div class="wrap vzw-wrap">
<h1><?php esc_html_e( 'Vrijwilligers', 'eme-vzw-helper' ); ?></h1>

<?php if ( $lim['day'] <= 0 || $lim['year'] <= 0 ): ?>
<div class="notice notice-warning inline"><p><?php
    printf( //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        esc_html__( 'De forfaitplafonds zijn nog niet ingesteld, dus er wordt niets gecontroleerd. Stel ze in bij %s.', 'eme-vzw-helper' ),
        '<a href="' . esc_url( $settings ) . '">' . esc_html__( 'Instellingen VZW', 'eme-vzw-helper' ) . '</a>'
    );
?></p></div>
<?php elseif ( (int) $cfg->vol_limits_year !== $year ): ?>
<div class="notice notice-warning inline"><p><?php
    printf( //phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        /* translators: 1 year the ceilings were set for, 2 shown year, 3 link */
        esc_html__( 'De ingestelde plafonds/tarieven gelden voor %1$s, maar je bekijkt %2$d. Controleer de bedragen en pas ze aan in %3$s.', 'eme-vzw-helper' ),
        $cfg->vol_limits_year ? (int) $cfg->vol_limits_year : esc_html__( '(geen jaar ingesteld)', 'eme-vzw-helper' ),
        $year,
        '<a href="' . esc_url( $settings ) . '">' . esc_html__( 'Instellingen VZW', 'eme-vzw-helper' ) . '</a>'
    );
    if ( $cfg->vol_limits_url ) {
        echo ' <a href="' . esc_url( $cfg->vol_limits_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Actuele bedragen opzoeken', 'eme-vzw-helper' ) . '</a>';
    }
?></p></div>
<?php endif; ?>

<form method="get" style="margin:12px 0">
    <input type="hidden" name="page" value="emevzwhelper-volunteers">
    <label><?php esc_html_e( 'Kalenderjaar', 'eme-vzw-helper' ); ?>
        <select name="year" onchange="this.form.submit()">
            <?php for ( $y = $this_year + 1; $y >= $this_year - 6; $y-- ): ?>
            <option value="<?php echo (int) $y; ?>" <?php echo selected( $y, $year, false ); ?>><?php echo (int) $y; ?></option>
            <?php endfor; ?>
        </select>
    </label>
    <a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=eme_vzw_export_vol&year=' . $year ), 'eme_vzw_export_vol' ) ); ?>"><?php esc_html_e( 'Exporteer bevestigde lijst (CSV)', 'eme-vzw-helper' ); ?></a>
</form>

<!-- Proposals from task signups -->
<?php if ( $proposed ): ?>
<h2 style="margin-top:28px"><?php esc_html_e( 'Voorstellen uit taakinschrijvingen', 'eme-vzw-helper' ); ?></h2>
<p class="description"><?php esc_html_e( 'Een inschrijving bewijst niet dat de persoon er stond. Een voorstel telt pas mee na bevestiging. Kies het juiste type. Bij openbaar vervoer/werkelijke kosten: bedrag invullen en bewijs mee uploaden (of nadien zichtbaar in het register).', 'eme-vzw-helper' ); ?></p>
<table class="widefat striped" style="max-width:1150px">
<thead><tr><th><?php esc_html_e( 'Datum', 'eme-vzw-helper' ); ?></th><th><?php esc_html_e( 'Vrijwilliger', 'eme-vzw-helper' ); ?></th><th><?php esc_html_e( 'E-mail', 'eme-vzw-helper' ); ?></th><th><?php esc_html_e( 'Activiteit', 'eme-vzw-helper' ); ?></th><th><?php esc_html_e( 'Soort', 'eme-vzw-helper' ); ?></th><th><?php esc_html_e( 'Details', 'eme-vzw-helper' ); ?></th><th><?php esc_html_e( 'Bedrag', 'eme-vzw-helper' ); ?></th><th></th></tr></thead>
<tbody>
<?php foreach ( $proposed as $r ): ?>
<tr>
    <td><?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $r->start_date ) ) ); ?></td>
    <td><?php echo esc_html( $r->person_name ); ?></td>
    <td><?php echo esc_html( $r->person_email ?? '' ); ?></td>
    <td><?php echo esc_html( $r->label ); ?></td>
    <td>
        <select class="vzw-vol-type">
            <?php foreach ( $types as $k => $label ): ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
        </select>
    </td>
    <td>
        <span class="vzw-vol-km-fields" style="display:none">
            <select class="vzw-vol-travel">
                <?php foreach ( $modes as $k => $label ): ?><option value="<?php echo esc_attr( $k ); ?>" data-max="<?php echo esc_attr( $km_rates[ $k ] ?? 0 ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
            </select>
            <input type="number" step="0.01" min="0" class="vzw-vol-km" value="" placeholder="<?php esc_attr_e( 'Km', 'eme-vzw-helper' ); ?>" style="width:80px">
            <input type="number" step="0.0001" min="0" class="vzw-vol-km-rate" value="" placeholder="<?php esc_attr_e( '€/km', 'eme-vzw-helper' ); ?>" style="width:90px">
            <span class="description"><?php esc_html_e( 'bedrag = km × tarief (max = instelling)', 'eme-vzw-helper' ); ?></span>
        </span>
    </td>
    <td><input type="number" step="0.01" min="0" class="vzw-vol-amount" value="0.00" style="width:90px"></td>
    <td>
        <input type="file" class="vzw-vol-proof" multiple style="max-width:180px">
        <button type="button" class="button button-small button-primary vzw-vol-confirm" data-id="<?php echo (int) $r->id; ?>"><?php esc_html_e( 'Bevestig', 'eme-vzw-helper' ); ?></button>
        <button type="button" class="button button-small vzw-vol-delete" data-id="<?php echo (int) $r->id; ?>"><?php esc_html_e( 'Negeer', 'eme-vzw-helper' ); ?></button>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>

<!-- Per-person yearly overview -->
<div id="vzw-vol-totals-table" style="margin-top:28px"></div>
<br>

<!-- Register -->
<div id="vzw-vol-register-table"></div>
<br>

<!-- Add -->
<div class="vzw-form-box">
<h2><?php esc_html_e( 'Vergoeding registreren', 'eme-vzw-helper' ); ?></h2>
<form id="vzw-vol-form" enctype="multipart/form-data">
<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label><?php esc_html_e( 'Vrijwilligers (EME-personen)', 'eme-vzw-helper' ); ?> *</label>
        <select name="persons[]" multiple class="emevzw_snapselect_searchemeperson"></select>
    </div>
</div>
<div class="vzw-row">
    <div class="vzw-field" style="flex:2">
        <label><?php esc_html_e( 'Omschrijving (activiteit, taak, event, ...)', 'eme-vzw-helper' ); ?></label>
        <input type="text" name="label" maxlength="150">
    </div>
</div>
<div class="vzw-row">
    <div class="vzw-field">
        <label><?php esc_html_e( 'Soort', 'eme-vzw-helper' ); ?></label>
        <select name="comp_type" id="vzw-vol-comp-type">
            <?php foreach ( $types as $k => $label ): ?><option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="vzw-field vzw-vol-km-only" style="display:none">
        <label><?php esc_html_e( 'Vervoermiddel', 'eme-vzw-helper' ); ?></label>
        <select name="travel_mode">
            <?php foreach ( $modes as $k => $label ): ?><option value="<?php echo esc_attr( $k ); ?>" data-max="<?php echo esc_attr( $km_rates[ $k ] ?? 0 ); ?>"><?php echo esc_html( $label ); ?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="vzw-field vzw-vol-km-only" style="display:none">
        <label><?php esc_html_e( 'Aantal km', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.01" min="0" name="km" value="">
    </div>
    <div class="vzw-field vzw-vol-km-only" style="display:none">
        <label><?php esc_html_e( 'Tarief (€/km, max = instelling)', 'eme-vzw-helper' ); ?></label>
        <input type="number" step="0.0001" min="0" name="km_rate" value="">
        <span class="description"><?php esc_html_e( 'Bedrag = km × tarief. Max = ingesteld tarief (auto/fiets).', 'eme-vzw-helper' ); ?></span>
    </div>
</div>
<div class="vzw-row">
    <div class="vzw-field"><label><?php esc_html_e( 'Begindatum', 'eme-vzw-helper' ); ?> *</label><input type="date" name="start_date" required value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>"></div>
    <div class="vzw-field"><label><?php esc_html_e( 'Einddatum', 'eme-vzw-helper' ); ?></label><input type="date" name="end_date"></div>
    <div class="vzw-field vzw-vol-amount-wrap"><label><?php esc_html_e( 'Bedrag (€)', 'eme-vzw-helper' ); ?></label><input type="number" step="0.01" min="0" name="amount" value="0.00"></div>
    <div class="vzw-field">
        <label><?php esc_html_e( 'Bij meerdere personen', 'eme-vzw-helper' ); ?></label>
        <label style="display:block"><input type="radio" name="mode" value="split" checked> <?php esc_html_e( 'Bedrag gelijk verdelen', 'eme-vzw-helper' ); ?></label>
        <label style="display:block"><input type="radio" name="mode" value="each"> <?php esc_html_e( 'Bedrag voor elke persoon', 'eme-vzw-helper' ); ?></label>
    </div>
</div>
<div class="vzw-row vzw-vol-proof-only" style="display:none">
    <div class="vzw-field" style="flex:2">
        <label><?php esc_html_e( 'Bewijsstukken', 'eme-vzw-helper' ); ?></label>
        <input type="file" name="files[]" multiple accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx,.csv,.txt">
        <span class="description"><?php esc_html_e( 'Voor openbaar vervoer en werkelijke kosten: bewaar het bewijs (ticket/factuur).', 'eme-vzw-helper' ); ?></span>
    </div>
</div>
<p class="description"><?php esc_html_e( 'Forfait: dag-/jaarplafond. Kilometervergoeding: km × tarief (max = instelling auto/fiets), met jaarmax = 2000 × auto-tarief (samen met openbaar vervoer). Openbaar vervoer/werkelijke kosten: bedrag volgens bewijs, geen forfaitplafond.', 'eme-vzw-helper' ); ?></p>
<p><button type="submit" class="button button-primary submit-btn"><?php esc_html_e( 'Opslaan', 'eme-vzw-helper' ); ?></button></p>
</form>
</div>

<!-- Import -->
<?php if ( ! empty( $cfg->vol_task_categories ) ): ?>
<div class="vzw-form-box">
<h2><?php esc_html_e( 'Taakinschrijvingen importeren', 'eme-vzw-helper' ); ?></h2>
<p class="description"><?php esc_html_e( 'Haalt ingeschreven personen van afgelopen taken (events in de gekozen categorieën) op als voorstel. Reeds geïmporteerde of genegeerde inschrijvingen worden niet opnieuw voorgesteld.', 'eme-vzw-helper' ); ?></p>
<label><?php esc_html_e( 'Vanaf', 'eme-vzw-helper' ); ?> <input type="date" id="vzw-vol-import-from" value="<?php echo esc_attr( $year . '-01-01' ); ?>"></label>
<button type="button" class="button vzw-vol-import"><?php esc_html_e( 'Importeer', 'eme-vzw-helper' ); ?></button>
</div>
<?php endif; ?>
</div>

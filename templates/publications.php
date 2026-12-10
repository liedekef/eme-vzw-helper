<?php
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
defined( 'ABSPATH' ) || exit;
$edit_id      = isset( $_GET['edit'] ) ? (int) $_GET['edit'] : 0;
$pub          = $edit_id ? EMEVzw\Publications::get( $edit_id ) : null;
$board_changes= $edit_id ? EMEVzw\Publications::get_board_changes( $edit_id ) : [];
$all_pubs     = EMEVzw\Publications::get_all();
$all_members  = EMEVzw\Config::get_all_board_members();
$board_members_active   = array_filter( $all_members, fn( $m ) => (int) $m->is_active === 1 );
$board_members_inactive = array_filter( $all_members, fn( $m ) => (int) $m->is_active === 0 );

$status_labels = [
    'draft'     => __( 'Concept', 'eme-vzw-helper' ),
    'submitted' => __( 'Neergelegd', 'eme-vzw-helper' ),
    'published' => __( 'Gepubliceerd', 'eme-vzw-helper' ),
];
?>
<div class="wrap vzw-wrap">
    <h1><?php esc_html_e( 'Wettelijke Publicaties', 'eme-vzw-helper' ); ?>
    <button type="button" class="button vzw-howto-send" data-pub-id="" title="<?php esc_attr_e( 'Hoe een neerlegging doen bij de griffie (algemeen)?', 'eme-vzw-helper' ); ?>">ℹ️ Hoe een neerlegging doen bij de griffie (algemeen)?</button>
    </h1>
    <p style="color:#646970">
        <?php esc_html_e( 'Hier kan je Formulieren I & II en verklaring op eer bestuursverbod aanmaken voor neerlegging bij de griffie.', 'eme-vzw-helper' ); ?>
        <br>➡️
        <?php esc_html_e( 'Tip: maak elk jaar een publicatie aan, zelfs indien er geen wijzigingen zijn. De tips hier zijn telkens van belang bij neerleggen bij de griffie, zelfs indien het enkel om een simpele jaarrekening gaat.', 'eme-vzw-helper' ); ?>
    </p>

    <div class="vzw-form-box">
        <h2><?php echo $pub ? esc_html__( 'Publicatie bewerken', 'eme-vzw-helper' ) : esc_html__( 'Nieuwe publicatie aanmaken', 'eme-vzw-helper' ); ?></h2>
        <form id="vzw-pub-form">
            <input type="hidden" name="pub_id" value="<?php echo $pub ? (int) $pub->id : ''; ?>">

            <div class="vzw-row">
                <div class="vzw-field">
                    <label for="av_date"><?php esc_html_e( 'Datum Algemene Vergadering', 'eme-vzw-helper' ); ?> *</label>
                    <input type="date" id="av_date" name="av_date" required value="<?php echo esc_attr( $pub->av_date ?? '' ); ?>">
                </div>
                <div class="vzw-field">
                    <label for="av_location"><?php esc_html_e( 'Locatie AV', 'eme-vzw-helper' ); ?></label>
                    <input type="text" id="av_location" name="av_location" value="<?php echo esc_attr( $pub->av_location ?? '' ); ?>" placeholder="bv. Zetel vereniging, Gemeentehuis, ...">
                </div>
                <div class="vzw-field">
                    <label for="pub_status"><?php esc_html_e( 'Status', 'eme-vzw-helper' ); ?></label>
                    <select id="pub_status" name="pub_status">
                        <?php foreach ( $status_labels as $v => $l ): ?>
                        <option value="<?php echo esc_attr( $v ); ?>" <?php echo selected( $pub->status ?? 'draft', $v, false ); ?>><?php echo esc_html( $l ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="vzw-row">
                <div class="vzw-field">
                    <label for="submitted_date"><?php esc_html_e( 'Neergelegd op', 'eme-vzw-helper' ); ?></label>
                    <input type="date" id="submitted_date" name="submitted_date" value="<?php echo esc_attr( $pub->submitted_date ?? '' ); ?>">
                </div>
                <div class="vzw-field">
                    <label for="published_date"><?php esc_html_e( 'Gepubliceerd in Belgisch Staatsblad op', 'eme-vzw-helper' ); ?></label>
                    <input type="date" id="published_date" name="published_date" value="<?php echo esc_attr( $pub->published_date ?? '' ); ?>">
                </div>
            </div>

            <div class="vzw-row">
                <div class="vzw-field">
                    <label for="bs_payment_date"><?php esc_html_e( 'Belgisch Staatsblad betaaldatum', 'eme-vzw-helper' ); ?></label>
                    <input type="date" id="bs_payment_date" name="bs_payment_date" value="<?php echo esc_attr( $pub->bs_payment_date ?? '' ); ?>">
                </div>
                <div class="vzw-field">
                    <label for="bs_payment_amount"><?php esc_html_e( 'Belgisch Staatsblad bedrag betaald (€)', 'eme-vzw-helper' ); ?></label>
                    <input type="number" id="bs_payment_amount" name="bs_payment_amount" step="0.01" min="0" value="<?php echo esc_attr( $pub->bs_payment_amount ?? '' ); ?>">
                </div>
                <div class="vzw-field">
                    <label for="bs_payment_ref"><?php esc_html_e( 'Belgisch Staatsblad betalingsreferentie', 'eme-vzw-helper' ); ?></label>
                    <input type="text" id="bs_payment_ref" name="bs_payment_ref" value="<?php echo esc_attr( $pub->bs_payment_ref ?? '' ); ?>">
                </div>
            </div>

            <div class="vzw-field" style="margin-bottom:12px">
                <label for="notes"><?php esc_html_e( 'Notities', 'eme-vzw-helper' ); ?></label>
                <textarea id="notes" name="notes"><?php echo esc_textarea( $pub->notes ?? '' ); ?></textarea>
            </div>

            <!-- BESTUURSWIJZIGINGEN -->
            <div class="vzw-optional-section">
            <h3><?php esc_html_e( 'Bestuurswijzigingen (benoeming/ontslag)', 'eme-vzw-helper' ); ?> <span class="vzw-badge-optional"><?php esc_html_e( 'Optioneel', 'eme-vzw-helper' ); ?></span></h3>
            <p class="description">
                <?php
                printf(
                    wp_kses(
                        /* translators: %s: URL of the Bestuur submenu */
                        __( 'Duid aan welke bestuurders zijn benoemd/ontslagen. Pas eerst het bestuur aan in het submenu <a href="%s">Bestuur</a>.', 'eme-vzw-helper' ),
                        [ 'a' => [ 'href' => [] ] ]
                    ),
                    esc_url( admin_url( 'admin.php?page=emevzwhelper-board' ) )
                );
                ?>
            </p>
            <div id="vzw-board-changes-list">
                <?php foreach ( $board_changes as $bc ): ?>
                <div class="vzw-board-change-row vzw-row" style="background:#f9f9f9;padding:8px;border-radius:4px;margin-bottom:6px">
                <div class="vzw-field">
                    <label><?php esc_html_e( 'Bestuurder', 'eme-vzw-helper' ); ?><select class="bc-board-id">
                            <optgroup label="<?php esc_attr_e( 'Actief', 'eme-vzw-helper' ); ?>">
                            <?php foreach ( $board_members_active as $m ): ?>
                            <option value="<?php echo (int) $m->id; ?>" <?php echo selected( $m->id, $bc->board_id ?? 0, false ); ?>>
                                <?php echo esc_html( $m->last_name . ' ' . $m->first_name . ( $m->function_title ? ' (' . $m->function_title . ')' : ( $m->legal_capacity ? ' (' . $m->legal_capacity . ')' : '' ) ) ); ?>
                            </option>
                            <?php endforeach; ?>
                            </optgroup>
                            <?php if ( $board_members_inactive ): ?>
                            <optgroup label="<?php esc_attr_e( 'Inactief', 'eme-vzw-helper' ); ?>" data-inactive="1">
                            <?php foreach ( $board_members_inactive as $m ): ?>
                            <option value="<?php echo (int) $m->id; ?>" <?php echo selected( $m->id, $bc->board_id ?? 0, false ); ?>>
                                <?php echo esc_html( $m->last_name . ' ' . $m->first_name . ( $m->function_title ? ' (' . $m->function_title . ')' : ( $m->legal_capacity ? ' (' . $m->legal_capacity . ')' : '' ) ) ); ?>
                            </option>
                            <?php endforeach; ?>
                            </optgroup>
                            <?php endif; ?>
                        </select></label>
                </div>
                <div class="vzw-field" style="max-width:100px">
                    <label><?php esc_html_e( 'Type', 'eme-vzw-helper' ); ?><select class="bc-change-type">
                            <option value="B" <?php echo selected( $bc->change_type ?? 'B', 'B', false ); ?>>Benoeming</option>
                            <option value="E" <?php echo selected( $bc->change_type ?? '', 'E', false ); ?>>Ontslag</option>
                        </select></label>
                </div>
                <div class="vzw-field" style="max-width:160px">
                    <label><?php esc_html_e( 'Datum ingang', 'eme-vzw-helper' ); ?><input type="date" class="bc-effective-date" value="<?php echo esc_attr( $bc->effective_date ?? '' ); ?>"></label>
                </div>
                    <div style="padding-top:22px"><button type="button" class="button button-small vzw-remove-row">✕</button></div>
                </div>
                <?php endforeach; ?>
            </div>

            <div id="vzw-board-change-template" class="vzw-board-change-row vzw-row" style="background:#f9f9f9;padding:8px;border-radius:4px;margin-bottom:6px;display:none">
                <div class="vzw-field">
                    <label><?php esc_html_e( 'Bestuurder', 'eme-vzw-helper' ); ?><select class="bc-board-id">
                        <option value="" disabled selected hidden><?php esc_html_e( 'Kies een bestuurder…', 'eme-vzw-helper' ); ?></option>
                        <optgroup label="<?php esc_attr_e( 'Actief', 'eme-vzw-helper' ); ?>">
                        <?php foreach ( $board_members_active as $m ): ?>
                        <option value="<?php echo (int) $m->id; ?>"><?php echo esc_html( $m->last_name . ' ' . $m->first_name . ( $m->function_title ? ' (' . $m->function_title . ')' : ( $m->legal_capacity ? ' (' . $m->legal_capacity . ')' : '' ) ) ); ?></option>
                        <?php endforeach; ?>
                        </optgroup>
                        <?php if ( $board_members_inactive ): ?>
                        <optgroup label="<?php esc_attr_e( 'Inactief', 'eme-vzw-helper' ); ?>" data-inactive="1">
                        <?php foreach ( $board_members_inactive as $m ): ?>
                        <option value="<?php echo (int) $m->id; ?>"><?php echo esc_html( $m->last_name . ' ' . $m->first_name . ( $m->function_title ? ' (' . $m->function_title . ')' : ( $m->legal_capacity ? ' (' . $m->legal_capacity . ')' : '' ) ) ); ?></option>
                        <?php endforeach; ?>
                        </optgroup>
                        <?php endif; ?>
                    </select></label>
                </div>
                <div class="vzw-field" style="max-width:100px">
                    <label><?php esc_html_e( 'Type', 'eme-vzw-helper' ); ?><select class="bc-change-type">
                        <option value="B">Benoeming</option><option value="E">Ontslag</option>
                    </select></label>
                </div>
                <div class="vzw-field" style="max-width:160px">
                    <label><?php esc_html_e( 'Datum ingang', 'eme-vzw-helper' ); ?><input type="date" class="bc-effective-date"></label>
                </div>
                <div style="padding-top:22px"><button type="button" class="button button-small vzw-remove-row">✕</button></div>
            </div>
            <button type="button" id="btn-add-board-change" class="button">+ Bestuurswijziging toevoegen</button>
            </div>

            <!-- STATUTENWIJZIGINGEN (ENKEL VELD) -->
            <div class="vzw-optional-section">
            <h3><?php esc_html_e( 'Statutenwijzigingen', 'eme-vzw-helper' ); ?> <span class="vzw-badge-optional"><?php esc_html_e( 'Optioneel', 'eme-vzw-helper' ); ?></span></h3>
            <p class="description"><?php esc_html_e( 'Vul hier de volledige statuten in (niet enkel de wijzigingen) die mee in het Staatsblad zullen verschijnen (laat leeg indien geen wijziging). Geef apart ook nog de statuten mee als document bij de neerlegging, ter onderbouwing van de beslissing van de AV.', 'eme-vzw-helper' ); ?></p>
            <textarea name="statute_text" rows="8" style="width:100%;font-family:monospace"><?php echo esc_textarea( $pub->statute_text ?? '' ); ?></textarea>
            </div>

            <p style="margin-top:16px">
                <button type="submit" class="button button-primary submit-btn"><?php esc_html_e( 'Opslaan', 'eme-vzw-helper' ); ?></button>
                <?php if ( $pub ): ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=emevzwhelper-publications' ) ); ?>" class="button"><?php esc_html_e( 'Annuleer', 'eme-vzw-helper' ); ?></a>
                <?php endif; ?>
            </p>
        </form>

        <!-- DOC BUTTONS -->
        <div id="vzw-doc-buttons" style="<?php echo $pub ? '' : 'display:none'; ?>;margin-top:16px;padding-top:16px;border-top:1px solid #f0f0f1">
            <h3 style="margin:0 0 10px"><?php esc_html_e( 'Documenten genereren', 'eme-vzw-helper' ); ?></h3>
            <div class="doc-btns" style="display:flex;gap:8px;flex-wrap:wrap">
                <?php if ($pub && ($board_changes || !empty($pub->statute_text))): ?>
                <button type="button" class="button vzw-gen-doc" data-pub-id="<?php echo $pub ? (int) $pub->id : ''; ?>">📄 Maak Formulieren I & II aan</button>
                <?php endif; ?>
                <?php if ($pub && $board_changes): ?>
                <button type="button" class="button vzw-gen-bestuursverbod" data-pub-id="<?php echo $pub ? (int) $pub->id : ''; ?>">📋 Verklaring op eer bestuursverbod</button>
                <?php endif; ?>
                <?php if ($pub): ?>
                <button type="button" class="button vzw-howto-send" data-pub-id="<?php echo $pub ? (int) $pub->id : ''; ?>" title="<?php esc_attr_e( 'Hoe deze publicatie neerleggen bij de griffie?', 'eme-vzw-helper' ); ?>">ℹ️ Hoe deze publicatie neerleggen?</button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TABEL MET ALLE PUBLICATIES -->
    <?php if ( $all_pubs ): ?>
    <h2 style="margin-top:28px"><?php esc_html_e( 'Alle publicaties', 'eme-vzw-helper' ); ?></h2>
    <table class="vzw-pub-table">
        <thead><tr>
            <th>#</th><th><?php esc_html_e( 'Datum AV', 'eme-vzw-helper' ); ?></th><th><?php esc_html_e( 'Status', 'eme-vzw-helper' ); ?></th><th><?php esc_html_e( 'Acties', 'eme-vzw-helper' ); ?></th><th>Hulp</th>
        </tr></thead>
        <tbody>
	<?php foreach ( $all_pubs as $p ):
		$board_changes= EMEVzw\Publications::get_board_changes( $p->id );
		$statute_changes = !empty($p->statute_text);
	?>
            <tr>
                <td><?php echo (int) $p->id; ?></td>
                <td><?php echo esc_html( date_i18n( 'd/m/Y', strtotime( $p->av_date ) ) ); ?></td>
                <td><span class="status-badge status-<?php echo esc_attr( $p->status ); ?>"><?php echo esc_html( $status_labels[ $p->status ] ?? $p->status ); ?></span></td>
                <td>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=emevzwhelper-publications&edit=' . $p->id ) ); ?>" class="button button-small">Bewerk</a>
		    <?php if ($board_changes || $statute_changes): ?>
                    <button type="button" class="button button-small vzw-gen-doc" data-pub-id="<?php echo (int) $p->id; ?>">📄 Maak Formulieren I & II aan</button>
               	    <?php endif; ?>
		    <?php if ($board_changes): ?>
                    <button type="button" class="button button-small vzw-gen-bestuursverbod" data-pub-id="<?php echo $p ? (int) $p->id : ''; ?>">📋 Verklaring op eer bestuursverbod</button>
               	    <?php endif; ?>
                    <button type="button" class="button button-small vzw-delete-pub" data-id="<?php echo (int) $p->id; ?>">✕</button>
                </td>
                <td>
                    <button type="button" class="button button-small vzw-howto-send" data-pub-id="<?php echo (int) $p->id; ?>" title="<?php esc_attr_e( 'Hoe deze publicatie neerleggen bij de griffie?', 'eme-vzw-helper' ); ?>">ℹ️ Hoe deze publicatie neerleggen?</button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

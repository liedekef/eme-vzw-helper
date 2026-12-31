<?php
defined( 'ABSPATH' ) || exit;

use EMEVzw\Statuten;
use EMEVzw\Capabilities;

$can  = Capabilities::can_manage( 'statuten' );
$v    = Statuten::get( absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
$def  = Statuten::definition();
$tab  = sanitize_key( $_GET['chapter'] ?? array_key_first( $def ) ); // phpcs:ignore WordPress.Security.NonceVerification
$base = admin_url( 'admin.php?page=emevzwhelper-statuten' );

$open = function ( string $do, int $id = 0 ) {
    $form_id = $do === 'save' ? ' id="vzw-statuten-form"' : '';
    echo '<form' . $form_id . ' method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
    wp_nonce_field( 'emevzw_statuten' );
    echo '<input type="hidden" name="action" value="emevzw_statuten"><input type="hidden" name="do" value="' . esc_attr( $do ) . '"><input type="hidden" name="id" value="' . (int) $id . '">';
};
?>
<div class="wrap">
<h1><?php esc_html_e( 'Statutenbouwer', 'eme-vzw-helper' ); ?></h1>

<?php if ( ! $v ) : ?>
    <?php if ( $can ) : $open( 'new' ); ?>
        <p><input type="text" name="name" placeholder="Naam van de statuten" class="regular-text">
        <button class="button button-primary">Nieuwe statuten</button></p></form>
    <?php endif; ?>
    <table class="widefat striped">
        <thead><tr><th>Naam van de statuten</th><th>Status</th><th>Gewijzigd</th><th></th></tr></thead>
        <tbody>
        <?php foreach ( Statuten::all() as $row ) : ?>
            <tr>
                <td><a href="<?php echo esc_url( $base . '&id=' . $row->id ); ?>"><?php echo esc_html( $row->name ); ?></a></td>
                <td><?php echo $row->status === 'approved' ? 'Goedgekeurd' : 'Ontwerp'; ?></td>
                <td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $row->updated_at ) ); ?></td>
                <td>
                    <button type="button" class="button button-small vzw-statuten-pdf" data-id="<?php echo (int) $row->id; ?>" data-filename="<?php echo esc_attr( sanitize_file_name( $row->name ) ); ?>">PDF</button>
                    <?php if ( $can ) :
                    $open( 'copy', $row->id ); ?><button class="button button-small">Kopieer</button></form>
                    <?php $open( 'delete', $row->id ); ?>
                        <button type="button" class="button button-small vzw-delete-statuten">Verwijder</button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

<?php elseif ( $v->status === 'approved' ) : ?>
    <p><a href="<?php echo esc_url( $base ); ?>">&larr; Alle statuten</a> | Goedgekeurd, alleen-lezen. Kopieer deze statuten om ze te wijzigen.
        <button type="button" class="button button-small vzw-statuten-pdf" data-id="<?php echo (int) $v->id; ?>" data-filename="<?php echo esc_attr( sanitize_file_name( $v->name ) ); ?>">PDF</button></p>
    <div class="card" style="max-width:none;white-space:pre-wrap"><?php echo esc_html( Statuten::full_text( $v ) ); ?></div>
    <p>
    <button type="button" class="button vzw-statuten-pdf" data-id="<?php echo (int) $v->id; ?>" data-filename="<?php echo esc_attr( sanitize_file_name( $v->name ) ); ?>">PDF</button>
    </p>

<?php else :
    $all     = Statuten::build( $v );
    $answers = Statuten::answers( $v->answers );
    $list    = $all[ $tab ] ?? [];
    $items   = array_column( $list, null, 'key' );
    $matches = function ( array $field ) use ( $answers ): bool {
        if ( empty( $field['show_if'] ) ) return true;
        foreach ( $field['show_if'] as $key => $rule ) {
            $val = (string) ( $answers[ $key ] ?? '' );
            if ( is_array( $rule ) ) {
                $op  = $rule[0] ?? 'eq';
                $rhs = $rule[1] ?? '';
                if ( $op === 'gt' && ! ( (float) $val > (float) $rhs ) ) return false;
                if ( $op === 'gte' && ! ( (float) $val >= (float) $rhs ) ) return false;
                if ( $op === 'ne' && $val === (string) $rhs ) return false;
                if ( $op === 'notempty' && trim( $val ) === '' ) return false;
                if ( $op === 'in' && ! in_array( $val, array_map( 'strval', (array) $rhs ), true ) ) return false;
            } elseif ( $val !== (string) $rule ) {
                return false;
            }
        }
        return true;
    };
    ?>
    <p><a href="<?php echo esc_url( $base ); ?>">&larr; Alle statuten</a></p>
    <?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
        <div class="notice notice-success"><p>Opgeslagen.</p></div>
    <?php endif; ?>
    <h2 class="nav-tab-wrapper">
    <?php foreach ( $def + [ 'preview' => [ 'title' => 'Voorbeeld' ] ] as $key => $c ) :
        $hidden = $key === 'toegetreden' && ( $answers['associates'] ?? 'no' ) !== 'yes';
        ?>
        <a class="nav-tab <?php echo $key === $tab ? 'nav-tab-active' : ''; ?>" data-chapter="<?php echo esc_attr( $key ); ?>" href="<?php echo esc_url( $base . '&id=' . $v->id . '&chapter=' . $key ); ?>" <?php echo $hidden ? 'hidden' : ''; ?>><?php echo esc_html( $c['title'] ); ?></a>
    <?php endforeach; ?>
    </h2>

    <?php if ( ! isset( $def[ $tab ] ) ) : ?>
        <div class="card" style="max-width:none;white-space:pre-wrap"><?php echo esc_html( Statuten::full_text( $v ) ); ?></div>
        <p>
        <?php if ( $can ) : $open( 'approve', $v->id ); ?>
            <label><input type="checkbox" required> Goedgekeurd door de algemene vergadering (daarna niet meer wijzigbaar)</label>
            <button class="button">Vastleggen</button></form>
        <?php endif; ?>
            <button type="button" class="button vzw-statuten-pdf" data-id="<?php echo (int) $v->id; ?>" data-filename="<?php echo esc_attr( sanitize_file_name( $v->name ) ); ?>">PDF</button>
        </p>

    <?php else : $open( 'save', $v->id ); ?>
        <fieldset <?php disabled( ! $can ); ?>>
        <input type="hidden" name="chapter" value="<?php echo esc_attr( $tab ); ?>">
        <input type="hidden" name="redirect_chapter" value="">
        <?php if ( $tab === 'toegetreden' && $answers['associates'] !== 'yes' ) : ?>
            <div class="notice notice-info inline"><p>Deze vzw heeft nu geen toegetreden leden. Kies bij "Leden" voor toegetreden leden en sla op om deze artikels op te nemen.</p></div>
        <?php endif; ?>
        <p><label>Naam van de statuten <input type="text" name="name" value="<?php echo esc_attr( $v->name ); ?>" class="regular-text"></label></p>

        <?php foreach ( $def[ $tab ]['questions'] as $qi => $q ) :
            $help_id = 'vzw-statuten-help-' . $tab . '-' . (int) $qi;
            ?>
            <div class="card" style="max-width:none">
                <h2><?php echo esc_html( $q['q'] ); ?>
                <?php if ( ! empty( $q['help'] ) ) : ?>
                    <button type="button" class="eme-help-btn" aria-label="<?php echo esc_attr( 'Help: ' . $q['q'] ); ?>" aria-haspopup="dialog" command="show-modal" commandfor="<?php echo esc_attr( $help_id ); ?>" data-eme-help-target="<?php echo esc_attr( $help_id ); ?>">?</button>
                <?php endif; ?>
                </h2>
                <?php if ( ! empty( $q['help'] ) ) : ?>
                    <dialog id="<?php echo esc_attr( $help_id ); ?>" class="eme-help-dialog" aria-labelledby="<?php echo esc_attr( $help_id . '-title' ); ?>">
                        <h4 id="<?php echo esc_attr( $help_id . '-title' ); ?>"><?php echo esc_html( $q['help']['title'] ?? $q['q'] ); ?></h4>
                        <?php foreach ( (array) ( $q['help']['paragraphs'] ?? [] ) as $hp ) : ?>
                            <p><?php echo wp_kses_post( $hp ); ?></p>
                        <?php endforeach; ?>
                        <div class="dialog-footer"><button type="button" command="close" commandfor="<?php echo esc_attr( $help_id ); ?>" data-eme-help-close><?php esc_html_e( 'Sluiten', 'eme-vzw-helper' ); ?></button></div>
                    </dialog>
                <?php endif; ?>
                <?php foreach ( $q['fields'] as $key => $f ) : $n = "a[$key]"; $val = $answers[ $key ]; $visible = $matches( $f ); ?>
                    <p<?php echo ! empty( $f['show_if'] ) ? ' data-show-if="' . esc_attr( wp_json_encode( $f['show_if'] ) ) . '"' : ''; ?><?php echo $visible ? '' : ' hidden style="display:none"'; ?>><label><strong><?php echo esc_html( $f['label'] ); ?></strong><br>
                    <?php if ( $f['type'] === 'textarea' ) : ?>
                        <textarea name="<?php echo esc_attr( $n ); ?>" rows="4" class="large-text" placeholder="<?php echo esc_attr( $f['placeholder'] ?? '' ); ?>"><?php echo esc_textarea( $val ); ?></textarea>
                    <?php elseif ( $f['type'] === 'select' ) : ?>
                        <select name="<?php echo esc_attr( $n ); ?>">
                        <?php foreach ( $f['options'] as $o => $label ) : ?>
                            <option value="<?php echo esc_attr( $o ); ?>" <?php selected( $val, $o ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                        </select>
                    <?php else : ?>
                        <input type="<?php echo esc_attr( $f['type'] ); ?>" name="<?php echo esc_attr( $n ); ?>" value="<?php echo esc_attr( $val ); ?>" placeholder="<?php echo esc_attr( $f['placeholder'] ?? '' ); ?>"
                            <?php echo isset( $f['min'] ) ? 'min="' . (int) $f['min'] . '"' : 'class="regular-text"'; ?>>
                    <?php endif; ?>
                    </label>
                    <?php if ( ! empty( $f['example'] ) && in_array( $f['type'], [ 'text', 'textarea' ], true ) ) : ?>
                        <button type="button" class="button button-small vzw-use-example" data-target="<?php echo esc_attr( $n ); ?>" data-example="<?php echo esc_attr( wp_json_encode( $f['example'] ) ); ?>"><?php esc_html_e( 'Voorbeeld invullen', 'eme-vzw-helper' ); ?></button>
                    <?php endif; ?>
                    </p>
                <?php endforeach; ?>

                <?php foreach ( $q['articles'] as $key => $art ) :
                    $it     = $items[ $key ] ?? null;
                    $own    = isset( $v->overrides[ $key ] );
                    $stale  = $it && $it['stale'];
                    $text   = $it['shown'] ?? '';
                    $hash   = $own ? $v->overrides[ $key ]['base'] : md5( $it['generated'] ?? '' );
                    $shown_hash = md5( $it['generated_shown'] ?? '' );
                    $wvv    = Statuten::WVV_LINKS[ $key ] ?? '';
                    ?>
                    <details class="vzw-article" data-key="<?php echo esc_attr( $key ); ?>" data-title="<?php echo esc_attr( $art['title'] ); ?>" <?php echo $stale ? 'open' : ''; ?>>
                        <summary><?php echo esc_html( ( $it ? 'Artikel ' . $it['nr'] . '. ' : '' ) . $art['title'] . ( $it ? '' : ' (niet opgenomen)' ) ); ?><?php echo $own ? ' <em>(aangepast)</em>' : ''; ?></summary>
                        <?php if ( $wvv ) : ?>
                            <p class="description"><a href="<?php echo esc_url( 'https://fiscosearch.be/collecties/wetboek-vennootschappen-verenigingen/artikel-' . $wvv ); ?>" target="_blank" rel="noopener noreferrer">WVV art. <?php echo esc_html( str_replace( '-', ':', $wvv ) ); ?> (Fiscosearch)</a></p>
                        <?php endif; ?>
                        <p class="vzw-inactive description" <?php echo $it ? 'hidden' : ''; ?>>Met de huidige antwoorden komt dit artikel niet in de statuten.</p>
                        <div class="vzw-stale notice notice-warning inline" <?php echo $stale ? '' : 'hidden'; ?>>
                            <p>De standaardtekst is gewijzigd sinds je deze tekst aanpaste. Vergelijk hieronder.</p>
                            <p><label><input type="checkbox" name="reviewed[<?php echo esc_attr( $key ); ?>]" value="1"> Nagekeken, mijn tekst behouden (verbergt deze melding na opslaan)</label></p>
                        </div>
                        <input type="hidden" class="vzw-base" name="base[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $hash ); ?>" <?php disabled( ! $it ); ?>>
                        <input type="hidden" class="vzw-shown-base" name="shown_base[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $shown_hash ); ?>" <?php disabled( ! $it ); ?>>
                        <textarea class="vzw-text large-text" name="text[<?php echo esc_attr( $key ); ?>]" rows="7" <?php disabled( ! $it ); ?>><?php echo esc_textarea( $text ); ?></textarea>
                        <p class="description" <?php echo ( $own && $it ) ? '' : 'hidden'; ?>>Maak leeg en bewaar om terug te keren naar de standaardtekst.</p>
                        <div class="vzw-standard" <?php echo ( $own && $it ) ? '' : 'hidden'; ?>>
                            <p><strong>Standaardtekst</strong></p>
                            <p class="vzw-generated description" style="white-space:pre-wrap"><?php echo esc_html( $it['generated_shown'] ?? '' ); ?></p>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <?php if ( empty( $def[ $tab ]['settings_only'] ) ) : ?>
        <div class="card" style="max-width:none">
            <h2>Eigen artikels</h2>
            <?php
            $custom   = array_values( array_filter( $v->custom, fn( $c ) => $c['chapter'] === $tab ) );
            $custom[] = [ 'id' => '', 'after' => '', 'title' => '', 'text' => '' ];
            foreach ( $custom as $i => $c ) : $p = "custom[$i]"; $is_new = $c['id'] === ''; ?>
                <fieldset class="vzw-custom-article" style="border:1px solid #c3c4c7;padding:0 12px 12px;margin-bottom:12px">
                <legend style="padding:0 4px"><?php echo $is_new ? esc_html__( 'Nieuw artikel', 'eme-vzw-helper' ) : esc_html( $c['title'] ); ?></legend>
                <input type="hidden" name="<?php echo esc_attr( $p ); ?>[id]" value="<?php echo esc_attr( $c['id'] ); ?>">
                <p><input type="text" name="<?php echo esc_attr( $p ); ?>[title]" value="<?php echo esc_attr( $c['title'] ); ?>" placeholder="Titel" class="regular-text">
                <select name="<?php echo esc_attr( $p ); ?>[after]">
                    <option value="">Einde van het hoofdstuk</option>
                    <?php foreach ( $list as $it ) : if ( $it['custom'] ) continue; ?>
                        <option value="<?php echo esc_attr( $it['key'] ); ?>" <?php selected( $c['after'], $it['key'] ); ?>>Na: <?php echo esc_html( $it['title'] ); ?></option>
                    <?php endforeach; ?>
                </select></p>
                <textarea name="<?php echo esc_attr( $p ); ?>[text]" rows="4" class="large-text" placeholder="Tekst"><?php echo esc_textarea( $c['text'] ); ?></textarea>
                <?php if ( ! $is_new ) : ?>
                    <p><button type="button" class="button button-link-delete vzw-remove-article"><?php esc_html_e( 'Verwijder dit artikel', 'eme-vzw-helper' ); ?></button></p>
                <?php endif; ?>
                </fieldset>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <p><button class="button button-primary">Opslaan</button></p>
        </fieldset>
        </form>
    <?php endif; ?>
<?php endif; ?>
</div>

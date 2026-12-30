<?php
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
/**
 * PDF template: statuten
 * Variabelen: $text (volledige statuentekst), $v (statuten-record)
 * Gerenderd via dompdf (PdfGenerator) of als HTML-fallback.
 */
defined( 'ABSPATH' ) || exit;

$vzw_name   = $config->vzw_name ?? '';
$vzw_form   = $config->vzw_legal_short_form ?? 'VZW';
$vzw_number = $config->vzw_number ?? '';
$street     = trim( ( $config->street ?? '' ) . ' ' . ( $config->house_number ?? '' ) );
if (!empty($config->house_bus)) {
    $street .= ' bus ' . $config->house_bus;
}
$postal     = trim( ( $config->postal_code ?? '' ) . ' ' . ( $config->city ?? '' ) );
$website    = $config->website ?? '';
$email      = $config->email ?? '';
$court      = $config->court ?? '';

$lines = explode( "\n", str_replace( [ "\r\n", "\r" ], "\n", (string) $text ) );
$body  = '';
$buf   = [];
$flush = static function () use ( &$buf, &$body ) {
    if ( ! $buf ) return;
    $body .= '<p>' . nl2br( esc_html( implode( "\n", $buf ) ), false ) . '</p>';
    $buf = [];
};

foreach ( $lines as $line ) {
    $t = trim( $line );
    if ( $t === '' ) {
        $flush();
        continue;
    }
    if ( mb_strtoupper( $t ) === 'STATUTEN' && $body === '' && ! $buf ) {
        continue;
    }
    if ( preg_match( '/^[IVX]+\.\s+(.+)$/u', $t, $m ) ) {
        $flush();
        $body .= '<h2>' . esc_html( $m[1] ) . '</h2>';
        continue;
    }
    if ( preg_match( '/^Artikel\s+\d+\.\s+.+$/u', $t ) ) {
        $flush();
        $body .= '<h3>' . esc_html( $t ) . '</h3>';
        continue;
    }
    if ( str_starts_with( $t, '• ' ) ) {
        $flush();
        $body .= '<p class="bullet">' . esc_html( $t ) . '</p>';
        continue;
    }
    $buf[] = rtrim( $line );
}
$flush();
?>
<style>
  @page { margin: 20mm 18mm; }
  body { font-family: Helvetica, Arial, sans-serif; font-size: 10pt; line-height: 1.45; color: #000; }
  .entity-header { text-align: center; margin-bottom: 14pt; }
  .entity-name { text-align: center; font-size: 12pt; font-weight: bold; }
  .entity-address { text-align: center; font-size: 9pt; color: #333; }
  h1 { font-size: 16pt; text-align: center; margin: 0 0 16pt; letter-spacing: 1pt; }
  h2 { font-size: 11pt; margin: 16pt 0 6pt; padding-bottom: 2pt; border-bottom: 1px solid #999; }
  h3 { font-size: 10pt; margin: 10pt 0 3pt; }
  p { margin: 0 0 6pt; text-align: justify; }
  p.bullet { margin: 0 0 3pt 14pt; }
</style>

<div class="entity-header">
    <!-- HOOFDING -->
    <h1 class="entity-name"><?php echo esc_html( $vzw_name . ' ' . $vzw_form ); ?></h1>
    <p class="entity-address">
        <?php echo esc_html( $street ); ?>, <?php echo esc_html( $postal ); ?><br>
        Ondernemingsnr. <?php echo esc_html( $vzw_number ); ?>
    </p>
    <p class="entity-address">
        <?php echo esc_html( implode( ' | ', array_filter( [ $website, $email ] ) ) ); ?><br>
        <?php echo esc_html( $court ); ?>
    </p>
</div>

<h1><?php echo esc_html__( 'Statuten', 'eme-vzw-helper' ); ?></h1>
<?php echo $body; ?>

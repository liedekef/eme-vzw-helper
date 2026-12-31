<?php
// phpcs:ignoreFile WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
/**
 * PDF template: statuten
 * Variabelen: $structure (statuten-structuur), $config (instellingen)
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

$body       = '';
$paragraph  = static fn( array $lines ): string => '<p>' . nl2br( esc_html( implode( "\n", $lines ) ), false ) . '</p>';
$render_text = static function ( string $text ) use ( $paragraph ): string {
    $html = '';
    $buf  = [];
    $lines = explode( "\n", str_replace( [ "\r\n", "\r" ], "\n", $text ) );
    foreach ( $lines as $line ) {
        $t = trim( $line );
        if ( $t === '' || str_starts_with( $t, '• ' ) ) {
            if ( $buf ) {
                $html .= $paragraph( $buf );
                $buf = [];
            }
            if ( $t !== '' ) {
                $html .= '<p class="bullet">' . esc_html( $t ) . '</p>';
            }
            continue;
        }
        $buf[] = rtrim( $line );
    }
    if ( $buf ) {
        $html .= $paragraph( $buf );
    }
    return $html;
};

foreach ( $structure as $chapter ) {
    $body .= '<h2>' . esc_html( $chapter['nr'] . '. ' . mb_strtoupper( $chapter['title'] ) ) . '</h2>';
    foreach ( $chapter['articles'] as $article ) {
        $body .= '<h3>' . esc_html( 'Artikel ' . $article['nr'] . '. ' . $article['title'] ) . '</h3>';
        $body .= $render_text( (string) $article['text'] );
    }
}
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

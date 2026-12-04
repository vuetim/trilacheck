<?php
/**
 * Crawlable shortcuts to existing comparison pages and supported filters.
 *
 * @package Trilacheck
 */
defined( 'ABSPATH' ) || exit;

$tc_shortcuts_sim = isset( $args['mode'] ) && 'sim' === $args['mode'];
$tc_shortcuts = $tc_shortcuts_sim
	? array(
		array( '5 GB', 'Für Wenignutzer', 'Handytarife ab 5 GB vergleichen', home_url( '/handytarife-5gb/' ) . '#tarifvergleich' ),
		array( '15 GB', 'Für den Alltag', 'Handytarife ab 15 GB vergleichen', home_url( '/handytarife-15gb/' ) . '#tarifvergleich' ),
		array( '50 GB', 'Für Vielnutzer', 'Handytarife ab 50 GB vergleichen', home_url( '/handytarife-50gb/' ) . '#tarifvergleich' ),
	)
	: array(
		array( '0 € Gerätepreis', 'Ohne Geräteanzahlung', 'Handys mit 0 € Gerätepreis vergleichen', add_query_arg( 'anzahlung', '0', home_url( '/handy-mit-vertrag/' ) ) . '#tarifvergleich' ),
		array( 'Bis 1 € Gerätepreis', 'Geringe Geräteanzahlung', 'Handys bis 1 € Gerätepreis vergleichen', add_query_arg( 'anzahlung', '1', home_url( '/handy-mit-vertrag/' ) ) . '#tarifvergleich' ),
		array( 'Ab 50 GB', 'Smartphone und viel Daten', 'Handys mit Vertrag ab 50 GB vergleichen', add_query_arg( 'daten', '50000', home_url( '/handy-mit-vertrag/' ) ) . '#tarifvergleich' ),
	);
?>
<nav class="tc-comparison-shortcuts" aria-label="<?php echo esc_attr( $tc_shortcuts_sim ? 'Handytarife nach Datenvolumen' : 'Handys nach Gerätepreis und Datenvolumen' ); ?>">
	<?php foreach ( $tc_shortcuts as $tc_shortcut ) : ?>
		<a href="<?php echo esc_url( $tc_shortcut[3] ); ?>">
			<strong><?php echo esc_html( $tc_shortcut[0] ); ?></strong>
			<span><?php echo esc_html( $tc_shortcut[1] ); ?></span>
			<span class="tc-comparison-shortcuts__link">Vergleichen <span class="screen-reader-text"><?php echo esc_html( $tc_shortcut[0] ); ?></span><span aria-hidden="true">→</span></span>
		</a>
	<?php endforeach; ?>
</nav>

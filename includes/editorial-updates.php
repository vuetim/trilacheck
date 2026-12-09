<?php
/** Explicit editorial dates, independent of API refreshes and routine saves. */
defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_post', function () {
	add_meta_box( 'tc-editorial-update', 'Redaktionelle Aktualisierung', function ( $post ) {
		wp_nonce_field( 'tc_editorial_update', 'tc_editorial_nonce' );
		$timestamp = (int) get_post_meta( $post->ID, '_tc_editorial_updated', true );
		if ( $timestamp ) { echo '<p>Zuletzt redaktionell aktualisiert: <strong>' . esc_html( wp_date( 'd.m.Y H:i', $timestamp ) ) . '</strong></p>'; }
		echo '<p><label><input type="checkbox" name="tc_editorial_update" value="1"> Dieses Speichern als redaktionelle Aktualisierung markieren</label></p><p>Nur dann ändert sich „Aktualisiert am“ im Beitrag. Reine API-Preisänderungen und normales Speichern ändern dieses Datum nicht.</p>';
	}, 'post', 'side' );
} );

function trilacheck_editorial_save( $id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) || ! current_user_can( 'edit_post', $id ) || 'publish' !== get_post_status( $id ) ) { return; }
	if ( ! isset( $_POST['tc_editorial_nonce'] ) || ! is_string( $_POST['tc_editorial_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tc_editorial_nonce'] ) ), 'tc_editorial_update' ) ) { return; }
	if ( isset( $_POST['tc_editorial_update'] ) && '1' === $_POST['tc_editorial_update'] ) { update_post_meta( $id, '_tc_editorial_updated', time() ); }
}
add_action( 'save_post_post', 'trilacheck_editorial_save' );

function trilacheck_editorial_update_time( $id ) {
	$timestamp = (int) get_post_meta( $id, '_tc_editorial_updated', true );
	return $timestamp > 0 ? $timestamp : 0;
}

/** Keep Yoast's visible and machine-readable editorial dates consistent. */
function trilacheck_editorial_schema_date( $data ) {
	if ( is_singular( 'post' ) ) {
		$timestamp = trilacheck_editorial_update_time( get_queried_object_id() );
		if ( $timestamp ) { $data['dateModified'] = gmdate( DATE_W3C, $timestamp ); }
	}
	return $data;
}
add_filter( 'wpseo_schema_article', 'trilacheck_editorial_schema_date' );
add_filter( 'wpseo_schema_webpage', 'trilacheck_editorial_schema_date' );
add_filter( 'wpseo_opengraph_article_modified_time', function ( $date ) {
	$timestamp = is_singular( 'post' ) ? trilacheck_editorial_update_time( get_queried_object_id() ) : 0;
	return $timestamp ? gmdate( DATE_W3C, $timestamp ) : $date;
} );

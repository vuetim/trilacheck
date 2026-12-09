<?php
/** Editor-selected SIM offer groups. Prices always come from the shared API. */
defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'tc_offer_group', array(
		'labels' => array( 'name' => 'Tarifangebote', 'singular_name' => 'Angebotsgruppe', 'add_new_item' => 'Angebotsgruppe erstellen', 'edit_item' => 'Angebotsgruppe bearbeiten' ),
		'public' => false, 'publicly_queryable' => false, 'show_ui' => true, 'show_in_rest' => false,
		'exclude_from_search' => true, 'rewrite' => false, 'query_var' => false,
		'menu_icon' => 'dashicons-tickets-alt', 'supports' => array( 'title' ),
		'capabilities' => array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'manage_options' ),
		'map_meta_cap' => false,
	) );
} );

/** Only positive product IDs, with a strict per-group limit. */
function trilacheck_offer_ids( $ids ) {
	if ( ! is_array( $ids ) ) { return array(); }
	$result = array();
	foreach ( $ids as $id ) {
		if ( ! is_scalar( $id ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', (string) $id ) ) { continue; }
		$result[] = (int) $id;
	}
	return array_slice( array_values( array_unique( $result ) ), 0, 12 );
}

function trilacheck_offer_subid( $value, $fallback = 'trilacheck-redaktion' ) {
	return is_string( $value ) && preg_match( '/^trilacheck-[a-z0-9-]{1,64}$/D', $value ) ? $value : $fallback;
}

function trilacheck_offer_group_settings( $id ) {
	if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) ) { return false; }
	$post = get_post( (int) $id );
	if ( ! $post || 'tc_offer_group' !== $post->post_type || 'publish' !== $post->post_status ) { return false; }
	$ids = trilacheck_offer_ids( get_post_meta( $post->ID, '_tc_offer_ids', true ) );
	if ( ! $ids ) { return false; }
	return array(
		'mode' => 'sim', 'preset' => 'editorial', 'article_offers' => true,
		'product_ids' => $ids, 'selected_group' => true,
		'group_title' => get_the_title( $post ),
		'show_overview' => '1' === get_post_meta( $post->ID, '_tc_offer_overview', true ),
		'subid' => trilacheck_offer_subid( get_post_meta( $post->ID, '_tc_offer_subid', true ) ),
	);
}

/** Exact ID and affiliate validation also applies if upstream ignores a filter. */
function trilacheck_offer_group_fetch( $ids, $subid ) {
	$ids = trilacheck_offer_ids( $ids );
	if ( ! $ids ) { return array(); }
	$offers = trilacheck_tariffuxx_request( 'get-offers-by-params', array(
		'type' => 1, 'incl_bundles' => 0, 'filter' => 0, 'count' => 100, 'from' => 0,
		'products' => $ids, 'com_only' => 1, 'average_price_calculation_months' => 24,
		'subid' => trilacheck_offer_subid( $subid ), 'sort_prop' => 'EFFECTIVE_COSTS',
	) );
	if ( is_wp_error( $offers ) ) { return $offers; }
	return array_values( array_filter( $offers, static function ( $offer ) use ( $ids ) {
		return in_array( (int) ( $offer['product_id'] ?? 0 ), $ids, true ) && trilacheck_tariffuxx_offer( $offer, 'sim' );
	} ) );
}

function trilacheck_offer_admin_row( $offer ) {
	$view = trilacheck_tariffuxx_offer( $offer, 'sim' );
	return array(
		'id' => (int) $offer['product_id'], 'name' => $view['phone'], 'provider' => $view['provider'],
		'network' => $view['network'], 'data' => $view['data'], 'term' => $view['term'],
		'monthly' => $view['monthly'], 'billing' => $view['billing'], 'phases' => $view['phases'],
		'once' => $view['extra_price'], 'average' => $view['average'], 'link' => $view['link'],
	);
}

add_action( 'add_meta_boxes_tc_offer_group', function () {
	add_meta_box( 'tc-offer-picker', 'SIM-only-Angebote aus der API auswählen', 'trilacheck_offer_picker_box', 'tc_offer_group', 'normal', 'high' );
} );

function trilacheck_offer_picker_box( $post ) {
	wp_nonce_field( 'tc_offer_group_save', 'tc_offer_nonce' );
	$ids = trilacheck_offer_ids( get_post_meta( $post->ID, '_tc_offer_ids', true ) );
	$subid = trilacheck_offer_subid( get_post_meta( $post->ID, '_tc_offer_subid', true ), 'trilacheck-gruppe-' . $post->ID );
	?>
	<div id="tc-offer-dashboard" data-nonce="<?php echo esc_attr( wp_create_nonce( 'tc_offer_search' ) ); ?>">
		<p>1. Angebote suchen und auswählen. 2. Gruppe veröffentlichen. 3. Shortcode im Beitrag verwenden. Maximal 12 SIM-only-Tarife pro Gruppe.</p>
		<p><strong>Shortcode:</strong> <code>[trilacheck_mobile_deals gruppe="<?php echo (int) $post->ID; ?>"]</code></p>
		<p><label for="tc-offer-subid"><strong>Sub-ID für die Erfolgsmessung</strong></label><br><input id="tc-offer-subid" name="tc_offer_subid" type="text" class="regular-text" maxlength="75" pattern="trilacheck-[a-z0-9-]{1,64}" value="<?php echo esc_attr( $subid ); ?>"></p>
		<p><label><input type="checkbox" name="tc_offer_overview" value="1" <?php checked( '1' === get_post_meta( $post->ID, '_tc_offer_overview', true ) || 'auto-draft' === $post->post_status ); ?>> Dynamische Kostenübersicht über den Angebotskarten anzeigen</label></p>
		<input id="tc-offer-ids" type="hidden" name="tc_offer_ids" value="<?php echo esc_attr( wp_json_encode( $ids ) ); ?>">
		<h3>Ausgewählte Angebote</h3>
		<p>Entfernte Angebote werden nicht durch fremde Tarife ersetzt. Prüfe die Auswahl regelmäßig. Preisänderungen aktualisieren sich über die API; das Datum des Beitrags bleibt davon unberührt.</p>
		<div id="tc-offer-selected"></div>
		<hr>
		<p><label for="tc-offer-query">Tarif oder Anbieter suchen, z. B. Unlimited Advanced oder Happy SIM</label></p>
		<p class="tc-offer-search"><input id="tc-offer-query" type="search" class="regular-text"><button type="button" class="button button-primary" id="tc-offer-search">API durchsuchen</button></p>
		<p id="tc-offer-status" role="status" aria-live="polite"></p>
		<div id="tc-offer-results"></div>
		<p><button type="button" class="button" id="tc-offer-more" hidden>Weitere Ergebnisse</button></p>
	</div>
	<?php
}

add_action( 'admin_enqueue_scripts', function () {
	$screen = get_current_screen();
	if ( ! $screen || 'tc_offer_group' !== $screen->post_type || 'post' !== $screen->base ) { return; }
	wp_enqueue_script( 'trilacheck-offer-dashboard', get_template_directory_uri() . '/assets/js/offer-dashboard.js', array(), filemtime( get_template_directory() . '/assets/js/offer-dashboard.js' ), true );
	wp_enqueue_style( 'trilacheck-offer-dashboard', get_template_directory_uri() . '/assets/css/offer-dashboard.css', array(), filemtime( get_template_directory() . '/assets/css/offer-dashboard.css' ) );
} );

add_action( 'wp_ajax_tc_offer_search', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Keine Berechtigung.' ), 403 ); }
	check_ajax_referer( 'tc_offer_search', 'nonce' );
	$subid = trilacheck_offer_subid( isset( $_POST['subid'] ) && is_string( $_POST['subid'] ) ? wp_unslash( $_POST['subid'] ) : '' );
	$selected = isset( $_POST['ids'] ) && is_string( $_POST['ids'] ) ? json_decode( wp_unslash( $_POST['ids'] ), true ) : null;
	if ( is_array( $selected ) ) {
		$offers = trilacheck_offer_group_fetch( $selected, $subid );
		$more = false;
	} else {
		$query = isset( $_POST['q'] ) && is_string( $_POST['q'] ) ? sanitize_text_field( wp_unslash( $_POST['q'] ) ) : '';
		$query = substr( $query, 0, 100 );
		$page = min( 100, max( 1, absint( $_POST['page'] ?? 1 ) ) );
		$params = array( 'type' => 1, 'incl_bundles' => 0, 'filter' => 0, 'count' => 30, 'from' => ( $page - 1 ) * 30, 'com_only' => 1, 'subid' => $subid, 'average_price_calculation_months' => 24, 'sort_prop' => 'EFFECTIVE_COSTS' );
		$matches = null;
		if ( '' !== $query ) {
			$catalogue = trilacheck_tariffuxx_request( 'get-by-params', array( 'type' => 1 ) );
			if ( is_wp_error( $catalogue ) ) { wp_send_json_error( array( 'message' => 'Der API-Katalog ist momentan nicht erreichbar.' ), 502 ); }
			$matches = array();
			$words = preg_split( '/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY );
			foreach ( $catalogue as $product ) {
				$text = ( $product['name'] ?? '' ) . ' ' . ( $product['provider']['name'] ?? '' ) . ' ' . ( $product['internet_data_volume'] ?? '' ) . ' ' . ( $product['product_id'] ?? '' );
				$match = true;
				foreach ( $words as $word ) { if ( false === stripos( $text, $word ) ) { $match = false; break; } }
				if ( $match && ! empty( $product['product_id'] ) ) { $matches[] = (int) $product['product_id']; }
			}
			$params['products'] = array_values( array_unique( $matches ) );
		}
		$offers = array() === $matches ? array() : trilacheck_tariffuxx_request( 'get-offers-by-params', $params );
		$more = ! is_wp_error( $offers ) && count( $offers ) >= 30;
		if ( ! is_wp_error( $offers ) ) {
			$offers = array_values( array_filter( $offers, static function ( $offer ) use ( $matches ) {
				return ! empty( $offer['product_id'] ) && ( null === $matches || in_array( (int) $offer['product_id'], $matches, true ) ) && trilacheck_tariffuxx_offer( $offer, 'sim' );
			} ) );
		}
	}
	if ( is_wp_error( $offers ) ) { wp_send_json_error( array( 'message' => 'API momentan nicht erreichbar. Die gespeicherte Auswahl bleibt erhalten.' ), 502 ); }
	wp_send_json_success( array( 'offers' => array_map( 'trilacheck_offer_admin_row', $offers ), 'more' => $more ) );
} );

function trilacheck_offer_group_save( $post_id ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'manage_options' ) ) { return; }
	if ( ! isset( $_POST['tc_offer_nonce'] ) || ! is_string( $_POST['tc_offer_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tc_offer_nonce'] ) ), 'tc_offer_group_save' ) ) { return; }
	if ( ! isset( $_POST['tc_offer_ids'] ) || ! is_string( $_POST['tc_offer_ids'] ) ) { return; }
	$decoded = json_decode( wp_unslash( $_POST['tc_offer_ids'] ), true );
	$ids = trilacheck_offer_ids( $decoded );
	$subid = trilacheck_offer_subid( isset( $_POST['tc_offer_subid'] ) && is_string( $_POST['tc_offer_subid'] ) ? wp_unslash( $_POST['tc_offer_subid'] ) : '', 'trilacheck-gruppe-' . $post_id );
	if ( ! is_array( $decoded ) || count( $decoded ) > 12 || count( $decoded ) !== count( $ids ) ) {
		set_transient( 'tc_offer_error_' . get_current_user_id(), 'Ungültige Auswahl. Die bisherige Angebotsauswahl wurde beibehalten.', MINUTE_IN_SECONDS ); return;
	}
	$offers = trilacheck_offer_group_fetch( $ids, $subid );
	if ( is_wp_error( $offers ) ) {
		set_transient( 'tc_offer_error_' . get_current_user_id(), 'API nicht erreichbar. Die bisherige Auswahl wurde beibehalten. Bitte später erneut speichern.', MINUTE_IN_SECONDS ); return;
	}
	$available = array_unique( array_map( static function ( $offer ) { return (int) $offer['product_id']; }, $offers ) );
	$previous = trilacheck_offer_ids( get_post_meta( $post_id, '_tc_offer_ids', true ) );
	if ( array_diff( $ids, $available, $previous ) ) {
		set_transient( 'tc_offer_error_' . get_current_user_id(), 'Ein neu ausgewähltes Angebot ist nicht mehr verfügbar oder hat keinen gültigen Partnerlink. Auswahl erneut prüfen.', MINUTE_IN_SECONDS ); return;
	}
	update_post_meta( $post_id, '_tc_offer_ids', $ids );
	update_post_meta( $post_id, '_tc_offer_subid', $subid );
	update_post_meta( $post_id, '_tc_offer_overview', isset( $_POST['tc_offer_overview'] ) ? '1' : '0' );
}
add_action( 'save_post_tc_offer_group', 'trilacheck_offer_group_save' );

add_action( 'admin_notices', function () {
	$message = get_transient( 'tc_offer_error_' . get_current_user_id() );
	if ( $message ) { echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>'; delete_transient( 'tc_offer_error_' . get_current_user_id() ); }
} );

add_filter( 'manage_tc_offer_group_posts_columns', function ( $columns ) { $columns['tc_shortcode'] = 'Shortcode'; return $columns; } );
add_action( 'manage_tc_offer_group_posts_custom_column', function ( $column, $id ) {
	if ( 'tc_shortcode' === $column ) { echo '<code>[trilacheck_mobile_deals gruppe="' . (int) $id . '"]</code>'; }
}, 10, 2 );

/** The table and cards consume the same response, including price phases. */
function trilacheck_offer_group_overview( $cards ) {
	if ( ! $cards ) { return; }
	echo '<div class="tc-offer-overview"><table><caption>Aktuelle Kosten und Vertragsbedingungen der ausgewählten Angebote</caption><thead><tr><th scope="col">Tarif</th><th scope="col">Grundgebühr</th><th scope="col">Einmalkosten</th><th scope="col">Mindestlaufzeit</th><th scope="col">Kündigungsfrist</th><th scope="col">Gesamt bei 24 Monaten Nutzung</th></tr></thead><tbody>';
	foreach ( $cards as $card ) {
		$offer = $card['offer']; $view = $card['view'];
		echo '<tr><th scope="row">' . esc_html( $view['phone'] ) . '</th><td>';
		foreach ( trilacheck_tariffuxx_charges( $offer['recurring_product_charges'] ?? array() ) as $charge ) {
			if ( ! is_numeric( $charge['value'] ?? null ) ) { continue; }
			echo '<div>' . esc_html( trilacheck_tariffuxx_money( $charge['value'] ) . ' ' . trilacheck_tariffuxx_text( $charge['period_description'] ?? '' ) );
			if ( isset( $charge['from_period'] ) ) { echo esc_html( ' ab Periode ' . $charge['from_period'] ); }
			if ( isset( $charge['to_period'] ) ) { echo esc_html( ' bis Periode ' . $charge['to_period'] ); }
			echo '</div>';
		}
		echo '</td><td>';
		foreach ( trilacheck_tariffuxx_charges( $offer['one_time_product_charges'] ?? array() ) as $charge ) {
			if ( is_numeric( $charge['value'] ?? null ) ) { echo '<div>' . esc_html( trilacheck_tariffuxx_text( $charge['description'] ?? 'Einmalig' ) . ': ' . trilacheck_tariffuxx_money( $charge['value'] ) ) . '</div>'; }
		}
		echo '</td><td>' . esc_html( $view['term'] ?: 'Siehe Tarifdetails' ) . '</td><td>' . esc_html( trilacheck_tariffuxx_text( $offer['termination_period_text'] ?? 'Siehe Tarifdetails' ) ) . '</td><td>' . esc_html( $view['total'] ) . '</td></tr>';
	}
	echo '</tbody></table></div><p class="tc-phone-api__source">Die Gesamtkosten beziehen sich auf 24 Monate Nutzung inklusive angerechneter Boni unter deren Bedingungen. Bei Flex-Tarifen ist das ein Vergleichsszenario, keine Mindestlaufzeit. Fehlende Angaben bitte in den Tarifdetails prüfen.</p>';
}

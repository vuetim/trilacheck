<?php
/** Integration contracts for the API response, filtering and tracked links. */
define( 'ABSPATH', __DIR__ );
define( 'MB_IN_BYTES', 1048576 );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'TRILACHECK_TARIFFUXX_PUBLIC_KEY', 'test-server-only-key' );
class WP_Error { public function get_error_code() { return 'tx_unavailable'; } }
function add_action( ...$args ) {}
function add_shortcode( ...$args ) {}
function wp_next_scheduled( $hook ) { return true; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][ $key ] ?? $default; }
function get_transient( $key ) { return false; }
function set_transient( ...$args ) {}
function wp_json_encode( $value ) { return json_encode( $value ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_remote_retrieve_response_code( $value ) { return is_array( $value ) ? $value['status'] : 0; }
function wp_remote_retrieve_body( $value ) { return json_encode( array( 'products' => $value['products'] ) ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function wp_parse_url( $value ) { return parse_url( $value ); }
function sanitize_title( $value ) { return strtolower( str_replace( ' ', '-', $value ) ); }
function sanitize_text_field( $value ) { return strip_tags( $value ); }
function wp_unslash( $value ) { return $value; }
function absint( $value ) { return abs( (int) $value ); }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return esc_html( $value ); }
function esc_url( $value ) { return esc_html( $value ); }
function get_permalink() { return 'https://trilacheck.de/handy-mit-vertrag/'; }
function home_url( $path ) { return 'https://trilacheck.de' . $path; }
function current_user_can( $capability, ...$args ) { return $GLOBALS['test_can_manage'] ?? false; }
function checked( $value ) { if ( $value ) { echo 'checked'; } }
function selected( $a, $b ) { if ( (string) $a === (string) $b ) { echo 'selected'; } }
function number_format_i18n( $value, $decimals ) { return number_format( $value, $decimals, ',', '.' ); }
function add_query_arg( $name, $value ) { return is_array( $name ) ? $value . '?' . http_build_query( $name ) : get_permalink() . '?' . $name . '=' . $value; }
function wp_enqueue_script( ...$args ) { $GLOBALS['fallback_script'] = $args[1]; }
function get_template_part( ...$args ) { echo 'CHECK24_FALLBACK'; }
function do_shortcode( $value ) { return '<div>LEGACY_FALLBACK</div>'; }
function wp_remote_get( $url, $options ) {
	parse_str( parse_url( $url, PHP_URL_QUERY ), $params );
	if ( str_contains( $url, 'get-by-params' ) ) {
		if ( isset( $GLOBALS['sim_catalogue'] ) && empty( $params['is_bundle_data_only'] ) ) { return array( 'status' => 200, 'products' => $GLOBALS['sim_catalogue'] ); }
		return array( 'status' => 200, 'products' => array( array( 'product_hardware_items' => array( array( 'brand' => 'Samsung', 'model' => 'Galaxy A17 5G', 'name' => 'Samsung Galaxy A17 5G 128GB' ) ) ) ) );
	}
	$GLOBALS['request'] = $params;
	if ( ! empty( $GLOBALS['simulate_error'] ) ) { return new WP_Error(); }
	if ( isset( $GLOBALS['response_offers'] ) ) { return array( 'status' => 200, 'products' => $GLOBALS['response_offers'] ); }
	$offer = array(
		'product_link' => 'https://www.tariffuxx.de/handytarife/angebot/123?r=1111811&subid=trilacheck-handy',
		'product_hardware_items' => array( 'model' => 'Galaxy A17 5G', 'description' => 'Samsung <script>unsafe</script>', 'brand' => 'Samsung', 'brand_modal_identifier' => 'samsung-galaxy-a17-5g', 'product_images' => array() ),
		'provider' => array( 'name' => 'Test' ), 'name' => 'Tarif',
		'one_time_product_charges' => array( array( 'description' => 'Gerätepreis', 'value' => 0 ) ),
		'recurring_product_charges' => array( 'description' => 'Grundgebühr', 'value' => 21.99, 'period_description' => 'pro Monat', 'from_period' => 1 ),
		'total_product_charges' => 567.66, 'effective_product_charges' => 23.65,
	);
	$foreign = $offer;
	$foreign['product_link'] = 'https://www.tariffuxx.de/handytarife/angebot/123?r=9999999';
	return array( 'status' => 200, 'products' => array( $offer, $foreign ) );
}
require dirname( __DIR__, 2 ) . '/includes/tariffuxx-api.php';
function check( $condition, $message ) { if ( ! $condition ) { throw new RuntimeException( $message ); } }
$_GET = array( 'telefon' => 'samsung-galaxy-a17-5g', 'anzahlung' => '0', 'daten' => '15000', 'netz' => 'd1', 'laufzeit' => '720' );
ob_start();
include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php';
$html = ob_get_clean();
check( 1 === substr_count( $html, 'class="tc-phone-api__card"' ), 'Object-shaped phone must render; foreign partner must be excluded.' );
check( ! str_contains( $html, '<script>' ) && ! str_contains( $html, TRILACHECK_TARIFFUXX_PUBLIC_KEY ), 'Output must not contain injected HTML or API credentials.' );
check( 0.0 === $GLOBALS['request']['max_phone_price'] || '0' === $GLOBALS['request']['max_phone_price'], 'Zero down payment must not disappear.' );
check( array( 'samsung-galaxy-a17-5g' ) === $GLOBALS['request']['phone'], 'Deep-linked model must reach upstream.' );
check( '15000' === $GLOBALS['request']['data_units'] && '1' === $GLOBALS['request']['networks']['d1'], 'Data and network filters must reach upstream.' );
check( str_contains( $html, '21,99 €' ) && str_contains( $html, '23,65 €' ), 'Recurring charge and average must remain distinct.' );
check( '' === trilacheck_tariffuxx_link( 'https://evil.example/?r=1111811' ), 'Off-domain links must be excluded.' );
check( '' === trilacheck_tariffuxx_link( 'https://www.tariffuxx.de/untracked' ), 'Untracked links must be excluded.' );
check( '720' === $GLOBALS['request']['contract_period'], 'Contract duration filter must reach upstream.' );
foreach ( array( '0', '1', '50', '' ) as $quick_price ) {
 $_GET['geraetepreis'] = $quick_price;
 ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $quick_html = ob_get_clean();
 check( '' === $quick_price ? ! isset( $GLOBALS['request']['max_phone_price'] ) : (float) $quick_price === (float) $GLOBALS['request']['max_phone_price'], 'Quick device prices must override the dropdown, including zero and clearing the limit.' );
 check( '15000' === $GLOBALS['request']['data_units'] && array( 'samsung-galaxy-a17-5g' ) === $GLOBALS['request']['phone'], 'Quick device prices must preserve other filters.' );
 check( str_contains( $quick_html, 'name="geraetepreis" value="' . $quick_price . '" aria-pressed="true"' ), 'Selected quick device price must be marked active.' );
}
unset( $_GET['geraetepreis'] );
check( '' === trilacheck_tariffuxx_link( 'https://www.tariffuxx.de/angebot?r=999&r=1111811' ), 'Ambiguous duplicate partner IDs must be excluded.' );
$tracked = 'https://www.tariffuxx.de/handytarife/angebot/123?phi%5B%5D=1188&r=1111811&subid=trilacheck-handy';
check( $tracked === trilacheck_tariffuxx_link( $tracked ), 'Selected phone, partner, SubID and all upstream tracking parameters must remain unchanged.' );
check( $tracked === trilacheck_tariffuxx_link( str_replace( '&', '&amp;', $tracked ) ), 'HTML-escaped tracking links must decode correctly.' );
check( str_contains( $html, 'value="samsung-galaxy-a17-5g"' ), 'Smartphone picker must include models from real offers even before the cron catalogue is ready.' );
$GLOBALS['options']['trilacheck_tariffuxx_models'] = array( array( 'product_hardware_items' => array(
	array( 'brand_modal_identifier' => 'samsung-galaxy-a17-5g', 'name' => 'Samsung Galaxy A17 5G', 'brand' => 'Samsung' ),
	array( 'brand_modal_identifier' => 'apple-iphone-18', 'name' => 'Apple iPhone 18', 'brand' => 'Apple' ),
) ) );
$_GET = array( 'hersteller' => 'samsung', 'esim' => '1', '5g' => '1', 'sortierung' => 'monthly' );
ob_start();
include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php';
$html = ob_get_clean();
check( array( 'samsung-galaxy-a17-5g' ) === $GLOBALS['request']['phone'], 'Manufacturer must filter real device IDs at the API, not only hide cards locally.' );
check( '1' === $GLOBALS['request']['esim_req'] && '1' === $GLOBALS['request']['technologies']['5g'], 'eSIM and 5G filters must reach the API.' );
check( 'MONTHLY_FEES' === $GLOBALS['request']['sort_prop'], 'Sort must reach the API.' );
check( str_contains( $html, 'class="tc-phone-api__compare"' ), 'Comparison control must carry a validated offer.' );
$_GET = array( 'telefon' => 'phone-no-longer-available' );
ob_start();
include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php';
$html = ob_get_clean();
check( ! str_contains( $html, 'class="tc-phone-api__card"' ) && str_contains( $html, 'Keine passenden Angebote gefunden' ), 'Unknown models must not silently show unrelated offers.' );
$_GET = array();
$GLOBALS['simulate_error'] = true;
ob_start();
include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php';
$html = ob_get_clean();
check( str_contains( $html, 'LEGACY_FALLBACK' ), 'API failure must preserve working legacy comparison.' );
check( ! str_contains( $html, 'id="tc-phone-model"' ), 'API failures must not leave an empty, misleading smartphone picker above the fallback widget.' );
$GLOBALS['simulate_error'] = false;
$args = array( 'mode' => 'sim' );
$_GET = array( 'telefon' => 'ignored-phone', 'anzahlung' => '0', 'esim' => '1', 'tarifart' => 'prepaid' );
$GLOBALS['response_offers'] = array( array(
 'name' => 'SIM Test', 'provider' => array( 'name' => 'Provider', 'logo' => 'provider.png' ),
 'product_link' => 'https://www.tariffuxx.de/angebot?r=1111811&tool_id=655&subid=trilacheck-mobilfunk',
 'one_time_product_charges' => array( 'description' => 'Anschlussgebühr', 'value' => 9.99 ),
 'recurring_product_charges' => array( 'value' => 10, 'period_description' => 'pro Monat' ),
 'effective_product_charges' => 10.42, 'total_product_charges' => 249.99, 'is_esim' => true,
) );
ob_start();
include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php';
$html = ob_get_clean();
check( '0' === $GLOBALS['request']['incl_bundles'] && 'trilacheck-mobilfunk' === $GLOBALS['request']['subid'], 'SIM mode must request only SIM offers with its own SubID.' );
check( ! isset( $GLOBALS['request']['phone'], $GLOBALS['request']['max_phone_price'] ) && 'prepaid' === $GLOBALS['request']['payment'], 'SIM must ignore phone filters and pass payment type.' );
check( str_contains( $html, 'class="tc-phone-api__card"' ) && str_contains( $html, 'SIM Test' ) && str_contains( $html, '9,99 €' ), 'SIM offers without hardware must render with activation costs.' );
check( ! str_contains( $html, 'id="tc-phone-model"' ) && ! str_contains( $html, '<span>Einmaliger Gerätepreis</span>' ), 'SIM UI must not display irrelevant device controls or costs.' );
check( str_contains( $html, 'tool_id=655' ) && str_contains( $html, 'eSIM' ), 'SIM tracking parameters and eSIM availability must survive rendering.' );
$GLOBALS['simulate_error'] = true;
ob_start();
include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php';
$html = ob_get_clean();
check( str_contains( $html, 'CHECK24_FALLBACK' ) && str_contains( $GLOBALS['fallback_script'], '/262971/' ), 'SIM errors must activate CHECK24 with the existing partner ID.' );
$GLOBALS['options']['trilacheck_mobile_comparison'] = 'legacy';
check( ! trilacheck_tariffuxx_enabled( 'sim' ) && trilacheck_tariffuxx_enabled(), 'SIM legacy switch must not disable the phone API.' );
$GLOBALS['simulate_error'] = false;
$GLOBALS['sim_catalogue'] = array(
 array( 'product_id' => 11, 'restricted_customer_group_code' => 'young', 'internet_data_volume' => '20 GB' ),
 array( 'product_id' => 22, 'restricted_customer_group_code' => '', 'internet_data_volume' => 'Unlimited' ),
 array( 'product_id' => 33, 'restricted_customer_group_code' => '', 'internet_data_volume' => '50 GB' ),
);
foreach ( array( 'mobilfunk' => '20000', '5gb' => '5000', '15gb' => '15000', '50gb' => '50000', 'prepaid' => 'prepaid', 'young' => '11', 'unlimited' => '22' ) as $preset => $expected ) {
 $args = array( 'mode' => 'sim', 'preset' => $preset ); $_GET = array();
 ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; ob_end_clean();
 $actual = in_array( $preset, array( 'young', 'unlimited' ), true ) ? ( $GLOBALS['request']['products'][0] ?? '' ) : ( 'prepaid' === $preset ? $GLOBALS['request']['payment'] : $GLOBALS['request']['data_units'] );
 check( $expected === $actual, 'Topic page must apply the matching API filter: ' . $preset );
}
$entry = trilacheck_tariffuxx_phone_entry( 'Apple' );
check( str_contains( $entry['url'], 'telefon=apple-iphone-18' ) && str_ends_with( $entry['url'], '#tarifvergleich' ), 'Homepage cards must deep link to an existing selected model.' );
check( ! trilacheck_tariffuxx_topic_enabled( 'unlimited' ) && ! trilacheck_tariffuxx_topic_enabled( 'young' ), 'Unlimited and Young pages must retain their CHECK24 calculators.' );
$GLOBALS['options']['trilacheck_mobile_comparison'] = 'api';
check( trilacheck_tariffuxx_topic_enabled( '5gb' ) && trilacheck_tariffuxx_topic_enabled( 'prepaid' ), 'Other topic pages must retain the API.' );
$args = array( 'mode' => 'sim' );
$_GET = array();
$GLOBALS['response_offers'] = array_fill( 0, 3, $GLOBALS['response_offers'][0] );
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $html = ob_get_clean();
check( str_contains( $html, 'Zweitbestes Preisangebot' ) && str_contains( $html, 'Drittbestes Preisangebot' ), 'First result page must label the three leading price offers.' );
check( str_contains( $html, 'Gesamtkosten über 24 Monate' ), 'Ranking criterion must remain explicit.' );
foreach ( array( array( 'sortierung' => 'monthly' ), array( 'angebote_seite' => '2' ) ) as $query ) {
 $_GET = $query;
 ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $html = ob_get_clean();
 check( ! str_contains( $html, 'tc-phone-api__rank' ), 'Price ranking badges must not label a different sort or later pages as top three.' );
}
$benefit_offer = array_merge( $GLOBALS['response_offers'][0], array(
 'bonus_product_charges' => array( array( 'description' => 'Startguthaben', 'value' => 10, 'info' => 'Wird mit der Anschlussgebühr verrechnet.' ), array( 'description' => 'Wechselbonus', 'value' => 10, 'info' => 'Rufnummernmitnahme und Aktivierung erforderlich.' ) ),
 'cashback_value' => 5, 'is_esim' => true, 'is_eu_roaming_incl' => false, 'download_speed_mbits' => 50,
 'termination_period_text' => '1 Monat', 'sim_card_delivery_time_text' => '24 Stunden',
 'product_documents' => array( array( 'description' => 'Produktinformationsblatt', 'url' => 'https://example.test/product.pdf' ) ),
) );
$benefits = trilacheck_tariffuxx_benefits( $benefit_offer );
check( 3 === count( $benefits ) && str_contains( $benefits[0]['info'], 'Anschlussgebühr' ), 'Customer benefits must preserve provider conditions and include separate cashback.' );
$duplicate_cashback = $benefit_offer;
$duplicate_cashback['bonus_product_charges'][] = array( 'description' => 'Cashback', 'value' => 5 );
check( 3 === count( trilacheck_tariffuxx_benefits( $duplicate_cashback ) ), 'Cashback already listed among bonuses must not be added twice.' );
$specs = trilacheck_tariffuxx_specifications( $benefit_offer );
check( 'Nein' === $specs['Ausland & Funktionen']['EU-Roaming inklusive'] && ! isset( $specs['Ausland & Funktionen']['VoLTE'] ), 'Missing API flags must not become false claims about a tariff.' );
check( '50 Mbit/s' === $specs['Internet, Telefonie & SMS']['Download maximal'], 'Speeds must retain their documented units.' );
$GLOBALS['response_offers'] = array( $benefit_offer );
$args = array( 'mode' => 'sim' ); $_GET = array();
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $html = ob_get_clean();
check( str_contains( $html, 'data-tc-detail="prices"' ) && str_contains( $html, 'data-tc-detail="specifications"' ), 'Both popup panels must also be present in server-rendered HTML.' );
check( str_contains( $html, 'tc-phone-api__benefits' ) && str_contains( $html, 'Rufnummernmitnahme und Aktivierung erforderlich.' ) && str_contains( $html, 'product.pdf' ), 'Visible benefit explanations and provider documents must survive rendering.' );
check( str_contains( $html, '10,42 €' ), 'Showing benefits must not subtract them again from API-calculated prices.' );
$args = array( 'mode' => 'sim', 'preset' => 'deals', 'special_offers' => true ); $_GET = array();
$GLOBALS['response_offers'][0]['promotion_text'] = 'Black Week: Aktion <script>unsafe</script>';
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $html = ob_get_clean();
check( '1' === $GLOBALS['request']['special_offers_req'] && '0' === $GLOBALS['request']['incl_bundles'] && '1' === $GLOBALS['request']['com_only'], 'Article comparison must request only SIM promotions with affiliate links.' );
check( 'trilacheck-mobile-deals' === $GLOBALS['request']['subid'] && '10000' === $GLOBALS['request']['data_units'], 'Article promotion request must retain attribution and the initial 10 GB filter.' );
check( str_contains( $html, 'Black Week: Aktion' ) && ! str_contains( $html, '<script>unsafe' ), 'API promotion text must render safely in the article.' );
check( ! str_contains( $html, 'class="tc-phone-api__tabs"' ), 'Article deals must not display tabs leading away from the post.' );
$args = array( 'mode' => 'sim', 'preset' => 'mobilfunk' ); $_GET = array();
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $regular_html = ob_get_clean();
check( ! isset( $GLOBALS['request']['special_offers_req'] ) && '20000' === $GLOBALS['request']['data_units'] && 'trilacheck-mobilfunk' === $GLOBALS['request']['subid'], 'Main Mobilfunk must keep its original filters and attribution.' );
check( str_contains( $regular_html, 'class="tc-phone-api__tabs"' ), 'Main comparison navigation must remain unchanged.' );
$GLOBALS['sim_catalogue'] = array( array( 'provider' => array( 'name' => 'SIMon mobile', 'linkname' => 'simonmobile' ) ) );
$GLOBALS['response_offers'][0]['provider']['name'] = 'SIMon mobile';
$foreign_provider = $GLOBALS['response_offers'][0];
$foreign_provider['provider']['name'] = 'Unrelated provider';
$GLOBALS['response_offers'][] = $foreign_provider;
$args = array( 'mode' => 'sim', 'preset' => 'deals', 'special_offers' => true, 'provider_name' => 'simonmobile' );
$_GET = array();
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $simon_html = ob_get_clean();
check( array( 'simonmobile' ) === $GLOBALS['request']['providers'] && '1' === $GLOBALS['request']['special_offers_req'], 'SIMon post must request provider-specific promotions.' );
check( ! str_contains( $simon_html, 'Unrelated provider' ) && str_contains( $simon_html, 'SIMon mobile' ), 'SIMon post must never display another provider.' );
$GLOBALS['sim_catalogue'] = array( array( 'provider' => array( 'name' => 'Unlimited Mobile', 'linkname' => 'unlimitedmobile' ) ) );
$GLOBALS['response_offers'][0]['provider']['name'] = 'Unlimited Mobile';
$GLOBALS['response_offers'][0]['name'] = 'Unlimited Advanced';
$other_plan = $GLOBALS['response_offers'][0];
$other_plan['name'] = 'Unlimited L';
$GLOBALS['response_offers'][] = $other_plan;
$args = array( 'mode' => 'sim', 'preset' => 'editorial', 'article_offers' => true, 'provider_name' => 'unlimitedmobile', 'product_ids' => array( 60180, 60182 ), 'product_names' => array( 'Unlimited Advanced', 'Unlimited Advanced Flex' ), 'subid' => 'trilacheck-unlimited-advanced' );
$_GET = array();
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $advanced_html = ob_get_clean();
check( array( '60180', '60182' ) === $GLOBALS['request']['products'] && ! isset( $GLOBALS['request']['special_offers_req'] ), 'Advanced article must request the two verified products without excluding unlabelled offers.' );
check( 'trilacheck-unlimited-advanced' === $GLOBALS['request']['subid'] && ! str_contains( $advanced_html, 'Unlimited L' ) && ! str_contains( $advanced_html, 'class="tc-phone-api__tabs"' ), 'Advanced article scope, navigation or attribution changed.' );
$args = array( 'mode' => 'sim', 'preset' => 'editorial', 'article_offers' => true, 'no_activation_fee' => true );
$_GET = array();
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $fee_free_html = ob_get_clean();
check( '1' === $GLOBALS['request']['is_no_activation_fee'] && ! isset( $GLOBALS['request']['special_offers_req'] ), 'Fee-free article must use the documented activation filter, not a promotion filter.' );
check( 'trilacheck-ohne-anschlussgebuehr' === $GLOBALS['request']['subid'] && ! str_contains( $fee_free_html, 'Black-Friday' ), 'Fee-free article needs its own attribution and accurate introduction.' );
$GLOBALS['simulate_error'] = true;
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $fee_free_error = ob_get_clean();
check( ! str_contains( $fee_free_error, 'CHECK24_FALLBACK' ), 'A fee-free article must not silently show an unfiltered fallback.' );
$GLOBALS['simulate_error'] = false;
$args = array( 'mode' => 'sim', 'preset' => 'editorial', 'article_offers' => true, 'short_term' => true );
$_GET = array( 'laufzeit' => '720', 'tarifart' => 'prepaid', 'netz' => 'd2' );
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $flex_html = ob_get_clean();
check( '30' === $GLOBALS['request']['contract_period'] && 'postpaid' === $GLOBALS['request']['payment'], 'Flex article must not widen to long-term or prepaid offers via query parameters.' );
check( '1' === $GLOBALS['request']['networks']['d2'] && ! isset( $GLOBALS['request']['special_offers_req'] ), 'Flex article must retain user network filters without requiring a seasonal promotion.' );
check( 'trilacheck-monatlich-kuendbar' === $GLOBALS['request']['subid'] && ! str_contains( $flex_html, 'Black-Friday' ) && ! str_contains( $flex_html, 'class="tc-phone-api__tabs"' ), 'Flex article needs evergreen copy, scoped attribution and no tabs leading away.' );
$GLOBALS['simulate_error'] = true;
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $flex_error = ob_get_clean();
check( ! str_contains( $flex_error, 'CHECK24_FALLBACK' ), 'Flex article must not replace scoped results with an unfiltered calculator on failure.' );
$GLOBALS['simulate_error'] = false;
$_GET = array();
$args = array( 'mode' => 'sim', 'preset' => 'mobilfunk' );
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; ob_end_clean();
check( ! isset( $GLOBALS['request']['contract_period'], $GLOBALS['request']['payment'] ) && 'trilacheck-mobilfunk' === $GLOBALS['request']['subid'], 'Article-only restrictions must not leak into the main comparison.' );
echo "PASS: API rendering, scoped editorial offers, model and zero-price filters, partner tracking, output safety and legacy fallback.\n";

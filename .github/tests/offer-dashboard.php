<?php
/** Contracts for curated groups, affiliate scope and explicit update dates. */
require __DIR__ . '/tariffuxx-api.php';
function add_filter( ...$args ) {}
function get_post( $id ) { return $GLOBALS['test_posts'][ $id ] ?? null; }
function get_post_meta( $id, $key, $single = true ) { return $GLOBALS['test_meta'][ $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['test_meta'][ $id ][ $key ] = $value; }
function get_the_title( $post ) { return $post->post_title; }
function get_post_status( $id ) { return $GLOBALS['test_posts'][ $id ]->post_status ?? ''; }
function wp_is_post_revision( $id ) { return false; }
function wp_verify_nonce( $nonce, $action ) { return 'valid' === $nonce; }
function get_current_user_id() { return 1; }
function is_singular( $type = '' ) { return true; }
function get_queried_object_id() { return 5; }
function wp_date( $format, $timestamp ) { return gmdate( $format, $timestamp ); }
require dirname( __DIR__, 2 ) . '/includes/offer-dashboard.php';
require dirname( __DIR__, 2 ) . '/includes/editorial-updates.php';

$GLOBALS['test_posts'][5] = (object) array( 'ID' => 5, 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'Editorial' );
$GLOBALS['test_posts'][10] = (object) array( 'ID' => 10, 'post_type' => 'tc_offer_group', 'post_status' => 'publish', 'post_title' => 'Advanced' );
$GLOBALS['test_meta'][10] = array( '_tc_offer_ids' => array( 60612, 60613 ), '_tc_offer_subid' => 'trilacheck-unlimited-advanced', '_tc_offer_overview' => '1' );
check( array( 60612, 60613 ) === trilacheck_offer_ids( array( '60612', 60612, -2, 'bad', array(), '60613' ) ), 'IDs must reject malformed values and duplicates.' );
check( 12 === count( trilacheck_offer_ids( range( 1, 30 ) ) ), 'Group size must be bounded.' );
check( 'trilacheck-redaktion' === trilacheck_offer_subid( 'foreign&r=9' ), 'Sub-ID must not permit parameter injection.' );
check( false === trilacheck_offer_group_settings( '10foo' ) && false === trilacheck_offer_group_settings( 5 ), 'Invalid group references must never widen to a general comparison.' );
check( array( 60612, 60613 ) === trilacheck_offer_group_settings( 10 )['product_ids'], 'Saved group must resolve to its selected IDs.' );
$GLOBALS['test_posts'][10]->post_status = 'draft';
check( false === trilacheck_offer_group_settings( 10 ), 'Unpublished groups must not render publicly.' );
$GLOBALS['test_posts'][10]->post_status = 'publish';

$offer = array(
	'product_id' => 60612, 'name' => 'Unlimited Advanced', 'provider' => array( 'name' => 'Unlimited Mobile' ),
	'product_link' => 'https://www.tariffuxx.de/handytarife/angebot/60612?r=1111811&subid=trilacheck-unlimited-advanced',
	'internet_data_volume' => 'Unlimited', 'contract_period_text' => '24 Monate', 'termination_period_text' => '1 Monat',
	'recurring_product_charges' => array( array( 'description' => 'Grundgebühr', 'value' => 17.99, 'period_description' => 'pro Monat', 'from_period' => 1 ) ),
	'one_time_product_charges' => array( array( 'description' => 'Anschlusspreis', 'value' => 0 ) ),
	'total_product_charges' => 431.76, 'effective_product_charges' => 17.99,
);
$foreign = $offer; $foreign['product_id'] = 60613; $foreign['product_link'] = 'https://www.tariffuxx.de/handytarife/angebot/60613?r=999';
$unselected = $offer; $unselected['product_id'] = 999; $unselected['name'] = 'Unrelated offer';
$GLOBALS['response_offers'] = array( $offer, $foreign, $unselected );
check( 1 === count( trilacheck_offer_group_fetch( array( 60612, 60613 ), 'trilacheck-unlimited-advanced' ) ), 'Ignored upstream IDs and invalid partner links must not enter a group.' );

$_POST = array( 'tc_offer_nonce' => 'valid', 'tc_offer_ids' => '[60612]', 'tc_offer_subid' => 'trilacheck-unlimited-advanced', 'tc_offer_overview' => '1' );
trilacheck_offer_group_save( 10 );
check( array( 60612, 60613 ) === $GLOBALS['test_meta'][10]['_tc_offer_ids'], 'Unauthorized group saves must do nothing.' );
$GLOBALS['test_can_manage'] = true;
$_POST['tc_offer_nonce'] = 'forged';
trilacheck_offer_group_save( 10 );
check( array( 60612, 60613 ) === $GLOBALS['test_meta'][10]['_tc_offer_ids'], 'Forged nonce must prevent changes.' );
$_POST['tc_offer_nonce'] = 'valid';
trilacheck_offer_group_save( 10 );
check( array( 60612 ) === $GLOBALS['test_meta'][10]['_tc_offer_ids'], 'Valid selections must save without freezing prices.' );
$_POST['tc_offer_ids'] = '[123456]';
trilacheck_offer_group_save( 10 );
check( array( 60612 ) === $GLOBALS['test_meta'][10]['_tc_offer_ids'], 'Unavailable new IDs must not replace a saved group.' );
$GLOBALS['simulate_error'] = true;
$_POST['tc_offer_ids'] = '[60613]';
trilacheck_offer_group_save( 10 );
check( array( 60612 ) === $GLOBALS['test_meta'][10]['_tc_offer_ids'], 'API outage must preserve the previous selection.' );
$GLOBALS['simulate_error'] = false;
$GLOBALS['test_can_manage'] = false;

$GLOBALS['test_meta'][10]['_tc_offer_ids'] = array( 60612, 60613 );
$args = trilacheck_offer_group_settings( 10 );
$_GET = array( 'angebote_seite' => '99', 'daten' => '50000', 'sortierung' => 'monthly' );
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $html = ob_get_clean();
check( 1 === substr_count( $html, 'class="tc-phone-api__card"' ) && ! str_contains( $html, 'Unrelated offer' ), 'Group cards must stay within selection even with hostile query strings.' );
check( str_contains( $html, '<table>' ) && str_contains( $html, '431,76' ) && str_contains( $html, '17,99' ), 'Server-rendered table and cards must use the same live prices.' );
check( str_contains( $html, 'nicht verfügbar' ), 'Removed offers must produce an availability notice.' );
check( '0' === $GLOBALS['request']['from'] && ! isset( $GLOBALS['request']['data_units'] ), 'Query strings must not silently modify curated groups.' );
$GLOBALS['simulate_error'] = true;
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $html = ob_get_clean();
check( ! str_contains( $html, 'CHECK24_FALLBACK' ) && ! str_contains( $html, '<table>' ), 'Group outage must not show unrelated fallback offers or an old table.' );
$GLOBALS['simulate_error'] = false;
$offer['recurring_product_charges'][] = array( 'value' => 25.99, 'period_description' => 'pro Monat', 'from_period' => 25 );
$offer['name'] = '<script>bad</script>Advanced';
ob_start(); trilacheck_offer_group_overview( array( array( 'offer' => $offer, 'view' => trilacheck_tariffuxx_offer( $offer, 'sim' ) ) ) ); $table = ob_get_clean();
check( str_contains( $table, '25,99' ) && str_contains( $table, 'ab Periode 25' ) && ! str_contains( $table, '<script>' ), 'Overview must preserve later price phases and escape API text.' );

$GLOBALS['test_meta'][5]['_tc_editorial_updated'] = 1000;
$_POST = array( 'tc_editorial_nonce' => 'valid' );
$GLOBALS['test_can_manage'] = true;
trilacheck_editorial_save( 5 );
check( 1000 === trilacheck_editorial_update_time( 5 ), 'Routine saves must not move the editorial date.' );
$_POST['tc_editorial_update'] = '1';
$_POST['tc_editorial_nonce'] = 'forged';
trilacheck_editorial_save( 5 );
check( 1000 === trilacheck_editorial_update_time( 5 ), 'Forged editorial update must not change the date.' );
$_POST['tc_editorial_nonce'] = 'valid';
$before = time(); trilacheck_editorial_save( 5 );
check( trilacheck_editorial_update_time( 5 ) >= $before, 'Explicit authorized editorial update must record the current timestamp.' );
$data = trilacheck_editorial_schema_date( array( 'datePublished' => 'original' ) );
check( 'original' === $data['datePublished'] && gmdate( DATE_W3C, trilacheck_editorial_update_time( 5 ) ) === $data['dateModified'], 'Schema must preserve publication date and use the explicit editorial update.' );
echo "PASS: offer groups, authorization, nonce checks, safe saving, API outages, selected IDs, dynamic cost table and explicit editorial dates.\n";

// Handset groups must preserve the exact configuration, memory/color and tracking link.
$phone = $offer;
$phone['name'] = 'otelo Allnet-Flat';
$phone['product_id'] = 59758;
$phone['id'] = 9841852;
$phone['product_link'] = 'https://www.tariffuxx.de/handytarife/angebot/59758?phi%5B0%5D=1143&r=1111811&subid=trilacheck-iphone';
$phone['product_hardware_items'] = array( array( 'id' => 1143, 'brand_modal_identifier' => 'apple-iphone-17', 'brand' => 'Apple', 'model' => 'iPhone 17', 'description' => 'Apple iPhone 17 256GB Schwarz' ) );
$phone['one_time_product_charges'][] = array( 'description' => 'Gerätepreis', 'value' => 49 );
$reference = trilacheck_offer_phone_reference( $phone );
check( 1143 === $reference['hardware'][0] && 9841852 === $reference['config_id'], 'Phone reference must include exact hardware and configuration.' );
$wrong_color = $phone; $wrong_color['product_hardware_items'][0]['id'] = 1144;
$wrong_config = $phone; $wrong_config['id'] = 9841853;
$GLOBALS['response_offers'] = array( $phone, $wrong_color, $wrong_config, $unselected );
$phones = trilacheck_offer_phone_fetch( array( $reference ), 'trilacheck-iphone' );
check( 1 === count( $phones ) && $phones[0]['product_link'] === $phone['product_link'], 'Only selected color/configuration may render; API-issued phi and partner parameters must remain unchanged.' );
check( array( 'apple-iphone-17' ) === $GLOBALS['request']['phone'] && array( '59758' ) === $GLOBALS['request']['products'], 'Phone retrieval must scope both tariff and model.' );
$phone_row = trilacheck_offer_admin_row( $phone, 'phone' );
check( '59758:9841852' === $phone_row['key'] && '49,00 €' === $phone_row['device_price'], 'Dashboard must distinguish tariff and one-time handset cost.' );
$_POST = array( 'tc_offer_nonce' => 'valid', 'tc_offer_mode' => 'phone', 'tc_offer_ids' => '[]', 'tc_offer_phone_items' => json_encode( array( $reference ) ), 'tc_offer_subid' => 'trilacheck-iphone', 'tc_offer_overview' => '1' );
trilacheck_offer_group_save( 10 );
check( 'phone' === $GLOBALS['test_meta'][10]['_tc_offer_mode'] && array( $reference ) === $GLOBALS['test_meta'][10]['_tc_offer_phone_items'], 'A validated handset selection must save independently of SIM groups.' );
$args = trilacheck_offer_group_settings( 10 );
check( 'phone' === $args['mode'], 'Group shortcode must resolve the saved handset mode.' );
$GLOBALS['test_can_manage'] = false;
$_GET = array( 'geraetepreis' => '0', 'telefon' => 'attacker-model' );
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $phone_html = ob_get_clean();
check( 1 === substr_count( $phone_html, 'class="tc-phone-api__card"' ) && str_contains( $phone_html, 'Apple iPhone 17 256GB Schwarz' ), 'Handset group must render only the selected configuration.' );
check( str_contains( $phone_html, 'phi%5B0%5D=1143' ) && ! isset( $GLOBALS['request']['max_phone_price'] ), 'Handset tracking must survive and GET filters must not change editorial selection.' );
check( str_contains( $phone_html, 'Gerätepreis: 49,00' ), 'Dynamic overview must include the device payment.' );
$GLOBALS['simulate_error'] = true;
ob_start(); include dirname( __DIR__, 2 ) . '/template-parts/phone-api-comparison.php'; $phone_error = ob_get_clean();
check( ! str_contains( $phone_error, 'LEGACY_FALLBACK' ), 'Failed phone selections must never widen to an unrelated calculator.' );
echo "PASS: handset group saving, exact configuration/color, device costs, affiliate device parameters and safe rendering.\n";

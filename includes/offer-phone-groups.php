<?php
/** Exact handset/configuration references for editorial offer groups. */
defined( 'ABSPATH' ) || exit;

function trilacheck_offer_phone_items( $items ) {
	if ( ! is_array( $items ) ) { return array(); }
	$valid = array();
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) || ! is_string( $item['phone'] ?? null ) || ! preg_match( '/^[a-z0-9][a-z0-9-]{1,119}$/D', $item['phone'] ) || 'simonly' === $item['phone'] ) { continue; }
		$ids = trilacheck_offer_ids( array( $item['product_id'] ?? null, $item['config_id'] ?? null ) );
		$hardware = trilacheck_offer_ids( $item['hardware'] ?? null );
		if ( 2 !== count( $ids ) || ! $hardware ) { continue; }
		sort( $hardware, SORT_NUMERIC );
		$key = $ids[0] . ':' . $ids[1];
		$valid[ $key ] = array( 'product_id' => $ids[0], 'config_id' => $ids[1], 'phone' => $item['phone'], 'hardware' => $hardware );
	}
	return array_slice( array_values( $valid ), 0, 12 );
}

function trilacheck_offer_phone_reference( $offer ) {
	$devices = $offer['product_hardware_items'] ?? array();
	if ( isset( $devices['id'] ) ) { $devices = array( $devices ); }
	$hardware = array(); $phone = '';
	foreach ( $devices as $device ) {
		if ( ! empty( $device['id'] ) ) { $hardware[] = $device['id']; }
		if ( ! $phone ) { $phone = $device['brand_modal_identifier'] ?? ''; }
	}
	$refs = trilacheck_offer_phone_items( array( array( 'product_id' => $offer['product_id'] ?? 0, 'config_id' => $offer['id'] ?? 0, 'phone' => $phone, 'hardware' => $hardware ) ) );
	return $refs[0] ?? false;
}

function trilacheck_offer_phone_key( $item ) {
	return $item['product_id'] . ':' . $item['config_id'];
}

function trilacheck_offer_phone_matches( $offer, $items ) {
	$ref = trilacheck_offer_phone_reference( $offer );
	if ( ! $ref || ! trilacheck_tariffuxx_offer( $offer, 'phone' ) ) { return false; }
	foreach ( $items as $item ) {
		if ( $ref === $item ) { return true; }
	}
	return false;
}

function trilacheck_offer_phone_requests( $items, $subid ) {
	$groups = array();
	foreach ( trilacheck_offer_phone_items( $items ) as $item ) { $groups[ $item['phone'] ][] = $item['product_id']; }
	$requests = array();
	foreach ( $groups as $phone => $ids ) {
		$requests[] = array( 'type' => 1, 'incl_bundles' => 1, 'filter' => 0, 'count' => 100, 'from' => 0, 'products' => array_values( array_unique( $ids ) ), 'phone' => array( $phone ), 'com_only' => 1, 'average_price_calculation_months' => 24, 'subid' => trilacheck_offer_subid( $subid ), 'sort_prop' => 'EFFECTIVE_COSTS' );
	}
	return $requests;
}

function trilacheck_offer_phone_fetch( $items, $subid ) {
	$items = trilacheck_offer_phone_items( $items );
	$selected = array();
	foreach ( trilacheck_offer_phone_requests( $items, $subid ) as $params ) {
		$offers = trilacheck_tariffuxx_request( 'get-offers-by-params', $params );
		if ( is_wp_error( $offers ) ) { return $offers; }
		foreach ( $offers as $offer ) {
			if ( trilacheck_offer_phone_matches( $offer, $items ) ) {
				$selected[ trilacheck_offer_phone_key( trilacheck_offer_phone_reference( $offer ) ) ] = $offer;
			}
		}
	}
	$selected = array_values( $selected );
	usort( $selected, static function ( $a, $b ) { return (float) $a['total_product_charges'] <=> (float) $b['total_product_charges']; } );
	return $selected;
}

function trilacheck_offer_phone_fetched_at( $items, $subid ) {
	$dates = array();
	foreach ( trilacheck_offer_phone_requests( $items, $subid ) as $params ) {
		$date = trilacheck_tariffuxx_fetched_at( 'get-offers-by-params', $params );
		if ( ! $date ) { return 0; }
		$dates[] = $date;
	}
	return $dates ? min( $dates ) : 0;
}

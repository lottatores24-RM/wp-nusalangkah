<?php
/**
 * Filter & urutan arsip paket lewat parameter URL:
 *   /paket/?destinasi=yogyakarta&budget=2000000&urut=termurah
 *
 * Semua parameter divalidasi dengan daftar putih (whitelist).
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'query_vars', fn( $vars ) => array_merge( $vars, array( 'budget', 'urut' ) ) );

/**
 * Pilihan urutan yang diizinkan.
 *
 * @return array<string,string>
 */
function nl_sort_options() {
	return array(
		'terbaru'   => __( 'Terbaru', 'nusalangkah' ),
		'termurah'  => __( 'Harga termurah', 'nusalangkah' ),
		'termahal'  => __( 'Harga termahal', 'nusalangkah' ),
		'rating'    => __( 'Rating tertinggi', 'nusalangkah' ),
	);
}

/**
 * Pilihan batas anggaran.
 *
 * @return array<int,string>
 */
function nl_budget_options() {
	return array(
		1000000 => __( 'Di bawah Rp1 juta', 'nusalangkah' ),
		2000000 => __( 'Di bawah Rp2 juta', 'nusalangkah' ),
		3500000 => __( 'Di bawah Rp3,5 juta', 'nusalangkah' ),
	);
}

add_action( 'pre_get_posts', 'nl_filter_paket_archive' );
/**
 * Menerapkan filter ke query utama arsip paket & taksonomi destinasi.
 *
 * @param WP_Query $q Query utama.
 */
function nl_filter_paket_archive( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! ( $q->is_post_type_archive( 'paket' ) || $q->is_tax( 'destinasi' ) ) ) {
		return;
	}

	$q->set( 'posts_per_page', 9 );

	$budget = absint( $q->get( 'budget' ) );
	if ( $budget && array_key_exists( $budget, nl_budget_options() ) ) {
		$q->set(
			'meta_query',
			array(
				array(
					'key'     => '_nl_harga',
					'value'   => $budget,
					'compare' => '<=',
					'type'    => 'NUMERIC',
				),
			)
		);
	}

	$urut = sanitize_key( (string) $q->get( 'urut' ) );
	switch ( $urut ) {
		case 'termurah':
		case 'termahal':
			$q->set( 'meta_key', '_nl_harga' );
			$q->set( 'orderby', 'meta_value_num' );
			$q->set( 'order', 'termurah' === $urut ? 'ASC' : 'DESC' );
			break;
		case 'rating':
			$q->set( 'meta_key', '_nl_rating' );
			$q->set( 'orderby', 'meta_value_num' );
			$q->set( 'order', 'DESC' );
			break;
	}
}

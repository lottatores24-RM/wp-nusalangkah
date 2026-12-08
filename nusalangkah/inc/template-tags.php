<?php
/**
 * Fungsi bantu tampilan.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Format rupiah: 1850000 -> "Rp1.850.000".
 *
 * @param int $amount Nominal.
 * @return string
 */
function nl_rupiah( $amount ) {
	return $amount ? 'Rp' . number_format( (int) $amount, 0, ',', '.' ) : '-';
}

/**
 * Memecah textarea "satu item per baris" menjadi array bersih.
 *
 * @param int    $post_id ID post.
 * @param string $key     Meta key.
 * @return string[]
 */
function nl_lines( $post_id, $key ) {
	$raw = (string) get_post_meta( $post_id, $key, true );
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw ) ) ) );
}

/**
 * Data ringkas sebuah paket untuk kartu & halaman detail.
 *
 * @param int $post_id ID paket.
 * @return array<string,mixed>
 */
function nl_paket( $post_id ) {
	$terms = get_the_terms( $post_id, 'destinasi' );
	return array(
		'harga'   => (int) get_post_meta( $post_id, '_nl_harga', true ),
		'coret'   => (int) get_post_meta( $post_id, '_nl_harga_coret', true ),
		'durasi'  => (string) get_post_meta( $post_id, '_nl_durasi', true ),
		'jemput'  => (string) get_post_meta( $post_id, '_nl_titik_jemput', true ),
		'peserta' => (string) get_post_meta( $post_id, '_nl_peserta', true ),
		'rating'  => (float) get_post_meta( $post_id, '_nl_rating', true ),
		'lokasi'  => ( $terms && ! is_wp_error( $terms ) ) ? $terms[0] : null,
	);
}

/**
 * Ikon SVG inline (tanpa font ikon, lebih ringan).
 *
 * @param string $name Nama ikon.
 * @return string SVG aman (statis, bukan input pengguna).
 */
function nl_icon( $name ) {
	$paths = array(
		'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin'     => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.5 3.4-5.5 6.5-5.5s5.7 2 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18.5 14.8c1.6.8 2.6 2.6 3 5.2"/>',
		'star'    => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
		'check'   => '<path d="m5 12.5 4.2 4L19 7"/>',
		'x'       => '<path d="M6 6l12 12M18 6 6 18"/>',
		'shield'  => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6z"/><path d="m8.8 12.2 2.2 2.2 4.3-4.4"/>',
		'map'     => '<path d="M9 4 3.5 6v14L9 18l6 2 5.5-2V4L15 6z"/><path d="M9 4v14M15 6v14"/>',
		'wallet'  => '<rect x="3" y="6" width="18" height="13" rx="2.5"/><path d="M3 10h18M16.5 14.5h1"/>',
		'chat'    => '<path d="M20 12a8 8 0 0 1-11.6 7.1L4 20l1-4.1A8 8 0 1 1 20 12z"/>',
		'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6 8.5 7 8.5-7"/>',
		'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
		'insta'   => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6" fill="currentColor"/>',
		'tiktok'  => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.4 2.6 2.2 4.4 5 4.7"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="nl-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
}

/**
 * Tautan WhatsApp dengan pesan otomatis.
 *
 * @param string $text Isi pesan awal.
 * @return string URL wa.me.
 */
function nl_wa_link( $text = '' ) {
	$number = nl_wa_number( nl_opt( 'nl_whatsapp' ) );
	$text   = $text ? $text : __( 'Halo Nusa Langkah, saya ingin tanya paket wisata.', 'nusalangkah' );
	return 'https://wa.me/' . $number . '?text=' . rawurlencode( $text );
}

/**
 * Menampilkan gambar unggulan, atau gambar cadangan bila kosong.
 *
 * @param int    $post_id ID post.
 * @param string $size    Ukuran gambar.
 * @param array  $attr    Atribut tambahan.
 */
function nl_thumb( $post_id, $size = 'nl-card', $attr = array() ) {
	if ( has_post_thumbnail( $post_id ) ) {
		echo get_the_post_thumbnail( $post_id, $size, array_merge( array( 'loading' => 'lazy', 'decoding' => 'async' ), $attr ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- dibuat oleh WordPress.
		return;
	}
	printf( '<span class="nl-thumb-fallback" aria-hidden="true">%s</span>', nl_icon( 'map' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Navigasi halaman arsip yang rapi.
 */
function nl_pagination() {
	$links = paginate_links(
		array(
			'type'      => 'array',
			'prev_text' => '&larr;',
			'next_text' => '&rarr;',
		)
	);
	if ( ! $links ) {
		return;
	}
	echo '<nav class="pagination" aria-label="' . esc_attr__( 'Halaman', 'nusalangkah' ) . '"><ul>';
	foreach ( $links as $link ) {
		echo '<li>' . wp_kses_post( $link ) . '</li>';
	}
	echo '</ul></nav>';
}

/**
 * Breadcrumb sederhana (juga dipakai untuk JSON-LD).
 *
 * @return array<int, array{0:string,1:string}> Daftar [label, url].
 */
function nl_breadcrumb_items() {
	$items = array( array( __( 'Beranda', 'nusalangkah' ), home_url( '/' ) ) );
	if ( is_singular( 'paket' ) || is_post_type_archive( 'paket' ) || is_tax( 'destinasi' ) ) {
		$items[] = array( __( 'Paket Wisata', 'nusalangkah' ), get_post_type_archive_link( 'paket' ) );
	}
	if ( is_tax( 'destinasi' ) ) {
		$items[] = array( single_term_title( '', false ), '' );
	} elseif ( is_singular( 'post' ) ) {
		$blog    = get_option( 'page_for_posts' );
		$items[] = array( $blog ? get_the_title( $blog ) : __( 'Blog', 'nusalangkah' ), $blog ? get_permalink( $blog ) : home_url( '/' ) );
		$items[] = array( get_the_title(), '' );
	} elseif ( is_singular() ) {
		$items[] = array( get_the_title(), '' );
	}
	return $items;
}

/**
 * Menampilkan breadcrumb.
 */
function nl_breadcrumb() {
	$items = nl_breadcrumb_items();
	echo '<nav class="breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'nusalangkah' ) . '"><ol>';
	foreach ( $items as $i => $item ) {
		$last = count( $items ) - 1 === $i;
		if ( $last || ! $item[1] ) {
			printf( '<li aria-current="page">%s</li>', esc_html( $item[0] ) );
		} else {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $item[1] ), esc_html( $item[0] ) );
		}
	}
	echo '</ol></nav>';
}

/**
 * Menu cadangan bila admin belum membuat menu.
 */
function nl_menu_fallback() {
	echo '<ul class="menu">';
	printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( '/' ) ), esc_html__( 'Beranda', 'nusalangkah' ) );
	printf( '<li><a href="%s">%s</a></li>', esc_url( get_post_type_archive_link( 'paket' ) ), esc_html__( 'Paket Wisata', 'nusalangkah' ) );
	echo '</ul>';
}

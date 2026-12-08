<?php
/**
 * SEO dasar tanpa plugin: meta description, Open Graph, dan data terstruktur
 * JSON-LD (TravelAgency, TouristTrip + Offer, BreadcrumbList).
 *
 * Otomatis nonaktif bila plugin SEO populer (Yoast / Rank Math) aktif.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Apakah plugin SEO lain sedang aktif.
 *
 * @return bool
 */
function nl_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' );
}

/**
 * Teks polos untuk JSON-LD (entitas HTML seperti &#038; dikembalikan ke &).
 *
 * @param string $text Teks.
 * @return string
 */
function nl_plain( $text ) {
	return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
}

/**
 * Deskripsi halaman saat ini (maks. 160 karakter).
 *
 * @return string
 */
function nl_meta_description() {
	if ( is_singular() ) {
		$text = has_excerpt() ? get_the_excerpt() : wp_strip_all_tags( get_post_field( 'post_content', get_queried_object_id() ) );
	} elseif ( is_tax() || is_category() ) {
		$text = term_description();
	} elseif ( is_post_type_archive( 'paket' ) ) {
		$text = __( 'Daftar paket wisata Nusa Langkah: Yogyakarta, Jawa Tengah, Bromo, dan Bali. Harga transparan, itinerary jelas, pemandu lokal.', 'nusalangkah' );
	} else {
		$text = nl_opt( 'nl_hero_subtitle' );
	}
	$text = trim( preg_replace( '/\s+/', ' ', nl_plain( $text ) ) );
	return mb_strlen( $text ) > 160 ? mb_substr( $text, 0, 157 ) . '…' : $text;
}

add_action( 'wp_head', 'nl_head_meta', 2 );
/**
 * Mencetak meta description & Open Graph.
 */
function nl_head_meta() {
	if ( nl_seo_plugin_active() ) {
		return;
	}
	$desc  = nl_meta_description();
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	$image = is_singular() && has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'nl-hero' ) : '';

	printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $desc ) );
	printf( "<meta property=\"og:type\" content=\"%s\">\n", is_singular( 'post' ) ? 'article' : 'website' );
	printf( "<meta property=\"og:title\" content=\"%s\">\n", esc_attr( $title ) );
	printf( "<meta property=\"og:description\" content=\"%s\">\n", esc_attr( $desc ) );
	printf( "<meta property=\"og:url\" content=\"%s\">\n", esc_url( $url ) );
	printf( "<meta property=\"og:site_name\" content=\"%s\">\n", esc_attr( get_bloginfo( 'name' ) ) );
	printf( "<meta property=\"og:locale\" content=\"%s\">\n", esc_attr( get_locale() ) );
	if ( $image ) {
		printf( "<meta property=\"og:image\" content=\"%s\">\n", esc_url( $image ) );
		echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
	}
}

add_action( 'wp_head', 'nl_json_ld', 20 );
/**
 * Mencetak data terstruktur JSON-LD.
 */
function nl_json_ld() {
	if ( nl_seo_plugin_active() ) {
		return;
	}
	$graph = array();

	if ( is_front_page() ) {
		$graph[] = array(
			'@type'     => 'TravelAgency',
			'name'      => get_bloginfo( 'name' ),
			'url'       => home_url( '/' ),
			'telephone' => '+' . nl_wa_number( nl_opt( 'nl_whatsapp' ) ),
			'email'     => nl_opt( 'nl_email' ),
			'address'   => array(
				'@type'          => 'PostalAddress',
				'streetAddress'  => nl_opt( 'nl_alamat' ),
				'addressCountry' => 'ID',
			),
		);
	}

	if ( is_singular( 'paket' ) ) {
		$p    = nl_paket( get_queried_object_id() );
		$trip = array(
			'@type'       => 'TouristTrip',
			'name'        => nl_plain( get_the_title() ),
			'description' => nl_meta_description(),
			'url'         => get_permalink(),
			'provider'    => array( '@type' => 'TravelAgency', 'name' => get_bloginfo( 'name' ) ),
		);
		if ( $p['harga'] ) {
			$trip['offers'] = array(
				'@type'         => 'Offer',
				'price'         => $p['harga'],
				'priceCurrency' => 'IDR',
				'availability'  => 'https://schema.org/InStock',
				'url'           => get_permalink(),
			);
		}
		if ( has_post_thumbnail() ) {
			$trip['image'] = get_the_post_thumbnail_url( null, 'nl-hero' );
		}
		$itinerary = nl_lines( get_queried_object_id(), '_nl_itinerary' );
		if ( $itinerary ) {
			$trip['itinerary'] = array(
				'@type'           => 'ItemList',
				'itemListElement' => array_map(
					fn( $line, $i ) => array(
						'@type'    => 'ListItem',
						'position' => $i + 1,
						'name'     => trim( explode( '|', $line )[0] ),
					),
					$itinerary,
					array_keys( $itinerary )
				),
			);
		}
		$graph[] = $trip;
	}

	if ( ! is_front_page() ) {
		$crumbs = nl_breadcrumb_items();
		$list   = array();
		foreach ( $crumbs as $i => $c ) {
			$item = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => nl_plain( $c[0] ),
			);
			if ( $c[1] ) {
				$item['item'] = $c[1];
			}
			$list[] = $item;
		}
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $list,
		);
	}

	if ( $graph ) {
		echo '<script type="application/ld+json">' . wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $graph,
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG
		) . "</script>\n";
	}
}

<?php
/**
 * Pasang gambar realistis (hasil generate AI) ke konten demo.
 *
 * Jalankan: wp eval-file tools/apply_ai_images.php tools/images-ai
 *
 * - Mengimpor tools/images-ai/<nama>.jpg ke Media Library (sekali saja).
 * - Memasang gambar ke paket, destinasi, artikel, dan hero.
 * - Paket yang belum punya gambar dijadikan draft, lalu diterbitkan lagi
 *   otomatis begitu gambarnya tersedia.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$dir = rtrim( $args[0] ?? 'tools/images-ai', '/\\' );

$nl_alt = array(
	'hero-jogja'  => 'Matahari terbit di atas Candi Borobudur dengan Gunung Merapi dan Merbabu',
	'borobudur'   => 'Stupa di teras atas Candi Borobudur saat matahari terbit',
	'prambanan'   => 'Kompleks Candi Prambanan saat senja',
	'merapi'      => 'Jeep lava tour di kaki Gunung Merapi',
	'gunungkidul' => 'Pantai pasir putih dan tebing karst di Gunungkidul',
	'dieng'       => 'Telaga Warna di Dataran Tinggi Dieng saat pagi',
	'bromo'       => 'Gunung Bromo dan Semeru saat matahari terbit',
	'malang'      => 'Kebun apel di Batu, Malang',
	'bali'        => 'Sawah berundak Tegallalang, Ubud, Bali',
	'ubud'        => 'Gapura pura tradisional di Ubud, Bali',
	'lombok'      => 'Pantai Gili Trawangan, Lombok',
	'malioboro'   => 'Suasana Jalan Malioboro, Yogyakarta, saat senja',
);

/**
 * Impor satu gambar AI (atau ambil yang sudah ada).
 *
 * @param string $name Nama berkas tanpa ekstensi.
 * @return int ID lampiran, 0 bila berkas belum ada.
 */
$import = function ( $name ) use ( $dir, $nl_alt ) {
	$slug     = 'nl-ai-' . $name;
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'name'        => $slug,
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $existing ) {
		return (int) $existing[0];
	}
	$file = $dir . '/' . $name . '.jpg';
	if ( ! file_exists( $file ) ) {
		return 0;
	}
	$tmp = wp_tempnam( $name . '.jpg' );
	copy( $file, $tmp );
	$id = media_handle_sideload(
		array(
			'name'     => $slug . '.jpg',
			'tmp_name' => $tmp,
		),
		0,
		$nl_alt[ $name ] ?? $name,
		array( 'post_name' => $slug )
	);
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( $name . ': ' . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, '_wp_attachment_image_alt', $nl_alt[ $name ] ?? '' );
	WP_CLI::log( 'Diimpor: ' . $name );
	return (int) $id;
};

// Paket => gambar.
$pakets = array(
	'jogja-heritage-3h2m'       => 'prambanan',
	'merapi-lava-tour'          => 'merapi',
	'pantai-gunungkidul-2h1m'   => 'gunungkidul',
	'dieng-golden-sunrise'      => 'dieng',
	'borobudur-sunrise-cycling' => 'borobudur',
	'bromo-ijen-3h2m'           => 'bromo',
	'malang-batu-keluarga'      => 'malang',
	'bali-ubud-nusa-penida'     => 'bali',
	'lombok-gili-trawangan'     => 'lombok',
);
foreach ( $pakets as $slug => $img ) {
	$post = get_page_by_path( $slug, OBJECT, 'paket' );
	if ( ! $post ) {
		continue;
	}
	$id = $import( $img );
	if ( $id ) {
		set_post_thumbnail( $post->ID, $id );
		if ( 'draft' === $post->post_status ) {
			wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'publish' ) );
		}
	} elseif ( 'publish' === $post->post_status ) {
		wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft' ) );
		WP_CLI::log( 'Draft sementara (gambar belum ada): ' . $slug );
	}
}

// Destinasi => gambar.
$terms = array(
	'yogyakarta'  => 'prambanan',
	'jawa-tengah' => 'borobudur',
	'jawa-timur'  => 'bromo',
	'bali'        => 'bali',
	'lombok'      => 'lombok',
);
foreach ( $terms as $slug => $img ) {
	$term = get_term_by( 'slug', $slug, 'destinasi' );
	$id   = $import( $img );
	if ( $term && $id ) {
		update_term_meta( $term->term_id, 'nl_image_id', $id );
	}
}

// Artikel => gambar (pakai cadangan bila gambar utama belum ada).
$posts = array(
	'tips-sunrise-borobudur'        => array( 'hero-jogja' ),
	'checklist-barang-bawaan-bromo' => array( 'bromo' ),
	'study-tour-hemat'              => array( 'malioboro', 'merapi' ),
);
foreach ( $posts as $slug => $imgs ) {
	$post = get_page_by_path( $slug, OBJECT, 'post' );
	foreach ( $imgs as $img ) {
		$id = $import( $img );
		if ( $post && $id ) {
			set_post_thumbnail( $post->ID, $id );
			break;
		}
	}
}

$hero = $import( 'hero-jogja' );
if ( $hero ) {
	set_theme_mod( 'nl_hero_image_id', $hero );
}

// Gambar yang belum ada (untuk dibuat berikutnya).
$missing = array_filter( array_keys( $nl_alt ), fn( $n ) => ! file_exists( $dir . '/' . $n . '.jpg' ) );
WP_CLI::success( 'Gambar terpasang. Belum ada: ' . ( $missing ? implode( ', ', $missing ) : '-' ) );

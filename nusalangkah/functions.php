<?php
/**
 * Nusa Langkah: berkas utama tema.
 *
 * Setiap fitur dipisah per berkas di folder inc/ supaya mudah dirawat.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

define( 'NL_VERSION', '1.0.0' );
define( 'NL_DIR', get_template_directory() );
define( 'NL_URI', get_template_directory_uri() );

require NL_DIR . '/inc/setup.php';          // Dukungan tema, menu, ukuran gambar, aset.
require NL_DIR . '/inc/post-types.php';     // CPT paket & testimoni, taksonomi destinasi.
require NL_DIR . '/inc/meta-boxes.php';     // Field detail paket (harga, durasi, itinerary, dst.).
require NL_DIR . '/inc/query.php';          // Filter & urutan arsip paket.
require NL_DIR . '/inc/inquiry.php';        // Form permintaan penawaran + penyimpanan.
require NL_DIR . '/inc/customizer.php';     // Nomor WhatsApp, teks hero, kontak.
require NL_DIR . '/inc/template-tags.php';  // Fungsi bantu tampilan.
require NL_DIR . '/inc/seo.php';            // Meta description, Open Graph, JSON-LD.

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require NL_DIR . '/inc/cli-seed.php';   // Perintah `wp nusalangkah seed` untuk konten demo.
}

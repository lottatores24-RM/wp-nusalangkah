<?php
/**
 * Pengaturan dasar tema dan pemuatan aset.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

add_action( 'after_setup_theme', 'nl_setup' );
/**
 * Mendaftarkan fitur yang didukung tema.
 */
function nl_setup() {
	load_theme_textdomain( 'nusalangkah', NL_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 220,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Menu Utama', 'nusalangkah' ),
			'footer'  => __( 'Menu Footer', 'nusalangkah' ),
		)
	);

	// Ringkasan halaman dipakai sebagai teks pembuka di header halaman.
	add_post_type_support( 'page', 'excerpt' );

	// Rasio 3:2 untuk kartu paket, 16:9 untuk hero halaman detail.
	add_image_size( 'nl-card', 720, 480, true );
	add_image_size( 'nl-hero', 1920, 1080, true );
}

add_action( 'wp_enqueue_scripts', 'nl_assets' );
/**
 * Memuat CSS & JS. Tanpa jQuery; skrip dimuat dengan strategi defer.
 */
function nl_assets() {
	$css = NL_DIR . '/assets/css/main.css';
	$js  = NL_DIR . '/assets/js/main.js';

	wp_enqueue_style( 'nl-main', NL_URI . '/assets/css/main.css', array(), (string) filemtime( $css ) );
	wp_enqueue_script(
		'nl-main',
		NL_URI . '/assets/js/main.js',
		array(),
		(string) filemtime( $js ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}

add_action( 'wp_enqueue_scripts', 'nl_trim_frontend', 100 );
/**
 * Mengurangi aset bawaan yang tidak dipakai tema (lebih ringan).
 */
function nl_trim_frontend() {
	if ( ! is_singular( 'post' ) ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	}
}

// Emoji script bawaan WordPress tidak diperlukan.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );

add_filter( 'excerpt_length', fn() => 22 );
add_filter( 'excerpt_more', fn() => '…' );

add_filter( 'body_class', 'nl_body_class' );
/**
 * Menandai halaman depan agar header bisa transparan di atas hero.
 *
 * @param string[] $classes Kelas body.
 * @return string[]
 */
function nl_body_class( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'has-hero';
	}
	return $classes;
}

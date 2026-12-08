<?php
/**
 * Custom post type & taksonomi.
 *
 * - paket      : paket wisata (publik, punya arsip /paket/)
 * - testimoni  : ulasan pelanggan (tidak punya halaman sendiri)
 * - destinasi  : taksonomi wilayah untuk paket
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'nl_register_content_types' );
/**
 * Mendaftarkan CPT dan taksonomi.
 */
function nl_register_content_types() {
	register_post_type(
		'paket',
		array(
			'labels'        => array(
				'name'               => __( 'Paket Wisata', 'nusalangkah' ),
				'singular_name'      => __( 'Paket Wisata', 'nusalangkah' ),
				'add_new_item'       => __( 'Tambah Paket Wisata', 'nusalangkah' ),
				'edit_item'          => __( 'Ubah Paket Wisata', 'nusalangkah' ),
				'all_items'          => __( 'Semua Paket', 'nusalangkah' ),
				'search_items'       => __( 'Cari Paket', 'nusalangkah' ),
				'not_found'          => __( 'Belum ada paket.', 'nusalangkah' ),
				'menu_name'          => __( 'Paket Wisata', 'nusalangkah' ),
			),
			'public'        => true,
			'has_archive'   => 'paket',
			'rewrite'       => array( 'slug' => 'paket', 'with_front' => false ),
			'menu_icon'     => 'dashicons-palmtree',
			'menu_position' => 5,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'show_in_rest'  => true,
		)
	);

	register_post_type(
		'testimoni',
		array(
			'labels'              => array(
				'name'          => __( 'Testimoni', 'nusalangkah' ),
				'singular_name' => __( 'Testimoni', 'nusalangkah' ),
				'add_new_item'  => __( 'Tambah Testimoni', 'nusalangkah' ),
				'edit_item'     => __( 'Ubah Testimoni', 'nusalangkah' ),
			),
			'public'              => false,
			'show_ui'             => true,
			'exclude_from_search' => true,
			'menu_icon'           => 'dashicons-format-quote',
			'menu_position'       => 6,
			'supports'            => array( 'title', 'editor' ),
			'show_in_rest'        => true,
		)
	);

	register_taxonomy(
		'destinasi',
		array( 'paket' ),
		array(
			'labels'            => array(
				'name'          => __( 'Destinasi', 'nusalangkah' ),
				'singular_name' => __( 'Destinasi', 'nusalangkah' ),
				'add_new_item'  => __( 'Tambah Destinasi', 'nusalangkah' ),
			),
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'destinasi', 'with_front' => false ),
		)
	);
}

add_action( 'after_switch_theme', 'nl_flush_rewrite' );
/**
 * Memperbarui permalink saat tema diaktifkan supaya /paket/ langsung bisa dibuka.
 */
function nl_flush_rewrite() {
	nl_register_content_types();
	flush_rewrite_rules();
}

<?php
/**
 * Pengaturan tema di Tampilan > Sesuaikan (Customizer).
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Nilai bawaan pengaturan tema.
 *
 * @return array<string,string>
 */
function nl_defaults() {
	return array(
		'nl_whatsapp'      => '6281234567890',
		'nl_email'         => 'halo@nusalangkah.test',
		'nl_alamat'        => 'Jl. Kaliurang Km 7, Sleman, Daerah Istimewa Yogyakarta',
		'nl_jam_buka'      => 'Senin–Sabtu, 08.00–20.00 WIB',
		'nl_hero_eyebrow'  => 'Tour & Travel Yogyakarta',
		'nl_hero_title'    => 'Jelajahi Indonesia dengan langkah yang lebih ringan',
		'nl_hero_subtitle' => 'Paket wisata Jogja, Jawa Tengah, Bromo, dan Bali dengan itinerary jelas, harga transparan, dan pemandu lokal yang paham setiap sudutnya.',
		'nl_instagram'     => 'https://instagram.com/',
		'nl_tiktok'        => 'https://tiktok.com/',
	);
}

/**
 * Mengambil satu pengaturan tema dengan nilai bawaan.
 *
 * @param string $key Kunci pengaturan.
 * @return string
 */
function nl_opt( $key ) {
	$defaults = nl_defaults();
	return (string) get_theme_mod( $key, $defaults[ $key ] ?? '' );
}

add_action( 'customize_register', 'nl_customize_register' );
/**
 * Mendaftarkan panel Customizer.
 *
 * @param WP_Customize_Manager $wp_customize Objek Customizer.
 */
function nl_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'nl_section',
		array(
			'title'    => __( 'Nusa Langkah: Kontak & Hero', 'nusalangkah' ),
			'priority' => 30,
		)
	);

	$fields = array(
		'nl_hero_eyebrow'  => array( __( 'Hero: teks kecil', 'nusalangkah' ), 'text', 'sanitize_text_field' ),
		'nl_hero_title'    => array( __( 'Hero: judul', 'nusalangkah' ), 'text', 'sanitize_text_field' ),
		'nl_hero_subtitle' => array( __( 'Hero: deskripsi', 'nusalangkah' ), 'textarea', 'sanitize_textarea_field' ),
		'nl_whatsapp'      => array( __( 'Nomor WhatsApp (format 62…)', 'nusalangkah' ), 'text', 'nl_wa_number' ),
		'nl_email'         => array( __( 'Email', 'nusalangkah' ), 'email', 'sanitize_email' ),
		'nl_alamat'        => array( __( 'Alamat kantor', 'nusalangkah' ), 'textarea', 'sanitize_textarea_field' ),
		'nl_jam_buka'      => array( __( 'Jam operasional', 'nusalangkah' ), 'text', 'sanitize_text_field' ),
		'nl_instagram'     => array( __( 'URL Instagram', 'nusalangkah' ), 'url', 'esc_url_raw' ),
		'nl_tiktok'        => array( __( 'URL TikTok', 'nusalangkah' ), 'url', 'esc_url_raw' ),
	);

	$wp_customize->add_setting(
		'nl_hero_image_id',
		array(
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Media_Control(
			$wp_customize,
			'nl_hero_image_id',
			array(
				'label'     => __( 'Hero: gambar latar', 'nusalangkah' ),
				'section'   => 'nl_section',
				'mime_type' => 'image',
			)
		)
	);

	$defaults = nl_defaults();
	foreach ( $fields as $id => $f ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $defaults[ $id ],
				'sanitize_callback' => $f[2],
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $f[0],
				'section' => 'nl_section',
				'type'    => $f[1],
			)
		);
	}
}

/**
 * Menormalkan nomor WhatsApp ke format internasional 62xxxx.
 *
 * @param string $number Nomor mentah.
 * @return string
 */
function nl_wa_number( $number ) {
	$digits = preg_replace( '/\D/', '', (string) $number );
	if ( str_starts_with( $digits, '0' ) ) {
		$digits = '62' . substr( $digits, 1 );
	}
	return ( strlen( $digits ) >= 10 && strlen( $digits ) <= 15 ) ? $digits : '';
}

<?php
/**
 * Field detail paket wisata dan testimoni.
 *
 * Semua field didaftarkan dengan register_post_meta() (punya sanitize_callback
 * dan auth_callback), sehingga aman dipakai lewat meta box maupun REST API.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

/**
 * Definisi field paket: kunci => [label, tipe, petunjuk].
 *
 * @return array<string, array{0:string,1:string,2:string}>
 */
function nl_paket_fields() {
	return array(
		'_nl_harga'         => array( __( 'Harga mulai (Rp/orang)', 'nusalangkah' ), 'int', '1850000' ),
		'_nl_harga_coret'   => array( __( 'Harga normal / coret (opsional)', 'nusalangkah' ), 'int', '2100000' ),
		'_nl_durasi'        => array( __( 'Durasi', 'nusalangkah' ), 'text', '3 Hari 2 Malam' ),
		'_nl_titik_jemput'  => array( __( 'Titik jemput', 'nusalangkah' ), 'text', 'Bandara YIA / Stasiun Tugu' ),
		'_nl_peserta'       => array( __( 'Kapasitas peserta', 'nusalangkah' ), 'text', '2–15 orang' ),
		'_nl_rating'        => array( __( 'Rating (1–5)', 'nusalangkah' ), 'float', '4.8' ),
		'_nl_itinerary'     => array( __( 'Itinerary (satu baris per hari, format "Judul | Keterangan")', 'nusalangkah' ), 'lines', '' ),
		'_nl_termasuk'      => array( __( 'Termasuk (satu baris per item)', 'nusalangkah' ), 'lines', '' ),
		'_nl_tidak_termasuk' => array( __( 'Tidak termasuk (satu baris per item)', 'nusalangkah' ), 'lines', '' ),
		'_nl_unggulan'      => array( __( 'Tampilkan di beranda', 'nusalangkah' ), 'bool', '' ),
	);
}

/**
 * Membersihkan nilai sesuai tipe field.
 *
 * @param mixed  $value Nilai mentah.
 * @param string $type  Tipe field.
 * @return mixed
 */
function nl_sanitize_field( $value, $type ) {
	switch ( $type ) {
		case 'int':
			return absint( preg_replace( '/\D/', '', (string) $value ) );
		case 'float':
			return min( 5, max( 0, round( (float) str_replace( ',', '.', (string) $value ), 1 ) ) );
		case 'lines':
			return sanitize_textarea_field( (string) $value );
		case 'bool':
			return $value ? '1' : '';
		default:
			return sanitize_text_field( (string) $value );
	}
}

add_action( 'init', 'nl_register_meta' );
/**
 * Mendaftarkan post meta paket & testimoni.
 */
function nl_register_meta() {
	$rest_type = array(
		'int'   => 'integer',
		'float' => 'number',
		'bool'  => 'string',
		'lines' => 'string',
		'text'  => 'string',
	);

	foreach ( nl_paket_fields() as $key => $field ) {
		$type = $field[1];
		register_post_meta(
			'paket',
			$key,
			array(
				'type'              => $rest_type[ $type ],
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => fn( $v ) => nl_sanitize_field( $v, $type ),
				'auth_callback'     => fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
			)
		);
	}

	foreach ( array( '_nl_asal', '_nl_paket_diikuti' ) as $key ) {
		register_post_meta(
			'testimoni',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
			)
		);
	}
}

add_action( 'add_meta_boxes', 'nl_add_meta_boxes' );
/**
 * Menambahkan meta box di editor.
 */
function nl_add_meta_boxes() {
	add_meta_box( 'nl_paket_detail', __( 'Detail Paket', 'nusalangkah' ), 'nl_render_paket_box', 'paket', 'normal', 'high' );
	add_meta_box( 'nl_testimoni_detail', __( 'Info Pelanggan', 'nusalangkah' ), 'nl_render_testimoni_box', 'testimoni', 'side' );
}

/**
 * Menampilkan form meta box paket.
 *
 * @param WP_Post $post Paket yang sedang diedit.
 */
function nl_render_paket_box( $post ) {
	wp_nonce_field( 'nl_save_paket', 'nl_paket_nonce' );
	echo '<style>.nl-mb{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px 20px}.nl-mb p{margin:0}.nl-mb label{display:block;font-weight:600;margin-bottom:4px}.nl-mb input[type=text],.nl-mb textarea{width:100%}.nl-mb .wide{grid-column:1/-1}</style><div class="nl-mb">';

	foreach ( nl_paket_fields() as $key => $field ) {
		list( $label, $type, $hint ) = $field;
		$value = get_post_meta( $post->ID, $key, true );
		$id    = esc_attr( ltrim( $key, '_' ) );

		if ( 'lines' === $type ) {
			printf(
				'<p class="wide"><label for="%1$s">%2$s</label><textarea id="%1$s" name="%3$s" rows="5">%4$s</textarea></p>',
				$id,
				esc_html( $label ),
				esc_attr( $key ),
				esc_textarea( $value )
			);
		} elseif ( 'bool' === $type ) {
			printf(
				'<p><label><input type="checkbox" name="%1$s" value="1" %2$s> %3$s</label></p>',
				esc_attr( $key ),
				checked( $value, '1', false ),
				esc_html( $label )
			);
		} else {
			printf(
				'<p><label for="%1$s">%2$s</label><input type="text" id="%1$s" name="%3$s" value="%4$s" placeholder="%5$s" inputmode="%6$s"></p>',
				$id,
				esc_html( $label ),
				esc_attr( $key ),
				esc_attr( $value ),
				esc_attr( $hint ),
				'text' === $type ? 'text' : 'decimal'
			);
		}
	}
	echo '</div>';
}

/**
 * Menampilkan form meta box testimoni.
 *
 * @param WP_Post $post Testimoni yang sedang diedit.
 */
function nl_render_testimoni_box( $post ) {
	wp_nonce_field( 'nl_save_testimoni', 'nl_testimoni_nonce' );
	printf(
		'<p><label for="nl_asal"><strong>%1$s</strong></label><br><input type="text" class="widefat" id="nl_asal" name="_nl_asal" value="%2$s"></p>
		<p><label for="nl_paket_diikuti"><strong>%3$s</strong></label><br><input type="text" class="widefat" id="nl_paket_diikuti" name="_nl_paket_diikuti" value="%4$s"></p>',
		esc_html__( 'Asal kota', 'nusalangkah' ),
		esc_attr( get_post_meta( $post->ID, '_nl_asal', true ) ),
		esc_html__( 'Paket yang diikuti', 'nusalangkah' ),
		esc_attr( get_post_meta( $post->ID, '_nl_paket_diikuti', true ) )
	);
}

add_action( 'save_post_paket', 'nl_save_paket_meta', 10, 2 );
/**
 * Menyimpan meta paket: cek nonce, autosave, dan hak akses dulu.
 *
 * @param int     $post_id ID paket.
 * @param WP_Post $post    Objek paket.
 */
function nl_save_paket_meta( $post_id, $post ) {
	if ( ! isset( $_POST['nl_paket_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nl_paket_nonce'] ), 'nl_save_paket' ) ) {
		return;
	}
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( nl_paket_fields() as $key => $field ) {
		$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- disanitasi lewat register_post_meta.
		if ( '' === $raw && 'bool' !== $field[1] && 'int' !== $field[1] ) {
			delete_post_meta( $post_id, $key );
			continue;
		}
		update_post_meta( $post_id, $key, $raw );
	}
}

add_action( 'save_post_testimoni', 'nl_save_testimoni_meta' );
/**
 * Menyimpan meta testimoni.
 *
 * @param int $post_id ID testimoni.
 */
function nl_save_testimoni_meta( $post_id ) {
	if ( ! isset( $_POST['nl_testimoni_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nl_testimoni_nonce'] ), 'nl_save_testimoni' ) ) {
		return;
	}
	if ( wp_is_post_autosave( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	foreach ( array( '_nl_asal', '_nl_paket_diikuti' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
	}
}

/* Kolom harga & durasi di daftar paket (admin). */
add_filter(
	'manage_paket_posts_columns',
	function ( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['nl_harga']  = __( 'Harga', 'nusalangkah' );
				$new['nl_durasi'] = __( 'Durasi', 'nusalangkah' );
				$new['nl_unggul'] = __( 'Beranda', 'nusalangkah' );
			}
		}
		return $new;
	}
);

add_action(
	'manage_paket_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'nl_harga' === $col ) {
			echo esc_html( nl_rupiah( (int) get_post_meta( $post_id, '_nl_harga', true ) ) );
		} elseif ( 'nl_durasi' === $col ) {
			echo esc_html( get_post_meta( $post_id, '_nl_durasi', true ) );
		} elseif ( 'nl_unggul' === $col ) {
			echo get_post_meta( $post_id, '_nl_unggulan', true ) ? '★' : '–';
		}
	},
	10,
	2
);

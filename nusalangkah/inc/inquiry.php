<?php
/**
 * Form permintaan penawaran (inquiry).
 *
 * Alur: form -> admin-post.php -> validasi -> simpan sebagai CPT privat
 * "nl_inquiry" -> email notifikasi ke admin -> redirect dengan status.
 *
 * Pengamanan: nonce, honeypot, batas waktu isi minimum, rate limit per IP
 * (IP disimpan dalam bentuk hash), sanitasi + validasi tiap field, dan semua
 * keluaran di-escape.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

const NL_INQUIRY_LIMIT  = 3;   // Maks. kiriman per IP...
const NL_INQUIRY_WINDOW = 600; // ...dalam 10 menit.

add_action( 'init', 'nl_register_inquiry_type' );
/**
 * CPT privat untuk menyimpan permintaan masuk (hanya bisa dilihat admin).
 */
function nl_register_inquiry_type() {
	register_post_type(
		'nl_inquiry',
		array(
			'labels'          => array(
				'name'          => __( 'Permintaan Masuk', 'nusalangkah' ),
				'singular_name' => __( 'Permintaan', 'nusalangkah' ),
				'edit_item'     => __( 'Detail Permintaan', 'nusalangkah' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_rest'    => false,
			'menu_icon'       => 'dashicons-email-alt',
			'menu_position'   => 7,
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}

/**
 * Field form beserta label dan aturan.
 *
 * @return array<string, array{label:string, required:bool}>
 */
function nl_inquiry_fields() {
	return array(
		'nama'     => array( 'label' => __( 'Nama lengkap', 'nusalangkah' ), 'required' => true ),
		'email'    => array( 'label' => __( 'Email', 'nusalangkah' ), 'required' => true ),
		'whatsapp' => array( 'label' => __( 'No. WhatsApp', 'nusalangkah' ), 'required' => true ),
		'paket'    => array( 'label' => __( 'Paket yang diminati', 'nusalangkah' ), 'required' => false ),
		'tanggal'  => array( 'label' => __( 'Rencana berangkat', 'nusalangkah' ), 'required' => false ),
		'peserta'  => array( 'label' => __( 'Jumlah peserta', 'nusalangkah' ), 'required' => true ),
		'pesan'    => array( 'label' => __( 'Catatan', 'nusalangkah' ), 'required' => false ),
	);
}

/**
 * Hash IP pengunjung (IP asli tidak disimpan).
 *
 * @return string
 */
function nl_visitor_hash() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	return hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
}

/**
 * Membersihkan & memvalidasi input. Mengembalikan [data, errors].
 *
 * @param array $src Data mentah ($_POST).
 * @return array{0:array<string,string>,1:array<string,string>}
 */
function nl_validate_inquiry( array $src ) {
	$data = array(
		'nama'     => sanitize_text_field( wp_unslash( $src['nama'] ?? '' ) ),
		'email'    => sanitize_email( wp_unslash( $src['email'] ?? '' ) ),
		'whatsapp' => preg_replace( '/[^0-9+]/', '', (string) wp_unslash( $src['whatsapp'] ?? '' ) ),
		'paket'    => absint( $src['paket'] ?? 0 ),
		'tanggal'  => sanitize_text_field( wp_unslash( $src['tanggal'] ?? '' ) ),
		'peserta'  => absint( $src['peserta'] ?? 0 ),
		'pesan'    => sanitize_textarea_field( wp_unslash( $src['pesan'] ?? '' ) ),
	);

	$errors = array();
	if ( mb_strlen( $data['nama'] ) < 3 || mb_strlen( $data['nama'] ) > 80 ) {
		$errors['nama'] = __( 'Nama minimal 3 karakter.', 'nusalangkah' );
	}
	if ( ! is_email( $data['email'] ) ) {
		$errors['email'] = __( 'Format email tidak valid.', 'nusalangkah' );
	}
	if ( ! preg_match( '/^(\+62|62|0)8[0-9]{7,12}$/', $data['whatsapp'] ) ) {
		$errors['whatsapp'] = __( 'Gunakan nomor WhatsApp Indonesia, contoh 0812xxxxxxx.', 'nusalangkah' );
	}
	if ( $data['peserta'] < 1 || $data['peserta'] > 200 ) {
		$errors['peserta'] = __( 'Jumlah peserta 1–200 orang.', 'nusalangkah' );
	}
	if ( $data['paket'] && 'paket' !== get_post_type( $data['paket'] ) ) {
		$data['paket'] = 0;
	}
	if ( $data['tanggal'] ) {
		$d = DateTime::createFromFormat( 'Y-m-d', $data['tanggal'] );
		if ( ! $d || $d->format( 'Y-m-d' ) !== $data['tanggal'] || $data['tanggal'] < wp_date( 'Y-m-d' ) ) {
			$errors['tanggal'] = __( 'Pilih tanggal yang belum lewat.', 'nusalangkah' );
		}
	}
	if ( mb_strlen( $data['pesan'] ) > 1500 ) {
		$errors['pesan'] = __( 'Catatan maksimal 1.500 karakter.', 'nusalangkah' );
	}

	return array( $data, $errors );
}

add_action( 'admin_post_nopriv_nl_inquiry', 'nl_handle_inquiry' );
add_action( 'admin_post_nl_inquiry', 'nl_handle_inquiry' );
/**
 * Memproses kiriman form.
 */
function nl_handle_inquiry() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/kontak/' );
	$back = remove_query_arg( array( 'nl_status' ), $back );

	$redirect = function ( $status, $extra = array() ) use ( $back ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'nl_status' => $status ), $extra ), $back ) . '#form-penawaran' );
		exit;
	};

	if ( ! isset( $_POST['nl_inquiry_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nl_inquiry_nonce'] ), 'nl_inquiry' ) ) {
		$redirect( 'expired' );
	}

	// Honeypot: field tersembunyi yang hanya diisi bot. Pura-pura sukses.
	if ( ! empty( $_POST['nl_website'] ) ) {
		$redirect( 'ok' );
	}

	// Form yang dikirim kurang dari 3 detik setelah dibuka kemungkinan bot.
	$started = absint( $_POST['nl_started'] ?? 0 );
	if ( $started && ( time() - $started ) < 3 ) {
		$redirect( 'ok' );
	}

	$rate_key = 'nl_rl_' . substr( nl_visitor_hash(), 0, 32 );
	$count    = (int) get_transient( $rate_key );
	if ( $count >= NL_INQUIRY_LIMIT ) {
		$redirect( 'limit' );
	}

	list( $data, $errors ) = nl_validate_inquiry( $_POST );
	if ( $errors ) {
		// Simpan sementara agar isian & pesan error bisa ditampilkan lagi.
		$token = wp_generate_password( 12, false );
		set_transient( 'nl_form_' . $token, array( 'data' => $data, 'errors' => $errors ), 5 * MINUTE_IN_SECONDS );
		$redirect( 'invalid', array( 'nl_t' => $token ) );
	}

	set_transient( $rate_key, $count + 1, NL_INQUIRY_WINDOW );

	$paket_title = $data['paket'] ? get_post_field( 'post_title', $data['paket'], 'raw' ) : __( 'Belum menentukan', 'nusalangkah' );
	$post_id     = wp_insert_post(
		array(
			'post_type'   => 'nl_inquiry',
			'post_status' => 'private',
			/* translators: 1: nama pengirim, 2: nama paket. */
			'post_title'  => sprintf( __( '%1$s — %2$s', 'nusalangkah' ), $data['nama'], $paket_title ),
		),
		true
	);

	if ( is_wp_error( $post_id ) ) {
		$redirect( 'error' );
	}

	foreach ( $data as $key => $value ) {
		update_post_meta( $post_id, '_nl_' . $key, $value );
	}
	update_post_meta( $post_id, '_nl_status', 'baru' );

	$body = '';
	foreach ( nl_inquiry_fields() as $key => $field ) {
		$value = 'paket' === $key ? $paket_title : $data[ $key ];
		$body .= $field['label'] . ': ' . ( '' === (string) $value ? '-' : $value ) . "\n";
	}
	$body .= "\n" . admin_url( 'post.php?post=' . $post_id . '&action=edit' );

	wp_mail(
		get_option( 'admin_email' ),
		/* translators: %s: nama pengirim. */
		sprintf( __( '[Permintaan Penawaran] %s', 'nusalangkah' ), $data['nama'] ),
		$body,
		array( 'Reply-To: ' . $data['nama'] . ' <' . $data['email'] . '>' )
	);

	$redirect( 'ok' );
}

/**
 * Mengambil isian & error sebelumnya (setelah validasi gagal).
 *
 * @return array{data:array, errors:array}
 */
function nl_inquiry_state() {
	$empty = array( 'data' => array(), 'errors' => array() );
	if ( empty( $_GET['nl_t'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- hanya membaca token tampilan.
		return $empty;
	}
	$token = preg_replace( '/[^A-Za-z0-9]/', '', sanitize_text_field( wp_unslash( $_GET['nl_t'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$state = get_transient( 'nl_form_' . $token );
	return is_array( $state ) ? $state : $empty;
}

add_shortcode( 'nl_form_penawaran', 'nl_inquiry_shortcode' );
/**
 * Shortcode [nl_form_penawaran paket="123"].
 *
 * @param array $atts Atribut shortcode.
 * @return string
 */
function nl_inquiry_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'paket' => 0 ), $atts, 'nl_form_penawaran' );
	ob_start();
	get_template_part( 'template-parts/inquiry-form', null, array( 'paket' => absint( $atts['paket'] ) ) );
	return ob_get_clean();
}

/* ---------- Tampilan admin untuk permintaan masuk ---------- */

add_action(
	'add_meta_boxes_nl_inquiry',
	function () {
		add_meta_box( 'nl_inquiry_detail', __( 'Isi Permintaan', 'nusalangkah' ), 'nl_render_inquiry_detail', 'nl_inquiry', 'normal', 'high' );
	}
);

/**
 * Menampilkan detail permintaan di admin (hanya baca).
 *
 * @param WP_Post $post Permintaan.
 */
function nl_render_inquiry_detail( $post ) {
	echo '<table class="widefat striped"><tbody>';
	foreach ( nl_inquiry_fields() as $key => $field ) {
		$value = get_post_meta( $post->ID, '_nl_' . $key, true );
		if ( 'paket' === $key ) {
			$value = $value ? get_the_title( (int) $value ) : '-';
		}
		printf( '<tr><th style="width:200px">%s</th><td>%s</td></tr>', esc_html( $field['label'] ), nl2br( esc_html( (string) $value ) ) );
	}
	$wa = nl_wa_number( (string) get_post_meta( $post->ID, '_nl_whatsapp', true ) );
	echo '</tbody></table>';
	if ( $wa ) {
		printf( '<p><a class="button button-primary" target="_blank" rel="noopener" href="%s">%s</a></p>', esc_url( 'https://wa.me/' . $wa ), esc_html__( 'Balas lewat WhatsApp', 'nusalangkah' ) );
	}
}

add_filter(
	'manage_nl_inquiry_posts_columns',
	fn( $cols ) => array(
		'cb'         => $cols['cb'],
		'title'      => __( 'Pengirim — Paket', 'nusalangkah' ),
		'nl_peserta' => __( 'Peserta', 'nusalangkah' ),
		'nl_tanggal' => __( 'Rencana', 'nusalangkah' ),
		'date'       => __( 'Masuk', 'nusalangkah' ),
	)
);

add_action(
	'manage_nl_inquiry_posts_custom_column',
	function ( $col, $post_id ) {
		if ( 'nl_peserta' === $col ) {
			echo esc_html( (string) get_post_meta( $post_id, '_nl_peserta', true ) );
		} elseif ( 'nl_tanggal' === $col ) {
			$t = get_post_meta( $post_id, '_nl_tanggal', true );
			echo esc_html( $t ? date_i18n( 'j M Y', strtotime( $t ) ) : '-' );
		}
	},
	10,
	2
);

add_action(
	'admin_menu',
	function () {
		$count = (int) wp_count_posts( 'nl_inquiry' )->private;
		if ( $count ) {
			global $menu;
			foreach ( $menu as $i => $item ) {
				if ( 'edit.php?post_type=nl_inquiry' === $item[2] ) {
					$menu[ $i ][0] .= ' <span class="awaiting-mod">' . absint( $count ) . '</span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
				}
			}
		}
	}
);

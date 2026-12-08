<?php
/**
 * Form permintaan penawaran.
 *
 * Argumen: paket (int) = ID paket yang dipilih otomatis.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

$nl_state  = nl_inquiry_state();
$nl_data   = $nl_state['data'];
$nl_errors = $nl_state['errors'];
$nl_status = isset( $_GET['nl_status'] ) ? sanitize_key( wp_unslash( $_GET['nl_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- hanya status tampilan.
$nl_paket  = (int) ( $nl_data['paket'] ?? ( $args['paket'] ?? 0 ) );

$nl_messages = array(
	'ok'      => array( 'success', __( 'Terima kasih! Permintaan Anda sudah kami terima. Tim kami akan menghubungi lewat WhatsApp maksimal 1×24 jam.', 'nusalangkah' ) ),
	'invalid' => array( 'error', __( 'Ada isian yang perlu diperbaiki. Silakan cek kolom yang ditandai.', 'nusalangkah' ) ),
	'expired' => array( 'error', __( 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu kirim kembali.', 'nusalangkah' ) ),
	'limit'   => array( 'error', __( 'Terlalu banyak kiriman dalam waktu singkat. Coba lagi 10 menit lagi atau hubungi kami lewat WhatsApp.', 'nusalangkah' ) ),
	'error'   => array( 'error', __( 'Terjadi kendala saat menyimpan. Silakan hubungi kami lewat WhatsApp.', 'nusalangkah' ) ),
);

$nl_pakets = get_posts(
	array(
		'post_type'      => 'paket',
		'posts_per_page' => 50,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	)
);

$nl_val = fn( $key ) => isset( $nl_data[ $key ] ) ? (string) $nl_data[ $key ] : '';
$nl_err = function ( $key ) use ( $nl_errors ) {
	if ( isset( $nl_errors[ $key ] ) ) {
		printf( '<span class="field-error" id="err-%1$s">%2$s</span>', esc_attr( $key ), esc_html( $nl_errors[ $key ] ) );
	}
};
$nl_aria = fn( $key ) => isset( $nl_errors[ $key ] ) ? ' aria-invalid="true" aria-describedby="err-' . esc_attr( $key ) . '"' : '';
?>
<form class="inquiry-form" id="form-penawaran" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" novalidate data-inquiry>
	<?php if ( isset( $nl_messages[ $nl_status ] ) ) : ?>
		<div class="notice notice-<?php echo esc_attr( $nl_messages[ $nl_status ][0] ); ?>" role="status"><?php echo esc_html( $nl_messages[ $nl_status ][1] ); ?></div>
	<?php endif; ?>

	<input type="hidden" name="action" value="nl_inquiry">
	<input type="hidden" name="nl_started" value="<?php echo esc_attr( (string) time() ); ?>">
	<?php wp_nonce_field( 'nl_inquiry', 'nl_inquiry_nonce' ); ?>

	<div class="hp-field" aria-hidden="true">
		<label for="nl_website">Website</label>
		<input type="text" id="nl_website" name="nl_website" tabindex="-1" autocomplete="off">
	</div>

	<div class="form-grid">
		<p class="field">
			<label for="f-nama"><?php esc_html_e( 'Nama lengkap', 'nusalangkah' ); ?> <span class="req">*</span></label>
			<input id="f-nama" name="nama" type="text" required minlength="3" maxlength="80" autocomplete="name" value="<?php echo esc_attr( $nl_val( 'nama' ) ); ?>"<?php echo $nl_aria( 'nama' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php $nl_err( 'nama' ); ?>
		</p>
		<p class="field">
			<label for="f-wa"><?php esc_html_e( 'No. WhatsApp', 'nusalangkah' ); ?> <span class="req">*</span></label>
			<input id="f-wa" name="whatsapp" type="tel" required inputmode="tel" autocomplete="tel" placeholder="0812xxxxxxx" pattern="(\+62|62|0)8[0-9]{7,12}" value="<?php echo esc_attr( $nl_val( 'whatsapp' ) ); ?>"<?php echo $nl_aria( 'whatsapp' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php $nl_err( 'whatsapp' ); ?>
		</p>
		<p class="field">
			<label for="f-email"><?php esc_html_e( 'Email', 'nusalangkah' ); ?> <span class="req">*</span></label>
			<input id="f-email" name="email" type="email" required autocomplete="email" value="<?php echo esc_attr( $nl_val( 'email' ) ); ?>"<?php echo $nl_aria( 'email' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php $nl_err( 'email' ); ?>
		</p>
		<p class="field">
			<label for="f-peserta"><?php esc_html_e( 'Jumlah peserta', 'nusalangkah' ); ?> <span class="req">*</span></label>
			<input id="f-peserta" name="peserta" type="number" required min="1" max="200" value="<?php echo esc_attr( $nl_val( 'peserta' ) ? $nl_val( 'peserta' ) : '2' ); ?>"<?php echo $nl_aria( 'peserta' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php $nl_err( 'peserta' ); ?>
		</p>
		<p class="field">
			<label for="f-paket"><?php esc_html_e( 'Paket yang diminati', 'nusalangkah' ); ?></label>
			<select id="f-paket" name="paket">
				<option value="0"><?php esc_html_e( 'Belum menentukan / custom trip', 'nusalangkah' ); ?></option>
				<?php foreach ( $nl_pakets as $nl_item ) : ?>
					<option value="<?php echo esc_attr( (string) $nl_item->ID ); ?>" <?php selected( $nl_paket, $nl_item->ID ); ?>><?php echo esc_html( get_the_title( $nl_item ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<p class="field">
			<label for="f-tanggal"><?php esc_html_e( 'Rencana berangkat', 'nusalangkah' ); ?></label>
			<input id="f-tanggal" name="tanggal" type="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>" value="<?php echo esc_attr( $nl_val( 'tanggal' ) ); ?>"<?php echo $nl_aria( 'tanggal' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
			<?php $nl_err( 'tanggal' ); ?>
		</p>
		<p class="field field-wide">
			<label for="f-pesan"><?php esc_html_e( 'Catatan (opsional)', 'nusalangkah' ); ?></label>
			<textarea id="f-pesan" name="pesan" rows="4" maxlength="1500" placeholder="<?php esc_attr_e( 'Contoh: rombongan kantor, butuh bus 1, ada peserta lansia.', 'nusalangkah' ); ?>"<?php echo $nl_aria( 'pesan' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_textarea( $nl_val( 'pesan' ) ); ?></textarea>
			<?php $nl_err( 'pesan' ); ?>
		</p>
	</div>

	<div class="form-foot">
		<p class="form-note"><?php echo nl_icon( 'shield' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Data Anda hanya dipakai untuk menyusun penawaran.', 'nusalangkah' ); ?></p>
		<button class="btn btn-primary" type="submit" data-submit><?php esc_html_e( 'Kirim Permintaan', 'nusalangkah' ); ?></button>
	</div>
</form>

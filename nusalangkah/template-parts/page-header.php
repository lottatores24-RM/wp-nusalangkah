<?php
/**
 * Judul halaman bagian atas (untuk semua halaman selain beranda).
 *
 * Argumen: title, lead (opsional).
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="page-hero">
	<div class="container">
		<?php nl_breadcrumb(); ?>
		<h1><?php echo esc_html( $args['title'] ?? '' ); ?></h1>
		<?php if ( ! empty( $args['lead'] ) ) : ?>
			<p class="page-lead"><?php echo esc_html( $args['lead'] ); ?></p>
		<?php endif; ?>
	</div>
</section>

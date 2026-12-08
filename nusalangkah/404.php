<?php
/**
 * Halaman tidak ditemukan.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<section class="section notfound">
	<div class="container container-narrow">
		<p class="notfound-code">404</p>
		<h1><?php esc_html_e( 'Sepertinya Anda tersesat', 'nusalangkah' ); ?></h1>
		<p><?php esc_html_e( 'Halaman yang dicari tidak ada atau sudah dipindah. Tenang, pemandu kami siap mengantar kembali.', 'nusalangkah' ); ?></p>
		<p class="notfound-actions">
			<a class="btn btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Kembali ke Beranda', 'nusalangkah' ); ?></a>
			<a class="btn btn-outline" href="<?php echo esc_url( get_post_type_archive_link( 'paket' ) ); ?>"><?php esc_html_e( 'Lihat Paket Wisata', 'nusalangkah' ); ?></a>
		</p>
	</div>
</section>
<?php
get_footer();

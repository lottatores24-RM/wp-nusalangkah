<?php
/**
 * Template cadangan: daftar artikel blog, kategori, dan hasil pencarian.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( is_search() ) {
	/* translators: %s: kata kunci. */
	$nl_title = sprintf( __( 'Hasil pencarian: %s', 'nusalangkah' ), get_search_query() );
	$nl_lead  = '';
} elseif ( is_archive() ) {
	$nl_title = wp_strip_all_tags( get_the_archive_title() );
	$nl_lead  = wp_strip_all_tags( get_the_archive_description() );
} else {
	$nl_blog  = (int) get_option( 'page_for_posts' );
	$nl_title = $nl_blog ? get_the_title( $nl_blog ) : __( 'Jurnal Perjalanan', 'nusalangkah' );
	$nl_lead  = __( 'Tips, panduan, dan cerita dari perjalanan kami di berbagai sudut Indonesia.', 'nusalangkah' );
}

get_template_part(
	'template-parts/page-header',
	null,
	array(
		'title' => $nl_title,
		'lead'  => $nl_lead,
	)
);
?>
<section class="section section-tight">
	<div class="container">
		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'paket' === get_post_type() ? 'template-parts/card-paket' : 'template-parts/card-post' );
				endwhile;
				?>
			</div>
			<?php nl_pagination(); ?>
		<?php else : ?>
			<div class="empty-state">
				<h2><?php esc_html_e( 'Belum ada konten di sini', 'nusalangkah' ); ?></h2>
				<?php get_search_form(); ?>
			</div>
		<?php endif; ?>
	</div>
</section>
<?php
get_footer();

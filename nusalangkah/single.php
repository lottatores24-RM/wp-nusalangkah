<?php
/**
 * Artikel blog.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$nl_minutes = max( 1, (int) ceil( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) );
	?>
	<article <?php post_class( 'article' ); ?>>
		<header class="article-head container container-narrow">
			<?php nl_breadcrumb(); ?>
			<h1><?php the_title(); ?></h1>
			<p class="article-meta">
				<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
				<span aria-hidden="true">·</span>
				<?php
				/* translators: %d: menit baca. */
				printf( esc_html__( '%d menit baca', 'nusalangkah' ), (int) $nl_minutes );
				?>
			</p>
		</header>
		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="article-cover container"><?php the_post_thumbnail( 'nl-hero', array( 'loading' => 'eager' ) ); ?></figure>
		<?php endif; ?>
		<div class="prose container container-narrow">
			<?php the_content(); ?>
		</div>
		<aside class="container container-narrow">
			<div class="inline-cta">
				<div>
					<strong><?php esc_html_e( 'Siap berangkat?', 'nusalangkah' ); ?></strong>
					<p><?php esc_html_e( 'Lihat paket wisata yang sudah termasuk transportasi, tiket, dan pemandu.', 'nusalangkah' ); ?></p>
				</div>
				<a class="btn btn-primary" href="<?php echo esc_url( get_post_type_archive_link( 'paket' ) ); ?>"><?php esc_html_e( 'Lihat Paket', 'nusalangkah' ); ?></a>
			</div>
		</aside>
	</article>
	<?php
endwhile;

get_footer();

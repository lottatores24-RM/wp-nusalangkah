<?php
/**
 * Halaman statis (Tentang, Kontak, dll.).
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	get_template_part(
		'template-parts/page-header',
		null,
		array(
			'title' => get_the_title(),
			'lead'  => has_excerpt() ? get_the_excerpt() : '',
		)
	);
	?>
	<section class="section section-tight">
		<div class="prose container container-narrow">
			<?php the_content(); ?>
		</div>
	</section>
	<?php
endwhile;

get_footer();

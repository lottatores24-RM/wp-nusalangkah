<?php
/**
 * Kartu artikel blog.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;
?>
<article <?php post_class( 'card-post' ); ?>>
	<a class="card-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php nl_thumb( get_the_ID(), 'nl-card' ); ?>
	</a>
	<div class="card-body">
		<div class="card-meta">
			<?php
			$nl_cat = get_the_category();
			if ( $nl_cat ) :
				?>
				<span class="tag"><?php echo esc_html( $nl_cat[0]->name ); ?></span>
			<?php endif; ?>
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
		</div>
		<h3 class="card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="card-excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
	</div>
</article>

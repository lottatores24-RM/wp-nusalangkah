<?php
/**
 * Kartu paket wisata (dipakai di beranda, arsip, dan paket terkait).
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

$nl_id = get_the_ID();
$nl_p  = nl_paket( $nl_id );
?>
<article <?php post_class( 'card-paket' ); ?>>
	<a class="card-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php nl_thumb( $nl_id, 'nl-card' ); ?>
		<?php if ( $nl_p['coret'] > $nl_p['harga'] && $nl_p['harga'] ) : ?>
			<span class="badge badge-promo">
				<?php
				/* translators: %d: persen diskon. */
				printf( esc_html__( 'Hemat %d%%', 'nusalangkah' ), (int) round( 100 - ( $nl_p['harga'] / $nl_p['coret'] * 100 ) ) );
				?>
			</span>
		<?php endif; ?>
		<?php if ( $nl_p['lokasi'] ) : ?>
			<span class="badge badge-loc"><?php echo nl_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $nl_p['lokasi']->name ); ?></span>
		<?php endif; ?>
	</a>
	<div class="card-body">
		<div class="card-meta">
			<?php if ( $nl_p['durasi'] ) : ?>
				<span><?php echo nl_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $nl_p['durasi'] ); ?></span>
			<?php endif; ?>
			<?php if ( $nl_p['rating'] ) : ?>
				<span class="rating"><?php echo nl_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( number_format_i18n( $nl_p['rating'], 1 ) ); ?></span>
			<?php endif; ?>
		</div>
		<h3 class="card-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<p class="card-excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<div class="card-foot">
			<div class="price">
				<span class="price-label"><?php esc_html_e( 'Mulai', 'nusalangkah' ); ?></span>
				<?php if ( $nl_p['coret'] > $nl_p['harga'] ) : ?>
					<del><?php echo esc_html( nl_rupiah( $nl_p['coret'] ) ); ?></del>
				<?php endif; ?>
				<strong><?php echo esc_html( nl_rupiah( $nl_p['harga'] ) ); ?></strong><span class="price-unit">/<?php esc_html_e( 'orang', 'nusalangkah' ); ?></span>
			</div>
			<a class="btn-icon" href="<?php the_permalink(); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: nama paket */ __( 'Lihat detail %s', 'nusalangkah' ), get_the_title() ) ); ?>"><?php echo nl_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		</div>
	</div>
</article>

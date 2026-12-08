<?php
/**
 * Detail paket wisata.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$nl_id        = get_the_ID();
	$nl_p         = nl_paket( $nl_id );
	$nl_itinerary = nl_lines( $nl_id, '_nl_itinerary' );
	$nl_incl      = nl_lines( $nl_id, '_nl_termasuk' );
	$nl_excl      = nl_lines( $nl_id, '_nl_tidak_termasuk' );
	/* translators: %s: nama paket. */
	$nl_wa_text = sprintf( __( 'Halo Nusa Langkah, saya tertarik dengan paket "%s". Boleh minta info jadwal dan harganya?', 'nusalangkah' ), get_the_title() );
	?>

	<section class="trip-hero">
		<div class="trip-hero-media" aria-hidden="true">
			<?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail(
					'nl-hero',
					array(
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'alt'           => '',
					)
				);
			}
			?>
		</div>
		<div class="container trip-hero-inner">
			<?php nl_breadcrumb(); ?>
			<?php if ( $nl_p['lokasi'] ) : ?>
				<a class="badge badge-loc" href="<?php echo esc_url( get_term_link( $nl_p['lokasi'] ) ); ?>"><?php echo nl_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $nl_p['lokasi']->name ); ?></a>
			<?php endif; ?>
			<h1><?php the_title(); ?></h1>
			<ul class="trip-facts">
				<?php if ( $nl_p['durasi'] ) : ?>
					<li><?php echo nl_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $nl_p['durasi'] ); ?></li>
				<?php endif; ?>
				<?php if ( $nl_p['peserta'] ) : ?>
					<li><?php echo nl_icon( 'users' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $nl_p['peserta'] ); ?></li>
				<?php endif; ?>
				<?php if ( $nl_p['jemput'] ) : ?>
					<li><?php echo nl_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $nl_p['jemput'] ); ?></li>
				<?php endif; ?>
				<?php if ( $nl_p['rating'] ) : ?>
					<li><?php echo nl_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( number_format_i18n( $nl_p['rating'], 1 ) ); ?>/5</li>
				<?php endif; ?>
			</ul>
		</div>
	</section>

	<div class="container trip-layout">
		<article class="trip-content">
			<section class="trip-section">
				<h2><?php esc_html_e( 'Tentang paket ini', 'nusalangkah' ); ?></h2>
				<div class="prose"><?php the_content(); ?></div>
			</section>

			<?php if ( $nl_itinerary ) : ?>
				<section class="trip-section">
					<h2><?php esc_html_e( 'Itinerary', 'nusalangkah' ); ?></h2>
					<ol class="timeline">
						<?php
						foreach ( $nl_itinerary as $nl_i => $nl_line ) :
							$nl_parts = array_map( 'trim', explode( '|', $nl_line, 2 ) );
							?>
							<li>
								<span class="timeline-day">
									<?php
									/* translators: %d: nomor hari. */
									printf( esc_html__( 'Hari %d', 'nusalangkah' ), (int) $nl_i + 1 );
									?>
								</span>
								<h3><?php echo esc_html( $nl_parts[0] ); ?></h3>
								<?php if ( ! empty( $nl_parts[1] ) ) : ?>
									<p><?php echo esc_html( $nl_parts[1] ); ?></p>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>

			<?php if ( $nl_incl || $nl_excl ) : ?>
				<section class="trip-section incl-grid">
					<?php if ( $nl_incl ) : ?>
						<div class="incl">
							<h2><?php esc_html_e( 'Termasuk', 'nusalangkah' ); ?></h2>
							<ul class="checklist">
								<?php foreach ( $nl_incl as $nl_item ) : ?>
									<li><?php echo nl_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $nl_item ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
					<?php if ( $nl_excl ) : ?>
						<div class="excl">
							<h2><?php esc_html_e( 'Tidak termasuk', 'nusalangkah' ); ?></h2>
							<ul class="checklist checklist-x">
								<?php foreach ( $nl_excl as $nl_item ) : ?>
									<li><?php echo nl_icon( 'x' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $nl_item ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<section class="trip-section" id="pesan">
				<h2><?php esc_html_e( 'Minta penawaran paket ini', 'nusalangkah' ); ?></h2>
				<p class="muted"><?php esc_html_e( 'Isi data singkat di bawah. Kami balas dengan harga final dan jadwal yang tersedia.', 'nusalangkah' ); ?></p>
				<?php get_template_part( 'template-parts/inquiry-form', null, array( 'paket' => $nl_id ) ); ?>
			</section>
		</article>

		<aside class="trip-aside">
			<div class="booking-card">
				<span class="price-label"><?php esc_html_e( 'Harga mulai', 'nusalangkah' ); ?></span>
				<?php if ( $nl_p['coret'] > $nl_p['harga'] ) : ?>
					<del><?php echo esc_html( nl_rupiah( $nl_p['coret'] ) ); ?></del>
				<?php endif; ?>
				<p class="booking-price"><?php echo esc_html( nl_rupiah( $nl_p['harga'] ) ); ?><span>/<?php esc_html_e( 'orang', 'nusalangkah' ); ?></span></p>
				<p class="booking-note"><?php esc_html_e( 'Harga untuk minimal 2 peserta. Makin banyak peserta, makin hemat.', 'nusalangkah' ); ?></p>
				<a class="btn btn-primary btn-block" href="#pesan"><?php echo nl_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Cek Jadwal & Pesan', 'nusalangkah' ); ?></a>
				<a class="btn btn-outline btn-block" href="<?php echo esc_url( nl_wa_link( $nl_wa_text ) ); ?>" target="_blank" rel="noopener"><?php echo nl_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Tanya via WhatsApp', 'nusalangkah' ); ?></a>
				<ul class="booking-perks">
					<li><?php echo nl_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'DP 30% untuk kunci jadwal', 'nusalangkah' ); ?></li>
					<li><?php echo nl_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Gratis ubah tanggal 1×', 'nusalangkah' ); ?></li>
					<li><?php echo nl_icon( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Bisa custom itinerary', 'nusalangkah' ); ?></li>
				</ul>
			</div>
		</aside>
	</div>

	<?php
	$nl_related_args = array(
		'post_type'      => 'paket',
		'posts_per_page' => 3,
		'post__not_in'   => array( $nl_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams
		'no_found_rows'  => true,
	);
	if ( $nl_p['lokasi'] ) {
		$nl_related_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => 'destinasi',
				'terms'    => $nl_p['lokasi']->term_id,
			),
		);
	}
	$nl_related = new WP_Query( $nl_related_args );
	if ( $nl_related->post_count < 2 ) {
		unset( $nl_related_args['tax_query'] );
		$nl_related = new WP_Query( $nl_related_args );
	}
	if ( $nl_related->have_posts() ) :
		?>
		<section class="section section-sand">
			<div class="container">
				<header class="section-head"><h2><?php esc_html_e( 'Paket lain yang mungkin Anda suka', 'nusalangkah' ); ?></h2></header>
				<div class="card-grid">
					<?php
					while ( $nl_related->have_posts() ) :
						$nl_related->the_post();
						get_template_part( 'template-parts/card-paket' );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<div class="mobile-book" data-mobile-book>
		<div>
			<span class="price-label"><?php esc_html_e( 'Mulai', 'nusalangkah' ); ?></span>
			<strong><?php echo esc_html( nl_rupiah( $nl_p['harga'] ) ); ?></strong>
		</div>
		<a class="btn btn-primary btn-sm" href="#pesan"><?php esc_html_e( 'Pesan', 'nusalangkah' ); ?></a>
	</div>

	<?php
endwhile;

get_footer();

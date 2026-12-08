<?php
/**
 * Halaman Kontak (slug "kontak"): info kontak + form permintaan penawaran.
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
			'lead'  => has_excerpt() ? get_the_excerpt() : __( 'Ceritakan rencana perjalanan Anda. Penawaran dan itinerary kami kirim gratis dalam 1×24 jam.', 'nusalangkah' ),
		)
	);
	?>
	<section class="section section-tight">
		<div class="container contact-layout">
			<div class="contact-form-card">
				<h2><?php esc_html_e( 'Form permintaan penawaran', 'nusalangkah' ); ?></h2>
				<?php get_template_part( 'template-parts/inquiry-form' ); ?>
			</div>
			<aside class="contact-info">
				<div class="prose"><?php the_content(); ?></div>
				<ul class="contact-list">
					<li><span class="feature-icon"><?php echo nl_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><div><strong>WhatsApp</strong><a href="<?php echo esc_url( nl_wa_link() ); ?>" target="_blank" rel="noopener">+<?php echo esc_html( nl_wa_number( nl_opt( 'nl_whatsapp' ) ) ); ?></a></div></li>
					<li><span class="feature-icon"><?php echo nl_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><div><strong>Email</strong><a href="mailto:<?php echo esc_attr( antispambot( nl_opt( 'nl_email' ) ) ); ?>"><?php echo esc_html( antispambot( nl_opt( 'nl_email' ) ) ); ?></a></div></li>
					<li><span class="feature-icon"><?php echo nl_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><div><strong><?php esc_html_e( 'Kantor', 'nusalangkah' ); ?></strong><span><?php echo esc_html( nl_opt( 'nl_alamat' ) ); ?></span></div></li>
					<li><span class="feature-icon"><?php echo nl_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><div><strong><?php esc_html_e( 'Jam operasional', 'nusalangkah' ); ?></strong><span><?php echo esc_html( nl_opt( 'nl_jam_buka' ) ); ?></span></div></li>
				</ul>
			</div>
		</div>
	</section>
	<?php
endwhile;

get_footer();

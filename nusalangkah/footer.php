<?php
/**
 * Footer situs.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

$destinasi = get_terms(
	array(
		'taxonomy'   => 'destinasi',
		'hide_empty' => true,
		'number'     => 5,
	)
);
?>
</main>

<footer class="site-footer">
	<div class="container footer-grid">
		<div class="footer-about">
			<a class="brand brand-light" href="<?php echo esc_url( home_url( '/' ) ); ?>">
				<svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="19" fill="#f2994a"/><path d="M5 27l9-11 6 7 5-5 10 9v2a19 19 0 0 1-30 0z" fill="#0b3b4f"/><circle cx="27" cy="12" r="3.2" fill="#fff6e8"/></svg>
				<span class="brand-text"><strong><?php bloginfo( 'name' ); ?></strong></span>
			</a>
			<p><?php esc_html_e( 'Teman perjalanan untuk keluarga, rombongan kantor, dan sekolah. Itinerary jelas, harga transparan, pemandu lokal berpengalaman.', 'nusalangkah' ); ?></p>
			<div class="socials">
				<a href="<?php echo esc_url( nl_opt( 'nl_instagram' ) ); ?>" target="_blank" rel="noopener" aria-label="Instagram"><?php echo nl_icon( 'insta' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a href="<?php echo esc_url( nl_opt( 'nl_tiktok' ) ); ?>" target="_blank" rel="noopener" aria-label="TikTok"><?php echo nl_icon( 'tiktok' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
				<a href="<?php echo esc_url( nl_wa_link() ); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?php echo nl_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			</div>
		</div>

		<div>
			<h2 class="footer-title"><?php esc_html_e( 'Destinasi', 'nusalangkah' ); ?></h2>
			<ul class="footer-links">
				<?php if ( $destinasi && ! is_wp_error( $destinasi ) ) : ?>
					<?php foreach ( $destinasi as $term ) : ?>
						<li><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>
		</div>

		<div>
			<h2 class="footer-title"><?php esc_html_e( 'Perusahaan', 'nusalangkah' ); ?></h2>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'footer-links',
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
		</div>

		<div>
			<h2 class="footer-title"><?php esc_html_e( 'Hubungi Kami', 'nusalangkah' ); ?></h2>
			<ul class="footer-contact">
				<li><?php echo nl_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( nl_opt( 'nl_alamat' ) ); ?></span></li>
				<li><?php echo nl_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="<?php echo esc_url( nl_wa_link() ); ?>" target="_blank" rel="noopener">+<?php echo esc_html( nl_wa_number( nl_opt( 'nl_whatsapp' ) ) ); ?></a></li>
				<li><?php echo nl_icon( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><a href="mailto:<?php echo esc_attr( antispambot( nl_opt( 'nl_email' ) ) ); ?>"><?php echo esc_html( antispambot( nl_opt( 'nl_email' ) ) ); ?></a></li>
				<li><?php echo nl_icon( 'clock' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( nl_opt( 'nl_jam_buka' ) ); ?></span></li>
			</ul>
		</div>
	</div>

	<div class="container footer-bottom">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'Brand fiktif untuk proyek portofolio.', 'nusalangkah' ); ?></p>
		<p><?php esc_html_e( 'Tema custom WordPress oleh Riki Hamdan Sucipto', 'nusalangkah' ); ?></p>
	</div>
</footer>

<a class="wa-float" href="<?php echo esc_url( nl_wa_link() ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Chat WhatsApp', 'nusalangkah' ); ?>">
	<?php echo nl_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</a>

<?php wp_footer(); ?>
</body>
</html>

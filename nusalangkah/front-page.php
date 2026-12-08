<?php
/**
 * Beranda.
 *
 * Bagian: hero + pencarian, statistik, destinasi, paket unggulan, keunggulan,
 * testimoni, FAQ, CTA, dan artikel terbaru.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

get_header();

$nl_destinasi = get_terms(
	array(
		'taxonomy'   => 'destinasi',
		'hide_empty' => true,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
$nl_destinasi = is_wp_error( $nl_destinasi ) ? array() : $nl_destinasi;
$nl_hero_img  = get_theme_mod( 'nl_hero_image_id' );
?>

<section class="hero">
	<div class="hero-bg" aria-hidden="true">
		<?php
		if ( $nl_hero_img ) {
			echo wp_get_attachment_image(
				(int) $nl_hero_img,
				'nl-hero',
				false,
				array(
					'loading'       => 'eager',
					'fetchpriority' => 'high',
					'alt'           => '',
				)
			);
		}
		?>
	</div>
	<div class="container hero-inner">
		<p class="eyebrow"><?php echo esc_html( nl_opt( 'nl_hero_eyebrow' ) ); ?></p>
		<h1 class="hero-title"><?php echo esc_html( nl_opt( 'nl_hero_title' ) ); ?></h1>
		<p class="hero-sub"><?php echo esc_html( nl_opt( 'nl_hero_subtitle' ) ); ?></p>

		<form class="trip-search" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'paket' ) ); ?>" role="search" aria-label="<?php esc_attr_e( 'Cari paket wisata', 'nusalangkah' ); ?>">
			<label class="ts-field">
				<span class="ts-label"><?php echo nl_icon( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Destinasi', 'nusalangkah' ); ?></span>
				<select name="destinasi">
					<option value=""><?php esc_html_e( 'Semua destinasi', 'nusalangkah' ); ?></option>
					<?php foreach ( $nl_destinasi as $nl_term ) : ?>
						<option value="<?php echo esc_attr( $nl_term->slug ); ?>"><?php echo esc_html( $nl_term->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="ts-field">
				<span class="ts-label"><?php echo nl_icon( 'wallet' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Anggaran', 'nusalangkah' ); ?></span>
				<select name="budget">
					<option value=""><?php esc_html_e( 'Semua harga', 'nusalangkah' ); ?></option>
					<?php foreach ( nl_budget_options() as $nl_val => $nl_label ) : ?>
						<option value="<?php echo esc_attr( (string) $nl_val ); ?>"><?php echo esc_html( $nl_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="ts-field">
				<span class="ts-label"><?php echo nl_icon( 'star' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Urutkan', 'nusalangkah' ); ?></span>
				<select name="urut">
					<?php foreach ( nl_sort_options() as $nl_val => $nl_label ) : ?>
						<option value="<?php echo esc_attr( $nl_val ); ?>"><?php echo esc_html( $nl_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button class="btn btn-accent" type="submit"><?php esc_html_e( 'Cari Paket', 'nusalangkah' ); ?></button>
		</form>
	</div>
</section>

<section class="stats" aria-label="<?php esc_attr_e( 'Pencapaian', 'nusalangkah' ); ?>">
	<div class="container stats-grid">
		<div class="stat"><strong data-count="4800">4.800+</strong><span><?php esc_html_e( 'Peserta terlayani', 'nusalangkah' ); ?></span></div>
		<div class="stat"><strong data-count="320">320+</strong><span><?php esc_html_e( 'Trip rombongan & privat', 'nusalangkah' ); ?></span></div>
		<div class="stat"><strong>4,9/5</strong><span><?php esc_html_e( 'Rata-rata ulasan', 'nusalangkah' ); ?></span></div>
		<div class="stat"><strong>24/7</strong><span><?php esc_html_e( 'Pendampingan selama trip', 'nusalangkah' ); ?></span></div>
	</div>
</section>

<?php if ( $nl_destinasi ) : ?>
<section class="section">
	<div class="container">
		<header class="section-head">
			<p class="eyebrow"><?php esc_html_e( 'Destinasi Favorit', 'nusalangkah' ); ?></p>
			<h2><?php esc_html_e( 'Mau liburan ke mana kali ini?', 'nusalangkah' ); ?></h2>
		</header>
		<div class="dest-grid">
			<?php
			foreach ( array_slice( $nl_destinasi, 0, 5 ) as $nl_i => $nl_term ) :
				$nl_img = (int) get_term_meta( $nl_term->term_id, 'nl_image_id', true );
				?>
				<a class="dest-card<?php echo 0 === $nl_i ? ' dest-card-lg' : ''; ?>" href="<?php echo esc_url( get_term_link( $nl_term ) ); ?>">
					<?php
					if ( $nl_img ) {
						echo wp_get_attachment_image(
							$nl_img,
							0 === $nl_i ? 'nl-hero' : 'nl-card',
							false,
							array(
								'loading' => 'lazy',
								'alt'     => '',
							)
						);
					}
					?>
					<span class="dest-info">
						<strong><?php echo esc_html( $nl_term->name ); ?></strong>
						<span>
							<?php
							/* translators: %s: jumlah paket. */
							echo esc_html( sprintf( _n( '%s paket', '%s paket', $nl_term->count, 'nusalangkah' ), number_format_i18n( $nl_term->count ) ) );
							?>
						</span>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
$nl_featured = new WP_Query(
	array(
		'post_type'      => 'paket',
		'posts_per_page' => 6,
		'meta_key'       => '_nl_unggulan', // phpcs:ignore WordPress.DB.SlowDBQuery
		'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery
		'no_found_rows'  => true,
	)
);
if ( $nl_featured->have_posts() ) :
	?>
<section class="section section-sand">
	<div class="container">
		<header class="section-head section-head-row">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'Paket Pilihan', 'nusalangkah' ); ?></p>
				<h2><?php esc_html_e( 'Paket paling sering dipesan bulan ini', 'nusalangkah' ); ?></h2>
			</div>
			<a class="link-arrow" href="<?php echo esc_url( get_post_type_archive_link( 'paket' ) ); ?>"><?php esc_html_e( 'Lihat semua paket', 'nusalangkah' ); ?> <?php echo nl_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		</header>
		<div class="card-grid">
			<?php
			while ( $nl_featured->have_posts() ) :
				$nl_featured->the_post();
				get_template_part( 'template-parts/card-paket' );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section">
	<div class="container why">
		<header class="section-head">
			<p class="eyebrow"><?php esc_html_e( 'Kenapa Nusa Langkah', 'nusalangkah' ); ?></p>
			<h2><?php esc_html_e( 'Liburan tenang dari pemesanan sampai pulang', 'nusalangkah' ); ?></h2>
			<p class="section-lead"><?php esc_html_e( 'Kami mengurus detail yang bikin repot, supaya Anda cukup menikmati perjalanan bersama orang terdekat.', 'nusalangkah' ); ?></p>
		</header>
		<div class="feature-grid">
			<?php
			$nl_features = array(
				array( 'wallet', __( 'Harga transparan', 'nusalangkah' ), __( 'Rincian termasuk & tidak termasuk ditulis jelas sejak awal. Tanpa biaya tersembunyi.', 'nusalangkah' ) ),
				array( 'map', __( 'Itinerary fleksibel', 'nusalangkah' ), __( 'Jadwal bisa disesuaikan dengan ritme keluarga, lansia, atau kebutuhan rombongan kantor.', 'nusalangkah' ) ),
				array( 'users', __( 'Pemandu lokal', 'nusalangkah' ), __( 'Pemandu bersertifikat yang lahir dan besar di destinasi, bukan sekadar membaca naskah.', 'nusalangkah' ) ),
				array( 'shield', __( 'Aman & berasuransi', 'nusalangkah' ), __( 'Armada terawat, sopir berpengalaman, dan asuransi perjalanan untuk setiap peserta.', 'nusalangkah' ) ),
			);
			foreach ( $nl_features as $nl_f ) :
				?>
				<div class="feature">
					<span class="feature-icon"><?php echo nl_icon( $nl_f[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<h3><?php echo esc_html( $nl_f[1] ); ?></h3>
					<p><?php echo esc_html( $nl_f[2] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php
$nl_testi = new WP_Query(
	array(
		'post_type'      => 'testimoni',
		'posts_per_page' => 3,
		'no_found_rows'  => true,
	)
);
if ( $nl_testi->have_posts() ) :
	?>
<section class="section section-dark">
	<div class="container">
		<header class="section-head">
			<p class="eyebrow"><?php esc_html_e( 'Kata Mereka', 'nusalangkah' ); ?></p>
			<h2><?php esc_html_e( 'Cerita dari peserta trip kami', 'nusalangkah' ); ?></h2>
		</header>
		<div class="testi-grid">
			<?php
			while ( $nl_testi->have_posts() ) :
				$nl_testi->the_post();
				$nl_name = get_the_title();
				?>
				<figure class="testi">
					<div class="testi-stars" aria-label="<?php esc_attr_e( 'Bintang 5', 'nusalangkah' ); ?>"><?php echo str_repeat( nl_icon( 'star' ), 5 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
					<blockquote><?php echo esc_html( wp_strip_all_tags( get_the_content() ) ); ?></blockquote>
					<figcaption>
						<span class="avatar" aria-hidden="true"><?php echo esc_html( mb_strtoupper( mb_substr( $nl_name, 0, 1 ) ) ); ?></span>
						<span>
							<strong><?php echo esc_html( $nl_name ); ?></strong>
							<small><?php echo esc_html( trim( get_post_meta( get_the_ID(), '_nl_asal', true ) . ' · ' . get_post_meta( get_the_ID(), '_nl_paket_diikuti', true ), ' ·' ) ); ?></small>
						</span>
					</figcaption>
				</figure>
				<?php
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section">
	<div class="container faq-wrap">
		<header class="section-head">
			<p class="eyebrow"><?php esc_html_e( 'Pertanyaan Umum', 'nusalangkah' ); ?></p>
			<h2><?php esc_html_e( 'Yang sering ditanyakan sebelum berangkat', 'nusalangkah' ); ?></h2>
		</header>
		<div class="faq">
			<?php
			$nl_faq = array(
				array( __( 'Bagaimana cara memesan paket?', 'nusalangkah' ), __( 'Isi form permintaan penawaran atau chat WhatsApp. Kami kirim penawaran final, lalu Anda cukup membayar DP 30% untuk mengunci jadwal.', 'nusalangkah' ) ),
				array( __( 'Apakah bisa custom itinerary?', 'nusalangkah' ), __( 'Bisa. Semua paket bisa diubah destinasi, hotel, maupun durasinya. Harga menyesuaikan jumlah peserta.', 'nusalangkah' ) ),
				array( __( 'Bagaimana jika jadwal berubah?', 'nusalangkah' ), __( 'Perubahan tanggal gratis satu kali paling lambat 7 hari sebelum keberangkatan, selama slot masih tersedia.', 'nusalangkah' ) ),
				array( __( 'Apakah melayani rombongan sekolah dan kantor?', 'nusalangkah' ), __( 'Ya, kami terbiasa menangani study tour, outing kantor, dan gathering hingga 200 peserta lengkap dengan bus dan dokumentasi.', 'nusalangkah' ) ),
			);
			foreach ( $nl_faq as $nl_i => $nl_q ) :
				?>
				<details<?php echo 0 === $nl_i ? ' open' : ''; ?>>
					<summary><?php echo esc_html( $nl_q[0] ); ?></summary>
					<p><?php echo esc_html( $nl_q[1] ); ?></p>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<section class="cta-band">
	<div class="container cta-inner">
		<div>
			<h2><?php esc_html_e( 'Punya rencana liburan atau study tour?', 'nusalangkah' ); ?></h2>
			<p><?php esc_html_e( 'Ceritakan kebutuhan Anda, kami susun itinerary dan penawaran gratis dalam 1×24 jam.', 'nusalangkah' ); ?></p>
		</div>
		<div class="cta-actions">
			<a class="btn btn-light" href="<?php echo esc_url( home_url( '/kontak/#form-penawaran' ) ); ?>"><?php esc_html_e( 'Minta Penawaran', 'nusalangkah' ); ?></a>
			<a class="btn btn-outline-light" href="<?php echo esc_url( nl_wa_link() ); ?>" target="_blank" rel="noopener"><?php echo nl_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php esc_html_e( 'Chat WhatsApp', 'nusalangkah' ); ?></a>
		</div>
	</div>
</section>

<?php
$nl_posts = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 3,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	)
);
if ( $nl_posts->have_posts() ) :
	?>
<section class="section">
	<div class="container">
		<header class="section-head section-head-row">
			<div>
				<p class="eyebrow"><?php esc_html_e( 'Jurnal Perjalanan', 'nusalangkah' ); ?></p>
				<h2><?php esc_html_e( 'Tips & inspirasi sebelum berangkat', 'nusalangkah' ); ?></h2>
			</div>
			<?php if ( get_option( 'page_for_posts' ) ) : ?>
				<a class="link-arrow" href="<?php echo esc_url( get_permalink( get_option( 'page_for_posts' ) ) ); ?>"><?php esc_html_e( 'Semua artikel', 'nusalangkah' ); ?> <?php echo nl_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
		</header>
		<div class="card-grid">
			<?php
			while ( $nl_posts->have_posts() ) :
				$nl_posts->the_post();
				get_template_part( 'template-parts/card-post' );
			endwhile;
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
get_footer();

<?php
/**
 * Arsip paket wisata + filter (destinasi, anggaran, urutan).
 * Dipakai juga oleh taxonomy-destinasi.php.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;

get_header();

$nl_term     = is_tax( 'destinasi' ) ? get_queried_object() : null;
$nl_cur_dest = $nl_term ? $nl_term->slug : sanitize_title( (string) get_query_var( 'destinasi' ) );
$nl_cur_bud  = absint( get_query_var( 'budget' ) );
$nl_cur_sort = sanitize_key( (string) get_query_var( 'urut' ) );
$nl_terms    = get_terms(
	array(
		'taxonomy'   => 'destinasi',
		'hide_empty' => true,
	)
);

get_template_part(
	'template-parts/page-header',
	null,
	array(
		'title' => $nl_term ? sprintf( /* translators: %s: nama destinasi. */ __( 'Paket Wisata %s', 'nusalangkah' ), $nl_term->name ) : __( 'Paket Wisata', 'nusalangkah' ),
		'lead'  => $nl_term && $nl_term->description ? $nl_term->description : __( 'Pilih paket sesuai destinasi dan anggaran. Semua paket bisa disesuaikan untuk keluarga, rombongan kantor, maupun sekolah.', 'nusalangkah' ),
	)
);
?>

<section class="section section-tight">
	<div class="container">
		<form class="filter-bar" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'paket' ) ); ?>" data-autosubmit>
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Destinasi', 'nusalangkah' ); ?></span>
				<select name="destinasi">
					<option value=""><?php esc_html_e( 'Semua destinasi', 'nusalangkah' ); ?></option>
					<?php if ( $nl_terms && ! is_wp_error( $nl_terms ) ) : ?>
						<?php foreach ( $nl_terms as $nl_t ) : ?>
							<option value="<?php echo esc_attr( $nl_t->slug ); ?>" <?php selected( $nl_cur_dest, $nl_t->slug ); ?>><?php echo esc_html( $nl_t->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
			</label>
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Anggaran', 'nusalangkah' ); ?></span>
				<select name="budget">
					<option value=""><?php esc_html_e( 'Semua harga', 'nusalangkah' ); ?></option>
					<?php foreach ( nl_budget_options() as $nl_v => $nl_l ) : ?>
						<option value="<?php echo esc_attr( (string) $nl_v ); ?>" <?php selected( $nl_cur_bud, $nl_v ); ?>><?php echo esc_html( $nl_l ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Urutkan', 'nusalangkah' ); ?></span>
				<select name="urut">
					<?php foreach ( nl_sort_options() as $nl_v => $nl_l ) : ?>
						<option value="<?php echo esc_attr( $nl_v ); ?>" <?php selected( $nl_cur_sort, $nl_v ); ?>><?php echo esc_html( $nl_l ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<noscript><button class="btn btn-primary btn-sm" type="submit"><?php esc_html_e( 'Terapkan', 'nusalangkah' ); ?></button></noscript>
			<p class="filter-count">
				<?php
				global $wp_query;
				/* translators: %s: jumlah paket. */
				echo esc_html( sprintf( _n( '%s paket ditemukan', '%s paket ditemukan', (int) $wp_query->found_posts, 'nusalangkah' ), number_format_i18n( (int) $wp_query->found_posts ) ) );
				?>
			</p>
		</form>

		<?php if ( have_posts() ) : ?>
			<div class="card-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/card-paket' );
				endwhile;
				?>
			</div>
			<?php nl_pagination(); ?>
		<?php else : ?>
			<div class="empty-state">
				<?php echo nl_icon( 'map' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<h2><?php esc_html_e( 'Belum ada paket yang cocok', 'nusalangkah' ); ?></h2>
				<p><?php esc_html_e( 'Coba ubah filter, atau minta kami menyusun custom trip sesuai anggaran Anda.', 'nusalangkah' ); ?></p>
				<a class="btn btn-primary" href="<?php echo esc_url( get_post_type_archive_link( 'paket' ) ); ?>"><?php esc_html_e( 'Reset filter', 'nusalangkah' ); ?></a>
			</div>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();

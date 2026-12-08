<?php
/**
 * Header situs.
 *
 * @package NusaLangkah
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#0b3b4f">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#konten"><?php esc_html_e( 'Langsung ke konten', 'nusalangkah' ); ?></a>

<header class="site-header" data-header>
	<div class="container header-inner">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
			<?php if ( has_custom_logo() ) : ?>
				<?php echo wp_get_attachment_image( get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => 'brand-logo' ) ); ?>
			<?php else : ?>
				<svg class="brand-mark" viewBox="0 0 40 40" aria-hidden="true">
					<circle cx="20" cy="20" r="19" fill="#f2994a"/>
					<path d="M5 27l9-11 6 7 5-5 10 9v2a19 19 0 0 1-30 0z" fill="#0b3b4f"/>
					<circle cx="27" cy="12" r="3.2" fill="#fff6e8"/>
				</svg>
				<span class="brand-text">
					<strong><?php bloginfo( 'name' ); ?></strong>
				</span>
			<?php endif; ?>
		</a>

		<button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu-utama" data-nav-toggle>
			<?php echo nl_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="screen-reader-text"><?php esc_html_e( 'Buka menu', 'nusalangkah' ); ?></span>
		</button>

		<nav class="main-nav" id="menu-utama" aria-label="<?php esc_attr_e( 'Menu utama', 'nusalangkah' ); ?>" data-nav>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'menu',
					'depth'          => 2,
					'fallback_cb'    => 'nl_menu_fallback',
				)
			);
			?>
			<a class="btn btn-accent btn-sm header-cta" href="<?php echo esc_url( nl_wa_link() ); ?>" target="_blank" rel="noopener">
				<?php echo nl_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<?php esc_html_e( 'Konsultasi Gratis', 'nusalangkah' ); ?>
			</a>
		</nav>
	</div>
</header>

<main id="konten" class="site-main">

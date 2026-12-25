<?php
/**
 * Kopfzeile: Logo, Site-Titel, Tagline, Hauptmenü.
 *
 * Markup wie früher parts/header.html (Logo 72px, Titel ohne H-Ebene,
 * Tagline klein in Tinte weich). Das Menü umbricht auf schmalen Screens
 * unter die Marke – ohne JavaScript vollständig nutzbar.
 *
 * @package MSC_Diary
 */
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link screen-reader-text" href="#msc-inhalt"><?php esc_html_e( 'Zum Inhalt springen', 'msc-diary' ); ?></a>

<header class="msc-header">
	<div class="msc-header__inner">
		<div class="msc-header__brand">
			<?php if ( has_custom_logo() ) : ?>
				<span class="msc-header__logo"><?php the_custom_logo(); ?></span>
			<?php endif; ?>
			<span class="msc-header__id">
				<span class="msc-header__title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a></span>
				<?php
				$msc_diary_tagline = get_bloginfo( 'description', 'display' );
				if ( $msc_diary_tagline ) :
					?>
					<span class="msc-header__tagline"><?php echo esc_html( $msc_diary_tagline ); ?></span>
				<?php endif; ?>
			</span>
		</div>

		<div class="msc-header__tools">
			<nav class="msc-nav" aria-label="<?php esc_attr_e( 'Hauptmenü', 'msc-diary' ); ?>">
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'msc-nav__list',
						'depth'          => 2,
						'fallback_cb'    => 'msc_diary_page_menu_fallback',
					)
				);
				?>
			</nav>

			<details class="msc-hsearch"<?php if ( is_search() ) : ?> open<?php endif; ?>>
				<summary class="msc-hsearch__btn">
					<span class="screen-reader-text"><?php esc_html_e( 'Suche', 'msc-diary' ); ?></span>
					<svg class="msc-hsearch__icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false">
						<circle cx="11" cy="11" r="7"></circle>
						<line x1="16.5" y1="16.5" x2="21" y2="21"></line>
					</svg>
				</summary>
				<div class="msc-hsearch__panel">
					<?php get_search_form(); ?>
				</div>
			</details>

			<?php echo msc_diary_auth_link(); // phpcs:ignore WordPress.Security.EscapeOutput -- im Helfer escaped. ?>
		</div>
	</div>
</header>
<?php
/* „Heutiger Rückblick“ – täglicher Zufallsbeitrag, dezent unter dem Menü
 * (msc_diary_rueckblick(), komplett escaped; ohne Beiträge leer). Mit
 * Custom-Logo rückt die Zeile an den Titel-Text (Flucht mit Titel/Menü);
 * Kategorie-Filter kommen aus dem Customizer („Heutiger Rückblick“). */
echo msc_diary_rueckblick( has_custom_logo(), msc_diary_rueckblick_filter() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
?>

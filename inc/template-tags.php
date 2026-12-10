<?php
/**
 * Template-Helfer für die klassischen PHP-Templates.
 *
 * Die Beitrags-Karte der Übersichts-Templates (Index/Archiv/Suche) bildet
 * das frühere post-template-Markup 1:1 nach (Bild 4:3, Datum, Titel,
 * Auszug mit „Weiterlesen“). Styles: assets/css/site.css.
 *
 * @package MSC_Diary
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Eine Beitrags-Karte für die 2-spaltigen Übersichts-Loops ausgeben.
 *
 * Muss innerhalb des Loops laufen. Markup wie früher wp:post-featured-image
 * (isLink, 4/3, Radius 12) + wp:post-date + wp:post-title + wp:post-excerpt.
 *
 * @return void
 */
function msc_diary_loop_card(): void {
	?>
	<article <?php post_class( 'msc-card' ); ?>>
		<?php if ( has_post_thumbnail() ) : ?>
			<a class="msc-card__media" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
				<?php the_post_thumbnail( 'large', array( 'class' => 'msc-card__img', 'alt' => '' ) ); ?>
			</a>
		<?php endif; ?>
		<p class="msc-card__date"><?php echo esc_html( get_the_date() ); ?></p>
		<h2 class="msc-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php
		$excerpt = wp_trim_words( (string) get_the_excerpt(), 24, ' …' );
		if ( '' !== $excerpt ) {
			?>
			<p class="msc-card__excerpt">
				<?php echo esc_html( $excerpt ); ?>
				<a class="msc-card__more" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Weiterlesen', 'msc-diary' ); ?></a>
			</p>
			<?php
		}
		?>
	</article>
	<?php
}

/**
 * Schlagwörter-/Kategorie-Zeile der Einzelansicht (klein, Tinte weich).
 *
 * @param string $taxonomy  Taxonomie-Slug (category | post_tag).
 * @param string $prefix    Präfix, z. B. „Kategorie: “.
 * @param string $separator Trenner zwischen Begriffen.
 * @return void
 */
function msc_diary_terms_line( string $taxonomy, string $prefix, string $separator = ', ' ): void {
	$list = get_the_term_list( get_the_ID(), $taxonomy, esc_html( $prefix ), esc_html( $separator ) );
	if ( is_string( $list ) && '' !== $list ) {
		echo '<p class="msc-terms ' . ( 'post_tag' === $taxonomy ? 'msc-terms--tags' : 'msc-terms--cats' ) . '">' . $list . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- get_the_term_list escaped die Links selbst.
	}
}

/**
 * Beitrags-Navigation der Einzelansicht (vorheriger/nächster Beitrag mit Titel).
 *
 * @return void
 */
function msc_diary_post_navigation(): void {
	$prev = get_previous_post();
	$next = get_next_post();
	if ( ! $prev && ! $next ) {
		return;
	}
	?>
	<nav class="msc-postnav" aria-label="<?php esc_attr_e( 'Beiträge', 'msc-diary' ); ?>">
		<?php if ( $prev instanceof WP_Post ) : ?>
			<a class="msc-postnav__link msc-postnav__link--prev" href="<?php echo esc_url( get_permalink( $prev ) ); ?>" rel="prev">
				<span class="msc-postnav__arrow" aria-hidden="true">&larr;</span>
				<span class="msc-postnav__title"><?php echo esc_html( get_the_title( $prev ) ); ?></span>
			</a>
		<?php else : ?>
			<span class="msc-postnav__spacer"></span>
		<?php endif; ?>
		<?php if ( $next instanceof WP_Post ) : ?>
			<a class="msc-postnav__link msc-postnav__link--next" href="<?php echo esc_url( get_permalink( $next ) ); ?>" rel="next">
				<span class="msc-postnav__title"><?php echo esc_html( get_the_title( $next ) ); ?></span>
				<span class="msc-postnav__arrow" aria-hidden="true">&rarr;</span>
			</a>
		<?php endif; ?>
	</nav>
	<?php
}

/**
 * Kommentar-Karte für wp_list_comments (Autor, Datum, Inhalt, Links).
 *
 * @param WP_Comment $comment Kommentar-Objekt.
 * @param array      $args    wp_list_comments-Argumente.
 * @param int        $depth   Verschachtelungstiefe.
 * @return void
 */
function msc_diary_comment_callback( $comment, $args, $depth ): void {
	?>
	<li <?php comment_class( 'msc-comment', $comment ); ?> id="comment-<?php comment_ID(); ?>">
		<article class="msc-comment__card">
			<header class="msc-comment__head">
				<span class="msc-comment__author"><?php echo esc_html( get_comment_author( $comment ) ); ?></span>
				<a class="msc-comment__date" href="<?php echo esc_url( get_comment_link( $comment ) ); ?>">
					<time datetime="<?php comment_date( 'c' ); ?>"><?php echo esc_html( get_comment_date( '', $comment ) ); ?></time>
				</a>
			</header>
			<div class="msc-comment__content">
				<?php if ( '0' === (string) $comment->comment_approved ) : ?>
					<p class="msc-comment__moderation"><em><?php esc_html_e( 'Dein Kommentar wartet auf Freigabe.', 'msc-diary' ); ?></em></p>
				<?php endif; ?>
				<?php comment_text( $comment ); ?>
			</div>
			<p class="msc-comment__links">
				<?php
				comment_reply_link(
					array_merge(
						$args,
						array(
							'depth'     => $depth,
							'max_depth' => isset( $args['max_depth'] ) ? $args['max_depth'] : 2,
							'before'    => '',
							'after'     => '',
						)
					)
				);
				edit_comment_link( __( 'Bearbeiten', 'msc-diary' ), '', '' );
				?>
			</p>
		</article>
	<?php
	// Kein </li> – WordPress schließt verschachtelte Listen selbst.
}

/**
 * Suchformular-Markup (suchform.php-Fallback für get_search_form()).
 *
 * @return void
 */
function msc_diary_search_form(): void {
	$field_id = 'msc-s-' . wp_unique_id();
	$form     = '<form role="search" method="get" class="msc-searchform" action="' . esc_url( home_url( '/' ) ) . '">'
		. '<label class="screen-reader-text" for="' . esc_attr( $field_id ) . '">' . esc_html__( 'Suchen', 'msc-diary' ) . '</label>'
		. '<input type="search" id="' . esc_attr( $field_id ) . '" class="msc-searchform__input" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr__( 'Tagebuch durchsuchen …', 'msc-diary' ) . '">'
		. '<button type="submit" class="msc-searchform__btn wp-element-button">' . esc_html__( 'Suchen', 'msc-diary' ) . '</button>'
		. '</form>';
	echo $form; // phpcs:ignore WordPress.Security.EscapeOutput -- komplett escaped oben.
}

/**
 * Seiten-Menü-Fallback, wenn kein Menü unter „Hauptmenü“ zugewiesen ist:
 * flache Listung der obersten Seiten.
 *
 * @param array $args wp_nav_menu-Argumente.
 * @return void
 */
function msc_diary_page_menu_fallback( array $args = array() ): void {
	$class = isset( $args['menu_class'] ) ? $args['menu_class'] : 'msc-nav__list';
	echo '<ul class="' . esc_attr( $class ) . '">';
	wp_list_pages(
		array(
			'title_li' => '',
			'depth'    => 1,
			'echo'     => true,
		)
	);
	echo '</ul>';
}

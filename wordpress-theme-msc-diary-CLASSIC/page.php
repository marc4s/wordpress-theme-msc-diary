<?php
/**
 * Einzelansicht Seite: Titel, Inhalt (schmaler Satzspiegel).
 *
 * Seiten haben kein Datum, keine Taxonomien und üblicherweise kein
 * Beitragsbild im Layout – schlichter als single.php.
 *
 * @package MSC_Diary
 */

get_header();
?>
<main id="msc-inhalt" class="msc-main msc-main--page">
	<article <?php post_class( 'msc-single' ); ?>>
		<header class="msc-narrow msc-single__head">
			<?php the_title( '<h1 class="msc-single__title">', '</h1>' ); ?>
		</header>

		<div class="msc-narrow msc-content">
			<?php
			the_content();
			wp_link_pages(
				array(
					'before' => '<nav class="msc-pagelinks" aria-label="' . esc_attr__( 'Seitenumbruch', 'msc-diary' ) . '">',
					'after'  => '</nav>',
				)
			);
			?>
		</div>

		<?php
		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article>
</main>
<?php
get_footer();

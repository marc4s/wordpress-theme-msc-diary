<?php
/**
 * 404: Titel, Text, Suchfeld.
 *
 * Markup wie früher templates/404.html.
 *
 * @package MSC_Diary
 */

get_header();
?>
<main id="msc-inhalt" class="msc-main msc-main--404">
	<h1 class="msc-404__title"><?php esc_html_e( 'Seite nicht gefunden', 'msc-diary' ); ?></h1>
	<p class="msc-404__text"><?php esc_html_e( 'Diese Seite gibt es nicht (mehr). Vielleicht findest du über die Suche oder das Archiv, was du suchst.', 'msc-diary' ); ?></p>
	<p class="msc-search"><?php get_search_form(); ?></p>
</main>
<?php
get_footer();

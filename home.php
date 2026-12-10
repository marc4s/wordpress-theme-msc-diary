<?php
/**
 * Blog-Beitragsindex (Startseite der Tagebuch-Ansichten):
 * Umschalter zwischen Kalenderblatt, Galerie, Zweispaltig, Liste und
 * Kalender (Jahres-Kalender) – alle fünf Ansichten existieren, aber nur
 * eine ist gleichzeitig sichtbar.
 *
 * Ohne JavaScript wechselt der Umschalter per Link (URL-Variable
 * ?ansicht=kalender|galerie|zwei|liste|jahr). Vorgabe-Ansicht, Eintragszahl der
 * Raster-Ansichten und Inhaltsbreite („wide“ = breite Fläche, „full“ =
 * ganze Fensterbreite) stellt man im Customizer ein (Abschnitt
 * „Tagebuch-Startseite“, inc/customizer.php); die Deep-Link-Variablen
 * ?ansicht=…, ?kalender=…, ?jahr=… und ?anzahl=…/… bleiben beim Wechsel
 * erhalten und gehen den Vorgaben vor.
 *
 * @package MSC_Diary
 */

$ansicht = isset( $_GET['ansicht'] ) ? sanitize_key( wp_unslash( $_GET['ansicht'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
if ( ! in_array( $ansicht, msc_diary_home_views(), true ) ) {
	$ansicht = msc_diary_sanitize_home_view( get_theme_mod( 'msc_diary_home_view', 'kalender' ) );
}

/* Eintragszahl der Raster-Ansichten (Vorgabe aus dem Customizer, Deep-Link geht vor —
 * die ?anzahl=…-Auflösung übernimmt das Zeitraum-Steuerelement selbst). */
$anzahl = msc_diary_sanitize_home_anzahl( get_theme_mod( 'msc_diary_home_anzahl', 100 ) );

/* Inhaltsbreite aus dem Customizer: „wide“ (breite Fläche, bisheriger Zustand)
 * oder „full“ (ganze Fensterbreite, ab 782 Pixel — CSS in assets/css/site.css). */
$breite = msc_diary_sanitize_home_width( get_theme_mod( 'msc_diary_home_width', 'wide' ) );

get_header();
?>
<main id="msc-inhalt" class="msc-main msc-main--home">
	<nav class="msc-viewswitch" aria-label="<?php echo esc_attr__( 'Ansicht wählen', 'msc-diary' ); ?>">
		<a class="msc-viewswitch__btn<?php echo 'kalender' === $ansicht ? ' is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( 'ansicht', 'kalender' ) ); ?>"
			aria-pressed="<?php echo 'kalender' === $ansicht ? 'true' : 'false'; ?>">
			<?php echo esc_html__( 'Kalenderblatt', 'msc-diary' ); ?>
		</a>
		<a class="msc-viewswitch__btn<?php echo 'galerie' === $ansicht ? ' is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( 'ansicht', 'galerie' ) ); ?>"
			aria-pressed="<?php echo 'galerie' === $ansicht ? 'true' : 'false'; ?>">
			<?php echo esc_html__( 'Galerie', 'msc-diary' ); ?>
		</a>
		<a class="msc-viewswitch__btn<?php echo 'zwei' === $ansicht ? ' is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( 'ansicht', 'zwei' ) ); ?>"
			aria-pressed="<?php echo 'zwei' === $ansicht ? 'true' : 'false'; ?>">
			<?php echo esc_html__( 'Zweispaltig', 'msc-diary' ); ?>
		</a>
		<a class="msc-viewswitch__btn<?php echo 'liste' === $ansicht ? ' is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( 'ansicht', 'liste' ) ); ?>"
			aria-pressed="<?php echo 'liste' === $ansicht ? 'true' : 'false'; ?>">
			<?php echo esc_html__( 'Liste', 'msc-diary' ); ?>
		</a>
		<a class="msc-viewswitch__btn<?php echo 'jahr' === $ansicht ? ' is-active' : ''; ?>"
			href="<?php echo esc_url( add_query_arg( 'ansicht', 'jahr' ) ); ?>"
			aria-pressed="<?php echo 'jahr' === $ansicht ? 'true' : 'false'; ?>">
			<?php echo esc_html__( 'Kalender', 'msc-diary' ); ?>
		</a>
	</nav>
	<?php
	if ( 'galerie' === $ansicht ) {
		echo do_shortcode( sprintf( '[msc_eintraege_galerie align="%s" periodNav="ja" anzahl="%d"]', $breite, $anzahl ) );
	} elseif ( 'zwei' === $ansicht ) {
		echo do_shortcode( sprintf( '[msc_zweispaltig align="%s" anzahl="%d"]', $breite, $anzahl ) );
	} elseif ( 'liste' === $ansicht ) {
		echo do_shortcode( sprintf( '[msc_liste align="%s" anzahl="%d"]', $breite, $anzahl ) );
	} elseif ( 'jahr' === $ansicht ) {
		echo do_shortcode( sprintf( '[msc_jahr align="%s"]', $breite ) );
	} else {
		echo do_shortcode( sprintf( '[msc_kalenderblatt align="%s"]', $breite ) );
	}
	?>
</main>
<?php
get_footer();

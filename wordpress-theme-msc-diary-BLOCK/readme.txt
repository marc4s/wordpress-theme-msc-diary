=== MSC Diary ===
Contributors: msc
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: blog, diary, full-site-editing, block-styles, wide-blocks, grid-layout

Tagebuch-Theme (Block-Theme) mit sechs Ansichten als Blöcke: Kalenderblatt, Blättergalerie, Einträge-Galerie, Zweispaltig, Liste und Jahres-Kalender — dazu täglicher Rückblick und Ansichtsumschalter.

== Beschreibung ==

MSC Diary ist ein Block-Theme (Full Site Editing) für Bildtagebücher. Die
acht Tagebuch-Blöcke (Block-Kategorie „Tagebuch“) werden serverseitig
gerendert und lassen sich im Website-Editor frei kombinieren; der Editor
zeigt die echte Vorschau, die Einstellungen liegen in der Block-Randleiste:

* **Kalenderblatt** – Einträge eines Zeitraums als Papierblatt: wochen-,
  monats- oder quartalsweise, mit Umschalter und Vor/Zurück. Mit JavaScript
  als Buch: ein Tag groß aufgeschlagen, die übrigen Tage verkleinert als
  Mini-Seiten davor und danach (anklicken oder umblättern).
* **Blättergalerie** – Der neueste Eintrag liegt groß mittig oben, ältere
  Einträge stapeln sich darunter und lassen sich beim Scrollen wie ein
  Kalenderblock überblättern.
* **Einträge-Galerie** – Klassische Raster-Galerie: Bildgröße, Spalten,
  Anzahl, Zeitraum, Sortierung, Leuchtkasten und „Mehr Einträge laden“,
  optional mit Zeitraum-Steuerelement und Datums-Sprung.
* **Zweispaltig** – Zwei Spalten großer Eintrags-Karten als
  Blog-Magazin-Grid, standardmäßig mit Zeitraum-Steuerelement.
* **Liste** – Kompakte Zeilen: kleines quadratisches Thumbnail, Titel,
  Meta-Punktlinie, Auszug; ein- bis sechsspaltig.
* **Jahr** – Jahres-Kalender: zwölf Monatsblätter, Tage mit Einträgen sind
  dunkel hervorgehoben und tragen das Beitragsbild des ersten Eintrags;
  Monat → Kalenderblatt, Tag → Beitrag bzw. Kalenderblatt-Woche.
* **Heutiger Rückblick** – dezente Textzeile, die täglich einen zufällig
  gewählten früheren Beitrag verlinkt (in der Kopfzeile vorgegeben,
  beliebig einsetzbar); filterbar per Kategorien (Positiv-/Negativliste).
* **Ansichten** – Umschalter zwischen Jahr / Kalenderblatt / Galerie /
  Zweispaltig / Liste mit der gewählten Ansicht darunter; liegt als Vorgabe
  auf der Startseite (templates/home.html).

Das Theme nutzt ausschließlich WordPress-Kern-Funktionen (Beiträge,
Beitragsbilder, Kategorien/Schlagwörter, REST-API). Keine eigenen
Datenbanktabellen, keine externen Bibliotheken. Private Einträge erscheinen
in allen Ansichten für alle Besucher (bewusste Entscheidung — die Site ist
hinter Basic Auth gedacht).

Ohne JavaScript bleibt alles lesbar und navigierbar: Zeitraum-Navigation,
Ansichtsumschalter und Jahres-Auswahl sind echte Links (URL-Variablen
?ansicht=…, ?kalender=…, ?jahr=…, ?anzahl=…, ?kalendertag=…); „Mehr
Einträge laden“ und Leuchtkasten sind JavaScript-Extras.

== Installation ==

1. ZIP in WordPress unter *Design → Themes → Theme hinzufügen → Theme
   hochladen* installieren. Bei einer vorhandenen älteren Version die
   Dateien vollständig ersetzen (*Theme hochladen → „Aktuelles ersetzen“*),
   nicht nur einzelne Dateien kopieren.
2. Einträge als normale Beiträge oder im eigenen Inhaltstyp „blog“ anlegen
   und ein **Beitragsbild** setzen. Private Einträge erscheinen in den
   Ansichten für alle Besucher.
3. Logo setzen: im Website-Editor das Site-Logo in der Kopfzeile auswählen
   (oder *Design → Customizer → Website-Informationen → Logo*). Ohne Logo
   erscheinen Titel und Untertitel allein.
4. Menü: im Website-Editor den Navigations-Block in der Kopfzeile
   bearbeiten. Ohne Menü fällt er auf eine einfache Seitenliste zurück.
5. Startseite: templates/home.html zeigt den Block „Ansichten“ (Umschalter
   + gewählte Ansicht). Vorgabe-Ansicht (Jahr, Kalenderblatt, Galerie,
   Zweispaltig, Liste) und Eintragszahl der Raster-Ansichten (25/50/100/
   alle) stellt man am Block im Website-Editor ein; die Inhaltsbreite über
   die native Block-Ausrichtung („Breit“ = breite Fläche bis 1200 Pixel,
   „Vollständig“ = ganze Fensterbreite ab 782 Pixel). Deep-Links
   (?ansicht=…, ?kalender=…, ?jahr=…, ?anzahl=…) gehen den Vorgaben vor.
6. Farbliche Stimmung wählen: im Website-Editor *Stile durchsuchen* — eine
   Farbvariation für das ganze Tagebuch (alle Ansichten und Templates).
   „Papier & Kupfer (Standard)“ ist ohne eigene Auswahl aktiv; Salbei,
   Ozean, Beere und Nacht tauschen nur die Farbtöne, kein Layout — „Nacht“
   kehrt Fläche und Schrift um und verdunkelt zusätzlich den
   Leuchtkasten-Vorhang. Stil-Varianten der Ansichts-Blöcke und die
   Design-Einstellungen bleiben daneben wirksam.

== Blöcke ==

=== Kalenderblatt ===

Einträge eines Zeitraums (Woche/Monat/Quartal) als „Papierblatt“ mit
Umschalter und Vor/Zurück. Mit JavaScript als Buch: ein Tag groß
aufgeschlagen, die übrigen Tage verkleinert als Mini-Seiten davor und
danach (anklicken oder umblättern). Alle Blätter sind gleich hoch – die
Umblätter-Tasten unterhalb des Eintrags stehen damit unabhängig von
Textgröße und -länge auf jedem Blatt an derselben Stelle, und jede
Mini-Seite zeigt ein kleines Vorschaubild des Tages. Ohne JavaScript
navigiert Vor/Zurück über URL-Variablen (?kalender=2026-12) und alle
Tage stehen untereinander.

Alle Schaltflächen behalten ihre feste Position: Fehlt ein Ziel (etwa
„Vor“ wegen der Zukunftssperre), bleibt an seiner Stelle ein deaktivierter
Platzhalter, und im Buch stehen beide Umblätter-Tasten auf jeder Seite.
Am ersten Tag schaltet „Zurück“ in den vorigen Zeitraum (öffnet dessen
letztes Blatt), am letzten Tag „Vor“ in den nächsten (öffnet dessen
erstes Blatt, sofern er bereits begonnen hat). Per Tastatur blättern
←/→ im Buch die Seiten — an den Rändern über die Periodengrenze — und
außerhalb des Buches die Zeiträume; T springt zum heutigen Zeitraum.
Die Kürzel stehen als Hinweis in den Tooltips der Schaltflächen; in
Eingabefeldern und bei offener Leuchtkasten-Ansicht greifen sie nicht.

Einstellungen (Block-Randleiste):

* Zeitraum-Art – „Woche“, „Monat“ (Standard) oder „Quartal“.
* Umschalter – Woche/Monat/Quartal anzeigen. Standard: ja.
* Zukunft erlauben – Blättern in zukünftige Zeiträume erlauben (z. B. für
  vorbereitete Einträge). Standard: nein – dann zeigt ein Deep-Link in die
  Zukunft den aktuellen Zeitraum, und „Vor“ erscheint nur für Zeiträume,
  die bereits begonnen haben.
* Maximale Eintragszahl pro Blatt – 0–100. 0 = alle (Standard).
* Bildgröße der Einträge (Standard: mittel-groß).
* Kategorie – nur Einträge dieser Kategorie (Slug), leer = alle.
* Bilder zeigen. Standard: ja.
* Titel zeigen. Standard: ja.
* Textauszug zeigen. Standard: ja.
* Datum unter dem Titel zeigen. Standard: nein.
* Länge des Auszugs in Wörtern, 5–100 (Standard: 28).
* Leer-Fallback – bei leerem Zeitraum die letzten Einträge aus dem
  vorausgehenden, nicht leeren Zeitraum zeigen („Letzte Einträge – …“).
  Standard: ja.
* Design-Einstellungen (siehe „Gemeinsame Einstellungen“).
* Ausrichtung „Breit“ oder „Vollständig“ möglich.

=== Blättergalerie ===

Blättergalerie mit Buch-Effekt: neuester Eintrag groß oben, ältere werden
beim Scrollen überblättert. Ohne JavaScript eine einfache Liste.

Einstellungen (Block-Randleiste):

* Anzahl der Einträge, 2–30 (Standard: 8).
* Bildgröße (Standard: groß).
* Kategorie – nur Einträge dieser Kategorie (Slug), leer = alle.
* Bilder zeigen. Standard: ja.
* Titel zeigen. Standard: ja.
* Textauszug zeigen. Standard: ja.
* Datum zeigen. Standard: nein.
* Länge des Auszugs in Wörtern, 5–100 (Standard: 20).
* Design-Einstellungen (siehe „Gemeinsame Einstellungen“).

=== Einträge-Galerie ===

Konfigurierbares Eintrags-Raster mit optionaler Leuchtkasten-Ansicht und
„Mehr Einträge laden“ (nachladen ohne Seitenwechsel über die REST-API).

Mit eingeschaltetem Zeitraum-Steuerelement kommt ein Kopf wie im
Kalenderblatt dazu: Umschalter Woche/Monat/Quartal, Vor/Heute/Zurück und
eine Auswahl, wie viele Einträge pro Zeitraum geladen werden (25, 50, 100
oder alle). Alle Schaltflächen sind echte Links und funktionieren auch
ohne JavaScript über die URL-Variablen ?galerie=2026-12 (Periode) und
?anzahl=50 (Eintragszahl). „Mehr laden“ lädt dann innerhalb des gewählten
Zeitraums nach; per Tastatur blättern ←/→ die Zeiträume und T springt zu
heute (solange kein Kalenderblatt auf derselben Seite liegt).

Dazu ein Datums-Sprung (nur mit JavaScript): Die Kalender-Schaltfläche
neben der Zeitraum-Bezeichnung öffnet ein kleines Monats-Kalenderblatt —
Jahr mittig, Monat mit ‹/› wechseln, Tag anklicken. Darunter nimmt ein
Eingabefeld fast alle gängigen Datumsangaben an (z. B. 9.12.2026,
09.12.26, 2026-12-09, „9. Dezember 2026“, „Dezember 2026“, 12.2026,
2026-W50) und zeigt sie als YYYY-MM-DD an. Enter springt zum Datum und
lädt die enthaltende Periode des aktiven Modus (Woche/Monat/Quartal).

Einstellungen (Block-Randleiste):

* Spalten des Rasters, 1–6 (Standard: 3).
* Einträge pro Ladung ohne Zeitraum-Steuerelement, 1–50 (Standard: 12).
* Zeitraum ohne Zeitraum-Steuerelement: „Alle“ (Standard), 7 Tage,
  30 Tage, 90 Tage oder 365 Tage.
* Zeitraum-Steuerelement anzeigen (Umschalter, Vor/Heute/Zurück und
  Eintragszahl-Auswahl 25/50/100/alle). Standard: nein. Mit ihm bestimmt
  die Auswahl im Kopf, wie viele Einträge pro Zeitraum geladen werden
  (Vorgabe über die Einstellung „Eintragszahl“, Standard 100); Einträge
  pro Ladung und Zeitraum gelten dann nicht. Deep-Links: ?galerie=2026-12
  und ?anzahl=50. Zukunftssperre wie im Kalenderblatt: „Vor“ erscheint
  nur für bereits begonnene Zeiträume.
* Voreingestellte Eintragszahl der Lade-Auswahl mit Zeitraum-Steuerelement:
  25, 50, 100 oder 0 (= „Alle“). Standard: 100.
* Sortierung: „Neueste zuerst“ (Standard) oder „Älteste zuerst“.
* Bildgröße (Standard: mittel-groß).
* Kategorie – nur Einträge dieser Kategorie (Slug), leer = alle.
* Bilder zeigen. Standard: ja.
* Titel zeigen. Standard: ja.
* Textauszug zeigen. Standard: ja.
* Datum zeigen. Standard: nein.
* Kommentarzahl zeigen. Standard: nein.
* Leuchtkasten – Bilder im Leuchtkasten öffnen (Klick aufs Bild).
  Standard: ja.
* „Mehr Einträge laden“ anzeigen (nur mit JavaScript). Standard: ja.
* Länge des Auszugs in Wörtern, 5–100 (Standard: 24).
* Design-Einstellungen (siehe „Gemeinsame Einstellungen“).

=== Zweispaltig ===

Zweispaltige Ansicht: zwei Spalten großer Eintrags-Karten (Bild oben,
Datum, Titel, Auszug) – ein klassisches Blog-Magazin-Grid in der Optik
des Themes. Unter 600 Pixeln Breite eine Spalte.

Standardmäßig mit dem Zeitraum-Steuerelement wie in der Galerie:
Umschalter Woche/Monat/Quartal, Vor/Heute/Zurück und Eintragszahl-Auswahl
25/50/100/alle. Alle Schaltflächen sind echte Links und funktionieren
auch ohne JavaScript über die URL-Variablen ?galerie=2026-12 (Periode)
und ?anzahl=50 (Eintragszahl). Dazu Leuchtkasten und „Mehr Einträge
laden“ (innerhalb des gewählten Zeitraums).

Einstellungen (Block-Randleiste):

* Zeitraum-Steuerelement anzeigen. Standard: ja. Ohne ihm gelten
  Einträge pro Ladung und Zeitraum.
* Voreingestellte Eintragszahl der Lade-Auswahl: 25, 50, 100 oder
  0 (= „Alle“). Standard: 100.
* Einträge pro Ladung ohne Zeitraum-Steuerelement, 1–50 (Standard: 12).
* Zeitraum ohne Steuerelement: „Alle“ (Standard), 7 Tage, 30 Tage,
  90 Tage oder 365 Tage.
* Sortierung: „Neueste zuerst“ (Standard) oder „Älteste zuerst“.
* Bildgröße (Standard: groß).
* Kategorie – nur Einträge dieser Kategorie (Slug), leer = alle.
* Bilder zeigen. Standard: ja.
* Titel zeigen. Standard: ja.
* Datum zeigen. Standard: ja.
* Textauszug zeigen. Standard: ja.
* Länge des Auszugs in Wörtern, 5–100 (Standard: 40).
* Kommentarzahl zeigen. Standard: nein.
* Leuchtkasten – Bilder im Leuchtkasten öffnen. Standard: ja.
* „Mehr Einträge laden“ anzeigen (nur mit JavaScript). Standard: ja.
* Design-Einstellungen (siehe „Gemeinsame Einstellungen“).

=== Liste ===

Listenansicht: kompakte Zeilen – kleines quadratisches Thumbnail links,
daneben Titel, Meta-Zeile (Datum, Kommentarzahl, durch Punkte getrennt)
und kurzer Textauszug. Ohne Beitragsbild erscheint ein dezentert
Datums-Platzhalter. Ein- bis sechsspaltig (Standard: 4; unter 960 Pixeln
zwei Spalten, unter 600 eine; bei einer Spalte Trennlinien zwischen den
Zeilen). Standardmäßig mit demselben Zeitraum-Steuerelement wie Galerie
und Zweispaltig (?galerie=2026-12, ?anzahl=50 – auch ohne JavaScript),
Leuchtkasten (auch für die Mini-Bilder) und „Mehr Einträge laden“.

Einstellungen (Block-Randleiste):

* Zeitraum-Steuerelement anzeigen (wie in der Galerie). Standard: ja.
* Spalten der Liste, 1–6 (Standard: 4).
* Voreingestellte Eintragszahl der Lade-Auswahl: 25, 50, 100 oder
  0 (= „Alle“). Standard: 100.
* Einträge pro Ladung ohne Zeitraum-Steuerelement, 1–50 (Standard: 12).
* Zeitraum ohne Steuerelement: „Alle“ (Standard), 7 Tage, 30 Tage,
  90 Tage oder 365 Tage.
* Sortierung: „Neueste zuerst“ (Standard) oder „Älteste zuerst“.
* Bildgröße der Mini-Thumbnails (Standard: Miniatur).
* Kategorie – nur Einträge dieser Kategorie (Slug), leer = alle.
* Thumbnails zeigen. Standard: ja.
* Titel zeigen. Standard: ja.
* Datum in der Meta-Zeile zeigen. Standard: ja.
* Textauszug zeigen. Standard: ja.
* Länge des Auszugs in Wörtern, 5–100 (Standard: 30).
* Kommentarzahl in der Meta-Zeile zeigen. Standard: nein.
* Leuchtkasten – Thumbnails im Leuchtkasten öffnen. Standard: ja.
* „Mehr Einträge laden“ anzeigen (nur mit JavaScript). Standard: ja.
* Design-Einstellungen (siehe „Gemeinsame Einstellungen“).

=== Jahr ===

Jahres-Kalender („Jahr“): das ganze Jahr auf einen Blick, als zwölf
Monatsblätter mit allen Tagen. Tage mit Einträgen sind dunkel hervorgehoben
und tragen – falls vorhanden – das Beitragsbild des ersten Eintrags dieses
Tages, mit einer Zahl, wenn es mehrere sind.

* Klick auf einen **Monat** öffnet das Kalenderblatt dieses Monats
  (?ansicht=kalender&kalender=2026-01).
* Klick auf einen **Tag mit genau einem Eintrag** öffnet diesen Beitrag.
* Klick auf einen **Tag mit mehreren Einträgen** öffnet das Kalenderblatt
  der Woche mit genau diesem Tag aufgeschlagen
  (?kalendertag=2026-12-09#msc-kal-tag).

Oben steht die Jahreszahl mit Schritt-Knöpfen: „‹ Jahr ›“ passt das Jahr
per Klick an, „Vor/Heute/Zurück“ daneben blättern ebenfalls als echte
Links (?jahr=2025 – auch ohne JavaScript); ein Klick auf die Jahreszahl
öffnet eine kleine Auswahl der Jahre mit Einträgen (nur mit JavaScript,
wie die Datums-Wahl im Zeitraum-Steuerelement). Ohne eine Jahresangabe
erscheint das aktuelle Jahr; hat es keine Einträge, das jüngste Jahr
mit Einträgen. Mit JavaScript tauscht der Wechsel den Block per REST
aus, ohne die Seite neu zu laden; Tastenkürzel: ←/→ blättert Jahre,
T springt zum aktuellen Jahr (solange kein Kalenderblatt auf derselben
Seite liegt).

Einstellungen (Block-Randleiste):

* Beitragsbilder auf den besetzten Tagen zeigen. Standard: ja.
* Kategorie – nur Einträge dieser Kategorie (Slug), leer = alle.
* Zukünftige Jahre erlauben (Standard: nein — ohne diese Einstellung gilt
  die Zukunftssperre wie im Kalenderblatt).
* Design-Einstellungen (siehe „Gemeinsame Einstellungen“).

=== Heutiger Rückblick ===

Dezente Textzeile, die täglich einen zufällig gewählten früheren Beitrag
verlinkt — an einem Tag für alle Besucher gleich, über die Tage wandert
die Auswahl durch die vorhandenen Beiträge. Ohne Beiträge bleibt der
Block leer. Nur WordPress-Kern, funktioniert ohne JavaScript. Liegt
vorgegeben in der Kopfzeile (parts/header.html), lässt sich aber an
jeder Stelle einsetzen.

Einstellungen (Block-Randleiste):

* Mit Logo einrücken – rückt die Zeile an den linken Rand des Titel-Texts,
  damit sie mit Titel und Menü auf einer Flucht steht (nur sinnvoll, wenn
  ein Custom-Logo gesetzt ist). Standard: nein.
* Nur Beiträge mit diesen Begriffen – kommagetrennte Suchbegriffe (z. B.
  Zugfahrt, Weihnachten); gewählt wird nur, wenn mindestens ein Begriff im
  Titel oder Artikeltext vorkommt (Teilstring, Groß-/Kleinschreibung
  egal). Leer = alle Beiträge.
* Beiträge mit diesen Begriffen ausschließen – kommagetrennte Begriffe;
  kommt einer davon im Titel oder Artikeltext vor, wird der Beitrag nie
  gewählt. Beide Felder lassen sich kombinieren; die Tages-Auswahl wandert
  dann nur durch die passenden Beiträge.

=== Ansichten ===

Umschalter zwischen Jahr / Kalenderblatt / Galerie / Zweispaltig / Liste
mit der gewählten Ansicht darunter — die komplette Tagebuch-Startseite in
einem Block (vorgegeben in templates/home.html). Ohne JavaScript wechselt
der Umschalter per Link (URL-Variable ?ansicht=kalender|galerie|zwei|
liste|jahr). Die Deep-Link-Variablen ?ansicht=…, ?kalender=…, ?jahr=… und
?anzahl=… bleiben beim Wechsel erhalten und gehen den Vorgaben vor; die
Ansicht-Blöcke lesen ihre Zeitraum-Deep-Links selbst. Ohne Beiträge
bleibt der Umschalter sichtbar, die Ansicht zeigt ihre Leer-Meldung.

Einstellungen (Block-Randleiste):

* Vorgabe-Ansicht – Jahr, Kalenderblatt (Standard), Galerie, Zweispaltig
  oder Liste.
* Eintragszahl – Einträge pro Ladevorgang der Raster-Ansichten: 25, 50,
  100 oder alle. Standard: 100.

Ausrichtung „Breit“ oder „Vollständig“ möglich (gilt für Umschalter und
Ansicht gemeinsam).

=== Gemeinsame Einstellungen (alle sechs Ansichts-Blöcke) ===

* Ausrichtung – leer (schmal/breit je nach Vorlage), „Breit“ (breite
  Fläche bis 1200 Pixel) oder „Vollständig“ (ganze Fensterbreite — ab 782
  Pixel Bildschirmbreite, sonst wie „Breit“).
* Stil-Vorlagen – im Editor über „Stil“ am Block: „Papier“ (Standard),
  „Minimal“, „Dunkel“ und „Kontrast“.
* Design-Einstellungen – einzelne Ansichten abweichend gestalten:
  Akzentfarbe, Flächenfarbe, Textfarbe, Linienfarbe, Eckenradius (0–30),
  Knopf-Form („Eckig“, „Gerundet“, „Rund“) und Knopf-Größe („Klein“,
  „Mittel“, „Groß“). Leere Farbfelder übernehmen die Theme-Farben.
* Kategorie – nur Einträge dieser Kategorie (Slug), leer = alle.

== Changelog ==

= Unreleased =
* **Tagebuch-Zugang (theme.json, Vorgabe AN)**: Die Einstellung
  `settings.custom.msc.hideEntriesGuests` ist standardmäßig `true`. Nicht
  eingeloggte Besucher sehen in allen Tagebuch-Ansichten nur den
  Leer-Zustand („Keine Einträge …“) statt der Eintragskarten; eingeloggte
  Besucher sehen unverändert alles. Die Sperre greift auf der Query-Ebene
  — auch für die Haupt-Query (Feeds, /wp/v2/posts), die REST-Antworten und
  den „Heutigen Rückblick“; die Einzelansicht bleibt durch den
  Zugangsschutz geschützt. (Das Block-Theme hat keinen Customizer — die
  Einstellung wird in theme.json gepflegt.)
* **Login-/Logout-Link im Header**: Der header-Part erhält per
  `render_block`-Filter einen Link — „Anmelden“ (wp_login_url) für nicht
  eingeloggte Besucher, Anzeigename + „Abmelden“ (wp_logout_url) für
  eingeloggte — ohne JavaScript, mit WordPress-Standard-Funktionen.

= 2.9.2 =
* **Suche im Header**: Der header-Part enthält zusätzlich einen Core-Such-
  Block (Lupen-Symbol-Knopf, Pillen-Radius) neben der Navigation — Such-
  ergebnisse sind damit direkt aus jeder Seite erreichbar.
* **Suche findet alle Tagebuch-Einträge**: Die Suche durchsucht jetzt
  dieselben Inhalte wie die Tagebuch-Ansichten — auch private Beiträge
  (die Site liegt hinter Basic Auth) und den Post-Typ „blog“. Ein
  `pre_get_posts`-Filter stellt Post-Typ und -Status über die
  gemeinsamen Helfer ein; die Block-Query der Such-Vorlage erbt davon.
* **Impressum in der Fußzeile**: Existiert eine Seite mit dem Slug
  `impressum`, wird deren Link zentriert in den footer-Part eingehängt
  (per `render_block`-Filter, vor dem schließenden `</footer>`); ohne
  solche Seite bleibt der footer-Part unverändert.
* **Impressum nur in der Fußzeile**: Die Impressum-Seite wird aus der
  Kopf-Navigation ausgeschlossen — per `render_block_core/page-list`-Filter,
  damit sie auch dann verschwindet, wenn die Navigation ohne zugewiesene
  Navigation auf die Seiten-Liste zurückfällt. Ohne solche Seite ändert
  sich nichts.

= 2.9.1 =
* **Kalenderblatt: Hauptbild vollständig im Blatt** – Das Foto wird
  unbeschnitten in seiner natürlichen Proportion gezeigt und seine Höhe an
  den Sichtbereich gekoppelt (maximal rund die halbe Bildschirmhöhe): Bild
  und Text darunter passen ohne Scrollen aufs Blatt — auch bei hochkant
  aufgenommenen Fotos und unabhängig vom Browser-Zoom. Der Datums-Platzhalter
  behält sein 4:3-Format.
* **Kalenderblatt (Buchmodus): Pfeile am Hauptbild** – Schmale, bildhohe
  Vor-/Zurück-Pfeile links und rechts vom ersten Bild der offenen Seite
  blättern zum vorigen bzw. nächsten Beitrag und über die Periodengrenze
  hinaus — wie die Umblätter-Tasten unten auf dem Blatt. Die Pfeile sind
  außen am Blattrahmen verankert und stehen bei wechselnden Bildgrößen
  (Hoch-/Querformat, Zoom) stets an derselben Position (an den Rändern
  des Archivs deaktiviert; nur mit JavaScript).

= 2.9.0 =
* Erste Ausgabe des Themes als Block-Theme: alle sechs Ansichten
  (Kalenderblatt, Blättergalerie, Einträge-Galerie, Zweispaltig, Liste,
  Jahres-Kalender) als serverseitig gerenderte Blöcke der Kategorie
  „Tagebuch“, dazu der tägliche Rückblick und der Ansichtsumschalter
  (Umschalter + aktive Ansicht) als eigene Blöcke. Einstellungen in der
  Block-Randleiste mit echter Vorschau (ServerSideRender), Stil-Vorlagen
  Papier/Minimal/Dunkel/Kontrast an allen Ansichts-Blöcken,
  Design-Einstellungen (Farben, Eckenradius, Knopf-Form/Größe) pro Block.
* Rückblick-Filter: der „Heutige Rückblick“ lässt sich in der Randleiste
  nach Begriffen einschränken — Positivliste („Nur Beiträge mit diesen
  Begriffen“) und Negativliste („Beiträge mit diesen Begriffen
  ausschließen“), jeweils kommagetrennt; geprüft wird gegen Titel und
  Artikeltext (Teilstring, Groß-/Kleinschreibung egal), beide
  kombinierbar.
* Farbvariationen als Style-Variations (Website-Editor → Stile
  durchsuchen): Papier & Kupfer (Standard, ohne eigene Auswahl), Salbei,
  Ozean, Beere und Nacht — sie tauschen nur die Palette (alle Kernfarben
  plus Papier/Tinte), kein Layout; „Nacht“ kehrt Fläche und Schrift um,
  verdunkelt Schatten und Leuchtkasten-Vorhang. Umsetzung über theme.json
  und styles/*.json.
* Templates und Parts: Kopfzeile mit Site-Logo, Navigation, einem Such-Block
  und „Heutiger Rückblick"; Startseite (home) mit dem Ansichten-Block; dazu index,
  Archiv, Suche, Einzelbeitrag und 404. Blockmuster für Kalenderblatt,
  Blättergalerie, Einträge-Galerie und die komplette Tagebuch-Startseite
  (Kategorie „Tagebuch-Ansichten“).
* Engine wie im klassischen MSC Diary: Zeitraum-Mathematik
  (Woche/Monat/Quartal/Jahr) mit Zukunftssperre, REST-Schnittstelle
  msc-diary/v1 für alle Ansichten, Buch-Modus des Kalenderblatts mit
  Mini-Seiten und Tages-Deep-Link, Blättergalerie-Stapel,
  Zeitraum-Steuerelement mit Lade-Auswahl und Datums-Sprung, „Mehr
  Einträge laden“, Leuchtkasten, Tastenkürzel ←/→/T; ohne JavaScript
  bleiben alle Ansichten lesbar und navigierbar.

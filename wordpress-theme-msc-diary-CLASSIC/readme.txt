=== MSC Diary ===
Contributors: msc
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: blog, diary, custom-menu, custom-logo, featured-images, grid-layout, translation-ready

Tagebuch-Theme mit Kalenderblatt, Blättergalerie, Galerie, zweispaltiger Ansicht, Listenansicht und Jahres-Kalender – klassisch, ohne Block-Editor-Zwang.

== Beschreibung ==

MSC Diary ist ein **klassisches WordPress-Theme** für Bildtagebücher. Die sechs
Ansichten binden Sie als Shortcodes in einen beliebigen Beitrag oder eine
beliebige Seite ein – mit dem Klassischen Editor, dem Block-Editor oder
shortcode-fähigen Plugins gleichermaßen:

* **Kalenderblatt** – Einträge eines Zeitraums als Papierblatt: wochen-,
  monats- oder quartalsweise, mit Umschalter und Vor/Zurück. Mit JavaScript
  als Buch: ein Tag groß, die übrigen verkleinert als Mini-Seiten daneben.
* **Blättergalerie** – Der neueste Eintrag liegt groß mittig oben, ältere
  Einträge stapeln sich darunter und lassen sich beim Scrollen wie ein
  Kalenderblock überblättern.
* **Galerie** – Klassisches, frei konfigurierbares Raster: Bildgröße,
  Spalten, Anzahl, Zeitraum, Sortierung, Leuchtkasten und „Mehr Einträge laden“.
  Optional mit Zeitraum-Steuerelement (periodNav): Woche/Monat/Quartal
  umschalten, vor/zurück blättern und wählen, wie viele Einträge pro
  Zeitraum geladen werden (25/50/100/alle).
* **Zweispaltige Ansicht** – Zwei Spalten großer Eintrags-Karten (Bild oben,
  Datum, Titel, Auszug) als klassisches Blog-Magazin-Grid, mit demselben
  Zeitraum-Steuerelement, Leuchtkasten und „Mehr Einträge laden“.
* **Listenansicht** – Kompakte Zeilen: kleines quadratisches Thumbnail links,
  daneben Titel, Meta-Zeile (Datum, Kommentarzahl) und kurzer Auszug;
  ebenfalls mit Zeitraum-Steuerelement, Leuchtkasten und „Mehr laden“.
* **Jahr** – Das Jahr auf einen Blick: zwölf Monatsblätter, Tage mit
  Einträgen dunkel hervorgehoben und mit Beitragsbild. Monate öffnen das
  Kalenderblatt des Monats, Tage öffnen den Beitrag (oder, bei mehreren
  Einträgen, die Woche im Kalenderblatt).

Die Startseite (Beitragsindex) bietet einen Umschalter zwischen Kalenderblatt,
Galerie, zweispaltiger Ansicht, Listenansicht und Jahr – alle fünf
Ansichten existieren, nur eine ist jeweils sichtbar
(?ansicht=kalender|galerie|zwei|liste|jahr, Vorgabe: Kalenderblatt,
funktioniert auch ohne JavaScript);
Archive, Suche, Einzelansicht, Seiten und Kommentare sind fertig gestaltet.
Die Suche steht direkt im Header — auf dem Desktop wie auf schmalen
Screens, ohne Aufklappen.
Unter dem Menü steht zusätzlich der „Heutige Rückblick": ein kleiner,
täglicher Verweis auf einen zufällig gewählten früheren Beitrag (an einem
Tag für alle Besucher gleich, über die Tage wandert die Auswahl durch die
vorhandenen Beiträge; ohne Beiträge bleibt die Zeile weg) – im Customizer
nach Begriffen einschränkbar (Positiv-/Negativliste, geprüft gegen Titel
und Artikeltext).
Alles läuft über WordPress-Kern-Funktionen (Beiträge, Beitragsbilder,
Kategorien/Schlagwörter, REST-API). Keine eigenen Datenbanktabellen, keine
externen Bibliotheken, kein Build-Schritt.

== Installation ==

1. ZIP in WordPress unter *Design → Themes → Theme hinzufügen → Theme hochladen*
   installieren. Bei einer vorhandenen älteren Version die Dateien vollständig
   ersetzen (*Theme hochladen → „Aktuelles ersetzen“*), nicht nur einzelne
   Dateien kopieren – seit 2.0.0 sind Block-Theme-Dateien (templates/, parts/,
   patterns/, blocks/) entfallen.
2. Einträge als normale Beiträge oder im eigenen Inhaltstyp „blog“ anlegen
   und ein **Beitragsbild** setzen. Private Einträge erscheinen in den
   Ansichten für alle Besucher (ab 2.1.0, siehe Changelog).
3. Logo setzen: *Design → Customizer → Website-Informationen → Logo* (72 px
   hoch im Kopf; ohne Logo erscheinen Titel und Untertitel allein).
4. Menü anlegen: *Design → Menüs* – eine Menüzuweisung für die Position
   **„Hauptmenü“** erstellen. Ohne Menü fällt das Theme auf eine einfache
   Seitenliste zurück.
5. Vorgaben der Startseite einstellen: *Design → Customizer →
   „Tagebuch-Startseite“* – Standard-Ansicht (Kalenderblatt, Galerie,
   Zweispaltig, Liste, Jahr), Einträge pro Ladevorgang der Raster-Ansichten
   (25/50/100/alle, Vorgabe 100) und Inhaltsbreite („Breite Fläche“ =
   bisheriger Zustand bis 1200 Pixel, „Ganze Fensterbreite“ = Ansichten
   nutzen das ganze Fenster, ab 782 Pixel Bildschirmbreite). Besucher
   weisen den Umschalter jederzeit selbst zurecht; Shortcode-Attribute
   (anzahl="…", align="…") und Deep-Links (?anzahl=…) gehen den Vorgaben vor.
6. Farbliche Stimmung wählen: *Design → Customizer → „Tagebuch-Farben“* –
   eine Farbvariation für das ganze Tagebuch (alle Ansichten und Templates,
   nicht nur die Startseite). „Papier & Kupfer (Standard)“ behält das
   mitgelieferte Design; Salbei, Ozean, Beere und Nacht tauschen nur die
   Farbtöne, kein Layout. Stil-Varianten und Design-Attribute der
   Shortcodes bleiben daneben wirksam.
7. Optional: den „Heutigen Rückblick“ nach Begriffen einschränken:
   *Design → Customizer → „Heutiger Rückblick“* – „Nur Beiträge mit diesen
   Begriffen“ (kommagetrennt, z. B. Zugfahrt, Weihnachten; gewählt wird
   nur, wenn mindestens ein Begriff im Titel oder Artikeltext vorkommt)
   und „Beiträge mit diesen Begriffen ausschließen“ (kommt einer davon im
   Titel oder Artikeltext vor, wird der Beitrag nie gewählt). Beide Felder
   leer lassen = alle Beiträge; kombinierbar.
8. Optional: Einträge für Nicht-Mitglieder ausblenden: *Design → Customizer
   → „Tagebuch-Zugang“* – „Einträge für Nicht-Mitglieder ausblenden“.
   Eingeschaltet sehen nicht eingeloggte Besucher in allen Tagebuch-
   Ansichten nur den Leer-Zustand („Keine Einträge …“) statt der
   Eintragskarten; eingeloggte Besucher sehen unverändert alles. Die
   Einzelansicht bleibt durch den Zugangsschutz (Basic Auth / Plugin)
   geschützt.

== Shortcodes ==

=== [msc_kalenderblatt] ===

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

Beispiel:

`[msc_kalenderblatt mode="month" maxEntries="12" category="urlaub"]`

Attribute:

* mode – Zeitraum-Art: „week“ (Kalenderwoche), „month“ (Standard) oder „quarter“.
* allowModeSwitch – Umschalter Woche/Monat/Quartal anzeigen. Standard: ja.
* allowFuture – Blättern in zukünftige Zeiträume erlauben (z. B. für
  vorbereitete Einträge). Standard: nein – dann zeigt ein Deep-Link in die
  Zukunft den aktuellen Zeitraum, und „Vor“ erscheint nur für Zeiträume,
  die bereits begonnen haben.
* maxEntries – maximale Eintragszahl pro Blatt, 0–100. 0 = alle (Standard).
* imageSize – Bildgröße der Einträge (Standard: mittel-groß).
* category – nur Einträge dieser Kategorie (Slug), leer = alle.
* showImages – Bilder zeigen. Standard: ja. Beispiel: showImages="nein"
* showTitle – Titel zeigen. Standard: ja.
* showExcerpt – Textauszug zeigen. Standard: ja.
* showDate – Datum unter dem Titel zeigen. Standard: nein.
* excerptLength – Länge des Auszugs in Wörtern, 5–100 (Standard: 28).
* emptyFallback – bei leerem Zeitraum die letzten Einträge aus dem
  vorausgehenden, nicht leeren Zeitraum zeigen („Letzte Einträge – …“).
  Standard: ja.

=== [msc_blaettergalerie] ===

Blättergalerie mit Buch-Effekt: neuester Eintrag groß oben, ältere werden beim
Scrollen überblättert. Ohne JavaScript eine einfache Liste.

Beispiel:

`[msc_blaettergalerie count="10" class="is-style-dunkel"]`

Attribute:

* count – Anzahl der Einträge, 2–30 (Standard: 8).
* imageSize – Bildgröße (Standard: groß).
* category – nur Einträge dieser Kategorie (Slug), leer = alle.
* showImages – Bilder zeigen. Standard: ja.
* showTitle – Titel zeigen. Standard: ja.
* showExcerpt – Textauszug zeigen. Standard: ja.
* showDate – Datum zeigen. Standard: nein.
* excerptLength – Länge des Auszugs in Wörtern, 5–100 (Standard: 20).

=== [msc_eintraege_galerie] ===

Konfigurierbares Eintrags-Raster mit optionaler Lightbox und „Mehr laden“
(nachladen ohne Seitenwechsel über die REST-API).

Mit periodNav="ja" kommt ein Zeitraum-Steuerelement wie im Kalenderblatt
dazu: Umschalter Woche/Monat/Quartal, Vor/Heute/Zurück und eine Auswahl,
wie viele Einträge pro Zeitraum geladen werden (25, 50, 100 oder alle).
Alle Schaltflächen sind echte Links und funktionieren auch ohne JavaScript
über die URL-Variablen ?galerie=2026-12 (Periode) und ?anzahl=50
(Eintragszahl). „Mehr laden“ lädt dann innerhalb des gewählten Zeitraums
nach; per Tastatur blättern ←/→ die Zeiträume und T springt zu heute
(solange kein Kalenderblatt auf derselben Seite liegt).

Dazu ein Datums-Sprung (nur mit JavaScript): Die Kalender-Schaltfläche
neben der Zeitraum-Bezeichnung öffnet ein kleines Monats-Kalenderblatt —
Jahr mittig, Monat mit ‹/› wechseln, Tag anklicken. Darunter nimmt ein
Eingabefeld fast alle gängigen Datumsangaben an (z. B. 9.12.2026,
09.12.26, 2026-12-09, „9. Dezember 2026“, „Dezember 2026“, 12.2026,
2026-W50) und zeigt sie als YYYY-MM-DD an. Enter springt zum Datum und
lädt die enthaltende Periode des aktiven Modus (Woche/Monat/Quartal).

Beispiele:

`[msc_eintraege_galerie columns="3" count="12" timeframe="30d" lightbox="ja"]`
`[msc_eintraege_galerie periodNav="ja"]` – Zeitraum-Steuerelement mit 25/50/100/alle

Attribute:

* columns – Spalten des Rasters, 1–6 (Standard: 3).
* count – Einträge pro Ladung ohne Zeitraum-Steuerelement, 1–50 (Standard: 12).
* timeframe – Zeitraum ohne Zeitraum-Steuerelement: „all“ (alle, Standard), „7d“, „30d“, „90d“ oder „365d“.
* periodNav – Zeitraum-Steuerelement anzeigen (Umschalter, Vor/Heute/Zurück
  und Eintragszahl-Auswahl 25/50/100/alle). Standard: nein. Mit ihm bestimmt
  die Auswahl im Kopf, wie viele Einträge pro Zeitraum geladen werden
  (Vorgabe über das Attribut anzahl, Standard 100); count und timeframe
  gelten dann nicht. Deep-Links: ?galerie=2026-12 und ?anzahl=50.
  Zukunftssperre wie im Kalenderblatt: „Vor“ erscheint nur für bereits
  begonnene Zeiträume.
* anzahl – Voreingestellte Eintragszahl der Lade-Auswahl mit Zeitraum-
  Steuerelement: 25, 50, 100 oder 0 (= „Alle“). Standard: 100. Auf der
  Startseite stellt der Customizer („Tagebuch-Startseite“) diese Vorgabe;
  das Attribut geht vor.
* order – Sortierung: „newest“ (neueste zuerst, Standard) oder „oldest“.
* imageSize – Bildgröße (Standard: mittel-groß).
* category – nur Einträge dieser Kategorie (Slug), leer = alle.
* showImages – Bilder zeigen. Standard: ja.
* showTitle – Titel zeigen. Standard: ja.
* showExcerpt – Textauszug zeigen. Standard: ja.
* showDate – Datum zeigen. Standard: nein.
* showComments – Kommentarzahl zeigen. Standard: nein.
* lightbox – Bilder in Leuchtkasten öffnen (Klick aufs Bild). Standard: ja.
* loadMore – Schaltfläche „Mehr Einträge laden“ anzeigen (nur mit JavaScript).
  Standard: ja.
* excerptLength – Länge des Auszugs in Wörtern, 5–100 (Standard: 24).

=== [msc_zweispaltig] ===

Zweispaltige Ansicht: zwei Spalten großer Eintrags-Karten (Bild oben,
Datum, Titel, Auszug) – ein klassisches Blog-Magazin-Grid in der Optik
des Themes. Unter 600 Pixeln Breite eine Spalte.

Standardmäßig mit dem Zeitraum-Steuerelement wie in der Galerie:
Umschalter Woche/Monat/Quartal, Vor/Heute/Zurück und Eintragszahl-Auswahl
25/50/100/alle. Alle Schaltflächen sind echte Links und funktionieren
auch ohne JavaScript über die URL-Variablen ?galerie=2026-12 (Periode)
und ?anzahl=50 (Eintragszahl). Dazu Leuchtkasten und „Mehr Einträge
laden“ (innerhalb des gewählten Zeitraums).

Beispiel:

`[msc_zweispaltig class="is-style-papier"]`

Attribute:

* periodNav – Zeitraum-Steuerelement anzeigen (Umschalter, Vor/Heute/Zurück,
  Eintragszahl 25/50/100/alle; Deep-Links ?galerie=2026-12 und ?anzahl=50,
  Zukunftssperre wie im Kalenderblatt). Standard: ja. Ohne ihm gelten
  count und timeframe.
* anzahl – Voreingestellte Eintragszahl der Lade-Auswahl: 25, 50, 100 oder
  0 (= „Alle“). Standard: 100 (Customizer-Vorgabe der Startseite, Attribut geht vor).
* count – Einträge pro Ladung ohne Zeitraum-Steuerelement, 1–50 (Standard: 12).
* timeframe – Zeitraum ohne Steuerelement: „all“ (alle, Standard), „7d“,
  „30d“, „90d“ oder „365d“.
* order – Sortierung: „newest“ (neueste zuerst, Standard) oder „oldest“.
* imageSize – Bildgröße (Standard: groß).
* category – nur Einträge dieser Kategorie (Slug), leer = alle.
* showImages – Bilder zeigen. Standard: ja. Beispiel: showImages="nein"
* showTitle – Titel zeigen. Standard: ja.
* showDate – Datum zeigen. Standard: ja.
* showExcerpt – Textauszug zeigen. Standard: ja.
* excerptLength – Länge des Auszugs in Wörtern, 5–100 (Standard: 40).
* showComments – Kommentarzahl zeigen. Standard: nein.
* lightbox – Bilder im Leuchtkasten öffnen (Klick aufs Bild). Standard: ja.
* loadMore – Schaltfläche „Mehr Einträge laden“ anzeigen (nur mit JavaScript).
  Standard: ja.

=== [msc_liste] ===

Listenansicht: kompakte Zeilen im Listmode-Stil – kleines quadratisches
Thumbnail links, daneben Titel, Meta-Zeile (Datum, Kommentarzahl, durch
Punkte getrennt) und kurzer Textauszug. Ohne Beitragsbild erscheint ein
dezenter Datums-Platzhalter. Mehrspaltig konfigurierbar (columns, Standard
4; unter 960 Pixeln zwei Spalten, unter 600 eine). Standardmäßig mit dem-
selben Zeitraum-Steuerelement wie Galerie und zweispaltige Ansicht
(?galerie=2026-12, ?anzahl=50 – auch ohne JavaScript), Leuchtkasten (auch
für die Mini-Bilder) und „Mehr Einträge laden“.

Beispiel:

`[msc_liste showComments="ja"]`

Attribute:

* periodNav – Zeitraum-Steuerelement anzeigen (wie in der Galerie).
  Standard: ja. Ohne ihm gelten count und timeframe.
* columns – Spalten der Liste, 1–6 (Standard: 4). 1 = einspaltige Liste
  mit Trennlinien zwischen den Zeilen. Unter 960 Pixeln zwei Spalten,
  unter 600 Pixeln eine.
* anzahl – Voreingestellte Eintragszahl der Lade-Auswahl: 25, 50, 100 oder
  0 (= „Alle“). Standard: 100 (Customizer-Vorgabe der Startseite, Attribut geht vor).
* count – Einträge pro Ladung ohne Zeitraum-Steuerelement, 1–50 (Standard: 12).
* timeframe – Zeitraum ohne Steuerelement: „all“ (alle, Standard), „7d“,
  „30d“, „90d“ oder „365d“.
* order – Sortierung: „newest“ (neueste zuerst, Standard) oder „oldest“.
* imageSize – Bildgröße der Mini-Thumbnails (Standard: Miniatur).
* category – nur Einträge dieser Kategorie (Slug), leer = alle.
* showImages – Thumbnails zeigen. Standard: ja.
* showTitle – Titel zeigen. Standard: ja.
* showDate – Datum in der Meta-Zeile zeigen. Standard: ja.
* showExcerpt – Textauszug zeigen. Standard: ja.
* excerptLength – Länge des Auszugs in Wörtern, 5–100 (Standard: 30).
* showComments – Kommentarzahl in der Meta-Zeile zeigen. Standard: nein.
* lightbox – Thumbnails im Leuchtkasten öffnen. Standard: ja.
* loadMore – Schaltfläche „Mehr Einträge laden“ anzeigen (nur mit JavaScript).
  Standard: ja.

=== [msc_jahr] ===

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
mit Einträgen. Mit JavaScript tauscht
der Wechsel den Block per REST aus, ohne die Seite neu zu laden;
Tastenkürzel: ←/→ blättert Jahre, T springt zum aktuellen Jahr (solange
kein Kalenderblatt auf derselben Seite liegt).

Beispiel:

`[msc_jahr showThumbs="ja"]`

Attribute:

* showThumbs – Beitragsbilder auf den besetzten Tagen zeigen. Standard: ja.
* category – nur Einträge dieser Kategorie (Slug), leer = alle.
* allowFuture – Jahre ab morgen zulassen (Vorgabe: nein — ohne dieses
  Attribut gilt die Zukunftssperre wie im Kalenderblatt).

=== Gemeinsame Attribute (alle sechs Shortcodes) ===

* align – Breite: leer (schmal/breit je nach Vorlage), „wide“ (breite Fläche,
  Standard auf der Startseite) oder „full“ (ganze Fensterbreite — ab 782
  Pixel Bildschirmbreite, sonst wie „wide“).
* class bzw. className – zusätzliche CSS-Klassen. Stil-Varianten:
  „is-style-papier“ (Standard), „is-style-minimal“, „is-style-dunkel“,
  „is-style-kontrast“.
* Design-Attribute – einzelne Ansichten abweichend gestalten:
  accentColor (Akzentfarbe), surfaceColor (Flächenfarbe), textColor
  (Textfarbe), lineColor (Linienfarbe), radius (Eckenradius 0–30),
  buttonShape („eckig“, „gerundet“, „rund“), buttonSize („klein“, „mittel“,
  „gross“). Farben als CSS-Farbe angeben, z. B. accentColor="#2e5d63".

Werte für Ja/Nein-Attribute: „ja“, „an“, „yes“, „on“, „true“, „1“ oder das
Attribut ohne Wert = ja; „nein“, „aus“, „no“, „off“, „false“, „0“ = nein.

== Changelog ==

= Unreleased =
* **Tagebuch-Zugang im Customizer (Vorgabe AN)**: Neuer Abschnitt
  „Tagebuch-Zugang“ mit der Checkbox „Einträge für Nicht-Mitglieder
  ausblenden“ — standardmäßig aktiviert. Nicht eingeloggte Besucher sehen
  in allen Tagebuch-Ansichten nur den Leer-Zustand („Keine Einträge …“)
  statt der Eintragskarten; eingeloggte Besucher sehen unverändert alles.
  Die Sperre greift auf der Query-Ebene — auch für die Haupt-Query (Feeds,
  /wp/v2/posts), die REST-Antworten und den „Heutigen Rückblick“; die
  Einzelansicht bleibt durch den Zugangsschutz geschützt.
* **Login-/Logout-Link im Header**: Rechts neben dem Menü erscheint für
  nicht eingeloggte Besucher ein „Anmelden“-Link (wp_login_url), für
  eingeloggte Besucher der Anzeigename mit einem „Abmelden“-Link
  (wp_logout_url) — ohne JavaScript, mit WordPress-Standard-Funktionen.

= 2.9.2 =
* **Suche im Header**: Das Suchformular steht direkt im Header — auf dem
  Desktop wie auf schmalen Screens, ohne Aufklappen; der Lupen-Knopf ist
  ausgeblendet (das details/summary-Gerüst bleibt als no-JS-Hülle stehen).
  Die visuell versteckten Screenreader-Labels (u. a. Skip-Link) sind jetzt
  korrekt ausgeblendet (`.screen-reader-text` in style.css).
* **Suche findet alle Tagebuch-Einträge**: Die Suche durchsucht jetzt
  dieselben Inhalte wie die Tagebuch-Ansichten — auch private Beiträge
  (die Site liegt hinter Basic Auth) und den Post-Typ „blog“. Ein
  `pre_get_posts`-Filter stellt Post-Typ und -Status über die
  gemeinsamen Helfer ein.
* **Impressum in der Fußzeile**: Existiert eine Seite mit dem Slug
  `impressum`, erscheint deren Link zentriert in der Fußzeile
  (zwischen Copyright und WordPress-Link); ohne solche Seite bleibt
  die Fußzeile unverändert.
* **Impressum nur in der Fußzeile**: Die Impressum-Seite wird aus der
  Kopf-Navigation ausgeschlossen — sowohl aus zugewiesenen Menüs
  (`wp_nav_menu_objects`-Filter) als auch aus dem Seiten-Listen-Fallback.
  Ohne solche Seite ändert sich nichts.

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
* **Neue Ansicht „Jahr“ (Jahres-Kalender)**: [msc_jahr] zeigt das Jahr
  als zwölf Monatsblätter; Tage mit Einträgen sind dunkel hervorgehoben und
  tragen das Beitragsbild des ersten Eintrags (Attribut showThumbs, plus
  category/allowFuture und die gemeinsamen Design-Attribute). Kopf mit
  Jahreszahl und Schritt-Knöpfen ‹/› direkt daneben sowie Vor/Heute/Zurück
  (?jahr=2025, echte Links — auch ohne JavaScript); Klick auf die Jahreszahl
  öffnet eine Auswahl der Jahre mit Einträgen (JavaScript-only).
  Monats-Klick öffnet das Kalenderblatt des Monats, Tag-Klick den Beitrag
  bzw. – bei mehreren Einträgen – das Kalenderblatt der Woche mit dem Tag
  aufgeschlagen (neue URL-Variable ?kalendertag=YYYY-MM-DD mit Anker
  msc-kal-tag, auch ohne JavaScript). Tastenkürzel ←/→/T (sofern kein
  Kalenderblatt auf derselben Seite liegt), Startseiten-Umschalter umfasst
  jetzt fünf Ansichten (?ansicht=…|jahr), Customizer-Standard-Ansicht
  entsprechend erweitert. Neu: inc/block-jahr.php, assets/css/jahr.css,
  assets/js/jahr.js, REST-Route /jahr; Kalenderblatt-Tages-Abschnitte
  tragen jetzt data-date="YYYY-MM-DD".
* **Heutiger Rückblick**: dezente Textzeile unter dem Menü (header.php)
  verlinkt täglich einen zufällig gewählten früheren Beitrag — an einem
  Tag für alle Besucher gleich, über die Tage wandert die Auswahl durch
  die vorhandenen Beiträge; ohne Beiträge bleibt die Zeile weg (nur
  WordPress-Kern, funktioniert ohne JavaScript). Mit gesetztem Custom-Logo
  rückt die Zeile an den linken Rand des Titel-Texts und steht damit auf
  einer Flucht mit Titel und Menü. Im Customizer (neuer Abschnitt „Heutiger
  Rückblick“) nach Begriffen einschränkbar: „Nur Beiträge mit diesen
  Begriffen“ (Positivliste) und „Beiträge mit diesen Begriffen
  ausschließen“ (Negativliste), jeweils kommagetrennt — geprüft wird
  gegen Titel und Artikeltext (Teilstring, Groß-/Kleinschreibung egal),
  beide kombinierbar; der Filter greift vor dem täglichen Mischen.
* **Farbvariationen im Customizer** (neuer Abschnitt „Tagebuch-Farben“,
  site-weit): das Papier-&-Kupfer-Design bleibt Vorgabe; wählbar sind
  Salbei, Ozean, Beere und Nacht — reine Farbwechsel für alle Ansichten
  und Templates, kein Layout. Stil-Varianten (is-style-*) und
  Design-Attribute bleiben wirksam; „Nacht“ kehrt Fläche und Schrift wie
  die Stil-Variante „dunkel“ um und verdunkelt zusätzlich den
  Leuchtkasten-Vorhang. Umsetzung über eine body-Klasse (msc-scheme-*)
  und assets/css/schemes.css; ohne eigene Wahl ändert sich nichts.

= 2.8.0 =
* **Datums-/Zeitraum-Auswahl** im Zeitraum-Steuerelement (Galerie,
  Zweispaltig, Liste): Kalender-Schaltfläche neben der Zeitraum-Bezeichnung
  öffnet ein Monats-Kalenderblatt (nur ein Blatt, Jahr oben mittig, Monat
  mit ‹/› wechseln, Tage anklickbar); darunter ein Eingabefeld, das
  gängige Datumsformate versteht (9.12.2026, 09.12.26, 2026-12-09,
  „9. Dezember 2026“, „Dezember 2026“, 12.2026, 2026-W50, 2026-Q4) und
  als YYYY-MM-DD anzeigt — Enter springt zum Datum und lädt die
  enthaltende Periode des aktiven Modus. JavaScript-only; ohne JS bleibt
  alles wie bisher (echte Links). Neu in ansichten.js und base.css
  (msc-pnav__datebtn/__picker*, Markup in inc/period-nav.php).

= 2.7.0 =
* **Liste mehrspaltig**: neues Attribut columns (1–6, **Standard 4**) für
  [msc_liste] – Raster aus kompakten Zeilen; unter 960 Pixeln zwei Spalten,
  unter 600 eine. columns="1" ergibt die bisherige einspaltige Liste mit
  Trennlinien.
* **Volle Fensterbreite**: align="full" bricht jetzt wirklich aus dem
  1200-Pixel-Raster aus und nutzt das ganze Fenster (ab 782 Pixel
  Bildschirmbreite, mit Innenabstand). Neu im Customizer
  („Tagebuch-Startseite“): **Inhaltsbreite** – „Breite Fläche“ (bisheriger
  Zustand) oder „Ganze Fensterbreite“ für alle vier Ansichten der
  Startseite.

= 2.6.0 =
* **Customizer-Abschnitt „Tagebuch-Startseite“** (Design → Customizer):
  Standard-Ansicht der Startseite (Kalenderblatt/Galerie/Zweispaltig/Liste)
  und Einträge pro Ladevorgang der Raster-Ansichten (25/50/100/alle) –
  neu: inc/customizer.php.
* **Neues Attribut anzahl** für Galerie, Zweispaltig und Liste: Voreinstellung
  der Lade-Auswahl, 25/50/100/0 (= „Alle“), **Standard jetzt 100** (bisher 25).
  Deep-Links (?anzahl=…) und die Auswahl im Kopf gehen weiterhin vor.
* Theme-Screenshot (screenshot.png) ergänzt.

= 2.5.1 =
* Hotfix: Die Dateien der neuen Ansichten (inc/block-zweispaltig.php,
  inc/block-liste.php) wurden in functions.php nicht geladen –
  [msc_zweispaltig] und [msc_liste] führten zu einem fatalen Fehler
  („Call to undefined function …_defaults()"). Jetzt in der Require-Kette.

= 2.5.0 =
* **Zwei neue Ansichten** mit demselben Zeitraum-Steuerelement wie die
  Galerie (Umschalter Woche/Monat/Quartal, Vor/Heute/Zurück, Auswahl
  25/50/100/alle; echte Links, Deep-Links ?galerie=… und ?anzahl=…,
  Zukunftssperre wie im Kalenderblatt):
  * [msc_zweispaltig] – **Zweispaltige Ansicht**: zwei Spalten großer
    Eintrags-Karten (Bild oben, Datum, Titel, Auszug) als
    Blog-Magazin-Grid; unter 600 Pixeln eine Spalte.
  * [msc_liste] – **Listenansicht**: kompakte Zeilen mit kleinem
    quadratischem Thumbnail links und Titel, Meta-Zeile (Datum,
    Kommentarzahl, durch Punkte getrennt) und Auszug daneben; ohne
    Beitragsbild ein dezenter Datums-Platzhalter.
  Beide unterstützen die Stil-Varianten (is-style-*), Design-Attribute,
  Leuchtkasten und „Mehr Einträge laden“; die Tastenkürzel ←/→/T gelten
  auch hier (sofern kein Kalenderblatt auf derselben Seite liegt).
* Startseite: Der Umschalter umfasst jetzt **vier Ansichten**
  (?ansicht=kalender|galerie|zwei|liste, Vorgabe Kalenderblatt).
* Umbenannt: Aus „Galerie-Ansicht“ wird **„Galerie“** (nur Anzeige-Texte;
  Shortcode [msc_eintraege_galerie], Klassen und Dateinamen bleiben
  unverändert).
* Gemeinsame Bausteine der drei Raster-Ansichten (Zeitraum-Steuerelement
  msc-pnav, „Mehr laden“, Leuchtkasten) wanderten in die Basisebene
  (inc/period-nav.php, assets/css/base.css, assets/js/ansichten.js) –
  alle drei teilen sich jetzt dieselbe Bedienlogik und dasselbe Script.

= 2.4.0 =
* Kalenderblatt: **Gleich hohe Blätter im Buch** – alle Tages-Seiten liegen
  mit JavaScript übereinander in einer gemeinsamen Zelle, das Blatt ist so
  hoch wie die höchste Seite. Die Umblätter-Tasten unterhalb des Eintrags
  stehen damit unabhängig von Textgröße und -länge immer an derselben
  Stelle (vorher rutschten sie je nach Textlänge auf und ab).
* Kalenderblatt: **Mini-Seiten mit Vorschaubild** – die Seitenliste rechts
  und links zeigt je Tag ein kleines Vorschaubild (erstes Beitragsbild)
  neben Tag und Eintragszahl; die Bilder verdeckter Seiten werden erst
  geladen, wenn die Seite aufgeschlagen wird. Mini-Seiten sind jetzt echte
  Schaltflächen (Tastatur wie gewohnt: Enter/Leertaste, ←/→, T).
* Galerie-Ansicht: **Zeitraum-Steuerelement** (neu, Attribut periodNav;
  auf der Startseite aktiv) – Umschalter Woche/Monat/Quartal und
  Vor/Heute/Zurück wie im Kalenderblatt, dazu eine Auswahl, wie viele
  Einträge pro Zeitraum geladen werden: 25, 50, 100 oder alle (Vorgabe 25).
  Alle Schaltflächen funktionieren auch ohne JavaScript über
  ?galerie=2026-12 und ?anzahl=50; „Mehr laden“ lädt innerhalb des
  gewählten Zeitraums nach. count und timeframe gelten nur ohne das
  Steuerelement.

= 2.3.0 =
* Kalenderblatt: **Feste Positionen** – Schaltflächen rutschen nicht mehr,
  wenn ein Ziel fehlt: Der „Heute“-Knopf bleibt (unsichtbar) im Fluss, und im
  Buch stehen beide Umblätter-Tasten auf jeder Seite; an den Rändern zeigen
  sie deaktiviert, dass es dort nicht weitergeht.
* Kalenderblatt: **Über die Periodengrenze blättern** – am ersten Tag schaltet
  „Zurück“ in den vorigen Zeitraum (öffnet dessen letztes Blatt), am letzten
  Tag „Vor“ in den nächsten. Funktioniert per Klick und per Tastatur
  (←/→); ohne JavaScript bleibt es bei den echten Vor/Zurück-Links.
* Kalenderblatt: **Tastaturnavigation** – ←/→ blättern (im Buch die Seiten,
  sonst die Zeiträume), T springt zum heutigen Zeitraum. Die Kürzel stehen
  als Hinweis in den Tooltips der Schaltflächen; in Eingabefeldern und bei
  offener Leuchtkasten-Ansicht greifen sie nicht.
* Umbenannt: Die „Einträge-Galerie“ heißt jetzt **„Galerie-Ansicht“**
  (nur Anzeige-Texte; Shortcode `[msc_eintraege_galerie]`, Klassen und
  Dateinamen bleiben unverändert).

= 2.2.0 =
* Kalenderblatt: Neues Attribut allowFuture (Standard: nein) – ohne es greift
  eine **Zukunftssperre**: Deep-Links in zukünftige Zeiträume zeigen den
  aktuellen Zeitraum, „Vor“ erscheint nur für bereits begonnene Zeiträume
  (REST liefert dann keinen „Vor“-Link, mit und ohne JavaScript).
* Startseite: Statt Kalenderblatt und Galerie-Ansicht untereinander gibt es
  einen **Umschalter** zwischen beiden Ansichten (?ansicht=kalender|galerie,
  Vorgabe Kalenderblatt; echte Links, funktioniert ohne JavaScript, die
  Kalender-Deep-Link-Variable ?kalender=… bleibt beim Wechsel erhalten).
* Kalenderblatt als **Buch** (nur mit JavaScript): Ein Tag groß aufgeschlagen,
  die übrigen Tage verkleinert als Mini-Seiten davor und danach – anklickbar
  bzw. per Umblätter-Tasten (auch mit Tastatur bedienbar), Übergang
  respektiert „Weniger Bewegung“. Ohne JavaScript bleibt die Tages-Liste.

= 2.1.0 =
* Die drei Ansichten laden jetzt normale Beiträge **und** Einträge im eigenen
  Inhaltstyp „blog“ (Abfragen mit post_type post + blog).
* Private Einträge erscheinen in allen Ansichten für alle Besucher: Die
  Abfragen fragen „veröffentlicht“ und „privat“ ab — bewusst ohne
  Rechteprüfung, passend zur Site hinter Basis-Authentifizierung (wie schon
  der Schalter „Private Einträge für alle Besucher anzeigen“ aus 1.1.1).
  Die Einzelansicht und Archive folgen weiterhin den Kern-Regeln von
  WordPress (privat dort nur mit Leserecht sichtbar).

= 2.0.0 =
* Klassisches Theme: Die drei Ansichten sind jetzt **Shortcodes**
  ([msc_kalenderblatt], [msc_blaettergalerie], [msc_eintraege_galerie]) statt
  Blöcke – Markup, Klassen und JavaScript-Verhalten bleiben unverändert.
* PHP-Templates (header, footer, Blog-Index, Archive, Suche, Einzelansicht,
  Seiten, Kommentare, 404) ersetzen die Block-Vorlagen; kein Site-Editor mehr.
* Neues Layout-Stylesheet (assets/css/site.css) übernimmt Kopfzeile, Fußzeile,
  Kachel-Raster der Übersichten, Einzelansicht, Suchformular, Pagination und
  Kommentare; Farben, Abstände, Schriften und Schaltflächen weiterhin aus
  theme.json.
* Kurzextras der Block-Ära entfallen: keine Editor-Einstellpanels mehr;
  Styling der Ansichten läuft über Shortcode-Attribute (Design-Attribute,
  Stil-Varianten, align/class). Alles Übrige ist unverändert.
* Startseite (Beitragsindex) zeigt Kalenderblatt und Galerie-Ansicht wie
  bisher; Kopfbild/Logo über Customizer, Menü über Design → Menüs.
* Menü-Zweig ohne JS aufklappbar (Hover/Tastaturfokus); Fokus-Stile auch für
  Menü, Kacheln und Beitragsnavigation.

= 1.2.0 =
* Rücknahme der Private-Beiträge-Änderung aus 1.1.0/1.1.1: Alle Abfragen
  fragen wieder ausschließlich „veröffentlicht“ ab (Verhalten wie 1.0.0).
  Die Sichtbarkeit liegt vollständig bei WordPress und den eingesetzten
  Plugins.
* Customizer-Abschnitt „Tagebuch“ entfernt.

= 1.1.1 =
* Nur Versionsanhebung zum sauberen Aktualisieren; Inhalt identisch mit dem
  korrigierten 1.1.0-Build (Anzeige privater Beiträge für angemeldete Nutzer,
  Customizer-Schalter „Private Einträge für alle Besucher anzeigen“).
* Hinweis: Beim Aktualisieren die Theme-Dateien vollständig ersetzen
  (Design → Themes → Theme hochladen → „Aktuelles ersetzen“), nicht nur
  einzelne Dateien kopieren.

= 1.1.0 =
* Private Beiträge werden angezeigt: Angemeldete Nutzer mit Leserecht sehen
  sie in allen Ansichten, beim „Mehr laden“ und in der Vorschau.
* Design-Anpassungen pro Ansicht: eigene Akzent-, Flächen-, Text- und
  Linienfarben, Eckenradius sowie Form und Größe von Schaltflächen.
* Vier Stil-Varianten für alle drei Ansichten: Papier, Minimal, Dunkel,
  Kontrast.
* Kalenderblatt: bei leerem Zeitraum optional die letzten Einträge aus dem
  vorausgehenden, nicht leeren Zeitraum zeigen („Letzte Einträge – …“).
* Auf leeren Websites zeigt die Vorschau Beispieldaten.

= 1.0.0 =
* Erste Veröffentlichung: Kalenderblatt, Blättergalerie, Einträge-Galerie,
  Editor-Einstellungen, REST-basiertes Nachladen, Leuchtkasten.

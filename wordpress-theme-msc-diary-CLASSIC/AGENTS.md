# AGENTS.md — MSC Diary

Anleitung für Coding-Agents (und Menschen) in diesem Repository.

## Was das ist

WordPress-**klassisches PHP-Theme** für ein Bild-Tagebuch, Slug `msc-diary`.
Seit 2.0.0 kein Block-Theme mehr: keine FSE-Templates, kein Site-Editor, keine
Blöcke. Die fünf Tagebuch-Ansichten sind **Shortcodes**, die in beliebige
Beiträge/Seiten eingebunden werden:

| Shortcode | Zweck |
|---|---|
| `[msc_kalenderblatt]` | Einträge eines Zeitraums (Woche `2026-W50` / Monat `2026-12` / Quartal `2026-Q4`) als „Papierblatt" |
| `[msc_blaettergalerie]` | Neuester Eintrag groß oben, ältere darunter als Stapel, der sich beim Scrollen überblättern lässt |
| `[msc_eintraege_galerie]` | Galerie: konfigurierbares Raster (Spalten, Bildgröße, Zeitraum, Lightbox, „Mehr laden"); optional Zeitraum-Steuerelement + Lade-Auswahl 25/50/100/alle (periodNav) |
| `[msc_zweispaltig]` | Zweispaltige Ansicht: zwei Spalten großer Entry-Cards als Blog-Magazin-Grid; standardmäßig mit periodNav |
| `[msc_liste]` | Listenansicht: kompakte Zeilen (kleines quadratisches Thumbnail, Titel, Meta-Punktlinie, Auszug); standardmäßig mit periodNav |
| `[msc_jahr]` | Jahres-Kalender („Jahr"): zwölf Monatsblätter, besetzte Tage dunkel + Thumbnail; Monat → Kalenderblatt, Tag → Beitrag bzw. Kalenderblatt-Woche (?kalendertag=) |

Die drei Raster-Ansichten (Galerie, Zweispaltig, Liste) teilen sich das
Zeitraum-Steuerelement (`inc/period-nav.php`, Klassen `msc-pnav__*`) und das
gemeinsame Script `assets/js/ansichten.js` (Handle `msc-diary-ansichten`).
Die Jahres-Ansicht (Kalender) steht separat daneben (`inc/block-jahr.php`,
`assets/js/jahr.js`) und nutzt die Zeitraum-Mathematik um Jahr-Erweiterungen
in `inc/periods.php`.

Harte Randbedingungen (nicht verhandeln, nur erweitern):

- **Nur WordPress-Kern**: Beiträge, Beitragsbilder, Kategorien/Schlagwörter, REST-API. Keine CPTs, keine eigenen Tabellen, keine externen Libraries, kein Build-Schritt (JS/CSS liegen fertig im Repo).
- Zielsystem WP 6.6+, PHP 8.0+, `theme.json` nur als **Token-Quelle** (Presets, Styles, layout-Sizes), Textdomain `msc-diary`.
- **Desktop ist primär**, aber jede Ansicht braucht eine brauchbare Mobile-Variante.
- Ohne JS muss alles lesbar/navigierbar bleiben (siehe „no-JS-Vertrag" unten).

## Verzeichniskarte

```
style.css                  Theme-Header (PFLICHT, Version!) + nur globale focus/no-js-Regeln
theme.json                 Design-Tokens (Farben base/base-2/contrast/contrast-2/accent/
                           accent-2/line, spacing 20–70, Schatten soft/lifted, Fonts display/body,
                           layout contentSize 680 / wideSize 1200) — kein FSE mehr, aber WP
                           druckt daraus weiterhin die Preset-CSS-Variablen
functions.php              Theme-Setup, Asset-Handles, Enqueue-Kette, no-js-Swap,
                           Such-Filter (pre_get_posts: Post-Typ/-Status der
                           Suche über die gemeinsamen Helfer),
                           msc_diary_guest_gate_main_query() (pre_get_posts:
                           leert die Haupt-Query für Nicht-Mitglieder, wenn
                           der Tagebuch-Zugang gesperrt ist)
header.php / footer.php    Kopfzeile (Custom-Logo, Nav + Such-Kippe +
                           Login-/Logout-Link msc_diary_auth_link();
                           darunter dezent der
                           „Heutige Rückblick“ — täglicher Zufallsbeitrag,
                           msc_diary_rueckblick()) / Fußzeile (Copyright,
                           Impressum-Link falls Seite mit Slug 'impressum'
                           existiert — msc_diary_impressum_link(), WordPress-Link)
index.php / home.php       Fallback-Loop / Blog-Index (Umschalter Jahr /
                           Kalenderblatt / Galerie / Zweispaltig / Liste via ?ansicht=;
                           Vorgabe-Ansicht, Eintragszahl und Inhaltsbreite aus dem
                           Customizer, Deep-Links gehen vor)
archive.php / search.php   Kategorie/Schlagwort/Datum-Archive / Suchergebnisse
single.php / page.php      Einzelbeitrag / statische Seite
comments.php               Kommentarliste + Formular
searchform.php             Pill-Suchformular
404.php                    Fehlerseite
inc/periods.php            Zeitraum-Mathematik (W/M/Q + Jahr für die Kalender-Ansicht),
                           alle Funktionen mit Präfix msc_diary_*
inc/render.php             Gemeinsame Entry-Card (`msc-entry__*`), Lightbox, „Mehr laden“,
                           Platzhalter, Query, Design-Inline-Stil, Root-Attribute
inc/period-nav.php         Zeitraum-Steuerelement der Raster-Ansichten (Galerie/Zweispaltig/
                           Liste): `msc_diary_period_nav_state()` (Deep-Link/REST-Kontext,
                           Zukunftssperre), `_period_nav_query()` (posts_per_page aus der
                           Lade-Auswahl), `_period_nav_head()` (Markup msc-pnav__*),
                           `_timeframe_days()` (Tage-Filter ohne periodNav)
inc/block-kalenderblatt.php / block-blaettergalerie.php / block-eintraege-galerie.php /
                           block-zweispaltig.php / block-liste.php / block-jahr.php
                           Render-Funktionen + Defaults je Ansicht (Dateinamen historisch —
                           enthalten seit 2.0.0 KEINE Block-Registrierung mehr; die drei
                           Raster-Ansichten rufen die period-nav-Helfer)
inc/shortcodes.php         Shortcode-Tags, Attribut-Normalisierung (Strings→bool/int),
                           wpautop-Frühfilter (the_content, Prio 8)
inc/rest.php               REST-Routen, Attribut-Schemas, Sanitizing
inc/customizer.php         Customizer-Abschnitt „Tagebuch-Startseite“: Standard-Ansicht
                           (msc_diary_home_view: kalender|galerie|zwei|liste|jahr),
                           Eintragszahl der Raster-Ansichten
                           (msc_diary_home_anzahl, 25/50/100/0 — 2.6.0) und Inhaltsbreite
                           (msc_diary_home_width, wide|full — 2.7.0; full = volle
                           Fensterbreite via CSS-Ausbruch in site.css, ab 782px).
                           Daneben „Tagebuch-Farben“ (site-weit — 2.9.0):
                           msc_diary_color_schemes() (Slugs ↔ Blöcke in schemes.css!),
                           Setting msc_diary_color_scheme (Vorgabe „standard“ = keine
                           body-Klasse), body_class-Filter setzt msc-scheme-<slug>.
                           Daneben „Heutiger Rückblick“ (site-weit — 2.9.0):
                           msc_diary_rueckblick_begriffe (Whitelist) +
                           msc_diary_rueckblick_begriffe_ausschluss (Blacklist),
                           kommagetrennte Suchbegriffe (sanitize_text_field;
                           Begriffs-Parsing im Render, siehe template-tags.php)
                           Daneben „Tagebuch-Zugang“ (site-weit): Checkbox
                           msc_diary_hide_entries_guests (Vorgabe AN) —
                           Nicht-Mitglieder sehen dann nur den Leer-Zustand
                           (Sperre auf Query-Ebene, siehe
                           msc_diary_entries_gated_for_visitor() in
                           inc/render.php)
inc/template-tags.php      Loop-Karte, Begriffe-Zeile, Beitragsnavigation, Kommentar-
                           Callback, Suchformular, Impressum-Link für die Fußzeile
                           (msc_diary_impressum_link() — Seite mit Slug 'impressum',
                           sonst ''), Seiten-Menü-Fallback; die Impressum-Seite wird
                           aus der Kopf-Navigation ausgeschlossen
                           (msc_diary_impressum_page_id() + wp_nav_menu_objects-Filter
                           + Fallback-Ausschluss),
                           „Heutiger Rückblick“ (msc_diary_rueckblick($logo_einzug,
                           $filter = ['include' => Begriffe, 'exclude' => Begriffe] —
                           Match gegen Titel + Artikeltext vor dem Mischen) +
                           msc_diary_rueckblick_trifft($begriffe, $text) +
                           msc_diary_rueckblick_begriffe($raw) +
                           msc_diary_rueckblick_filter() [liest die Customizer-Settings])
assets/css/site.css        NEU: Layout der PHP-Templates (Header, Nav, Footer, Grid,
                           Kacheln, Single, Pagination, Kommentare)
assets/css/base.css        geteilte Styles (Handle msc-diary-base): Entry-Card, Leer-Meldung,
                           Zeitraum-Steuerelement (msc-pnav), „Mehr laden“, Lightbox
assets/css/variations.css  Stil-Varianten (papier/minimal/dunkel/kontrast) via is-style-*
                           (generisch über --msc-* — gilt automatisch für neue Wurzeln)
assets/css/schemes.css     Farbvariationen (Customizer „Tagebuch-Farben“ — 2.9.0):
                           definiert die theme.json-Presets (7 Kernfarben + papier/
                           ink/ink-line, Nacht zusätzlich Schatten + --msc-backdrop)
                           auf body.msc-scheme-<slug> neu; Slugs ↔ inc/customizer.php
                           (msc_diary_color_schemes) zusammen halten
assets/css/<view>.css      Ansichts-Styles (kalenderblatt, blaettergalerie, eintraege-galerie,
                           zweispaltig, liste, jahr)
assets/js/rest.js          window.mscDiaryRequest(route, params) – sendet X-WP-Nonce, wenn gesetzt
assets/js/kalenderblatt.js | blaettergalerie.js | ansichten.js | jahr.js
                           (ansichten.js = Galerie/Zweispaltig/Liste: „Mehr laden“,
                           periodNav-Klicks → REST-Austausch der Wurzel, pushState/popstate,
                           Datums-Wahl (Kalenderblatt-Popover + Eingabefeld, Enter = Sprung),
                           Tastatur ←/→/T ohne Kalenderblatt, Lightbox)
                           (jahr.js = Jahres-Kalender: Vor/Heute/Zurück + Jahres-Auswahl →
                           REST /jahr, Tastatur ←/→/T ohne Kalenderblatt)
dist/                      Nur Ausgabe (ZIP), nie einchecken/bearbeiten;
                           msc-diary-1.2.0.zip = letzter Stand als Block-Theme (Fallback)
```

## Enqueue-Kette (functions.php, `msc_diary_frontend_assets`)

Styles als feste Kette (jede hängt an der vorherigen):
`msc-diary-style` (style.css) → `msc-diary-site` → `msc-diary-base` →
`msc-diary-variations` → `msc-diary-schemes` (Farbvariationen) →
die sechs Ansichts-CSS (kalenderblatt, blaettergalerie,
eintraege-galerie, zweispaltig, liste, jahr; hängen an variations).
Scripts pauschal im Footer: `msc-diary-rest` (+ `mscDiary.root` via wp_localize_script),
daran hängend kalenderblatt, blaettergalerie, das gemeinsame
`msc-diary-ansichten` (Galerie/Zweispaltig/Liste) und `msc-diary-jahr`
(Jahres-Kalender) — ohne passendes Markup im DOM tun sie nichts.

## Die Verträge (bei jeder Änderung synchron halten!)

### 1. Attribut-Kette (3 Code-Stellen + Doku!)

Ein Attribut existiert an diesen Stellen und muss überall identisch benannt sein:

1. `inc/rest.php` → `msc_diary_attr_schemas()` (Typ bool/int/enum/…, min/max, Enum-Werte)
2. Render-Funktion in `inc/block-*.php` → `*_defaults()` + Verwendung (inkl. Clamp)
3. Konsumenten: Shortcode (automatisch — `msc_diary_prepare_shortcode_atts()` liest das
   Schema und normalisiert Strings) und REST (ebenfalls über den Schema-Sanitizer)
4. `readme.txt` → Attribut-Dokumentation für Nutzer

Neues Attribut = alle Stellen ändern. Der Bool-String-Parser in
`msc_diary_prepare_shortcode_atts()` (ja/nein/an/aus/on/off/…) hängt am Schema-Typ —
einen neuen Typ dort berücksichtigen.

### 2. Markup-/Klassen-Vertrag (PHP ↔ CSS ↔ JS)

Alle Klassen beginnen mit `msc-`, BEM mit `__` (Element) und `--` (Modifikator):

- Entry-Card (geteilt): `msc-entry`, `__media(-link,--empty)`, `__img`, `__ph[-day|-mon]`, `__date`, `__title(-link)`, `__excerpt`, `__meta`, `__comments`; leerer Zustand `msc-empty`
- Kalenderblatt: `msc-kal`, `__head`, `__body`, `__sheet`, `__switchbtn`, `__navbtn(--prev/--next)`
  (data-nav prev/today/next, `title`-Tooltips mit Tastenkürzeln, `is-hidden`
  am Heute-Knopf = unsichtbar im Fluss statt entfernt — feste Positionen);
  Buchmodus (nur durch JS gesetzt): Root `msc-kal--book`, Wrapper
  `__bookside(--before/--after)` / `__bookpage`. Seit 2.4.0 liegen ALLE
  Tages-Seiten gestapelt in `__bookpage` (eine Grid-Zelle, `grid-area: 1/1`,
  verdeckte nur `visibility: hidden`) → gleich hohe Blätter, die
  Umblätter-Tasten (`__pagebtns`/`__pagebtn` mit `data-page`, immer beide
  `--prev`/`--next`, an den Rändern `disabled` bzw. Sprung in den angrenzenden
  Zeitraum) stehen auf jedem Blatt an derselben Stelle. Tage tragen
  `data-book-index` + `is-open`/`aria-hidden`; die Mini-Seiten sind echte
  `<button class="msc-kal__pageface">` (`data-bookpage`, `data-book-index`,
  `is-before`/`is-after`, `hidden` an der offenen Seite) mit Vorschaubild
  `__pagethumb` sowie `__pageday`/`__pagecount`; `__pagecontent` umschließt
  den Tagesinhalt (Bilder verdeckter Seiten: src/srcset/sizes in
  `data-msc-src/-srcset/-sizes` verschoben, beim Aufschlagen zurück);
  seit 2.9.1 schmale, bildhohe Vor-/Zurück-Pfeile `__medianav` /
  `__medianavbtn(--prev/--next)` (`data-medianav` prev/next, JS-only)
  links/rechts des ersten Bildes der offenen Seite, außen am Blattrahmen
  verankert (positionsstabil bei wechselnden Bildgrößen, Bild zentriert
  dazwischen) — Klick blättert wie die Umblätter-Tasten (auch über die
  Periodengrenze), an den Periodenrändern `disabled`;
  Tages-Abschnitte tragen seit 2.9.0 `data-date="YYYY-MM-DD"`, der per
  `?kalendertag=` adressierte zusätzlich `id="msc-kal-tag"` (Anker der
  Jahres-Ansicht; JS schlägt den Tag im Buch auf, siehe kalenderblatt.js)
- Blättergalerie: `msc-bgal`, `__viewport` (`data-viewport`), `__track` (`data-track`), `__sheet` (`data-sheet`, `--i`/`--n`), `__hint` (`data-hint`)
- Galerie: `msc-egal`, `__grid` (`--cols`), `__item` (li)
- Zweispaltig: `msc-zwei`, `__grid`, `__item` (li) — Karten sind Entry-Cards
- Liste: `msc-list`, `__list` (ul), `__item` (li), `__post` (article), `__thumb`
  (`--empty` = Datums-Platzhalter mit `__ph-day`/`__ph-mon`), `__img`, `__body` (Textspalte),
  `__title(-link)`,
  `__meta` (Punkt-Trenner via `> * + *::before`), `__date`, `__comments`, `__excerpt`;
  mehrspaltig seit 2.7.0: Attribut `columns` (1–6, Standard 4) → ul erhält
  `style="--cols:N"` und ab 2 Spalten die Modifikator-Klasse `__list--multi`
  (Raster; <960px zwei Spalten, <600px eine; Trennlinien nur bei 1 Spalte)
- Jahres-Kalender („Jahr“, inc/block-jahr.php): Wurzel `msc-jahr`
  (trägt `data-year="2026"`), Kopf `__head` mit `__labelwrap`
  (Positionierung, enthält `__label` (h2) mit den Schritt-Knöpfen
  `__stepbtn` (`data-nav` prev/next, echte Links wie die Nav-Knöpfe,
  `aria-disabled`-Platzhalter bei Zukunftssperre/Vorschau) um den
  JS-only-Auslöser
  `__yearbtn` (`data-yearbtn`/`aria-expanded`/`aria-controls`) und dem
  Jahres-Text `__year` sowie das Popover `__picker` (`hidden`,
  `__pickertitle`, `__pickergrid` mit `__pickeryearbtn`-Links
  (`data-year`, `is-active`)), dazu `__nav`/
  `__navbtn(--prev/--today/--next)` (`data-nav`, href mit `?jahr=YYYY`,
  `is-hidden` am Heute-Knopf). Raster `__grid` mit zwölf `__month`-
  Abschnitten: `__monthhead`/`__monthlink` (Monat → `?ansicht=kalender&kalender=YYYY-MM`),
  `__days` (7 Spalten; Startversatz über führende leere `__day`-Zellen
  (`aria-hidden`), der Wert steht zusätzlich als `--msc-jahr-start`-Inline-Stil
  am `__days`-Container),
  Wochentage `__wd`, leere Zellen/Tag ohne Eintrag `__day`, besetzter Tag
  `__daylink` (dunkel, mit `__thumb`/`__img` (Beitragsbild des ersten
  Eintrags), `__num`, Zähler `__count`; href = Beitrag bzw.
  `?ansicht=kalender&kalender=YYYY-Wnn&kalendertag=YYYY-MM-DD#msc-kal-tag`).
  Navigation über URL-Variable `?jahr=<YYYY>`, REST-Route `/jahr`.
  Statisch alle Links (Monate, Tage, Vor/Heute/Zurück) — nur die
  Jahres-Auswahl ist JS-only (jahr.js).
- Zeitraum-Steuerelement der Raster-Ansichten (Galerie/Zweispaltig/Liste,
  inc/period-nav.php): Kopf `msc-pnav__head` mit `__switch`/`__switchbtn`
  (`data-switch` + `data-period`), `__load`/`__loadbtn` (`data-load` =
  25/50/100/0), `__labelwrap` (Positionierung, enthält Label + Datums-Wahl +
  Popover), `__label` (h2), `__nav`/`__navbtn(--prev/--today/--next)`
  (`data-nav` + `data-period`, `is-hidden` am Heute-Knopf). Die Wurzel trägt
  dann `data-mode`/`data-period`/`data-anzahl`; Navigation über URL-Variablen
  `?galerie=<Periode>` und `?anzahl=<25|50|100|0>` (Links erhalten
  `ansicht`/`kalender` anderer Ansichten). `is-loading` an der Wurzel beim
  REST-Austausch (JS). Vorgabe der Lade-Auswahl: Attribut `anzahl`
  (25/50/100/0, Standard 100; Startseite über Customizer-Vorgabe) —
  Priorität REST-Kontext → `?anzahl=`-Deep-Link → Attribut.
  Datums-Wahl (2.8.0, JS-only): `__datebtn` (`data-datebtn`,
  `aria-expanded`/`aria-controls`) öffnet `__picker` (`hidden`,
  `data-start` = Periodenbeginn YYYY-MM-DD) mit `__pickerhead`
  (`__pickeryear` mittig oben, `__pickermonth` mit `__pickerbtn`
  (`data-pickerprev`/`data-pickernext`) um `__pickername`),
  `__pickergrid` (Wochentage `__pickerwd`, Tage `__pickerday`
  `data-date="YYYY-MM-DD"`, `is-out`/`is-today`/`is-selected`) und
  `__pickerfield`/`__pickerinput` (`data-pickerinput`, Anzeige immer
  YYYY-MM-DD, Enter = Sprung in die Periode des aktiven Modus —
  Parsing tolerant, siehe parseDateValue in ansichten.js).
- „Mehr laden“ (geteilt): `.msc-more`/`.msc-more__btn` (`data-more` = uid,
  `data-loading`), JS-only (unter `no-js` ausgeblendet)
- Lightbox (geteilt): `dialog.msc-lightbox`, `__img`, `__close`; Links mit
  `data-lightbox="1"` (delegierter Listener in ansichten.js, gilt auch für
  nachgeladene Einträge)
- Startseiten-Umschalter (home.php): `msc-viewswitch`, `__btn`, `is-active`
  (echte Links via `?ansicht=kalender|galerie|zwei|liste|jahr`)
- Such-Kippe (header.php): `msc-hsearch`, `__btn` (Lupen-summary, per CSS
  überall ausgeblendet), `__icon`, `__panel` (Pill-Suchformular via
  get_search_form(); das Formular steht direkt im Header — Desktop wie Mobil,
  kein Aufklappen; das details/summary-Gerüst bleibt als no-JS-Hülle stehen,
  das Panel ist per CSS immer offen)
- Login-/Logout-Link (header.php): `msc-header__auth` mit `__user`
  (Angemeldet als …, nur eingeloggt) und `__login`/`__logout` (Links)
- Templates: `msc-main` (breit, 1200), `msc-narrow` (680), `msc-grid`/`msc-card__*`,
  `msc-sep`, `msc-postnav`, `msc-comments__*`, `msc-comment__*`, Pagination unter
  `.msc-main .pagination`; „Heutiger Rückblick“ (header.php): `msc-rueckblick`,
  `__label`, `__link`, Modifikator `--logo` (mit Custom-Logo: Einzug auf den
  Titel-Text, damit Titel/Menü/Rückblick auf einer Flucht stehen; Server-Ausgabe,
  kein JS); Fußzeile (footer.php): `msc-footer` (zentriert), `__line` (Zeile —
  Copyright, Impressum-Link aus msc_diary_impressum_link() nur bei Seite mit
  Slug 'impressum', WordPress-Link)

Ansichts-Wurzel trägt weiterhin `data-block="<slug>"` (kalenderblatt |
blaettergalerie | eintraege-galerie — Name aus Vertragsgründen unverändert! |
zweispaltig | liste | jahr) und `data-attrs="<JSON>"` (HTML-escaped), sodass JS die
konfigurierten Attribute nachladen kann. `msc_diary_block_uid()` liefert
eindeutige IDs (`msc-kal-1`, `msc-bgal-2`, `msc-egal-3`, `msc-zwei-4`,
`msc-list-5`, `msc-jahr-6`, …) pro Request. Stil-Varianten (`is-style-papier|minimal|dunkel|
kontrast`) kommen über `className`/`class` auf die Wurzel.

### 3. REST-Vertrag

Namespace `msc-diary/v1`:

- `GET /config` → `{sizes:[{value,label}]}` (besteht weiterhin; war Editor-Bildgrößen, aktuell ohne Frontend-Konsument)
- `GET /kalenderblatt` → `{html, mode, period, label, prev, next, today, modes}`
- `GET /blaettergalerie` → `{html}`
- `GET /eintraege-galerie` → `{html, offset}`
- `GET /zweispaltig` → `{html, offset}`
- `GET /liste` → `{html, offset}`
- `GET /jahr` → `{html, jahr}` (Jahres-Kalender komplett neu gerendert;
  Parameter `attrs` + `jahr`, der neue Stand steht im `data-year` der
  frischen Wurzel)

Die drei Raster-Routen laufen durch denselben Handler `msc_diary_rest_collection()`:
`offset` für „Mehr laden“ (Liste aus li-Elementen wird vom JS angehängt); mit
periodNav zusätzlich `mode`/`period`/`anzahl` als Parameter für Zeitraum- und
Ladezahl-Wechsel – die Antwort ist dann komplettes Block-HTML, das JS die Wurzel
ersetzen lässt. Der neue Stand (mode/period/anzahl) steht im `data-mode`/
`data-period`/`data-anzahl` der frischen Wurzel im HTML.

Alle Routen nehmen `attrs` als **JSON-String** und sanitize ihn über
`msc_diary_sanitize_attrs(block, raw)` gegen die Schemas. Frontend-Scripts rufen
`window.mscDiaryRequest(route, params)` aus `rest.js` auf — nicht selbst `fetch` bauen.

### no-JS-Vertrag

`<html class="no-js">` wird über den `language_attributes`-Filter gesetzt und von einem
Inline-Script bei `wp_head` Priorität 0 zu `js` getauscht. Regeln:

- **Kalenderblatt ohne JS**: Navigation über URL-Variable `?kalender=2026-12` (+ `#uid`-Anker); Umschalter/Vor-Zurück sind echte Links. Der **Buchmodus** (Mini-Seiten, Umblättern, `msc-kal--book`), die **Bild-Pfeile** (`msc-kal__medianav`, 2.9.1) und die **Tastaturnavigation** (←/→ blättern, T = heute — seit 2.3.0) sind JS-only — ohne JS bleibt die Tages-Liste untereinander mit echten Links. Der **Tag-Deep-Link** `?kalendertag=YYYY-MM-DD` (2.9.0, vom Jahres-Kalender) funktioniert ohne JS über den Anker `#msc-kal-tag` (PHP setzt die ID auf den Tages-Abschnitt); mit JS schlägt kalenderblatt.js den Tag im Buch auf.
- **Startseiten-Umschalter**: echte Links mit `?ansicht=kalender|galerie|zwei|liste|jahr`, funktioniert ohne JS (seit 2.9.0 fünf Ansichten).
- **Jahres-Kalender ohne JS** (2.9.0): Monate, besetzte Tage und Vor/Heute/Zurück sind echte Links (`?ansicht=kalender&kalender=…`, Beitrags-Permalinks, `?jahr=YYYY`); nur die Jahres-Auswahl (Popover an der Jahreszahl) ist JS-only — unter `no-js` versteckt, die Jahreszahl selbst bleibt sichtbar.
- **Blättergalerie ohne JS**: Stapel-Effekt nur unter `html.js`; unter `no-js` einfache Liste.
- **Zeitraum-Steuerelement der Raster-Ansichten** (periodNav, 2.4.0 Galerie /
  2.5.0 Zweispaltig + Liste, dort Standard „an“): Umschalter, Vor/Heute/
  Zurück und Lade-Auswahl (25/50/100/Alle) sind echte Links mit
  `?galerie=`/`?anzahl=` und funktionieren ohne JS; ohne JS lädt „Alle" den
  ganzen Zeitraum, da „Mehr laden" JS-only bleibt. Die Datums-Wahl
  (Kalenderblatt-Popover + Eingabefeld, 2.8.0) ist JS-only — Schaltfläche
  und Popover sind unter `no-js` versteckt.
- **„Mehr laden"** (`.msc-more`) und Lightbox sind JS-only und unter `no-js` ausgeblendet/entwertet.
- Reduzierte Bewegung (`prefers-reduced-motion`) respektieren — in allen Frontend-Scripts.

### wpautop-Vertrag (Shortcodes)

Die Ansichts-Shortcodes werden VOR wpautop expandiert:
`msc_diary_expand_view_shortcodes()` auf `the_content`, Priorität 8, ersetzt nur die
eigenen Tags via `get_shortcode_regex()` + `do_shortcode_tag()`. Grund: wpautop (Prio 10)
würde das mehrzeilige Markup (SVG, data-Attribute, `dialog`) mit Leerzeilen-`<p>`s
zerschießen; der normale do_shortcode-Lauf (Prio 11) käme zu spät. Neue Ansichts-Shortcodes
müssen in `msc_diary_shortcode_tags()` landen, sonst greifen Frühfilter und Regex nicht.

## Konventionen

- **PHP**: Präfix `msc_diary_`, eine Funktion pro Datei-Abschnitt, `php -l` muss grün sein. Escaping: `esc_html__`/`esc_attr__` für Texte, `esc_attr` für Attribute, Textdomain immer `msc-diary`.
- **CSS**: Custom Properties für Konfiguration (`--cols`, `--i`, `--n`, `--p` als Scroll-Fortschritt). Farben/Abstände/Schatten aus `theme.json`-Tokens (`--wp--preset--*`), keine Hardcodes; Content-Sizes über `--wp--style--global--content-size/-wide-size` mit Fallback 680/1200.
- **JS**: Vanilla, IIFE/Module — eine Datei pro Ansicht, die drei Raster-Ansichten teilen sich `ansichten.js`; hängt an `data-block`-Wurzeln, tolerant gegenüber Mehrfach-Instanzen (IDs statt Klassen-Selektoren für die Wurzel).
- **Eintrags-Queries**: `post_type`/`post_status` ausschließlich über die
  Helfer `msc_diary_query_post_types()` / `msc_diary_query_post_statuses()`
  in `inc/render.php` setzen (Stand 2.1.0: `['post','blog']` bzw.
  `['publish','private']` — private bewusst für alle Besucher, Site liegt
  hinter Basic Auth). Konsumiert von `msc_diary_entries_query()` und
  `msc_diary_site_has_entries()` (render.php),
  `msc_diary_period_query_args()` (periods.php) sowie dem Such-Filter
  `msc_diary_search_query()` (functions.php, pre_get_posts). Die
  Customizer-Option „Tagebuch-Zugang“ (`msc_diary_hide_entries_guests`,
  Vorgabe AN) sperrt Einträge für Nicht-Mitglieder auf Query-Ebene:
  `msc_diary_entries_gated_for_visitor()` (render.php) → `post__in => array( 0 )`
  in den beiden Query-Helfern, in den Jahres-Abfragen (block-jahr.php:
  `msc_diary_years_with_posts()`/`msc_diary_jahr_has_posts()`/Jahres-Ladung),
  im „Heutigen Rückblick“ (template-tags.php, frühzeitiges `''`), in
  `msc_diary_last_nonempty_period()` (periods.php, frühzeitiges `null`) und
  in der Haupt-Query (`msc_diary_guest_gate_main_query()`, functions.php,
  pre_get_posts — deckt Feeds und /wp/v2/posts ab); der Such-Filter bleibt
  davon unberührt (Mitglieder-Suche über Plugin).
- **Shortcode-Attribute** werden wie die früheren Block-Attribute benannt (camelCase, z. B. `showExcerpt="nein"`); `class` ist Alias für `className`.
- **Templates**: Markup der PHP-Templates an `assets/css/site.css` koppeln; Klassen nur aus dem Vertrag oben, keine Inline-Styles außer über `msc_diary_design_style()`.

## Befehle

```bash
# PHP linten (alle Dateien)
for f in $(find . -name '*.php' -not -path './dist/*'); do php -l "$f" >/dev/null || echo "FEHLER: $f"; done

# Undefinierte msc_diary_*-Aufrufe finden (php -l sieht fehlende Require-Zeilen NICHT!)
python3 - <<'EOF'
import re, glob
defined, calls = set(), set()
for f in glob.glob('**/*.php', recursive=True):
    if f.startswith('dist/'):
        continue
    src = open(f).read()
    defined |= set(re.findall(r'function\s+(msc_diary_\w+)', src))
    calls |= set(re.findall(r"(?<![\$'\"])msc_diary_\w+", src))
missing = sorted(calls - defined)
print('\n'.join(missing) if missing else 'OK: alle msc_diary_* definiert')
EOF

# JS syntax prüfen (Node vorhanden, sonst kein JS-Toolchain)
for f in assets/js/*.js; do node --check "$f" || echo "FEHLER: $f"; done

# JSON prüfen (theme.json)
php -r 'json_decode(file_get_contents("theme.json"), true, 512, JSON_THROW_ON_ERROR);' && echo OK
```

**Verträge prüfen** (ohne laufende WP-Instanz die wichtigste Absicherung):

```bash
grep -ohE 'msc-[a-z0-9_-]+' inc/*.php *.php | sort | uniq -c    # Klassen PHP…
grep -ohE '\.?msc-[a-z0-9_-]+' assets/js/*.js assets/css/*.css  # …vs CSS/JS
```

## Theme-ZIP bauen

`zip`-CLI ist **nicht** installiert und PHP hat **keine** ZipArchive-Extension — nutze Python3.
`AGENTS.md` (interne Doku) gehört **nicht** ins ZIP:

```bash
python3 - <<'EOF'
import os, zipfile
root = os.getcwd()
out = os.path.join(root, "dist", "msc-diary-2.0.0.zip")
os.makedirs(os.path.dirname(out), exist_ok=True)
if os.path.exists(out): os.remove(out)
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
    n = 0
    for dirpath, dirnames, filenames in os.walk(root):
        dirnames[:] = [d for d in dirnames if d not in ("dist", ".git")]
        for name in sorted(filenames):
            if name == "AGENTS.md":
                continue
            full = os.path.join(dirpath, name)
            zf.write(full, os.path.join("msc-diary", os.path.relpath(full, root)))
            n += 1
print(n, "Dateien ->", out)
with zipfile.ZipFile(out) as zf:
    print("testzip:", "OK" if zf.testzip() is None else "FEHLER")
EOF
```

Regeln: Alle Pfade müssen mit `msc-diary/` beginnen (Wurzelordner = Theme-Slug!),
`dist/` selbst und `AGENTS.md` ausnehmen, danach mit `python3 -m zipfile -l` bzw.
`testzip()` Integrität prüfen.

## Testlage / Grenzen

- **Keine WP-Instanz in dieser Umgebung.** Validierung läuft über `php -l`, `node --check`, JSON-Parsing und grep gegen die Verträge oben. Echtes Verhalten (Shortcode-Ausgabe mit wpautop, REST-Antworten, Scrolling, Menüs) ist in einer WP-Testumgebung bzw. auf der Live-Site zu prüfen, bevor Änderungen veröffentlicht werden.
- **Live-Site des Betreibers niemals abfragen** (liegt hinter Basic Auth; private Beiträge und Add-ons dort unangetastet lassen).
- Das Repo ist **kein Git-Repo** — Stand liegt nur als Dateien auf Disk; vor größeren Umbauten Snapshot ziehen (der Block-Theme-Stand 1.2.0 liegt zusätzlich als `dist/msc-diary-1.2.0.zip` vor).
- Versions-Tag in `style.css`, `functions.php` (`MSC_DIARY_VERSION`) und `readme.txt` beim Release zusammen hochziehen.

## Typische Aufgaben

- **Neues Shortcode-Attribut**: Kette Nr. 1 (Schema → Defaults/Render → readme.txt), Mobile-Verhalten bedenken; Bool/int/enum-Typen im Schema wählen, damit Normalisierung und Sanitizing greifen.
- **Neue Ausgabe im Entry-Card**: in `inc/render.php` zentral, Klasse in `assets/css/base.css`, Konsumation in allen Ansichten prüfen.
- **Neue Raster-Ansicht** (Muster zweispaltig/liste): `inc/block-<name>.php` (Defaults + Render
  über `msc_diary_period_nav_state/_query/_head`), Schema in `inc/rest.php` +
  `msc_diary_rest_collection_block()` + Route, Tag in `msc_diary_shortcode_tags()` +
  `msc_diary_register_shortcodes()` + Defaults-Merge in `msc_diary_prepare_shortcode_atts()`,
  CSS-Handle in functions.php, Selektoren in `ansichten.js` (ROOTS/CONTAINERS/ITEMS/
  routeOf) ergänzen, readme.txt nachziehen.
- **Template/Layout-Änderung**: Root-PHP-Template + `assets/css/site.css` zusammen ändern; Breite über `msc-main`/`msc-narrow`, nicht über neue Wrapper.
- **Neue Zeitraum-Art** (z. B. Jahr): `inc/periods.php` (`msc_diary_modes`, `_normalize_mode`, `_sanitize_period`, `_period_bounds`, `_period_neighbors`, `_period_label`, `_period_containing`, `_mode_from_period`) erweitern — Kalenderblatt und REST antworten dann automatisch.
- **Neue Stil-Variante**: `assets/css/variations.css` ergänzen und in `readme.txt` (Stil-Varianten-Liste) nachziehen.

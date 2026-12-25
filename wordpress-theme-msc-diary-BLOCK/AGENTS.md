# AGENTS.md — MSC Diary (Block-Theme)

Anleitung für Coding-Agents (und Menschen) in diesem Repository.

## Was das ist

WordPress-**Block-Theme** (Full Site Editing) für ein Bild-Tagebuch, Slug
`msc-diary`, Port des klassischen PHP-Themes ab 2.9.0. Die sechs
Tagebuch-Ansichten, der tägliche Rückblick und der Ansichtsumschalter sind
**serverseitig gerenderte Blöcke** der eigenen Kategorie „Tagebuch"
(`msc-diary`), die im Website-Editor frei kombinierbar sind:

| Block | Zweck |
|---|---|
| `msc-diary/kalenderblatt` | Einträge eines Zeitraums (Woche `2026-W50` / Monat `2026-12` / Quartal `2026-Q4`) als „Papierblatt" |
| `msc-diary/blaettergalerie` | Neuester Eintrag groß oben, ältere darunter als Stapel, der sich beim Scrollen überblättern lässt |
| `msc-diary/eintraege-galerie` | Galerie: konfigurierbares Raster (Spalten, Bildgröße, Zeitraum, Leuchtkasten, „Mehr Einträge laden"); optional Zeitraum-Steuerelement + Lade-Auswahl 25/50/100/alle |
| `msc-diary/zweispaltig` | Zweispaltige Ansicht: zwei Spalten großer Entry-Cards als Blog-Magazin-Grid; standardmäßig mit Zeitraum-Steuerelement |
| `msc-diary/liste` | Listenansicht: kompakte Zeilen (kleines quadratisches Thumbnail, Titel, Meta-Punktlinie, Auszug); ein- bis sechsspaltig |
| `msc-diary/jahr` | Jahres-Kalender („Jahr"): zwölf Monatsblätter, besetzte Tage dunkel + Thumbnail; Monat → Kalenderblatt, Tag → Beitrag bzw. Kalenderblatt-Woche |
| `msc-diary/rueckblick` | „Heutiger Rückblick" — dezent verlinkt täglich einen zufälligen früheren Beitrag (Vorgabe im header-Part); Begriffs-Filter gegen Titel + Artikeltext: Whitelist `begriffe` + Blacklist `begriffeAusschluss` (kommagetrennt, ODER in der Liste) |
| `msc-diary/ansichten` | Umschalter Jahr / Kalenderblatt / Galerie / Zweispaltig / Liste mit der gewählten Ansicht darunter; Vorgabe auf der Startseite (`templates/home.html`) |

Harte Randbedingungen (nicht verhandeln, nur erweitern):

- **Nur WordPress-Kern**: Beiträge, Beitragsbilder, Kategorien/Schlagwörter,
  REST-API, Blöcke/Site-Editor. Keine CPTs, keine eigenen Tabellen, keine
  externen Libraries, **kein Build-Schritt** (JS/CSS liegen fertig im Repo).
- Zielsystem WP 6.6+, PHP 8.0+, Textdomain `msc-diary`.
- **Desktop ist primär**, aber jede Ansicht braucht eine brauchbare
  Mobile-Variante.
- Ohne JS muss alles lesbar/navigierbar bleiben (siehe „no-JS-Vertrag" unten).

## Verzeichniskarte

```
style.css                  Theme-Header (PFLICHT, Version!) + nur globale
                           Ergänzungen (Font-Smoothing, focus-visible,
                           keine Block-Styles)
theme.json                 Design-Tokens: Palette (base/base-2/contrast/contrast-2/
                           accent/accent-2/line/papier/ink/ink-line/signal),
                           Gradients, Schatten soft/lifted, Fonts display/body,
                           layout contentSize 680 / wideSize 1200,
                           custom.msc.backdrop (Leuchtkasten-Vorhang,
                           color-mix auf contrast) und custom.msc.
                           hideEntriesGuests (bool, Vorgabe true — blendet
                           die Einträge für Nicht-Mitglieder aus, gelesen
                           von msc_diary_entries_gated_for_visitor()).
                           WP druckt daraus die
                           Preset-CSS-Variablen; kein FSE-Style-Sperrgebiet,
                           aber Farb-Variationen (styles/*.json) überschreiben
                           nur die Palette
styles/*.json              Farb-Variationen für den Website-Editor („Stile
                           durchsuchen"): salbei/ozean/beere/nacht — Dateiname
                           = Slug, title = Label. JEDE enthält ALLE 11
                           Palette-Slugs (Variations-JSON ersetzt nur gesetzte
                           Settings!); „Papier & Kupfer" (Standard) = theme.json
                           ohne eigene Datei. „Nacht" zusätzlich
                           settings.shadow.presets (soft/lifted dunkel) +
                           settings.custom.msc.backdrop
functions.php              Setup, Asset-Registrierung, Block-Registrierung,
                           Style-Map (wp_enqueue_block_style), Stil-Vorlagen,
                           Block-Kategorie „Tagebuch", no-js-Swap, Such-Filter
                           (pre_get_posts) + Haupt-Query-Gate
                           (msc_diary_guest_gate_main_query) + Impressum-Link
                           im Footer-Part und Login-/Logout-Link im
                           Header-Part (beide render_block-Filter); die
                           Impressum-Seite wird aus der Kopf-Navigation
                           ausgeschlossen (render_block_core/page-list-
                           Filter, msc_diary_page_list_exclude_impressum())
blocks/<name>/block.json   8 Block-Definitionen: apiVersion 3, category msc-diary,
                           editorScript msc-diary-editor, supports
                           {html:false, align:[wide,full], spacing margin/padding},
                           Attribute mit type+default; die sechs Ansichts-Blöcke
                           zusätzlich style: msc-diary-base
parts/header.html          Kopfzeile: Site-Logo, Navigation (Impressum-Seite per
                           Filter ausgeschlossen), Such-Block, Rueckblick und
                           Login-/Logout-Link (per render_block-Filter vor dem
                           schließenden </header> eingehängt)
parts/footer.html          „Heutiger Rückblick" (wp:msc-diary/rueckblick) / Fußzeile —
                           Impressum-Link (falls Seite mit Slug 'impressum'
                           existiert) wird per render_block-Filter in functions.php
                           vor dem schließenden </footer> eingehängt
templates/*.html           home (Vorgabe: wp:msc-diary/ansichten align wide),
                           index, single, archive, search, 404 — sonst keine
                           Tagebuch-Blöcke
patterns/*.php             4 Blockmuster (Kategorie „Tagebuch-Ansichten",
                           Slugs msc-diary/<name>): kalenderblatt,
                           blaettergalerie, eintraege-galerie,
                           tagebuch-startseite
inc/periods.php            Zeitraum-Mathematik (W/M/Q + Jahr), alle Funktionen
                           mit Präfix msc_diary_*
inc/render.php             Gemeinsame Entry-Card (msc-entry__*), Leuchtkasten,
                           „Mehr laden", Platzhalter, Query, Design-Inline-Stil,
                           Root-Attribute; Query-Posttypen/-Status ausschließlich
                           über msc_diary_query_post_types() /
                           msc_diary_query_post_statuses()
inc/period-nav.php         Zeitraum-Steuerelement der Raster-Ansichten
                           (Galerie/Zweispaltig/Liste): state/_query/_head
inc/block-kalenderblatt.php / block-blaettergalerie.php / block-eintraege-galerie.php /
                           Render-Funktionen msc_diary_render_*($attributes)
block-zweispaltig.php / block-liste.php / block-jahr.php   (zweispaltig/liste/
                           eintraege-galerie/jahr zusätzlich $context=array());
                           Defaults je Block; die drei Raster-Ansichten rufen
                           die period-nav-Helfer
inc/rueckblick.php         msc_diary_rueckblick($logo_einzug, $extra_klasse,
                           $filter = ['include' => Begriffe, 'exclude' => Begriffe]
                           — Match gegen Titel + Artikeltext vor dem Mischen) +
                           msc_diary_rueckblick_trifft($begriffe, $text) +
                           msc_diary_rueckblick_begriffe($raw) +
                           msc_diary_render_rueckblick($attributes)
inc/block-ansichten.php    Ansichtsumschalter: Views kalender|galerie|zwei|liste|
                           jahr, anzahl 25/50/100/0; ?ansicht=-Deep-Link hat
                           Vorrang vor der Block-Vorgabe
inc/rest.php               REST-Routen + Attribut-Schemas + Sanitizing
assets/css/base.css        geteilte Styles (Handle msc-diary-base): Entry-Card,
                           Leer-Meldung, Zeitraum-Steuerelement (msc-pnav),
                           „Mehr laden", Leuchtkasten, Header-Login-Link
                           (msc-header__auth*); konsumiert
                           --wp--custom--msc--backdrop mit Fallback-Kette
assets/css/variations.css  Stil-Vorlagen (papier/minimal/dunkel/kontrast) via
                           is-style-* (generisch über --msc-* — gilt automatisch
                           für neue Wurzeln)
assets/css/<view>.css      Block-Styles (kalenderblatt, blaettergalerie,
                           eintraege-galerie, zweispaltig, liste, jahr) +
                           rueckblick.css + ansichten.css
assets/js/rest.js          window.mscDiaryRequest(route, params) – sendet
                           X-WP-Nonce, wenn gesetzt; mscDiary.root via
                           wp_localize_script
assets/js/kalenderblatt.js | blaettergalerie.js | ansichten.js | jahr.js
                           (ansichten.js = Galerie/Zweispaltig/Liste: „Mehr
                           laden", periodNav-Klicks → REST-Austausch der Wurzel,
                           pushState/popstate, Datums-Wahl, Tastatur ←/→/T,
                           Leuchtkasten)
assets/js/blocks-editor.js Editor-Registrierung aller 8 Blöcke:
                           ServerSideRender-Vorschau + InspectorControls-
                           Randleiste (Einstellungen), handle msc-diary-editor
```

## Enqueue-Kette (functions.php)

**Editor**: `msc-diary-editor` (blocks-editor.js, deps wp-blocks/wp-element/
wp-block-editor/wp-components/wp-i18n/wp-server-side-render) wird früh bei
`init` 0 registriert und von **allen 8 block.json** über
`editorScript: "msc-diary-editor"` geladen — kein eigenes
enqueue_block_editor_assets nötig.

**Styles**: `msc-diary-base` (base.css) → `msc-diary-variations`
(variations.css, deps base) registriert bei `init` 0. Die acht Block-Styles
hängen per `wp_enqueue_block_style` an (Map in `msc_diary_block_styles()`,
Handle = `msc-diary-<dateiname ohne .css>`, deps `msc-diary-variations`) und
werden dadurch **nur geladen, wenn der Block im Einsatz ist** — auch in der
Site-Editor-Vorschau; kleine Dateien gibt WP inline aus. Die sechs
Ansichts-Blöcke referenzieren `style: msc-diary-base` zusätzlich direkt in
block.json.

**Stil-Vorlagen**: `msc_diary_register_style_variations()` (init 20)
registriert `register_block_style` papier/minimal/dunkel/kontrast für die
sechs Ansichts-Blöcke (NICHT rueckblick/ansichten); das CSS liegt gemeinsam
in variations.css und ist generisch über `--msc-*` gehalten.

**Scripts pauschal im Footer** (`msc_diary_frontend_assets`,
wp_enqueue_scripts): `msc-diary-rest` (+ `mscDiary.root` via
wp_localize_script), daran hängend kalenderblatt, blaettergalerie, das
gemeinsame `msc-diary-ansichten` (Galerie/Zweispaltig/Liste) und
`msc-diary-jahr` — ohne passendes Markup im DOM tun sie nichts.

**Block-Kategorie**: `msc_diary_block_categories()` hängt „Tagebuch"
(slug `msc-diary`, Icon book) an `block_categories_all`.

**no-js-Swap**: `language_attributes`-Filter setzt `class="no-js"`, Inline-
Script bei `wp_head` Priorität 0 tauscht zu `js`.

## Die Verträge (bei jeder Änderung synchron halten!)

### 1. Attribut-Kette (3 Code-Stellen + Doku!)

Ein Attribut existiert an diesen Stellen und muss überall identisch benannt
sein (camelCase, z. B. `showExcerpt`):

1. `blocks/<name>/block.json` → `attributes` (type, default; ggf. enum-Werte)
2. Render-Funktion in `inc/block-*.php` → Defaults + Verwendung (inkl. Clamp)
3. Editor-Randleiste in `assets/js/blocks-editor.js` → InspectorControls
   (Toggle/Range/Select/TextControl) mit denselben Defaults
4. `readme.txt` → Einstellungs-Dokumentation (Block-Randleiste, KEINE
   Attribut-Strings mehr — Shortcodes existieren im Block-Theme nicht)

Neues Attribut = alle Stellen ändern. REST-Sanitizing läuft über
`msc_diary_sanitize_attrs()` gegen die Schemas in `inc/rest.php`
(`msc_diary_attr_schemas()`), Typen (bool/int/enum) dort sauber wählen.

Int-Bounds (2.9.0): excerptLength 5–100, count 1–50 (blaettergalerie 2–30),
columns 1–6, maxEntries 0–100, anzahl 0–100, radius 0–30.

### 2. Markup-/Klassen-Vertrag (PHP ↔ CSS ↔ JS)

Alle Klassen beginnen mit `msc-`, BEM mit `__` (Element) und `--`
(Modifikator). Die Wurzeln lauten wie im klassischen Theme:

- Entry-Card (geteilt, inc/render.php): `msc-entry`, `__media(-link,--empty)`,
  `__img`, `__ph[-day|-mon]`, `__date`, `__title(-link)`, `__excerpt`,
  `__meta`, `__comments`; leerer Zustand `msc-empty`
- Kalenderblatt: `msc-kal` — Kopf `__head` mit `__switchbtn`, `__navbtn
  (--prev/--next)`, `__label`; Buchmodus (JS-only): `msc-kal--book`,
  `__bookside(--before/--after)`, `__bookpage`, `__pagebtns`/`__pagebtn`
  (`data-page`, --prev/--next), Mini-Seiten `__pageface` (`data-bookpage`,
  `is-before`/`is-after`) mit `__pagethumb`, `__pageday`, `__pagecount`;
  seit 2.9.1 schmale, bildhohe Vor-/Zurück-Pfeile `__medianav` /
  `__medianavbtn(--prev/--next)` (`data-medianav` prev/next, JS-only)
  links/rechts des ersten Bildes der offenen Seite, außen am Blattrahmen
  verankert (positionsstabil bei wechselnden Bildgrößen, Bild zentriert
  dazwischen) — Klick blättert wie die Umblätter-Tasten (auch über die
  Periodengrenze), an den Periodenrändern `disabled`;
  Tages-Abschnitte `data-date="YYYY-MM-DD"`, Deep-Link-Anker
  `id="msc-kal-tag"` (per `?kalendertag=`), `__pagecontent` (verdeckte
  Bilder in `data-msc-src/-srcset/-sizes`)
- Blättergalerie: `msc-bgal`, `__viewport` (data-viewport), `__track`
  (data-track), `__sheet` (data-sheet, --i/--n), `__hint` (data-hint)
- Galerie: `msc-egal`, `__grid` (--cols), `__item` (li)
- Zweispaltig: `msc-zwei`, `__grid`, `__item` (li)
- Liste: `msc-list`, `__list` (--cols, `__list--multi` ab 2 Spalten),
  `__item`, `__post`, `__thumb(--empty)`, `__img`, `__body`, `__title(-link)`,
  `__meta` (Punkt-Trenner), `__date`, `__comments`, `__excerpt`
- Jahres-Kalender: `msc-jahr` (data-year), `__head`/`__labelwrap`/`__label`,
  `__stepbtn` (data-nav prev/next), `__yearbtn` (data-yearbtn) +
  `__picker` (hidden, `__pickergrid`, `__pickeryearbtn`, data-year),
  `__nav`/`__navbtn(--prev/--today/--next)`; `__grid` mit zwölf `__month`:
  `__monthhead`/`__monthlink`, `__days` (Startversatz als führende
  `__day`-Zellen + `--msc-jahr-start`), `__wd`, `__day`, besetzt
  `__daylink` (`__thumb`/`__img`, `__num`, `__count`)
- Zeitraum-Steuerelement (inc/period-nav.php): `msc-pnav__head` mit
  `__switch`/`__switchbtn` (data-switch + data-period), `__load`/`__loadbtn`
  (data-load = 25/50/100/0), `__labelwrap`, `__label`,
  `__nav`/`__navbtn(--prev/--today/--next)`, Datums-Wahl `__datebtn` +
  `__picker` (`__pickerhead`, `__pickeryear`, `__pickermonth`,
  `__pickerbtn`, `__pickername`, `__pickergrid`, `__pickerwd`, `__pickerday`,
  `__pickerfield`/`__pickerinput`); Wurzel trägt
  `data-mode`/`data-period`/`data-anzahl`, `is-loading` (JS) beim REST-Austausch
- „Mehr laden" (geteilt): `.msc-more`/`.msc-more__btn` (`data-more` = uid,
  data-loading), JS-only
- Leuchtkasten (geteilt): `dialog.msc-lightbox`, `__img`, `__close`; Links
  mit `data-lightbox="1"`
- Rückblick: `msc-rueckblick`, `__label`, `__link`, `--logo`
- Ansichtsumschalter: `msc-viewswitch`, `__btn`, `is-active`
- Login-/Logout-Link (Header-Part): `msc-header__auth` mit `__user`
  (Angemeldet als …, nur eingeloggt) und `__login`/`__logout` (Links)

Ansichts-Wurzel trägt `data-block="<slug>"` (kalenderblatt | blaettergalerie |
eintraege-galerie | zweispaltig | liste | jahr) und `data-attrs="<JSON>"`
(HTML-escaped), sodass JS die konfigurierten Attribute nachladen kann;
`msc_diary_block_uid()` liefert eindeutige IDs (`msc-kal-1`, `msc-bgal-2`,
`msc-egal-3`, `msc-zwei-4`, `msc-list-5`, `msc-jahr-6`, …) pro Request.
Stil-Vorlagen (`is-style-papier|minimal|dunkel|kontrast`) kommen über
`className` auf die Wurzel.

### 3. REST-Vertrag

Namespace-Konstante `MSC_DIARY_REST_NAMESPACE` = `msc-diary/v1`:

- `GET /config` → `{sizes:[{value,label}]}`
- `GET /kalenderblatt` → `{html, mode, period, label, prev, next, today, modes}`
- `GET /blaettergalerie` → `{html}`
- `GET /eintraege-galerie` → `{html, offset}`
- `GET /zweispaltig` → `{html, offset}`
- `GET /liste` → `{html, offset}`
- `GET /jahr` → `{html, jahr}`

Die drei Raster-Routen laufen durch denselben Handler
`msc_diary_rest_collection()`: `offset` für „Mehr laden"; mit periodNav
zusätzlich `mode`/`period`/`anzahl` — die Antwort ist dann komplettes
Block-HTML, das JS die Wurzel ersetzen lässt (neuer Stand in
`data-mode`/`data-period`/`data-anzahl` der frischen Wurzel).

Alle Routen nehmen `attrs` als **JSON-String** und sanitize ihn über
`msc_diary_sanitize_attrs(block, raw)` gegen die Schemas. Frontend-Scripts
rufen `window.mscDiaryRequest(route, params)` aus `rest.js` auf — nicht
selbst `fetch` bauen.

### 4. URL-Variablen-Vertrag (Deep-Links)

- `?ansicht=kalender|galerie|zwei|liste|jahr` — Ansichtsumschalter; hat
  Vorrang vor der Block-Vorgabe (inc/block-ansichten.php)
- `?kalender=2026-12` (+ `#uid`-Anker) — Kalenderblatt-Zeitraum;
  `?kalendertag=YYYY-MM-DD` — Tages-Deep-Link (vom Jahres-Kalender)
- `?jahr=2025` — Jahres-Kalender
- `?galerie=<Periode>` — Zeitraum der Raster-Ansichten;
  `?anzahl=<25|50|100|0>` — Lade-Auswahl

Priorität der Lade-Auswahl: REST-Kontext → `?anzahl=`-Deep-Link → Attribut
(`msc_diary_period_nav_state()`). Beim Wechsel der Ansicht bleiben
ansichtsfremde Variablen erhalten (`msc_diary_period_nav_keep()`); Zukunftssperre
standardmäßig an („Vor" erscheint nur für bereits begonnene Zeiträume).

### 5. Style-Variations-Vertrag (Farbvariationen)

`styles/<slug>.json` — Dateiname = Slug, `title` = Label im Stile-Browse.
Variations-JSON ersetzt nur gesetzte Settings, deshalb enthält JEDE Datei
**alle 11** Palette-Slugs (base, base-2, contrast, contrast-2, accent,
accent-2, line, papier, ink, ink-line, signal — signal unverändert).
„Nacht" setzt zusätzlich `settings.shadow.presets` (soft/lifted dunkel) und
`settings.custom.msc.backdrop`. Neue Variation = neue Datei mit kompletter
Palette + Eintrag in readme.txt; „Papier & Kupfer" bleibt die theme.json-
Vorgabe ohne eigene Datei. Slugs ↔ Doku zusammen halten.

### no-JS-Vertrag

`<html class="no-js">` → Inline-Script bei `wp_head` Priorität 0 tauscht zu
`js`. Regeln:

- **Kalenderblatt ohne JS**: Navigation über `?kalender=2026-12`
  (+ `#uid`-Anker); Umschalter/Vor-Zurück sind echte Links. Buchmodus
  (Mini-Seiten, Umblättern), die Bild-Pfeile (`msc-kal__medianav`,
  2.9.1) und Tastaturnavigation sind JS-only; der
  Tages-Deep-Link `?kalendertag=` funktioniert ohne JS über den Anker
  `#msc-kal-tag`.
- **Ansichtsumschalter**: echte Links mit `?ansicht=…`, funktioniert ohne JS.
- **Jahres-Kalender ohne JS**: Monate, besetzte Tage und Vor/Heute/Zurück
  sind echte Links; nur die Jahres-Auswahl (Popover an der Jahreszahl) ist
  JS-only.
- **Zeitraum-Steuerelement**: Umschalter, Vor/Heute/Zurück und Lade-Auswahl
  sind echte Links und funktionieren ohne JS; die Datums-Wahl ist JS-only.
- **„Mehr laden"** und Leuchtkasten sind JS-only und unter `no-js`
  ausgeblendet/entwertet.
- Reduzierte Bewegung (`prefers-reduced-motion`) respektieren — in allen
  Frontend-Scripts.

## Konventionen

- **PHP**: Präfix `msc_diary_`, `php -l` muss grün sein. Escaping:
  `esc_html__`/`esc_attr__` für Texte, `esc_attr` für Attribute, Textdomain
  immer `msc-diary`.
- **CSS**: Custom Properties für Konfiguration (`--cols`, `--i`, `--n`, `--p`).
  Farben/Abstände/Schatten aus theme.json-Tokens
  (`--wp--preset--*`), keine Hardcodes; Content-Sizes über
  `--wp--style--global--content-size/-wide-size` mit Fallback 680/1200.
  Rueckblick-/Ansichten-Styles setzen
  `max-width: var(--wp--style--global--wide-size, 1200px)` +
  `margin-inline: auto` gegen das constrained-Layout (`:where()`-Regeln
  haben Spezifität 0, Klassen-Selektoren gewinnen).
- **JS**: Vanilla, IIFE/Module — eine Datei pro Ansicht, die drei
  Raster-Ansichten teilen sich `ansichten.js`; hängt an `data-block`-Wurzeln,
  tolerant gegenüber Mehrfach-Instanzen (IDs statt Klassen-Selektoren).
- **Eintrags-Queries**: `post_type`/`post_status` ausschließlich über die
  Helfer `msc_diary_query_post_types()` / `msc_diary_query_post_statuses()`
  in `inc/render.php` (Stand 2.9.0: `['post','blog']` bzw.
  `['publish','private']` — private bewusst für alle Besucher, Site liegt
  hinter Basic Auth). Konsumiert u. a. vom Such-Filter
  `msc_diary_search_query()` (functions.php, pre_get_posts). Die
  theme.json-Einstellung `custom.msc.hideEntriesGuests` (Vorgabe true)
  sperrt Einträge für Nicht-Mitglieder auf Query-Ebene:
  `msc_diary_entries_gated_for_visitor()` (render.php) → `post__in => array( 0 )`
  in den beiden Query-Helfern, in den Jahres-Abfragen (block-jahr.php:
  `msc_diary_years_with_posts()`/`msc_diary_jahr_has_posts()`/Jahres-Ladung),
  im Rückblick (inc/rueckblick.php, frühzeitiges `''`), in
  `msc_diary_last_nonempty_period()` (periods.php, frühzeitiges `null`) und
  in der Haupt-Query (`msc_diary_guest_gate_main_query()`, functions.php,
  pre_get_posts — deckt Feeds und /wp/v2/posts ab); der Such-Filter bleibt
  davon unberührt (Mitglieder-Suche über Plugin).
- **Templates/Parts**: Markup der Templates über die Core-Blöcke; keine
  Tagebuch-Blöcke außer `rueckblick` (header-Part) und `ansichten`
  (templates/home.html) — neue feste Bestandteile nur nach Abstimmung,
  Muster in `patterns/` für freies Kombinieren. Ausnahmen per Filter:
  der Impressum-Link hängt per `render_block`-Filter an den footer-Part
  (functions.php, `msc_diary_footer_impressum()`), der Login-/Logout-Link
  per `render_block`-Filter an den header-Part
  (functions.php, `msc_diary_header_auth_link()`).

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

# JS syntax prüfen (Node vorhanden, sonst keine JS-Toolchain)
for f in assets/js/*.js; do node --check "$f" || echo "FEHLER: $f"; done

# JSON prüfen (theme.json + styles/*.json + blocks/*/block.json)
python3 - <<'EOF'
import json, glob
for f in ['theme.json'] + glob.glob('styles/*.json') + glob.glob('blocks/*/block.json'):
    json.load(open(f))
print('OK: alle JSON-Dateien parsebar')
EOF

# Verträge prüfen (ohne laufende WP-Instanz die wichtigste Absicherung):
grep -ohE 'msc-[a-z0-9_-]+' inc/*.php blocks/*/block.json | sort | uniq -c    # Klassen PHP/JSON…
grep -ohE '\.?msc-[a-z0-9_-]+' assets/js/*.js assets/css/*.css                # …vs CSS/JS
```

## Theme-ZIP bauen

`zip`-CLI ist **nicht** installiert und PHP hat **keine** ZipArchive-Extension
— nutze Python3. `AGENTS.md` (interne Doku) gehört **nicht** ins ZIP:

```bash
python3 - <<'EOF'
import os, zipfile
root = os.getcwd()
out = os.path.join(root, "dist", "msc-diary-2.9.0.zip")
os.makedirs(os.path.dirname(out), exist_ok=True)
if os.path.exists(out): os.remove(out)
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
    n = 0
    for dirpath, dirnames, filenames in os.walk(root):
        dirnames[:] = [d for d in dirnames if d not in ("dist", "node_modules") and not d.startswith(".")]
        for name in sorted(filenames):
            if name == "AGENTS.md" or name.startswith("."):
                continue
            full = os.path.join(dirpath, name)
            zf.write(full, os.path.join("msc-diary", os.path.relpath(full, root)))
            n += 1
print(n, "Dateien ->", out)
with zipfile.ZipFile(out) as zf:
    print("testzip:", "OK" if zf.testzip() is None else "FEHLER")
EOF
```

Regeln: Alle Pfade müssen mit `msc-diary/` beginnen (Wurzelordner =
Theme-Slug!), `dist/` selbst und `AGENTS.md` ausnehmen, Dot-Dateien
(`.git*`, `.DS_Store`, …) nicht einpacken; danach mit
`python3 -m zipfile -l` bzw. `testzip()` Integrität prüfen.

## Testlage / Grenzen

- **Keine WP-Instanz in dieser Umgebung.** Validierung läuft über `php -l`,
  `node --check`, JSON-Parsing und grep gegen die Verträge oben. Echtes
  Verhalten (Block-Render in Site-Editor und Frontend, REST-Antworten,
  Stile-Browse, Buch-Modus, Scrolling) ist in einer WP-Testumgebung bzw.
  auf der Live-Site zu prüfen, bevor Änderungen veröffentlicht werden.
- **Live-Site des Betreibers niemals abfragen** (liegt hinter Basic Auth;
  private Beiträge und Add-ons dort unangetastet lassen).
- Das Repo ist **kein Git-Repo** — Stand liegt nur als Dateien auf Disk;
  vor größeren Umbauten Snapshot ziehen. Der klassische PHP-Theme-Stand
  2.9.0 liegt unter `/home/opencode/wordpress-theme-msc-diary/`
  (Referenz für alle Ansichts-Verträge).
- Versions-Tag in `style.css`, `functions.php` (`MSC_DIARY_VERSION`) und
  `readme.txt` beim Release zusammen hochziehen.

## Typische Aufgaben

- **Neues Block-Attribut**: Kette Nr. 1 (block.json → Render →
  blocks-editor.js → readme.txt), REST-Schema in `inc/rest.php` nicht
  vergessen; Mobile-Verhalten bedenken.
- **Neue Ausgabe im Entry-Card**: in `inc/render.php` zentral, Klasse in
  `assets/css/base.css`, Konsumation in allen Ansichten prüfen.
- **Neuer Block** (Muster einer Ansicht): `blocks/<name>/block.json` +
  `inc/block-<name>.php` (Render), Registrierung in functions.php
  (register_block_type + ggf. Style-Map), Editor-Registrierung in
  `blocks-editor.js`, Schema in `inc/rest.php`, CSS-Handle in der
  Style-Map, Selektoren in `ansichten.js` (ROOTS/CONTAINERS/ITEMS/routeOf)
  bei Raster-Ansichten, readme.txt nachziehen.
- **Neue Zeitraum-Art** (z. B. Jahr): `inc/periods.php`
  (`msc_diary_modes`, `_normalize_mode`, `_sanitize_period`,
  `_period_bounds`, `_period_neighbors`, `_period_label`,
  `_period_containing`, `_mode_from_period`) erweitern — Kalenderblatt und
  REST antworten dann automatisch.
- **Neue Farbvariation**: `styles/<slug>.json` mit ALLEN 11 Palette-Slugs,
  „Nacht"-Extras (Schatten + backdrop) nur dort, wo gewünscht; readme.txt
  nachziehen.
- **Neue Stil-Vorlage**: `assets/css/variations.css` ergänzen, Registrierung
  in `msc_diary_register_style_variations()` erweitern, readme.txt
  (Stil-Vorlagen-Liste) nachziehen.
- **Template/Layout-Änderung**: `templates/*.html` bzw. `parts/*.html` über
  Core-Blöcke ändern; Tagebuch-Breite über Block-Ausrichtung (wide/full),
  nicht über neue Wrapper.

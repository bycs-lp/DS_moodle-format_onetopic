# COURSE FORMAT Onetopic

Package tested in: moodle 5.1+ and 5.2+.

## QUICK INSTALL
Download zip package, extract the onetopic folder and upload this folder into course/format/.

## ABOUT
* **Developed by:** David Herney - davidherney at gmail dot com
* **GIT:** https://github.com/davidherney/moodle-format_onetopic
* **Powered by:** [BambuCo](https://bambuco.co/)
* **Documentation:** [En](https://bambuco.co/onetopic-en/) - [Es](https://bambuco.co/onetopic/)

## BYCS-ERWEITERUNG: KURSDESIGN

Dieser Fork (`bycs-lp/DS_moodle-format_onetopic`) erweitert One-Topic um eine eigene Seite **„Kursdesign“**.
Lehrkräfte gestalten dort die Tabs ihres Kurses mit Live-Vorschau – ohne CSS-Kenntnisse. Administratorinnen und
Administratoren legen fest, welche Designs, Farben, Formen, Szenen und Icons angeboten werden. Alle Inhalte (Bilder,
Szenen, Icons) werden als **Designpaket** importiert und sind nicht im Plugin-Code enthalten.

![Seite Kursdesign: Vorschau links, Einstellungen rechts](docs/screenshots/01-kursdesign.png)

### Was wir gemacht haben

| Bereich | Neu |
|---|---|
| **Seite „Kursdesign“** | Eigener Reiter neben „Einstellungen“. Vorschau links (Desktop, Tablet, Handy), Einstellungen rechts. Rückgängig (50 Schritte), „Alles auf Standard zurücksetzen“, Speichern führt direkt zum Kurs. |
| **Fertige Designs** | Ein Klick setzt Form, Farben und Größe. Gruppiert in **Klassisch**, **Grundschule** und **Gamification**. |
| **Anordnung der Tabs** | Schalter „Tabs: oben / links“ direkt über der Vorschau. |
| **Farben** | Ohne Farbe, eine Farbe oder bunte Palette. Paletten nach Stimmung gruppiert (Ruhig & natürlich, Sanft & pastell, Kräftig & fröhlich), Empfehlung „passt zum Design“, eigene Palette. Unter „Palette anpassen“: Farben auslassen, Reihenfolge ändern, hell und kräftig tauschen. Feste Farbregel: Tab kräftig, Untertabs mittel, Inhalt hell. Schriftfarbe automatisch gut lesbar (WCAG AA). |
| **Schrift und Rand** | Grundschulschrift (ByDS Lesen round, für Tabs und Kursinhalt) per Schnell-Button, Größe, Stärke; Rand, Linie und Ecken für alle Tabs. |
| **Einzelnen Tab gestalten** | Tab in der Vorschau anklicken: Icon wählen (mit Suche), eigene Farben und Ränder, Hintergrund. Untertabs übernehmen das Icon des Haupttabs. |
| **Szenen** | Die Tabs werden zu Gegenständen eines Bildes (z. B. Bücher im Regal, Stationen auf einer Karte, Sticker). Ein Abschnitt öffnet sich als Blatt über dem Bild und lässt sich mit ✕, Esc oder Klick daneben schließen – auch im Bearbeitungsmodus. Ein Hinweis zeigt Lernenden, was zu tun ist. |
| **Looks verwalten (Admin)** | Übersicht als Karten mit Vorschau, getrennt nach Szenen und Formen. Pro Look: CSS, Bilder (Upload), Schalter „Szene“, Hinweistext. Import und Export als Designpaket (ZIP). |
| **Tab-Icons verwalten (Admin)** | Icons hochladen (auch als ZIP), Ordner bilden Gruppen, der Dateiname ist der Suchname. Dazu die Moodle-Schul-Icons. |
| **Sicherheit** | Admin-CSS wird geprüft (keine URLs, kein `@import`, keine Escapes), Bilder nur über Platzhalter `{{img:datei.svg}}`. Hochgeladene SVGs werden von Skripten, Event-Handlern und externen Verweisen bereinigt. Icons nur aus bekannten Listen. |
| **Barrierefreiheit** | Tastaturbedienung mit sichtbarem Fokus, Pfeiltasten in den Design-Gruppen, Blatt als Dialog mit Fokusführung, keine Animation bei „Bewegung reduzieren“. |

### Beispiele

| Klassisch: Lernweg | Gamification: Abenteuer-Insel |
|---|---|
| ![Lernweg](docs/screenshots/04-lernweg.png) | ![Abenteuer-Insel](docs/screenshots/05-insel.png) |

| Gamification: Spielkarte | Grundschule: Stickerheft mit gewählten Icons |
|---|---|
| ![Spielkarte](docs/screenshots/06-spielkarte.png) | ![Stickerheft](docs/screenshots/07-stickerheft.png) |

| Szene Bücherregal | Abschnitt als Blatt geöffnet |
|---|---|
| ![Bücherregal](docs/screenshots/08-buecherregal.png) | ![Geöffnetes Blatt](docs/screenshots/09-blatt-geoeffnet.png) |

| Farben und Paletten | Icon für einen Tab wählen |
|---|---|
| ![Farben](docs/screenshots/02-farben.png) | ![Tab-Icon](docs/screenshots/03-tab-icon.png) |

![Looks verwalten](docs/screenshots/10-looks-verwalten.png)

### Einrichtung

1. Plugin installieren bzw. aktualisieren.
2. *Website-Administration → Plugins → Kursformate → One-Topic → Looks verwalten → Designpaket importieren*:
   das ZIP aus dem Repository `DS_onetopic-designpaket` hochladen. Es enthält Looks, Szenen-Bilder, Designs, Paletten
   und Tab-Icons (Grundschulicons, ByCS-Icons).
3. Optional unter *Designs und Paletten bearbeiten* das Angebot anpassen.

### Für Admins: Formate

* **Designs**, eine pro Zeile: `schlüssel|Name|Look|Palette|groß (0/1)|Beschreibung|Gruppe` – Gruppe `classic`,
  `primary` oder `game` (optional).
* **Paletten**, eine pro Zeile: `schlüssel|Name|#RRGGBB/#RRGGBB …|Gruppe` – Gruppe `calm`, `pastel` oder `bright`
  (optional); die helle Farbe wird sonst berechnet.
* **Look-CSS** wird automatisch in
  `:is(#tabs-tree-start, .onetopic-preview).onetopic-look-<schlüssel>` (dreifach) eingebettet: über den Kursfarben,
  unter den Styles eines Abschnitts. Bilder mit `{{img:datei.svg}}`. CSS-Variablen pro Tab: `--ot-c`, `--ot-c-text`,
  `--ot-m`, `--ot-m-text`, `--ot-l`, `--ot-l-text`, `--ot-inner`, `--ot-inner-text`.
* **Designpaket (ZIP):** `design.json` (Looks, Designs, Paletten), `images/<look>/…`, `icons/<ordner>/…`.

### Technik

* Kursweite Einstellungen als Kursformat-Optionen, keine neuen Tabellen.
* Vorschau per Fragment-API mit demselben Code wie die Kursseite.
* Bilder und Icons im Systemkontext (Dateibereiche `lookimages`, `tabicons`), ausgeliefert über `pluginfile.php`.
* Neue Klassen unter `classes/local/` (u. a. `appearance`, `course_design`, `design_catalog`, `design_page`,
  `design_package`, `look_images`, `svg_sanitiser`, `tab_icons`), JavaScript in `amd/src/design*.js` und `amd/src/scene.js`.
* PHPUnit-Tests unter `tests/local/`.

## COMING SOON
* Fix: the topics bar is not refresh when change (move a section in boost sections bar) or delete a section.

## IN VERSION

### 2026102700:
* "Summary" subsection type view compatible with Moodle 5.2.

### 2026040501:
* New defaultsubsectionsdisplay setting in site level.
* Compatibility with moodle 5.2

### 2026040500:
* Compatibility with moodle 5.1

### 2025021903:
* New feature: Subsection display mode.

### 2025021902:
* Compatibility with changes in 5.0

### 2025021901:
* Tool for migrating styles from old controls.

### 2025021900:
* Compatibility with moodle 5.0

### 2024050909:
* New responsive tab display: switch to collapsed menu
* The icon in the tabs with children was hidden. It may be removed in the future.
* New tabs view: Vertically including childs

### 2024050906:
* Option to remove icon in tab style editor.

### 2024050905:
* New tab styles editor when editing each section.
  * ![Tabs styles editor](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/3.1.tab_settings.png)
* Select icon by tab and tab state.
* New background option by section.
  * ![Tabs background color](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/1.ejemplo_simple.png)
* Compatibility with moodle 4.5
* Do not show new subsections in tabs (Moodle 4.5). In the future these subsections become second-level tabs.

### 2024050904:
* New "sectionname" parameter to navigate to a tab directly using its name.
* New default course settings in site level.
* The courseindex option has been removed from the tab view option. Courses that had it set will continue to work until the option is overridden. It is being removed because there is no way to customize its behavior from the course format and some serious UX bugs are occurring.

### 2024050903:
* Fixed Load previously browsed section when section is not specified in URL.

### 2024050901:
* Compatibility with moodle 4.4

### 2024050303:
* Update section control menu for Moodle 4.2 and stabilization improvements.

### 2024050301:
* Support bulk edit tools.

### 2022081610:
* New scope to show tabs: modules. Included admin setting to enable it. Funded by [Ecole hôtelière de Lausanne](https://www.ehl.edu/)
  * ![Scope modules](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tabs_scopemodules.png)

### 2022081609:
* New tabs style editor in site settings. Funded by [Ecole hôtelière de Lausanne](https://www.ehl.edu/)
  * ![Editor preview](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tabs_styles_editor.png)
* Show "Availability information" in tabs and in the template mode.
  1. ![Availability_information](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tpl_availability_information.png)
  2. ![Availability_information window](https://boa.nuestroscursos.net/api/c/web/resources/NDU1MEVCNjAtODQ4Qy00RTk3LUI2NzUtOUJBN0E5ODk0QTkyQGJvYS51ZGVhLmVkdS5jbw==/!/onetopic/tpl_availability_information_window.png)

### 2022081608:
* Navigation options: Next/previous section, with different display options.
* A site setting option to define if use an anchor to navigate to the top of tabs when click in a tab.
* New course setting to hide the course index bar.

### 2022081607:
* Duplicate section feature.

### 2022081606:
* Enable/disable custom styles in site level
* Chevron icon for tabs with child's
* New CSS class for tabs with child's: haschilds

### 2022081605:
* Check compatibility with moodle 4.1
* Add section move controls
* Notice in the tab bar when a course is being edited and the tabs are hidden from students

### 2022081604:
* Stabilization

### 2022081602:
* Compatibility with moodle 4.0

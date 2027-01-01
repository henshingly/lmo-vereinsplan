# Vereinsplan (Club schedule)

[![GitHub release](https://img.shields.io/github/release/liga-manager-online/lmo_addon_vereinsplan?include_prereleases=&sort=semver&color=blue)](https://github.com/liga-manager-online/lmo_addon_vereinsplan/releases/)
[![download-badge](https://img.shields.io/github/downloads/liga-manager-online/lmo_addon_vereinsplan/total.svg?style=flat-square "Download status")](https://github.com/liga-manager-online/lmo_addon_vereinsplan/releases/latest "Download status")
[![Donate](https://img.shields.io/badge/-Buy%20me%20a%20coffee-brown.svg)](https://paypal.me/LMOforum)

## Deutsch

Das Addon **Vereinsplan** erstellt aus allen LMO-Ligen einen Gesamtspielplan Deines Vereins sowie eine Ergebnisliste des aktuellen Spieltags. Ligen und Mannschaften sind frei wählbar. Die Ausgabe erfolgt wahlweise als dynamische Ansicht (Slider je Monat) oder statisch, als Gesamt-, Heim- und Auswärtsplan, und kann auch als PDF erzeugt werden.

Ursprünglich von Nobs (2009), jetzt für PHP 8 und den aktuellen [LMO](https://github.com/liga-manager-online/lmo_core) überarbeitet.

### Design

Neue Konfigurationen verwenden das responsive Template `vereinsplan-modern` (HTML5, UTF-8, für Handy und PC) mit dem Stylesheet `vereinsplan-karten`. Zur Wahl stehen außerdem `vereinsplan-tabelle` (kompakte Tabelle, auf dem Handy als Karten) und `vereinsplan-zeitleiste`. Alle drei folgen automatisch dem hellen oder dunklen Modus des Geräts und markieren die Heimspiele des Vereins. Im Admin-Bereich zeigen Vorschaubilder die Auswahl von Template und Stylesheet.

Bei "Spalte Liga" kann das Logo der Liga angezeigt werden ("Liga-Logo (img/liga), sonst Text"): Es wird aus `img/liga/small` (oder `big`) geholt. Gesucht wird wie überall im LMO zuerst nach dem Dateinamen der Ligadatei (ohne `.l98`), danach nach dem Liganamen ohne Saison, jeweils auch mit anderer Schreibweise (ohne Leerzeichen und Sonderzeichen, ä→ae ö→oe ü→ue ß→ss oder ohne Umlaute), z.B. wird aus "1. Fussball Bundesliga 2026/27" die Datei `1FussballBundesliga.svg` (SVG, PNG, GIF oder JPG). Das Logo gilt so für alle Saisons. Gibt es keins, steht der Liganame als Text.

Die klassischen Templates `vereinsplan`, `vereinsplan-mid` und `vereinsplan-full` sowie das Stylesheet `vereinsplan` bleiben erhalten. Die entfernten Templates `vereinsplan-v112` und `vereinsplan-xhtml1-*` werden in bestehenden Konfigurationen automatisch durch `vereinsplan` bzw. `vereinsplan-full` ersetzt.

### Systemvoraussetzung

- [LMO](https://github.com/liga-manager-online/lmo_core) **ab Version 4.2.0** (enthält die Anbindung für das Addon; ältere Versionen nicht)
- PHP 8.2 oder neuer
- PHP-Erweiterungen wie beim LMO (`mbstring`, `session`, `json`); für das PDF zusätzlich `iconv`, optional `gd`, `zlib`, `bcmath` (PDF-Bibliothek `addon/classlib/classes/pdf`; sie wird ab LMO 4.2.0 mit dem LMO ausgeliefert, das [PDF-Addon](https://github.com/liga-manager-online/lmo_addon_pdf) ist nicht nötig)

### Installation

1. Kopiere den Inhalt des Ordners `lmo/` in das Hauptverzeichnis Deines LMO. Das Addon ersetzt **keine** Kerndateien.
2. Schreibrechte werden für `config/vereinsplan` und `output` benötigt.
3. Im Adminbereich erscheint der Menüpunkt **Vereinsplan**. Dort konfigurieren und den Plan erstellen.
4. Soll beim Speichern einer Liga automatisch ein Plan erstellt werden, wähle im Formular der Liga-Bearbeitung die Konfiguration und aktiviere "Vereinsplan erstellen".

Ausgabe: `addon/vereinsplan/showvereinsplan.php` (weitere Konfiguration: `?cfg=<Name>`), PDF: `addon/vereinsplan/vereinsplan-pdf.php`.

Weitere Hinweise: [readme.txt](readme.txt), Änderungen: [changelog.txt](changelog.txt).

## English

The **Vereinsplan** (club schedule) add-on creates an overall schedule of your club from all LMO leagues, plus a results list for the current match day. Leagues and teams are freely selectable. Output is a dynamic (monthly slider) or static view, as overall, home and away schedule, and optionally as PDF.

Originally by Nobs (2009), now revised for PHP 8 and the current [LMO](https://github.com/liga-manager-online/lmo_core).

### Design

New configurations use the responsive template `vereinsplan-modern` (HTML5, UTF-8, for mobile and desktop) with the stylesheet `vereinsplan-karten`. `vereinsplan-tabelle` (compact table, shown as cards on mobile) and `vereinsplan-zeitleiste` are available as well. All three follow the light or dark mode of the device automatically and highlight the club's home games. In the admin area, preview images help to choose the template and stylesheet.

"Column league" can show the league logo ("League logo (img/liga), otherwise text"): it is taken from `img/liga/small` (or `big`). As everywhere in LMO, the file name of the league file (without `.l98`) is searched first, then the league name without season, each also in other spellings (without spaces and special characters, ä→ae ö→oe ü→ue ß→ss, or without umlauts), e.g. "1. Fussball Bundesliga 2026/27" finds `1FussballBundesliga.svg` (SVG, PNG, GIF or JPG), so one logo serves all seasons. If there is none, the league name is shown as text.

The classic templates `vereinsplan`, `vereinsplan-mid` and `vereinsplan-full` and the stylesheet `vereinsplan` are kept. The removed templates `vereinsplan-v112` and `vereinsplan-xhtml1-*` are replaced automatically in existing configurations by `vereinsplan` or `vereinsplan-full`.

### Requirements

- [LMO](https://github.com/liga-manager-online/lmo_core) **4.2.0 or later** (contains the hooks for this add-on; older versions are not supported)
- PHP 8.2 or newer
- PHP extensions as for the LMO (`mbstring`, `session`, `json`); for the PDF additionally `iconv`, optional `gd`, `zlib`, `bcmath` (PDF library `addon/classlib/classes/pdf`; it ships with the LMO from 4.2.0, the [PDF add-on](https://github.com/liga-manager-online/lmo_addon_pdf) is not needed)

### Installation

Copy the contents of the `lmo/` folder into the main directory of your LMO and use the **Vereinsplan** menu item in the admin area. The add-on does not replace any core files. Write access is needed for `config/vereinsplan` and `output`.

## Lizenz / License

GNU General Public License v2

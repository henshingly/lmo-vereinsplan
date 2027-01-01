************************************************************
Vereinsplan-Addon 1.5.0 für LMO 4.2.0
************************************************************
Das Addon Vereinsplan kann aus allen Ligen einen
Gesamtspielplan des Vereins und eine Ergebnisliste nur
des aktuellen Spieltages erstellen.

Dabei sind die Ligen und die entsprechenden Mannschaften
frei wählbar.
Die Ausgabedateien können dann über einen Link in die
Homepage integriert werden.

Das Ausgabeformat des Gesamtspielplans kann wahlweise als
dynamische (Slider-Funktion je Monat) oder statische Ansicht
erfolgen.
Die Pläne können auch als PDF-Dokument erstellt werden.

Die Verwaltung des Vereinsplan-Addons wird über die
LMO-Admin-Oberfläche bereitgestellt und unterstützt eine
Vielzahl von LMO-Variablen zur Formatsteuerung und
Template-Ausgabe.

Neue Konfigurationen verwenden das responsive Template
"vereinsplan-modern" (HTML5, UTF-8, für Handy und PC) mit dem
Stylesheet "vereinsplan-karten". Zur Wahl stehen außerdem
"vereinsplan-tabelle" und "vereinsplan-zeitleiste". Alle
folgen dem hellen oder dunklen Modus des Geräts. Im Admin-Bereich
zeigen Vorschaubilder die Auswahl von Template und Stylesheet.
Bei "Spalte Liga" kann das Liga-Logo angezeigt werden: Es wird aus
img/liga/small (oder big) geholt. Gesucht wird wie im LMO zuerst der
Dateiname der Ligadatei (ohne .l98), dann der Liganame ohne Saison, auch mit anderer
Schreibweise (ohne Leerzeichen/Sonderzeichen, ae/oe/ue/ss statt
Umlaute oder ohne Umlaute), z.B. 1FussballBundesliga.svg für
"1. Fussball Bundesliga 2026/27". Ohne Logo steht der Liganame als Text.
Die klassischen Templates "vereinsplan", "vereinsplan-mid" und
"vereinsplan-full" sowie das Stylesheet "vereinsplan" bleiben
erhalten.

************************************************************
Voraussetzungen
************************************************************
- LMO ab Version 4.2.0 (PHP 8.2 oder neuer)
- PHP-Erweiterungen wie beim LMO (mbstring, session, json); für das PDF
  zusätzlich iconv, optional gd, zlib, bcmath
  Die Einbindung in die Admin-Oberfläche (Menü, Optionen,
  Liga-Bearbeitung, Speichern) ist im LMO 4.2.0 bereits
  enthalten. Die früher nötigen Änderungen an
  lmo-adminmain.php, lmo-adminedit.php und lmo-savefile.php
  entfallen.
- Für die PDF-Ausgabe wird die PDF-Klassenbibliothek
  (addon/classlib/classes/pdf, R&OS pdf-php) benötigt. Sie
  wird ab LMO 4.2.0 mit dem LMO ausgeliefert, das PDF-Addon
  ist dafür nicht nötig. Ohne diese Bibliothek
  ist die HTML-Ausgabe weiter möglich, das PDF jedoch nicht.

++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
Hinweis:
Selbst angepasste Vereinsplan-Dateien von Vorgängerversionen,
z.B. cfg-Konfigurations-, Template- und/oder CSS-Dateien,
vor dem Update sichern.
++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

************************************************************
Installation
************************************************************
 1. Die Zip-Datei entpacken.
 2. Alle Verzeichnisse und Dateien in das LMO-Verzeichnis der
    Homepage kopieren bzw. übertragen. Bei der Erstinstallation
    werden keine Dateien überschrieben.
    ACHTUNG, nicht kompatibel:
    Bis Version 1.0.0: Templates, CSS, z.T. Programmdateien
    Bis Version 1.2.0: Templates
    Ab Version 1.5.0 entfallen die Templates "vereinsplan-v112",
    "vereinsplan-xhtml1-strict", "vereinsplan-xhtml1-trans" und
    "vereinsplan-xhtml1-strict-full". Bestehende Konfigurationen
    werden automatisch auf "vereinsplan" bzw. "vereinsplan-full"
    umgestellt. Selbst angepasste Kopien dieser Dateien vorher
    sichern.
 3. Schreibrechte werden u.a. in lmo/config/vereinsplan und
    lmo/output benötigt.
 4. In der LMO-Admin-Oberfläche erscheint der Menüpunkt
    "Vereinsplan". Dort das Addon konfigurieren und den Plan
    erstellen.

Soll beim Speichern einer Liga automatisch ein Vereinsplan
erstellt werden, wird im Formular der Liga-Bearbeitung der
Abschnitt "Vereinsplan" angezeigt (Konfiguration wählen und
"Vereinsplan erstellen" aktivieren).

************************************************************
Ausgabe in die Homepage einbinden
************************************************************
Gesamtspielplan:  lmo/addon/vereinsplan/showvereinsplan.php
Weitere Konfiguration (cfg):
                  lmo/addon/vereinsplan/showvereinsplan.php?cfg=<Name>
PDF-Ausgabe:      lmo/addon/vereinsplan/vereinsplan-pdf.php

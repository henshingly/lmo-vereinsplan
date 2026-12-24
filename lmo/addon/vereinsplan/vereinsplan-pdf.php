<?php
/** Pdf Addon for LMO 4
  *
  * (c) by Tim Schumacher
  *
  * This program is free software; you can redistribute it and/or
  * modify it under the terms of the GNU General Public License as
  * published by the Free Software Foundation; either version 2 of
  * the License, or (at your option) any later version.
  *
  * This program is distributed in the hope that it will be useful,
  * but WITHOUT ANY WARRANTY; without even the implied warranty of
  * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU
  * General Public License for more details.
  *
  * REMOVING OR CHANGING THE COPYRIGHT NOTICES IS NOT ALLOWED!
  *
  * $Id: vereinsplan-pdf.php,v 1.4.1 2026/12/19 $
  *
  * parms: cfg=<cfg:filename>            default: vereinsplan
  *        planart=gesamt | heim | gast  default: gesamt
  *        format=0 | 1                  default: 0 (Hochformat)
  *        page=0 | 1                    default: 1 (neue Seite pro Monat)
  */
/** Vereinsplan 1.4.1
  *
  * Credits:
  * Vereinsplan is based on and is used following
  * - LMO-Addon Viewer 4.0 Beta 3
  * - LMO-Addon TP 1.0 Spielplan
  * - JoomlaWorks "Tabs & Slides" Module for Joomla! 1.5.x - Version 1.0
  * - R&OS pdf-php (Cezpdf), PDF-Klassenbibliothek des LMO ab Version 4.2.0
  *
  * Original: Tim Schumacher (2009/2010)
  * Anpassung an LMO 4.2.0 / PHP 8: Dietmar Kersting (Henshingly)
  *
  */
/** Changelog:
    27.08.2009  Happy Birthday to myself
                erstellt PDF-Dokument für vereinsplan
    04.09.2009  DAS LMO-Logo fest eingepflegt
                2 Logos eingepflegt, die über Admin-Oberfläche angepasst werden können
    08.09.2009  Liga- und Notiz-Spalte über Admin-Oberfläche aus-/einblenden
    10.09.2009  PDF-Ausgabeformat wählbar
    13.09.2009  An LMO-Forum übergeben
    02.11.2010  Verwendet nun die LMO4-eigene PDF-Classlib
                Dadurch unabhängig von PDF-Addon
    29.11.2026  Version 1.4.0: Anpassung an LMO 4.2.0 und PHP 8
                Verwendet die mit dem LMO (ab 4.2.0) ausgelieferte PDF-Klassenbibliothek
    07.12.2026  Team-Icons über HTML_icon() statt der entfernten Funktionen
    13.12.2026  Klare Fehlermeldung, wenn die PDF-Klassenbibliothek fehlt
                Link in der Fußzeile auf die neue Projektseite geändert
    19.12.2026  Neues Layout: Überschrift in Akzentfarbe zwischen den Logos, Stand der Aktualisierung
                darunter, Monatsüberschriften, ruhigere Tabelle mit fester Spaltenaufteilung und
                Zebrastreifen, Seitenzahlen in der Fußzeile
                Spalte "Tag" mit Überschrift, Überschrift bleibt mit den ersten Zeilen zusammen
  */


require_once(dirname(__FILE__) . '/../../init.php');
// Die PDF-Klassenbibliothek wird ab LMO 4.2.0 mit dem LMO ausgeliefert.
if (!is_file(PATH_TO_ADDONDIR . '/classlib/classes/pdf/Cezpdf.php')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "PDF-Export nicht möglich: Die PDF-Klassenbibliothek (addon/classlib/classes/pdf) fehlt. Bitte den LMO auf Version 4.2.0 oder neuer aktualisieren.\n";
    echo "PDF export not possible: the PDF class library (addon/classlib/classes/pdf) is missing. Please update the LMO to version 4.2.0 or newer.\n";
    exit;
}
require_once(PATH_TO_ADDONDIR . '/classlib/classes/pdf/Cezpdf.php');

$MyAddonName = 'vereinsplan';

// Name der Konfiguration: nur Buchstaben, Ziffern, "_" und "-"
$cfgoutput = (isset($_REQUEST['cfg']) && is_string($_REQUEST['cfg'])) ? preg_replace('/[^\p{L}\p{N}_\-]/u', '', $_REQUEST['cfg']) : '';
if ($cfgoutput === '') {
    $cfgoutput = 'vereinsplan';
}
$filename = $cfgoutput . '.pdf.txt';
$file = PATH_TO_LMO . "/output/" . $filename;

$cfgplanart = (isset($_REQUEST['planart']) && is_string($_REQUEST['planart']) && in_array($_REQUEST['planart'], ['gesamt', 'heim', 'gast', 'result'], true)) ? $_REQUEST['planart'] : 'gesamt';
switch ($cfgplanart) {
    case "heim":
        // Heimspielplan
        $showplan = 0;$titel = $text[$MyAddonName][7105];
        break;
    case "gast":
        // Auswärtsspielplan
        $showplan = 1;$titel = $text[$MyAddonName][7106];
        break;
    case "result":
        // Spielergebnisse
        $showplan = 3;$titel = $text[$MyAddonName][7104];
        break;
    default:
        // Gesamtspielplan
        $showplan = 3;$titel = $text[$MyAddonName][7104];
        break;
}

$error = false;
if ($filename != '') {
    if (!file_exists($file)) {
        $message = $text[$MyAddonName][7011] . ': ' . $filename . ' ' . $text[$MyAddonName][7054];
        $error = true;
        $spielplanName = $message;
    } else {
        // Ini-Datei in Array lesen
        $spielplan = parse_ini_file($file,true);
        $spiele = count($spielplan);
        if ($spiele>1) {
            $spielplanName = $titel . ' ' . $spielplan['basics']['titel'];
            $cfghl = $spielplan['basics']['pdfhl'];
            $cfgdate = $spielplan['basics']['erstellt'];
            $version = $spielplan['basics']['version'];
            $cfgkopf = $spielplan['basics']['kopf'];
            $cfgformat = $spielplan['basics']['pdfformat'] ?? 0;
            if (isset($_REQUEST['format']) && is_string($_REQUEST['format']) && ctype_digit($_REQUEST['format'])) {
                $cfgformat = (int)$_REQUEST['format'];
            }
            if ($cfgformat< 0 || $cfgformat > 1) {
                $cfgformat = 0;
            }
            $cfgseitejemonat = $spielplan['basics']['seitejemonat'] ?? 1;
            if (isset($_REQUEST['page']) && is_string($_REQUEST['page']) && ctype_digit($_REQUEST['page'])) {
                $cfgseitejemonat = (int)$_REQUEST['page'];
            }
            if ($cfgseitejemonat< 0 || $cfgseitejemonat > 1) {
                $cfgseitejemonat = 0;
            }
            $cfgnotiz = $spielplan['basics']['pdfshownotiz'] ?? 0;
            $cfgliga = $spielplan['basics']['pdfshowliga'] ?? 1;
            $kopfarray = array_pad(array_map('trim',explode(',',$cfgkopf)),10,'');   //Nr. Tag Datum Zeit Heim * Gast Tore Klasse Notiz
            $cfglogo1 = $spielplan['basics']['pdflogo1'] . '.png';
            $cfglogo1show = $spielplan['basics']['pdflogo1show'];
            $cfglogo1size = [$spielplan['basics']['pdflogo1w'],$spielplan['basics']['pdflogo1h']];
            $cfglogo1posh = [$spielplan['basics']['pdflogo1xh'],$spielplan['basics']['pdflogo1yh']];
            $cfglogo1posq = [$spielplan['basics']['pdflogo1xq'],$spielplan['basics']['pdflogo1yq']];

            $cfglogo2 = $spielplan['basics']['pdflogo2'] . '.png';
            $cfglogo2show = $spielplan['basics']['pdflogo2show'];
            $cfglogo2size = [$spielplan['basics']['pdflogo2w'],$spielplan['basics']['pdflogo2h']];
            $cfglogo2posh = [$spielplan['basics']['pdflogo2xh'],$spielplan['basics']['pdflogo2yh']];
            $cfglogo2posq = [$spielplan['basics']['pdflogo2xq'],$spielplan['basics']['pdflogo2yq']];

            //**************************************************************************************
            // diverse Variable mit Werten für ausgesuchte Ausgabeobjekte
            //**************************************************************************************
            $pdf_blatt = 'a4';
            $pdf_format = $cfgformat;           // 0: Hochformat, 1: Querformat
            $pdf_rand0 = [64,60,30,30];   //oben, unten, links, rechts
            $pdf_rand1 = [76,60,30,30];
            //****************************************
            //allgemeine Schrift- bzw. Linienfarbe
            // r, g, b : je zwischen 0 und 255
            // f(orce) : nur bei Linien
            //****************************************
            $line_black = [0,0,0,1];
            $text_black = [0,0,0];
            $line_blue = [0,0,255,1];
            $text_blue = [0,0,255];
            $line_green = [0,255,0,1];
            $text_green = [0,255,0];
            $line_red = [255,0,0,1];
            $text_red = [255,0,0];

            //****************************************
            //alternative Zeilen-Farben
            //0=nein, 1=ja, 2=beide
            $zfarbewechseln = 2;
            // r, g, b : je zwischen 0.0 (schwarz) und 1.0 (weiss)
            $zfarbe1 = [1.0,1.0,1.0];
            $zfarbe2 = [0.94,0.96,0.99];
            // Farben des Layouts (r, g, b zwischen 0.0 und 1.0)
            $farbe_akzent = [0.0,0.32,0.6];
            $farbe_grau = [0.4,0.4,0.4];
            $farbe_linie = [0.75,0.78,0.82];
            $farbe_kopf = [0.86,0.91,0.97];

            //****************************************
            //Bilder
            //  pos : x, y
            //  size: Breite, Höhe, Qualität (max. 75)
            //****************************************
            //Bilder im PDF-Header
            $img_name1 = $cfglogo1;
            $img_size1 = [$cfglogo1size[0],$cfglogo1size[1],75];
            $img_name2 = $cfglogo2;
            $img_size2 = [$cfglogo2size[0],$cfglogo2size[1],75];
            $img_name3 = "LMO401-logo-gross.png";
            $img_size3 = [60,20,75];
            //Position Bilder

            if ($pdf_format==1) {
                $img_pos1 = [$cfglogo1posq[0],$cfglogo1posq[1]];
                $img_pos2 = [$cfglogo2posq[0],$cfglogo2posq[1]];
                $img_pos3 = [600,531];
            } else {
                $img_pos1 = [$cfglogo1posh[0],$cfglogo1posh[1]];
                $img_pos2 = [$cfglogo2posh[0],$cfglogo2posh[1]];
                $img_pos3 = [490,797];
            }
            //****************************************
            //Texte
            // x, y, Schriftgrösse
            //****************************************
            //Kopf-Überschrift
            $header1_farbe = $farbe_akzent;
            $header1_text = $spielplanName;

            //Homepage
            $hp_farbe = $farbe_grau;
            $hp_text = $cfgarray['pdf']['homepage'] ?? '';

            //Aktualisierungsstand
            $akt_farbe = $farbe_grau;
            $akt_text = $cfgdate . ' (by Addon ' . $version . ')';

            //PDF-Version
            $pdfversion_farbe = $farbe_grau;
            $pdfversion_text = "Addon for Liga Manager Online 4 <c:alink:https://www.liga-manager-online.org/lmo/>https://www.liga-manager-online.org/lmo/</c:alink>";

            //PDF-Erstellung
            $pdfcreate_farbe = $farbe_grau;
            $pdfcreate_text = $text[$MyAddonName][7033] . ' ' . $text[$MyAddonName][7118] . ' ' . $text[$MyAddonName][7102] . ': ' . date("d.m.y H:i");

            //Position Text-Objekte
            if ($pdf_format==1) {
                $hp_pos = [50,570,8];
                $akt_pos = [0,531,7]; // x wird zentriert berechnet, y, Schriftgrösse
                $header1_pos = [0,542,16];  // x wird zentriert berechnet, y, Schriftgrösse
                $pdfversion_pos = [30,28,6];
                $pdfcreate_pos = [0,28,6];
            } else {
                $hp_pos = [50,828,8];
                $akt_pos = [0,797,7]; // x wird zentriert berechnet, y, Schriftgrösse
                $header1_pos = [0,808,16];  // x wird zentriert berechnet, y, Schriftgrösse
                $pdfversion_pos = [20,28,6];
                $pdfcreate_pos = [0,28,6];
            }

            //****************************************
            //Linien
            //   pos: x1, y1, x2, y2
            //     x: links->rechts
            //     y: unten->oben (!)
            // style: w, c, j, d[], p
            //     w: width: 1->n
            //     c: cap  : 'butt','round','square'
            //     j: join : 'miter', 'round', 'bevel'
            //     d: dash : (2) represents 2 on, 2 off, 2 on , 2 off ...
            //               (2,1) is 2 on, 1 off, 2 on, 1 off.. etc
            //     p: phase: 0->n used by dash
            //****************************************
            $line_style_normal = [1,'round','',[1,0],0];

            $secondline_farbe = [$farbe_akzent[0],$farbe_akzent[1],$farbe_akzent[2],1];
            $lastline_farbe = [$farbe_linie[0],$farbe_linie[1],$farbe_linie[2],1];
            //Position Linien
            if ($pdf_format==1) {
                $secondline_pos = [30,528,812,528];
                $lastline_pos = [30,40,812,40];
            } else {
                $secondline_pos = [20,794,575,794];
                $lastline_pos = [20,40,575,40];
            }

            //****************************************************************************************************

            $img1 = PATH_TO_IMGDIR . "/" . $MyAddonName . "/" . $img_name1;
            $img2 = PATH_TO_IMGDIR . "/" . $MyAddonName . "/" . $img_name2;
            $img3 = PATH_TO_IMGDIR . "/" . $MyAddonName . "/" . $img_name3;
            $img1_ok = $img2_ok = $img3_ok = false;
            if ($img_name1!='.png') {
                if (file_exists($img1)) {
                    $img1_ok = true;
                }
            }
            if ($img_name2!='.png') {
                if (file_exists($img2)) {
                    $img2_ok = true;
                }
            }
            if (file_exists($img3)) {
                $img3_ok = true;
            }

            // jetzt wird gerechnet....
            $sp = 1; // Test Nur Spielplan anzeigen

            //***************************************************************************
            // PDF-Basisumgebung einrichten
            //***************************************************************************
            if (!isset($pdf_blatt) || trim($pdf_blatt)=='') {
                $pdf_blatt = 'a4';
            }
            if (!isset($pdf_format) || $pdf_format<0 || $pdf_format>1) {
                $pdf_format = 1;
            }

            $pdf_formate = ['portrait','landscape'];
            $pdf = new Cezpdf($paper = $pdf_blatt,$orientation = $pdf_formate[$pdf_format]);
            if ($pdf_format==1) {
                $pdf -> ezSetMargins($pdf_rand1[0],$pdf_rand1[1],$pdf_rand1[2],$pdf_rand1[3]);
            } else {
                $pdf -> ezSetMargins($pdf_rand0[0],$pdf_rand0[1],$pdf_rand0[2],$pdf_rand0[3]);
            }
            //Schriftart
            $pdf->selectFont(PATH_TO_ADDONDIR . '/classlib/classes/pdf/fonts/Helvetica.afm');
            $all = $pdf->openObject();
            $pdf->saveState();
            $pdf->setLineStyle($line_style_normal[0],$line_style_normal[1],$line_style_normal[2],[$line_style_normal[3][0],$line_style_normal[3][1]],$line_style_normal[4]);

            //HP-Info
            $pdf->setColor($hp_farbe[0],$hp_farbe[1],$hp_farbe[2]);
            $pdf->addText($hp_pos[0],$hp_pos[1],$hp_pos[2],$hp_text);
            //Linie unter dem Kopf
            $pdf->setStrokeColor($secondline_farbe[0],$secondline_farbe[1],$secondline_farbe[2],$secondline_farbe[3]);
            $pdf->setLineStyle(1.5,'round','',[1,0],0);
            $pdf->line($secondline_pos[0],$secondline_pos[1],$secondline_pos[2],$secondline_pos[3]);
            $pdf->setLineStyle($line_style_normal[0],$line_style_normal[1],$line_style_normal[2],[$line_style_normal[3][0],$line_style_normal[3][1]],$line_style_normal[4]);
            // Bilder einfügen
            if ($img1_ok && $cfglogo1show==1) {
                $img = ImageCreatefrompng($img1);
                $pdf->addImage($img,$img_pos1[0],$img_pos1[1],$img_size1[0],$img_size1[1],$img_size1[2]);
            }
            if ($img2_ok && $cfglogo2show==1) {
                $img = ImageCreatefrompng($img2);
                $pdf->addImage($img,$img_pos2[0],$img_pos2[1],$img_size2[0],$img_size2[1],$img_size2[2]);
            }
            if ($img3_ok) {
                $img = ImageCreatefrompng($img3);
                $pdf->addImage($img,$img_pos3[0],$img_pos3[1],$img_size3[0],$img_size3[1],$img_size3[2]);
            }
            //Kopf-Überschrift: zentriert zwischen den Logos
            $seitenbreite = $pdf->ez['pageWidth'];
            $kopf_links = $pdf_format == 1 ? $pdf_rand1[2] : $pdf_rand0[2];
            if ($img1_ok && $cfglogo1show == 1) {
                $kopf_links = max($kopf_links,$img_pos1[0] + $img_size1[0] + 10);
            }
            if ($img2_ok && $cfglogo2show == 1) {
                $kopf_links = max($kopf_links,$img_pos2[0] + $img_size2[0] + 10);
            }
            $kopf_rechts = $img3_ok ? $img_pos3[0] - 10 : $seitenbreite - 30;
            $kopf_mitte = ($kopf_links + $kopf_rechts) / 2;
            $pdf->selectFont(PATH_TO_ADDONDIR . '/classlib/classes/pdf/fonts/Helvetica-Bold.afm');
            $header1_groesse = $header1_pos[2];
            while ($header1_groesse > 9 && $pdf->getTextWidth($header1_groesse,$header1_text) > $kopf_rechts - $kopf_links) {
                $header1_groesse--;
            }
            $pdf->setColor($header1_farbe[0],$header1_farbe[1],$header1_farbe[2]);
            $pdf->addText($kopf_mitte - $pdf->getTextWidth($header1_groesse,$header1_text) / 2,$header1_pos[1],$header1_groesse,$header1_text);
            $pdf->selectFont(PATH_TO_ADDONDIR . '/classlib/classes/pdf/fonts/Helvetica.afm');
            //Stand der Aktualisierung unter der Überschrift
            $pdf->setColor($akt_farbe[0],$akt_farbe[1],$akt_farbe[2]);
            $pdf->addText($kopf_mitte - $pdf->getTextWidth($akt_pos[2],$akt_text) / 2,$akt_pos[1],$akt_pos[2],$akt_text);
            //Linie unten
            $pdf->setStrokeColor($lastline_farbe[0],$lastline_farbe[1],$lastline_farbe[2],$lastline_farbe[3]);
            $pdf->line($lastline_pos[0],$lastline_pos[1],$lastline_pos[2],$lastline_pos[3]);
            //PDF-Version
            $pdf->setColor($pdfversion_farbe[0],$pdfversion_farbe[1],$pdfversion_farbe[2]);
            $pdf->addText($pdfversion_pos[0],$pdfversion_pos[1],$pdfversion_pos[2],$pdfversion_text);
            //PDF-Erstellung (rechtsbündig)
            $pdf->setColor($pdfcreate_farbe[0],$pdfcreate_farbe[1],$pdfcreate_farbe[2]);
            $pdf->addText($lastline_pos[2] - $pdf->getTextWidth($pdfcreate_pos[2],$pdfcreate_text),$pdfcreate_pos[1],$pdfcreate_pos[2],$pdfcreate_text);

            //Spaltenüberschriften fett
            $kopfkey = array_map(function ($name) {
                return $name === '' ? '' : '<b>' . $name . '</b>';
                },$kopfarray);

            //Spalten ausrichten
            $SpielOptionen = [
                $kopfkey[0] => ['justification' => 'center'],
                $kopfkey[4] => ['justification' => 'center'],
                $kopfkey[6] => ['justification' => 'center'],
                $kopfkey[8] => ['justification' => 'center'],
                $kopfkey[9] => ['justification' => 'center']
            ];

            // feste Spaltenbreiten, damit alle Monatstabellen untereinander ausgerichtet sind
            $tabellenbreite = $seitenbreite - ($pdf_format == 1 ? $pdf_rand1[2] + $pdf_rand1[3] : $pdf_rand0[2] + $pdf_rand0[3]);
            if ($pdf_format == 1) {
                $spaltenanteil = [0 => 0.05,1 => 0.05,2 => 0.09,3 => 0.06,4 => 0.19,5 => 0.03,6 => 0.19,7 => 0.07,8 => 0.12,9 => 0.15];
            } else {
                $spaltenanteil = [0 => 0.055,1 => 0.06,2 => 0.10,3 => 0.08,4 => 0.195,5 => 0.025,6 => 0.195,7 => 0.06,8 => 0.13,9 => 0.10];
            }
            if ($cfgliga != 1) {
                unset($spaltenanteil[8]);
            }
            if ($cfgnotiz != 1) {
                unset($spaltenanteil[9]);
            }
            $anteilsumme = array_sum($spaltenanteil);
            foreach ($spaltenanteil as $spalte => $anteil) {
                if ($kopfkey[$spalte] !== '') {
                    $SpielOptionen[$kopfkey[$spalte]]['width'] = $tabellenbreite * $anteil / $anteilsumme;
                }
            }

            $pdf->restoreState();
            $pdf->closeObject();
            $pdf->addObject($all,'all');
            //Seitenzahl in der Fußzeile (mittig)
            $pdf->ezStartPageNumbers(($lastline_pos[0] + $lastline_pos[2]) / 2,$pdfcreate_pos[1],7,'center','{PAGENUM} / {TOTALPAGENUM}',1);

            //allg. PDF-Eigenschaften
            if ($pdf_format==1) {
                $ZeilenproSeite = 26;
            } else {
                $ZeilenproSeite = 42;
            }

            $SpielplanOptionen = [
                'cols' => $SpielOptionen,
                'titleFontSize' => 11,
                'fontSize' => 9,
                'rowGap' => 3,
                'colGap' => 6,
                'textCol' => [0.1,0.1,0.1],
                'lineCol' => $farbe_linie,
                'shaded' => $zfarbewechseln,'shadeCol' => $zfarbe1,'shadeCol2' => $zfarbe2,
                'gridlines' => EZ_GRIDLINE_HEADERONLY | EZ_GRIDLINE_TABLE_H,
                'showHeadings' => 1,
                'width' => $seitenbreite - ($pdf_format == 1 ? $pdf_rand1[2] + $pdf_rand1[3] : $pdf_rand0[2] + $pdf_rand0[3]),
                'protectRows' => 2
            ];

            // Monatsüberschrift in Akzentfarbe, danach die Tabelle; die Überschrift bleibt mit den ersten Zeilen zusammen
            $monatsTabelle = function (array $zeilen,string $titel,array $optionen) use ($pdf,$farbe_akzent) {
                if (empty($zeilen)) {
                    return;
                }
                if ($titel !== '') {
                    $bedarf = (min(count($zeilen),3) + 1) * 17 + 34;
                    $seitenanfang = $pdf->y >= $pdf->ez['pageHeight'] - $pdf->ez['topMargin'] - 1;
                    if (!$seitenanfang) {
                        if ($pdf->y - $bedarf < $pdf->ez['bottomMargin']) {
                            $pdf->ezNewPage();
                        } else {
                            $pdf->ezSetDy(-12);
                        }
                    }
                    $pdf->setColor($farbe_akzent[0],$farbe_akzent[1],$farbe_akzent[2]);
                    $pdf->ezText('<b>' . $titel . '</b>',11,['justification' => 'left']);
                    $pdf->ezSetDy(-3);
                }
                $pdf->ezTable($zeilen,'','',$optionen);
            };

            // jetzt Daten v. Spielplan übernehmen
            $pdfSpieltag = [];
            $spnr = 0;$zeilengesamt = 0;$zeilenspiele = 0;$monatneu = "";$monatalt = "";$monatanzahl = 0;
            for ($z = 1;$z<count($spielplan);$z++) {
                if (isset($spielplan['spiel' . $z])) {
                    if ($spielplan['spiel' . $z]['monat']!=='') {
                        $monatneu = $spielplan['spiel' . $z]['monat'];
                        if ($monatalt == "" && $cfgseitejemonat!=1) {
                            $monatalt = $monatneu;
                        }
                    }
                    if ($spielplan['spiel' . $z]['datum']!=='') {
                        $datumtmp = $spielplan['spiel' . $z]['datum'];
                    }
                    if ($spielplan['spiel' . $z]['wotag']!=='') {
                        $wotagtmp = $spielplan['spiel' . $z]['wotag'];
                    }
                    $useme = false;
                    if ($spielplan['spiel' . $z]['heimspiel']==1 && $showplan==0) {
                        $useme = true;
                    }
                    if ($spielplan['spiel' . $z]['gastspiel']==1 && $showplan==1) {
                        $useme = true;
                    }
                    if ($showplan==3) {
                        $useme = true;
                    }
                    if ($useme) {
                        if ($monatneu !== $monatalt) {
                            $monatsTabelle($pdfSpieltag,$monatalt,$SpielplanOptionen);
                            ++$monatanzahl;
                            if ($monatanzahl>1 && $cfgseitejemonat==1) {
                                $pdf->eznewpage();
                            }
                            $pdfSpieltag = [];
                            $monatalt = $monatneu;
                            $zeilenspiele = 0;
                        }
                        if ($zeilenspiele>$ZeilenproSeite) {
                            $monatsTabelle($pdfSpieltag,$monatalt,$SpielplanOptionen);
                            $pdfSpieltag = [];
                            $zeilenspiele = 0;
                        }
                        ++$zeilengesamt;
                        ++$zeilenspiele;
                        ++$spnr;

                        $heim = $spielplan['spiel' . $z]['heim'];
                        $gast = $spielplan['spiel' . $z]['gast'];
                        $heimhl = $spielplan['spiel' . $z]['heimhl'];
                        $gasthl = $spielplan['spiel' . $z]['gasthl'];
                        if ($cfghl==1) {
                            if ($heimhl==1) {
                                $heim = '<b>' . $heim . '</b>';
                            }
                            if ($gasthl==1) {
                                $gast = '<b>' . $gast . '</b>';
                            }
                        }
                        $datumout = $zeilenspiele==1 ? $datumtmp : $spielplan['spiel' . $z]['datum'];
                        $wotagout = $zeilenspiele==1 ? $wotagtmp : $spielplan['spiel' . $z]['wotag'];
                        $pdfSpiel = [
                            $kopfkey[0] => $spnr,
                            $kopfkey[1] => $wotagout,
                            $kopfkey[2] => $datumout,
                            $kopfkey[3] => $spielplan['spiel' . $z]['zeit'],
                            $kopfkey[4] => $heim,
                            $kopfkey[5] => $kopfarray[5],
                            $kopfkey[6] => $gast,
                            $kopfkey[7] => $spielplan['spiel' . $z]['tore']
                        ];
                        if ($cfgliga==1) {
                            $pdfSpiel[$kopfkey[8]] = $spielplan['spiel' . $z]['liga'];
                        }
                        if ($cfgnotiz==1) {
                            $pdfSpiel[$kopfkey[9]] = $spielplan['spiel' . $z]['notiz'];
                        }

                        $pdfSpieltag[] = $pdfSpiel;
                    } //useme
                } //isset
            } //for
            if (!empty($pdfSpieltag)) {
                $monatsTabelle($pdfSpieltag,$monatalt,$SpielplanOptionen);
            }
        } //spiele>0
    } //file exists
} //filename empty
else {
    $error = true;
    $message = $text[$MyAddonName][7118] . '-' . $text[$MyAddonName][7011] . ' ' . $text[$MyAddonName][7072] . ' ' . $text[$MyAddonName][7073] . ': ' . $filename . chr(10);
    $spielplanName = $message;
}

if (!$error) {
    $pdf->ezStream();
} else {
    ?>
  <!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN"
          "http://www.w3.org/TR/html4/loose.dtd">
  <html lang="de">
  <head>
  <title><?php echo "Pdf Addon ($spielplanName)"?></title>
  </head>
  <body>
  <?php echo getMessage($message,true);?>
  </body>
  </html>
<?php }?>
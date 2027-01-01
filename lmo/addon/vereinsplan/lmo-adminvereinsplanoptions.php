<?php
/** Liga Manager Online 4
  *
  * https://github.com/liga-manager-online/lmo_core/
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
  * $Id: lmo-adminvereinsplanoptions.php,v 1.3.0 2009/08/26 $
  *  - includes now sortable leagues (extract from lmo-dirlist.php)
  */
/** Vereinsplan 1.5.0
  *
  * Credits:
  * Vereinsplan based on and uses following
  * - LMO-Addon Viewer 4.0 Beta 3
  * - LMO-Addon TP 1.0 Spielplan
  * - JoomlaWorks "Tabs & Slides" Module for Joomla! 1.5.x - Version 1.0
  */
/** Changelog:
    06.08.2009  Happy Birthday
    13.09.2009  Version 1.1.0 an LMO-Forum übergeben
    08.10.2010  Version 1.1.1 wurde in LMO-SVN integriert und gepflegt
    05.11.2010  Version 1.1.2 bekannte Bugs aus LMO-Forum beseitigt
    05.11.2010  Version 1.2.0 gesetzt
                Anzeigen/Ausblenden im Ergebnisformular in Konfiguration steuerbar
                Plan-Erstellen bei Speichern in Konfiguration steuerbar
                Aktive Konfiguration steuerbar
    23.11.2011  Version 1.3.0 gesetzt
                Unterstützung weiterer Konfigurations-Parameter zur Formatsteuerung, z.B. Tabellen-Link
                Unterstützung vieler LMO-Ausgabe-Variablen für Template-Dateien
    29.11.2026  Version 1.4.0: Anpassung an LMO 4.2.0 und PHP 8 (Dietmar Kersting)
                Einbindung in den Admin-Bereich über Hooks im LMO-Kern
                Entfernte PHP-Funktionen ersetzt, Parameter abgesichert
  */

require(dirname(__FILE__) . '/../../init.php');
require_once(PATH_TO_LMO . "/ini.fct");
require_once(PATH_TO_ADDONDIR . "/classlib/ini.php");
require_once(PATH_TO_ADDONDIR . "/vereinsplan/ini.php");

$MyAddonName = 'vereinsplan';
$ThisAddonDir = PATH_TO_ADDONDIR . '/' . $MyAddonName;
$ThisConfigDir = PATH_TO_CONFIGDIR . '/' . $MyAddonName;
$ThisImgDir = PATH_TO_IMGDIR . '/' . $MyAddonName;
$ThisJsDir = PATH_TO_JSDIR . '/' . $MyAddonName;
$ThisLangDir = PATH_TO_IMGDIR . '/' . $MyAddonName;
$ThisTemplateDir = PATH_TO_TEMPLATEDIR . '/' . $MyAddonName;
$ThisCssDir = PATH_TO_LMO . '/css/' . $MyAddonName;
$Path_To_OutputDir = PATH_TO_LMO . '/output';

$ThisAddonUrl = URL_TO_ADDONDIR . '/' . $MyAddonName;
$ThisConfigUrl = URL_TO_CONFIGDIR . '/' . $MyAddonName;
$ThisImgUrl = URL_TO_IMGDIR . '/' . $MyAddonName;
$ThisJsUrl = URL_TO_JSDIR . '/' . $MyAddonName;
$ThisLangUrl = URL_TO_IMGDIR . '/' . $MyAddonName;
$ThisTemplateUrl = URL_TO_TEMPLATEDIR . '/' . $MyAddonName;
$Url_To_OutputDir = URL_TO_LMO . '/output';

?>
<script src="<?php echo $ThisJsUrl;?>/<?php echo $MyAddonName;?>.js" type="text/javascript"></script>
<?php

if($_SESSION['lmouserok']==2) {

    // --- Eingabeprüfung: Array-Werte, Sicherheits-Token, Namen, Pfade und Konfigurationszeilen ---
    if (!function_exists('vp_clean_name')) {
        /** Name einer Konfiguration: nur Buchstaben, Ziffern, "_" und "-" */
        function vp_clean_name($wert)
        {
            return is_string($wert) ? preg_replace('/[^\p{L}\p{N}_\-]/u', '', $wert) : '';
        }

        /** Gehört die Mannschaft zum Verein? (Vereinsname lang oder kurz, ohne Beachtung der Groß-/Kleinschreibung) */
        function vp_team_ist_verein($name, $kurz, $vereinlang, $vereinkurz)
        {
            $namen = array_filter([mb_strtolower(trim((string)$vereinlang)), mb_strtolower(trim((string)$vereinkurz))], 'strlen');
            return $namen !== [] && (in_array(mb_strtolower(trim((string)$name)), $namen, true) || in_array(mb_strtolower(trim((string)$kurz)), $namen, true));
        }

        /** Name einer Konfiguration, mit oder ohne ".cfg"; alles andere wird verworfen */
        function vp_clean_cfgfile($wert)
        {
            $wert = is_string($wert) ? preg_replace('/[^\p{L}\p{N}_\-.]/u', '', $wert) : '';
            return (preg_match('/^[\p{L}\p{N}_\-]+(\.cfg)?$/iu', $wert) === 1) ? $wert : '';
        }

        /** Relativer Pfad (Ligenverzeichnis): keine Rückwärtsschritte, kein führender Schrägstrich */
        function vp_clean_path($wert)
        {
            $wert = is_string($wert) ? preg_replace('/[^\p{L}\p{N}_\-.\/ ]/u', '', $wert) : '';
            $wert = str_replace('..', '', $wert);
            return ltrim($wert, '/');
        }

        /** Konfigurationszeile "vereinsplan_name=wert": ohne Steuerzeichen und Semikolon, sonst leer */
        function vp_clean_cfgline($zeile)
        {
            $zeile = is_string($zeile) ? preg_replace('/[\x00-\x1F\x7F;]/', ' ', $zeile) : '';
            return (preg_match('/^vereinsplan_[A-Za-z0-9_]+=/', $zeile) === 1) ? trim($zeile) : '';
        }

        /** Konfigurationszeilen als ";"-getrennte Zeichenkette prüfen */
        function vp_clean_cfgarray($wert)
        {
            $zeilen = [];
            foreach (explode(';', is_string($wert) ? $wert : '') as $zeile) {
                $zeile = vp_clean_cfgline($zeile);
                if ($zeile !== '') {
                    $zeilen[] = $zeile;
                }
            }
            return implode(';', $zeilen);
        }
    }
    foreach ($_POST as $vp_k => $vp_v) {
        if (is_array($vp_v)) {
            unset($_POST[$vp_k]);
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!lmo_csrf_check(isset($_POST['vp_token']) ? $_POST['vp_token'] : '')) {
            // ohne gültiges Token werden die Eingaben des Addons verworfen
            foreach (array_keys($_POST) as $vp_k) {
                if (strpos((string)$vp_k, 'vereinsplan') === 0) {
                    unset($_POST[$vp_k]);
                }
            }
            echo getMessage($text[5076], true);
        }
    }
    foreach (['vereinsplancfg_auswahl', 'vereinsplancfgAktiv_auswahl', 'vereinsplancfgAktiv_def'] as $vp_k) {
        if (isset($_POST[$vp_k])) {
            $_POST[$vp_k] = vp_clean_name($_POST[$vp_k]);
        }
    }
    if (isset($_POST['vereinsplandateiname'])) {
        $_POST['vereinsplandateiname'] = vp_clean_cfgfile($_POST['vereinsplandateiname']);
    }
    foreach (['vereinsplanligapfad', 'vereinsplanvpdirliga'] as $vp_k) {
        if (isset($_POST[$vp_k])) {
            $_POST[$vp_k] = vp_clean_path($_POST[$vp_k]);
        }
    }
    if (isset($_POST['vereinsplanconfig_array'])) {
        $_POST['vereinsplanconfig_array'] = vp_clean_cfgarray($_POST['vereinsplanconfig_array']);
    }
    foreach (['vereinsplanzaehler', 'vereinsplancfg_exists', 'vereinsplancfgAktiv_exists'] as $vp_k) {
        if (isset($_POST[$vp_k])) {
            $_POST[$vp_k] = (string)min(max((int)$_POST[$vp_k], -2), 1000);
        }
    }
    if (isset($_POST['vereinsplanhidesection'])) {
        $_POST['vereinsplanhidesection'] = ((string)$_POST['vereinsplanhidesection'] === '1') ? '1' : '0';
    }

    $vereinsplan_form0 = isset($_POST['vereinsplanform0']);  // formular 0 ausgefüllt?
    $vereinsplan_form01 = isset($_POST['vereinsplanform01']);  // formular 01 ausgefüllt?
    $vereinsplan_form1 = isset($_POST['vereinsplanform1']);  // formular 1 ausgefüllt?
    $vereinsplan_form2 = isset($_POST['vereinsplanform2']);  // formular 2 ausgefüllt?
    $vereinsplan_form3 = isset($_POST['vereinsplanform3']);  // formular 3 ausgefüllt?

    $MyProgPathName = basename(dirname(__FILE__));

    // Dateien und Pfade festlegen
    $MyProgNameExt = basename(__FILE__);
    $MyProgName = substr($MyProgNameExt,0,strlen($MyProgNameExt)-4);
    //Default-cfg-File
    $DefaultCfgFileName = $MyAddonName;
    $DefaultCfgFileNameAktiv = $MyAddonName;
    $DefaultCfgFileNameExt = $MyAddonName . '.cfg';
    $ConfigLastFileName = $MyAddonName . '.lastcfg';
    $GeneralCfgFileName = $MyAddonName . '.generalcfg';
    /*  Default-Werte */
    $DefaultCfg_array[] = [];
    $DefaultCfg_array['vereinsplan_clubname_long'] = 'TV Herbolzheim';
    $DefaultCfg_array['vereinsplan_clubname_short'] = 'TVH';
    $DefaultCfg_array['vereinsplan_club_venue'] = 'Breisgau';
    $DefaultCfg_array['vereinsplan_template'] = $MyAddonName . '-modern';
    $DefaultCfg_array['vereinsplan_template_result'] = $DefaultCfg_array['vereinsplan_template'];
    $DefaultCfg_array['vereinsplan_cssname'] = $MyAddonName . '-karten';
    $DefaultCfg_array['vereinsplan_cssname_slider'] = $DefaultCfg_array['vereinsplan_cssname'];
    $DefaultCfg_array['vereinsplan_dateformat'] = 'd.m.y' ;
    $DefaultCfg_array['vereinsplan_dateshow'] = '0';
    $DefaultCfg_array['vereinsplan_timeformat'] = 'H:i';
    $DefaultCfg_array['vereinsplan_goal_placeholder'] = '-';
    $DefaultCfg_array['vereinsplan_team_highlight'] = '1';
    $DefaultCfg_array['vereinsplan_teamlogo'] = '1';
    $DefaultCfg_array['vereinsplan_teamname'] = '0';
    $DefaultCfg_array['vereinsplan_team_homepage_link'] = '1';
    $DefaultCfg_array['vereinsplan_team_homepage_target'] = '1';
    $DefaultCfg_array['vereinsplan_team_homepage_symbol'] = 'url.svg';
    $DefaultCfg_array['vereinsplan_team_schedule'] = '1';
    $DefaultCfg_array['vereinsplan_team_schedule_target'] = '1';
    $DefaultCfg_array['vereinsplan_note'] = '1';
    $DefaultCfg_array['vereinsplan_note_symbol'] = 'lmo-st2.svg';
    $DefaultCfg_array['vereinsplan_note_header_text'] = 'Notiz';
    $DefaultCfg_array['vereinsplan_cache_refresh'] = '0';
    $DefaultCfg_array['vereinsplan_cfg_overwrite'] = '0';
    $DefaultCfg_array['vereinsplan_plan_output_name'] = $MyAddonName;
    $DefaultCfg_array['vereinsplan_plan_create'] = '1';
    $DefaultCfg_array['vereinsplan_pdf'] = '1';
    $DefaultCfg_array['vereinsplan_slidemode'] = '1';
    $DefaultCfg_array['vereinsplan_usemootools'] = '1';
    $DefaultCfg_array['vereinsplan_league_path'] = 'ligen';
    $DefaultCfg_array['vereinsplan_league_icon'] = '1';
    $DefaultCfg_array['vereinsplan_league_symbol'] = 'tabelle.svg';
    $DefaultCfg_array['vereinsplan_league_header_text'] = 'Klasse';
    $DefaultCfg_array['vereinsplan_league_link'] = '1';
    $DefaultCfg_array['vereinsplan_league_target'] = '1';
    $DefaultCfg_array['vereinsplan_report'] = '1';
    $DefaultCfg_array['vereinsplan_report_target'] = '1';
    $DefaultCfg_array['vereinsplan_report_symbol'] = 'lmo-st1.svg';
    $DefaultCfg_array['vereinsplan_report_header_text'] = 'Bericht';
    $DefaultCfg_array['vereinsplan_xhtml'] = '0';
    $DefaultCfg_array['vereinsplan_pdf_league'] = '1';
    $DefaultCfg_array['vereinsplan_pdftarget'] = '1';
    $DefaultCfg_array['vereinsplan_pdf_note'] = '0';
    $DefaultCfg_array['vereinsplan_pdfformat'] = '0';
    $DefaultCfg_array['vereinsplan_pdf_page_per_month'] = '1';
    $DefaultCfg_array['vereinsplan_pdfshowlogo1'] = '1';
    $DefaultCfg_array['vereinsplan_pdflogo1'] = 'vereinsplan-logo1';
    $DefaultCfg_array['vereinsplan_pdflogo1w'] = '33';
    $DefaultCfg_array['vereinsplan_pdflogo1h'] = '22';
    $DefaultCfg_array['vereinsplan_pdflogo1x'] = '50';
    $DefaultCfg_array['vereinsplan_pdflogo1y'] = '797';
    $DefaultCfg_array['vereinsplan_pdflogo1xh'] = $DefaultCfg_array['vereinsplan_pdflogo1x'];
    $DefaultCfg_array['vereinsplan_pdflogo1yh'] = $DefaultCfg_array['vereinsplan_pdflogo1y'];
    $DefaultCfg_array['vereinsplan_pdflogo1xq'] = '50';
    $DefaultCfg_array['vereinsplan_pdflogo1yq'] = '530';
    $DefaultCfg_array['vereinsplan_pdfshowlogo2'] = '1';
    $DefaultCfg_array['vereinsplan_pdflogo2'] = 'vereinsplan-logo2';
    $DefaultCfg_array['vereinsplan_pdflogo2w'] = '80';
    $DefaultCfg_array['vereinsplan_pdflogo2h'] = '23';
    $DefaultCfg_array['vereinsplan_pdflogo2x'] = '100';
    $DefaultCfg_array['vereinsplan_pdflogo2y'] = '796';
    $DefaultCfg_array['vereinsplan_pdflogo2xh'] = $DefaultCfg_array['vereinsplan_pdflogo2x'];
    $DefaultCfg_array['vereinsplan_pdflogo2yh'] = $DefaultCfg_array['vereinsplan_pdflogo2y'];
    $DefaultCfg_array['vereinsplan_pdflogo2xq'] = '100';
    $DefaultCfg_array['vereinsplan_pdflogo2yq'] = '529';
    $DefaultCfg_array['vereinsplan_sliderstart'] = '2';

    $MyCfgNameEdit = ''; $cfgAktiv_name = ''; $cfgLast_name = ''; $cfg_hidesection = ''; $cfg_createonedit = '';
    $cfgLast_exists = -2;
    if (!$vereinsplan_form0 && !$vereinsplan_form1 && !$vereinsplan_form2 && !$vereinsplan_form3) {
        $MyCfgNameEdit = $DefaultCfgFileName;
        $MyCfgFileNameAktiv = $DefaultCfgFileNameAktiv;
        // try to load active/latest configfile-name
        $cfgAktiv_name = '';$cfgAktiv_exists = -2;   /* -2: nicht definiert, -1: Datei fehlt, n:Dateinummer  */
        $cfgLast_name = '';$cfgLast_exists = -2;
        if (file_exists($ThisConfigDir . '/' . $GeneralCfgFileName)) {
            $cfgAktiv_name = ReadIniValue($ThisConfigDir . '/' . $GeneralCfgFileName, 'general','vereinsplan_activecfg');
            $cfgLast_name = ReadIniValue($ThisConfigDir . '/' . $GeneralCfgFileName, 'general','vereinsplan_lastcfg');
            $cfg_hidesection = ReadIniValue($ThisConfigDir . '/' . $GeneralCfgFileName, 'general','vereinsplan_hidesection');
            $cfg_createonedit = ReadIniValue($ThisConfigDir . '/' . $GeneralCfgFileName, 'general','vereinsplan_createplan');
        }
        if ($cfgLast_name == '' && file_exists($ThisConfigDir . '/' . $ConfigLastFileName)) {
            $cfgLast_name_file = fopen($ThisConfigDir . '/' . $ConfigLastFileName, "rb");
            $cfgLast_name = trim(fgets($cfgLast_name_file));
            fclose($cfgLast_name_file);
        }
        if ($cfgLast_name  !== '') {
            $cfgLast_exists = -1; $MyCfgNameEdit = $cfgLast_name;
        }
        if ($cfgAktiv_name !== '') {
            $cfgAktiv_exists = -1;$DefaultCfgFileNameAktiv = $cfgAktiv_name;
        }
        if ($cfg_hidesection  == '') {
            $cfg_hidesection = 0;
        }
        if ($cfg_createonedit == '') {
            $cfg_createonedit = 1;
        }
    }

    $save_file_name = $_POST['vereinsplandateiname'] ?? $MyCfgNameEdit;
    $MyCfgNameEdit = $_POST['vereinsplancfg_auswahl'] ?? $DefaultCfgFileName;
    $cfg_exists = $_POST['vereinsplancfg_exists'] ?? -1;
    $ligapfad = $_POST['vereinsplanligapfad'] ?? $DefaultCfg_array['vereinsplan_league_path'];
    $MyCfgFileNameAktiv = $_POST['vereinsplancfgAktiv_auswahl'] ?? $DefaultCfgFileNameAktiv;
    $MyCfgFileNameDef = $_POST['vereinsplancfgAktiv_def'] ?? $cfgAktiv_name;
    $cfgAktiv_exists = $_POST['vereinsplancfgAktiv_exists'] ?? -1;
    $hidesection = $_POST['vereinsplanhidesection'] ?? $cfg_hidesection;
    $createonedit = isset($_POST['vereinsplancreateonedit']) ? 1 : $cfg_createonedit;

    //Vereinsplan-cfg-Datei
    $MyCfgFileExt = $MyCfgNameEdit . '.cfg';
    $MyCfgFile = $ThisConfigDir . '/' . $MyCfgFileExt;
    $MyCfgFileAktiv = $ThisConfigDir . '/' . $MyCfgFileNameAktiv . '.cfg';

    if (is_dir($ThisConfigDir)) {
        //alle cfg-Dateien einlesen
        $cfg_verz = substr($ThisConfigDir,-1)=='/'?opendir(substr($ThisConfigDir . '/',0,-1)):opendir($ThisConfigDir . '/');
        $cfg_counter = 0;
        $cfg_exists = -1;$cfg_default_exists = -1;
        while($t_files = readdir($cfg_verz)) {
            if (strtolower(substr($t_files,-4))==".cfg") {
                $cfg_files[$cfg_counter++] = substr($t_files,0,-4);
                if (strtolower($MyCfgNameEdit)==strtolower($cfg_files[$cfg_counter-1])) {
                    $cfg_exists = $cfg_counter-1;
                }
                if (strtolower($MyCfgFileNameAktiv)==strtolower($cfg_files[$cfg_counter-1])) {
                    $cfgAktiv_exists = $cfg_counter-1;
                }
                if (strtolower($cfgAktiv_name)==strtolower($cfg_files[$cfg_counter-1])) {
                    $cfgAktiv_exists = ($cfg_counter-1);
                }
                if (strtolower($cfgLast_name)==strtolower($cfg_files[$cfg_counter-1])) {
                    $cfgLast_exists = ($cfg_counter-1);
                }
                if (strtolower($DefaultCfgFileName)==strtolower($cfg_files[$cfg_counter-1])) {
                    $cfg_default_exists = ($cfg_counter-1);
                }
            }
        }
        closedir($cfg_verz);
    }

    if ($cfg_exists==-1 && $cfg_counter>0) {
        if ($cfgAktiv_exists>-1) {
            $cfg_exists = $cfgAktiv_exists;
        } else {
            if ($cfgLast_exists>-1) {
                $cfg_exists = $cfgLast_exists;
            } else {
                if ($cfg_default_exists>-1) {
                    $cfg_exists = $cfg_default_exists;
                } else {
                    $cfg_exists = 0;
                }
            }
        }
    }

    $anzahl_ligen = 0;
    //****************************************************************************
    //Konfigurationdatei einlesen
    //****************************************************************************
    if (!file_exists($MyCfgFile)) {
        $cfgfile_msg = $text[$MyAddonName][7011] . ' ' . $MyCfgFileExt . ' ' . $text[$MyAddonName][7021];
        $MyCfg_array = array_merge($DefaultCfg_array);

    } else {
        // Ini-Datei in Array lesen
        $cfgfile_msg = $text[$MyAddonName][7022] . ' ' . $MyCfgFileExt;
        vp_cfg_migrate_file($MyCfgFile);  // alte (deutsche) Schlüssel auf die englischen Namen umstellen
        $MyCfg_array = vp_cfg_migrate_array(parse_ini_file($MyCfgFile));
        $i = 1;
        $output = "";
        $fav_liga[] = [];
        $fav_liga_ok[] = [];
        $fav_team[][] = [];
        $fav_team_ok[][] = [];
        $tvh_Playlist[] = [];
        $tvh_nummer[] = [];
        $tvh_Erglist[] = [];
        $tvh_ErgNr[] = [];
        while (isset($MyCfg_array['liga' . $i])) {
            //Namen der gewüschte Liga einlesen
            $fav_liga[$i] = $MyCfg_array['liga' . $i];
            $fav_liga_ok[$i] = -1;
            $ii = 1;
            while (isset($MyCfg_array[$MyCfg_array['liga' . $i] . '_' . $ii])) {
                //Nummer des gewünschten Teams einlesen
                $fav_team[$i][$ii] = $MyCfg_array[$MyCfg_array['liga' . $i] . '_' . $ii];
                $fav_team_ok[$i][$ii] = -1;
                $ii++;
            }
            $i++;
        }
        $anzahl_ligen = --$i;

        // Prüfen, ob alle notwendigen Werte gesetzt sind
        foreach ($DefaultCfg_array as $key => $val) {
            if (!isset($MyCfg_array[$key])) {
                $MyCfg_array[$key] = $DefaultCfg_array[$key];
            }
        }
    }

    $fav_liga_ok[0] = $anzahl_ligen;
    $slider = $MyCfg_array['vereinsplan_slidemode'];
    if ($MyCfg_array['vereinsplan_plan_output_name']=="") {
        $MyCfg_array['vereinsplan_plan_output_name'] = $DefaultCfg_array['vereinsplan_plan_output_name'];$output_exists = 0;
    }
    $planoutput_file = $MyCfg_array['vereinsplan_plan_output_name'];

    $tpl_exists = -2;$template_file = vp_template_alias($MyCfg_array['vereinsplan_template'], 'plan');
    $tpl_erg_exists = -2;$template_erg_file = vp_template_alias($MyCfg_array['vereinsplan_template_result'], 'erg');
    if ($template_file  !== '') {
        $tpl_exists = -1;
    }
    if ($template_erg_file !== '') {
        $tpl_erg_exists = -1;
    }

    //template-Dateien einlesen
    $tmpl_counter = 0;;
    $tmpl_erg_counter = 0;
    if (is_dir($ThisTemplateDir)) {
        $tmpl_verz = substr($MyProgPathName,-1)=='/'?opendir(substr(PATH_TO_TEMPLATEDIR . '/' . $MyProgPathName . '/',0,-1)):opendir(PATH_TO_TEMPLATEDIR . '/' . $MyProgPathName . '/');

        while($t_files = readdir($tmpl_verz)) {
            if(strtolower(substr($t_files,-15))==".tpl.result.php") {
                $tpl_erg_files[$tmpl_erg_counter++] = substr($t_files,0,-15);
                if (strtolower($template_erg_file)==strtolower($tpl_erg_files[$tmpl_erg_counter-1])) {
                    $tpl_erg_exists = $tmpl_erg_counter-1;
                }
            } else {
                if (strtolower(substr($t_files,-8))==".tpl.php") {
                    $tpl_files[$tmpl_counter++] = substr($t_files,0,-8);
                    if (strtolower($template_file)==strtolower($tpl_files[$tmpl_counter-1])) {
                        $tpl_exists = $tmpl_counter-1;
                    }
                }
            }
        }
        closedir($tmpl_verz);
    }

    $css_exists = -2;$css_file = $MyCfg_array['vereinsplan_cssname'];
    $css_slider_exists = -2;$css_slider_file = $MyCfg_array['vereinsplan_cssname_slider'];
    if ($css_file  !== '') {
        $css_exists = -1;
    }
    if ($css_slider_file !== '') {
        $css_slider_exists = -1;
    }

    //css-Dateien einlesen
    $css_counter = 0;
    $css_slider_counter = 0; ;
    if (is_dir($ThisCssDir)) {
        $css_verz = opendir($ThisCssDir);

        while($t_files = readdir($css_verz)) {
            if(strtolower(substr($t_files,-11))=="_slides.css") {
                $css_slider_files[$css_slider_counter++] = substr($t_files,0,-11);
                if (strtolower($css_slider_file)==strtolower($css_slider_files[$css_slider_counter-1])) {
                    $css_slider_exists = $css_slider_counter-1;
                }
            } else {
                if (strtolower(substr($t_files,-4))==".css") {
                    $css_files[$css_counter++] = substr($t_files,0,-4);
                    if (strtolower($css_file)==strtolower($css_files[$css_counter-1])) {
                        $css_exists = $css_counter-1;
                    }
                }
            }
        }
        closedir($css_verz);
    }
    $liga_counter = 0;
    $unbenannte_liga_counter = 0;
    $ligadatei = [];

    $vp_dirliga = $ligapfad;
    if (substr($ligapfad,-1)!=='/') {
        $vp_dirliga = $ligapfad . '/';
    }

    $pfad_exists = true;
    if (!is_dir(PATH_TO_LMO . "/" . $vp_dirliga)) {
        $pfad_exists = false; echo $text[$MyAddonName][7058] . $vp_dirliga . $text[$MyAddonName][7054];
    }
    if ($pfad_exists) {
        $verz = substr($vp_dirliga,-1)=='/'?opendir(substr(PATH_TO_LMO . "/" . $vp_dirliga,0,-1)):opendir(PATH_TO_LMO . "/" . $vp_dirliga);

        while(false !== ($files = readdir($verz))) {
            if(strtolower(substr($files,-4))==".l98") {
                $sekt = "";
                $datei = fopen(PATH_TO_LMO . "/" . $vp_dirliga . $files,"rb");
                if ($datei) {
                    $ligadatei[$liga_counter]['file_date'] = filemtime(PATH_TO_LMO . "/" . $vp_dirliga . $files); //Datum
                    $ligadatei[$liga_counter]['file_name'] = $files;

                    $ligadatei[$liga_counter]['favorit'] = "";  //Lieblingsmannschaft
                    $ligadatei[$liga_counter]['liga_name'] = "";  //Liganame
                    $ligadatei[$liga_counter]['anz_teams'] = "";  //Anzahl der Mannschaften
                    $ligadatei[$liga_counter]['rundenbezeichnung'] = $text[2];  //Spieltag oder Pokalrunde
                    $ligadatei[$liga_counter]['aktueller_spieltag'] = "";  //Aktueller Spieltag
                    while (!feof($datei)) {
                        $zeile = fgets($datei,1000);
                        $zeile = trim($zeile);
                        if((substr($zeile,0,1)=="[") && (substr($zeile,-1)=="]")) {  //Sektion
                            $sekt = substr($zeile,1,-1);
                        } elseif((strpos($zeile,"=")!==false) && (substr($zeile,0,1)!=";") && ($sekt=="Options")) {  //Wert
                            $option = explode("=",$zeile,2);
                            $option_name = $option[0];
                            $option_wert = $option[1] ?? '';

                            if($option_name=="favTeam") {
                                $ligadatei[$liga_counter]['favorit'] = $option_wert;
                            }
                            if($option_name=="Name") {
                                $ligadatei[$liga_counter]['liga_name'] = $option_wert;
                            }
                            if($option_name=="Teams") {
                                $ligadatei[$liga_counter]['anz_teams'] = $option_wert;
                            }
                            if($option_name=="Actual") {
                                $ligadatei[$liga_counter]['aktueller_spieltag'] = $option_wert;
                            }
                            if($option_name=="Type") {
                                if($option_wert=="1") {
                                    $ligadatei[$liga_counter]['rundenbezeichnung'] = $text[370];
                                }
                            }          //Alle benötigten Werte gefunden -> Abbruch
                            if($ligadatei[$liga_counter]['liga_name']!="" &&
                                    $ligadatei[$liga_counter]['favorit']!="" &&
                                    $ligadatei[$liga_counter]['aktueller_spieltag']!="" &&
                                    $ligadatei[$liga_counter]['anz_teams']!='') {
                                break;
                            }
                        }
                    }
                    fclose($datei);
                    if($ligadatei[$liga_counter]['liga_name']=="") {
                        $unbenannte_liga_counter++;
                        $ligadatei[$liga_counter]['liga_name'] = $text[507] . " " . $unbenannte_liga_counter;
                    }
                    $liga_counter++;
                }
            }
        }
        closedir($verz);

        // Sortierung: nur bekannte Spalten und Richtungen
        $vp_sort = (isset($_REQUEST['liga_sort']) && is_string($_REQUEST['liga_sort'])) ? $_REQUEST['liga_sort'] : (isset($liga_sort) && is_string($liga_sort) ? $liga_sort : 'liga_name');
        $vp_dir = (isset($_REQUEST['liga_sort_direction']) && is_string($_REQUEST['liga_sort_direction'])) ? $_REQUEST['liga_sort_direction'] : (isset($liga_sort_direction) && is_string($liga_sort_direction) ? $liga_sort_direction : 'asc');
        $_SESSION['liga_sort'] = in_array($vp_sort, ['liga_name', 'file_name', 'file_date'], true) ? $vp_sort : 'liga_name';
        $_SESSION['liga_sort_direction'] = ($vp_dir === 'desc') ? 'desc' : 'asc';
        $subdir = vp_clean_path(isset($subdir) ? $subdir : '');
        usort($ligadatei,'cmp');
        if (isset($_SESSION['liga_sort_direction']) && $_SESSION['liga_sort_direction']=='desc') {
            $ligadatei = array_reverse($ligadatei);
        }

        $ligadatei_ok = [];
        $ligadatei_ok[0] = 0;
        $z = 1;
        foreach($ligadatei as $liga) {
            $ligennamen[$z] = $liga['liga_name'];
            $ligenfile[$z] = $liga['file_name'];
            $ligenteams[$z] = $liga['anz_teams'];
            $ligenfavorit[$z] = $liga['favorit'];
            $ligena_spieltag[$z] = $liga['aktueller_spieltag'];

            //bestimmen, ob Liga in cfg-Datei definiert ist
            $ligadatei_ok[$z-1] = -1;
            for ($i = 1; $i<=$anzahl_ligen; $i++) {
                if (strtolower($liga['file_name'])==strtolower($fav_liga[$i])) {
                    $fav_liga_ok[$i] = $z-1;
                    $ligadatei_ok[$z-1] = $i;
                    --$fav_liga_ok[0];
                }
            }
            $z++;
        }
    }
    //feststellen, ob PDF-Erstellung ab LMO 4.0.0 möglich ist
    $pdf_ok = 0;
    if (file_exists(PATH_TO_ADDONDIR . "/classlib/classes/pdf/Cezpdf.php") ) {
        $pdf_ok = 1;
    }

    if (isset($_POST['vereinsplanE10'])) {
        $istfehler = 0;
        $createonedit = isset($_POST['vereinsplancreateonedit']) ? 1 : 0;
        if (!WriteIniValue($ThisConfigDir . '/' . $GeneralCfgFileName, 'general','vereinsplan_activecfg', $MyCfgFileNameAktiv)) {
            $istfehler = 1;
        }
        if (!WriteIniValue($ThisConfigDir . '/' . $GeneralCfgFileName, 'general','vereinsplan_hidesection', $hidesection)) {
            $istfehler = 1;
        }
        if (!WriteIniValue($ThisConfigDir . '/' . $GeneralCfgFileName, 'general','vereinsplan_createplan', $createonedit)) {
            $istfehler = 1;
        }
        if ($istfehler==0) {
            echo getMessage($text[$MyAddonName][7192] . ' ' . $text[$MyAddonName][7193] . ': ' . $text[$MyAddonName][7015]);
        } else {
            echo getMessage($text[$MyAddonName][7192] . ' ' . $text[$MyAddonName][7193] . ': ' . $text[$MyAddonName][7072] . ' ' . $text[$MyAddonName][7015],true);
        }
    }
    if (isset($_POST['vereinsplanB0'])) {
        $save_file_name = ($_POST['vereinsplandateiname'] ?? '');
    }
    if (isset($_POST['vereinsplanB1'])) {
        $save_file_name = ($_POST['vereinsplandateiname'] ?? '');
    }

    if ($vereinsplan_form1) {
        $config_array[3] = isset($_POST['vereinsplanvereinsnamelang']) ? 'vereinsplan_clubname_long=' . $_POST['vereinsplanvereinsnamelang'] : 'vereinsplan_clubname_long=' . $MyCfg_array['vereinsplan_clubname_long'];
        $config_array[4] = isset($_POST['vereinsplanvereinsnamekurz']) ? 'vereinsplan_clubname_short=' . $_POST['vereinsplanvereinsnamekurz'] : 'vereinsplan_clubname_short=' . $MyCfg_array['vereinsplan_clubname_short'];
        $config_array[5] = isset($_POST['vereinsplanvereinshalle']) ? 'vereinsplan_club_venue=' . $_POST['vereinsplanvereinshalle'] : 'vereinsplan_club_venue=' . $MyCfg_array['vereinsplan_club_venue'];
        $config_array[8] = isset($_POST['vereinsplantemplate']) ? 'vereinsplan_template=' . $_POST['vereinsplantemplate'] : 'vereinsplan_template=' . $MyCfg_array['vereinsplan_template'];
        $config_array[9] = isset($_POST['vereinsplantemplate_erg']) ? 'vereinsplan_template_result=' . $_POST['vereinsplantemplate_erg'] : 'vereinsplan_template_result=' . $MyCfg_array['vereinsplan_template_result'];
        $config_array[10] = isset($_POST['vereinsplandatumsformat']) ? 'vereinsplan_dateformat=' . $_POST['vereinsplandatumsformat'] : 'vereinsplan_dateformat=' . $MyCfg_array['vereinsplan_dateformat'];
        $config_array[11] = isset($_POST['vereinsplanuhrzeitformat']) ? 'vereinsplan_timeformat=' . $_POST['vereinsplanuhrzeitformat'] : 'vereinsplan_timeformat=' . $MyCfg_array['vereinsplan_timeformat'];
        $config_array[12] = isset($_POST['vereinsplantordummy']) ? 'vereinsplan_goal_placeholder=' . $_POST['vereinsplantordummy'] : 'vereinsplan_goal_placeholder=' . $MyCfg_array['vereinsplan_goal_placeholder'];
        $config_array[13] = isset($_POST['vereinsplancache_refresh']) ? 'vereinsplan_cache_refresh=' . $_POST['vereinsplancache_refresh'] : 'vereinsplan_cache_refresh=' . $MyCfg_array['vereinsplan_cache_refresh'];
        ($_POST['vereinsplancfg_ueberschreiben'] ?? '')==1     ? $config_array[14] = 'vereinsplan_cfg_overwrite=1'                                         : $config_array[14] = 'vereinsplan_cfg_overwrite=0';
        $config_array[15] = isset($_POST['vereinsplanteam_highlight']) ? 'vereinsplan_team_highlight=1' : 'vereinsplan_team_highlight=0';
        $config_array[16] = isset($_POST['vereinsplanplan_erstellen']) ? 'vereinsplan_plan_create=1' : 'vereinsplan_plan_create=0';
        $config_array[17] = isset($_POST['vereinsplanslidemodus']) ? 'vereinsplan_slidemode=1' : 'vereinsplan_slidemode=0';
        $config_array[18] = isset($_POST['vereinsplanplanoutputname']) ? 'vereinsplan_plan_output_name=' . $_POST['vereinsplanplanoutputname'] : 'vereinsplan_plan_output_name=' . $MyCfg_array['vereinsplan_plan_output_name'];
        $config_array[19] = isset($_POST['vereinsplannotiz']) ? 'vereinsplan_note=' . $_POST['vereinsplannotiz'] : 'vereinsplan_note=1';
        $config_array[20] = isset($_POST['vereinsplanpdf']) ? 'vereinsplan_pdf=1' : 'vereinsplan_pdf=0';
        $config_array[21] = isset($_POST['vereinsplanligapfad']) ? 'vereinsplan_league_path=' . $_POST['vereinsplanligapfad'] : 'vereinsplan_league_path=' . $MyCfg_array['vereinsplan_league_path'];
        $config_array[22] = isset($_POST['vereinsplanligaicon']) ? 'vereinsplan_league_icon=' . $_POST['vereinsplanligaicon'] : 'vereinsplan_league_icon=1';
        $config_array[23] = isset($_POST['vereinsplanpdfliga']) ? 'vereinsplan_pdf_league=1' : 'vereinsplan_pdf_league=0';
        $config_array[24] = isset($_POST['vereinsplanpdfnotiz']) ? 'vereinsplan_pdf_note=1' : 'vereinsplan_pdf_note=0';
        $config_array[25] = isset($_POST['vereinsplanpdfformat']) ? 'vereinsplan_pdfformat=1' : 'vereinsplan_pdfformat=0';
        $config_array[26] = isset($_POST['vereinsplanpdfseitejemonat']) ? 'vereinsplan_pdf_page_per_month=1' : 'vereinsplan_pdf_page_per_month=0';
        $config_array[27] = isset($_POST['vereinsplanpdfshowlogo1']) ? 'vereinsplan_pdfshowlogo1=1' : 'vereinsplan_pdfshowlogo1=0';
        $config_array[28] = isset($_POST['vereinsplanpdflogo1']) ? 'vereinsplan_pdflogo1=' . $_POST['vereinsplanpdflogo1'] : 'vereinsplan_pdflogo1=' . $MyCfg_array['vereinsplan_pdflogo1'];
        $config_array[29] = isset($_POST['vereinsplanpdflogo1w']) ? 'vereinsplan_pdflogo1w=' . $_POST['vereinsplanpdflogo1w'] : 'vereinsplan_pdflogo1w=' . $MyCfg_array['vereinsplan_pdflogo1w'];
        $config_array[30] = isset($_POST['vereinsplanpdflogo1h']) ? 'vereinsplan_pdflogo1h=' . $_POST['vereinsplanpdflogo1h'] : 'vereinsplan_pdflogo1h=' . $MyCfg_array['vereinsplan_pdflogo1h'];
        $config_array[31] = isset($_POST['vereinsplanpdflogo1x']) ? 'vereinsplan_pdflogo1x=' . $_POST['vereinsplanpdflogo1x'] : 'vereinsplan_pdflogo1x=' . $MyCfg_array['vereinsplan_pdflogo1x'];
        $config_array[32] = isset($_POST['vereinsplanpdflogo1y']) ? 'vereinsplan_pdflogo1y=' . $_POST['vereinsplanpdflogo1y'] : 'vereinsplan_pdflogo1y=' . $MyCfg_array['vereinsplan_pdflogo1y'];
        $config_array[33] = isset($_POST['vereinsplanpdflogo1xh']) ? 'vereinsplan_pdflogo1xh=' . $_POST['vereinsplanpdflogo1xh'] : 'vereinsplan_pdflogo1xh=' . $MyCfg_array['vereinsplan_pdflogo1xh'];
        $config_array[34] = isset($_POST['vereinsplanpdflogo1yh']) ? 'vereinsplan_pdflogo1yh=' . $_POST['vereinsplanpdflogo1yh'] : 'vereinsplan_pdflogo1yh=' . $MyCfg_array['vereinsplan_pdflogo1yh'];
        $config_array[35] = isset($_POST['vereinsplanpdflogo1xq']) ? 'vereinsplan_pdflogo1xq=' . $_POST['vereinsplanpdflogo1xq'] : 'vereinsplan_pdflogo1xq=' . $MyCfg_array['vereinsplan_pdflogo1xq'];
        $config_array[36] = isset($_POST['vereinsplanpdflogo1yq']) ? 'vereinsplan_pdflogo1yq=' . $_POST['vereinsplanpdflogo1yq'] : 'vereinsplan_pdflogo1yq=' . $MyCfg_array['vereinsplan_pdflogo1yq'];
        $config_array[37] = isset($_POST['vereinsplanpdfshowlogo2']) ? 'vereinsplan_pdfshowlogo2=1' : 'vereinsplan_pdfshowlogo2=0';
        $config_array[38] = isset($_POST['vereinsplanpdflogo2']) ? 'vereinsplan_pdflogo2=' . $_POST['vereinsplanpdflogo2'] : 'vereinsplan_pdflogo2=' . $MyCfg_array['vereinsplan_pdflogo2'];
        $config_array[39] = isset($_POST['vereinsplanpdflogo2w']) ? 'vereinsplan_pdflogo2w=' . $_POST['vereinsplanpdflogo2w'] : 'vereinsplan_pdflogo2w=' . $MyCfg_array['vereinsplan_pdflogo2w'];
        $config_array[40] = isset($_POST['vereinsplanpdflogo2h']) ? 'vereinsplan_pdflogo2h=' . $_POST['vereinsplanpdflogo2h'] : 'vereinsplan_pdflogo2h=' . $MyCfg_array['vereinsplan_pdflogo2h'];
        $config_array[41] = isset($_POST['vereinsplanpdflogo2x']) ? 'vereinsplan_pdflogo2x=' . $_POST['vereinsplanpdflogo2x'] : 'vereinsplan_pdflogo2x=' . $MyCfg_array['vereinsplan_pdflogo2x'];
        $config_array[42] = isset($_POST['vereinsplanpdflogo2y']) ? 'vereinsplan_pdflogo2y=' . $_POST['vereinsplanpdflogo2y'] : 'vereinsplan_pdflogo2y=' . $MyCfg_array['vereinsplan_pdflogo2y'];
        $config_array[43] = isset($_POST['vereinsplanpdflogo2xh']) ? 'vereinsplan_pdflogo2xh=' . $_POST['vereinsplanpdflogo2xh'] : 'vereinsplan_pdflogo2xh=' . $MyCfg_array['vereinsplan_pdflogo2xh'];
        $config_array[44] = isset($_POST['vereinsplanpdflogo2yh']) ? 'vereinsplan_pdflogo2yh=' . $_POST['vereinsplanpdflogo2yh'] : 'vereinsplan_pdflogo2yh=' . $MyCfg_array['vereinsplan_pdflogo2yh'];
        $config_array[45] = isset($_POST['vereinsplanpdflogo2xq']) ? 'vereinsplan_pdflogo2xq=' . $_POST['vereinsplanpdflogo2xq'] : 'vereinsplan_pdflogo2xq=' . $MyCfg_array['vereinsplan_pdflogo2xq'];
        $config_array[46] = isset($_POST['vereinsplanpdflogo2yq']) ? 'vereinsplan_pdflogo2yq=' . $_POST['vereinsplanpdflogo2yq'] : 'vereinsplan_pdflogo2yq=' . $MyCfg_array['vereinsplan_pdflogo2yq'];
        $config_array[47] = isset($_POST['vereinsplansliderstart']) ? 'vereinsplan_sliderstart=' . $_POST['vereinsplansliderstart'] : 'vereinsplan_sliderstart=' . $MyCfg_array['vereinsplan_sliderstart'];
        $config_array[48] = isset($_POST['vereinsplannotizsymbol']) ? 'vereinsplan_note_symbol=' . $_POST['vereinsplannotizsymbol'] : 'vereinsplan_note_symbol=lmo-st2.svg';
        $config_array[49] = isset($_POST['vereinsplannotizkopftext']) ? 'vereinsplan_note_header_text=' . $_POST['vereinsplannotizkopftext'] : 'vereinsplan_note_header_text=Notiz';
        $config_array[50] = isset($_POST['vereinsplanbericht']) ? 'vereinsplan_report=' . $_POST['vereinsplanbericht'] : 'vereinsplan_report=1';
        $config_array[51] = isset($_POST['vereinsplanberichtsymbol']) ? 'vereinsplan_report_symbol=' . $_POST['vereinsplanberichtsymbol'] : 'vereinsplan_report_symbol=lmo-st1.svg';
        $config_array[52] = isset($_POST['vereinsplanberichtkopftext']) ? 'vereinsplan_report_header_text=' . $_POST['vereinsplanberichtkopftext'] : 'vereinsplan_report_header_text=Bericht';
        $config_array[53] = isset($_POST['vereinsplanligasymbol']) ? 'vereinsplan_league_symbol=' . $_POST['vereinsplanligasymbol'] : 'vereinsplan_league_symbol=tabelle.svg';
        $config_array[54] = isset($_POST['vereinsplanligakopftext']) ? 'vereinsplan_league_header_text=' . $_POST['vereinsplanligakopftext'] : 'vereinsplan_league_header_text=Klasse';
        $config_array[55] = isset($_POST['vereinsplanligalink']) ? 'vereinsplan_league_link=1' : 'vereinsplan_league_link=0';
        $config_array[56] = isset($_POST['vereinsplanteamhplink']) ? 'vereinsplan_team_homepage_link=1' : 'vereinsplan_team_homepage_link=0';
        $config_array[57] = isset($_POST['vereinsplanteamname']) ? 'vereinsplan_teamname=' . $_POST['vereinsplanteamname'] : 'vereinsplan_teamname=0';
        $config_array[58] = isset($_POST['vereinsplanteamlogo']) ? 'vereinsplan_teamlogo=' . $_POST['vereinsplanteamlogo'] : 'vereinsplan_teamlogo=1';
        $config_array[59] = isset($_POST['vereinsplanteamplan']) ? 'vereinsplan_team_schedule=1' : 'vereinsplan_team_schedule=0';
        $config_array[60] = isset($_POST['vereinsplanteamhpsymbol']) ? 'vereinsplan_team_homepage_symbol=' . $_POST['vereinsplanteamhpsymbol'] : 'vereinsplan_team_homepage_symbol=url.svg';
        $config_array[61] = isset($_POST['vereinsplanusemootools']) ? 'vereinsplan_usemootools=1' : 'vereinsplan_usemootools=0';
        $config_array[62] = isset($_POST['vereinsplancssname']) ? 'vereinsplan_cssname=' . $_POST['vereinsplancssname'] : 'vereinsplan_cssname=' . $MyCfg_array['vereinsplan_cssname'];
        $config_array[63] = isset($_POST['vereinsplancssname_slider']) ? 'vereinsplan_cssname_slider=' . $_POST['vereinsplancssname_slider'] : 'vereinsplan_cssname_slider=' . $MyCfg_array['vereinsplan_cssname_slider'];
        $config_array[64] = isset($_POST['vereinsplanxhtml']) ? 'vereinsplan_xhtml=1' : 'vereinsplan_xhtml=0';
        $config_array[65] = isset($_POST['vereinsplanteamhptarget']) ? 'vereinsplan_team_homepage_target=1' : 'vereinsplan_team_homepage_target=0';
        $config_array[66] = isset($_POST['vereinsplanteamplantarget']) ? 'vereinsplan_team_schedule_target=1' : 'vereinsplan_team_schedule_target=0';
        $config_array[67] = isset($_POST['vereinsplanligatarget']) ? 'vereinsplan_league_target=1' : 'vereinsplan_league_target=0';
        $config_array[68] = isset($_POST['vereinsplanberichttarget']) ? 'vereinsplan_report_target=1' : 'vereinsplan_report_target=0';
        $config_array[69] = isset($_POST['vereinsplanpdftarget']) ? 'vereinsplan_pdftarget=1' : 'vereinsplan_pdftarget=0';
        $config_array[70] = isset($_POST['vereinsplandatumshow']) ? 'vereinsplan_dateshow=1' : 'vereinsplan_dateshow=0';

        $output_file = vp_clean_name($_POST['vereinsplanplanoutputname'] ?? '');
        $save_config_array = vp_clean_cfgarray(implode(';', $config_array));
        $config_array = explode(';', $save_config_array);
    }

    if ($vereinsplan_form2) {
        $MyCfgNameEdit = ($_POST['vereinsplancfg_auswahl'] ?? '');
        $MyCfgFileNameAktiv = ($_POST['vereinsplancfgAktiv_auswahl'] ?? '');
        $output_file = ($_POST['vereinsplanplanoutputname'] ?? '');
        $save_file_name = ($_POST['vereinsplandateiname'] ?? '');
        $config_array = explode(';',($_POST['vereinsplanconfig_array'] ?? ''));
        $save_config_array = implode(';',$config_array);
        $zz = 1;
        $z = ($_POST['vereinsplanzaehler'] ?? '');
        for ($i = 1; $i<$z; $i++) {
            $h = 'vereinsplanc' . $i;
            if (isset ($_POST[$h])) {
                $vereinsplanausgewaehlte_ligen[$zz++] = $i;
            }
        }
    }

    $z = 1;
    $error_dateiopen = false; $speicherflag = false;
    if ($vereinsplan_form3) {
        $output_file = ($_POST['vereinsplanplanoutputname'] ?? '');
        $createplan = ($_POST['vereinsplanplan_erstellen'] ?? '');
        $createpdf = ($_POST['vereinsplanpdf'] ?? '');
        $pdfform = ($_POST['vereinsplanpdfformat'] ?? '');
        $save_file_name = ($_POST['vereinsplandateiname'] ?? '');
        $vp_dirliga = ($_POST['vereinsplanvpdirliga'] ?? '');
        $config_array = explode(';',($_POST['vereinsplanconfig_array'] ?? ''));

        $zz = 1;
        $anz_ligen = 0;
        $teamnr = 0;
        $flag = true;
        $save_array[1] = '[Ligen]';
        $doppelt_check = "";
        $z = ($_POST['vereinsplanzaehler'] ?? '');

        for ($i = 0; $i<=$z; $i++) {
            $h = 'vereinsplant' . $i;
            if (isset ($_POST[$h]) && is_string($_POST[$h]) && strrpos($_POST[$h], '[') !== false) {
                $ldn = $_POST[$h];
                // Eintrag "Ligadatei.l98[Teamnummer]": Datei ohne Pfadteile nach oben, Teamnummer nur Ziffern
                $ligen_datei = vp_clean_path(substr($ldn,0,strrpos($ldn,'[')));
                $team = substr($ldn,strrpos($ldn,'[')+1);
                $team = substr($team,0,strrpos($team,']'));
                if (preg_match('/^[\p{L}\p{N}_\-. \/]+\.l98$/iu', $ligen_datei) !== 1 || ctype_digit($team) === false) {
                    continue;
                }
                $liga1 = new liga();
                if ($liga1->loadFile(PATH_TO_LMO . '/' . $vp_dirliga . $ligen_datei) == true) { // Ligenfile vorhanden?
                    $file_ligen_datei = file(chop(PATH_TO_LMO . '/' . $vp_dirliga . $ligen_datei));
                    if ($ligen_datei!=$doppelt_check) {
                        $doppelt_check = $ligen_datei;
                        $zz++;  $anz_ligen++;
                        $save_array[$zz] = 'liga' . $anz_ligen . '=' . $ligen_datei;
                        $teamnr = 0;
                    }
                } else {
                    echo $MyAddonName . " Formular SAVE_FILE: " . PATH_TO_LMO . '/' . $vp_dirliga . $ligen_datei . " " . $text[$MyAddonName][7054] . "<br>";
                }
                $zz++; $teamnr++;
                $save_array[$zz] = $ligen_datei . '_' . $teamnr . '=' . $team;
            }
        }
        $savedateiname = PATH_TO_CONFIGDIR . '/' . $MyProgPathName . '/' . $save_file_name;
        $error_dateiopen = false;
        $createplan_msg = "";
        if (preg_match('/^[\p{L}\p{N}_\-]+\.cfg$/iu', $save_file_name) !== 1 || !$fp = fopen($savedateiname,"w")) {
            $error_dateiopen = true; echo $MyAddonName . ': ' . $text[$MyAddonName][7067];
        } else  {
            $config_array = explode(';',($_POST['vereinsplanconfig_array'] ?? ''));
            $config_cnt = count($config_array);
            $config_array[$config_cnt] = 'vereinsplan_cfg_user=' . $_SESSION["lmousername"];
            $config_array[++$config_cnt] = 'vereinsplan_cfg_saved=' . date("d.m.y H:i:s");

            fwrite($fp,"[config]\n");
            foreach ($config_array as $w) {
                if (!$ok = fwrite($fp,$w . chr(10))) {
                    $error_dateiopen = true;
                }
            }
            foreach ($save_array as $w) {
                if (!$ok = fwrite($fp,$w . chr(10))) {
                    $error_dateiopen = true;
                }
            }
            fclose ($fp);
            $cfg_arg = '?cfg=' . substr($save_file_name,0,-4);
            if (strtolower(substr($save_file_name,-4))==".cfg" && $createplan) {
                $cfg_name = substr($save_file_name,0,-4);
                if (!defined('VEREINSPLAN_CFG')) {
                    define('VEREINSPLAN_CFG', $cfg_name);
                }
                $vereinsplansave = $ThisAddonDir . "/createvereinsplan.php";
                include($vereinsplansave);
                if (!WriteIniValue($ThisConfigDir . '/vereinsplan.generalcfg', 'general','vereinsplan_lastcfg', substr($save_file_name,0,-4))) {
                    echo getMessage(substr($save_file_name,0,-4) . ' ' . $text[$MyAddonName][7014] . ': ' . $text[$MyAddonName][7072] . ' ' . $text[$MyAddonName][7015],true);
                }
                $createplan_msg = " " . $text[$MyAddonName][7066];
                if (($vereinsplansetactivecfg ?? "")) {
                    if (!WriteIniValue($ThisConfigDir . '/vereinsplan.generalcfg', 'general','vereinsplan_activecfg', substr($save_file_name,0,-4))) {
                        echo getMessage(substr($save_file_name,0,-4) . ' ' . $text[$MyAddonName][7014] . ': ' . $text[$MyAddonName][7072] . ' ' . $text[$MyAddonName][7015],true);
                    }
                }
            }
        }
    }

    // FORMULARE

    if($vereinsplan_form3) {

        echo getMessage($text[138] . $createplan_msg);
        ?>
<!-- *** Start Endformular mit Anwender-Info*** -->

      <table class="lmoMiddle" cellspacing="0" cellpadding="0" border="0" width="600">
        <tr>
         <?php if (strtolower(substr($save_file_name,-4))==".cfg") { ?>
          <th align="center"><h1><?php echo $text[$MyAddonName][7062] . " " . $text[$MyAddonName][7063] . " " . $text[$MyAddonName][7064]; ?></h1></th>
         <?php } else { ?>
          <th align="center"><h1><?php echo $text[$MyAddonName][7068]; ?></h1></th>
         <?php } ?>
        </tr>
        <tr>
          <td class="nobr">
            <form action="#">
              <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                  <td class="nobr" colspan="2">
                 <?php if (strtolower(substr($save_file_name,-4))==".cfg") { ?>
                    <textarea  rows="6"  cols="80"><?php echo trim("\n" . $text[$MyAddonName][7062] . ":\n" . $ThisAddonUrl . "/showvereinsplan.php" . $cfg_arg . "\n\n" . $text[$MyAddonName][7063] . ":\n" . $ThisAddonUrl . "/showvereinsplan.php" . $cfg_arg . "&planart=result");?></textarea>
                 <?php } else { ?>
                    <textarea  rows="3"  cols="80"><?php echo trim("\n" . $text[$MyAddonName][7069] . ": " . $save_file_name . "\n" . $text[$MyAddonName][7068] . ":\n" . $text[$MyAddonName][7070] . " '.cfg' ");?></textarea>
                 <?php } ?>
                  </td>
                </tr>
               <?php if (strtolower(substr($save_file_name,-4))==".cfg") { ?>
                <tr>
               <td class="nobr" colspan="2"><h1><?php echo $text[$MyAddonName][7065]; ?></h1></td>
                </tr>
                <tr>
                  <td colspan="2">&nbsp;</td>
                </tr>
                <tr>
                  <td><a target="_blank" href="<?php echo $ThisAddonUrl . '/showvereinsplan.php' . $cfg_arg ?>" title=" <?php echo $text[$MyAddonName][7104] . ' ' . $text[$MyAddonName][7126] . ' ' . $text[$MyAddonName][7107]?>"><?php echo $text[$MyAddonName][7104] . ' ' . $text[$MyAddonName][7126] . ' ' . $text[$MyAddonName][7107]?></a></td>
                  <?php if ($createpdf) {
                $pdfarg = ""; if ($pdfform) {
                    $pdfarg = "&format=1";
                }
                ?>
                  <td><a target="_blank" href="<?php echo $ThisAddonUrl . '/vereinsplan-pdf.php' . $cfg_arg . $pdfarg ?>" title=" <?php echo $text[$MyAddonName][7103] . ' ' . $text[$MyAddonName][7117]?>"><?php echo $text[$MyAddonName][7116] . ': ' . $text[$MyAddonName][7104]?></a></td>
                  <?php } else {?>
                  <td colspan="2">&nbsp;</td>
                  <?php }?>
                  </tr>
                <tr>
                  <td class="nobr" align="center" colspan="2">
                    <input type="submit" class="lmo-formular-button" value="<?php echo $text[$MyAddonName][7198];  ?> >>" name="vereinsplanB4">
                    <input type="hidden" name="action" value="admin">
                    <input type="hidden" name="todo" value="vereinsplanoptions">
                  </td>
                </tr>

               <?php } ?>
              </table>
            </form>
          </td>
        </tr>
        <tr>
          <td class="lmoFooter"><?php echo $text[$MyAddonName][7200]; ?></td>
        </tr>
      </table>
<!-- *** Ende Endformular mit Anwender-Info*** -->
<?php
    }

    if ((!$vereinsplan_form0 && !$vereinsplan_form1 && !$vereinsplan_form2 && !$vereinsplan_form3) || isset($_POST['vereinsplanE10'])) {
        ?>

<!-- *** Start Formular Konfigurationsauswahl *** -->
      <table class="lmoMiddle" cellspacing="0" cellpadding="0" border="0" width="600">
        <tr>
          <th align="center"><h1><?php echo $text[$MyAddonName][7001];  ?></h1></td>
        </tr>
        <tr>
          <td class="nobr">
            <form name="vereinsplanB0" method="POST" action="<?php echo $_SERVER['PHP_SELF'] . '?action=admin&todo=vereinsplanoptions'; ?>">
              <input type="hidden" name="vp_token" value="<?php echo htmlspecialchars(lmo_csrf_token()); ?>">
              <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                  <th colspan="2" align="center"><?php echo $text[$MyAddonName][7010]; ?></th>
                </tr>
                <!-- Start Konfigurationsdatei edit -->
                <tr>
                  <td class="nobr" align="right">
                    <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                      <tr>
                        <td class="nobr" align="right" id="vereinsplancfgLasttxt"<?php if ($cfgLast_exists==-1) {
            echo ' style="color:red"';
        }?>><?php echo $text[$MyAddonName][7011]; ?>&nbsp;</td>
                        <td class="nobr" align="left"><select class="lmo-formular-input" id="vereinsplancfg_auswahl" name="vereinsplancfg_auswahl" onChange="chkinput(this,this.options[this.selectedIndex].value,'0')"> size="1">
                        <?php if ($cfgLast_exists==-1) {
            echo '<option selected="selected" disabled="disabled">' . htmlspecialchars((string)$cfgLast_name, ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
        }
        ?>
                        <?php if ($cfg_counter==0) {
            echo '<option selected="selected">' . htmlspecialchars((string)$MyCfgNameEdit, ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
        }
        for($cfg = 0; $cfg<$cfg_counter; $cfg++) {
            if ($cfg==$cfgLast_exists) {
                echo '<option selected="selected">' . htmlspecialchars((string)$cfg_files[$cfg], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
            } else {
                echo '<option>' . htmlspecialchars((string)$cfg_files[$cfg], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
            }
        }
        ?>
                          </select>
                        </td>
                        <td class="nobr" align="right">
                          <input type="submit" class="lmo-formular-button" <?php if ($cfgLast_exists==-1) {
            echo 'disabled="disabled" ';
        }?> value="<?php echo $text[$MyAddonName][7013];  ?> >>" name="vereinsplanB0">
                          <input type="hidden" name="vereinsplanaction" value="admin">
                          <input type="hidden" name="vereinsplanform0" value="1">
                          <input type="hidden" name="vereinsplancfg_exists" value=<?php echo $cfg_exists;?>>
                        </td>
                      </tr>
                    </table>
                  </td>
                </tr>
                <!-- Ende Konfigurationsdatei edit -->
                <!-- Start allgemeine Ansichtsoptionen Ergebnisspeicherung  -->
                <tr>
                  <td class="nobr" align="right">
                    <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                      <tr>
                        <td class="nobr"  align="center" colspan="4"><?php echo $text[$MyAddonName][7017];  ?>&nbsp;</td>
                      </tr>
                      <tr> <!-- Abschnitt anzeigen Admins und Dateien erstellen  -->
                        <td class="nobr" align="right">&nbsp;<?php echo $text[$MyAddonName][7194] . ' ' . $text[$MyAddonName][7107] . ' ' . $text[$MyAddonName][7196] . ' ' . $text[$MyAddonName][7018]; ?>&nbsp;</td>
                        <td class="nobr" align="left" height="22"><input class="lmo-formular-input" type="radio" value="1" name="vereinsplanhidesection" <?php if ($hidesection==1) {
            echo 'checked="checked" ';
        } ?>  ></td>
                        <td class="nobr" align="left"><input class="lmo-formular-input" type="checkbox" name="vereinsplancreateonedit" <?php if ($createonedit==1) {
            echo 'checked="checked" ';
        } ?>>&nbsp;&nbsp;</td>
                        <td class="nobr" align="left"><?php echo $text[$MyAddonName][7019];  ?></td>
                      </tr>
                      <tr> <!-- Abschnitt anzeigen Alle -->
                        <td class="nobr" align="right" >&nbsp;<?php echo $text[$MyAddonName][7196] . ' ' . $text[$MyAddonName][7197];  ?>&nbsp;</td>
                        <td class="nobr" align="left" height="22" colspan="3"><input class="lmo-formular-input" type="radio" value="0" name="vereinsplanhidesection" <?php if ($hidesection==0) {
            echo 'checked="checked" ';
        } ?>  ></td>
                      </tr>
                      <tr>
                      </tr>
                      <tr>
                        <td class="nobr"  align="center" colspan="4">&nbsp;</td>
                      </tr>
                      <tr> <!-- aktive Konfigurationsdatei verwenden -->
                        <td class="nobr" align="right" id="vereinsplancfgAktivtxt"<?php if ($cfgAktiv_exists==-1) {
            echo ' style="color:red"';
        }?>><?php echo $text[$MyAddonName][7011] . ' ' . $text[$MyAddonName][7026]; ?>&nbsp;</td>
                        <td class="nobr" align="left"><select class="lmo-formular-input" id="vereinsplancfgAktiv_auswahl" name="vereinsplancfgAktiv_auswahl" onChange="chkinput(this,this.options[this.selectedIndex].value,'0')"> size="1">
                        <?php if ($cfgAktiv_exists==-1 && $cfgAktiv_name !="") {
            echo '<option selected="selected" disabled="disabled">' . htmlspecialchars((string)$cfgAktiv_name, ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
        }
        ?>
                        <?php if ($cfg_counter==0) {
            echo '<option selected="selected">' . htmlspecialchars((string)$MyCfgFileNameAktiv, ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
        }
        for($cfg = 0; $cfg<$cfg_counter; $cfg++) {
            if ($cfg==$cfgAktiv_exists) {
                echo '<option selected="selected">' . htmlspecialchars((string)$cfg_files[$cfg], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
            } else {
                echo '<option>' . htmlspecialchars((string)$cfg_files[$cfg], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
            }
        }
        ?>
                          </select>
                        </td>
                        <td class="nobr" align="right" colspan="2">
                          <input type="submit" class="lmo-formular-button" <?php if ($cfgAktiv_exists==-1) {
            echo 'disabled="disabled" ';
        }?> value="<?php echo '&nbsp;' . $text[$MyAddonName][7014];?> >>" name="vereinsplanE10">
                          <input type="hidden" name="vereinsplanactionAktiv" value="admin">
                          <input type="hidden" name="vereinsplanform0Aktiv" value="1">
                          <input type="hidden" id="vereinsplancfgAktiv_exists" name="vereinsplancfgAktiv_exists" value=<?php echo $cfgAktiv_exists;?>>
                        </td>
                      </tr>
                    </table>
                  </td>

                </tr>
                <!-- Ende allgemeine Ansichtsoptionen Ergebnisspeicherung  -->
              </table>
            </form>
          </td>
        </tr>
        <tr>
          <td class="lmoFooter"><?php echo $text[$MyAddonName][7200]; ?></td>
        </tr>
      </table>
<!-- *** Ende Formular Konfigurationsauswahl *** -->

<?php
    }

    if ($vereinsplan_form0 && !$vereinsplan_form1 && !$vereinsplan_form2 && !$vereinsplan_form3 && !isset($_POST['vereinsplanE10']))  {
        ?>
<!-- Start Formular Basiseinstellungen  -->
      <table class="lmoMiddle" cellspacing="0" cellpadding="0" border="0" width="600">
        <tr>
          <th align="center"><h1><?php echo $text[$MyAddonName][7001];  ?></h1></td>
        </tr>
        <tr>
          <td class="nobr">
            <form  name="vereinsplanB1" method="POST" action="<?php echo $_SERVER['PHP_SELF'] . '?action=admin&todo=vereinsplanoptions'; ?>">
              <input type="hidden" name="vp_token" value="<?php echo htmlspecialchars(lmo_csrf_token()); ?>">
              <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                  <th colspan="2" align="center"><?php echo $text[$MyAddonName][7020]; ?></th>
                </tr>
<!--Start Basiseinstellungen ---------------------------------->
                <tr>
                  <td class="nobr" align="right">
                    <!-- Konfigurationsdatei -->
                    <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                      <tr>
                        <td class="nobr"  align="left" colspan="2"><?php echo $cfgfile_msg;  ?>&nbsp;</td>
                        <td class="nobr" align="left">&nbsp;<?php echo $text[$MyAddonName][7023];  ?></td>
                        <td class="nobr" align="left" height="22"><input class="lmo-formular-input" type="radio" value="1" name="vereinsplancfg_ueberschreiben" <?php if ($MyCfg_array['vereinsplan_cfg_overwrite']==1) {
            echo 'checked="checked" ';
        } ?>  onClick="useCfg(this,'1')"></td>
                      </tr>
                      <tr>
                        <td class="nobr"  align="right" id="vereinsplancfgnew"<?php if ($MyCfg_array['vereinsplan_cfg_overwrite']==1) {
            echo ' style="color:gray"';
        }?>><?php echo $text[$MyAddonName][7024]; ?>&nbsp;</td>
                        <td class="nobr" align="left" height="22"><input class="lmo-formular-input" type="text" id="vereinsplandateiname" name="vereinsplandateiname" size="20" <?php if ($MyCfg_array['vereinsplan_cfg_overwrite']==1) {
            echo 'disabled="disabled" '; echo 'style="color:gray"';
        } ?> onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" value="<?php echo htmlspecialchars((string)$MyCfgNameEdit, ENT_QUOTES, 'UTF-8'); ?>"></td>
                        <td class="nobr" align="left" id="vereinsplancfgnew2"<?php if ($MyCfg_array['vereinsplan_cfg_overwrite']==1) {
            echo ' style="color:gray"';
        }?>><?php echo $text[$MyAddonName][7025]; ?> </td>
                        <td class="nobr" align="left" height="22"><input class="lmo-formular-input" type="radio" value="2" name="vereinsplancfg_ueberschreiben" <?php if ($MyCfg_array['vereinsplan_cfg_overwrite']==0) {
            echo 'checked="checked" ';
        } ?>  onClick="useCfg(this,'0')"></td>
                      </tr>
                    </table>
                    <br>
                    <!-- einzulesendes Verzeichnis  -->
                    <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                      <tr>
                        <td class="nobr" align="right" width="23%"  id="vereinsplanligapfadtxt" <?php  if (!$pfad_exists) {
            echo ' style="color:red"';
        }?>><?php echo $text[$MyAddonName][7058]; ?>:&nbsp;lmo/&nbsp;</td>
                        <td class="nobr" align="left" colspan="3" height="22"><input class="lmo-formular-input"  type="text" name="vereinsplanligapfad" size="30" onkeyup="chkinput(this,this.value,'0')" onBlur="trimpfad(this,this.value)" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_league_path'], ENT_QUOTES, 'UTF-8'); ?>"></td>
                      </tr>
                    </table>
                    <br>
                    <!-- allgemeine Vereins-Angaben  -->
                    <table class="lmoInner"cellspacing="1" cellpadding="0" border="0" width="100%">
                      <tr>
                        <td class="nobr"  align="center" colspan="4" style="color:blue;" ><?php echo $text[$MyAddonName][7027] . ' ' . $text[$MyAddonName][7028];  ?>&nbsp;</td>
                      </tr>
                      <tr>  <!-- Vereinsnamen -->
                        <td class="nobr" align="right"><?php echo $text[$MyAddonName][7030]; ?>&nbsp;</td>
                        <td class="nobr" align="left" height="22"><input class="lmo-formular-input"  type="text" name="vereinsplanvereinsnamelang" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_clubname_long'], ENT_QUOTES, 'UTF-8'); ?>"></td>
                        <td class="nobr" align="right"><?php echo $text[$MyAddonName][7031]; ?>&nbsp;</td>
                        <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplanvereinsnamekurz" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_clubname_short'], ENT_QUOTES, 'UTF-8'); ?>"> </td>
                      </tr>
                      <tr>
                        <td class="nobr" align="right"><?php echo $text[$MyAddonName][7032]; ?>&nbsp;</td>
                        <td class="nobr" align="left" colspan="3" height="22"><input class="lmo-formular-input"  type="text" name="vereinsplanvereinshalle" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_club_venue'], ENT_QUOTES, 'UTF-8'); ?>"></td>
                      </tr>
                    </table>
                    <br>
                    <table class="lmoInner" cellspacing="1" cellpadding="0" border="0" width="100%">
                      <tr> <!-- Auswahl Formatsteuerung -->
                        <td class="nobr"  align="center" colspan="6" style="color:blue;" ><?php echo $text[$MyAddonName][7029];  ?>&nbsp;</td>
                        </td>
                      </tr>
                      <tr>
                        <td colspan="6"> <!-- Auswahl datum  tordummy zeit  cache-->
                          <table class="lmoInner"cellspacing="1" cellpadding="0" border="0" width="100%">
                            <tr> <!-- datum / immer anzeigen  -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7036]; ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplandatumsformat" size="6" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_dateformat'], ENT_QUOTES, 'UTF-8'); ?>"></td>
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7075];  ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="checkbox" name="vereinsplandatumshow" <?php if ($MyCfg_array['vereinsplan_dateshow']==1) {
            echo 'checked="checked" ';
        }?>></td>
                            </tr>
                            <tr> <!-- zeit  tordummy (cache) -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7037];  ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplanuhrzeitformat" size="6" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_timeformat'], ENT_QUOTES, 'UTF-8'); ?>"></td>
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7038];  ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplantordummy" size="1" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_goal_placeholder'], ENT_QUOTES, 'UTF-8'); ?>"></td>
<!--
                              <td class="nobr" align="right"><acronym title="<?php echo $text[$MyAddonName][7040]; ?>"><?php echo $text[$MyAddonName][7039]; ?>&nbsp;</acronym></td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplancache_refresh" size="3" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_cache_refresh'], ENT_QUOTES, 'UTF-8'); ?>"></td>
-->
                            </tr>
                          </table>
                        </td>
                      </tr>
                      <tr>
                        <td colspan="6"> <!-- Auswahl Templates und Stylesheets -->
                          <table class="lmoInner"cellspacing="1" cellpadding="0" border="0" width="100%">
                            <tr> <!-- Auswahl Template -->
                              <td class="nobr" align="right"<?php if ($tpl_exists==-1) {
            echo ' style="color:red"';
        }?>><?php echo $text[$MyAddonName][7033]; ?>&nbsp;<?php echo $text[$MyAddonName][7035]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplantemplate" size="1" onchange="vpPreview(this, 'vereinsplanprevtpl')">
                                  <?php
        if ($tpl_exists==-1) {
            echo '<option disabled="disabled">' . htmlspecialchars((string)$MyCfg_array['vereinsplan_template'], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
        }
        for($tpl = 0; $tpl<$tmpl_counter; $tpl++) {
            if ($tpl==$tpl_exists) {
                echo '<option selected="selected">' . htmlspecialchars((string)$tpl_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
            } else {
                if ( $DefaultCfg_array['vereinsplan_template']==$tpl_files[$tpl] && $tpl_exists==-1) {
                    echo '<option selected="selected">' . htmlspecialchars((string)$tpl_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
                } else {
                    echo '<option>' . htmlspecialchars((string)$tpl_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
                }
            }
        } ?>
                                </select>
                              </td>
                              <td class="nobr" align="left" colspan="1">.tpl.php</td>
                              <!-- Auswahl CSS-Datei Basis -->
                              <td class="nobr" align="right"<?php if ($css_exists==-1) {
            echo ' style="color:red"';
        }?>><?php echo $text[$MyAddonName][7166]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplancssname" size="1" onchange="vpPreview(this, 'vereinsplanprevcss')">
                                  <?php
        if ($css_exists==-1) {
            echo '<option disabled="disabled">' . htmlspecialchars((string)$MyCfg_array['vereinsplan_cssname'], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
        }
        for($tpl = 0; $tpl<$css_counter; $tpl++) {
            if ($tpl==$css_exists) {
                echo '<option selected="selected">' . htmlspecialchars((string)$css_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
            } else {
                if ( $DefaultCfg_array['vereinsplan_cssname']==$css_files[$tpl]  && $css_exists==-1) {
                    echo '<option selected="selected">' . htmlspecialchars((string)$css_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
                } else {
                    echo '<option>' . htmlspecialchars((string)$css_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
                }
            }
        } ?>
                                </select>
                              </td>
                              <td class="nobr" align="left" colspan="1">.css&nbsp;</td>
                            </tr>
                            <tr> <!-- Auswahl Template Resultat -->
                              <td class="nobr" align="right"<?php if ($tpl_erg_exists==-1) {
            echo ' style="color:red"';
        }?>><?php echo $text[$MyAddonName][7034]; ?>&nbsp;<?php echo $text[$MyAddonName][7035]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplantemplate_erg" size="1">
                                  <?php
        if ($tpl_erg_exists==-1) {
            echo '<option disabled="disabled">' . htmlspecialchars((string)$MyCfg_array['vereinsplan_template_result'], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
        }
        for($tpl = 0; $tpl<$tmpl_erg_counter; $tpl++) {
            if ($tpl==$tpl_erg_exists) {
                echo '<option selected="selected">' . htmlspecialchars((string)$tpl_erg_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
            } else {
                if ( $DefaultCfg_array['vereinsplan_template_result']==$tpl_erg_files[$tpl] && $tpl_erg_exists==-1) {
                    echo '<option selected="selected">' . htmlspecialchars((string)$tpl_erg_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
                } else {
                    echo '<option>' . htmlspecialchars((string)$tpl_erg_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
                }
            }
        } ?>
                                </select>
                              </td>
                              <td class="nobr" align="left" colspan="1">.tpl.result.php&nbsp;</td>
                              <!-- Auswahl CSS-Datei Slider-->
                              <td class="nobr" align="right"<?php if ($css_slider_exists==-1) {
            echo ' style="color:red"';
        }?>><?php echo $text[$MyAddonName][7167]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplancssname_slider" size="1">
                                  <?php
        if ($css_slider_exists==-1) {
            echo '<option disabled="disabled">' . htmlspecialchars((string)$MyCfg_array['vereinsplan_cssname_slider'], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
        }
        for($tpl = 0; $tpl<$css_slider_counter; $tpl++) {
            if ($tpl==$css_slider_exists) {
                echo '<option selected="selected">' . htmlspecialchars((string)$css_slider_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
            } else {
                if ( $DefaultCfg_array['vereinsplan_cssname_slider']==$css_slider_files[$tpl] && $css_slider_exists==-1) {
                    echo '<option selected="selected">' . htmlspecialchars((string)$css_slider_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
                } else {
                    echo '<option>' . htmlspecialchars((string)$css_slider_files[$tpl], ENT_QUOTES, 'UTF-8') . '</option>' . chr(13);
                }
            }
        } ?>
                                </select>
                              </td>
                              <td class="nobr" align="left" colspan="1">_slides.css&nbsp;</td>
                            </tr>
                            <tr> <!-- Vorschau Template und Stylesheet -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7201]; ?>&nbsp;</td>
                              <td class="nobr" align="left" colspan="2">
                                <img id="vereinsplanprevtpl" class="vp-vorschau" data-base="<?php echo htmlspecialchars($ThisImgUrl . '/preview/tpl', ENT_QUOTES, 'UTF-8'); ?>" src="<?php echo htmlspecialchars($ThisImgUrl . '/preview/tpl/' . rawurlencode((string)$MyCfg_array['vereinsplan_template']) . '.png', ENT_QUOTES, 'UTF-8'); ?>" alt="" style="max-width:100%;height:auto;" onerror="this.style.display='none'">
                              </td>
                              <td class="nobr" align="left" colspan="3">
                                <img id="vereinsplanprevcss" class="vp-vorschau" data-base="<?php echo htmlspecialchars($ThisImgUrl . '/preview/css', ENT_QUOTES, 'UTF-8'); ?>" src="<?php echo htmlspecialchars($ThisImgUrl . '/preview/css/' . rawurlencode((string)$MyCfg_array['vereinsplan_cssname']) . '.png', ENT_QUOTES, 'UTF-8'); ?>" alt="" style="max-width:100%;height:auto;" onerror="this.style.display='none'">
                              </td>
                            </tr>
                            <tr>  <!-- XHTML-Unterstützung -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7049];  ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="checkbox" name="vereinsplanxhtml" <?php if ($MyCfg_array['vereinsplan_xhtml']==1) {
            echo 'checked="checked" ';
        }?>></td>
                              <td colspan="4">&nbsp;</td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                      <tr> <!-- Team Infos -->
                        <td colspan="6">
                          <table class="lmoInner" cellspacing="1" cellpadding="0" border="0" width="100%">
                            <tr> <!-- Teamnamen lang, mittel, kurz / Namen highlight -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7181]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplanteamname" size="1">
                                  <?php
        $xsel = '>'; if ($MyCfg_array['vereinsplan_teamname']==0) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="0"' . $xsel . $text[$MyAddonName][7182] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_teamname']==1) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="1"' . $xsel . $text[$MyAddonName][7183] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_teamname']==2) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="2"' . $xsel . $text[$MyAddonName][7184] . '</option>' . chr(13);
        ?>
                                </select>
                              </td>
                              <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanteam_highlight" <?php if ($MyCfg_array['vereinsplan_team_highlight']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                              <td class="nobr" align="left" ><?php echo $text[$MyAddonName][7041];  ?>&nbsp;</td>
                              <td colspan="2">&nbsp;</td>
                            <tr>  <!-- Teamlogo klein, groß, mit Alttext / TeamHomepage verlinken  -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7177]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplanteamlogo" size="1">
                                  <?php
        $xsel = '>'; if ($MyCfg_array['vereinsplan_teamlogo']==1) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="1"' . $xsel . $text[$MyAddonName][7178] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_teamlogo']==2) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="2"' . $xsel . $text[$MyAddonName][7179] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_teamlogo']==3) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="3"' . $xsel . $text[$MyAddonName][7180] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_teamlogo']==0) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="0"' . $xsel . $text[$MyAddonName][7195] . '</option>' . chr(13);
        ?>
                                </select>
                              </td>
                              <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanteamplan" <?php if ($MyCfg_array['vereinsplan_team_schedule']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                              <td class="nobr" align="left" ><?php echo $text[$MyAddonName][7033] . ' ' . $text[$MyAddonName][7186];  ?>&nbsp;</td>
                              <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanteamplantarget" <?php if ($MyCfg_array['vereinsplan_team_schedule_target']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                              <td class="nobr" align="left" ><?php echo $text[$MyAddonName][7144];  ?>&nbsp;</td>
                            </tr>
                            <tr>  <!-- Team-HP-Symbol klein, groß, mit Alttext / TeamHomepage verlinken  -->
                              <td class="nobr" align="right" id="vereinsplanteamhpsymboltxt"><?php echo $text[$MyAddonName][7176] . ' ' . $text[$MyAddonName][7187]; ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplanteamhpsymbol" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_team_homepage_symbol'], ENT_QUOTES, 'UTF-8'); ?>" onChange="document.getElementById('vereinsplanteamhpsymbol').src='<?php echo URL_TO_IMGDIR; ?>/'+this.value;">&nbsp;<img id="vereinsplanteamhpsymbol" src="<?php echo URL_TO_IMGDIR; ?>/<?php echo $MyCfg_array['vereinsplan_team_homepage_symbol']; ?>" height="12" alt=""></td>
                              <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanteamhplink" <?php if ($MyCfg_array['vereinsplan_team_homepage_link']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                              <td class="nobr" align="left" ><?php echo $text[$MyAddonName][7176] . ' ' . $text[$MyAddonName][7186];  ?>&nbsp;</td>
                              <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanteamhptarget" <?php if ($MyCfg_array['vereinsplan_team_homepage_target']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                              <td class="nobr" align="left" ><?php echo $text[$MyAddonName][7144];  ?>&nbsp;</td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                      <tr> <!-- Spalte Ligainfo -->
                        <td colspan="6">
                          <table class="lmoInner" cellspacing="1" cellpadding="0" border="0" width="100%">
                            <tr> <!-- Ligainfo als Icon, Text, ausblenden / Spaltentext Kopf -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7079] . ' ' . $text[$MyAddonName][7120]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplanligaicon" size="1">
                                  <?php
        $xsel = '>'; if ($MyCfg_array['vereinsplan_league_icon']==1) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="1"' . $xsel . $text[$MyAddonName][7121] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_league_icon']==2) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="2"' . $xsel . $text[$MyAddonName][7190] . ' ' . $text[$MyAddonName][7107] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_league_icon']==3) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="3"' . $xsel . $text[$MyAddonName][7202] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_league_icon']==0) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="0"' . $xsel . $text[$MyAddonName][7195] . '</option>' . chr(13);
        ?>
                                </select>
                              </td>
                              <td class="nobr" align="right" id="vereinsplanligakopftxt1"><?php echo $text[$MyAddonName][7190] . ' ' . $text[$MyAddonName][7189]; ?>&nbsp;</td>
                              <td class="nobr" align="left" height="22"><input class="lmo-formular-input"  type="text" name="vereinsplanligakopftext" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_league_header_text'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" ></td>
                            <tr>  <!-- Liga verlinken / Imagedatei  -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7120] . ' ' . $text[$MyAddonName][7186];  ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="checkbox" name="vereinsplanligalink" <?php if ($MyCfg_array['vereinsplan_league_link']==1) {
            echo 'checked="checked" ';
        }?>>&nbsp;<?php echo $text[$MyAddonName][7144];  ?>&nbsp;&nbsp;<input class="lmo-formular-input" type="checkbox" name="vereinsplanligatarget" <?php if ($MyCfg_array['vereinsplan_league_target']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                              <td class="nobr" align="right" id="vereinsplanligasymboltxt"><?php echo $text[$MyAddonName][7187]; ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplanligasymbol" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_league_symbol'], ENT_QUOTES, 'UTF-8'); ?>" onChange="document.getElementById('vereinsplanligasymbol').src='<?php echo URL_TO_IMGDIR; ?>/'+this.value;">&nbsp;<img id="vereinsplanligasymbol" src="<?php echo URL_TO_IMGDIR; ?>/<?php echo $MyCfg_array['vereinsplan_league_symbol']; ?>" height="12" alt=""></td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                      <tr> <!-- Spalte Notiz -->
                        <td colspan="6">
                          <table class="lmoInner" cellspacing="1" cellpadding="0" border="0" width="100%">
                            <tr> <!-- Notiz als Icon, Text, ausblenden / Spaltentext Kopf -->
                              <td class="nobr" align="right"><?php echo $text[$MyAddonName][7079] . ' ' . $text[$MyAddonName][7047]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplannotiz" size="1">
                                  <?php
        $xsel = '>'; if ($MyCfg_array['vereinsplan_note']==1) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="1"' . $xsel . $text[$MyAddonName][7046] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_note']==2) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="2"' . $xsel . $text[$MyAddonName][7190] . ' ' . $text[$MyAddonName][7107] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_note']==0) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="0"' . $xsel . $text[$MyAddonName][7195] . '</option>' . chr(13);
        ?>
                                </select>
                              </td>
                              <td class="nobr" align="right" id="vereinsplannotizkopftxt"><?php echo $text[$MyAddonName][7190] . ' ' . $text[$MyAddonName][7189]; ?>&nbsp;</td>
                              <td class="nobr" align="left" height="22"><input class="lmo-formular-input"  type="text" name="vereinsplannotizkopftext" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_note_header_text'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" ></td>
                            </tr>
                            <tr>  <!-- dummy / Notiz Imagedatei  -->
                              <td class="nobr" align="right" colspan="2">&nbsp;</td>
                              <td class="nobr" align="right" id="vereinsplannotizsymboltxt"><?php echo $text[$MyAddonName][7187]; ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplannotizsymbol" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_note_symbol'], ENT_QUOTES, 'UTF-8'); ?>" onChange="document.getElementById('vereinsplannotizsymbol').src='<?php echo URL_TO_IMGDIR; ?>/'+this.value;">&nbsp;<img id="vereinsplannotizsymbol" src="<?php echo URL_TO_IMGDIR; ?>/<?php echo $MyCfg_array['vereinsplan_note_symbol']; ?>" height="12" alt=""></td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                      <tr> <!-- Spalte Bericht -->
                        <td colspan="6">
                          <table class="lmoInner" cellspacing="1" cellpadding="0" border="0" width="100%">
                            <tr> <!-- Berichts-Icon anzeigen, ausblenden / Spaltentext Kopf -->
                              <td class="nobr"  align="center"><?php echo $text[$MyAddonName][7079] . ' ' . $text[$MyAddonName][7048]; ?>&nbsp;</td>
                              <td class="nobr" align="left">
                                <select class="lmo-formular-input"  name="vereinsplanbericht" size="1">
                                  <?php
        $xsel = '>'; if ($MyCfg_array['vereinsplan_report']==1) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="1"' . $xsel . $text[$MyAddonName][7048] . ' ' . $text[$MyAddonName][7186] . '</option>' . chr(13);
        $xsel = '>'; if ($MyCfg_array['vereinsplan_report']==0) {
            $xsel = ' selected="selected">';
        }
        echo '<option value="0"' . $xsel . $text[$MyAddonName][7195] . '</option>' . chr(13);
        ?>
                                </select>
                              </td>
                              <td class="nobr" align="right" id="vereinsplanberichtkopftxt"><?php echo $text[$MyAddonName][7190] . ' ' . $text[$MyAddonName][7189]; ?>&nbsp;</td>
                              <td class="nobr" align="left" height="22"><input class="lmo-formular-input"  type="text" name="vereinsplanberichtkopftext" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_report_header_text'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" ></td>
                            </tr>
                            <tr>  <!-- dummy / Imagedatei  -->
                              <td class="nobr" align="right" ><?php echo $text[$MyAddonName][7144];  ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="checkbox" name="vereinsplanberichttarget" <?php if ($MyCfg_array['vereinsplan_report_target']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                              <td class="nobr" align="right" id="vereinsplanberichtsymboltxt"><?php echo $text[$MyAddonName][7187]; ?>&nbsp;</td>
                              <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplanberichtsymbol" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_report_symbol'], ENT_QUOTES, 'UTF-8'); ?>" onChange="document.getElementById('vereinsplanberichtsymbol').src='<?php echo URL_TO_IMGDIR; ?>/'+this.value;">&nbsp;<img id="vereinsplanberichtsymbol" src="<?php echo URL_TO_IMGDIR; ?>/<?php echo $MyCfg_array['vereinsplan_report_symbol']; ?>" height="12" alt=""></td>
                            </tr>
                          </table>
                        </td>
                      </tr>
                    </table>
                    <br>

                    <!-- Slider Angaben  -->
                    <table class="lmoInner" cellspacing="1" cellpadding="0" border="0" width="100%">
                      <tr>
                        <td class="nobr"  align="center" colspan="6" style="color:blue;" ><?php echo $text[$MyAddonName][7043];  ?>&nbsp;</td>
                      </tr>
                      <tr> <!-- Slider Dateien erstellen  -->
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanslidemodus" <?php if ($MyCfg_array['vereinsplan_slidemode']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                        <td class="nobr" align="left">&nbsp;<?php echo $text[$MyAddonName][7043] . ' ' . $text[$MyAddonName][7059];  ?></td>
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanusemootools" <?php if ($MyCfg_array['vereinsplan_usemootools']==1) {
            echo 'checked="checked" ';
        } ?>></td>
                        <td class="nobr" align="left">&nbsp;<?php echo $text[$MyAddonName][7045];  ?></td>
                        <td class="nobr" align="right" colspan="2">&nbsp;</td>
                      </tr>
                      <tr>
                        <td class="nobr" align="right" height="22"><input class="lmo-formular-input" type="radio" value="2" name="vereinsplansliderstart" <?php if ($MyCfg_array['vereinsplan_sliderstart']==2) {
            echo 'checked="checked" ';
        } ?>  ></td>
                        <td class="nobr" align="left">&nbsp;<?php echo $text[$MyAddonName][7157] . ' ' . $text[$MyAddonName][7151];;  ?></td>
                        <td class="nobr" align="right" height="22"><input class="lmo-formular-input" type="radio" value="0" name="vereinsplansliderstart" <?php if ($MyCfg_array['vereinsplan_sliderstart']==0) {
            echo 'checked="checked" ';
        } ?>  ></td>
                        <td class="nobr" align="left">&nbsp;<?php echo $text[$MyAddonName][7155] . ' ' . $text[$MyAddonName][7152];;  ?></td>
                        <td class="nobr" align="right" height="22"><input class="lmo-formular-input" type="radio" value="1" name="vereinsplansliderstart" <?php if ($MyCfg_array['vereinsplan_sliderstart']==1) {
            echo 'checked="checked" ';
        } ?>  ></td>
                        <td class="nobr" align="left">&nbsp;<?php echo $text[$MyAddonName][7155] . ' ' . $text[$MyAddonName][7151];;  ?></td>
                      </tr>
                    </table>

                    <br>
                    <!-- PDF Angaben  -->
                    <table class="lmoInner" cellspacing="1" cellpadding="0" border="0" width="100%">
                      <tr>
                        <td class="nobr"  align="center" colspan="4" style="color:blue;" ><?php echo $text[$MyAddonName][7116];  ?>&nbsp;</td>
                      </tr>
                      <tr> <!-- PDF-Link  neues Fenster  -->
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanpdf" <?php if ($MyCfg_array['vereinsplan_pdf']==1) {
            echo 'checked="checked" ';
        } if ($pdf_ok==0) {
            echo ' style="color:gray"';echo ' disabled="disabled"';
        } ?>onChange="chgProps(this,this.checked)">&nbsp;&nbsp;</td>
                        <td class="nobr" align="left" <?php if ($pdf_ok==0) {
            echo ' style="color:gray"';
        } ?>><?php echo $text[$MyAddonName][7118] . ' ' . $text[$MyAddonName][7119];  ?>&nbsp;</td>
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanpdftarget" <?php if ($MyCfg_array['vereinsplan_pdftarget']==1) {
            echo 'checked="checked" ';
        } ?>>&nbsp;&nbsp;</td>
                        <td class="nobr" align="left"><?php echo $text[$MyAddonName][7144]; ?></td>
                      </tr>
                      <tr> <!-- PDF Format /  Liga-Spalte -->
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanpdfformat" <?php if ($MyCfg_array['vereinsplan_pdfformat']==1) {
            echo 'checked="checked" ';
        } ?> onChange="chgProps(this,this.checked)">&nbsp;&nbsp;</td>
                        <td class="nobr" align="left"><?php echo $text[$MyAddonName][7123]; ?></td>
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanpdfliga" <?php if ($MyCfg_array['vereinsplan_pdf_league']==1) {
            echo 'checked="checked" ';
        } ?>>&nbsp;&nbsp;</td>
                        <td class="nobr" align="left"><?php echo $text[$MyAddonName][7079] . ' ' . $text[$MyAddonName][7120] . ' ' . $text[$MyAddonName][7122]; ?></td>
                      </tr>
                      <tr> <!-- PDF SeitejeMonat / Notiz-Spalte  -->
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanpdfseitejemonat" <?php if ($MyCfg_array['vereinsplan_pdf_page_per_month']==1) {
            echo 'checked="checked" ';
        } ?>>&nbsp;&nbsp;</td>
                        <td class="nobr" align="left" ><?php echo $text[$MyAddonName][7143]; ?></td>
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanpdfnotiz" <?php if ($MyCfg_array['vereinsplan_pdf_note']==1) {
            echo 'checked="checked" ';
        } ?>>&nbsp;&nbsp;</td>
                        <td class="nobr" align="left"><?php echo $text[$MyAddonName][7079] . ' ' . $text[$MyAddonName][7047] . ' ' . $text[$MyAddonName][7122];  ?></td>
                      </tr>
                      <tr> <!-- Vereinslogo anzeigen -->
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanpdfshowlogo1" <?php if ($MyCfg_array['vereinsplan_pdfshowlogo1']==1) {
            echo 'checked="checked" ';
        } ?>onChange="chgProps(this,this.checked)">&nbsp;&nbsp;</td>
                        <td class="nobr" align="left"><?php echo '1. ' . $text[$MyAddonName][7124] . ' ' . $text[$MyAddonName][7122]; ?></td>
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanpdfshowlogo2" <?php if ($MyCfg_array['vereinsplan_pdfshowlogo2']==1) {
            echo 'checked="checked" ';
        } ?>onChange="chgProps(this,this.checked)">&nbsp;&nbsp;</td>
                        <td class="nobr" align="left"><?php echo '2. ' . $text[$MyAddonName][7124] . ' ' . $text[$MyAddonName][7122];  ?></td>
                      </tr>
                      <tr>  <!-- Vereinslogo Datei -->
                        <td class="nobr" align="right" id="vereinsplanpdflogo1txt"><?php echo '1. ' . $text[$MyAddonName][7124]; ?>&nbsp;</td>
                        <td class="nobr" align="left" height="22"><input class="lmo-formular-input"  type="text" name="vereinsplanpdflogo1" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >&nbsp;.png</td>
                        <td class="nobr" align="right" id="vereinsplanpdflogo2txt"><?php echo '2. ' . $text[$MyAddonName][7124]; ?>&nbsp;</td>
                        <td class="nobr" align="left"><input class="lmo-formular-input" type="text" name="vereinsplanpdflogo2" size="20" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >&nbsp;.png</td>
                      </tr>
                      <tr>  <!-- Vereinslogo Breite / Höhe -->
                        <td class="nobr" align="right" id="vereinsplanpdflogo1wtxt" ><img src="<?php echo $ThisImgUrl?>/breit.svg" width="32" height="32" style="vertical-align:middle">&nbsp;<?php echo $text[$MyAddonName][7110]; ?> &nbsp;</td>
                        <td class="nobr" align="left" height="22" id="vereinsplanpdflogo1htxt">
                            <input class="lmo-formular-input"  type="text" name="vereinsplanpdflogo1w" size="4" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1w'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >
                            &nbsp;&nbsp;<img src="<?php echo $ThisImgUrl?>/hoch.svg" width="32" height="32" style="vertical-align:middle">&nbsp;<?php echo $text[$MyAddonName][7111]; ?>&nbsp;
                            <input class="lmo-formular-input"  type="text" name="vereinsplanpdflogo1h" size="4" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1h'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >
                        </td>
                        <td class="nobr" align="right" id="vereinsplanpdflogo2wtxt"><?php echo $text[$MyAddonName][7110]; ?>&nbsp;</td>
                        <td class="nobr" align="left" height="22" id="vereinsplanpdflogo2htxt">
                            <input class="lmo-formular-input" type="text" name="vereinsplanpdflogo2w" size="4" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2w'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >
                            &nbsp;&nbsp;<?php echo $text[$MyAddonName][7111]; ?>&nbsp;
                            <input class="lmo-formular-input" type="text" name="vereinsplanpdflogo2h" size="4" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2h'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >
                        </td>
                      </tr>
                      <tr>  <!-- Vereinslogo x/y-Position -->
                        <td class="nobr" align="right" id="vereinsplanpdflogo1xtxt"><img src="<?php echo $ThisImgUrl?>/posx.svg" width="32" height="32" style="vertical-align:middle">&nbsp;<?php echo $text[$MyAddonName][7112]; ?>&nbsp;</td>
                        <td class="nobr" align="left" height="22" id="vereinsplanpdflogo1ytxt">
                            <input class="lmo-formular-input"  type="text" name="vereinsplanpdflogo1x" size="4" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1x'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >
                            &nbsp;&nbsp;<img src="<?php echo $ThisImgUrl?>/posy.svg" width="32" height="32" style="vertical-align:middle">&nbsp;<?php echo $text[$MyAddonName][7113]; ?>&nbsp;
                            <input class="lmo-formular-input"  type="text" name="vereinsplanpdflogo1y" size="4" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1y'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >
                        </td>
                        <td class="nobr" align="right" id="vereinsplanpdflogo2xtxt"><?php echo $text[$MyAddonName][7112]; ?>&nbsp;</td>
                        <td class="nobr" align="left" height="22" id="vereinsplanpdflogo2ytxt">
                            <input class="lmo-formular-input" type="text" name="vereinsplanpdflogo2x" size="4" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2x'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >
                            &nbsp;&nbsp;<?php echo $text[$MyAddonName][7113]; ?>&nbsp;
                            <input class="lmo-formular-input" type="text" name="vereinsplanpdflogo2y" size="4" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2y'], ENT_QUOTES, 'UTF-8'); ?>" onkeyup="chkinput(this,this.value,'0')" onblur="chkinput(this,this.value,'1')" >
                        </td>
                      </tr>
                      <tr>  <!-- Vereinslogo x/y-Position hoch/quer -->
                        <td class="nobr" align="left">
                            <input type="hidden" name="vereinsplanpdflogo1xh" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1xh'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="vereinsplanpdflogo1yh" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1yh'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="vereinsplanpdflogo1xq" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1xq'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="vereinsplanpdflogo1yq" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo1yq'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="vereinsplanpdflogo2xh" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2xh'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="vereinsplanpdflogo2yh" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2yh'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="vereinsplanpdflogo2xq" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2xq'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="vereinsplanpdflogo2yq" size="5" value="<?php echo htmlspecialchars((string)$MyCfg_array['vereinsplan_pdflogo2yq'], ENT_QUOTES, 'UTF-8'); ?>">
                        </td>
                      </tr>
                    </table>
                    <br>
                    <!-- Output Angaben  -->
                    <table class="lmoInner" cellspacing="1" cellpadding="0" border="0" width="100%">
                      <tr>
                        <td class="nobr"  align="center" colspan="4" style="color:blue;" ><?php echo $text[$MyAddonName][7042];  ?>&nbsp;</td>
                      </tr>
                      <tr>
                        <td class="nobr" align="right"><?php echo $text[$MyAddonName][7033]; ?>:&nbsp;&nbsp;</td>
                        <td class="nobr" align="left" id="vereinsplantxtoutfile1"><?php echo $MyCfgNameEdit; ?>.txt</td>
                        <td class="nobr" align="right"><?php echo $text[$MyAddonName][7118]; ?>:&nbsp;&nbsp;</td>
                        <td class="nobr" align="left" id="vereinsplantxtpdffile"><?php echo $MyCfgNameEdit; ?>.pdf.txt</td>
                      </tr>
                      <tr>
                        <td class="nobr" align="right"><?php echo $text[$MyAddonName][7034]; ?>:&nbsp;&nbsp;</td>
                        <td class="nobr" align="left" colspan="3" id="vereinsplantxtoutfile2"><?php echo $MyCfgNameEdit; ?>_res.txt</td>
                       </tr>
                      <tr> <!-- Slider Dateien erstellen  -->
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="hidden" name="vpdummy3"></td>
                        <td class="nobr" align="left" >&nbsp;</td>
                        <td class="nobr" align="right"><input class="lmo-formular-input" type="checkbox" name="vereinsplanplan_erstellen" <?php if ($MyCfg_array['vereinsplan_plan_create']==1) {
            echo 'checked="checked" ';
        } ?>>&nbsp;&nbsp;</td>
                        <td class="nobr" align="left" id="vereinsplantxtcreateplan"><?php echo $text[$MyAddonName][7044];  ?></td>
                      </tr>
                    </table>
                  </td>
                </tr>
<!--Ende Basiseinstellungen ---------------------------------->
                <tr>
                  <td class="nobr" align="center">
                    <input type="submit" class="lmo-formular-button" value="<?php echo $text[$MyAddonName][7012];  ?> >>" name="vereinsplanB1">
                    <input type="hidden" name="vereinsplanaction" value="admin">
                    <input type="hidden" name="vereinsplanform1" value="1">
                    <input type="hidden" name="vereinsplancfg_auswahl" value="<?php echo htmlspecialchars((string)$MyCfgNameEdit, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplancfg_exists" value=<?php echo $cfg_exists;?>>
                  </td>
                </tr>
              </table>
            </form>
          </td>
        </tr>
        <tr>
          <td class="lmoFooter"><?php echo $text[$MyAddonName][7200]; ?></td>
        </tr>
      </table>
<!-- Ende Formular Basiseinstellungen  -->

<?php
    }

    if ($vereinsplan_form1 && !$vereinsplan_form2 && !$vereinsplan_form3) {
        if (($_POST['vereinsplancfg_ueberschreiben'] ?? '')==1) {
            $save_file_name = $MyCfgFileExt;
        } else {
            $save_file_name .= '.cfg';
        }
        $createplan = ($_POST['vereinsplanplan_erstellen'] ?? '');
        $createpdf = ($_POST['vereinsplanpdf'] ?? '');
        $pdfform = ($_POST['vereinsplanpdfformat'] ?? '');

        ?>
<!-- Start Formular Ligendateien anzeigen -->
      <table class="lmoMiddle" cellspacing="0" cellpadding="0" border="0" width="600">
        <tr>
          <th align="center"><h1><?php echo $text[$MyAddonName][7001];  ?></h1></th>
        </tr>
        <tr>
          <td class="nobr">
            <form name="vereinsplanB2" method="POST" action="<?php echo $_SERVER['PHP_SELF'] . '?action=admin&todo=vereinsplanoptions'; ?>">
              <input type="hidden" name="vp_token" value="<?php echo htmlspecialchars(lmo_csrf_token()); ?>">
              <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                  <th colspan="2" align="center"><?php echo $text[$MyAddonName][7050]; ?></th>
                </tr>
                <?php $max = count($ligadatei); ?>
                <tr><td align="center" colspan="2" ><?php echo $max>0?$max . ' ' . $text[$MyAddonName][7051] . ' (' . $vp_dirliga . ')':$text[223];?></td></tr>
                <?php if ($max>0) {?>
<!-- Start sortierte Liga-Anzeige -->
                <tr>
                  <td align="center">
                    <script type="text/javascript" src="<?php echo URL_TO_LMO?>/js/sortable/sortabletable.js"></script>
                    <script type="text/javascript" src="<?php echo URL_TO_LMO?>/js/sortable/limSortFunctions.js"></script>

                    <table id="ligaliste" class="lmoInner" cellspacing="0" width="99%">
                      <thead>
                        <tr>
                          <th class="nobr" align="left" title="<?php echo $text[525] . ' ' . $text[529] . ' ' . $text[526]?>">
                            <noscript><a href="<?php echo $_SERVER['PHP_SELF']?>?liga_sort=liga_name&amp;liga_sort_direction=asc" title="<?php echo $text[527] . ' ' . $text[525] . ' ' . $text[529] . ' ' . $text[526]?>"><img src="<?php echo URL_TO_IMGDIR?>/upsimple.png" width="8" height="7" border="0" alt="&and;"></a> <?php echo $text[529]?> <a href="<?php echo $_SERVER['PHP_SELF']?>?liga_sort=liga_name&amp;liga_sort_direction=desc" title="<?php echo $text[528] . ' ' . $text[525] . ' ' . $text[529] . ' ' . $text[526]?>"><img src="<?php echo URL_TO_IMGDIR?>/downsimple.png" width="8" height="7" border="0" alt="&or;"></a></noscript>
                            <script type="text/javascript">document.write('<?php echo $text[529]?>');</script>
                          </th>
                          <?php if (isset($_SESSION['lmouserok']) && $_SESSION['lmouserok']>0) {?>
                          <th class="nobr" align="left" title="<?php echo $text[525] . " " . $text[531] . " " . $text[526]?>">
                            <noscript><a href="<?php echo $_SERVER['PHP_SELF']?>?liga_sort=file_name&amp;liga_sort_direction=asc" title="<?php echo $text[527] . ' ' . $text[525] . ' ' . $text[531] . ' ' . $text[526]?>"><img src="<?php echo URL_TO_IMGDIR?>/upsimple.png" width="8" height="7" border="0" alt="&and;"></a> <?php echo $text[531]?> <a href="<?php echo $_SERVER['PHP_SELF']?>?liga_sort=file_name&amp;liga_sort_direction=desc" title="<?php echo $text[528] . ' ' . $text[525] . ' ' . $text[531] . ' ' . $text[526]?>"><img src="<?php echo URL_TO_IMGDIR?>/downsimple.png" width="8" height="7" border="0" alt="&or;"></a></noscript>
                            <script type="text/javascript">document.write('<?php echo $text[531]?>');</script>
                          </th>
                          <?php } ?>
                          <th class="nobr" align="left" title="<?php echo $text[525] . " " . $text[2] . "/" . $text[370] . " " . $text[526]?>">
                            <noscript><a href="<?php echo $_SERVER['PHP_SELF']?>?liga_sort=aktueller_spieltag&amp;liga_sort_direction=asc" title="<?php echo $text[527] . ' ' . $text[525] . ' ' . $text[2] . "/" . $text[370] . ' ' . $text[526]?>"><img src="<?php echo URL_TO_IMGDIR?>/upsimple.png" width="8" height="7" border="0" alt="&and;"></a> <?php echo $text[2] . "/" . $text[370]?> <a href="<?php echo $_SERVER['PHP_SELF']?>?liga_sort=aktueller_spieltag&amp;liga_sort_direction=desc" title="<?php echo $text[528] . ' ' . $text[525] . ' ' . $text[2] . "/" . $text[370] . ' ' . $text[526]?>"><img src="<?php echo URL_TO_IMGDIR?>/downsimple.png" width="8" height="7" border="0" alt="&or;"></a></noscript>
                            <script type="text/javascript">document.write('<?php echo $text[2] . "/" . $text[370]?>');</script>
                          </th>
                          <th class="nobr" align="left" title="<?php echo $text[525] . " " . $text[530] . " " . $text[526]?>">
                            <noscript><a href="<?php echo $_SERVER['PHP_SELF']?>?liga_sort=file_date&amp;liga_sort_direction=asc" title="<?php echo $text[527] . ' ' . $text[525] . ' ' . $text[530] . ' ' . $text[526]?>"><img src="<?php echo URL_TO_IMGDIR?>/upsimple.png" width="8" height="7" border="0" alt="&and;"></a> <?php echo $text[530]?> <a href="<?php echo $_SERVER['PHP_SELF']?>?liga_sort=file_date&amp;liga_sort_direction=desc" title="<?php echo $text[528] . ' ' . $text[525] . ' ' . $text[530] . ' ' . $text[526]?>"><img src="<?php echo URL_TO_IMGDIR?>/downsimple.png" width="8" height="7" border="0" alt="&or;"></a></noscript>
                            <script type="text/javascript">document.write('<?php echo $text[530]?>');</script>
                          </th>
                        </tr>
                      </thead>
                      <tbody>
                      <?php $liga_checked = 0; $ii = 0;
            foreach($ligadatei as $liga) {
                $ii++;
                if ($ii>$max) {
                    break;
                }
                $checked = '';
                if ($ligadatei_ok[$z-1]!=-1) {
                    $checked = 'checked="checked" ';++$liga_checked;
                }
                ?>
                        <tr onMouseOver="this.className='lmoBackMarkierung';" onMouseOut="this.className=''">
                          <td class="nobr" align="left"><?php echo '<input  type="checkbox" name = "vereinsplanc' . $z . '" value = "vereinsplanc' . $z . '" ' . $checked . ' onclick="cntChkActiv(this)">' . $liga['liga_name'];?></td>
                          <?php  if (isset($_SESSION['lmouserok']) && $_SESSION['lmouserok']>0) {?>
                          <td class="nobr" align="left"><?php echo $liga['file_name']?> &nbsp;</td>
                          <?php } ?>
                          <td class="nobr" align="left"><?php echo $liga['rundenbezeichnung'] . " " . $liga['aktueller_spieltag'];?> &nbsp;</td>
                          <td class="nobr" align="left"><!--<?php echo filemtime(PATH_TO_LMO . "/" . $vp_dirliga . $subdir . $liga['file_name']); ?>--><?php echo date($defdateformat,filemtime(PATH_TO_LMO . "/" . $vp_dirliga . $subdir . $liga['file_name']))?></td>
                        </tr>
                        <?php $z++;
            }?>
                        <?php  if($liga_counter==0) {
                echo "<td colspan='4'>[" . $text[223] . "]</td>";
            }?>
                      </tbody>
                    </table>

                    <script type="text/javascript">
                      var ligaTable = new SortableTable(document.getElementById("ligaliste"),
                      <?php  if (isset($_SESSION['lmouserok']) && $_SESSION['lmouserok']>0) {
                $sortprojection = ['liga_name' => 0,'file_name' => 1,'file_date' => 3,'asc' => 0,'desc' => 1];?>
                            ["CaseInsensitiveString","CaseInsensitiveString","RoundSort", "timeStamp"]);
                      <?php } else {
                $sortprojection = ['liga_name' => 0,'file_name' => -1,'file_date' => 2,'asc' => 0,'desc' => 1];?>
                            ["CaseInsensitiveString","RoundSort", "timeStamp"]);
                      <?php } ?>
                      <?php  if (isset($_SESSION['liga_sort']) && isset($_SESSION['liga_sort_direction'])) {
                if ($sortprojection[$_SESSION['liga_sort']]>=0) {
                    echo "ligaTable.sort(" . $sortprojection[$_SESSION['liga_sort']] . "," . $sortprojection[$_SESSION['liga_sort_direction']] . ");" . chr(13);
                }
            } else {
                if ($sortprojection[$lmo_liga_sort]>=0) {
                    echo "ligaTable.sort(" . $sortprojection[$lmo_liga_sort] . "," . $sortprojection[$lmo_liga_sort_direction] . ");" . chr(13);
                }
            }
            ?>
                    </script>
                  </td>
                </tr>
<!-- Ende sortierte Liga-Anzeige -->
                <tr><td><?php echo getMessage($text[$MyAddonName][7052],true);?></td></tr>
                <tr>
                  <td align="left">
                    <script type="text/javascript">
                      document.writeln ('<input type=button value="<?php echo $text[$MyAddonName][7055]; ?>" onClick="checkAll(this)"\>');
                   document.writeln ('<input type=button value="<?php echo $text[$MyAddonName][7056]; ?>" onClick="uncheckAll(this)"\>');
                      document.writeln ('<input type=button value="<?php echo $text[$MyAddonName][7057]; ?>" onClick="switchAll(this)"\>');
                    </script>
                  </td>
                </tr>
                <?php }?>
                <?php if ($fav_liga_ok[0]>0) {?>
<!-- Start fehlende Liga-Anzeige -->
                <tr>
                  <td class="nobr">
                  <?php $ii = 0;
            echo '<br><table class="lmoInner" width="99%">';
            for ($i = 1; $i<=$anzahl_ligen; $i++) {
                if ($fav_liga_ok[$i]==-1) {
                    if ($ii==0) {
                        echo "<tr><td>" . getMessage($text[$MyAddonName][7053],true);
                        $ii = 1;
                        echo '</td></tr>';
                    }
                    echo '<tr><td class="nobr" align="left" ><span style="color:red">' . $fav_liga[$i] . '</span></td></tr>';
                }
            }
            echo '</table>';?>
                  </td>
                </tr>
<!-- Ende fehlende Liga-Anzeige -->
                <?php } ?>
                <tr>
                  <td class="nobr" align="center">
                    <input type="hidden" name="vereinsplanaction" value="admin">
                    <input type="hidden" name="vereinsplanform2" value="1">
                    <input type="hidden" name="vereinsplandateinameok" value="1">
                    <input type="hidden" name="vereinsplandateiname" value="<?php echo htmlspecialchars((string)$save_file_name, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanplanoutputname" value="<?php echo htmlspecialchars((string)$output_file, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanplan_erstellen" value="<?php echo htmlspecialchars((string)$createplan, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanconfig_array" value="<?php echo htmlspecialchars($save_config_array, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanzaehler" value="<?php echo $z; ?>">
                    <input type="hidden" name="vereinsplancfg_auswahl" value="<?php echo htmlspecialchars((string)$MyCfgNameEdit, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplancfgAktiv_auswahl" value="<?php echo htmlspecialchars((string)$MyCfgFileNameAktiv, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplancfg_exists" value=<?php echo $cfg_exists;?>>
                    <input type="hidden" name="vereinsplanligapfad" value="<?php echo htmlspecialchars((string)$ligapfad, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanvpdirliga" value=<?php echo $vp_dirliga;?>>
                    <input type="hidden" name="vereinsplanpdf" value=<?php echo $createpdf;?>>
                    <input type="hidden" name="vereinsplanpdfformat" value=<?php echo $pdfform;?>>
                    <input type="submit" class="lmo-formular-button" <?php if ($liga_checked==0) {
            echo 'disabled="disabled" style="color:gray" ';
        } ?>value="<?php echo $text[$MyAddonName][7012]; ?> >>" name="vereinsplanB2">
                  </td>
                </tr>
              </table>
            </form>
          </td>
        </tr>
        <tr>
          <td class="lmoFooter"><?php echo $text[$MyAddonName][7200]; ?></td>
        </tr>
      </table>
<!-- Ende Formular Ligendateien anzeigen -->

<?php
    }
    if (!$vereinsplan_form3 && $vereinsplan_form2) {
        $createpdf = ($_POST['vereinsplanpdf'] ?? '');
        $pdfform = ($_POST['vereinsplanpdfformat'] ?? '');
        $createplan = ($_POST['vereinsplanplan_erstellen'] ?? '');
        $vp_dirliga = ($_POST['vereinsplanvpdirliga'] ?? '');
        ?>
<!-- Start Formular Mannschaftsauswahl  -->
       <table class="lmoMiddle" cellspacing="0" cellpadding="0" border="0" width="600">
         <tr>
           <th align="center"><h1><?php echo $text[$MyAddonName][7001]; ?> </h1></th>
         </tr>
         <tr>
           <td class="nobr">
             <form name="vereinsplanB3" method="POST" action="<?php echo $_SERVER['PHP_SELF'] . '?action=admin&todo=vereinsplanoptions'; ?>">
              <input type="hidden" name="vp_token" value="<?php echo htmlspecialchars(lmo_csrf_token()); ?>">
               <table class="lmoInner" cellspacing="0" cellpadding="0" border="0" width="100%">
                 <tr>
                   <th colspan="2" align="center"><?php echo $text[$MyAddonName][7060]; ?></h1></th>
                 </tr>
<!-- Start Team-Anzeige -->
                 <tr>
                   <td class="nobr">
                     <?php

        $ges_teams = 0;$teams_checked = 0;$liga_is_checked = [];

        // Neue Konfiguration: Mannschaften, die dem Vereinsnamen entsprechen, werden vorgewählt
        $vp_vereinlang = '';$vp_vereinkurz = '';$vp_vorwahl = false;$vp_treffer = [];
        foreach ($config_array as $vp_zeile) {
            if (strpos($vp_zeile, 'vereinsplan_clubname_long=') === 0) {
                $vp_vereinlang = substr($vp_zeile, strlen('vereinsplan_clubname_long='));
            }
            if (strpos($vp_zeile, 'vereinsplan_clubname_short=') === 0) {
                $vp_vereinkurz = substr($vp_zeile, strlen('vereinsplan_clubname_short='));
            }
            if ($vp_zeile === 'vereinsplan_cfg_overwrite=0') {
                $vp_vorwahl = true;
            }
        }
        if ($vp_vorwahl) {
            for ($i = 1; $i<=count($vereinsplanausgewaehlte_ligen) ;$i++ ) {
                $liga_vw = new liga();
                if ($liga_vw->loadFile(PATH_TO_LMO . '/' . $vp_dirliga . $ligenfile[$vereinsplanausgewaehlte_ligen[$i]]) == true) {
                    $nr_vw = 0;
                    foreach ($liga_vw->teams as $team_vw) {
                        $nr_vw++;
                        if (vp_team_ist_verein($team_vw->name, $team_vw->kurz, $vp_vereinlang, $vp_vereinkurz)) {
                            $vp_treffer[$i][$nr_vw] = true;
                        }
                    }
                }
            }
            if ($vp_treffer === []) {
                $vp_vorwahl = false; // kein Treffer: bisherige Auswahl beibehalten
            }
        }
        for ($i = 1; $i<=count($vereinsplanausgewaehlte_ligen) ;$i++ ) {
            $liga1 = new liga(); $liga_is_checked[$i] = 0;
            if ($liga1->loadFile(PATH_TO_LMO . '/' . $vp_dirliga . $ligenfile[$vereinsplanausgewaehlte_ligen[$i]]) == true) { // Ligenfile vorhanden?
                ?>

                     <table class=lmoInner cellspacing="0" cellpadding="0" border="0" width="100%">
                       <tr>
                         <td class="nobr"  colspan="3" align="center"><h1><?php echo $ligennamen[$vereinsplanausgewaehlte_ligen[$i]]; ?></h1></td>
                       </tr>

                     <?php
                $ii = 0; $spalte = 0; $max = count($liga1->teams);
                foreach ($liga1->teams as $mannschaft) {
                    $ii++;
                    if ($ii>$max) {
                        break;
                    }
                    $spalte++;
                    if ($spalte > 3) {
                        $spalte = 1;
                    }
                    $ges_teams++;
                    //bestimmen, ob Liga-Team in cfg-Datei definiert ist
                    $fav_prev = -1;
                    if ($ligadatei_ok[$vereinsplanausgewaehlte_ligen[$i]-1]!=-1) {
                        for ($ft = 1;$ft<=count($fav_team[$ligadatei_ok[$vereinsplanausgewaehlte_ligen[$i]-1]]);$ft++) {
                            if ($ii==$fav_team[$ligadatei_ok[$vereinsplanausgewaehlte_ligen[$i]-1]][$ft]) {
                                $fav_prev = $ii;
                            }
                        }
                    }
                    $liga_checked = 0;
                    $fav_checked = ''; $fav_highlight = '';
                    if ($vp_vorwahl) {
                        $fav_prev = isset($vp_treffer[$i][$ii]) ? $ii : -1;
                    }
                    if ($ii==$fav_prev) {
                        $fav_checked = ' checked="checked" ';
                        $fav_highlight = ' style="font-weight:bold;" ';
                        ++$teams_checked;++$liga_is_checked[$i];
                    }
                    if ($ii==$ligenfavorit[$vereinsplanausgewaehlte_ligen[$i]]) {
                        $fav_highlight = ' style="color:blue;" ';
                    }
                    if ($spalte==1) {
                        echo '<tr>' . chr(13) . '<td class="nobr" align="left"' . $fav_highlight . '>';
                    }
                    if ($spalte==2) {
                        echo '<td class="nobr" align="left"' . $fav_highlight . '>';
                    }
                    if ($spalte==3) {
                        echo '<td class="nobr" align="left"' . $fav_highlight . '>';
                    }
                    echo '<input type="checkbox" ' . $fav_checked . ' name="vereinsplant' . $ges_teams . '" value="' . $ligenfile[$vereinsplanausgewaehlte_ligen[$i]] . '[' . $ii . ']"' . ' onclick="cntChkActiv(this)">' . $mannschaft->name;
                    if ($spalte==1) {
                        echo '</td>' . chr(13);
                    }
                    if ($spalte==2) {
                        echo '</td>' . chr(13);
                    }
                    if ($spalte==3) {
                        echo '</td>' . chr(13) . "</tr>" . chr(13);
                    }
                }
                if ($spalte <3) {
                    echo"</tr>";
                }
                ?>
                     </table>
                     <?php
            } else {
                echo "[" . PATH_TO_LMO . '/' . $vp_dirliga . $ligenfile[$vereinsplanausgewaehlte_ligen[$i]] . "] " . $text[$MyAddonName][7054] . "<br>";
            }
        }

        // Ligen ohne gewählte Mannschaft werden beim Speichern weggelassen; es genügt eine gewählte Mannschaft
        ?>
                     </td>
                   </tr>
<!-- Ende Team-Anzeige -->
                   <tr>
                    <td align="left">
                      <script type="text/javascript">
                        document.writeln ('<input type=button value="<?php echo $text[$MyAddonName][7055]; ?>" onClick="checkAll(this)"\>');
                        document.writeln ('<input type=button value="<?php echo $text[$MyAddonName][7056]; ?>" onClick="uncheckAll(this)"\>');
                 document.writeln ('<input type=button value="<?php echo $text[$MyAddonName][7057]; ?>" onClick="switchAll(this)"\>');
               </script>
                    </td>
                  </tr>
              </table>
              <table class=lmoInner cellspacing="0" cellpadding="0" border="0" width="100%">
                <tr>
                  <td class="nobr" align="center"><?php echo $text[$MyAddonName][7071] . ' ' . $text[$MyAddonName][7014];?>&nbsp;<input class="lmo-formular-input" type="checkbox" name="vereinsplansetactivecfg"></td>
                </tr>
                <tr>
                  <td align="center">
                    <input type="hidden" name="vereinsplanaction" value="admin">
                    <input type="hidden" name="vereinsplanform3" value="1">
                    <?php foreach ((array)$vereinsplanausgewaehlte_ligen as $vp_liga_nr) { ?>
                    <input type="hidden" name="vereinsplanausgewaehlte_ligen[]" value="<?php echo (int)$vp_liga_nr; ?>">
<?php } ?>
                    <input type="hidden" name="vereinsplanzaehler" value="<?php echo $ges_teams; ?>">
                    <input type="hidden" name="vereinsplandateiname" value="<?php echo htmlspecialchars((string)$save_file_name, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplancfgAktiv" value="<?php echo htmlspecialchars((string)$MyCfgNameEdit, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanplanoutputname" value="<?php echo htmlspecialchars((string)$output_file, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanplan_erstellen" value="<?php echo htmlspecialchars((string)$createplan, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanconfig_array" value="<?php echo htmlspecialchars($save_config_array, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanvpdirliga" value="<?php echo htmlspecialchars((string)$vp_dirliga, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanpdf" value="<?php echo htmlspecialchars((string)$createpdf, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="vereinsplanpdfformat" value="<?php echo htmlspecialchars((string)$pdfform, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="submit" class="lmo-formular-button" <?php if ($teams_checked==0) {
            echo 'disabled="disabled" style="color:gray" ';
        } ?>value="<?php echo $text[$MyAddonName][7061]; ?> >>" name="vereinsplanB3"></p>
                  </td>
                </tr>
              </table>

            </form>
          </td>
        </tr>
        <tr>
          <td class="lmoFooter"><?php echo $text[$MyAddonName][7200]; ?></td>
        </tr>
      </table>
<!-- Start Formular Mannschaftsauswahl  -->

<?php
    }
}
?>

<?php

function cmp ($a1, $a2) {
    $sort = (isset($_SESSION['liga_sort']) && isset($a1[$_SESSION['liga_sort']]) && isset($a1[$_SESSION['liga_sort']]))?$_SESSION['liga_sort']:'liga_name';
    if (is_numeric($a1[$sort]) && is_numeric($a2[$sort])) {  //Numerischer Vergleich
        if ($a2[$sort]==$a1[$sort]) {
            return 0;
        }
        return ($a1[$sort]>$a2[$sort]) ? 1 : -1;
    } else { //Stringvergleich
        $a1[$sort] = strtr($a1[$sort],"¥µÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏÐÑÒÓÔÕÖØÙÚÛÜÝßàáâãäåæçèéêëìíîïðñòóôõöøùúûüýÿ","YuAAAAAAACEEEEIIIIDNOOOOOOUUUUYsaaaaaaaceeeeiiiionoooooouuuuyy");
        $a2[$sort] = strtr($a2[$sort],"¥µÀÁÂÃÄÅÆÇÈÉÊËÌÍÎÏÐÑÒÓÔÕÖØÙÚÛÜÝßàáâãäåæçèéêëìíîïðñòóôõöøùúûüýÿ","YuAAAAAAACEEEEIIIIDNOOOOOOUUUUYsaaaaaaaceeeeiiiionoooooouuuuyy");
        return  strnatcasecmp($a1[$sort],$a2[$sort]);
    }
}

?>

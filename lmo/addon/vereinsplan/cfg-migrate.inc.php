<?php
/**
 * Umbenennung der Schlüssel in config/vereinsplan/*.cfg (bis Version 1.4.x teilweise deutsche Namen, ab 1.5.0 englisch).
 * Alte Schlüssel werden beim Laden einer Konfiguration erkannt, die .cfg-Datei wird einmalig umgeschrieben.
 * Ist die Datei nicht beschreibbar, wird sie nur im Speicher umgestellt (siehe vp_cfg_migrate_array).
 *
 * Renaming of the keys in config/vereinsplan/*.cfg (partly German names up to version 1.4.x, English from 1.5.0).
 * Old keys are detected when a configuration is loaded and the .cfg file is rewritten once.
 */

/**
 * Alter Schlüssel (ohne Präfix "vereinsplan_") => neuer Schlüssel (ohne Präfix).
 */
function vp_cfg_key_map()
{
    return array(
        'vereinsnamelang' => 'clubname_long',
        'vereinsnamekurz' => 'clubname_short',
        'vereinshalle' => 'club_venue',
        'template_erg' => 'template_result',
        'datumsformat' => 'dateformat',
        'datumshow' => 'dateshow',
        'uhrzeitformat' => 'timeformat',
        'tordummy' => 'goal_placeholder',
        'teamhplink' => 'team_homepage_link',
        'teamhptarget' => 'team_homepage_target',
        'teamhpsymbol' => 'team_homepage_symbol',
        'teamplan' => 'team_schedule',
        'teamplantarget' => 'team_schedule_target',
        'notiz' => 'note',
        'notizsymbol' => 'note_symbol',
        'notizkopftext' => 'note_header_text',
        'cfg_ueberschreiben' => 'cfg_overwrite',
        'planoutputname' => 'plan_output_name',
        'plan_erstellen' => 'plan_create',
        'slidemodus' => 'slidemode',
        'ligapfad' => 'league_path',
        'ligaicon' => 'league_icon',
        'ligasymbol' => 'league_symbol',
        'ligakopftext' => 'league_header_text',
        'ligalink' => 'league_link',
        'ligatarget' => 'league_target',
        'bericht' => 'report',
        'berichttarget' => 'report_target',
        'berichtsymbol' => 'report_symbol',
        'berichtkopftext' => 'report_header_text',
        'pdfliga' => 'pdf_league',
        'pdfnotiz' => 'pdf_note',
        'cfg_anwender' => 'cfg_user',
        'cfg_gespeichert' => 'cfg_saved',
        'pdfseitejemonat' => 'pdf_page_per_month'
    );
}

/**
 * Stellt ein eingelesenes Konfigurations-Array auf die neuen Schlüssel um.
 * Ist ein neuer Schlüssel schon vorhanden, gilt er, der alte Eintrag wird verworfen.
 *
 * @param array $cfg Konfiguration (Schlüssel mit Präfix "vereinsplan_")
 * @return array
 */
function vp_cfg_migrate_array(array $cfg)
{
    $result = array();
    foreach ($cfg as $key => $value) {
        $short = (is_string($key) && strpos($key, 'vereinsplan_') === 0) ? substr($key, 12) : null;
        $map = vp_cfg_key_map();
        if ($short !== null && isset($map[$short])) {
            $newKey = 'vereinsplan_' . $map[$short];
            if (array_key_exists($newKey, $cfg)) {
                continue;
            }
            $result[$newKey] = $value;
        } else {
            $result[$key] = $value;
        }
    }
    return $result;
}

/**
 * Schreibt eine .cfg-Datei mit alten Schlüsseln einmalig auf die neuen Namen um.
 * Fehlt die Datei oder ist sie nicht beschreibbar, geschieht nichts.
 *
 * @param string $file Pfad der .cfg-Datei
 * @return bool true, wenn die Datei umgeschrieben wurde
 */
function vp_cfg_migrate_file($file)
{
    if (!is_file($file) || !is_readable($file)) {
        return false;
    }
    $content = file_get_contents($file);
    if ($content === false) {
        return false;
    }
    $changed = false;
    foreach (vp_cfg_key_map() as $old => $new) {
        $oldKey = 'vereinsplan_' . $old;
        $newKey = 'vereinsplan_' . $new;
        if (preg_match('/^' . preg_quote($oldKey, '/') . '=/m', $content) !== 1) {
            continue;
        }
        if (preg_match('/^' . preg_quote($newKey, '/') . '=/m', $content) === 1) {
            // neuer Schlüssel ist schon da: alte Zeile entfernen
            $content = preg_replace('/^' . preg_quote($oldKey, '/') . '=[^\r\n]*(\r\n|\n|\r)?/m', '', $content);
        } else {
            $content = preg_replace('/^' . preg_quote($oldKey, '/') . '=/m', $newKey . '=', $content);
        }
        $changed = true;
    }
    if (!$changed || $content === null || !is_writable($file)) {
        return false;
    }
    return @file_put_contents($file, $content, LOCK_EX) !== false;
}

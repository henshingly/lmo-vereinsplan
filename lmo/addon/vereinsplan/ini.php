<?php
/** Liga Manager Online 4.0.2
  *
  * https://github.com/liga-manager-online/lmo_core/
  *
  * Dieses Programm ist freie Software. Sie können es unter den Bedingungen
  * der GNU General Public License, wie von der Free Software Foundation
  * veröffentlicht, weitergeben und/oder modifizieren, entweder gemäß Version 2
  * der Lizenz oder (nach Ihrer Option) jeder späteren Version.
  *
  * Die Veröffentlichung dieses Programms erfolgt in der Hoffnung,
  * daß es Ihnen von Nutzen sein wird, aber OHNE IRGENDEINE GARANTIE,
  * sogar ohne die implizite Garantie der MARKTREIFE oder der
  * VERWENDBARKEIT FÜR EINEN BESTIMMTEN ZWECK. Details finden Sie in
  * der GNU General Public License.
  *
  * Sie sollten ein Exemplar der GNU General Public License zusammen mit
  * diesem Programm erhalten haben. Falls nicht, schreiben Sie an die
  * Free Software Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA 02110, USA.
  *
  *
  * $Id: ini.php $
  *
  * @author
  * @package vereinsplan
  * @version 1.5.0
  *
   */
if (!defined('VEREINSPLAN_VERSIONSNUMMER')) {
    define('VEREINSPLAN_VERSIONSNUMMER','1.5.0');
}

if (!defined('VEREINSPLAN_VERSION')) {
    define('VEREINSPLAN_VERSION','[<acronym title="Vereinsplan ' . VEREINSPLAN_VERSIONSNUMMER . ' &copy; LMO-Group">&copy;</acronym>]');
}
require_once(PATH_TO_ADDONDIR . "/classlib/ini.php");
require_once(__DIR__ . '/cfg-migrate.inc.php');

if (!defined('VEREINSPLAN_VERSION')) {
    define('VEREINSPLAN_VERSION',"VEREINSPLAN Version " . VEREINSPLAN_VERSION . " Addon for LMO 4<BR>Copyright &#169; 2005 <a href=\"http://www.liga-manager-online.de/\">LMO-Group</a>");
}

if (!function_exists('vp_league_logo_name')) {
    /** Liganame ohne Saison als Suchname für das Liga-Logo (img/liga). Die Dateisuche übernimmt der LMO
      * (HTML_icon): Original, ä->ae ö->oe ü->ue ß->ss, ohne Sonderzeichen, ohne Umlaute.
      * "1. Fussball Bundesliga 2026/27" => "1. Fussball Bundesliga" => 1FussballBundesliga.svg */
    function vp_league_logo_name($ligaName)
    {
        if (!preg_match('//u', $ligaName)) { /* Ligadatei im Format ISO-8859-1 */
            $ligaName = mb_convert_encoding($ligaName, 'UTF-8', 'ISO-8859-1');
        }
        $ligaName = html_entity_decode($ligaName, ENT_QUOTES, 'UTF-8');
        $name = preg_replace('/\b\d{4}\s*[\/\-]\s*\d{2,4}\b|\b\d{2}\s*[\/\-]\s*\d{2}\b|\b(19|20)\d{2}\b/', '', $ligaName);
        return trim(preg_replace('/\s+/', ' ', $name), " \t-_/");
    }
}

if (!function_exists('vp_template_alias')) {
    /** Ersetzt Namen entfernter Templates (bis Version 1.4) durch das passende aktuelle Template.
      * $art: 'plan' für Spielplan-Templates, 'erg' für Ergebnis-Templates */
    function vp_template_alias($name, $art = 'plan')
    {
        $name = (string)$name;
        $alt = array(
            'plan' => array(
                'vereinsplan-v112' => 'vereinsplan',
                'vereinsplan-xhtml1-strict' => 'vereinsplan',
                'vereinsplan-xhtml1-trans' => 'vereinsplan',
                'vereinsplan-xhtml1-strict-full' => 'vereinsplan-full'
            ),
            'erg' => array(
                'vereinsplan-v112' => 'vereinsplan'
            )
        );
        $key = strtolower($name);
        if (isset($alt[$art][$key])) {
            return $alt[$art][$key];
        }
        return $name;
    }
}
?>
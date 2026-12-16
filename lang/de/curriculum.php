<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package     mod_curriculum
 * @category    string
 * @copyright   2026 michaelpollak <moodle@michaelpollak.org>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Curriculum';
$string['modulename'] = 'Curriculum';
$string['modulenameplural'] = 'Curricula';
$string['curriculumname'] = 'Curriculum';
$string['curriculumname_help'] = 'Bezeichnung der Curricula in Moodle.';
$string['currviews'] = 'Ansichten'; // Ansichten.
$string['currviews_areas'] = 'Bereiche'; // Bereiche.
$string['currviews_objectives'] = 'Bausteine'; //  Bausteine.
$string['logviews'] = 'Logbücher';
$string['kanviews'] = 'Pinnwände'; // Statt Kanbans
$string['currselect'] = 'Ansicht wählen';

$string['pluginadministration'] = 'Administration';
$string['serveroffline'] = 'Der Server scheint offline zu sein oder die Konfiguration ist fehlerhaft.';

// Admin settings.
$string['clientid'] = 'client_id';
$string['clientid_text'] = 'Die SSO client ID hier.';
$string['clientsecret'] = 'client_secret';
$string['clientsecret_text'] = 'Das SSO client secret hier.';
$string['clientssl'] = 'Nutze SSL';
$string['clientssl_text'] = 'Nutze SSL Verschlüsselung zum Curriculum Server.';
$string['serverurl'] = 'Serverurl';
$string['serverurl_text'] = 'Die Server URL des Curriculum Servers.';
$string['servertimeout'] = 'Servertimeout';
$string['servertimeout_text'] = 'Timeout für langsame Server anpassen.';
$string['commonname'] = 'Common Name';
$string['commonname_text'] = 'Leer lassen, zum Test kann hier jeder common name eingetragen werden.';
$string['gettoken'] = 'Aktiviere get_token';
$string['gettoken_text'] = 'Nutze das get_token Feature für SSO.';

// Modform.
$string['logbook'] = 'Logbuch';
$string['kanban'] = 'Pinnwand'; // statt Kanban
$string['curricula'] = 'Curricula';

$string['linkcurriculum'] = 'Öffne Curriculum {$a} in neuem Tab.';
$string['linklogbook'] = 'Öffne {$a} in einem neuen Tab.';
$string['linkkanban'] = 'Öffne {$a} in einem neuen Tab.';

$string['curriculum:addinstance'] = 'Neue Instanz hinzufügen';
$string['exactlyone'] = 'Hinweis: Die Auswahl eines Curriculums erzwingt ein Neuladen der Seite.';

$string['links'] = 'Kompetenzerwerb';
$string['triggeractivity'] = 'abzuschließende Moodle-Aktivität';
$string['triggerobjectives'] = 'verknüpfte Bausteine der Curricula';
$string['triggeractivity_help'] = 'Wählen Sie eine Moodleaktivität die einen Kompetenzerwerb auslöst.';

$string['threshold'] = 'Grenzwert Grün'; 
$string['threshold_help'] = 'Legt fest, welche Mindestbewertung (Angabe in Prozent) in den ausgewählten Moodle-Aktivitäten erreicht werden muss, damit die Fremdeinschätzung des verknüpften Bausteins im Curriculum automatisch auf die Stufe "Grün" gesetzt wird (Standardwert: 80). Bei Aktivitäten ohne Bewertung (nur Aktivitätsabschluss) hat dieser Grenzwert keine Wirkung.';
$string['thresholdyellow'] = 'Grenzwert Gelb'; 
$string['thresholdyellow_help'] = 'Legt fest, welche Mindestbewertung (Angabe in Prozent) in den ausgewählten Moodle-Aktivitäten erreicht werden muss, damit die Fremdeinschätzung des verknüpften Bausteins im Curriculum automatisch auf die Stufe "Gelb" gesetzt wird (Standardwert: 50). Bei Aktivitäten ohne Bewertung (nur Aktivitätsabschluss) hat dieser Grenzwert keine Wirkung.';
$string['error_threshold_range'] = 'Grenzwerte dürfen nur zwischen 0 und 100 Prozent liegen.';
$string['thresholdinfo'] = 'Verändern der Grenzwerte hat keinen Einfluss auf frühere Bewertungen.'; 

// Exceptions.
$string['pleaselogin'] = 'Sie müssen in Moodle angemeldet sein.';
$string['askadmin'] = 'Dieses Feature wurde vom Admin deaktiviert.';
$string['notoken'] = 'Es gibt noch keinen Token für diese*n Nutzer*in.';


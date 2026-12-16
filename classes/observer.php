<?php
namespace mod_curriculum;

defined('MOODLE_INTERNAL') || die();

class observer {
    // Bei jedem Quiz Submit übergeben wir die Infos an Curriculum.
    public static function quizsubmit(\mod_quiz\event\attempt_submitted $event)
    {
        global $DB;
        global $CFG;
        global $USER;

        $event_data = $event->get_data();

        $courseid = $event_data["courseid"];

        // Schauen ob das überhaupt getracked wird. Gibt es ein Curriculum im Kurs?
        $cms = get_coursemodules_in_course('curriculum', $courseid);
        if (empty($cms)) {
            return;
        }

        // Auslesen der Grading Daten.
        $attemptid = $event_data['objectid'];
        $quizid    = $event_data['other']['quizid'];
        $courseid  = $event_data['courseid'];

        // Nicht userid sondern username als common name senden.
        $common_name = $DB->get_field('user', 'username', array( 'id' => $event_data["relateduserid"]) );
        if (!empty($CFG->mod_curriculum_commonname)) {
            $common_name = $CFG->mod_curriculum_commonname;
        }
        
        // Wir müssen das neu berechnen weil die Note nicht übergeben werden kann. Hier wird der aktuelle Versuch berechnet, nicht zB "bester versuch".
        /*
        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid], '*', MUST_EXIST);
        $quiz = $DB->get_record('quiz', ['id' => $quizid], '*', MUST_EXIST);
        // $grade = quiz_rescale_grade($punkte, $quiz, false);
        $grade = ($attempt->sumgrades / $quiz->sumgrades) * 100;
        $grade = intval($grade); // Prozentwert.
        */

        // Versuch aktuell gültige Note zu erhalten, nicht von diesem Versuch.
        $grade_item = \grade_item::fetch([
            'itemtype' => 'mod',
            'itemmodule' => 'quiz',
            'iteminstance' => $quizid,
        ]);

        $grade = $grade_item->get_grade($event_data["relateduserid"]);
        $prozent = ($grade->finalgrade / $grade_item->grademax) * 100;
        $grade = intval($prozent);

        // Kommt die Aktivität in einer Kompetenzverknüpfung vor?
        $currentactivity = $event->contextinstanceid; // cmid der gegradeten Aktivität, schauen ob es in der liste der triggeractivities steht. daztugehörige triggerobjective rausfiltern.

        foreach ($cms as $cm) {
            $moduleinstance = $DB->get_record( 'curriculum', ['id' => $cm->instance], '*', MUST_EXIST );
            $triggeractivities = json_decode($moduleinstance->curriculum_triggeractivity, true);
            
            $index = array_search($currentactivity, $triggeractivities, true);
            // Wir wissen, dass es eine Verknüpfung gibt und welche objectives verknüpft sind.
            
            if ($index !== false) {

                if (!isset($moduleinstance->threshold)) {
                    $moduleinstance->threshold = 80;
                }
            
                if (!isset($moduleinstance->thresholdyellow)) {
                    $moduleinstance->thresholdyellow = 50;
                }

                $linked = $moduleinstance->curriculum_triggerobjectives;
                $linked = json_decode($linked);

                $melden = array();

                foreach ($triggeractivities as $key => $act) {
                    if ($act == $currentactivity) {
                        foreach ($linked[$key] as $value) {
                            if ($value !== "0") {
                                $melden[] = $value;
                            }
                        }
                    }
                }

                // Wir haben eine Array mit allen Objectives die in diesem Kurs mit diesem Trigger verbunden sind.
                // Wir senden das gesammelt pro Instanz an Curriculum weil tresholds eingehalten werden müssen.
                // Wenn Grade den threshold erreicht hat dann schicke grün, Ampeldaten sind Chars, XX, Selbst, Fremd 0 grau, 1 grün, 2 gelb, 3 rot
                $bewert = "XX";
                if ($grade >= $moduleinstance->threshold) {
                    $bewert = "X1";
                } else if ($grade >= $moduleinstance->thresholdyellow) {
                    $bewert = "X2";
                } else {
                    $bewert = "X3";
                }

                require_once __DIR__ . '/../lib.php';

                $bausteine = json_encode($melden);
                $postfields = [
                    "user_common_name" => '["'.$common_name.'"]',
                    "owner_common_name" => "$common_name",
                    "referenceable_id" => $bausteine,
                    "status" => $bewert
                ];

                $response = sendPostRequest(curriculum_get_token(), 'achievements', $postfields);        
            }
        }
    }	


    // Bei jedem H5P Event das von den Lernenden abgeschlossen wird. TESTING!
    public static function h5psubmit(\mod_h5pactivity\event\attempt_submitted $event)
    {

        global $DB;
        global $CFG;
        global $USER;

        $event_data = $event->get_data();
        $courseid = $event_data["courseid"];
        

        // Schauen ob das überhaupt getracked wird. Gibt es ein Curriculum im Kurs?
        $cms = get_coursemodules_in_course('curriculum', $courseid);
        if (empty($cms)) {
            return;
        }

        // Auslesen der Grading Daten.
        $attemptid = $event_data['objectid'];
        $quizid    = $event_data['other']['quizid'];
        $courseid  = $event_data['courseid'];
        $cmid = $event_data->contextinstanceid;

        // Nicht userid sondern username als common name senden.
        $common_name = $DB->get_field('user', 'username', array( 'id' => $event_data["relateduserid"]) );
        if (!empty($CFG->mod_curriculum_commonname)) {
            $common_name = $CFG->mod_curriculum_commonname;
        }

        // Aktuellen Versuch laden
        $attempt = $DB->get_record('h5pactivity_attempts', ['id' => $attemptid], '*', MUST_EXIST);

        // Prozent berechnen
        $prozent = ($attempt->score / $attempt->maxscore) * 100;
        $grade = intval($prozent);

        // Kommt die Aktivität in einer Kompetenzverknüpfung vor?
        $currentactivity = $event->contextinstanceid; // cmid der gegradeten Aktivität, schauen ob es in der liste der triggeractivities steht. daztugehörige triggerobjective rausfiltern.

        foreach ($cms as $cm) {

            $moduleinstance = $DB->get_record('curriculum', ['id' => $cm->instance], '*', MUST_EXIST);
            $triggeractivities = json_decode($moduleinstance->curriculum_triggeractivity, true);

            $index = array_search($currentactivity, $triggeractivities, true);
            if ($index === false) {
                continue;
            }

            // Thresholds
            $threshold = $moduleinstance->threshold ?? 80;
            $thresholdyellow = $moduleinstance->thresholdyellow ?? 50;

            $linked = json_decode($moduleinstance->curriculum_triggerobjectives);
            $melden = array_filter($linked[$index], fn($v) => $v !== "0");

            // Wir haben eine Array mit allen Objectives die in diesem Kurs mit diesem Trigger verbunden sind.
            // Wir senden das gesammelt pro Instanz an Curriculum weil tresholds eingehalten werden müssen.
            // Wenn Grade den threshold erreicht hat dann schicke grün, Ampeldaten sind Chars, XX, Selbst, Fremd 0 grau, 1 grün, 2 gelb, 3 rot

            $bewert = "XX";
            if ($grade >= $threshold) {
                $bewert = "X1";
            } else if ($grade >= $thresholdyellow) {
                $bewert = "X2";
            } else {
                $bewert = "X3";
            }


            require_once __DIR__ . '/../lib.php';

            $postfields = [
                "user_common_name" => '["'.$common_name.'"]',
                "owner_common_name" => $common_name,
                "referenceable_id" => json_encode($melden),
                "status" => $bewert
            ];

            $response = sendPostRequest(curriculum_get_token(), 'achievements', $postfields);
        }

    }



    // Bei jeder Beurteilung übergeben wir die Infos an Curriculum.
	public static function graded(\mod_assign\event\submission_graded $event)
    {
        global $DB;
        global $CFG;
        global $USER;

        $event_data = $event->get_data();

        $courseid = $event_data["courseid"];

        // Schauen ob das überhaupt getracked wird. Gibt es ein Curriculum im Kurs?
        $cms = get_coursemodules_in_course('curriculum', $courseid);
        if (empty($cms)) {
            return;
        }

        // Nicht userid sondern username als common name senden.
        $common_name = $DB->get_field('user', 'username', array( 'id' => $event_data["relateduserid"]) );
        if (!empty($CFG->mod_curriculum_commonname)) {
            $common_name = $CFG->mod_curriculum_commonname;
        }

        // Auslesen der Grading Daten.
        $gradetabelle = $event->get_record_snapshot("assign_grades", $event_data["objectid"]);
        $grade = intval($gradetabelle->grade); // ursprünglich float.

        if ($grade === null) {
            return;
        }

        // Kommt die Aktivität in einer Kompetenzverknüpfung vor?
        $currentactivity = $event->contextinstanceid; // cmid der gegradeten Aktivität, schauen ob es in der liste der triggeractivities steht. daztugehörige triggerobjective rausfiltern.

        foreach ($cms as $cm) {
            $moduleinstance = $DB->get_record( 'curriculum', ['id' => $cm->instance], '*', MUST_EXIST );
            $triggeractivities = json_decode($moduleinstance->curriculum_triggeractivity, true);
            
            $index = array_search($currentactivity, $triggeractivities, true);
            // Wir wissen, dass es eine Verknüpfung gibt und welche objectives verknüpft sind.
            
            if ($index !== false) {

                $linked = $moduleinstance->curriculum_triggerobjectives;
                $linked = json_decode($linked);

                $melden = array();

                foreach ($triggeractivities as $key => $act) {
                    if ($act == $currentactivity) {
                        foreach ($linked[$key] as $value) {
                            if ($value !== "0") {
                                $melden[] = $value;
                            }
                        }
                    }
                }

                // Wir haben eine Array mit allen Objectives die in diesem Kurs mit diesem Trigger verbunden sind.
                // Wir senden das gesammelt pro Instanz an Curriculum weil tresholds eingehalten werden müssen.
                // Wenn Grade den threshold erreicht hat dann schicke grün, Ampeldaten sind Chars, XX, Selbst, Fremd 0 grau, 1 grün, 2 gelb, 3 rot
                $bewert = "XX";
                if ($grade >= $moduleinstance->threshold) {
                    $bewert = "X1";
                } else if ($grade >= $moduleinstance->thresholdyellow) {
                    $bewert = "X2";
                } else {
                    $bewert = "X3";
                }

                require_once __DIR__ . '/../lib.php';

                $bausteine = json_encode($melden);
                $postfields = [
                    "user_common_name" => '["'.$common_name.'"]',
                    "owner_common_name" => "$common_name",
                    "referenceable_id" => $bausteine,
                    "status" => $bewert
                ];

                $response = sendPostRequest(curriculum_get_token(), 'achievements', $postfields);        
            }
        }
    }	
    
    // Bei jeder Einschreibung schalten wir Curricula UND Pinnwände in Curriculum frei.
	public static function enrolled(\core\event\user_enrolment_created $event)
    {

		global $DB;
        global $SITE;
        $event_data = $event->get_data();
        
        // Auslesen welche Curricula in diesem Kurs genutzt werden.
        $cms = get_coursemodules_in_course('curriculum', $event_data["courseid"]);

        $cms2 = get_coursemodules_in_course('curriculumpinnwand', $event_data["courseid"]); // TODO: Testing.
        $cms = array_merge($cms, $cms2);

        if (empty($cms)) {
            return; // Keines, also fertig.
        }
        $cm = reset($cms);
		$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);

		$curriculaimkurs = $DB->get_records_menu('curriculum', array('course' => $cm->course), '', 'id, curriculum_elements');
        $curriculaimkurs = array_values($curriculaimkurs);
        $curriculaimkurs = array_unique($curriculaimkurs); // Doppelte verwerfen.

        $kanbansimkurs = $DB->get_records_menu('curriculumpinnwand', array('course' => $cm->course), '', 'id, kanban_elements');  
        $kanbansimkurs = array_values($kanbansimkurs);
        $kanbansimkurs = array_map(function($value) { return trim($value, '"'); }, $kanbansimkurs); // In DB als Strings mit "" gespeichert, "" weg.
        $kanbansimkurs = array_unique($kanbansimkurs); // Doppelte verwerfen.

		require_once __DIR__ . '/../lib.php';

        // Suche alle eingetragenen User, egal welche Rolle.
        $courseid = $event->courseid;
        $enrolled = get_enrolled_users( \context_course::instance($courseid), '', 0, 'u.id, u.username' );

        $common_names = array();
        foreach ($enrolled as $user) {
            $common_names[] = $user->username;
        }

        // Extrahiere SN-80102 aus dieser url https://lms-dev.schulcampus-rlp.de/SN-80102/mod/curriculum/view.php?id=241
        $nurpfad = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $alleteile = explode('/', trim($nurpfad, '/'));
        
        // Trainer*innen explizit in die Gruppen einschreiben 
        $nurlehrende = get_enrolled_users( \context_course::instance($courseid), 'mod/assign:grade', 0, 'u.id, u.username' );
        $trainers_names = array();
        foreach ($nurlehrende as $user) {
            $trainers_names[] = $user->username;
        }

        // Gruppenname muss eindeutiger werden. Site Shortname und Kurs Shortname.
        $groupname = $SITE->shortname . "-" . $course->shortname;

        $postfields = [
            "users" => json_encode($common_names),
            "trainers" => json_encode($trainers_names),
            "curricula" => json_encode($curriculaimkurs),
            "groups" => json_encode([$groupname]),
            "organization" => "DE-RP-" . $alleteile[0]
        ];

        if ($kanbansimkurs) {
            $postfields["kanbans"] = json_encode($kanbansimkurs);
        }

        $response = sendPostRequest(curriculum_get_token(), 'moodle/users/enrol', $postfields);

    }
    	
    // Bei jeder Ausschreibung entfernen wir Berechtigungen in Curriculum.
	public static function disroled(\core\event\user_enrolment_deleted $event)
    {
		global $DB;
        global $SITE;
        
        $event_data = $event->get_data();

        // Wir triggern nicht wenn der ganze Kurs gelöscht wird.
        $cm = get_coursemodule_from_id('curriculum', $event->courseid, 0, false, IGNORE_MISSING);
        
        if (!$cm) {
            return;
        }

        // Auslesen welche Curricula in diesem Kurs genutzt werden.
		$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);

		$curriculaimkurs = $DB->get_records_menu('curriculum', array('course' => $cm->course), '', 'id, curriculum_elements');
        $curriculaimkurs = array_values($curriculaimkurs);
        $curriculaimkurs = array_unique($curriculaimkurs); // Doppelte verwerfen.

        $kanbansimkurs = $DB->get_records_menu('curriculumpinnwand', array('course' => $cm->course), '', 'id, kanban_elements');  
        $kanbansimkurs = array_values($kanbansimkurs);
        $kanbansimkurs = array_map(function($value) { return trim($value, '"'); }, $kanbansimkurs);
        $kanbansimkurs = array_unique($kanbansimkurs); // Doppelte verwerfen.

		require_once __DIR__ . '/../lib.php';

        // Nicht userid sondern username als common name senden.
        $common_name = $DB->get_field('user', 'username', array( 'id' => $event_data["relateduserid"]) );
        if (!empty($CFG->mod_curriculum_commonname)) {
            $common_name = $CFG->mod_curriculum_commonname;
        }

        // Extrahiere SN-80102 aus dieser url https://lms-dev.schulcampus-rlp.de/SN-80102/mod/curriculum/view.php?id=241
        $nurpfad = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $alleteile = explode('/', trim($nurpfad, '/'));

        // Gruppenname muss eindeutiger werden. Site Shortname und Kurs Shortname.
        $groupname = $SITE->shortname . "-" . $course->shortname;


        $postfields = [
            "users" => "[\"". $common_name ."\"]",
            "curricula" => json_encode($curriculaimkurs),
            "groups" => json_encode([$groupname]),
            "organization" => "DE-RP-" . $alleteile[0]
        ];

        if ($kanbansimkurs) {
            $postfields["kanbans"] = json_encode($kanbansimkurs);
        }

        $response = sendPostRequest(curriculum_get_token(), 'moodle/users/expel', $postfields);
    }
    
    // Bei jedem Aktivitätsabschluss prüfen ob wir das tracken.
    public static function completed(\core\event\course_module_completion_updated $event) {

        global $DB;
        global $CFG;
        global $USER;

        $event_data = $event->get_data();
        $courseid = $event_data["courseid"];

        // Schauen ob das überhaupt getracked wird. Gibt es ein Curriculum im Kurs?
        $cms = get_coursemodules_in_course('curriculum', $courseid);
        if (empty($cms)) {
            return;
        }

        // Completionstate 1 ist erledigt, 0 ist nicht erledigt.
        $status = "0X";
        if ($event->other["completionstate"] == 1) {
            $status = "1X";
        }

        // Weil Selbsteinschätzung sende eigenen Namen.
        $common_name = $USER->username;
        if (!empty($CFG->mod_curriculum_commonname)) {
            $common_name = $CFG->mod_curriculum_commonname;
        }

        // Kommt die Aktivität in einer Kompetenzverknüpfung vor?
        $currentactivity = $event->contextinstanceid; // cmid der gegradeten Aktivität, schauen ob es in der liste der triggeractivities steht. daztugehörige triggerobjective rausfiltern.

        foreach ($cms as $cm) {
            $moduleinstance = $DB->get_record( 'curriculum', ['id' => $cm->instance], '*', MUST_EXIST );
            $triggeractivities = json_decode($moduleinstance->curriculum_triggeractivity, true);
            
            $index = array_search($currentactivity, $triggeractivities, true);
            // Wir wissen, dass es eine Verknüpfung gibt und welche objectives verknüpft sind.
            
            if ($index !== false) {

                $linked = $moduleinstance->curriculum_triggerobjectives;
                $linked = json_decode($linked);

                $melden = array();

                foreach ($triggeractivities as $key => $act) {
                    if ($act == $currentactivity) {
                        foreach ($linked[$key] as $value) {
                            if ($value !== "0") {
                                $melden[] = $value;
                            }
                        }
                    }
                }
                
                // Selbsteinschätzungen werden immer grün.
                require_once __DIR__ . '/../lib.php';
                $bausteine = json_encode($melden);
                $postfields = [
                    "user_common_name" => '["'.$common_name.'"]',
                    "owner_common_name" => "$common_name",
                    "referenceable_id" => $bausteine,
                    "status" => $status
                ];

                $response = sendPostRequest(curriculum_get_token(), 'achievements', $postfields);        
            }
        }
    }
        
    // Jedes mal wenn eine neue Activity in einem Kurs angelegt wird prüfen wir ob es ein Curriculum ist.
    public static function activity_created(\core\event\course_module_created $event) {
        global $DB;
        global $SITE;

        // Ignoriere wenn nicht curriculum.
        if ($event->other['modulename'] !== 'curriculum') {
            return;
        }

        $event_data = $event->get_data();
        
        // Auslesen welche Curricula in diesem Kurs genutzt werden.
        $cms = get_coursemodules_in_course('curriculum', $event_data["courseid"]);
        if (empty($cms)) {
            return; // Keines, also fertig.
        }


        // Suche alle eingetragenen User, egal welche Rolle.
        $courseid = $event->courseid;
        $enrolled = get_enrolled_users( \context_course::instance($courseid), '', 0, 'u.id, u.username' );

        $common_names = array();
        foreach ($enrolled as $user) {
            $common_names[] = $user->username;
        }

        $cm = reset($cms); // Nur die erste interessiert uns.
		$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
		$moduleinstance = $DB->get_record('curriculum', array('id' => $cm->instance), '*', MUST_EXIST);
        $curricula = $moduleinstance->curriculum_elements;

		require_once __DIR__ . '/../lib.php';

        // Extrahiere SN-80102 aus dieser url https://lms-dev.schulcampus-rlp.de/SN-80102/mod/curriculum/view.php?id=241
        $nurpfad = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $alleteile = explode('/', trim($nurpfad, '/'));

        // Trainer*innen explizit in die Gruppen einschreiben 
        $nurlehrende = get_enrolled_users( \context_course::instance($courseid), 'mod/assign:grade', 0, 'u.id, u.username' );
        $trainers_names = array();
        foreach ($nurlehrende as $user) {
            $trainers_names[] = $user->username;
        }

        // Gruppenname muss eindeutiger werden. Site Shortname und Kurs Shortname.
        $groupname = $SITE->shortname . "-" . $course->shortname;
        
        $postfields = [
            "users" => json_encode($common_names),
            "trainers" => json_encode($trainers_names),
            "curricula" => json_encode([$curricula]),
            "groups" => json_encode([$groupname]),
            "organization" => "DE-RP-" . $alleteile[0]
        ];
        $response = sendPostRequest(curriculum_get_token(), 'moodle/users/enrol', $postfields);

    }

	
    // Wenn ein Kurs gelöscht wird löschen wir auch alle Gruppen in Curriculum dazu.
	public static function course_deleted(\core\event\course_deleted $event)
    {
        global $DB;
        global $SITE;

        $course = $DB->get_record('course', array('id' => $event->objectid), '*', MUST_EXIST);
        $groupname = $SITE->shortname . "-" . $course->shortname;

        require_once __DIR__ . '/../lib.php';

        // Extrahiere SN-80102 aus dieser url https://lms-dev.schulcampus-rlp.de/SN-80102/mod/curriculum/view.php?id=241
        // $nurpfad = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        // $alleteile = explode('/', trim($nurpfad, '/'));
        // "organization" => "DE-RP-" . $alleteile[0]
        $postfields = [
            "common_name" => json_encode([$groupname]),
        ];

        $response = sendPostRequest(curriculum_get_token(), 'moodle/groups/delete', $postfields);

    }         



    
}

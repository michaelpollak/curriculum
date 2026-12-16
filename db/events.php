<?php

defined('MOODLE_INTERNAL') || die();

    $observers = array(
        // Bei jeder Quizabgabe senden wir Informationen an Curriculum.
        array(
            'eventname' => '\mod_quiz\event\attempt_submitted',
            'callback' => '\mod_curriculum\observer::quizsubmit',
            'includefile' => '/mod/curriculum/classes/observer.php',
        ),
        // Bei jedem abgeschlossenen H5P Versuch senden wir Informationen an Curriculum.
        array(
            'eventname'   => '\mod_h5pactivity\event\attempt_submitted',
            'callback'    => 'mod_curriculum_observer::h5psubmit',
            'includefile' => '/mod/curriculum/classes/observer.php',
        ),
		// Bei jeder Beurteilung senden wir Informationen an Curriculum.
        array(
            'eventname' => '\mod_assign\event\submission_graded',
            'callback' => '\mod_curriculum\observer::graded',
            'includefile' => '/mod/curriculum/classes/observer.php',
        ),
        // Bei jeder Einschreibung in einen Kurs senden wir Informationen an Curriculum.
        array(
            'eventname' => '\core\event\user_enrolment_created',
            'callback' => '\mod_curriculum\observer::enrolled',
            'includefile' => '/mod/curriculum/classes/observer.php',
        ),
        // Bei jeder Ausschreibung in einem Kurs senden wir Informationen an Curriculum.
        array(
            'eventname' => '\core\event\user_enrolment_deleted',
            'callback' => '\mod_curriculum\observer::disroled',
            'includefile' => '/mod/curriculum/classes/observer.php',
        ),
        // Bei jedem Aktivitätsabschluss prüfen wir ob Curriculum das trackt.
        array(
            'eventname' => '\core\event\course_module_completion_updated',
            'callback' => '\mod_curriculum\observer::completed',
			'includefile' => '/mod/curriculum/classes/observer.php',
        ),
        // Jedes mal wenn wir ein Curriculum in einem Kurs hinzufügen erstellen wir eine Gruppe.
        array(
            'eventname' => '\core\event\course_module_created',
            'callback' => '\mod_curriculum\observer::activity_created',
            'includefile' => '/mod/curriculum/classes/observer.php',
        ),
        // Wenn wir einen Kurs löschen, lösche auch die Gruppe.
        array(
            'eventname' => '\core\event\course_deleted',
            'callback' => '\mod_curriculum\observer::course_deleted',
            'includefile' => '/mod/curriculum/classes/observer.php',
            'priority'  => 100,
            'internal'  => false,
        ),

    );

<?php

require('../../config.php');

require_login();

$context = context_system::instance();

require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/form/generation_form.php'
);
require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/service/question_generator.php'
);
$PAGE->set_context($context);
$PAGE->set_url('/local/ai_quiz_generator/index.php');
$PAGE->set_title('AI Quiz Generator');
$PAGE->set_heading('AI Quiz Generator');

$form = new \local_ai_quiz_generator\form\generation_form();

echo $OUTPUT->header();

if ($data = $form->get_data()) {

    global $DB, $USER;

    $record = new \stdClass();
    $record->userid = $USER->id;
    // $record->courseid = 107; // Temporary test course.

     // --------------------------------------------------- OPM - Calculating the category manually -----------------------------------
    
    // $coursecontext = \context_course::instance(
    //     $data->courseid
    // );

    // echo '<pre>';
    // echo 'Course ID: ' . $data->courseid . PHP_EOL;
    // echo 'Context ID: ' . $coursecontext->id . PHP_EOL;
    // echo '</pre>';
    //die();
 
    // --------------------------------------------------- OPM - Calculating the category manually -----------------------------------

    // $category = $DB->get_record_sql(
    //     "
    //     SELECT qc.*
    //     FROM {question_categories} qc
    //     JOIN {context} qbctx
    //         ON qbctx.id = qc.contextid
    //     WHERE qbctx.path LIKE ?
    //     AND qc.name <> 'top'
    //     ORDER BY qc.id ASC
    //     ",
    //     ['%/' . $coursecontext->id . '/%'],
    //     MUST_EXIST
    // );

    // echo '<pre>';
    // print_r($category);
    // echo '</pre>';
    // die();
    $record->courseid = $data->courseid;
    $record->categoryid = $data->categoryid;
    // $record->categoryid = $category->id;
    //$record->categoryid = 4; // Temporary test category.
    $record->questioncount = $data->questioncount;
    $record->status = 'pending';
    $record->timecreated = time();

    // ------------------------------------------------------------- OPM - Debugger Text -------------------------------------------------------//
        // echo '<pre>';
        // print_r($record);
        // echo '</pre>';
        //die();
    // -----------------------------------------------------------------------------------------------------------------------------------------//
   
    $requestid = $DB->insert_record(
        'local_aiqg_requests',
        $record
    );
    $selectedtypes = [];

    if (!empty($data->multichoice)) {
        $selectedtypes[] = 'multichoice';
    }

    if (!empty($data->truefalse)) {
        $selectedtypes[] = 'truefalse';
    }

    if (!empty($data->shortanswer)) {
        $selectedtypes[] = 'shortanswer';
    }

    if (!empty($data->essay)) {
        $selectedtypes[] = 'essay';
    }
    if (empty($selectedtypes)) {
        throw new moodle_exception(
            'Please select at least one question type.'
        );
    }
    \local_ai_quiz_generator\service\question_generator::generate(
        $requestid,
        $data->questioncount,
        $selectedtypes
    );
    echo $OUTPUT->notification(
        'Generation request saved successfully',
        'notifysuccess'
    );

    echo html_writer::div(
        'Request ID: ' . $requestid
    );
}

$form->display();

echo $OUTPUT->footer();
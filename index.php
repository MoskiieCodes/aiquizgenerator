<?php

require('../../config.php');

// Enable error reporting for debugging
@ini_set('display_errors', '1');
@ini_set('display_startup_errors', '1');
@error_reporting(E_ALL);

// Increase execution time for Ollama (can be slow on CPU)
@set_time_limit(360); // 6 minutes

require_login();

// Require a course ID parameter for capability checking.
$courseid = optional_param('courseid', 0, PARAM_INT);

if ($courseid) {
    $context = context_course::instance($courseid);
} else {
    $context = context_system::instance();
}

require_capability('local/ai_quiz_generator:generate', $context);

require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/form/generation_form.php'
);
require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/service/question_generator.php'
);
require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/service/ai_provider.php'
);
require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/service/content_extractor.php'
);

$PAGE->set_context($context);
$PAGE->set_url('/local/ai_quiz_generator/index.php', ['courseid' => $courseid]);
$PAGE->set_title('AI Quiz Generator');
$PAGE->set_heading('AI Quiz Generator');

$form = new \local_ai_quiz_generator\form\generation_form();

// Load the AMD module for dynamic category filtering.
$PAGE->requires->js_call_amd('local_ai_quiz_generator/category_filter', 'init');

echo $OUTPUT->header();

if ($data = $form->get_data()) {

    global $DB, $USER;

    // Verify capability against the selected course.
    $coursecontext = context_course::instance($data->courseid);
    require_capability('local/ai_quiz_generator:generate', $coursecontext);

    $record = new \stdClass();
    $record->userid = $USER->id;
    $record->courseid = $data->courseid;
    $record->categoryid = $data->categoryid;
    $record->questioncount = $data->questioncount;
    $record->status = 'pending';
    $record->timecreated = time();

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

    $topic = $data->topic ?? '';
    $difficulty = $data->difficulty ?? 'medium';
    $courseid = !empty($data->usecontent) ? (int) $data->courseid : 0;

    try {
        \local_ai_quiz_generator\service\question_generator::generate(
            $requestid,
            $data->questioncount,
            $selectedtypes,
            $topic,
            $difficulty,
            $courseid
        );

        echo $OUTPUT->notification(
            $data->questioncount . ' question(s) generated successfully. Review them before importing.',
            'notifysuccess'
        );

        echo html_writer::link(
            new moodle_url('/local/ai_quiz_generator/review.php'),
            'Review Generated Questions',
            ['class' => 'btn btn-primary mt-2']
        );

    } catch (\Throwable $e) {
        echo $OUTPUT->notification(
            'Generation failed: ' . $e->getMessage(),
            'notifyproblem'
        );
    }
}

$form->display();

echo $OUTPUT->footer();

<?php

require('../../config.php');
require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/service/questionbank_manager.php'
);
require_login();

global $DB;

$context = context_system::instance();

$PAGE->set_context($context);
$PAGE->set_url('/local/ai_quiz_generator/import.php');
$PAGE->set_title('Question Import');
$PAGE->set_heading('Question Import');

echo $OUTPUT->header();

$questions = $DB->get_records_select(
    'local_aiqg_questions',
    'status = ? AND imported = ?',
    ['approved', 0]
);

echo $OUTPUT->heading('Approved Questions Ready For Import');

echo html_writer::div(
    'Found ' . count($questions) . ' question(s).'
);

foreach ($questions as $question) {
    \local_ai_quiz_generator\service\questionbank_manager::import_question(
        $question
    );

    echo html_writer::start_div('card p-3 mb-3');

    echo html_writer::tag(
        'h4',
        s($question->questiontype)
    );

    echo html_writer::tag(
        'p',
        s($question->questiontext)
    );
    
    echo html_writer::end_div();
}

if (!empty($questions)) {

    echo $OUTPUT->notification(
        count($questions) .
        ' question(s) imported successfully.',
        'notifysuccess'
    );

} else {

    echo $OUTPUT->notification(
        'No questions available for import.',
        'notifyinfo'
    );
}

echo $OUTPUT->footer();
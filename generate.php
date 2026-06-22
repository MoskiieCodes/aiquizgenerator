<?php

require('../../config.php');
require_login();

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/ai_quiz_generator/generate.php');
$PAGE->set_title('Generate Questions');

echo $OUTPUT->header();

try {

    $requestid = 1; // Replace with a real request ID from your table.

    \local_ai_quiz_generator\service\question_generator::generate(
        $requestid,
        5,
        ['multichoice']
    );

    echo $OUTPUT->notification(
        '5 questions generated successfully.',
        'notifysuccess'
    );

} catch (Throwable $e) {

    echo $OUTPUT->notification(
        $e->getMessage(),
        'notifyproblem'
    );

    echo '<pre>';
    echo $e->getTraceAsString();
    echo '</pre>';
}

echo $OUTPUT->footer();
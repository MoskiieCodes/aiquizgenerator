<?php

require('../../config.php');
require_login();

require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/type/multichoice/questiontype.php');

global $DB, $USER;

$PAGE->set_context(context_system::instance());

echo $OUTPUT->header();

$qtype = question_bank::get_qtype('multichoice');

$question = new stdClass();
$question->qtype = 'multichoice';

$form = new stdClass();

$form->category = 2; // Your category ID.
$form->name = 'AI Test Question';

$form->questiontext = [
    'text' => 'What is 2 + 2?',
    'format' => FORMAT_HTML
];

$form->generalfeedback = [
    'text' => '',
    'format' => FORMAT_HTML
];

$form->defaultmark = 1;
$form->penalty = 0.3333333;

$form->answer = [
    [
        'text' => '4',
        'format' => FORMAT_HTML
    ],
    [
        'text' => '5',
        'format' => FORMAT_HTML
    ]
];

$form->fraction = [
    1,
    0
];

$form->feedback = [
    [
        'text' => 'Correct',
        'format' => FORMAT_HTML
    ],
    [
        'text' => 'Incorrect',
        'format' => FORMAT_HTML
    ]
];




$form->correctfeedback = [
    'text' => 'Correct answer.',
    'format' => FORMAT_HTML
];

$form->partiallycorrectfeedback = [
    'text' => 'Partially correct.',
    'format' => FORMAT_HTML
];

$form->incorrectfeedback = [
    'text' => 'Incorrect answer.',
    'format' => FORMAT_HTML
];

$form->single = 1;
$form->shuffleanswers = 1;
$form->answernumbering = 'abc';
$form->shownumcorrect = 0;
$form->showstandardinstruction = 0;

try {

    $createdquestion = $qtype->save_question(
        $question,
        $form
    );

    echo $OUTPUT->notification(
        'Question created successfully',
        'notifysuccess'
    );

    echo '<pre>';
    print_r($createdquestion);
    echo '</pre>';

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
<?php

require('../../config.php');
require_once(
    $CFG->dirroot .
    '/local/ai_quiz_generator/classes/service/questionbank_manager.php'
);
require_login();

global $DB;

$context = context_system::instance();
require_capability('local/ai_quiz_generator:generate', $context);

$PAGE->set_context($context);
$PAGE->set_url('/local/ai_quiz_generator/import.php');
$PAGE->set_title('Import Questions');
$PAGE->set_heading('Import Questions to Question Bank');

$action = optional_param('action', '', PARAM_ALPHA);

// Handle confirmed import.
if ($action === 'import') {

    require_sesskey();

    $selectedids = optional_param_array('questions', [], PARAM_INT);

    if (empty($selectedids)) {
        redirect(
            new moodle_url('/local/ai_quiz_generator/import.php'),
            'No questions selected for import.',
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }

    $imported = 0;
    $errors = [];

    foreach ($selectedids as $qid) {

        $question = $DB->get_record('local_aiqg_questions', ['id' => $qid]);

        if (!$question || $question->status !== 'approved' || !empty($question->imported)) {
            continue;
        }

        try {
            \local_ai_quiz_generator\service\questionbank_manager::import_question($question);
            $imported++;
        } catch (\Throwable $e) {
            $errors[] = "Question #{$qid}: " . $e->getMessage();
        }
    }

    echo $OUTPUT->header();

    if ($imported > 0) {
        echo $OUTPUT->notification(
            "{$imported} question(s) imported successfully into the Question Bank.",
            'notifysuccess'
        );
    }

    if (!empty($errors)) {
        foreach ($errors as $error) {
            echo $OUTPUT->notification($error, 'notifyproblem');
        }
    }

    echo html_writer::link(
        new moodle_url('/local/ai_quiz_generator/import.php'),
        'Back to Import',
        ['class' => 'btn btn-secondary mt-2']
    );

    echo ' ';

    echo html_writer::link(
        new moodle_url('/local/ai_quiz_generator/review.php'),
        'Review More Questions',
        ['class' => 'btn btn-primary mt-2']
    );

    echo $OUTPUT->footer();
    exit;
}

// Show questions available for import.
echo $OUTPUT->header();

$questions = $DB->get_records_select(
    'local_aiqg_questions',
    'status = ? AND imported = ?',
    ['approved', 0],
    'id DESC'
);

echo $OUTPUT->heading('Approved Questions Ready for Import');

if (empty($questions)) {
    echo $OUTPUT->notification(
        'No approved questions waiting to be imported.',
        'notifyinfo'
    );

    echo html_writer::link(
        new moodle_url('/local/ai_quiz_generator/review.php'),
        'Review Pending Questions',
        ['class' => 'btn btn-primary mt-2']
    );

    echo $OUTPUT->footer();
    exit;
}

echo html_writer::tag('p', count($questions) . ' question(s) ready for import. Select the ones you want to import:');

$importurl = new moodle_url('/local/ai_quiz_generator/import.php', [
    'action' => 'import',
    'sesskey' => sesskey()
]);

echo '<form method="post" action="' . $importurl->out(false) . '">';

// Select all checkbox.
echo '<div class="mb-3">';
echo '<label class="font-weight-bold">';
echo '<input type="checkbox" id="selectall" class="mr-1"> Select All';
echo '</label>';
echo '</div>';

foreach ($questions as $question) {

    $data = json_decode($question->answerdata, true);

    echo html_writer::start_div('card mb-3 p-3 border');

    echo '<div class="d-flex align-items-start">';

    echo '<input type="checkbox" name="questions[]" value="' . $question->id . '" class="question-checkbox mr-3 mt-1" checked>';

    echo '<div class="flex-grow-1">';

    echo html_writer::tag('h5', format_string($question->questiontext));

    echo html_writer::tag('p', '<strong>Type:</strong> ' . s($question->questiontype));

    // Show answer preview.
    switch ($question->questiontype) {
        case 'multichoice':
            if (!empty($data['answers'])) {
                echo '<ol type="A" class="mb-0">';
                foreach ($data['answers'] as $index => $answer) {
                    $marker = ($index === ($data['correct'] ?? -1)) ? ' &#10003;' : '';
                    echo '<li>' . s($answer) . $marker . '</li>';
                }
                echo '</ol>';
            }
            break;

        case 'truefalse':
            $correct = isset($data['correct']) ? ($data['correct'] ? 'True' : 'False') : 'Unknown';
            echo html_writer::tag('p', '<strong>Answer:</strong> ' . $correct);
            break;

        case 'shortanswer':
            echo html_writer::tag('p', '<strong>Answer:</strong> ' . s($data['answer'] ?? ''));
            break;

        case 'essay':
            echo html_writer::tag('p', '<em>Essay question (no fixed answer)</em>');
            break;
    }

    echo '</div></div>';

    echo html_writer::end_div();
}

echo '<div class="mt-3">';
echo '<button type="submit" class="btn btn-primary btn-lg">Import Selected Questions</button>';
echo ' ';
echo html_writer::link(
    new moodle_url('/local/ai_quiz_generator/review.php'),
    'Back to Review',
    ['class' => 'btn btn-secondary btn-lg']
);
echo '</div>';

echo '</form>';

// JavaScript for select all toggle.
echo '<script>
document.getElementById("selectall").addEventListener("change", function() {
    var checkboxes = document.querySelectorAll(".question-checkbox");
    for (var i = 0; i < checkboxes.length; i++) {
        checkboxes[i].checked = this.checked;
    }
});
</script>';

echo $OUTPUT->footer();

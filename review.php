<?php

require('../../config.php');
require_login();

global $DB, $OUTPUT, $PAGE;

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/ai_quiz_generator/review.php');
$PAGE->set_title('Review Questions');
$PAGE->set_heading('Review Questions');

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

// Handle approve/reject.
if ($action && $id) {

    require_sesskey();

    $record = $DB->get_record(
        'local_aiqg_questions',
        ['id' => $id],
        '*',
        MUST_EXIST
    );

    if ($action === 'approve') {
        $record->status = 'approved';
    }

    if ($action === 'reject') {
        $record->status = 'rejected';
    }

    $DB->update_record(
        'local_aiqg_questions',
        $record
    );

    redirect(
        new moodle_url('/local/ai_quiz_generator/review.php'),
        'Question updated'
    );
}

echo $OUTPUT->header();

// $questions = $DB->get_records(
//     'local_aiqg_questions',
//     null,
//     'id DESC'
// );

$questions = $DB->get_records(
    'local_aiqg_questions',
    ['status' => 'pending'],
    'id DESC'
);

if (!$questions) {

    echo $OUTPUT->notification(
        'No questions found.',
        'notifyinfo'
    );

    echo $OUTPUT->footer();
    exit;
}

foreach ($questions as $question) {

    echo html_writer::start_div(
        'card mb-3 p-3 border'
    );

    echo html_writer::tag(
        'h4',
        format_string($question->questiontext)
    );

    echo html_writer::tag(
        'p',
        '<strong>Type:</strong> ' . s($question->questiontype)
    );

    echo html_writer::tag(
        'p',
        '<strong>Status:</strong> ' . s($question->status)
    );

    $data = json_decode(
        $question->answerdata,
        true
    );

    if (!empty($data['answers'])) {

        echo '<ol type="A">';

        foreach ($data['answers'] as $answer) {
            echo '<li>' . s($answer) . '</li>';
        }

        echo '</ol>';

        if (isset($data['correct'])) {

            $correctindex = $data['correct'];

            if (isset($data['answers'][$correctindex])) {

                echo html_writer::tag(
                    'p',
                    '<strong>Correct Answer:</strong> ' .
                    s($data['answers'][$correctindex])
                );
            }
        }
    }

    $approveurl = new moodle_url(
        '/local/ai_quiz_generator/review.php',
        [
            'action' => 'approve',
            'id' => $question->id,
            'sesskey' => sesskey()
        ]
    );

    $rejecturl = new moodle_url(
        '/local/ai_quiz_generator/review.php',
        [
            'action' => 'reject',
            'id' => $question->id,
            'sesskey' => sesskey()
        ]
    );

    echo html_writer::link(
        $approveurl,
        'Approve'
    );

    echo ' | ';

    echo html_writer::link(
        $rejecturl,
        'Reject'
    );

    echo html_writer::end_div();
}

echo $OUTPUT->footer();
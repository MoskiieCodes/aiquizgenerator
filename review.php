<?php

require('../../config.php');

// Enable error display for debugging
@ini_set('display_errors', '1');
@ini_set('display_startup_errors', '1');
@error_reporting(E_ALL);

require_login();

global $DB, $OUTPUT, $PAGE;

$context = context_system::instance();
require_capability('local/ai_quiz_generator:generate', $context);

$PAGE->set_context($context);
$PAGE->set_url('/local/ai_quiz_generator/review.php');
$PAGE->set_title('Review Questions');
$PAGE->set_heading('Review Questions');

$action = optional_param('action', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);

// Handle bulk actions first
if ($action && !$id) {
    require_sesskey();

    if ($action === 'approve_all') {
        $updated = $DB->execute(
            "UPDATE {local_aiqg_questions} SET status = 'approved' WHERE status = 'pending'"
        );

        redirect(
            new moodle_url('/local/ai_quiz_generator/import.php'),
            'All questions approved. Import them from this page.',
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    if ($action === 'reject_all') {
        $updated = $DB->execute(
            "UPDATE {local_aiqg_questions} SET status = 'rejected' WHERE status = 'pending'"
        );

        redirect(
            new moodle_url('/local/ai_quiz_generator/review.php'),
            'All questions rejected.',
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }
}

// Handle actions: approve, reject, edit, save.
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
        $DB->update_record('local_aiqg_questions', $record);
        redirect(
            new moodle_url('/local/ai_quiz_generator/review.php'),
            'Question approved.',
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    if ($action === 'reject') {
        $record->status = 'rejected';
        $DB->update_record('local_aiqg_questions', $record);
        redirect(
            new moodle_url('/local/ai_quiz_generator/review.php'),
            'Question rejected.',
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }

    if ($action === 'save') {
        // Save edited question.
        $record->questiontext = required_param('questiontext', PARAM_RAW);
        $record->answerdata = required_param('answerdata', PARAM_RAW);

        // Validate JSON.
        $decoded = json_decode($record->answerdata, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            redirect(
                new moodle_url('/local/ai_quiz_generator/review.php', ['action' => 'edit', 'id' => $id]),
                'Invalid JSON in answer data: ' . json_last_error_msg(),
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }

        $DB->update_record('local_aiqg_questions', $record);
        redirect(
            new moodle_url('/local/ai_quiz_generator/review.php'),
            'Question updated.',
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }

    // Show edit form.
    if ($action === 'edit') {
        echo $OUTPUT->header();
        echo $OUTPUT->heading('Edit Question #' . $record->id);

        $editurl = new moodle_url(
            '/local/ai_quiz_generator/review.php',
            ['action' => 'save', 'id' => $record->id, 'sesskey' => sesskey()]
        );

        echo '<form method="post" action="' . $editurl->out(false) . '">';

        echo '<div class="form-group mb-3">';
        echo '<label for="questiontext"><strong>Question Text</strong></label>';
        echo '<textarea name="questiontext" id="questiontext" class="form-control" rows="4">';
        echo s($record->questiontext);
        echo '</textarea>';
        echo '</div>';

        echo '<div class="form-group mb-3">';
        echo '<label for="answerdata"><strong>Answer Data (JSON)</strong></label>';
        echo '<textarea name="answerdata" id="answerdata" class="form-control font-monospace" rows="8">';
        echo s(json_encode(json_decode($record->answerdata, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo '</textarea>';
        echo '<small class="form-text text-muted">Edit the JSON carefully. Structure depends on question type.</small>';
        echo '</div>';

        echo '<div class="form-group mb-3">';
        echo '<label><strong>Type:</strong> ' . s($record->questiontype) . '</label>';
        echo '</div>';

        echo '<button type="submit" class="btn btn-primary">Save Changes</button> ';
        echo html_writer::link(
            new moodle_url('/local/ai_quiz_generator/review.php'),
            'Cancel',
            ['class' => 'btn btn-secondary']
        );

        echo '</form>';
        echo $OUTPUT->footer();
        exit;
    }
}

echo $OUTPUT->header();

$questions = $DB->get_records(
    'local_aiqg_questions',
    ['status' => 'pending'],
    'id DESC'
);

if (!$questions) {
    echo $OUTPUT->notification(
        'No pending questions to review.',
        'notifyinfo'
    );

    echo html_writer::link(
        new moodle_url('/local/ai_quiz_generator/index.php'),
        'Generate New Questions',
        ['class' => 'btn btn-primary mt-2']
    );

    echo $OUTPUT->footer();
    exit;
}

echo $OUTPUT->heading(count($questions) . ' Pending Question(s)');

foreach ($questions as $question) {

    echo html_writer::start_div('card mb-3 p-3 border');

    echo html_writer::tag(
        'h5',
        format_string($question->questiontext)
    );

    echo html_writer::tag(
        'p',
        '<strong>Type:</strong> ' . s($question->questiontype)
    );

    $data = json_decode($question->answerdata, true);

    // Display answer data based on type.
    switch ($question->questiontype) {
        case 'multichoice':
            if (!empty($data['answers'])) {
                echo '<ol type="A">';
                foreach ($data['answers'] as $index => $answer) {
                    $class = ($index === ($data['correct'] ?? -1)) ? 'font-weight-bold text-success' : '';
                    echo '<li class="' . $class . '">' . s($answer);
                    if ($index === ($data['correct'] ?? -1)) {
                        echo ' &#10003;';
                    }
                    echo '</li>';
                }
                echo '</ol>';
            }
            break;

        case 'truefalse':
            $correct = isset($data['correct']) ? ($data['correct'] ? 'True' : 'False') : 'Unknown';
            echo html_writer::tag('p', '<strong>Correct Answer:</strong> ' . $correct);
            break;

        case 'shortanswer':
            echo html_writer::tag('p', '<strong>Answer:</strong> ' . s($data['answer'] ?? ''));
            break;

        case 'essay':
            echo html_writer::tag('p', '<strong>Grading instructions:</strong> ' . s($data['instructions'] ?? 'None'));
            break;
    }

    // Action buttons.
    $approveurl = new moodle_url('/local/ai_quiz_generator/review.php', [
        'action' => 'approve', 'id' => $question->id, 'sesskey' => sesskey()
    ]);
    $rejecturl = new moodle_url('/local/ai_quiz_generator/review.php', [
        'action' => 'reject', 'id' => $question->id, 'sesskey' => sesskey()
    ]);
    $editurl = new moodle_url('/local/ai_quiz_generator/review.php', [
        'action' => 'edit', 'id' => $question->id, 'sesskey' => sesskey()
    ]);

    echo '<div class="mt-2">';
    echo html_writer::link($approveurl, 'Approve', ['class' => 'btn btn-success btn-sm mr-1']);
    echo ' ';
    echo html_writer::link($editurl, 'Edit', ['class' => 'btn btn-warning btn-sm mr-1']);
    echo ' ';
    echo html_writer::link($rejecturl, 'Reject', ['class' => 'btn btn-danger btn-sm']);
    echo '</div>';

    echo html_writer::end_div();
}

echo $OUTPUT->footer();

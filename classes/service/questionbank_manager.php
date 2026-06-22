<?php

namespace local_ai_quiz_generator\service;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/questionlib.php');
require_once($GLOBALS['CFG']->dirroot . '/question/type/multichoice/questiontype.php');
require_once($GLOBALS['CFG']->dirroot . '/question/type/essay/questiontype.php');
require_once($GLOBALS['CFG']->dirroot .'/question/type/truefalse/questiontype.php');
require_once($GLOBALS['CFG']->dirroot .'/question/type/shortanswer/questiontype.php');

class questionbank_manager {

    /**
     * Import an approved AI-generated question into Moodle Question Bank.
     *
     * @param \stdClass $question
     * @return bool
     */
    public static function import_question(\stdClass $question) {
         switch ($question->questiontype) {
            case 'multichoice':
                return self::import_multichoice($question);

            case 'truefalse':
                return self::import_truefalse($question);

            case 'shortanswer':
                return self::import_shortanswer($question);

            case 'essay':
                return self::import_essay($question);

            default:
                throw new \moodle_exception(
                    'Unsupported question type: ' .
                    $question->questiontype
                );
        }
    }

    // ------------------------------------------------------- OPM & LRR - Multichoice ------------------------------------------------------- //
    private static function import_multichoice(\stdClass $question){
        
        global $DB;

        // Skip if already imported.
        if (!empty($question->imported)) {
            return true;
        }

        $request = $DB->get_record(
            'local_aiqg_requests',
            ['id' => $question->requestid],
            '*',
            MUST_EXIST
        );

        $category = $DB->get_record(
            'question_categories',
            ['id' => $request->categoryid],
            '*',
            MUST_EXIST
        );

        $categoryid = $request->categoryid;
        $qtype = \question_bank::get_qtype('multichoice');
        $questionrecord = new \stdClass();
        $questionrecord->qtype = 'multichoice';

        $form = new \stdClass();
        $form->category = $categoryid;
        $form->name = substr(
            strip_tags($question->questiontext),
            0,
            100
        );
        $form->questiontext = [
            'text' => $question->questiontext,
            'format' => FORMAT_HTML
        ];
        $form->generalfeedback = [
            'text' => '',
            'format' => FORMAT_HTML
        ];

        $form->defaultmark = 1;
        $form->penalty = 0.3333333;

        // -------------------------------------------------------- 15/06 -------------------------------------------------------//
        
        $data = json_decode($question->answerdata, true);

        if (!$data || empty($data['answers'])) {
            
            throw new \moodle_exception(
                'Invalid answer data for question ID ' . $question->id
            );
        }

        if (
            !isset($data['correct']) ||
            !array_key_exists($data['correct'], $data['answers'])
        ) {
            throw new \moodle_exception(
                'Invalid correct answer index for question ID ' . $question->id
            );
        }

        $form->answer = [];
        $form->fraction = [];
        $form->feedback = [];

        foreach ($data['answers'] as $index => $answertext) {

            $form->answer[] = [
                'text' => $answertext,
                'format' => FORMAT_HTML
            ];

            $form->fraction[] =
                ($index == $data['correct']) ? 1 : 0;

            $form->feedback[] = [
                'text' =>
                    ($index == $data['correct'])
                    ? 'Correct'
                    : 'Incorrect',
                'format' => FORMAT_HTML
            ];
        }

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
        
        // Create Moodle Question Bank question.
        $createdquestion = $qtype->save_question(
            $questionrecord,
            $form
        );

        // Mark plugin record as imported.
        $question->imported = 1;

        // Store Moodle question id if column exists.
        if (property_exists($question, 'moodlequestionid')) {
            $question->moodlequestionid = $createdquestion->id;
        }

        $DB->update_record(
            'local_aiqg_questions',
            $question
        );

        return true;
    }
    // ------------------------------------------------------- OPM & LRR - Essay  ------------------------------------------------------- //
    private static function import_essay(\stdClass $question) {

        global $DB;

        if (!empty($question->imported)) {
            return true;
        }

        $request = $DB->get_record(
            'local_aiqg_requests',
            ['id' => $question->requestid],
            '*',
            MUST_EXIST
        );

        $categoryid = $request->categoryid;
        $qtype = \question_bank::get_qtype('essay');
        $questionrecord = new \stdClass();
        $questionrecord->qtype = 'essay';
        $form = new \stdClass();
        $form->category = $categoryid;
        $form->name = substr(
            strip_tags($question->questiontext),
            0,
            100
        );
        $form->questiontext = [
            'text' => $question->questiontext,
            'format' => FORMAT_HTML
        ];

        $form->generalfeedback = [
            'text' => '',
            'format' => FORMAT_HTML
        ];

        $form->defaultmark = 1;
        $form->responseformat = 'editor';
        $form->responserequired = 1;
        $form->responsefieldlines = 15;
        $form->attachments = 0;
        $form->attachmentsrequired = 0;
        $form->graderinfo = [
            'text' => '',
            'format' => FORMAT_HTML
        ];
        $form->responsetemplate = [
            'text' => '',
            'format' => FORMAT_HTML
        ];
        $form->minwordlimit = 0;
        $form->maxwordlimit = 0;
        $form->filetypeslist = '';
        $form->maxbytes = 0;
        $createdquestion = $qtype->save_question(
            $questionrecord,
            $form
        );
        
        $question->imported = 1;

        if (property_exists($question, 'moodlequestionid')) {
            $question->moodlequestionid = $createdquestion->id;
        }

        $DB->update_record(
            'local_aiqg_questions',
            $question
        );

        return true;
    }    
    // ------------------------------------------------------- OPM & LRR - True/False  ------------------------------------------------------- //
    private static function import_truefalse(\stdClass $question) {
        global $DB;

        if (!empty($question->imported)) {
            return true;
        }

        $request = $DB->get_record(
            'local_aiqg_requests',
            ['id' => $question->requestid],
            '*',
            MUST_EXIST
        );

        $categoryid = $request->categoryid;
        $data = json_decode($question->answerdata, true);

        if (!isset($data['correct'])) {
            throw new \moodle_exception(
                'Missing correct value for question ID ' .
                $question->id
            );
        }

        $qtype = \question_bank::get_qtype('truefalse');
        $questionrecord = new \stdClass();
        $questionrecord->qtype = 'truefalse';
        $form = new \stdClass();
        $form->category = $categoryid;
        $form->name = substr(
            strip_tags($question->questiontext),
            0,
            100
        );

        $form->questiontext = [
            'text' => $question->questiontext,
            'format' => FORMAT_HTML
        ];

        $form->generalfeedback = [
            'text' => '',
            'format' => FORMAT_HTML
        ];

        $form->defaultmark = 1;

        $form->correctanswer = $data['correct'] ? 1 : 0;

        $form->feedbacktrue = [
            'text' => 'Correct',
            'format' => FORMAT_HTML
        ];

        $form->feedbackfalse = [
            'text' => 'Incorrect',
            'format' => FORMAT_HTML
        ];

        $createdquestion = $qtype->save_question(
            $questionrecord,
            $form
        );

        $question->imported = 1;

        if (property_exists($question, 'moodlequestionid')) {
            $question->moodlequestionid = $createdquestion->id;
        }

        $DB->update_record(
            'local_aiqg_questions',
            $question
        );

        return true;
    }
    // ------------------------------------------------------- OPM & LRR - Short Answer  ------------------------------------------------------- //
    private static function import_shortanswer(\stdClass $question) {

        global $DB;

        if (!empty($question->imported)) {
            return true;
        }

        $request = $DB->get_record(
            'local_aiqg_requests',
            ['id' => $question->requestid],
            '*',
            MUST_EXIST
        );

        $categoryid = $request->categoryid;

        $data = json_decode($question->answerdata, true);

        if (empty($data['answer'])) {
            throw new \moodle_exception(
                'Missing answer for question ID ' .
                $question->id
            );
        }

        $qtype = \question_bank::get_qtype('shortanswer');

        $questionrecord = new \stdClass();
        $questionrecord->qtype = 'shortanswer';

        $form = new \stdClass();

        $form->category = $categoryid;

        $form->name = substr(
            strip_tags($question->questiontext),
            0,
            100
        );

        $form->questiontext = [
            'text' => $question->questiontext,
            'format' => FORMAT_HTML
        ];

        $form->generalfeedback = [
            'text' => '',
            'format' => FORMAT_HTML
        ];

        $form->defaultmark = 1;

        $form->usecase = 0;

        $form->answer = [
            $data['answer']
        ];

        $form->fraction = [
            1
        ];

        $form->feedback = [
            [
                'text' => 'Correct',
                'format' => FORMAT_HTML
            ]
        ];

        $createdquestion = $qtype->save_question(
            $questionrecord,
            $form
        );

        $question->imported = 1;

        if (property_exists($question, 'moodlequestionid')) {
            $question->moodlequestionid = $createdquestion->id;
        }

        $DB->update_record(
            'local_aiqg_questions',
            $question
        );

        return true;
    }
}
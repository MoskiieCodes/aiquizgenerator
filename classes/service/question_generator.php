<?php

namespace local_ai_quiz_generator\service;

defined('MOODLE_INTERNAL') || die();

class question_generator {

    public static function generate($requestid, $count,  $questiontypes) {

        global $DB;

        for ($i = 1; $i <= $count; $i++) {

            $question = new \stdClass();
            $question->requestid = $requestid;
            $randomtype = $questiontypes[
                array_rand($questiontypes)
            ];

            $question->questiontype = $randomtype;

            switch ($randomtype) {

                case 'multichoice':
                    $question->questiontext =
                        "Multiple Choice Question {$i}";

                    $question->answerdata = json_encode([
                        'answers' => ['A', 'B', 'C', 'D'],
                        'correct' => 0
                    ]);
                    break;

                case 'truefalse':
                    $question->questiontext =
                        "True/False Question {$i}";

                    $question->answerdata = json_encode([
                        'correct' => true
                    ]);
                    break;

                case 'shortanswer':
                    $question->questiontext =
                        "Short Answer Question {$i}";

                    $question->answerdata = json_encode([
                        'answer' => 'Sample answer'
                    ]);
                    break;

                case 'essay':
                    $question->questiontext =
                        "Essay Question {$i}";

                    $question->answerdata = json_encode([
                        'instructions' => 'Write a detailed response.'
                    ]);
                    break;
            }

            $question->status = 'pending';
            $question->timecreated = time();

            $DB->insert_record(
                'local_aiqg_questions',
                $question
            );
        }
    }
}
<?php

namespace local_ai_quiz_generator\service;

defined('MOODLE_INTERNAL') || die();

class question_generator {

    /**
     * Generate questions using AI and store them in the plugin's table.
     *
     * @param int $requestid The request record ID.
     * @param int $count Number of questions to generate.
     * @param array $questiontypes Question types to generate.
     * @param string $topic Topic/subject for question generation.
     * @param string $difficulty Difficulty level (easy, medium, hard).
     * @param int $courseid Course ID for content extraction.
     */
    public static function generate(
        int $requestid,
        int $count,
        array $questiontypes,
        string $topic = '',
        string $difficulty = 'medium',
        int $courseid = 0
    ): void {

        global $DB;

        // Extract course content if a course is selected.
        $coursecontent = '';
        if ($courseid > 0) {
            $coursecontent = content_extractor::extract_course_content($courseid);
        }

        // Get generated questions from the AI provider.
        $questions = ai_provider::generate_questions(
            $count,
            $questiontypes,
            $topic,
            $difficulty,
            $coursecontent
        );

        foreach ($questions as $generatedquestion) {

            $question = new \stdClass();
            $question->requestid = $requestid;
            $question->questiontype = $generatedquestion['questiontype'];
            $question->questiontext = $generatedquestion['questiontext'];
            $question->answerdata = json_encode(
                $generatedquestion['answerdata']
            );
            $question->status = 'pending';
            $question->timecreated = time();

            $DB->insert_record(
                'local_aiqg_questions',
                $question
            );
        }
    }
}

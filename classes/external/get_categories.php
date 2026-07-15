<?php

namespace local_ai_quiz_generator\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');

use external_api;
use external_function_parameters;
use external_single_structure;
use external_multiple_structure;
use external_value;

/**
 * External function to get question categories for a specific course.
 */
class get_categories extends external_api {

    /**
     * Parameter definition.
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'The course ID'),
        ]);
    }

    /**
     * Get question categories available for the given course.
     *
     * @param int $courseid
     * @return array
     */
    public static function execute(int $courseid): array {

        global $DB;

        // Validate parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
        ]);

        $courseid = $params['courseid'];

        // Validate context and capability.
        $coursecontext = \context_course::instance($courseid);
        self::validate_context($coursecontext);
        require_capability('local/ai_quiz_generator:generate', $coursecontext);

        // Get question categories for this course's context and parent contexts.
        $contextids = array_keys($coursecontext->get_parent_contexts(true));
        $contextids[] = $coursecontext->id;

        list($insql, $inparams) = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED);

        $categories = $DB->get_records_sql(
            "SELECT qc.id, qc.name, qc.contextid
             FROM {question_categories} qc
             WHERE qc.contextid {$insql}
               AND qc.name <> 'top'
             ORDER BY qc.name ASC",
            $inparams
        );

        $result = [];

        foreach ($categories as $category) {
            $result[] = [
                'id' => (int) $category->id,
                'name' => format_string($category->name, true, ['context' => $coursecontext]),
            ];
        }

        return $result;
    }

    /**
     * Return definition.
     */
    public static function execute_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Category ID'),
                'name' => new external_value(PARAM_TEXT, 'Category name'),
            ])
        );
    }
}

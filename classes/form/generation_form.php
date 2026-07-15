<?php

namespace local_ai_quiz_generator\form;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');

class generation_form extends \moodleform {

    public function definition() {

        $mform = $this->_form;

        global $DB;

        // Course selector.
        $courses = $DB->get_records('course', null, 'fullname ASC');

        $courseoptions = ['' => '-- Select a course --'];

        foreach ($courses as $course) {
            if ($course->id == SITEID) {
                continue;
            }
            $courseoptions[$course->id] = $course->fullname;
        }

        $mform->addElement(
            'select',
            'courseid',
            'Course',
            $courseoptions,
            ['id' => 'id_courseid']
        );

        $mform->addRule('courseid', 'Required', 'required', null, 'client');

        // Question category — initially loads all, filtered by JS on course change.
        $categories = $DB->get_records(
            'question_categories',
            null,
            'name ASC'
        );

        $categoryoptions = ['' => '-- Select a category --'];

        foreach ($categories as $category) {
            if ($category->name === 'top') {
                continue;
            }
            $categoryoptions[$category->id] = $category->name;
        }

        $mform->addElement(
            'select',
            'categoryid',
            'Question Category',
            $categoryoptions,
            ['id' => 'id_categoryid']
        );

        $mform->addRule('categoryid', 'Required', 'required', null, 'client');

        // ---------------------------------------------------- Content & Topic ------------------------------------------//

        $mform->addElement(
            'advcheckbox',
            'usecontent',
            'Use Course Content',
            'Extract course materials (pages, books, lessons) and use them as context for AI generation'
        );

        $mform->setDefault('usecontent', 1);

        $mform->addElement(
            'textarea',
            'topic',
            'Topic / Focus (optional)',
            ['rows' => 3, 'cols' => 60]
        );

        $mform->setType('topic', PARAM_TEXT);

        $mform->addHelpButton('topic', 'topic', 'local_ai_quiz_generator');

        // ---------------------------------------------------- Difficulty -----------------------------------------------//

        $mform->addElement(
            'select',
            'difficulty',
            'Difficulty Level',
            [
                'easy' => 'Easy',
                'medium' => 'Medium',
                'hard' => 'Hard',
            ]
        );

        $mform->setDefault('difficulty', 'medium');

        // ---------------------------------------------------- Question Count -------------------------------------------//

        $mform->addElement(
            'text',
            'questioncount',
            'Number of Questions'
        );

        $mform->setType('questioncount', PARAM_INT);
        $mform->addRule('questioncount', 'Required', 'required', null, 'client');

        // ---------------------------------------------------- Question Types -------------------------------------------//

        $mform->addElement('advcheckbox', 'multichoice', 'Multiple Choice');
        $mform->addElement('advcheckbox', 'truefalse', 'True / False');
        $mform->addElement('advcheckbox', 'shortanswer', 'Short Answer');
        $mform->addElement('advcheckbox', 'essay', 'Essay');

        $this->add_action_buttons(true, 'Generate Questions');
    }

    public function validation($data, $files) {

        $errors = parent::validation($data, $files);

        if (
            empty($data['multichoice']) &&
            empty($data['truefalse']) &&
            empty($data['shortanswer']) &&
            empty($data['essay'])
        ) {
            $errors['multichoice'] = 'Select at least one question type';
        }

        if (!empty($data['questioncount']) && $data['questioncount'] <= 0) {
            $errors['questioncount'] = 'Must be greater than zero';
        }

        return $errors;
    }
}

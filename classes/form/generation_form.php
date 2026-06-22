<?php

namespace local_ai_quiz_generator\form;

defined('MOODLE_INTERNAL') || die();
global $CFG;
require_once($CFG->libdir . '/formslib.php');
// use core_course_category;

class generation_form extends \moodleform {

    public function definition() {

        $mform = $this->_form;

        global $DB;

        $courses = $DB->get_records('course', null, 'fullname ASC');

        $courseoptions = [];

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
            $courseoptions
        );

        $mform->addRule(
            'courseid',
            'Required',
            'required',
            null,
            'client'
        );
        
        //---------------------------------------------------- OPM - Question category dropdown -------------------------------------- //

        $categories = $DB->get_records(
            'question_categories',
            null,
            'name ASC'
        );

        $categoryoptions = [];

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
            $categoryoptions
        );

        $mform->addRule(
            'categoryid',
            'Required',
            'required',
            null,
            'client'
        );

        // ---------------------------------------------------- OPM - Question Count ---------------------------------------------//
        $mform->addElement(
            'text',
            'questioncount',
            'Number of Questions'
        );

        $mform->setType('questioncount', PARAM_INT);

        $mform->addRule(
            'questioncount',
            'Required',
            'required',
            null,
            'client'
        );

        $mform->addElement(
            'advcheckbox',
            'multichoice',
            'Multiple Choice'
        );

        $mform->addElement(
            'advcheckbox',
            'truefalse',
            'True / False'
        );

        $mform->addElement(
            'advcheckbox',
            'shortanswer',
            'Short Answer'
        );

        $mform->addElement(
            'advcheckbox',
            'essay',
            'Essay'
        );

        $this->add_action_buttons(
            true,
            'Generate Questions'
        );
    }

    public function validation($data, $files) {

        $errors = parent::validation($data, $files);
        if (
            empty($data['multichoice']) &&
            empty($data['truefalse']) &&
            empty($data['shortanswer']) &&
            empty($data['essay'])
        ) {
            $errors['multichoice'] =
                'Select at least one question type';
        }
        
        if (!empty($data['questioncount']) &&
            $data['questioncount'] <= 0) {

            $errors['questioncount'] =
                'Must be greater than zero';
        }

        return $errors;
    }
}
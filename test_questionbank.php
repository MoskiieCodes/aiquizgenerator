<?php

require('../../config.php');
require_login();
global $DB;

require_once($CFG->libdir . '/questionlib.php');

require_once(
    $CFG->dirroot .
    '/question/type/multichoice/questiontype.php'
);
echo $OUTPUT->header();

echo html_writer::div(
    'Question Bank API loaded successfully.'
);

echo html_writer::tag('h3', 'Question Categories');

$categories = $DB->get_records('question_categories');

foreach ($categories as $category) {

    echo html_writer::div(
        'ID: ' . $category->id .
        ' | Name: ' . s($category->name)
    );
}
// --------------------------------------------- 2 ------------------------------------------//

echo html_writer::tag('h3', 'Question Table Check');

echo html_writer::div(
    'Questions in bank: ' .
    $DB->count_records('question')
);

echo html_writer::div(
    'question_edit_setup exists: ' .
    (function_exists('question_edit_setup') ? 'YES' : 'NO')
);

echo html_writer::div(
    'question_bank class exists: ' .
    (class_exists('question_bank') ? 'YES' : 'NO')
);

echo html_writer::div(
    'qtype_multichoice exists: ' .
    (class_exists('qtype_multichoice') ? 'YES' : 'NO')
);
// ------------------------------------------   3   ---------------------------------------------//
echo html_writer::div(
    'multichoice plugin exists: ' .
    (file_exists(
        $CFG->dirroot .
        '/question/type/multichoice/questiontype.php'
    ) ? 'YES' : 'NO')
);
echo html_writer::div(
    'qtype_multichoice after require: ' .
    (class_exists('qtype_multichoice') ? 'YES' : 'NO')
);
// ------------------------------------------  4   ---------------------------------------------//
echo html_writer::tag('h3', 'Question Bank Tables');

$tables = [
    'question',
    'question_versions',
    'question_bank_entries'
];

foreach ($tables as $table) {

    echo html_writer::div(
        $table . ': ' .
        ($DB->get_manager()->table_exists($table) ? 'YES' : 'NO')
    );
}

$qtype = question_bank::get_qtype('multichoice');

echo get_class($qtype);

// ------------------------------------------  5   ---------------------------------------------//

$reflection = new ReflectionClass('question_type');

echo html_writer::tag('h3', 'question_type Methods');

foreach ($reflection->getMethods() as $method) {

    $name = $method->getName();

    if (
        stripos($name, 'save') !== false ||
        stripos($name, 'create') !== false
    ) {

        echo html_writer::div($name);
    }
}

// ------------------------------------------  6   ---------------------------------------------//

echo html_writer::tag('h3', 'question_bank Inspection');

$reflection = new ReflectionClass('question_bank');

$methods = $reflection->getMethods();

echo html_writer::div(
    'Method count: ' . count($methods)
);

foreach ($methods as $method) {
    echo html_writer::div($method->getName());
}

// ------------------------------------------  7   ---------------------------------------------//
$qtype = question_bank::get_qtype('multichoice');

$method = new ReflectionMethod(
    get_parent_class($qtype),
    'save_question'
);

echo html_writer::tag('h3', 'save_question Parameters');

foreach ($method->getParameters() as $param) {

    echo html_writer::div(
        $param->getName()
    );
}

echo html_writer::div(
    'Parent class: ' .
    get_parent_class($qtype)
);


// ------------------------------------------  8   ---------------------------------------------//

$qtype = question_bank::get_qtype('multichoice');

$method = new ReflectionMethod(
    'question_type',
    'save_question'
);

echo html_writer::div(
    'File: ' . $method->getFileName()
);

echo html_writer::div(
    'Start Line: ' . $method->getStartLine()
);

echo html_writer::div(
    'End Line: ' . $method->getEndLine()
);

// ------------------------------------------  9   ---------------------------------------------//

$category = $DB->get_record(
    'question_categories',
    ['id' => 2]
);

echo '<pre>';
print_r($category);
echo '</pre>';

// ------------------------------------------  10   ---------------------------------------------//

$context = context::instance_by_id(67);

echo '<pre>';
print_r($context);
echo '</pre>';


$qtype = question_bank::get_qtype('multichoice');

echo '<pre>';
var_dump(get_class($qtype));
echo '</pre>';

// ------------------------------------------  10   ---------------------------------------------//

$reflection = new ReflectionMethod(
    'qtype_multichoice',
    'save_question_options'
);

echo 'File: ' . $reflection->getFileName();
echo '<br>';
echo 'Start: ' . $reflection->getStartLine();




$reflection = new ReflectionMethod(
    'qtype_multichoice',
    'save_question_options'
);

echo '<h3>save_question_options Parameters</h3>';

foreach ($reflection->getParameters() as $param) {
    echo $param->getName() . '<br>';
}

echo $OUTPUT->footer();
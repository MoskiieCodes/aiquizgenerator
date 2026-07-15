<?php

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_aiqg_get_categories' => [
        'classname'   => 'local_ai_quiz_generator\\external\\get_categories',
        'methodname'  => 'execute',
        'description' => 'Get question categories for a specific course',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities' => 'local/ai_quiz_generator:generate',
    ],
];

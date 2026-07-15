<?php

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade script for AI Quiz Generator.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_ai_quiz_generator_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    // Upgrade to version 2026060202.
    if ($oldversion < 2026060202) {

        $table = new xmldb_table('local_aiqg_questions');

        $field = new xmldb_field(
            'imported',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'status'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(
            true,
            2026060202,
            'local',
            'ai_quiz_generator'
        );
    }

    if ($oldversion < 2026061701) {

        $table = new xmldb_table('local_aiqg_requests');

        $field = new xmldb_field(
            'categoryid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'courseid'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(
            true,
            2026061701,
            'local',
            'ai_quiz_generator'
        );
    }

    if ($oldversion < 20260714001) {

        // Ensure 'imported' field exists on questions table.
        $table = new xmldb_table('local_aiqg_questions');

        $field = new xmldb_field(
            'imported',
            XMLDB_TYPE_INTEGER,
            '1',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'status'
        );

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        // Ensure 'categoryid' field exists on requests table.
        $table2 = new xmldb_table('local_aiqg_requests');

        $field2 = new xmldb_field(
            'categoryid',
            XMLDB_TYPE_INTEGER,
            '10',
            null,
            XMLDB_NOTNULL,
            null,
            '0',
            'courseid'
        );

        if (!$dbman->field_exists($table2, $field2)) {
            $dbman->add_field($table2, $field2);
        }

        upgrade_plugin_savepoint(
            true,
            20260714001,
            'local',
            'ai_quiz_generator'
        );
    }

    return true;
}
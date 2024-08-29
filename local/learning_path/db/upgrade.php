<?php
/**
 * Created by IntelliJ IDEA.
 * User: dryize
 * Date: 8/12/14
 * Time: 4:55 PM
 */


/**
 * Upgrade definitions for the notification module.
 *
 * @package    local_notification
 * @copyright  2014 onwards Prabath Perera (dryize@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


/**
 * @global moodle_database $DB
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_learning_path_upgrade($oldversion)
{
    global $CFG, $DB;
    $dbman = $DB->get_manager();

    $table = new xmldb_table('learning_path_users');

    if ($oldversion < 2019060501){
        $field = new xmldb_field('createdby', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'enrol_method');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }
    if ($oldversion < 2019060505){
        $field = new xmldb_field('enrol_status', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'createdby');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }

    $table = new xmldb_table('learning_paths');

    if ($oldversion < 2019060507){
        $field = new xmldb_field('enrol_method', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'description');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }
    if ($oldversion < 2019060510){
        $field = new xmldb_field('company_id', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'authorizeddate');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }

    $table = new xmldb_table('learning_path_users');

    if ($oldversion < 2019060600){
        $field = new xmldb_field('timecompleted', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'timestart');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }
    if ($oldversion < 2019060600){
        $field = new xmldb_field('timecompleted', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'timestart');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }
    $table = new xmldb_table('learning_path_progress');

    if ($oldversion < 2019060601){
        $field = new xmldb_field('completedtime', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'status');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }

    $table = new xmldb_table('learning_path_users_deleted');

    if ($oldversion < 2019061200){
        $field1 = new xmldb_field('id',          XMLDB_TYPE_INTEGER, '10', null, true, true);
        $field2 = new xmldb_field('enrolmentid', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'status');
        $field3 = new xmldb_field('userid',      XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'status');
        $field4 = new xmldb_field('deletedby',   XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'status');
        $field5 = new xmldb_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'status');
        $field6 = new xmldb_field('timeupdated', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'status');

        if (!$dbman->table_exists('learning_path_users_deleted')) {
            $table->addField($field1);
            $table->addField($field2);
            $table->addField($field3);
            $table->addField($field4);
            $table->addField($field5);
            $table->addField($field6);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, array('id'));
            $dbman->create_table($table);
        } else {
            if (!$dbman->field_exists($table, $field1)) $dbman->add_field($table, $field1);
            if (!$dbman->field_exists($table, $field2)) $dbman->add_field($table, $field2);
            if (!$dbman->field_exists($table, $field3)) $dbman->add_field($table, $field3);
            if (!$dbman->field_exists($table, $field4)) $dbman->add_field($table, $field4);
            if (!$dbman->field_exists($table, $field5)) $dbman->add_field($table, $field5);
            if (!$dbman->field_exists($table, $field6)) $dbman->add_field($table, $field6);
        }
    }

    $table = new xmldb_table('learning_path_users_deleted');

    if ($oldversion < 2019061201){
        $field = new xmldb_field('pathid', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'enrolmentid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }
    return true;
}
<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

/**
 * @global moodle_database $DB
 * @param int $oldversion
 * @return bool
 */

function xmldb_local_socialwall_upgrade($oldversion)
{

    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2024102300){

        $table = new xmldb_table('local_social_wall_post');
        $field1 = new xmldb_field('id', XMLDB_TYPE_INTEGER, '10', null, true, true);
        $field2 = new xmldb_field('title', XMLDB_TYPE_TEXT, 'big', null, null, false, null, 'id');
        $field3 = new xmldb_field('type', XMLDB_TYPE_CHAR, '255', null, null, false, null, 'title');
        $field4 = new xmldb_field('link', XMLDB_TYPE_CHAR, '255', null, null, false, null, 'type');
        $field5 = new xmldb_field('mimetype', XMLDB_TYPE_CHAR, '255', null, null, false, null, 'link');
        $field6 = new xmldb_field('sync_status', XMLDB_TYPE_INTEGER, '2', null, 0, false, null, 'mimetype');
        $field7 = new xmldb_field('deleted', XMLDB_TYPE_INTEGER, '2', null, 0, false, null, 'sync_status');
        $field8 = new xmldb_field('post_updated', XMLDB_TYPE_INTEGER, '2', null, 0, false, null, 'deleted');
        $field9 = new xmldb_field('created_by', XMLDB_TYPE_CHAR, '45', null, true, true);
        $field10 = new xmldb_field('created', XMLDB_TYPE_CHAR, '45', null, true, true);
        $field11 = new xmldb_field('updated', XMLDB_TYPE_CHAR, '45', null, true, true);



        if (!$dbman->table_exists('local_social_wall_post')) {
            $table->addField($field1);
            $table->addField($field2);
            $table->addField($field3);
            $table->addField($field4);
            $table->addField($field5);
            $table->addField($field6);
            $table->addField($field7);
            $table->addField($field8);
            $table->addField($field9);
            $table->addField($field10);
            $table->addField($field11);

            $table->add_key('primary', XMLDB_KEY_PRIMARY, array('id'));

            $dbman->create_table($table);
        } else {
            if (!$dbman->field_exists($table, $field1)) $dbman->add_field($table, $field1);
            if (!$dbman->field_exists($table, $field2)) $dbman->add_field($table, $field2);
            if (!$dbman->field_exists($table, $field3)) $dbman->add_field($table, $field3);
            if (!$dbman->field_exists($table, $field4)) $dbman->add_field($table, $field4);
            if (!$dbman->field_exists($table, $field5)) $dbman->add_field($table, $field5);
            if (!$dbman->field_exists($table, $field6)) $dbman->add_field($table, $field6);

            if (!$dbman->field_exists($table, $field7)) $dbman->add_field($table, $field7);
            if (!$dbman->field_exists($table, $field8)) $dbman->add_field($table, $field8);
            if (!$dbman->field_exists($table, $field9)) $dbman->add_field($table, $field9);
            if (!$dbman->field_exists($table, $field10)) $dbman->add_field($table, $field10);
            if (!$dbman->field_exists($table, $field11)) $dbman->add_field($table, $field11);
        }
    }

    if ($oldversion < 2024110518){
        $table = new xmldb_table('local_social_wall_post');
        $field = new xmldb_field('companyid', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'updated');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }

    if ($oldversion < 2024110815){
        $table = new xmldb_table('local_social_wall_post_nodes');
        $field = new xmldb_field('companyid', XMLDB_TYPE_INTEGER, '10', null, null, false, null, 'updated');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
    }
    
    return true;
}

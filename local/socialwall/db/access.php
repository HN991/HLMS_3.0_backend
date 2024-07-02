<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = array(
    'local/socialwall:manage' => array(
        'riskbitmask' => RISK_DATALOSS,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => array(
            'guest'          => CAP_PREVENT,
            'student'        => CAP_PREVENT,
            'teacher'        => CAP_PREVENT,
            'editingteacher' => CAP_PREVENT,
            'coursecreator'  => CAP_PREVENT,
            'manager'        => CAP_ALLOW
        ),
    ),
);


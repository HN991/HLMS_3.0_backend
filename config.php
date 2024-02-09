<?php  // Moodle configuration file

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = 'mysqli';
$CFG->dblibrary = 'native';
$CFG->dbhost    = 'localhost';
$CFG->dbname    = 'iomad_new';
$CFG->dbuser    = 'sys_user';
$CFG->dbpass    = '19880624';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = array (
  'dbpersist' => 0,
  'dbport' => '',
  'dbsocket' => '',
  'dbcollation' => 'utf8mb4_0900_ai_ci',
);

// $CFG->wwwroot   = 'http://146.190.96.85/iomad-IOMAD';
$CFG->wwwroot   = 'http://localhost/LMS_3.0_backend';
$CFG->dataroot  = '/var/www/html/iomad';
$CFG->admin     = 'admin';
//$CFG->sslproxy = true;
$CFG->directorypermissions = 0777;

require_once(__DIR__ . '/lib/setup.php');
<?php  // Moodle configuration file

unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = 'mysqli';
$CFG->dblibrary = 'native';
$CFG->dbhost    = 'localhost';
$CFG->dbname    = 'lms_headstart';
$CFG->dbuser    = 'root';
$CFG->dbpass    = 'Nuw@789qwer';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = array (
  'dbpersist' => 0,
  'dbport' => '',
  'dbsocket' => '',
  'dbcollation' => 'utf8mb4_0900_ai_ci',
);

// $CFG->wwwroot   = 'http://146.190.96.85/iomad-IOMAD';
$CFG->wwwroot   = 'https://hslmsnew.headstartcloud.com';
//$CFG->wwwroot   = 'https://jatnew.headstartcloud.com';

$CFG->dataroot  = '/var/www/moodledata';
$CFG->admin     = 'admin';
$CFG->sslproxy = true;
$CFG->directorypermissions = 0777;

require_once(__DIR__ . '/lib/setup.php');

// There is no php closing tag in this file,
// it is intentional because it prevents trailing whitespace problems!

// @error_reporting(E_ALL | E_STRICT); 
// @ini_set('display_errors', '1');    
// $CFG->debug = (E_ALL | E_STRICT);   
// $CFG->debugdisplay = 1;           

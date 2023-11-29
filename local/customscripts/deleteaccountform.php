<?php
defined('MOODLE_INTERNAL') || die;
require_once($CFG->libdir.'/formslib.php');
global $DB, $USER;
class course_mappingform extends moodleform {
    // Define the form
    function definition() {
		  global $CFG,$DB,$USER, $TEXTAREA_OPTIONS;		
		  $mform =& $this->_form;

      $mform->addElement('textarea', 'userid', 'Enter User Email OR ID', 'wrap="virtual" rows="20" cols="60"');
      $mform->addRule('userid', 'User ID are messing', 'required', null, 'client');
      $mform->setType('userid', PARAM_MULTILANG);
      $mform->addElement('advcheckbox', 'audit', 'Audit', ' ',array('group' => 1), array(0, 1));
      $mform->setDefault('audit', 1);


      //$mform->addElement('text', 'days', 'days'); 

      $mform->addElement('hidden', 'id'); 
      $mform->setType('region', PARAM_MULTILANG); 
      $this->add_action_buttons(false, "Run");   

    }
}
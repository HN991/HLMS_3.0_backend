<?php
defined('MOODLE_INTERNAL') || die;
require_once($CFG->libdir.'/formslib.php');
global $DB, $USER;
$systemcontext = get_context_instance(CONTEXT_SYSTEM);

class course_mappingform extends moodleform {
    // Define the form
    function definition() {
		global $CFG,$DB,$USER, $TEXTAREA_OPTIONS;		
		$mform =& $this->_form;
        $getcourse = $DB->get_records_sql("SELECT * FROM {course} ORDER BY fullname ASC");
    	$arr_course = array("Select");
        foreach($getcourse as $key => $course){
            $arr_course[$key] = $course->fullname;
		}
                                                         
		$areanames = array();                                                                                                       
		foreach ($getcourse as $key => $course) {                                                                          
   		 $areanames[$key] = $course->fullname;                                                                 
		}                                                                                                                           
     	 $options = array(                                                                                                           
        'multiple' => true,                                                  
     	'noselectionstring' => "All Course",                                                                
		);         
    $mform->addElement('text', 'abouttitle', 'About Title', 'maxlength="254" size="50" '); 
    $mform->addElement('editor', 'abouttext', 'About Section'); 

   // $mform->addElement('file', 'attachment', get_string('attachment', 'forum'));
   $imageoverviewfilesoptions = Array ( "maxfiles" => 4, "maxbytes" => 0, "subdirs" => 0, "accepted_types" => Array (".jpg", ".gif", ".png" ), "context" => $systemcontext );
    $mform->addElement('filemanager', 'aboutimage', 'Add About Image', null, $imageoverviewfilesoptions);
    $mform->addElement('filemanager', 'sliderimages', 'Add Slider Images', null, $imageoverviewfilesoptions);
/*    $mform->addElement('filemanager', 'bannerimage2', 'Banner Image 2', null, $imageoverviewfilesoptions);
    $mform->addElement('filemanager', 'bannerimage3', 'Banner Image 3', null, $imageoverviewfilesoptions);*/
    $mform->addElement('hidden', 'id');    
    $mform->setType('region', PARAM_MULTILANG); 
       $this->add_action_buttons(false, "SAVE");   

    }
	

}
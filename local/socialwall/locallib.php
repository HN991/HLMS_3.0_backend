

<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

require_once("$CFG->libdir/formslib.php");
;
class  socialwall_form extends moodleform {
    //Add elements to form

    public function definition() {
        global $CFG;

        $mform = $this->_form; // Don't forget the underscore!

        $mform->addElement('text', "wall_tagline_1" , 'Tag Line 1', 'wrap="virtual" style="width:100%;"' );
        $mform->setType('wall_tagline_1', PARAM_TEXT);
        $mform->addElement('text', "wall_tagline_2" , 'Tag Line 2', 'wrap="virtual" style="width:100%;"' );
        $mform->setType('wall_tagline_2', PARAM_TEXT);
        $mform->addElement('filemanager', 'wallbanners', 'Add Wall Background Images', null,
            array('subdirs' => 0, 'maxbytes' => 10000000, 'areamaxbytes' => 10000000, 'maxfiles' => 5,
                'accepted_types' => array('image')));


        $buttonarray[] = &$mform->createElement('submit', 'submit','SAVE CHANGES','class="submit btn btn-primary"');
        $buttonarray[] = &$mform->createElement('reset', 'resetbutton', 'RESET','class="reset btn btn-primary"');
        $mform->addGroup($buttonarray, 'buttonar', '', array(' '), false);
    }

    //Custom validation should be added here
    function validation($data, $files) {
        return array();
    }
}




?>

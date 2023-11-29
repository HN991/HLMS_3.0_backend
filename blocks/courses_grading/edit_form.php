<?php

class block_utrains_companies_carousel_edit_form extends block_edit_form
{
    protected function specific_definition($mform)
    {
      global $CFG;
        $mform->addElement('header', 'config_header', 'Why Us blocks Setting');

        // Title
        $mform->addElement('text', 'config_title', 'Title');
        $mform->setDefault('config_title', 'Add tittle');
        $mform->setType('config_title', PARAM_RAW);

        // Description 
        $mform->addElement('editor', 'config_title_desc', 'Title Description');
        $mform->setType('config_title_desc', PARAM_RAW);

        $mform->addElement('editor', 'config_card_one', 'Card One');
        $mform->setType('config_card_one', PARAM_RAW);

        $mform->addElement('editor', 'config_card_two', 'Card two');
        $mform->setType('config_card_two', PARAM_RAW);

        $mform->addElement('editor', 'config_card_three', 'Card Three');
        $mform->setType('config_card_three', PARAM_RAW);
        
        $mform->addElement('editor', 'config_card_four', 'Card Four');
        $mform->setType('config_card_four', PARAM_RAW);
        
        $mform->addElement('editor', 'config_card_five', 'Card Five');
        $mform->setType('config_card_five', PARAM_RAW);
        
        $mform->addElement('editor', 'config_card_six', 'Card Six');
        $mform->setType('config_card_six', PARAM_RAW);
        include($CFG->dirroot . '/theme/edumy/ccn/block_handler/edit.php'); //add css section block
    }

}

<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Edit/create group
 *
 * @package    local_iomadlearninpath
 * @copyright  2018 Howard Miller (howardsmiller@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_iomad_learningpath\forms;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use moodleform;

class editgroup_form extends moodleform {

    /**
     * Usual form definition stuff
     */
    public function definition() {
        global $CFG;

        $mform = $this->_form;

        // Learning Path Id
        $mform->addElement('hidden', 'learningpath');
        $mform->setType('learningpath', PARAM_INT);

        // Group id
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        // Group name
       // $mform->addElement('text', 'name', 'Schedule Code', ['placeholder' => 'Enter course schedule here...']);

        $mform->addElement('text', 'name', get_string('groupname', 'local_iomad_learningpath'), ['placeholder' => 'Enter milestone name here...','size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addHelpButton('name', 'groupname', 'local_iomad_learningpath');
        $mform->addRule('name', get_string('required'), 'required');
        
        //$mform->addElement('selectyesno', 'sequence', get_string('sequential', 'local_iomad_learningpath'));
        $mform->addElement('hidden', 'sequence', '0');


        
        $mform->addElement('text', 'duration', 'Duration', 'maxlength="3" size="2" minlength="1"');
        $mform->setType('duration', PARAM_TEXT);
        $mform->addRule('duration', 'Missing Duration', 'required', null, 'server');
        $mform->addRule('duration', 'Duration must be numeric', 'numeric', null, 'server');    
        
        // Buttons
        $this->add_action_buttons();
    }

}

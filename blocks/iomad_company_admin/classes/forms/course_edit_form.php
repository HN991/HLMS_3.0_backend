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
 * @package   block_iomad_company_admin
 * @copyright 2021 Derick Turner
 * @author    Derick Turner
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_iomad_company_admin\forms;

defined('MOODLE_INTERNAL') || die;

require_once($CFG->dirroot.'/course/classes/category.php');

use \iomad;
use \company;
use \moodle_url;
use \moodleform;
use \context_system;
use \context_coursecat;
use \DateTime;
use \core_course;
use \core_course_category;


class course_edit_form extends moodleform {
    protected $title = '';
    protected $description = '';
    protected $selectedcompany = 0;
    protected $context = null;

    public function __construct($actionurl, $companyid, $editoroptions) {
        global $CFG, $DB;

        $this->selectedcompany = $companyid;
        $this->context = context_coursecat::instance($CFG->defaultrequestcategory);
        $this->editoroptions = $editoroptions;
        $this->companyrec = $DB->get_record('company', array('id' => $companyid));
        $this->category = $DB->get_records('course_categories', array('companyid' => $companyid));

        parent::__construct($actionurl);
    }

    public function definition() {
        global $CFG;

        $mform =& $this->_form;
           $mform->addElement('html', '<style>.fdescription{display: none;}</style>');
       $mform->addElement('html', '<style>.text-danger{display: none;}</style>');
   $mform->addElement('html', '<style>.fa-question-circle{display: none;}</style>');

    
        $mform->addElement('html', '<style>.fa-question-circle{display: none;}</style>');
       $mform->addElement('html', '<style>.btn-primary {
        color: #fff;
        background-color: #7F2877 !important;
        border-color: #7F2877 !important;
    }</style>');
        $mform->addElement('html', '<section class="content">
        <div class="container-fluid">
         
            
            <div class="col-md-11">
              <div class="card card-warning">
                <div class="card-header"  style="background-color: #ced4da">
                  <h3 class="card-title">Create a course</h3>
                </div>
                <div class="card-body">
                  <form>');

                  $mform->addElement('html',  '<div class="row"><div class="col-sm-6"><div class="form-group">');

                  $mform->addElement('html','<label>'. get_string('fullnamecourse').'&nbsp;<span style="color: red;">*</span>
                  </label>');

                                $mform->addElement('text', 'fullname', get_string('fullnamecourse'),
                                'maxlength="100" size="50"');
                                $mform->addHelpButton('fullname', 'fullnamecourse');
                                $mform->addRule('fullname', get_string('missingfullname'), 'required', null, 'client');
                                $mform->setType('fullname', PARAM_MULTILANG);
                               
                        $mform->addElement('html', '</div>');
                        $mform->addElement('html', '<div class="form-group">');

                        $mform->addElement('html','<label>'. get_string('shortnamecourse').'&nbsp;<span style="color: red;">*</span></label>');

                                $mform->addElement('text', 'shortname', get_string('shortnamecourse'),
                                'maxlength="100" size="50"');
                                $mform->addHelpButton('shortname', 'shortnamecourse');
                                $mform->addRule('shortname', get_string('missingshortname'), 'required', null, 'client');
                                $mform->setType('shortname', PARAM_MULTILANG);

                        $mform->addElement('html', '</div>');

                       

                        // foreach ($this->category as $key => $cat){
                          
                        //     $selectcat[$key] = $cat->name;
                           
                        // }

                        $mform->addElement('html', '<div class="form-group">');
                        $mform->addElement('html','<label>Category Name &nbsp;<span style="color: red;">*</span></label>');
                        
                        $displaylist = core_course_category::make_categories_list('moodle/course:create');
                        $mform->addElement('autocomplete', 'category', get_string('coursecategory'), $displaylist);
                        $mform->addRule('category', null, 'required', null, 'client');                        
                        $mform->addHelpButton('category', 'coursecategory');
                        $mform->addElement('html', '</div>');



                        $mform->addElement('html', '<div class="form-group">');
                        
                                $selectarray = array();
                                $plugins = enrol_get_plugins(true);
                                if (!empty($plugins['self'])) {
                                    $selectarray[0] = get_string('selfenrolled', 'block_iomad_company_admin');
                                }
                                $selectarray[1] = get_string('enrolled', 'block_iomad_company_admin');
                                // Create course as self enrolable.
                                if (iomad::has_capability('block/iomad_company_admin:edit_licenses', context_system::instance())) {
                                    $selectarray[2] = get_string('licensedcourse', 'block_iomad_company_admin');
                                }

                                $mform->addElement('html','<label>'. get_string('enrolcoursetype', 'block_iomad_company_admin').'</label>');


                                $select = &$mform->addElement('select', 'selfenrol',
                                                    get_string('enrolcoursetype', 'block_iomad_company_admin'),
                                                    $selectarray);

                                // $mform->addElement('html','<label>'. get_string('enrolcoursetype', 'block_iomad_company_admin').'</label>');
                                // $mform->addElement('html','<select class="form-control" name="selfenrol" id="id_selfenrol">');
                                //     foreach ($selectarray as $key => $value){
                                //         $mform->addElement('html','<option value="'.$key.'">'.$value.'</option>');
                                //     }
                                // $mform->addElement('html','</select>');
                        
                                $mform->addHelpButton('selfenrol', 'enrolcourse', 'block_iomad_company_admin');
                                // $select->setSelected('no');

                        $mform->addElement('html', '</div>');
                        $mform->addElement('html', '<div class="form-group">');
                        
                                $mform->addElement('html','<label>'. get_string('coursesummary').'</label>');
                                $mform->addElement('editor', 'summary_editor',
                                get_string('coursesummary'), null, $this->editoroptions) ;
                                $mform->addHelpButton('summary_editor', 'coursesummary');
                                $mform->setType('summary_editor', PARAM_RAW);
                        //$mform->addElement('html', '</div>');
                       
                        $mform->addElement('html', '</div></div>');


                        $mform->addElement('html',  '<div class="col-sm-6"><div class="form-group">');

                            $mform->addElement('html','<label>'. get_string('startdate').'</label>');
                            $mform->addElement('date_time_selector', 'startdate', get_string('startdate'));
                            $mform->addHelpButton('startdate', 'startdate');
                            $date = (new DateTime())->setTimestamp(usergetmidnight(time()));
                            $date->modify('+1 day');
                            $mform->setDefault('startdate', $date->getTimestamp());

                        $mform->addElement('html', '</div>');


                        $mform->addElement('html',  '<div class="form-group">');

                        $mform->addElement('html','<label>'. get_string('enddate').'</label>');

                          $mform->addElement('date_time_selector', 'enddate', get_string('enddate'), array('optional' => true));
                          $mform->addHelpButton('enddate', 'enddate');

                            // Add custom fields to the form.
                            $handler = core_course\customfield\course_handler::create();
                            $handler->set_parent_context(context_coursecat::instance($this->companyrec->category)); // For course handler only.
                            $handler->instance_form_definition($mform, 0);


                        $mform->addElement('html', '</div>');



                          if ($overviewfilesoptions = course_overviewfiles_options($course)) {
                                $mform->addElement('filemanager', 'overviewfiles_filemanager', get_string('courseoverviewfiles'), null, $overviewfilesoptions);
                                $mform->addHelpButton('overviewfiles_filemanager', 'courseoverviewfiles');
                                $summaryfields .= ',overviewfiles_filemanager';
                            }

                            if (!empty($course->id) and !has_capability('moodle/course:changesummary', $coursecontext)) {
                                // Remove the description header it does not contain anything any more.
                                $mform->removeElement('descriptionhdr');
                                $mform->hardFreeze($summaryfields);
                            }


                        $mform->addElement('html', '</div></div>');
                        $mform->addElement('html', '<div class="col-sm-12"><div class="form-group">');    
                        $mform->addElement('html', '<div class="card-footer">');

                        $buttonarray = array();

                        
                        $buttonarray[] = &$mform->createElement('submit', 'submitbutton',
                                            get_string('createcourse', 'block_iomad_company_admin'));
                        $buttonarray[] = &$mform->createElement('submit', 'submitandviewbutton',
                                            get_string('createandvisitcourse', 'block_iomad_company_admin'));
                        $buttonarray[] = &$mform->createElement('cancel');
                        $mform->addGroup($buttonarray, 'buttonar', '', array(' '), false);
                        $mform->closeHeaderBefore('buttonar');
                        $mform->addElement('html', '</div></div>');
                        $mform->addElement('html', ' </div>');

                       
                                $mform->addElement('html', ' </div>');
                                $mform->addElement('html', '</div>
                                </form>
                              </div>
                            </div>
                            </div>
                          
                            </div>
                            </div>');
        
    //    $mform->addElement('html', '<style>.page-context-header{padding-left: 289px;}</style>');
    //    $mform->addElement('html', '<style>.fdescription{display: none;}</style>');
    //    $mform->addElement('html', '<style>.text-danger{display: none;}</style>');
    //    $mform->addElement('html', '<style>.fa-question-circle{display: none;}</style>');

    //     $mform->addElement('html', '<div class="container"><div class="row"><div class="col-6">');
    //     $mform->addElement('html', ' <div class="form-group">');

    //     $mform->addElement('html', '<br>');

    

    //     $mform->addElement('text', 'fullname',  '<p style="color:red;">'.get_string('fullnamecourse').'&nbsp;*</p>',
    //                         'maxlength="254" size="50"');
    //     $mform->addHelpButton('fullname', 'fullnamecourse');
    //     $mform->addRule('fullname', get_string('missingfullname'), 'required', null, 'client');
    //     $mform->setType('fullname', PARAM_MULTILANG);

    //     $mform->addElement('text', 'shortname', '<p style="color:red;">'.get_string('shortnamecourse').'&nbsp;*</p>',
    //                         'maxlength="100" size="20"');
    //     $mform->addHelpButton('shortname', 'shortnamecourse');
    //     $mform->addRule('shortname', get_string('missingshortname'), 'required', null, 'client');
    //     $mform->setType('shortname', PARAM_MULTILANG);



    //     $selectarray = array();
    //     $plugins = enrol_get_plugins(true);
    //     if (!empty($plugins['self'])) {
    //         $selectarray[0] = get_string('selfenrolled', 'block_iomad_company_admin');
    //     }
    //     $selectarray[1] = get_string('enrolled', 'block_iomad_company_admin');

    //     // Create course as self enrolable.
    //     if (iomad::has_capability('block/iomad_company_admin:edit_licenses', context_system::instance())) {
    //         $selectarray[2] = get_string('licensedcourse', 'block_iomad_company_admin');
    //     }
    //     $select = &$mform->addElement('select', 'selfenrol',
    //                         get_string('enrolcoursetype', 'block_iomad_company_admin'),
    //                         $selectarray);

    //     $mform->addHelpButton('selfenrol', 'enrolcourse', 'block_iomad_company_admin');
    //     $select->setSelected('no');




    //     // $mform->addElement('editor', 'summary_editor',
    //     //                     get_string('coursesummary'), null, $this->editoroptions);
    //     // $mform->addHelpButton('summary_editor', 'coursesummary');
    //     // $mform->setType('summary_editor', PARAM_RAW);

    //     $mform->addElement('html', '</div></div>');
    //     $mform->addElement('html', '<div class="col"><div class="form-group">');

    //     $mform->addElement('date_time_selector', 'startdate', get_string('startdate'));
    //     $mform->addHelpButton('startdate', 'startdate');
    //     $date = (new DateTime())->setTimestamp(usergetmidnight(time()));
    //     $date->modify('+1 day');
    //     $mform->setDefault('startdate', $date->getTimestamp());

    //     $mform->addElement('date_time_selector', 'enddate', get_string('enddate'), array('optional' => true));
    //     $mform->addHelpButton('enddate', 'enddate');

    //     // Add custom fields to the form.
    //     $handler = core_course\customfield\course_handler::create();
    //     $handler->set_parent_context(context_coursecat::instance($this->companyrec->category)); // For course handler only.
    //     $handler->instance_form_definition($mform, 0);

    //     $mform->addElement('html', '</div></div></div></div>');

    //     // Add action buttons.
    //     $buttonarray = array();
    //     $buttonarray[] = &$mform->createElement('submit', 'submitbutton',
    //                         get_string('createcourse', 'block_iomad_company_admin'));
    //     $buttonarray[] = &$mform->createElement('submit', 'submitandviewbutton',
    //                         get_string('createandvisitcourse', 'block_iomad_company_admin'));
    //     $buttonarray[] = &$mform->createElement('cancel');
    //     $mform->addGroup($buttonarray, 'buttonar', '', array(' '), false);
    //     $mform->closeHeaderBefore('buttonar');

       
    }

    public function get_data() {
        $data = parent::get_data();
        if ($data) {
            $data->title = '';
            $data->description = '';

            if ($this->title) {
                $data->title = $this->title;
            }

            if ($this->description) {
                $data->description = $this->description;
            }
        }
        return $data;
    }

    // Perform some extra moodle validation.
    public function validation($data, $files) {
        global $DB, $CFG;

        $errors = parent::validation($data, $files);
        if ($foundcourses = $DB->get_records('course', array('shortname' => $data['shortname']))) {
            if (!empty($data['id'])) {
                unset($foundcourses[$data['id']]);
            }
            if (!empty($foundcourses)) {
                foreach ($foundcourses as $foundcourse) {
                    $foundcoursenames[] = $foundcourse->fullname;
                }
                $foundcoursenamestring = implode(',', $foundcoursenames);
                $errors['shortname'] = get_string('shortnametaken', '', $foundcoursenamestring);
            }
        }

        return $errors;
    }
}

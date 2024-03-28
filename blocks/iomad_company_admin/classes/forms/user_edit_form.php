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

use \company;
use \iomad;

//class user_edit_form extends company_moodleform {
class user_edit_form extends \moodleform {

    protected $title = '';
    protected $description = '';
    protected $context = null;
    protected $courseselector = null;
    protected $company = null;
    protected $departmentid = 0;
    protected $companyname = '';
    protected $licenseid = 0;
    protected $licensecourses = array();

    public function __construct($actionurl, $companyid, $departmentid, $licenseid=0) {
        global $CFG, $USER;

        $this->selectedcompany = $companyid;
        $this->departmentid = $departmentid;
        $this->licenseid = $licenseid;
        $company = new company($this->selectedcompany);
        $this->company = $company;
        $this->companyname = $company->get_name();
        $parentlevel = company::get_company_parentnode($company->id);
        $this->companydepartment = $parentlevel->id;
        $systemcontext = \context_system::instance();

        if (\iomad::has_capability('block/iomad_company_admin:edit_all_departments', $systemcontext)) {
            $userhierarchylevel = $parentlevel->id;
        } else {
            $userlevel = $company->get_userlevel($USER);
            $userhierarchylevel = key($userlevel);
        }

        $this->subhierarchieslist = company::get_all_subdepartments($userhierarchylevel);
        if ($this->departmentid == 0) {
            $departmentid = $userhierarchylevel;
        } else {
            $departmentid = $this->departmentid;
        }
        $this->userdepartment = $userhierarchylevel;
        $this->companycourses = $this->company->get_menu_courses(true, true);
        $this->context = \context_coursecat::instance($CFG->defaultrequestcategory);

        parent::__construct($actionurl);
    }

    public function definition() {
        global $CFG, $DB, $output;

$systemcontext = \context_system::instance();
$mform =& $this->_form;
$mform->addElement('hidden', 'companyid', $this->selectedcompany);
$mform->setType('companyid', PARAM_INT);
$necessarynames = useredit_get_required_name_fields();
$mform->addElement('html', '<style>.fdescription{display: none;}</style>');
$mform->addElement('html', '<style>.text-danger{display: none;}</style>');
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
                <div class="card-header" style="background-color: #ced4da">
                  <h3 class="card-title">Create User</h3>
                </div>
                <div class="card-body">
                  <form>
                    <div class="row">
                      <div class="col-sm-6">
                        <div class="form-group">');
                        foreach ($necessarynames as $necessaryname) {
                           // $mform->addElement('html', '<label>'.get_string($necessaryname).'</label>');
                            //$mform->addElement('html', '<input type="text" name ="'.$necessaryname.'" class="form-control" required placeholder="'.$necessaryname.'">');
                            $mform->addElement('text', $necessaryname, '<p>'.get_string($necessaryname).'&nbsp;*</p>',  'maxlength="100" size="30"');
            $mform->addRule($necessaryname, $strrequired, 'required', null, 'client');
            $mform->setType($necessaryname, PARAM_NOTAGS);
                
                        }
                        
                        if (!empty($CFG->emailchangeconfirmation) and !empty($user->preference_newemail)) {
                            $notice = get_string('auth_emailchangepending', 'auth_email', $user);
                            $notice .= '<br /><a href="edit.php?cancelemailchange=1&amp;id='.$user->id.'">'
                                    . get_string('auth_emailchangecancel', 'auth_email') . '</a>';
                            $mform->addElement('static', 'emailpending', '<p  style="color:red;">'.get_string('email').'&nbsp; *</p>', $notice);
                        } else {
                            $mform->addElement('text', 'email', '<p>'.get_string('email').'&nbsp; *</p>', 'maxlength="100" size="30"');
                            $mform->addRule('email', $strrequired, 'required', null, 'client');
                            $mform->setType('email', PARAM_EMAIL);
                        }

                        // if (!empty($CFG->emailchangeconfirmation) and !empty($user->preference_newemail)) {
                        //     $notice = get_string('auth_emailchangepending', 'auth_email', $user);
                        //     $notice .= '<br /><a href="edit.php?cancelemailchange=1&amp;id='.$user->id.'">'
                        //             . get_string('auth_emailchangecancel', 'auth_email') . '</a>';

                        //            $mform->addElement('html', '<label>'.get_string('email').'</label>');
                        //            $mform->addElement('html', '<input type="email" name ="emailpending" class="form-control" required placeholder="Email">');
                        //           $mform->addElement('static', 'emailpending', get_string('email'), $notice);
                        // } else {
                        //     $mform->addElement('html', '<label>'.get_string('email').'</label>');
                        //      $mform->addElement('html', '<input type="email" name ="email" class="form-control" required placeholder="Email">');
                        //     $mform->addElement('text', 'email', get_string('email'));
                        //     $mform->addRule('email', $strrequired, 'required', null, 'client');
                        //     $mform->setType('email', PARAM_EMAIL);
                        // }
                        //if (!empty($CFG->iomad_allow_username)) {
                            // $mform->addElement('text', 'username', get_string('username'), 'size="20"');

                            // $mform->addHelpButton('username', 'username', 'auth');
                            // $mform->setType('username', PARAM_RAW);
                            // $mform->disabledif('username', 'use_email_as_username', 'eq', 1);
                       // }
                        $mform->addElement('static', 'blankline', '', '');
                        // $mform->addElement('advcheckbox', 'use_email_as_username', get_string('iomad_use_email_as_username', 'local_iomad_settings'));
                        //     if (!empty($CFG->iomad_use_email_as_username)) {
                        //         $mform->setDefault('use_email_as_username', 1);
                        //     } else {
                        //         $mform->setDefault('use_email_as_username', 0);
                        //     }
                       
        
       
       
          $mform->addElement('html', '<div class="card-footer">');
    //if (!empty($CFG->iomad_allow_username)) {
                    $mform->addElement('text', 'username', get_string('username'), 'size="20"');
                    $mform->addHelpButton('username', 'username', 'auth');
                    $mform->setType('username', PARAM_RAW);
                    $mform->disabledif('username', 'use_email_as_username', 'eq', 1);
    // }

                if (!empty($CFG->passwordpolicy)) {
                    $mform->addElement('static', 'passwordpolicyinfo', '', print_password_policy());
                }
                $mform->addElement('passwordunmask', 'newpassword', get_string('newpassword'), 'size="20"');
                $mform->addHelpButton('newpassword', 'newpassword');
                $mform->setType('newpassword', PARAM_RAW);

                

        $mform->addElement('html', '</div></div></div>');


        $mform->addElement('html', '<div class="col-sm-6"><div class="form-group">');    
        $output->display_tree_selector_form_department_list($this->company, $mform);
        $managerarray = array();
        if (iomad::has_capability('block/iomad_company_admin:assign_department_manager', $systemcontext)) {
            $managerarray['0'] = get_string('user', 'block_iomad_company_admin');
            $managerarray['2'] = get_string('departmentmanager', 'block_iomad_company_admin');
        }
        if (iomad::has_capability('block/iomad_company_admin:assign_company_manager', $systemcontext)) {
            if (empty($managearray)) {
                $managerarray['0'] = get_string('user', 'block_iomad_company_admin');
            }
            $managerarray['1'] = get_string('companymanager', 'block_iomad_company_admin');
        }
        if (iomad::has_capability('block/iomad_company_admin:assign_company_reporter', $systemcontext)) {
            if (empty($managearray)) {
                $managerarray['0'] = get_string('user', 'block_iomad_company_admin');
            }
            $managerarray['4'] = get_string('companyreporter', 'block_iomad_company_admin');
        }
        // if (!empty($managerarray)) {
        //    // $mform->addElement('select', 'managertype', get_string('managertype', 'block_iomad_company_admin'), $managerarray, 0);
        //     $mform->addElement('html','<label>'.get_string('managertype', 'block_iomad_company_admin').'</label>');
        //     $mform->addElement('html','<select class="form-control" name="managertype" id="id_managertype">');
        //         foreach ($managerarray as $key => $value){
        //             $mform->addElement('html','<option value="'.$key.'">'.$value.'</option>');
        //         }
        //     $mform->addElement('html','</select>');
        // } else {
        //     $mform->addElement('hidden', 'managertype', 0);
        // }

          if (!empty($managerarray)) {
            $mform->addElement('select', 'managertype', get_string('managertype', 'block_iomad_company_admin'), $managerarray, 0);
        } else {
            $mform->addElement('hidden', 'managertype', 0);
        }

        $mform->addElement('static', 'blankline', '', '');
        // Deal with the educator role.
        if (!$CFG->iomad_autoenrol_managers) {
            $mform->addElement('selectyesno', 'educator', get_string('assigneducator', 'block_iomad_company_admin'));
            $mform->addHelpButton('educator', 'educator', 'block_iomad_company_admin');
        } else {
            $mform->addElement('hidden', 'educator', 0);
            $mform->setType('educator', PARAM_BOOL);
        }
        // Get global fields.
        if ($fields = $DB->get_records_sql("SELECT * FROM {user_info_field}
                                            WHERE categoryid NOT IN (
                                             SELECT profileid FROM {company})")) {
            // Display the header and the fields.
            foreach ($fields as $field) {
                require_once($CFG->dirroot.'/user/profile/field/'.$field->datatype.'/field.class.php');
                $newfield = 'profile_field_'.$field->datatype;
                $formfield = new $newfield($field->id);
                $formfield->edit_field($mform);
                $mform->setDefault($formfield->inputname, $formfield->field->defaultdata);
            }
        }
            // Get company category.
            if ($companyinfo = $DB->get_record('company', array('id' => $this->selectedcompany))) {
                // Get fields from company category.
                if ($fields = $DB->get_records('user_info_field', array('categoryid' => $companyinfo->profileid))) {
                    // Display the header and the fields.
                    foreach ($fields as $field) {
                        require_once($CFG->dirroot.'/user/profile/field/'.$field->datatype.'/field.class.php');
                        $newfield = 'profile_field_'.$field->datatype;
                        $formfield = new $newfield($field->id);
                        $formfield->edit_field($mform);
                        $mform->setDefault($formfield->inputname, $formfield->field->defaultdata);
                    }
                }
            }
            $mform->addElement('html', '</div></div>');
            $mform->addElement('html', '<div class="col-sm-12"><div class="form-group">');    
            $mform->addElement('html', '<div class="card-footer">');
            $buttonarray = array();
            $buttonarray[] = &$mform->createElement('submit', 'submitbutton',
                                get_string('createuseragain', 'block_iomad_company_admin'));
            $buttonarray[] = &$mform->createElement('submit', 'submitandback',
                                get_string('createuserandback', 'block_iomad_company_admin'));
            $buttonarray[] = &$mform->createElement('cancel');
            $mform->addGroup($buttonarray, 'buttonar', '', array(' '), 'style="background-color: #ced4da"');
            $mform->closeHeaderBefore('buttonar');
            $mform->addElement('html', '</div></div>');
            $mform->addElement('html', ' </div>');
                    $mform->addElement('html', '</div>
                    </form>
                  </div>
                </div>
                </div>
                </div>
                </div>');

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

            if ($this->courseselector) {
                $data->selectedcourses = $this->courseselector->get_selected_courses();
            }
        }
        return $data;
    }

    // Perform some extra moodle validation.
    /* copied from /user/edit_form.php */
    public function validation($usernew, $files) {
        global $CFG, $DB;

        $errors = parent::validation($usernew, $files);

        $usernew = (object)$usernew;
        //$usernew->username = trim($usernew->username);

        $user = $DB->get_record('user', array('id' => $usernew->id));

        // Validate email.
        if (empty($CFG->allowaccountssameemail) &&
            $DB->record_exists('user', array('email' => $usernew->email, 'mnethostid' => $CFG->mnet_localhost_id))) {
            $errors['email'] = get_string('emailexists');
        }

        if (empty($usernew->username)) {
            // Might be only whitespace.
            $errors['username'] = 'username cannot be empty';
        } else if (!$user or $user->username !== $usernew->username) {
           
            // Check new username does not exist.
            if ($DB->record_exists('user', array('username' => $usernew->username, 'mnethostid' => $CFG->mnet_localhost_id))) {
                $errors['username'] = "This username already exists, choose another";
            }
            // Check allowed characters.
            if ($usernew->username !== strtolower($usernew->username)) {
                $errors['username'] = "Only lowercase letters allowed";
            }
        }

        if (empty($usernew->newpassword)) {
            $errmsg = 'password cannot be empty';// Prevent eclipse warning.
                $errors['newpassword'] = $errmsg;
        }

        if (!empty($usernew->newpassword)) {
            $errmsg = ''; // Prevent eclipse warning.
            if (!check_password_policy($usernew->newpassword, $errmsg)) {
                $errors['newpassword'] = $errmsg;
            }
        }

        // if (!$user or (isset($usernew->email) && $user->email !== $usernew->email)) {
        //     if (!validate_email($usernew->email)) {
        //         $errors['email'] = 'inavlide email';
        //     } else if (empty($CFG->allowaccountssameemail)
        //             and $DB->record_exists('user', array('email' => $usernew->email, 'mnethostid' => $CFG->mnet_localhost_id))) {
        //         $errors['email'] = 'email already exists';
        //     }
        // }

        // It is insecure to send passwords by email without forcing them to be changed on first login.
        if (!$usernew->preference_auth_forcepasswordchange && $usernew->sendnewpasswordemails) {
            $errors['preference_auth_forcepasswordchange'] = get_string('sendemailsforcepasswordchange',
                                                                        'block_iomad_company_admin',
                                                             array('forcechange' => get_string('forcepasswordchange'),
                                                                   'sendemail' => get_string('sendnewpasswordemails',
                                                                   'block_iomad_company_admin')));
        }

        //  Check numbers of licensed courses against license.
        if (!empty($usernew->licenseid)) {
            $license = $DB->get_record('companylicense', array('id' => $usernew->licenseid));

            // Are we dealing with a program license?
            if (!empty($license->program)) {
                // If so the courses are not passed automatically.
                $usernew->licensecourses =  $DB->get_records_sql_menu("SELECT c.id, c.fullname FROM {companylicense_courses} clc
                                                                       JOIN {course} c ON (clc.courseid = c.id
                                                                       AND clc.licenseid = :licenseid)",
                                                                       array('licenseid' => $license->id));
            }

            if (!empty($usernew->licensecourses)) {
                if ($license = $DB->get_record('companylicense', array('id' => $usernew->licenseid))) {
                    if (count($usernew->licensecourses) + $license->used > $license->allocation) {
                        $errors['licensecourses'] = get_string('triedtoallocatetoomanylicenses', 'block_iomad_company_admin');
                    }
                } else {
                    $errors['licenseid'] = get_string('invalidlicense', 'block_iomad_company_admin');
                }
            }
        }
        return $errors;
    }

    public static function strtolower($text, $charset='utf-8') {
        $charset = self::parse_charset($charset);

        // Confirm mbstring can handle the charset.
        if (self::is_charset_supported($charset)) {
            return mb_strtolower($text ?? '', $charset);
        }

        // The mbstring extension cannot handle the charset. Convert to UTF-8.
        $convertedtext = self::convert($text, $charset, 'utf-8');
        $result = mb_strtolower($convertedtext);
        $result = self::convert($result, 'utf-8', $charset);
        return $result;
    }

}

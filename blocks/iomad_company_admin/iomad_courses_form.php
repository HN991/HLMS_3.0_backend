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

require_once('../../config.php');
require_once(dirname(__FILE__) . '/../../config.php'); // Creates $PAGE.
require_once(dirname('__FILE__').'/lib.php');
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->dirroot.'/user/filters/lib.php');
require_once($CFG->dirroot.'/blocks/iomad_company_admin/lib.php');

$companyid    = optional_param('companyid', 0, PARAM_INT);
$coursesearch      = optional_param('coursesearch', '', PARAM_TEXT);// Search string.
$courseid = optional_param('courseid', 0, PARAM_INT);
$update = optional_param('update', null, PARAM_ALPHA);
$license = optional_param('license', 0, PARAM_INT);
$shared = optional_param('shared', 0, PARAM_INT);
$validfor = optional_param('validfor', 0, PARAM_INT);
$warnnotstarted = optional_param('warnnotstarted', 0, PARAM_INT);
$warnexpire = optional_param('warnexpire', 0, PARAM_INT);
$warncompletion = optional_param('warncompletion', 0, PARAM_INT);
$notifyperiod = optional_param('notifyperiod', 0, PARAM_INT);
$expireafter = optional_param('expireafter', 0, PARAM_INT);
$hasgrade = optional_param('hasgrade', 1, PARAM_INT);
$deleteid = optional_param('deleteid', 0, PARAM_INT);
$confirm = optional_param('confirm', null, PARAM_ALPHANUM);
$edit = optional_param('edit', -1, PARAM_BOOL);

$params = array();

$params['companyid'] = $companyid;
$params['coursesearch'] = $coursesearch;
if ($courseid) {
    $params['courseid'] = $courseid;
}

// Deal with edit buttons.
if ($edit != -1) {
    $USER->editing = $edit;
}

$systemcontext = context_system::instance();
require_login();
iomad::require_capability('block/iomad_company_admin:viewcourses', $systemcontext);

if (iomad::has_capability('block/iomad_company_admin:managecourses', $systemcontext)
    || iomad::has_capability('block/iomad_company_admin:manageallcourses', $systemcontext)) {
    $canedit = true;
} else {
    $canedit = false;
}

if (iomad::has_capability('block/iomad_company_admin:manageallcourses', $systemcontext)) {
    $caneditall = true;
} else {
    $caneditall = false;
}

// Set the url.
$linkurl = new moodle_url('/blocks/iomad_company_admin/iomad_courses_form.php');
$linktext = get_string('iomad_courses_title', 'block_iomad_company_admin');

// Print the page header.
$PAGE->set_context($systemcontext);
$PAGE->set_url($linkurl);
$PAGE->set_pagelayout('custom');
$PAGE->set_title($linktext);
$PAGE->set_other_editing_capability('local/report_users:redocertificates');
$PAGE->set_other_editing_capability('block/iomad_company_admin:managecourses');
$PAGE->set_other_editing_capability('block/iomad_company_admin:manageallcourses');

// Set the page heading.
$PAGE->set_heading($linktext);

// Non boost theme edit buttons.
if ($canedit && $PAGE->user_allowed_editing()) {
    $buttons = $OUTPUT->edit_button($PAGE->url);
    $PAGE->set_button($buttons);
}

// Set the companyid
$mycompanyid = iomad::get_my_companyid($systemcontext, false);

// Is the users company set and no other company selected?
if (empty($companyid) && !empty($mycompanyid)) {
    $companyid = $mycompanyid;
    $params['companyid'] = $mycompanyid;
}

$company = new company($mycompanyid);

// Delete any valid courses.
if (!empty($deleteid)) {
    if (!$course = $DB->get_record('course', array('id' => $deleteid))) {
        print_error('invalidcourse');
    }
    if (confirm_sesskey() && $confirm == md5($deleteid)) {
        $destroy = optional_param('destroy', 0, PARAM_INT);
        // delete the course and all of the data.
        if (company::delete_course($companyid, $deleteid, $destroy)) {
            redirect($linkurl,
                get_string("deletecourse_successful", 'block_iomad_company_admin'),
                null,
                \core\output\notification::NOTIFY_SUCCESS);

        }
        die;
    } else {
        echo $OUTPUT->header();
        $confirmurl = new moodle_url('iomad_courses_form.php',
                                     array('confirm' => md5($deleteid),
                                           'deleteid' => $deleteid,
                                           'sesskey' => sesskey()
                                           ));
        $continue = new single_button($confirmurl, get_string('continue'), 'post', true);
        $destroyurl = new moodle_url('iomad_courses_form.php',
                                     array('confirm' => md5($deleteid),
                                           'deleteid' => $deleteid,
                                           'destroy' => true,
                                           'sesskey' => sesskey()
                                           ));
        $destroy = new single_button($destroyurl, get_string('destroy', 'block_iomad_company_admin'), 'post', true);
        $cancel = new single_button($linkurl, get_string('cancel'), 'post', true);

        $attributes = [
            'role'=>'alertdialog',
            'aria-labelledby'=>'modal-header',
            'aria-describedby'=>'modal-body',
            'aria-modal'=>'true'
        ];

        // Which message are we showing?
        if (iomad::has_capability('block/iomad_company_admin:destroycourses', $systemcontext)) {
            $message = get_string('deleteanddestroycoursesfull', 'block_iomad_company_admin', $course->fullname);
        } else {
            $message = get_string('deleteacoursesfull', 'block_iomad_company_admin', $course->fullname);
        }
        $confirmhtml = $OUTPUT->box_start('generalbox modal modal-dialog modal-in-page show', 'notice', $attributes);
        $confirmhtml .= $OUTPUT->box_start('modal-content', 'modal-content');
        $confirmhtml .= $OUTPUT->box_start('modal-header p-x-1', 'modal-header');
        $confirmhtml .= html_writer::tag('h4', get_string('confirm'));
        $confirmhtml .= $OUTPUT->box_end();
        $attributes = [
            'role'=>'alert',
            'data-aria-autofocus'=>'true'
        ];
        $confirmhtml .= $OUTPUT->box_start('modal-body', 'modal-body', $attributes);
        $confirmhtml .= html_writer::tag('p', $message);
        $confirmhtml .= $OUTPUT->box_end();
        $confirmhtml .= $OUTPUT->box_start('modal-footer', 'modal-footer');
        if (iomad::has_capability('block/iomad_company_admin:destroycourses', $systemcontext)) {
            $confirmhtml .= html_writer::tag('div', $OUTPUT->render($continue) . $OUTPUT->render($destroy) . $OUTPUT->render($cancel), array('class' => 'buttons'));
        } else {
            $confirmhtml .= html_writer::tag('div', $OUTPUT->render($continue) . $OUTPUT->render($cancel), array('class' => 'buttons'));
        }
        $confirmhtml .= $OUTPUT->box_end();
        $confirmhtml .= $OUTPUT->box_end();
        $confirmhtml .= $OUTPUT->box_end();

        echo $confirmhtml;
        echo $OUTPUT->footer();
        die;
    }
}
$baseurl = new moodle_url(basename(__FILE__), $params);
$returnurl = $baseurl;

$mform = new iomad_course_search_form($baseurl, $params);
$mform->set_data($params);

echo $OUTPUT->header();

// Get the list of companies and display it as a drop down select..
if(is_siteadmin()){
$companyids = company::get_companies_select(false);
if ($caneditall) {
    $companyids = [
            'none' => get_string('nocompany', 'block_iomad_company_admin'),
            'all' => get_string('allcourses', 'block_iomad_company_admin')
    ] + $companyids;
}

$companyselect = new single_select($linkurl, 'companyid', $companyids, $companyid);
$companyselect->label = get_string('filtercompany', 'block_iomad_company_admin');
echo html_writer::start_tag('div', array('class' => 'reporttablecontrolscontrol'));
if ($canedit) {
    echo html_writer::tag('div', $OUTPUT->render($companyselect), array('id' => 'iomad_company_selector')).'</br>';
}
echo html_writer::start_tag('div', array('class' => 'searchcourseform'));
echo html_writer::end_tag('div');
echo html_writer::end_tag('div');
}
$mform->display();
echo html_writer::start_tag('div', array('class' => 'iomadclear'));


//$table = new \block_iomad_company_admin\tables\iomad_courses_table('iomad_courses_table');

if ($companyid == 'all') {
    $companyid = 0;
}

$companysql = " 1 = 1";
$searchsql = "";
$autoselect = "";
$autofrom = "";
if (!empty($companyid)) {
    if ($companyid == "none") {
        $companysql = " c.id NOT IN (SELECT courseid FROM {company_course}) ";
    } else {
        $companysql = " (c.id IN (
                          SELECT courseid FROM {company_course}
                          WHERE companyid = :companyid)
                         OR ic.shared = 1) ";
        $autoselect = ", cca.autoenrol AS autoenrol";
        $autofrom = " LEFT JOIN {company_course_autoenrol} cca ON (ic.courseid = cca.courseid AND cca.companyid = " . $companyid . ")";
    }
}

if (!empty($coursesearch)) {
    if (!empty($companysql)) {
        $searchsql = " AND ";
    }
    $searchsql .= $DB->sql_like('c.fullname', ':coursesearch', false, false);
    $params['coursesearch'] = "%" . $params['coursesearch'] ."%";
    $params['coursesearchtext'] = $coursesearch;
}

// Set up the SQL for the table.
$selectsql = "select ic.id,
              c.id AS courseid,
              c.fullname AS coursename,
              ic.licensed,
              ic.shared,
              ic.warnnotstarted,
              '$companyid' AS companyid
              $autoselect";

$fromsql = "from {iomad_courses} ic JOIN {course} c ON (ic.courseid = c.id) $autofrom ";
$wheresql = "where $companysql $searchsql";
$sqlparams = $params;

$courses = $DB->get_records_sql($selectsql . ' ' . $fromsql. ' ' . $wheresql, $sqlparams);
$button1Styles = 'background-color: #ecf0f3;height: 53px;margin-bottom: 15px;border-radius: 2px;border: 1px solid #ddd;text-align:left';
$buttonStyles = 'background-color: #751d7a; color: white; border-radius: 2px; height: 42px;';
$imageUrl = $CFG->wwwroot .'/blocks/iomad_company_admin/pix/detail-img-preview.jpg';
$pStyles = 'color: white; margin-bottom: 5px';

// Start the row container
$rowContainer = html_writer::start_tag('div', ['class' => 'row']);

// Start the left column container
$leftColumnContainer = html_writer::start_tag('div', ['class' => 'col-md-8 mt-5']);
$leftColumnContainer .= html_writer::start_tag('div', ['class' => 'row']);

foreach ($courses as $course) {
    // Generate each button within the left column
    $leftColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-4 pl-2 pr-2']);
    $leftColumnContainer .= html_writer::tag('button', $course->coursename, ['class' => 'btn btn-block coursename','id'=>$course->courseid,'style'=>$button1Styles]);
    $leftColumnContainer .= html_writer::end_tag('div');
}

$leftColumnContainer .= html_writer::end_tag('div');
$leftColumnContainer .= html_writer::end_tag('div');

// Start the right column container
$rightColumnContainer = html_writer::start_tag('div', ['class' => 'col-md-4 p-5']);
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-12', 'style' => 'background-color:#C6C6C6;height: 102%']);
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'row justify-content-center p-3']);
$rightColumnContainer .= html_writer::tag('img', '', ['src' => $imageUrl, 'alt' => 'Course Image', 'class' => 'img-fluid mb-3','id'=>'courseimage','width' => '320',
'height' => '165']);
$rightColumnContainer .= html_writer::end_tag('div');

$rightColumnContainer .= html_writer::tag('h6', 'Please Select a Course',['class'=>'select-course','style' => 'text-align:center;color:white']);
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'row justify-content-center']);
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-12 pl-6 course-details','style'=>'display: none']);
$rightColumnContainer .= html_writer::tag('p', 'Title :',['style' => $pStyles,'class'=> 'title']);
$rightColumnContainer .= html_writer::tag('p', 'Description :',['style' => $pStyles,'class'=> 'description']);
$rightColumnContainer .= html_writer::tag('p', 'Access Method :',['style' => $pStyles,'class'=> 'access']);
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::end_tag('div');

$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'row justify-content-center p-2']);
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);
$rightColumnContainer .= html_writer::start_tag('a', ['href' => '']);
$rightColumnContainer .= html_writer::tag('button', 'Edit Course Settings', ['class' => 'btn btn-block course-setting','data-toggle'=>'modal', 'data-target'=>'#course_edit_modal','id'=>'course_edit','style' => $buttonStyles,'disabled' => 'disabled']);
$rightColumnContainer .= html_writer::end_tag('a');
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);
$rightColumnContainer .= html_writer::start_tag('a', ['href' => '']);
$rightColumnContainer .= html_writer::tag('button', 'Edit Lessons', ['class' => 'btn btn-block course-setting','id'=>'edit_lesson','style' => $buttonStyles,'disabled' => 'disabled']);
$rightColumnContainer .= html_writer::end_tag('a');
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::end_tag('div');

$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'row justify-content-center p-2']);
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);
$rightColumnContainer .= html_writer::tag('button', 'Enrolled Users', ['class' => 'btn btn-block course-setting','data-toggle'=>'modal', 'data-target'=>'#user_enrol_modal','id'=>'user_enroll', 'style' => $buttonStyles,'disabled' => 'disabled']);
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);
$rightColumnContainer .= html_writer::start_tag('a', ['href' => '']);
$rightColumnContainer .= html_writer::tag('button', 'Add Badges', ['class' => 'btn btn-block course-setting', 'id' =>'badges','style' => $buttonStyles,'disabled' => 'disabled']);
$rightColumnContainer .= html_writer::end_tag('a');
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::end_tag('div');

$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'row justify-content-center p-2']);
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);
$rightColumnContainer .= html_writer::start_tag('a', ['href' => '']);
$rightColumnContainer .= html_writer::tag('button', 'Grades', ['class' => 'btn btn-block course-setting', 'id' =>'grade','style' => $buttonStyles,'disabled' => 'disabled']);
$rightColumnContainer .= html_writer::end_tag('a');
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);
$rightColumnContainer .= html_writer::start_tag('a', ['href' => '']);
$rightColumnContainer .= html_writer::tag('button', 'Reports', ['class' => 'btn btn-block course-setting', 'id'=> 'reports','style' => $buttonStyles,'disabled' => 'disabled']);
$rightColumnContainer .= html_writer::end_tag('a');
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::end_tag('div');

$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'row justify-content-center p-2']);
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);
$rightColumnContainer .= html_writer::start_tag('a', ['href' => '']);
$rightColumnContainer .= html_writer::tag('button', 'Question Bank', ['class' => 'btn btn-block course-setting', 'id' => 'question_bank', 'style' => $buttonStyles,'disabled' => 'disabled']);
$rightColumnContainer .= html_writer::end_tag('a');
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);
$rightColumnContainer .= html_writer::start_tag('a', ['href' => '']);
$rightColumnContainer .= html_writer::tag('button', 'Course Settings', ['class' => 'btn btn-block course-setting', 'id' => 'completions' ,'style' => $buttonStyles,'disabled' => 'disabled']);
$rightColumnContainer .= html_writer::end_tag('a');
$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::end_tag('div');

$rightColumnContainer .= html_writer::start_tag('div', ['class' => 'col-md-6']);

$rightColumnContainer .= html_writer::end_tag('div');

$rightColumnContainer .= html_writer::end_tag('div');
$rightColumnContainer .= html_writer::end_tag('div');

// End the row container
$rowContainer .= $leftColumnContainer . $rightColumnContainer;
$rowContainer .= html_writer::end_tag('div');

echo $rowContainer;

echo
'<div class="modal fade" id="user_enrol_modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
            <h3>Enrolled users</h3>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="courseEnrollBody">
              
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>';


echo $OUTPUT->footer();
?>
<script src="<?php echo $CFG->wwwroot; ?>/lib/jquery/jquery-3.6.1.min.js"></script>
<script>

$(document).ready(function() {

    $('.coursename').click(function(event) {
      event.preventDefault(); // Prevent default form submission behavior
      var courseid = $(this).attr('id');
      $('.course-setting').removeAttr('disabled');
      $('.course-details').css('display', 'inline-block');
      $('.select-course').css('display', 'none');
     
        $.ajax({
            type: "POST",
            url: "js/iomad_course_form_ajax.php", 
            data: { courseid: courseid },
            success: function(response) {
                if (response.success) {
                    // Process successful response
                    $('.title').text('Title : ' +response.fullname);
                    $('.description').text('Description : ' +response.summary);
                    $('.access').text('Access Method : ' +response.enrol);
                    $('#edit_lesson').parent().attr('href', response.courseview);
                    $('#course_edit').parent().attr('href', response.courseedit);
                    $('#question_bank').parent().attr('href', response.questionbank);
                    $('#badges').parent().attr('href', response.badges);
                    $('#completions').parent().attr('href', response.completions);
                    $('#reports').parent().attr('href', response.reports);
                    $('#grade').parent().attr('href', response.grade);
                    
                    $('#courseimage').attr('src', response.courseimage)
              
                } else {
                    // Process error response
                    console.error("Error: " + response.message);
                }
            },
            error: function(xhr, status, error) {
                // Handle AJAX errors
                console.error("AJAX Error: " + status + ", " + error);
            }
        }); 
    });

    $('#user_enroll').click(function(event){
        $('#courseEnrollBody').load("<?php echo $CFG->wwwroot . '/blocks/iomad_company_admin/user_enrolls.php?id=24' ?>");
    });
});
</script>
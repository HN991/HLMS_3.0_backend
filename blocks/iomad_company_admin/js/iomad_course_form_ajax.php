<?php
define('AJAX_SCRIPT', true);
require_once(dirname(__FILE__) . '/../../../config.php');
require_once($CFG->libdir.'/moodlelib.php');

require_login();

//Validate CSRF token
if (!confirm_sesskey()) {
    // CSRF token validation failed
    echo json_encode(array('error' => true, 'message' => 'CSRF token validation failed.'));
    exit;
}

    // Validate and sanitize the course ID
    $courseid = optional_param('courseid', null, PARAM_INT);
   
    // Check if the course ID is not null
    if (!is_null($courseid)) {

        $course = $DB->get_record('course', array('id' => $courseid), '*', MUST_EXIST);
        $context = context_course::instance($courseid);
    // Check if the user has the capability to view the course
    if (has_capability('moodle/course:view', $context)) {
        $sql = "SELECT c.fullname, c.summary, e.enrol 
                FROM {course} c
                JOIN {enrol} e ON c.id = e.courseid
                JOIN {user_enrolments} ue ON e.id = ue.enrolid
                WHERE c.id = :courseid";

        $course_info = $DB->get_record_sql($sql, array('courseid' => $courseid));

    // Check if the course information is retrieved
        if ($course_info) {
            // Sanitize output
            $fullname = clean_param($course_info->fullname, PARAM_TEXT);
            $plain_text_summary = htmlspecialchars(strip_tags($course_info->summary));
            $enrol = clean_param($course_info->enrol, PARAM_TEXT);

            $courseViewUrl = $CFG->wwwroot . '/blocks/iomad_company_admin/course_view.php?id=' . $courseid;
            $courseEditUrl = $CFG->wwwroot . '/blocks/iomad_company_admin/course_edit.php?id=' . $courseid;
            $questionBankUrl = $CFG->wwwroot . '/question/bank/importquestions/import.php?courseid=' . $courseid;
            $badgeUrl = $CFG->wwwroot . '/badges/view.php?type=2&id='. $courseid;
            $completionSetting = $CFG->wwwroot . '/course/completion.php?id='. $courseid;
            $reports = $CFG->wwwroot . '/report/view.php?courseid='. $courseid;
            $grade = $CFG->wwwroot . '/grade/report/grader/index.php?id='. $courseid;
            $user_enrolls = $CFG->wwwroot .'/user/index.php?id='. $courseid;
            $imageUrl = \cache::make('core', 'course_image')->get($courseid);

            $courseimage = $imageUrl != NULL ? $imageUrl : $CFG->wwwroot . '/blocks/iomad_company_admin/pix/sample_course_cover.png';
            
            echo json_encode(array(
                'success' => true,
                'fullname' => $fullname,
                'summary' => $plain_text_summary,
                'enrol' => $enrol,
                'courseview' => $courseViewUrl,
                'courseedit' => $courseEditUrl,
                'courseimage' => $courseimage,
                'questionbank' => $questionBankUrl,
                'badges' => $badgeUrl,
                'completions' => $completionSetting,
                'reports' => $reports,
                'grade' => $grade,
                'userenrolls' => $user_enrolls
            ));

        } else {
            // Handle case where course information is not found
            echo json_encode(array('error' => true, 'message' => 'Course information not found.'));
        }
    }else {
        // Handle case where the user does not have the required capability
        echo json_encode(array('error' => true, 'message' => 'Insufficient permissions to view this course.'));
    
    } 
}else {
        // Handle case where course ID is not received
        echo json_encode(array('error' => true, 'message' => 'Course ID not received.'));
    }


die();


?>
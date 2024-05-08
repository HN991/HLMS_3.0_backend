<?php
define('AJAX_SCRIPT', true);
require_once(dirname(__FILE__) . '/../../../config.php');
require_once($CFG->libdir.'/moodlelib.php');

require_login();

// Validate CSRF token
// if (!confirm_sesskey()) {
//     // CSRF token validation failed
//     echo json_encode(array('error' => true, 'message' => 'CSRF token validation failed.'));
//     exit;
// }


    // Validate and sanitize the course ID
    $courseid = optional_param('courseid', null, PARAM_INT);
    // Check if the course ID is not null
if (!is_null($courseid)) {
    // Construct the SQL query using Moodle's database access API
    $sql = "SELECT c.fullname, c.summary, e.enrol 
            FROM {course} c
            JOIN {enrol} e ON c.id = e.courseid
            JOIN {user_enrolments} ue ON e.id = ue.enrolid
            WHERE c.id = :courseid";

    // Execute the query using Moodle's database access API
    $course_info = $DB->get_record_sql($sql, array('courseid' => $courseid));

    // Check if the course information is retrieved
    if ($course_info) {
        // Send a success response with the retrieved course information
        $plain_text_summary = strip_tags($course_info->summary);
        $courseview = "/iomad_company_admin/course_view.php";
        $courseViewUrl = '../iomad_company_admin/course_view.php?id=' . $courseid;
      //  var_dump($courseViewUrl);
        echo json_encode(array(
            'success' => true,
            'fullname' => $course_info->fullname,
            'summary' => $plain_text_summary,
            'enrol' => $course_info->enrol,
            'courseview' => $courseViewUrl
        ));
    } else {
        // Handle case where course information is not found
        echo json_encode(array('error' => true, 'message' => 'Course information not found.'));
    }
} else {
    // Handle case where course ID is not received
    echo json_encode(array('error' => true, 'message' => 'Course ID not received.'));
}

die();


?>
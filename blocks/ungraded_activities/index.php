<?php
require_once('../../config.php');
global $DB,$CFG,$USER;
$data = enrol_get_my_courses($fields = null, $sort = "sortorder asc", $limit = "", $courseids = [], $allaccessible = false, $offset = 0, $excludecourses = []);
$courseid = array(); 
foreach ($data as $key ) {
    array_push($courseid,$key->id);
}
$courseids = implode(",",$courseid);

$activity_sql = 'select u.id,u.email,u.firstname,u.lastname, a.name as activity,cm.section,cm.course as courseid,cm.id as cmid
FROM mdl_user u
INNER JOIN mdl_user_enrolments ue on ue.userid=u.id
INNER JOIN mdl_enrol e on e.id = ue.enrolid
INNER JOIN mdl_course_modules cm on cm.course = e.courseid and cm.course IN('.$courseids.')
INNER JOIN mdl_modules m on m.id=cm.module and m.name="assign"
INNER JOIN mdl_assign a on a.id=cm.instance
INNER JOIN mdl_assign_submission asub on asub.userid = u.id and asub.assignment=cm.instance
LEFT JOIN mdl_assign_grades asg on asg.userid=asub.userid and asub.assignment=asg.assignment

WHERE asg.id is null
limit 0, 5';
$data = $DB->get_records_sql($activity_sql , array());


echo $OUTPUT->header();

echo '<table class="table table-striped">
        <thead>
            <tr>
                <th>Course</th>
                <th>Topic</th>
                <th>Activities</th>
                <th>Students</th>
                <th>Grade</th>
            </tr>
        </thead>
        <tbody>';
        foreach ($data as $tdata) {
            $context = context_module::instance($tdata->cmid);
            $coursename = $DB->get_record('course' , array('id'=>$tdata->courseid));
            $topic = $DB->get_record('course_sections' , array('id'=>$tdata->section));
            $topname = (!empty($topic->name))?$topic->name:"Topic ".$topic->section;
            echo '<tr>
                    <td>'.$coursename->fullname.'</td>
                    <td>'.(($topname == "Topic 0")?"General":$topname).'</td>
                    <td>'.$tdata->activity.'</td>
                    <td>'.$tdata->firstname.' '.$tdata->lastname.'</td>
                    <td><a href="'.$CFG->wwwroot.'/mod/assign/view.php?id='.((has_capability('moodle/grade:edit', $context))?$tdata->cmid.'&action=grader&userid='.$tdata->id:$tdata->cmid).'">View</a></td>
                    
                </tr>';
                // <td><a href="'.$CFG->wwwroot.'/mod/assign/view.php?id='.$tdata->cmid.'&action=grader&userid='.$tdata->id.'">View</a></td>
        }
echo '</tbody> 
</table>';

echo $OUTPUT->footer();
?>

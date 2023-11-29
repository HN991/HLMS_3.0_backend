<?php
require_once('../../config.php');
global $DB,$CFG,$USER;
$data = enrol_get_my_courses($fields = null, $sort = "sortorder asc", $limit = "", $courseids = [], $allaccessible = false, $offset = 0, $excludecourses = []);


$mod_key = array(); 
$activity_sql = 'SELECT cm.*,m.id as mid,m.name FROM {course_modules} cm
INNER JOIN {modules} m on cm.module = m.id
WHERE course = ?';

foreach ($data as $course) {
    $modinfo = get_fast_modinfo($course->id);
    $activity = $DB->get_records_sql($activity_sql , array($course->id));

    if(!empty($activity)){
        foreach ($activity as $value) {
            $cm = $modinfo->get_cm($value->id);
            if ($cm->deletioninprogress == 0) {
                $dataobj = new stdClass();
                $dataobj->courseid =$cm->course;
                $dataobj->modname =$cm->modname;
                $dataobj->module =$cm->module;
                $dataobj->name =$cm->name;
                $dataobj->topicid =$cm->section;
                array_push($mod_key,$dataobj);
            }  
        }
    }
   
}

echo $OUTPUT->header();

echo '<table class="table table-striped">
        <thead>
            <tr>
                <th>Course</th>
                <th>Topic</th>
                <th>Activities</th>
                <th>Grades</th>
            </tr>
        </thead>
        <tbody>';
foreach ($mod_key as $tdata) {
    $coursename = $DB->get_record('course' , array('id'=>$tdata->courseid));
    $topic = $DB->get_record('course_sections' , array('id'=>$tdata->topicid));
    $topname = (!empty($topic->name))?$topic->name:"Topic ".$topic->section;
    $cmid = $DB->get_record('course_modules' , array('course'=>$tdata->courseid,'module'=>$tdata->module,'section'=>$tdata->topicid));

    echo '<tr>
    <td>'.$coursename->fullname.'</td>
            <td>'.(($topname == "Topic 0")?"General":$topname).'</td>
            <td>'.$tdata->name.'</td>
            <td><a href="'.$CFG->wwwroot.'/mod/'.$tdata->modname.'/view.php?id='.$cmid->id.'">View</a></td>
        </tr>';
}
echo '</tbody> 
</table>';

echo $OUTPUT->footer();
?>

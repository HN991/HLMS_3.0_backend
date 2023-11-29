<?php
require_once ('../../config.php');

global $DB, $USER, $CFG, $PAGE;
require_login();

$courseiid = optional_param('id', 0, PARAM_INT);
// $courseiid = 2;
if(!is_siteadmin()){
    $data = $DB->get_records('cohort_members',array('userid'=>$USER->id));
}else{
    $data = $DB->get_records('cohort_members');
}

$cohortids = [];
foreach ($data as $key) {
    array_push($cohortids,$key->cohortid);
}
$cohids = implode(",",$cohortids);
$activity_sql = 'SELECT m.id as mid,m.name,cm.* FROM {course_modules} cm
INNER JOIN {modules} m on cm.module = m.id
WHERE course = '.$courseiid.'';

$modinfo = get_fast_modinfo($courseiid);
$activity = $DB->get_records_sql($activity_sql , array());
$mod_key=array();

$html = '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<h3 class="mb-5">Activity complition progress reports</h3>
<table class="table table-striped">';
    $html .= '<tr>';
    $html .= '<th>Student Name</th>';

        if(!empty($activity)){
            foreach ($activity as $value) {
                $cm = $modinfo->get_cm($value->id);    
                // echo "<pre>";
                // print_r($cm->deletioninprogress);
                // echo "</pre>";
                if($cm->deletioninprogress == 0){
                    array_push($mod_key,$cm->id);
                    $html .= '<th>'.$cm->name.'</th>';
                }
            }

        }
    $html .= '</tr>';

$user_get_sql = 'SELECT DISTINCT ue.userid,u.firstname, u.lastname FROM mdl_enrol e 
INNER JOIN mdl_user_enrolments ue ON e.id = ue.enrolid 
INNER JOIN mdl_user u ON u.id = ue.userid 
LEFT JOIN  mdl_course_modules_completion cmc on cmc.userid = ue.userid 
LEFT JOIN mdl_course_modules cm on cm.id = cmc.coursemoduleid 
WHERE  e.courseid = '.$courseiid.'';
$users = $DB->get_records_sql($user_get_sql);

    
    foreach ($users as $uname) {
      $module_sql = 'SELECT cm.id FROM mdl_enrol e 
      INNER JOIN mdl_user_enrolments ue ON e.id = ue.enrolid 
      INNER JOIN mdl_user u ON u.id = ue.userid 
      LEFT JOIN  mdl_course_modules_completion cmc on cmc.userid = ue.userid 
      LEFT JOIN mdl_course_modules cm on cm.id = cmc.coursemoduleid 
      WHERE  e.courseid = '.$courseiid.' AND u.id=:id GROUP By cm.id';
        $module = $DB->get_fieldset_sql($module_sql , array('id'=>$uname->userid));

        $html .='<tr>
        <td>'.$uname->firstname.' '.$uname->lastname.'</td>';  
        foreach($mod_key as $mod){
            if( in_array($mod, $module)){
                $html .='<td><i class="fa-solid fa-check" style="color: #79be8e;"></i></td>';
            }else{
                $html .='<td><i class="fa-solid fa-xmark" style="color: #ee5050;"></i></td>'; 
            }
        }
        $html .= '</tr>';

    }
$html .= '</table>';




echo $OUTPUT->header();
echo $html;
echo $OUTPUT->footer();

?>
<?php

//require_once ("$CFG->dirroot/fop-lib.php");
//require_once($CFG->dirroot. "/local/emailtemplate/lib.php");
//require_once($CFG->dirroot. "/local/hierarchy/lib.php");
require_once($CFG->dirroot. "/user/lib.php");
//require_once($CFG->dirroot. "/local/automations/event_handlers/user_first_login.php");

defined('MOODLE_INTERNAL') || die;

//learinng path status
define('LPATH_STATUS_DRAFT', 0);
define('LPATH_STATUS_REQUEST_TO_PUBLISH', 1);
define('LPATH_STATUS_PUBLISH', 2);


//step up methods
define('LPATH_COMPLETION_COURSE', 0);
define('LPATH_COMPLETION_MANUAL', 1);

//step progress status
define('LPATH_PROGRESS_STATUS_NOTSTARTED',0);
define('LPATH_PROGRESS_STATUS_OLD_ENROLMENT',1);
define('LPATH_PROGRESS_STATUS_INPROGRESS',2);
define('LPATH_PROGRESS_STATUS_COMPLETED',3);

//learning path enrolment methods
define('LPATH_ENROLMETHOD_MANUAL', 0);
define('LPATH_ENROLMETHOD_SELF', 1);

define('LPATH_ENROLMENT_STATUS_NOTSTARTED', 0);
define('LPATH_ENROLMENT_STATUS_COMPLETED', 1);


/*
 * Learning Path Data Structure
 */

function lpath_create($name, $description, $enrollmethod=LPATH_ENROLMETHOD_MANUAL,$duration=null){
    global $DB,$USER;

    $lpath = new stdClass();
    $lpath->name = $name;
    $lpath->description = $description;
    $lpath->duration = $duration;
    $lpath->enrol_method = $enrollmethod;
    $lpath->step_count = 0;
    $lpath->status = LPATH_STATUS_DRAFT;
    $lpath->creatby = $USER->id;
    $lpath->timecreated = time();
    $lpath->timeupdated = 0;
    $lpath->id = $DB->insert_record('learning_paths', $lpath);
    return $lpath->id > 0 ? $lpath : false;
}

function lpath_update($id,$name, $description,$enrollmethod=LPATH_ENROLMETHOD_MANUAL,$duration=null){
    global $DB,$USER,$LOGGER;

    $ex=$DB->get_record('learning_paths',["id"=>$id]);
    if($ex){
        $ex->name = $name;
        $ex->description = $description;
        $ex->enrol_method = $enrollmethod;
        $ex->duration = $duration;
       $rep= $DB->update_record('learning_paths',$ex);
        lpath_cache_update($id);
    }else{
        return false;
    }

    return $rep;
}

function lpath_add_step($lpathid, $name,$description="", $order, $duration,  $items, $completion = LPATH_COMPLETION_COURSE, $completion_data = []){
    global $DB;

    if(!$lpath = $DB->get_record('learning_paths', ['id' => $lpathid])){
        return false;
    }

    $step = new stdClass();
    $step->learning_path = $lpathid;
    $step->name = $name;
    $step->description = $description;
    $step->steps_order = intval($order);
    $step->duration = $duration;
    $step->completion_methods = $completion;
    $step->timecreated = time();
    $step->timeupdated = 0;
    $step->completion_data = json_encode($completion_data);

    $step->id = $DB->insert_record('learning_path_steps', $step);

    if($step->id){
        foreach ($items as $item){
            $tmp = new stdClass();
            $tmp->stepid = $step->id;
            $tmp->courseid = $item;
            $tmp->timecreated = time();
            $tmp->timeupdated = 0;
            $DB->insert_record('learning_path_step_items', $tmp);
        }
       $lpath->step_count =$lpath->step_count+1;
       $lpath->status = LPATH_STATUS_DRAFT;
       $DB->update_record('learning_paths',$lpath);
        lpath_send_email("addnewsteptopath",$data=["lpath"=>$lpath,"step"=>$step]);

    }else{
        return false;
    }
    lpath_cache_update($lpathid);
    return true;
}

function change_path_status($pathid){
        global $DB,$USER;

        $context =context_system::instance();
        $ex =$DB->get_record('learning_paths',["id"=>$pathid]);
        //if (isManager() || is_siteadmin() || $ex->creatby == $USER->id) {
            if (is_siteadmin() || $ex->creatby == $USER->id) {
        }else{
            return false;
        }
        if($ex->status == LPATH_STATUS_DRAFT) {
            $ex->status = LPATH_STATUS_REQUEST_TO_PUBLISH;
            lpath_send_email('pathauthorizationrequest',$data=["lpath"=>$ex]);
        }else if($ex->status == LPATH_STATUS_REQUEST_TO_PUBLISH){
            // if (isManager() || is_siteadmin() || has_capability('local/learning_path:publish',$context)) {
                if (is_siteadmin() || has_capability('local/learning_path:publish',$context)) {
                $ex->status = LPATH_STATUS_PUBLISH;
            }else{
                return false;
            }
        }else{
            $ex->status = LPATH_STATUS_DRAFT;
        }
            $rep =$DB->update_record('learning_paths',$ex);
        lpath_cache_update($pathid);
    return $rep;
}

function lpath_update_step($lpathid,$stepid, $name,$description="",$duration,  $items, $completion = LPATH_COMPLETION_COURSE, $completion_data = []){
    global $DB,$LOGGER;

    if(!$lpath = $DB->get_record('learning_paths', ['id' => $lpathid])){
        return false;
    }

    $ex=$DB->get_record('learning_path_steps',["id"=>$stepid]);
    if($ex) {
        $ex->name = $name;
        $ex->description = $description;
        $ex->duration = $duration;
        $ex->completion_methods = $completion;
        $ex->timeupdated =time();
        $ex->completion_data = json_encode($completion_data);

        $rep = $DB->update_record('learning_path_steps', $ex);

        if(step_can_edit($stepid)) {
            if ($rep) {
                $tmp = implode(',', $items);
                if (sizeof($items) > 0) {
                    $DB->delete_records_select('learning_path_step_items', "courseid NOT IN($tmp) and stepid =$stepid");
                }
                foreach ($items as $item) {
                    $ex2 = $DB->get_record('learning_path_step_items', ["courseid" => $item, "stepid" => $stepid]);
                    if (!$ex2) {
                        $tmp = new stdClass();
                        $tmp->stepid = $stepid;
                        $tmp->courseid = $item;
                        $tmp->timecreated = time();
                        $tmp->timeupdated = 0;
                        $DB->insert_record('learning_path_step_items', $tmp);
                    }
                }

            } else {
                return false;
            }
        }
    }else{
        return false;
    }
    $lpath->status = LPATH_STATUS_DRAFT;
    $DB->update_record('learning_paths',$lpath);
        lpath_cache_update($lpathid);
    return true;
}

function step_delete($pathid,$stepid){
    global$DB;

    $rep= $DB->delete_records('learning_path_step_items',["stepid"=>$stepid]);
    if($rep){
        $rep =false;
        $rep= $DB->delete_records('learning_path_steps',["learning_path"=>$pathid,"id"=>$stepid]);
    }
    if($rep){
        $rep =false;
        $path = $DB->get_record('learning_paths',["id"=>$pathid]);
        $path->step_count = $path->step_count -1;
        $path->step_count=  ($path->step_count < 0)? 0 : $path->step_count;
        $path->status = LPATH_STATUS_DRAFT;
        $rep=  $DB->update_record('learning_paths',$path);
    }

    lpath_cache_update($pathid);
    return $rep;
}

function path_delete($pathid){
    global $DB,$USER;

    $lpath= $DB->get_record('learning_paths',["id"=>$pathid]);

    $context =context_system::instance();
    if(has_capability('local/learning_path:delete',$context) &&(is_siteadmin() || isManager() || $lpath->creatby =$USER->id)) {
        $tx = $DB->start_delegated_transaction();
        $rep = $DB->delete_records('learning_path_manual_stepup', ["learning_path" => $pathid]);
        $rep = $DB->delete_records('learning_path_progress', ["learning_path" => $pathid]);
        $rep = $DB->delete_records('learning_path_users', ["learning_path" => $pathid]);
        $rep = $DB->get_records('learning_path_steps', ["learning_path" => $pathid]);
        foreach ($rep as $r) {
            step_delete($pathid, $r->id);
        }
        $rep= $DB->delete_records('learning_paths', ["id" => $pathid]);
        $tx->allow_commit();
        lpath_cache_update($pathid);
    }else{
        $rep =false;
    }
    return $rep;
}


function get_all_lpaths($page=-1,$perpage=10,$search="",$count=false,$edit=false,$status=LPATH_STATUS_PUBLISH){
    global $DB,$USER,$LOGGER;
    $limit="";
    $sql ="";
    $select ="*";
    $rep =new stdClass();
    $rep->outcome=false;
    $rep->error=false;


    if (!$count && $page != -1) {
        $limit .= " LIMIT " . $page * $perpage . ", $perpage";
    }
    if($count){
        $select ="Count(*) as count";
    }
    if (is_siteadmin() || isManager()) {
        if($search !=""){
            $search = "WHERE ".$search;
        }
        $sql= "select $select from {learning_paths} $search ORDER BY status ASC  $limit";
        $rep->outcome = $DB->get_records_sql($sql);
    } else if ($edit) {
        if($search !=""){
            $search = "AND ".$search;
        }
        $sql= "select $select from {learning_paths} where creatby = $USER->id $search ORDER BY status ASC  $limit";
        $rep->outcome = $DB->get_records_sql($sql);
    } else {

        $firstlogincourseassignc_complet =automations_event_handler::is_complete_first_login_course();
        if($firstlogincourseassignc_complet ===true) {
            if ($search != "") {
                $search = "AND " . $search;
            }
            $sql = "select $select from {learning_paths} 
                where status = $status AND (enrol_method =" . LPATH_ENROLMETHOD_SELF . " OR id in (select learning_path from {learning_path_users} lpu where enrol_method = " . LPATH_ENROLMETHOD_MANUAL . " and lpu.userid =" . $USER->id . ")) $search  $limit";
            $rep->outcome = $DB->get_records_sql($sql);
        }else{

            $firstlogincourseassignc_complet = implode(' , ',$firstlogincourseassignc_complet);
           // $rep =["error"=>"Need to complete  $firstlogincourseassignc_complet"];
            $rep->outcome="Need to complete course - $firstlogincourseassignc_complet";
            $rep->error=true;
            return $rep;
        }
    }

    return $rep->outcome;
}

function lpath_get_path($pathid, $with_progress = false, $userid=0){

    if($with_progress){
        $path = lpath_get_path_from_db($pathid, $with_progress,$userid);
    }else{
        $cache = lpath_get_cache();

        if(!$path = $cache->get("path_{$pathid}") ){
            $path = lpath_get_path_from_db($pathid,$with_progress);
            if($path == false){
                return false;
            }
            $cache->set("path_{$pathid}", $path);
        }
    }
    return $path;

}

function lpath_get_path_from_db($pathid,$with_progress=false ,$userid=false){
    global $DB,$USER,$LOGGER;

    if(!$userid){
        $userid  =$USER->id;
    }

    if(!$path = $DB->get_record('learning_paths',['id' => $pathid], 'id,name,description,duration,step_count,status,enrol_method')){
        return false;
    }

    $path->steps = [];
    $steps = $DB->get_records('learning_path_steps', ['learning_path' => $path->id]);

    $sql = 'SELECT lps.id, lps.courseid, c.fullname FROM {learning_path_step_items} lps INNER JOIN {course} c ON lps.courseid=c.id WHERE lps.stepid = ?';
    foreach ($steps as &$step){
        lpath_calculate_step_progress($step,$userid);
        $items = $DB->get_records_sql($sql, [$step->id]);
      //  $LOGGER->info('$with_progress- '.json_encode($with_progress));
        if($with_progress){
         $step_prog=   $DB->get_record('learning_path_progress', ['learning_path' => $pathid,"stepid"=>$step->id, "userid"=>$userid]);

            if($step_prog->status == LPATH_PROGRESS_STATUS_COMPLETED ){
                $step->status = "complete";
                $step->progress = 100;
            }elseif($step_prog->status == LPATH_PROGRESS_STATUS_INPROGRESS){
                $step->status ="inprogress";
                $step->progress =$step_prog->progress;
            }else{
                $step->status ="locked";
                $step->progress =0;
            }



            foreach ($items as &$item){
                $item->progress = lpath_get_course_completion($item->courseid,$userid);
             //   $LOGGER->info('$item- '.json_encode($item));
            }

        }
        if($step->completion_methods==LPATH_COMPLETION_COURSE){
            $step->completion_method = "Course Completion";
        }else{
            $step->completion_method = "Manual Completion";
        }
        $step->items = array_values($items);
        $path->steps[] = $step;
        $path->steps_name[] = [$step->name,$step->progress];
    }
    lpath_user_status_change($path,$userid);
    return $path;
}


function lpath_get_step($stepid){
    global $DB;
    $step = $DB->get_record('learning_path_steps', ['id' => $stepid]);
    $sql = 'SELECT lps.id, lps.courseid, c.fullname FROM {learning_path_step_items} lps INNER JOIN {course} c ON lps.courseid=c.id WHERE lps.stepid = ?';
    $items = $DB->get_records_sql($sql, [$step->id]);
    $step->items =array_values($items);
    $step->canedit= step_can_edit($step);
    return $step;
}

function step_can_edit($step){
    global $DB,$LOGGER;

    if(!is_object($step) || !isset($step->learning_path)){
        $step=$DB->get_record('learning_path_steps',["id"=>$step]);
    }
    $count= $DB->count_records('learning_path_users',["learning_path"=>$step->learning_path]);
    if($count>0){
        return false;
    }else{
        return true;
    }

}




function lpath_get_cache(){
    return cache::make('local_learning_path', 'learning_paths');
}

function lpath_cache_update($pathid){
    global $DB;
    $cache = lpath_get_cache();
        $path = lpath_get_path_from_db($pathid);
        $cache->set("path_{$pathid}", $path);
    return true;
}

function lpath_cache_update_all(){
    global $DB;
   $path= $DB->get_records('learning_paths',[],'id');
    foreach ($path as $p){
         lpath_cache_update($p->id);
    }
    return true;
}




function enrol_user_to_learining_path($lpath,$userids=[],$enrolmethod=LPATH_ENROLMETHOD_MANUAL,$timestart=false){
    global $DB,$LOGGER,$USER;
    if(!$lpath){

        return false;
    }

    if(!is_object($lpath)){

        $lpath = $DB->get_record('learning_paths',['id'=>$lpath]);
    }
    if(!can_assign_path($lpath->id)){
        return false;
    }

    if(!is_array($userids)){
        $userids[]=$userids;
    }
    if(sizeof($userids)<1){
        return false;
    }

    if(!$timestart){
        $timestart=time();
    }
    $steps = $DB->get_records_sql('select * from {learning_path_steps} where learning_path = ? ORDER BY steps_order',[$lpath->id]);
    if($steps) {
        foreach ($userids as $userid) {
            $data = new stdClass();
            $data->learning_path = $lpath->id;
            $data->userid = $userid;
            $data->timestart = $timestart;
            $data->enrol_method = $enrolmethod;
            $data->createdby = $USER->id;
            $data->timecreated = time();
            if($enrolmethod == LPATH_ENROLMETHOD_MANUAL){
                $data->enrol_status = LPATH_ENROLMENT_STATUS_NOTSTARTED;    //user enrol to path usign cron
            }else{
                $data->enrol_status = LPATH_ENROLMENT_STATUS_COMPLETED;    //user enrol to path on time
            }


            $ex = $DB->get_record('learning_path_users', ["learning_path" => $lpath->id, "userid" => $userid]);
            if (!$ex) {
                $data->id = $DB->insert_record('learning_path_users', $data);
                $pathuserdata = $data;
            } else {
                if($enrolmethod == LPATH_ENROLMETHOD_MANUAL){
                    $ex->enrol_status = LPATH_ENROLMENT_STATUS_NOTSTARTED;    //user enrol to path usign cron
                    $ex->timecompleted = 0;    //user enrol to path usign cron
                    $DB->update_record('learning_path_users',$ex);
                }

                $pathuserdata = $ex;
            }
            $enrolstep =true;
            if($enrolmethod != LPATH_ENROLMETHOD_MANUAL) {    //user enrol to path usign cron
              $rep =  lpath_completion_course_stepup($lpath,$userid);
                if( $data->enrol_status == LPATH_ENROLMENT_STATUS_COMPLETED ){
                    lpath_send_email("pathassign",$data=["lpath"=>$lpath,"userid"=>$userid]);
                }
                return $rep;
            }


        }
    }
    return true;
}


//return progress;
function lpath_enrol_user_to_step($step,$pathuserdata){
    lpath_enrol_user_to_course($step, $pathuserdata);
    $step_progress=lpath_calculate_step_progress($step,$pathuserdata->userid);
    return $step_progress;
}

function lpath_enrol_user_to_course($step,$pathuserdata,$end=false){
    //get step courses
    //enrol user into the course with setup duration duration
    //check course progres
    //calculate step progres
    global $USER,$DB,$CFG,$LOGGER;
    require_once($CFG->dirroot.'/lib/enrollib.php');

    if(!is_object($step)){
        $step =$DB->get_record('learning_path_steps',["id"=>$step]);
    }

    if($step) {
        $userid = $pathuserdata->userid;
        $step_courses = $DB->get_records('learning_path_step_items',["stepid"=>$step->id]);
        $enrol_manual = enrol_get_plugin('manual');
        if($step->steps_order==1 || time()<$pathuserdata->timestart){
            $sTime =$pathuserdata->timestart;
        }else{
            $sTime =time();
        }
        $eTime =strtotime("+$step->duration day",$sTime);

        if($end){
            $eTime =strtotime("+$end day",$sTime);
        }
        foreach ($step_courses as $step_course){
            $instance = $DB->get_record('enrol', array('courseid' => $step_course->courseid, 'enrol' => 'manual'), '*');
            $old = $DB->get_record('user_enrolments', array('enrolid' => $instance->id, 'userid' => $userid));
            if ($old === false) {
                $enrol_manual->enrol_user($instance, $userid, $CFG->trainee_role_id, $sTime, $eTime, ENROL_USER_ACTIVE, null);
            } else {
                $enrol_manual->update_user_enrol($instance, $userid, ENROL_USER_ACTIVE, $sTime, $eTime);
            }
        }
       $step_progress_chnge= $DB->get_record('learning_path_progress',["userid"=>$userid,"stepid"=>$step->id]);
        $step_progress_chnge->status= LPATH_PROGRESS_STATUS_INPROGRESS;
        $DB->update_record('learning_path_progress',$step_progress_chnge);


    }
    return true;
}

function lpath_calculate_step_progress($step,$userid,$isenrolmentstage=false){
        global $DB,$LOGGER;
    $isenroll = is_enroll_to_path($step->learning_path,$userid);
   if(!$isenroll){
        return [0,false];
    }

    $ex=$DB->get_record('learning_path_progress',['stepid'=>$step->id,'userid'=>$userid]);
    if($ex && $ex->progress ==100){
       return [$ex->progress,$ex->status];
    }

    $step_items=$DB->get_records('learning_path_step_items',["stepid"=>$step->id]);
    $step_progress=0;

    foreach ($step_items as $item){
        $courseid= $item->courseid;
        $step_progress= $step_progress + lpath_get_course_completion($courseid,$userid);
    }
    $step_progress = $step_progress/sizeof($step_items);
    $status =false;
    if($ex){
        $ex->progress= $step_progress;
        $ex->timeupdated=time();
        $status =$ex->status;
        $DB->update_record('learning_path_progress',$ex);
    }else{
        $d= new stdClass();
        $d->learning_path=$step->learning_path;
        $d->userid=$userid;
        $d->stepid=$step->id;
        $d->progress=$step_progress;

        $d->timecreated=time();
        $d->status= LPATH_PROGRESS_STATUS_NOTSTARTED;
        $status =$d->status;
        $DB->insert_record('learning_path_progress',$d);
    }
    return [$step_progress,$status];
}

function lpath_get_course_completion($courseid,$userid){
 global $DB,$LOGGER;
    $progress =0;
    if($DB->record_exists('course_completions',['userid'=>$userid, 'course'=>$courseid])){
        $progress = 100;
    }else{
        $progress = getProgress($courseid,$userid,false);
    }
   // $LOGGER->info('progress - '.$courseid .' - '.json_encode($progress));
    return $progress;
}
function lpath_user_status_change($lpath,$userid){
    global $DB,$USER,$LOGGER;

    $steps = $DB->get_records_sql('select lpp.*,lps.steps_order,lps.completion_methods ,lps.name from {learning_path_progress} lpp INNER join {learning_path_steps} lps on lps.id=lpp.stepid where lpp.learning_path = ? AND userid =? order by lps.steps_order',[$lpath->id,$userid]);
    $unlock_next_step =false;
    $path_completion=  0;
    $path_status=  false;
    foreach ($steps as $s){
        if($s->progress != 100 ){
            if($unlock_next_step){
                $s->status = LPATH_PROGRESS_STATUS_INPROGRESS;
                $unlock_next_step =false;
                $DB->update_record('learning_path_progress',$s);
            }
            $path_completion=  false;
            $path_status=  false;
            break;
        }
        if($s->progress == 100 &&  $s->status != LPATH_PROGRESS_STATUS_COMPLETED){

            if(!$s->completedtime){
                $s->completedtime =time();
            }

            if($s->completion_methods != LPATH_COMPLETION_MANUAL){
                $s->status = LPATH_PROGRESS_STATUS_COMPLETED;
                $DB->update_record('learning_path_progress',$s);

                lpath_send_email("stepcomplete",$data=["lpath"=>$lpath,"step"=>$s,"userid"=>$userid]);
                $unlock_next_step =true;
            }else{
                $s->status =LPATH_PROGRESS_STATUS_INPROGRESS;
                $DB->update_record('learning_path_progress',$s);
                $path_completion=  false;
                $path_status=  false;
                break;
            }
        }
      $path_completion=  $s->progress;
      $path_status=  $s->status;
    }

    if($path_completion ==100 && $path_status ==LPATH_PROGRESS_STATUS_COMPLETED){

      $t=  $DB->get_record('learning_path_users',["learning_path"=>$lpath->id,"userid"=>$userid]);
        $t->timecompleted =time();
        $DB->update_record('learning_path_users',$t);
        lpath_send_email("pathcomplete",$data=["lpath"=>$lpath,"userid"=>$userid]);
    }
    return true;
}

function lpath_completion_course_stepup($lpath,$userid){
    global $DB, $LOGGER;
   // $LOGGER->info('steps_up');
    if(!is_object($lpath)){
        $lpath= $DB->get_record('learning_paths',["id"=>$lpath]);
    }

    $steps = $DB->get_records_sql('select * from {learning_path_steps} where learning_path = ? ORDER BY steps_order',[$lpath->id]);
    $pathuserdata = $DB->get_record('learning_path_users', ["learning_path" => $lpath->id, "userid" => $userid]);
  //  $LOGGER->info('steps_up2');
    if ($pathuserdata) {
        $enrolstep =true;
        $finalstep_progress=[];
        foreach ($steps as $step) {
            $step_progress = lpath_calculate_step_progress($step, $pathuserdata->userid);
            if(!$enrolstep){
                break;
            }
            if ($step->completion_methods == LPATH_COMPLETION_MANUAL && $step_progress[1] != 3 && $step_progress[0] == 100) {  //LPATH_COMPLETION_MANUAL add to step up manual

                if ($enrolstep) {
                    $data = new stdClass();
                    $data->learning_path = $lpath->id;
                    $data->userid = $userid;
                    $data->stepid = $step->id;
                    $data->timecreated = time();
                    $ex = $DB->get_record('learning_path_manual_stepup', ['userid' => $userid, "stepid" => $step->id]);
                    if (!$ex) {
                        $DB->insert_record('learning_path_manual_stepup', $data);
                        lpath_send_email("stepcompletemanualcreaternotfy",$data=["lpath"=>$lpath,"step"=>$step,"userid"=>$userid]);
                    } else {
                        $ex->timeupdated = time();
                        $ex->stepupby = "";
                        $DB->update_record('learning_path_manual_stepup', $ex);
                    }
                    lpath_enrol_user_to_course($step, $pathuserdata);   //user all ready complete the step 1 but need to assign that courses to user befor unlock the next step
                }
                $enrolstep = false;
            } else {
                if ($enrolstep && $step_progress[0] < 100) {
                    lpath_enrol_user_to_course($step, $pathuserdata);
                    $enrolstep = false;
                }
            }

           // $finalstep_progress[] =$step_progress[0];
        }

        lpath_user_status_change($lpath,$userid);
//        if(sizeof($finalstep_progress) == sizeof($steps)){
//           if($finalstep_progress[sizeof($finalstep_progress)] ==100){
//               $pathuserdata->timecompleted = time();
//               $DB->update_record('learning_path_users',$pathuserdata);
//           }
//        }

    }else{
        return false;
    }
    return true;
}

function lpath_first_step_enrolment($lpath,$userid){
    global $DB, $LOGGER;
    $steps = $DB->get_records_sql('select * from {learning_path_steps} where learning_path = ? ANd steps_order =1',[$lpath->id]);
    $pathuserdata = $DB->get_record('learning_path_users', ["learning_path" => $lpath->id, "userid" => $userid]);
    foreach ($steps as $step){
        lpath_enrol_user_to_course($step, $pathuserdata);
        lpath_calculate_step_progress($step,$userid,true);
    }
    return true;
}

function is_enroll_to_path($id,$userid =false){
    global $DB,$USER;
    if(!$userid){
        $userid = $USER->id ;
    }
    $ex = $DB->get_record('learning_path_users', ["learning_path" => $id, "userid" => $userid]);
    return $ex;
}




function get_user_to_pending_stepup($page=-1,$perpage=10,$search="" ,$node=false ,$mode=0,$count=false){
    global $DB,$USER,$LOGGER;
    $limit="";
    if (!$count && $page != -1) {
        $limit .= " LIMIT " . $page * $perpage . ", $perpage";
    }
    if($count){
        $select ="Count(*) as count";
    }else{
        $select ="lpm.*,lp.name, u.firstname, u.lastname,lpp.progress,lpp.status ,lps.name as stepname";
    }

    if($node==false){
        $hn = get_node_by_user($USER->id);
    }else{
       // $hn = hierarchy_get_node($node);
    }

    if(!$hn){
        return false;
    }
    $str = hierarchy_get_path_by_node_str($hn);

    if($str){
        if($mode ==1){
            $str = "AND u.hierarchy like ('$str')";
        }else{
            $str = "AND u.hierarchy like ('$str%')";
        }
    }

        $sql ="SELECT $select FROM {learning_path_manual_stepup} lpm inner join  {learning_path_progress} lpp on lpp.stepid = lpm.stepid and lpp.userid =lpm.userid inner join     {learning_paths} lp on lpm.learning_path = lp.id  inner join {learning_path_steps} lps on lpm.stepid =lps.id  inner join {user} u on u.id= lpm.userid where lpp.status = 2 $str $search $limit";
    if($count){
      $rep=  $DB->get_record_sql($sql);
    }else{
        $rep=  $DB->get_records_sql($sql);
    }

  return $rep;
}

function can_assign_path($pathid){
    global $DB;
    $data = can_assign_path_with_status($pathid);
    return  !$data["error"];
}

function can_assign_path_with_status($pathid){
    global $DB;
    $data["error"]=false;
    $data["outcome"]=false;
    $context=context_system::instance();
    $lpath=$DB->get_record('learning_paths',["id"=>$pathid]);
    if($lpath->status !=LPATH_STATUS_PUBLISH){
        $data["error"]=true;
        $data["outcome"]="Path Not yet authorized";
        return $data;
    }

   // if(!has_capability('local/learning_path:assign',$context) && !is_siteadmin() && !isManager() && $lpath->enrol_method != LPATH_ENROLMETHOD_SELF){
        if(!has_capability('local/learning_path:assign',$context) && !is_siteadmin() && $lpath->enrol_method != LPATH_ENROLMETHOD_SELF){

        $data["error"]=true;
        $data["outcome"]="You don't have permission";
        return $data;
    };
    $data["outcome"]=true;
    return $data;
}


function lpath_send_email($type,$data=[]){
    global $LOGGER,$DB,$CFG;


    $color = '#3f4ec0';
    $title = 'Congratulations!';
    $html ="";
    $plain ="";
    $sendmail =true;
    $sendsms =true;
    $users=false;
    $link="";
    switch ($type) {
        case 'pathassign' :
            $lpath=$data["lpath"];
            $userid=$data["userid"];
            $title = "Congratulations!";
            $plain = "You have been assign to the learning path, {$lpath->name}";
            $users[]= $DB->get_record('user',["id"=>$userid]);
            $html = '   <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 6px;">You have been assign to the learning path,  '.$lpath->name.' </div>';
            $url ="$CFG->wwwroot/local/learning_path/paths.php?id=$lpath->id";
            $link ='<a href="'.$url.'" style="background-color: #3f4ec0;color: white;padding: 18px 56px;text-align: center;text-decoration: none;display: inline-block;font-family: Roboto,sans-serif;font-size: 1.25em;border-radius: 7px;">Go to path</a>';


            break;
        case 'stepcomplete' :
            $lpath=$data["lpath"];
            $step=$data["step"];
            if(!is_object($step)){
                $step = $DB->get_record('learning_path_steps', ['id' => $step]);
            }
            $userid=$data["userid"];
            lpath_event_triger('stepcomplete',$userid,$lpath->id,$step->id);
            $title = "Congratulations!";
            $plain = "You have been completed {$lpath->name} learning path, step  {$step->name}";
            $users[]= $DB->get_record('user',["id"=>$userid]);
            $html = '   <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 6px;">You have been completed '.$lpath->name.' learning path, step '.$step->name.'</div>';
            $url ="$CFG->wwwroot/local/learning_path/paths.php?id=$lpath->id";
            $link ='<a href="'.$url.'" style="background-color: #3f4ec0;color: white;padding: 18px 56px;text-align: center;text-decoration: none;display: inline-block;font-family: Roboto,sans-serif;font-size: 1.25em;border-radius: 7px;">Go to path</a>';

            break;
        case 'stepcompletemanualcreaternotfy' :
            $lpath=$data["lpath"];
            $step=$data["step"];
            $userid=$data["userid"];
            $users[]= $DB->get_record('user',["id"=>$lpath->creatby]);
            $title = "Need user Learning path level up approved";
            $plain = "Need user Learning path level up approved, Path :$lpath->name -  User:".$users[0]->firstname . $users[0]->lastname;

            $html = '<div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 6px;">Need user Learning path level up approved.</div>';
            $html .= '<div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 29px;">Path name : '.$lpath->name.'</div>';
            $html .= '<div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 29px;">Current step : '.$step->name.'</div>';
            $html .= '<div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 29px;">User name : '.$users[0]->firstname . $users[0]->lastname.'</div>';
            $url ="$CFG->wwwroot/local/learning_path/pathlevelup.php";
            $link ='<a href="'.$url.'" style="background-color: #3f4ec0;color: white;padding: 18px 56px;text-align: center;text-decoration: none;display: inline-block;font-family: Roboto,sans-serif;font-size: 1.25em;border-radius: 7px;">Go to page</a>';

            break;
        case 'pathcomplete' :
            $lpath=$data["lpath"];
            $userid=$data["userid"];
            $title = "Congratulations!";
            $plain = "You have been completed {$lpath->name} learning path ";
            $users[]= $DB->get_record('user',["id"=>$userid]);
            lpath_event_triger('pathcomplete',$userid,$lpath->id,false);
            $html = '   <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 6px;">You have been completed '.$lpath->name.' learning path</div>';
            $url ="$CFG->wwwroot/local/learning_path/paths.php?id=$lpath->id";
            $link ='<a href="'.$url.'" style="background-color: #3f4ec0;color: white;padding: 18px 56px;text-align: center;text-decoration: none;display: inline-block;font-family: Roboto,sans-serif;font-size: 1.25em;border-radius: 7px;">Go to path</a>';

            break;
        case 'addnewsteptopath' :
            $lpath=$data["lpath"];
            $step=$data["step"];
            $title = "New step added your learning path";
            $plain = "New step added your learning path, Path name - {$lpath->name} ";
            $path_users = $DB->get_records_sql('select userid from {learning_path_users} where learning_path=? and timecompleted is NULL ',[$lpath->id]);
            $tmp=[];
            foreach ($path_users as $u){
                $tmp[]=$u->userid;
            }
            $users=user_get_users_by_id($tmp);


            $html = '   <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 6px;">Path name - '.$lpath->name.'</div>
                        <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 29px;">Step name - '.$step->name.'</div>';
            $url ="$CFG->wwwroot/local/learning_path/paths.php?id=$lpath->id";
            $link ='<a href="'.$url.'" style="background-color: #3f4ec0;color: white;padding: 18px 56px;text-align: center;text-decoration: none;display: inline-block;font-family: Roboto,sans-serif;font-size: 1.25em;border-radius: 7px;">Go to path</a>';

            break;
        case 'pathauthorization' :
            $d=$data["lpath"];
            $status=$data["status"];
            $context = context_system::instance();
            $users[]= $DB->get_record('user',["id"=>$d->creatby]);


         //   $users= get_users_by_capability($context,'local/learning_path:publish');

            $title = "New learning path requested to approve";
            $plain = "New learning path requested to approve, Path name - {$d->name} Status - $status";

            $html = '   <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 6px;">Path name - '.$d->name.'</div>
                        <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 29px;">Status - '.$status.'</div>';
            $url ="$CFG->wwwroot/local/learning_path/paths.php?id=$d->id";
            $link ='<a href="'.$url.'" style="background-color: #3f4ec0;color: white;padding: 18px 56px;text-align: center;text-decoration: none;display: inline-block;font-family: Roboto,sans-serif;font-size: 1.25em;border-radius: 7px;">Go to path</a>';
            break;
        case 'pathauthorizationrequest' :
            $d=$data["lpath"];
            $context = context_system::instance();
            $cruser= $DB->get_record('user',["id"=>$d->creatby]);
            $users= get_users_by_capability($context,'local/learning_path:publish');
            $title = "New learning path requested to approve";
            $plain = "New learning path requested to approve, Path name - {$d->name} Creator - $cruser->firstname $cruser->lastname";

            $html = '   <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 6px;">Path name - '.$d->name.'</div>
                        <div style="font-family:Roboto,sans-serif;font-size: 1.25em;padding-bottom: 29px;">Path creator - '.$cruser->firstname. $cruser->lastname.'</div>';
            $url ="$CFG->wwwroot/local/learning_path/paths.php?id=$d->id";
            $link ='<a href="'.$url.'" style="background-color: #3f4ec0;color: white;padding: 18px 56px;text-align: center;text-decoration: none;display: inline-block;font-family: Roboto,sans-serif;font-size: 1.25em;border-radius: 7px;">Go to path</a>';
            break;
    }
    foreach ($users as $u){
        $h ="";
        $h = '<div style="font-family:Roboto,sans-serif;text-align: center;width: 100%;">
                        <div style="font-family:Roboto,sans-serif;text-align: center;padding-top: 57px;padding-bottom: 20px;font-size: 1.5625em;">Hello '. (empty($u->firstname) ? $u->username : $u->firstname) .',</div>' . $html .'</div>'.$link;
        $email_status = send_email($color, $title, $u, $h, $plain,'','',$sendmail,$sendsms);
    }

    return $email_status;
}


function lpath_get_enrold_users_list($lpath =0,$node, $mode = 0,$page=-1,$perpage=10,$search='' ,$order='',$count=false,$columns =[])
{
    global $DB, $CFG, $LOGGER,$USER;
//    $LOGGER->info('$node - '.json_encode($node));
//    $LOGGER->info('$mode - '.$mode);
//    $LOGGER->info('$page - '.$page);
//    $LOGGER->info('$perpage - '.$perpage);
   // $fullname = $DB->sql_fullname();
//    if (is_int($node)) $node = hierarchy_get_node($node);
//    $select = " (cohortid={$node->reference}";
//    if ($mode) {
//        $nodes = hierarchy_get_child_nodes_recursive($node);
//        foreach ($nodes as $n) {
//            if (empty($n->reference)) continue;
//            $select = "$select OR cohortid={$n->reference}";
//        }
//    }
    if($node==false){
//        $LOGGER->info('$str - 111');

        $hn = hierarchy_get_node_by_user($USER->id);
//        $LOGGER->info('$str - '.json_encode($hn));

    }else{
//        $LOGGER->info('$str - 222');

        $hn = hierarchy_get_node($node);
    }

    if(!$hn){
        return false;
    }
//    $LOGGER->info('$str - '.json_encode($hn));
    $str = hierarchy_get_path_by_node_str($hn);
//    $LOGGER->info('$str - '.$str);
    if($str){
        if($mode ==1){
            $select = "u.hierarchy like ('$str')";
        }else{
            $select = "u.hierarchy like ('$str%')";
        }
    }

    $select = "$select AND u.deleted <> 1 AND u.id > :guestid";
    $params = array('guestid' => 2);




    if ($search != "") {
        $search = "AND (". $search .")";
    }
    $limit="";
    if (!$count && $page != -1) {
        $limit .= " LIMIT " . $page * $perpage . ", $perpage";
    }


    if ($CFG->adminusers) {
        //ignore admins
        $select = "$select AND u.id NOT IN ($CFG->adminusers)";
    }
    if($lpath !==0){
        $select = "$select AND lps.learning_path = $lpath ";

    }

    if($columns) {
        $tmp = $columns;
    }else{
        $tmp = ["lps.id", "firstname", "u.email", 'ud.name', 'u.idnumber', 'u.hierarchy', 'lps.timestart', 'lpps.stepname', 'lpp.progress', 'lps.timecompleted'];
    }

    $sort = " ORDER BY lps.id ASC";
    if($order){
        $sort ="ORDER BY ".$tmp[$order[0]['column']]." ".$order[0]['dir'];
    }

    // warning: will return UNCONFIRMED USERS
    $ss = "SELECT lps.id AS id ,u.id as userid,u.username,u.firstname,u.lastname, u.email, u.idnumber, u.aim, u.lastaccess, u.timecreated, u.confirmed, u.mnethostid, u.suspended, u.department, u.phone1, u.designation, ud.name AS designationname , u.nic,u.hierarchy ,u.dob,u.doj,u.gender ,lps.learning_path ,lps.timestart,lps.timecompleted ,lpp.progress ,lpps.stepname , lp.name as pathname
            FROM {learning_path_users} lps 
            INNER JOIN (SELECT lpss.learning_path,lpp.userid, sum(lpp.progress)/count(lpss.id) as progress  
                            FROM {learning_path_steps} lpss 
                             JOIN {learning_path_progress} lpp on lpss.id= lpp.stepid 
                              group by lpss.learning_path, lpp.userid) lpp on lps.learning_path = lpp.learning_path AND lpp.userid = lps.userid
                              
            LEFT JOIN (SELECT ls.learning_path,lp.userid, ls.name as stepname
                            FROM {learning_path_steps} ls 
                             JOIN {learning_path_progress} lp on ls.id= lp.stepid where lp.status=2
                              group by ls.learning_path, lp.userid) lpps on lps.learning_path = lpps.learning_path AND lpps.userid = lps.userid    
            INNER JOIN {learning_paths} lp on lps.learning_path = lp.id      
            JOIN  {user} u ON lps.userid = u.id
            LEFT JOIN {user_designation} ud ON ud.id = u.designation
            WHERE $select $search
            $sort $limit";
  //  $LOGGER->info('sql - '.$ss);
    if($count){
       // $LOGGER->info('sql - '.$ss);
        $ss = "SELECT count(lps.id) as count 
           FROM {learning_path_users} lps 
             INNER JOIN (SELECT lpss.learning_path,lpp.userid, sum(lpp.progress)/count(lpss.id) as progress  
                            FROM {learning_path_steps} lpss 
                             JOIN {learning_path_progress} lpp on lpss.id= lpp.stepid 
                              group by lpss.learning_path, lpp.userid) lpp on lps.learning_path = lpp.learning_path AND lpp.userid = lps.userid
              LEFT JOIN (SELECT ls.learning_path,lp.userid, ls.name as stepname
                            FROM {learning_path_steps} ls 
                             JOIN {learning_path_progress} lp on ls.id= lp.stepid where lp.status=2
                              group by ls.learning_path, lp.userid) lpps on lps.learning_path = lpps.learning_path AND lpps.userid = lps.userid    
            INNER JOIN {learning_paths} lp on lps.learning_path = lp.id                  
            JOIN  {user} u ON lps.userid = u.id
            LEFT JOIN {user_designation} ud ON ud.id = u.designation
            WHERE $select $search
            $sort $limit";

    //    $LOGGER->info('sql - '.$ss);
        $u = $DB->get_record_sql($ss,$params);


        return $u->count;
    }
    $u = $DB->get_records_sql($ss,$params);
  //  $LOGGER->info('sql - record ount  '.json_encode($u));
    return array_values($u);

}


function delete_user_in_path($enrolment_id){
    global $DB,$USER;
      $deleted_enrolment=  $DB->get_record('learning_path_users',["id"=>$enrolment_id]);
    if(can_assign_path($deleted_enrolment->learning_path)) {
        $tx = $DB->start_delegated_transaction();
        $DB->delete_records('learning_path_users',["id"=>$enrolment_id]);
        $DB->delete_records('learning_path_progress',["learning_path"=>$deleted_enrolment->learning_path ,"userid"=>$deleted_enrolment->userid]);
        $data =new stdClass();
        $data->enrolmentid =$enrolment_id;
        $data->pathid =$deleted_enrolment->learning_path;
        $data->userid =$deleted_enrolment->userid;
        $data->deletedby =$USER->id;
        $data->timecreated =time();
        $DB->insert_record('learning_path_users_deleted',$data);
        $tx->allow_commit();
    }else{
        return false;
    }
    return true;
}

function reassign_user_in_path($pathid,$userid){
    global $DB,$USER,$LOGGER;
    $enrolment=  $DB->get_record('learning_path_users',["learning_path"=>$pathid ,"userid"=>$userid]);
    if(can_assign_path($enrolment->learning_path)) {
        $tx = $DB->start_delegated_transaction();
        $DB->delete_records('learning_path_progress',["learning_path"=>$enrolment->learning_path ,"userid"=>$enrolment->userid]);
        $enrolment->timecompleted=null;
        $enrolment->timeupdated=time();
        $enrolment->enrol_method=LPATH_ENROLMETHOD_MANUAL;
        $enrolment->enrol_status=LPATH_ENROLMENT_STATUS_NOTSTARTED;
        $DB->update_record('learning_path_users',$enrolment);
        $rep=  enrol_user_to_learining_path($pathid,[$userid]);
        $tx->allow_commit();
    }else{
        return false;
    }
    return $rep;
}

function stepextend_user_in_path($pathid,$userid,$duration){
    global $DB,$USER,$LOGGER;

    $inprogressstep=$DB->get_record('learning_path_progress',["learning_path"=>$pathid,"userid"=>$userid,"status"=>LPATH_PROGRESS_STATUS_INPROGRESS]);
    $pathuserdata=  $DB->get_record('learning_path_users',["learning_path"=>$pathid ,"userid"=>$userid]);

    if($inprogressstep){
        lpath_enrol_user_to_course($inprogressstep->stepid,$pathuserdata,$duration);
    }else{
        return false;
    }
return true;
}

function get_managed_courses_with_authorized(){
    global $USER, $CFG;
    require_once($CFG->dirroot. "/local/authorization/lib.php");
    $list = [];
    $courses = get_courses('all','c.id ASC');
    foreach($courses as &$course) {
        if ($course->id == SITEID) continue;
        $context = context_course::instance($course->id);
        if (has_capability("moodle/course:update", $context, $USER) || has_capability("local/assign:assign_course", $context, $USER)) {
            $re=local_authorization_approved($course->id);
           if( $re == 1){
               $list[] = $course;
           };
        }
    }
    return $list;
}


function lpath_event_triger($event,$userid,$lpathid,$stepid=false){
    global $LOGGER;
    $LOGGER->info('$event -'.$event);
    switch ($event) {
        case 'pathassign' :


            break;
        case 'stepcomplete' :
            $LOGGER->info('$event -1');
            $event = \local_learning_path\event\learning_path_step_completed::create(array("userid"=>$userid,"objectid"=> $stepid,'other'=>$lpathid,'context' => context_system::instance()));
            $LOGGER->info('$event -2');
            $event->trigger();
            break;
        case 'stepcompletemanualcreaternotfy' :

            break;
        case 'pathcomplete' :
            $LOGGER->info('$event -3');
            $event = \local_learning_path\event\learning_path_completed::create(array("userid"=>$userid,"objectid"=> $lpathid,'context' => context_system::instance()));
            $LOGGER->info('$event -4');
            $event->trigger();
            break;
        case 'addnewsteptopath' :

            break;
        case 'pathauthorization' :

            break;
        case 'pathauthorizationrequest' :

            break;
    }
}
<?php



define('AJAX_SCRIPT', true);
require_once('../../config.php');
//require_once('../../fop-lib.php');
//force_login();
require_once("$CFG->dirroot/local/learning_path/lib.php");
//require_once("$CFG->dirroot/local/course_pool/lib.php");

//require_once($CFG->dirroot.'/local/users/editlib.php');
require_once($CFG->dirroot.'/lib/gdlib.php');
require_once($CFG->dirroot.'/lib/moodlelib.php');

$context = context_system::instance();
require_sesskey();
$action = required_param('action', PARAM_TEXT);

$PAGE->set_context(context_system::instance());
$outcome = new stdClass();
$outcome->error = false;
$outcome->outcome = false;
//$LOGGER->info('get_user_list - '.$action);
switch ($action) {
    case 'getpaths':
        $search = optional_param('search', false, PARAM_TEXT);

        if (isset($search) && strlen($search) > 0 ){
            $search ="name like '%$search%'";
        }
        $rep = get_all_lpaths(-1,'',$search);
        if($rep){
            $data=[];
            foreach ($rep as $r) {
                $data[]=["id"=>$r->id,"name"=>$r->name, "description"=>$r->description];
            }
            $outcome->error =false;
            $outcome->outcome = $data;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }
        break;
    case 'getpathsalldetails':
        $page = optional_param('page', 0, PARAM_INT);
        $perpage = optional_param('perpage', 10, PARAM_INT);
        $count = optional_param('count', 1, PARAM_INT);
        $search = optional_param('search', false, PARAM_TEXT);
        $status = optional_param('status', -1, PARAM_INT);
        if ($search) $search = json_decode($search);
        $tmp = [];
        if (isset($search->path) && strlen($search->path) > 0 ){
            array_push($tmp, "name like '%$search->path%'");
        }
        if (count($tmp) > 0) $where =join(" AND ", $tmp);
        $filter = '';
        if($status !== -1 && count($tmp) > 0){
            $filter = " and status = $status";
        }else if($status !== -1){
            $filter = " status = $status";
        }
        $search= "$where"."$filter";


        $rep = get_all_lpaths($page,$perpage,$search);
        $count = get_all_lpaths($page,$perpage,$search,true);
        foreach ($count as $c){
            $tmpcount=intval($c->count);
        }
        $count=$tmpcount;
       // $LOGGER->info('sql - '.json_encode($count));
        if($rep){
            $data=[];
            foreach ($rep as $r) {
                $r->timecreated = date('Y-m-d h:i a',$r->timecreated);
                if($r->authorizeddate) {
                    $r->authorizeddate = date('Y-m-d h:i a', $r->authorizeddate);
                }
                if($r->authorizedby){
                    $u =$DB->get_record('user',['id'=>$r->authorizedby]);
                    $r->authorizedby = $u->firstname ." ".$u->lastname;
                }
                if($r->creatby){
                    $u =$DB->get_record('user',['id'=>$r->creatby]);
                    $r->creatby = $u->firstname ." ".$u->lastname;
                }

                $data[]=$r;

            }

           // $LOGGER->info('$rep order - '.json_encode($data));
            $outcome->error =false;
            $outcome->outcome = $data;
            $outcome->count = $count;
            $outcome->page = $page;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
            $outcome->count = 0;
            $outcome->page = $page;
        }
        break;
    case 'getpathdata':
        $id =required_param('id',PARAM_INT);
        $rep = lpath_get_path($id);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }
        break;
    case 'updatepath':
       $id =required_param('id',PARAM_INT);
       $lpathname =required_param('lpathname',PARAM_TEXT);
       $lpathdescription =required_param('lpathdescription',PARAM_TEXT);
        $enrollmethod =required_param('enrollmethod',PARAM_INT);
        $rep =lpath_update($id,$lpathname, $lpathdescription,$enrollmethod);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }
        break ;
    case 'createpath':
        $lpathname =required_param('lpathname',PARAM_TEXT);
        $lpathdescription =required_param('lpathdescription',PARAM_TEXT);
        $enrollmethod =required_param('enrollmethod',PARAM_INT);
        $rep =lpath_create($lpathname, $lpathdescription,$enrollmethod);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'getcourses':
        $rep= get_managed_courses_with_authorized();
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }
        break;
    case 'addstep':
        $lpathid =required_param('pathid',PARAM_INT);
        $stepname =required_param('stepname',PARAM_TEXT);
        $duration =required_param('duration',PARAM_INT);
        $completionmethod=required_param('completionmethod',PARAM_INT);
        $courses=required_param('courses',PARAM_RAW);
        $ordernew =0;
        $order =$DB->get_record_sql('select steps_order from {learning_path_steps} WHERE learning_path =? ORDER BY steps_order DESC limit 1',[$lpathid]);
        if($order){
            $ordernew =$order->steps_order +1;
        }else{
            $ordernew =1;
        }
        $rep =lpath_add_step($lpathid, $stepname,$description="", $ordernew, $duration,  $courses, $completionmethod );
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'updatestep':
        $lpathid =required_param('pathid',PARAM_INT);
        $stepid =required_param('stepid',PARAM_INT);
        $stepname =required_param('stepname',PARAM_TEXT);
        $duration =required_param('duration',PARAM_INT);
        $completionmethod=required_param('completionmethod',PARAM_INT);
        $courses=required_param('courses',PARAM_RAW);
       // $LOGGER->info('$stepid - ' .$stepid);
        $rep =lpath_update_step($lpathid,$stepid, $stepname,$description="", $duration,  $courses, $completionmethod );
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'getstep':
        $stepid =required_param('stepid',PARAM_INT);

        $rep =lpath_get_step($stepid);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'deletestep':
        $stepid =required_param('stepid',PARAM_INT);
        $pathid =required_param('pathid',PARAM_INT);
        $rep =step_delete($pathid,$stepid);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'changepathstatus':
        $pathid =required_param('pathid',PARAM_INT);
        $rep =change_path_status($pathid);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'enrolllearningpath':
        $pathid =required_param('pathid',PARAM_INT);
        $rep =enrol_user_to_learining_path($pathid,[$USER->id],1);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'getuserpendingstepup':


        $page = optional_param('page', 0, PARAM_INT);
        $perpage = optional_param('perpage', 10, PARAM_INT);
        $count = optional_param('count', 1, PARAM_INT);
        $search = optional_param('search', false, PARAM_TEXT);
        $status = optional_param('status', -1, PARAM_INT);
        $node = optional_param('node', false, PARAM_INT);
        $mode = optional_param('mode', 1, PARAM_INT);
        if ($search) $search = json_decode($search);
        $where="";
        $tmp = [];
        if (isset($search->path) && strlen($search->path) > 0 ){
            array_push($tmp, "lp.name like '%$search->path%'");
        }
        if (count($tmp) > 0) $where ="AND " .join(" AND ", $tmp);
        $filter = '';
        if($status !== -1 && count($tmp) > 0){
            $filter = " and status = $status";
        }else if($status !== -1){
            $filter = " status = $status";
        }
        $search= "$where"."$filter";


        $rep = get_user_to_pending_stepup($page,$perpage,$search ,$node ,$mode);
        $count = get_user_to_pending_stepup($page,$perpage,$search,$node ,$mode,true);

            foreach ($rep as &$r){
                $r->timecreated =date("Y-m-d h:i",$r->timecreated );
             }

        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
            $outcome->count = intval($count->count);
            $outcome->page = $page;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
            $outcome->count = intval($count->count);
            $outcome->page = $page;
        }

        break;
    case 'manualuserenroment':
        $pathid =required_param('pathid',PARAM_INT);
      //  $LOGGER->info($pathid);
        $userid =required_param('userid',PARAM_TEXT);
        $userid =json_decode($userid);
        //$LOGGER->info('daddas'.json_encode($userid));
        $rep =enrol_user_to_learining_path($pathid,$userid);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'deletepath':
        $pathid =required_param('pathid',PARAM_INT);
        $rep =path_delete($pathid);
        if($rep){
            $outcome->error =false;
            $outcome->outcome = $rep;
        }else{
            $outcome->error =true;
            $outcome->outcome = false;
        }

        break;
    case 'canassignpath':
        $pathid=required_param('id',PARAM_INT);
        $rep =can_assign_path_with_status($pathid);
        $outcome->error =$rep["error"];
        $outcome->outcome = $rep["outcome"];
        break;
    case "get_user_list" :
      //  $LOGGER->info('get_user_list - ');

        $lpath = required_param("lpath", PARAM_INT);
        $node = required_param("node", PARAM_INT);
        $mode = required_param("mode", PARAM_INT);
        $start = required_param("start", PARAM_INT);
        $length = required_param("length", PARAM_INT);
        $draw = required_param("draw", PARAM_INT);
        $page =$start/$length;

        $search = optional_param("search",'', PARAM_TEXT);
        $order = optional_param_array("order",false, PARAM_TEXT);
        //$order=   $_POST['order'];
        // $columns = optional_param("columns",'', PARAM_RAW);
        $search =$search["value"];

//        if($node === 0) {
//            $node = hierarchy_get_node_by_user($USER->id);
//        }

        //  $tmp=["u.id","firstname","u.email",'ud.name','u.department','u.idnumber','u.hierarchy'];
        $ssql ='';
        if($search!=""){
            $ssql = "u.firstname LIKE '%$search%' OR u.lastname LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%' OR u.email LIKE '%$search%' OR ud.name LIKE '%$search%' OR u.department LIKE '%$search%' OR u.idnumber LIKE '%$search%' OR u.hierarchy LIKE '%$search%' ";
            $pieces = explode(" ", $search);

            if(sizeof($pieces)>1){
                $ssql .= "OR concat(u.lastname,' ',u.firstname) LIKE '%$search%' OR concat(u.firstname,u.lastname) LIKE '%$search%' OR concat(u.firstname,' ',u.lastname) LIKE '%$search%'";
            }
        }
        $search =$ssql;
       // $LOGGER->info('get_user_list - '.json_encode($lpath));
        $count = lpath_get_enrold_users_list($lpath,$node,$mode,$page,$length,$search,$order,true,[]);
        $data = lpath_get_enrold_users_list($lpath,$node,$mode,$page,$length,$search,$order,false,[]);
        foreach($data as $record){
            if($record->timecompleted != 0){
                $record->timecompleted = date('Y-m-d H:i:s', $record->timecompleted);
            }
            else{
                $record->timecompleted = "-";
            }

            if($record->timestart != 0){
                $record->timestart = date('Y-m-d H:i:s', $record->timestart);
            }

//            $record->designationname ="-";
            if($record->designationname == null){
                $record->designationname ="-";
            }
            $record->progress = round($record->progress ,2)."%";
            $record->hierarchy = hierarchy_get_path_by_user_abbreviation($record->userid);
        }

        $resp->error = false;
        $resp->draw = $draw;
        $resp->recordsTotal = $count;
        $resp->recordsFiltered =$count;
        $resp->data = $data;
       // $LOGGER->info('user - '.json_encode($resp));
        $outcome =$resp;
        break;
    case "deleteuser":
        $enrolment_id = required_param("id", PARAM_INT);
        $outcome->outcome =delete_user_in_path($enrolment_id);
        break;
    case "reassign":
        $pathid = required_param("pathid", PARAM_INT);
        $userid = required_param("userid", PARAM_INT);
        $outcome->outcome =reassign_user_in_path($pathid,$userid);
        break;
    case "stepextend":
        $pathid = required_param("pathid", PARAM_INT);
        $userid = required_param("userid", PARAM_INT);
        $duration = required_param("duration", PARAM_INT);
        $outcome->outcome =stepextend_user_in_path($pathid,$userid,$duration);
        break;

}

echo json_encode($outcome);
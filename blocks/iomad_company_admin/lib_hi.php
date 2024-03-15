<?php
/**
 * Created by IntelliJ IDEA.
 * User: dryize
 * Date: 4/1/14
 * Time: 5:04 PM
 */


/**
 * hierarchy related management functions, this file needs to be included manually.
 *
 * @package    local_hierarchy
 * @copyright  2014 onwards Prabath Perera (dryize@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


defined('MOODLE_INTERNAL') || die;


require_once($CFG->dirroot . '/cohort/locallib.php');
//require_once("locallib.php");
require_once("$CFG->dirroot/local/hierarchy/locallib.php");

define("HIERARCHY_VIEW_USER",1);
define("HIERARCHY_EDIT_USER",2);
define("HIERARCHY_VIEW_USER_REPORT",3);
define("HIERARCHY_ASSIGN_USER_COURSE",4);
define("HIERARCHY_ASSIGN_USER_QUIZ",5);
define("HIERARCHY_CREATE_CHILD_NODE",6);
define("HIERARCHY_ASSIGN_USERS_TOME",7);
define("HIERARCHY_ASSIGN_USERS_TO_BELOW",8);
define("HIERARCHY_VIEW_CHILD_NODE",9);


function hierarchy_update_usertable_user($userid){
    global $DB;
    $hn = get_node_by_user($userid);
    $str = hierarchy_get_path_by_node_str($hn);
    if(!isset($hn->category)){
        $hn->category =0;
    }
    if ($hn !== false) {
        $DB->execute("UPDATE {user} SET hierarchy=? , node_category =? WHERE id=?", [$str,$hn->category,$userid]);
    }else{
        $DB->execute("UPDATE {user} SET hierarchy=null ,node_category =0 WHERE id=?", [$userid]);
    }
}

function hierarchy_update_usertable(){
    global $DB;

    //update all users
    $users = $DB->get_records('user', [], '', 'id');
    foreach ($users as $user) {
        hierarchy_update_usertable_user($user->id);
    }
}

function hierarchy_get_path_by_node_str($node, $label = false){
    $hp = hierarchy_get_path_by_node($node);
    $str = '';
    if(!$hp) return $str;
    foreach ($hp as $p) {
        $str .= ("/" . ($label==true ? $p->label : $p->id));
    }
    return $str;
}

function hierarchy_create_node($label, $parent,$color,$abbreviation=""){
    global $DB, $LOGGER;

    try {
        $levelid = $parent->level + 1;

        $cohort = new stdClass();
        $cohort->name = $label;
        $cohort->description = "";
        $cohort->contextid = context_system::instance()->id;
        $cohort->id = cohort_add_cohort($cohort);

        $node = new stdClass();
        $node->level = $levelid;
        $node->parent = $parent->id;
        $node->label = $label;
        $node->color = $color;
        $node->reference = $cohort->id;
        $node->abbreviation = $abbreviation;

        $node->id = $DB->insert_record("hierarchy_node", $node);

        return $node;
    }catch (Exception $ex){
        //$LOGGER->error("Hierarchy create node: " . $ex->getMessage());
        return false;
    }
}

function hierarchy_update_node($node,$label,$color,$abbreviation="",$category=""){
    global $DB;


    if(!$node instanceof stdClass){
        $node = hierarchy_get_node($node);
        if($node==false || $node==null)return;
    }

    if($abbreviation=="" && $label!=""){
        $abbreviation = substr($label,0,1);
    }

    $node->label=$label;
    $node->color=$color;
    $node->abbreviation=$abbreviation;
    $node->category=$category;

    $DB->update_record("hierarchy_node",$node);

    $cohort = new stdClass();
    $cohort->name=$label;
    $cohort->description="";
    $cohort->contextid=context_system::instance()->id;
    $cohort->id = $node->reference;
    cohort_update_cohort($cohort);

    return $node;
}

function hierarchy_delete_node($node,$moveUser=0){
    global $DB,$LOGGER;



    if(!$node instanceof stdClass){
        $node = hierarchy_get_node($node);
        if($node==false || $node==null)return false;
    }

    if($moveUser >0 && !$moveUser instanceof stdClass){
        $moveUser = hierarchy_get_node($moveUser);
        if($moveUser==false || $moveUser==null)return false;
    }

    if($moveUser >0 && $node->id == $moveUser->id){
        return false;
    }

    if($moveUser >0){
        hierarchy_node_users_swap($node,$moveUser);
    }
    if ($DB->delete_records("hierarchy_node",array("id"=>$node->id))){
        $cohort = new stdClass();
        $cohort->component = false;
        $cohort->contextid = context_system::instance()->id;
        $cohort->id = $node->reference;
        cohort_delete_cohort($cohort);
    };

    return true;
}

function hierarchy_node_users_swap($oldnode,$newnode){
   $users= hierarchy_get_users($oldnode);
    if(count($users)>0) {
        foreach ($users as $user){
            hierarchy_remove_user_from_node($oldnode, $user->id);
            hierarchy_add_user_to_node($newnode, $user->id);
        }
    }
    return true;
}

function hierarchy_get_node($id){
    global $DB;
    return $DB->get_record("hierarchy_node",array("id"=>$id));
}

function hierarchy_get_child_nodes($id,$array=false){
    global $DB;
    //$list = $DB->get_records("hierarchy_node",array("parent"=>$id));
    $sql = "SELECT hn.*, hd.label as dept
                  FROM {hierarchy_node} hn
                  LEFT JOIN {hierarchy_departments} hd ON hd.id = hn.department
                  WHERE parent = $id";

    $list = $DB->get_records_sql($sql);

    if($array){
        $tmp = array();
        foreach($list as $item){
            array_push($tmp,$item);
        }
        return $tmp;
    }else{
        return $list;
    }
}

function hierarchy_get_child_node_by_label($parent, $label){
    global $DB;
    $n = $DB->get_record('hierarchy_node', array('parent'=>$parent, 'label'=>trim($label) ));
    if($n){
        return hierarchy_get_node($n->id);
    }else{
        return hierarchy_create_node($label, hierarchy_get_node($parent), rand_color(), strtoupper(substr($label,0,2)));
    }
}

function rand_color() {
    return sprintf('#%06X', mt_rand(0, 0xFFFFFF));
}

function hierarchy_count_child_nodes($id){
    global $DB;
    return $DB->count_records("hierarchy_node",array("parent"=>$id));
}

function hierarchy_get_child_nodes_recursive_nested($top){
    global $LOGGER;
    $nodes = array();
    if(!is_object($top)){
        return;
    }
   // array_push($nodes,$top);
    $tmp = hierarchy_get_child_nodes($top->id);
    foreach($tmp as $t) {
        array_push($nodes, $t);
       $node= hierarchy_get_child_nodes_recursive_nested($t);
        $nodes= array_merge($nodes,$node);
    }
//
//    $L2 = array();
//    foreach($tmp as $t){
//        $tmp2 = hierarchy_get_child_nodes($t->id);
//        foreach($tmp2 as $t2) {
//            array_push($nodes, $t2);
//            array_push($L2, $t2);
//        }
//    }
//
//
//    foreach($L2 as $t){
//        $L3 = hierarchy_get_child_nodes($t->id);
//        foreach($L3 as $t2) {
//            array_push($nodes, $t2);
//        }
//    }
    return $nodes;
}

function hierarchy_get_child_nodes_recursive($top){
    global $DB;

    $nodes =   $DB->get_records("hierarchy_node",array("parent"=>$top->id));// hierarchy_get_child_nodes($top->id,true);
    foreach($nodes as $node){
        $tmp = $DB->get_records("hierarchy_node",array("parent"=>$node->id));// hierarchy_get_child_nodes($node->id,true);
        if(count($tmp)>0){
            $tmp=array_merge($tmp, hierarchy_get_child_nodes_recursive($node));
        }
        $nodes=array_merge($nodes,$tmp);
    }

    return $nodes;
}

function hierarchy_get_child_nodesid_recursive($topid){
    global $DB,$LOGGER;

    $nodes =   $DB->get_records("hierarchy_node",array("parent"=>$topid));// hierarchy_get_child_nodes($top->id,true);
    foreach($nodes as $node){
        $tmp = $DB->get_records("hierarchy_node",array("parent"=>$node->id),'id','id');// hierarchy_get_child_nodes($node->id,true);
        if(count($tmp)>0){
            $tmp=array_merge($tmp, hierarchy_get_child_nodesid_recursive($node->id));
        }
        $nodes=array_merge($nodes,$tmp);
    }

    return $nodes;
}

function hierarchy_create_level($parent,$name,$label){
    global $DB;

    $level = new stdClass();
    $level->id=null;
    $level->parent=$parent->id;
    $level->name=$name;
    $level->label=$label;
    $level->id=$DB->insert_record("hierarchy_level",$level);
    return $level;
}

function hierarchy_get_level($id){
    global $DB;
    return $DB->get_record("hierarchy_level",array("id"=>$id));
}

function hierarchy_get_child_level($id){
    global $DB;
    return $DB->get_record("hierarchy_level",array("parent"=>$id));
}

function hierarchy_get_free_users(){

}

function hierarchy_assign_course_to_node($node, $courseid, $roleid){
    global $PAGE,$CFG;


    require_once($CFG->dirroot.'/enrol/locallib.php');
    require_once($CFG->dirroot.'/enrol/cohort/locallib.php');

    $course = get_course($courseid);

    $context=context_course::instance($course->id,MUST_EXIST);
    require_capability('enrol/manual:enrol', $context);

    $manager = new course_enrolment_manager($PAGE, $course);

    //$roles = $manager->get_assignable_roles();
    if (!enrol_cohort_can_view_cohort($node->reference)) { //|| !array_key_exists($roleid, $roles)
        throw new enrol_ajax_exception('errorenrolcohort');
    }

    $result = enrol_cohort_enrol_all_users($manager, $node->reference, $roleid);
    if ($result === false) {
        throw new enrol_ajax_exception('errorenrolcohortusers');
    }
}

function hierarchy_has_permission_for($what,$node=null,$user=null){
    global $USER,$CFG,$LOGGER;

    return true;
    //TODO : Fix permission issue
    require_once($CFG->libdir."/accesslib.php");

    if(is_siteadmin()) return true;

    if($user==null) {
        $user = $USER;
    }

    if(is_object($user)) $user=$user->id;

    if($node==null){
        $node = get_node_by_user($user);
    }

    $userNode = get_node_by_user($USER->id);

    if(!(($userNode->id == $node->id) || is_parent_node($userNode->id,$node->id))){
      //  //$LOGGER->info("hierarchy_has_permission_for [not a parent] [$userNode->id $node->id]");
        return false;
    }

    $context = context_system::instance();

    switch($what){
        case HIERARCHY_VIEW_USER :
            return has_capability("local/hierarchy:users_view",$context);
            break;
        case HIERARCHY_EDIT_USER :
            return has_capability("local/hierarchy:users_edit",$context);
            break;
        case HIERARCHY_VIEW_USER_REPORT :
            return has_capability("local/hierarchy:report_view",$context);
            break;
        case HIERARCHY_ASSIGN_USER_COURSE :
            return has_capability("local/hierarchy:assign_users_to_course",$context);
            break;
        case HIERARCHY_ASSIGN_USER_QUIZ :
            return has_capability("local/hierarchy:assign_users_to_quiz",$context);
            break;
        case HIERARCHY_CREATE_CHILD_NODE :
            return has_capability("local/hierarchy:nodes_modify",$context);
            break;
        case HIERARCHY_VIEW_CHILD_NODE :
            return has_capability("local/hierarchy:nodes_view",$context);
            break;
        case HIERARCHY_ASSIGN_USERS_TOME :
            return has_capability("local/hierarchy:assign_users_to_hierarchy",$context);
            break;
        case HIERARCHY_ASSIGN_USERS_TO_BELOW :
            return has_capability("local/hierarchy:assign_users_to_hierarchy",$context);
            break;
        default : return false;
    }
}

function hierarchy_add_user_to_node($node,$userid){
    if(cohort_is_member($node->reference,$userid))return;
    cohort_add_member($node->reference,$userid);

    hierarchy_update_usertable_user($userid);
}

function hierarchy_remove_user($userid){
    global $DB;
    $rep =$DB->execute("UPDATE {user} SET hierarchy=NULL WHERE id=?",[$userid]);
    $rep=$DB->execute("DELETE FROM {cohort_members} WHERE userid=?",[$userid]);
    return $rep;
}

function hierarchy_remove_user_from_node($node,$userid){
    if(!cohort_is_member($node->reference,$userid))return;
    cohort_remove_member($node->reference,$userid);

    hierarchy_update_usertable_user($userid);
}

function hierarchy_get_users2($node,$count=false,$page=-1,$perpage=10,$search=''){
    global $DB;
    $users = null;

    if($count){
        return $DB->count_records_select("cohort_members","cohortid=$node->reference");
    }

    $path = hierarchy_get_path_by_node_str($node);
    if($page==-1) {
        $users = $DB->get_records_select("user", "hierarchy LIKE ?",[$path], '', "id,firstname,lastname,aim,department,idnumber");
    }else{
        $users = $DB->get_records_select("user", "hierarchy LIKE ?",[$path], '', "id,firstname,lastname,aim,department,idnumber", $page*$perpage,$perpage);
    }

    if(count($users)>0) {
        return $users;
    }else{
        return null;
    }
}


/**
 * Who has this capability in this context?
 *
 * This can be a very expensive call - use sparingly and keep
 * the results if you are going to need them again soon.
 *
 * Note if $fields is empty this function attempts to get u.*
 * which can get rather large - and has a serious perf impact
 * on some DBs.
 *
 * @param context $context
 * @param string|array $capability - capability name(s)
 * @param string $fields - fields to be pulled. The user table is aliased to 'u'. u.id MUST be included.
 * @param string $sort - the sort order. Default is lastaccess time.
 * @param mixed $limitfrom - number of records to skip (offset)
 * @param mixed $limitnum - number of records to fetch
 * @param string|array $groups - single group or array of groups - only return
 *               users who are in one of these group(s).
 * @param string|array $exceptions - list of users to exclude, comma separated or array
 * @param bool $doanything_ignored not used any more, admin accounts are never returned
 * @param bool $view_ignored - use get_enrolled_sql() instead
 * @param bool $useviewallgroups if $groups is set the return users who
 *               have capability both $capability and moodle/site:accessallgroups
 *               in this context, as well as users who have $capability and who are
 *               in $groups.
 * @return array of user records
 */
function hierarchy_get_users_by_capability(context $capabilitycontext, $capability,$node,$count=false,$page=-1,$perpage=10,$search='',$mode=0, $withoutcapabilitys,$withoutid) {
   $users = get_users_by_capability($capabilitycontext, $capability);
    if($withoutcapabilitys){

        if($users) {
            foreach ($users as $nu) {
                $status = false;
                foreach ($withoutcapabilitys as $withoutcapability) {
                    if (!has_capability($withoutcapability["capability"], $withoutcapability["context"], $nu)) {
                        //array_push($withoutcapabilityusers, $nu);
                        $status = true;

                    } else {
                        $status = false;
                        break;
                    }

                }

                if ($status == true) {
                    if($withoutid ==$nu->id) continue;

                    $userids[] = $nu->id;
                }

            }
        }
    }else{
        $userids = array_keys($users);
    }
    $test="";

    if(isset($userids) && count($userids)>0){
        $test= hierarchy_get_users($node, $count, $page, $perpage, $search, $mode,$userids);
    }
    return $test;
}

function hierarchy_get_users($node,$count=false,$page=-1,$perpage=10,$search='',$mode=0, $userids = false ,$nodecategory =false, $suspend=false)
{
    global $DB,$LOGGER,$CFG,$USER;

    $sql = "SELECT ";

    if($node===false){
        $node = hierarchy_get_node_by_user($USER->id);
    }
    if (is_int($node)) $node = hierarchy_get_node($node);
    $path = hierarchy_get_path_by_node_str($node);


    if($mode==0){
        $path = "{$path}%";
    }

    if ($count) {
        $sql .= "COUNT(*) AS countxs ";
        //$sql .= "u.id ";
    } else {
        $sql .= "u.id, u.username, u.firstname, u.lastname, u.email, u.idnumber, u.department, u.lastaccess , u.timecreated ,ud.name as designation , u.mailformat ";
    }

    $suspend = "";
    if(!$suspend){
        $suspend = " AND u.suspended=0 ";
    }

    $sql .= "FROM {user} u left join {user_designation} ud on ud.id = u.designation WHERE ";
    $sql .= "hierarchy LIKE '{$path}' AND u.deleted=0 AND u.confirmed=1 $suspend";
    $sql = "$sql AND u.id NOT IN (1,2,$USER->id) ";
    if($userids && sizeof($userids)>0){
        $userids = implode(",",$userids);
        $sql = "$sql AND u.id IN ($userids) ";
    }

    if ($search != "") {
        $sql .= "AND (". $search .")";
    }
    $sql .=" ORDER BY u.firstname ASC ";
    if (!$count && $page != -1) {
        $sql .= " LIMIT " . $page * $perpage . ", $perpage";
    }

    $params = array();
    $rs = null;

    //   //$LOGGER->info($sql);

  //  //$LOGGER->debug("hierarchy data : ".$sql);

    if ($count) {
        $rs = $DB->count_records_sql($sql, $params);
        return $rs;
    } else {

        $rs = $DB->get_recordset_sql($sql, $params);
        $users = array();
        foreach ($rs as $user) {
            array_push($users, $user);
        }
        $rs->close();
        return $users;
    }
}

function hierarchy_get_unassigned_users($count=false,$page=-1,$perpage=10,$search=''){
    global $DB,$CFG;


    $adminusers = $CFG->adminusers;
    if(!empty($adminusers)){
        $adminusers = "$adminusers,$CFG->siteguest";
    }else{
        $adminusers = $CFG->siteguest;
    }


    $sql = "SELECT ";
    if($count){
        $sql .= "COUNT(*) AS count ";
    }else{
        $sql .= "u.id, u.username, u.firstname, u.lastname, u.department, u.idnumber ";
    }
    $sql .= "FROM {cohort_members} com RIGHT JOIN {user} u ON com.userid=u.id WHERE u.deleted=0 AND u.confirmed=1 AND userid IS NULL ";


    if ($search != "") {
        $sql .= "AND (". $search .")";
    }


    $sql = "$sql AND u.id NOT IN ($adminusers)";

    if(!$count && $page!=-1) {
        $sql .= " LIMIT ".$page*$perpage.", $perpage";
    }
    $params = array();
    $rs=null;


    if($count){
        $rs = $DB->count_records_sql($sql, $params);
        return $rs;
    }else{

        $rs = $DB->get_recordset_sql($sql, $params);
        $users = array();
        foreach ($rs as $user) {
            array_push($users,$user);
        }
        $rs->close();
        return $users;
    }
}

function hierarchy_get_path_by_node($node){
    $parent = array($node);
    if($node !=false) {
        while ($node->parent != 0) {
            $node = get_parent_node($node);
            array_push($parent, $node);
        }

        $path = array();
        $c = count($parent) - 1;
        for ($i = $c; $i >= 0; $i--) {
            $path[$c - $i] = $parent[$i];
        }

        return $path;
    }else{
        return false;
    }
}

function hierarchy_get_path_by_user($userid=null){
    $node = hierarchy_get_node_by_user($userid);
    if($node !=false) {
        $path = "/{$node->id}";
        while ($node->parent != 0) {
            $node = get_parent_node($node);
            $path = "/{$node->id}{$path}";
        }
    }else{
        return '';
    }
}

function hierarchy_get_path_by_user_abbreviation($userid = null, &$cache = null){
    $node = hierarchy_get_node_by_user($userid);
    if($node==false) return '';

    if( $cache!=null && array_key_exists($node->id, $cache)){
        return $cache[$node->id];
    }

    $path = hierarchy_get_path_by_node($node);
    if($path==false)return'';

    $str = '';
    foreach($path as $p){
        $str .= $p->abbreviation . "/";
    }
    $str = substr($str, 0, -1);

    if($cache != null){
        array_push($cache, [ $node->id => $str ]);
    }
    return $str;
}

function hierarchy_get_node_by_user($userid=null){
    global $USER;
    if($userid==null) $userid = $USER->id;
    return get_node_by_user($userid);
}

function hierarchy_get_full_path_by_hierarchy_abbreviation($path){
    if($path){
        $real_path = "";
        $nodes = explode("/" , $path);
        for ($i=0 ; $i<count($nodes) ; $i++){
            if($nodes[$i]){
                $node_data = hierarchy_get_node($nodes[$i]);
                $real_path .= (isset($node_data) && isset($node_data->label)) ? "/".$node_data->label : "";
            }
        }
        return $real_path;
    }
    return null;
}

function hierarchy_update_user_using_department($userid,$existing=true){
    global $DB,$LOGGER;

    //get user
    $user = $DB->get_record('user',array('id'=>$userid),'id,department');
    if(!$user) return false;
    if($user->department){
        //get departments node
        $node = $DB->get_record_sql("SELECT hn.*
                                      FROM {hierarchy_node} hn
                                      INNER JOIN {hierarchy_departments} hd ON hd.id = hn.department
                                      WHERE hd.label LIKE ?", [$user->department]);
        //get current node
        $current_node = get_node_by_user($userid);
        if(!$node){
        }else{
            if(!$current_node){
                hierarchy_add_user_to_node($node,$userid);
            }else if($current_node->id != $node->id){
                hierarchy_remove_user_from_node($current_node,$userid);
                hierarchy_add_user_to_node($node,$userid);
            }else {
            //    //$LOGGER->info("[USER UPDATE] [$userid] Noothing to do");
            }
        }
    }else if($existing){
        $current_node = get_node_by_user($userid);
        if($current_node){
            hierarchy_remove_user_from_node($current_node,$userid);
        }
    }
}

function is_in_report_accessible_node($userid = null){
    global $USER,$CFG;
    if($userid==null) $userid = $USER->id;

    $tmp = hierarchy_get_node_by_user($userid);

    foreach($CFG->restrict_reoprt as $rr){
        if($tmp->id == $rr){
            return true;
        }
    }
    /*if($tmp->id == $CFG->hierarchy_top){
        return true;
    }

    if($tmp->id == $CFG->hierarchy_gsd){
        return true;
    }

    if($tmp !=false) {
        while ($tmp->parent != 0) {
            $tmp = get_parent_node($tmp);
            if($tmp->id == $CFG->hierarchy_gsd){
                return true;
            }
        }
    }*/
    return false;
}

function hierarchy_filter_user_list($userslist, $node, $recursive = true){
    $newusers = array();
    $nodeusers = hierarchy_get_users($node, false, -1, -1,'', $recursive?0:1);
    foreach($userslist as $a){
        foreach($nodeusers as $b){
            if ($a->id == $b->id){
                $newusers[$a->id] = $a;
                continue;
            }
        }
    }
    return $newusers;
}

function hierarchy_is_gsd_user(){
    return false;
}

function get_users_with_role_and_hierarchy($roleid,$node=false,$mode=1,$search="",$page=-1,$perpage=10,$count=false){

    global $DB,$USER,$LOGGER;
    $selected_users=[];

    $ssql="";
    if($search!=""){
        $ssql = "u.firstname LIKE '%$search%' OR u.lastname LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%' OR ud.name LIKE '%$search%' OR u.department LIKE '%$search%' OR u.idnumber LIKE '%$search%' OR u.nic LIKE '%$search%'";
        $pieces = explode(" ", $search);

        if(sizeof($pieces)>1){
            $ssql .= "OR concat(u.lastname,' ',u.firstname) LIKE '%$search%' OR concat(u.firstname,u.lastname) LIKE '%$search%' OR concat(u.firstname,' ',u.lastname) LIKE '%$search%'";
        }

        $search =$ssql;
    }
    if($node==false){
        $hn = hierarchy_get_node_by_user($USER->id);
    }else{
        $hn = hierarchy_get_node($node);
    }


    if(!$hn){
        return false;
    }
    $str = hierarchy_get_path_by_node_str($hn);
    if($str){
        if($mode ==1){
            $select = "AND u.hierarchy like ('$str')";
        }else{
            $select = "AND u.hierarchy like ('$str%')";
        }
    }

    $select = "$select AND u.deleted <> 1 AND u.id > 1";
    $params =[] ;//array('guestid' => 2);
    if ($search != "") {
        $search = "AND (". $search .")";
    }
    $limit="";
    if (!$count && $page != -1) {
        $limit .= " LIMIT " . $page * $perpage . ", $perpage";
    }


    $sitecontext =context_system::instance();
    list($ctxcondition, $ctxparams) = $DB->get_in_or_equal($sitecontext->get_parent_context_ids(true), SQL_PARAMS_NAMED, 'ctx');

    $params = array_merge($params, $ctxparams);
    $params['roleid'] = $roleid;
    $sql="SELECT u.id,u.firstnamephonetic,u.lastnamephonetic,u.middlename,u.alternatename,u.firstname,u.lastname,u.email,ra.contextid,ra.component,u.department,u.idnumber,u.email,u.designation,ud.name as designtion FROM {role_assignments} ra
             JOIN {user} u ON u.id = ra.userid
             LEFT JOIN {user_designation} ud ON ud.id = u.designation
             JOIN {context} ctx ON ra.contextid = ctx.id
             WHERE u.id <> 1 AND u.deleted = 0 AND u.confirmed = 1
             AND ctx.id $ctxcondition
             AND ra.roleid = :roleid $select $search $limit";
    if($count){
        $sql="SELECT count(u.id) as count FROM {role_assignments} ra
             JOIN {user} u ON u.id = ra.userid
             LEFT JOIN {user_designation} ud ON ud.id = u.designation
             JOIN {context} ctx ON ra.contextid = ctx.id
             WHERE u.id <> 1 AND u.deleted = 0 AND u.confirmed = 1
             AND ctx.id $ctxcondition
             AND ra.roleid = :roleid $select $search";
        $selected_users=  $DB->get_record_sql($sql,$params);
        return $selected_users->count;
    }

    $selected_users=  $DB->get_records_sql($sql,$params);
    $users=[];
    foreach($selected_users as $id=>$user){
        $users[] = $user;
    }
    return $users;
}

function get_users_without_role_and_hierarchy($roleid,$node=false,$mode=1,$search="",$page=-1,$perpage=10,$count=false){

    global $DB,$USER,$LOGGER;
    $selected_users=[];

    $ssql="";
    if($search!=""){
        $ssql = "u.firstname LIKE '%$search%' OR u.lastname LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%' OR ud.name LIKE '%$search%' OR u.department LIKE '%$search%' OR u.idnumber LIKE '%$search%' OR u.nic LIKE '%$search%'";
        $pieces = explode(" ", $search);

        if(sizeof($pieces)>1){
            $ssql .= "OR concat(u.lastname,' ',u.firstname) LIKE '%$search%' OR concat(u.firstname,u.lastname) LIKE '%$search%' OR concat(u.firstname,' ',u.lastname) LIKE '%$search%'";
        }

        $search =$ssql;
    }
    if($node==false){
        $hn = hierarchy_get_node_by_user($USER->id);
    }else{
        $hn = hierarchy_get_node($node);
    }


    if(!$hn){
        return false;
    }
    $str = hierarchy_get_path_by_node_str($hn);
    if($str){
        if($mode ==1){
            $select = "AND u.hierarchy like ('$str')";
        }else{
            $select = "AND u.hierarchy like ('$str%')";
        }
    }

    $select = "$select AND u.deleted <> 1 AND u.id > 1";
    $params =[] ;//array('guestid' => 2);
    if ($search != "") {
        $search = "AND (". $search .")";
    }
    $limit="";
    if (!$count && $page != -1) {
        $limit .= " LIMIT " . $page * $perpage . ", $perpage";
    }


    $sitecontext =context_system::instance();
    list($ctxcondition, $ctxparams) = $DB->get_in_or_equal($sitecontext->get_parent_context_ids(true), SQL_PARAMS_NAMED, 'ctx');

    $params = array_merge($params, $ctxparams);
    $params['roleid'] = $roleid;

    $sql="SELECT u.id,u.firstnamephonetic,u.lastnamephonetic,u.middlename,u.alternatename,u.firstname,u.lastname,u.email,u.department,u.idnumber,u.email,u.designation,ud.name as designtion 
             FROM {user} u 
             LEFT JOIN {user_designation} ud ON ud.id = u.designation
             WHERE u.id <> 1 AND u.deleted = 0 AND u.confirmed = 1
             AND u.id NOT IN ( SELECT r.userid FROM {role_assignments} r
                          WHERE r.contextid $ctxcondition
                                AND r.roleid = :roleid) $select $search $limit";

    if($count){
        $sql="SELECT count(u.id) as count 
            FROM {user} u 
             LEFT JOIN {user_designation} ud ON ud.id = u.designation
             WHERE u.id <> 1 AND u.deleted = 0 AND u.confirmed = 1
             AND u.id NOT IN ( SELECT r.userid FROM {role_assignments} r
                          WHERE r.contextid  $ctxcondition
                                AND r.roleid = :roleid) $select $search";
        $selected_users=  $DB->get_record_sql($sql,$params);
        return $selected_users->count;
    }
    $selected_users=  $DB->get_records_sql($sql,$params);
    $users=[];
    foreach($selected_users as $id=>$user){
        $users[] = $user;
    }
    return $users;
}

function get_users_with_capability_and_hierarchy(context $context,$capability,$capabilitynotin=[],$withcoursecreator=false,$node=false,$mode=1,$search="",$page=-1,$perpage=10,$count=false){
    global $LOGGER,$DB,$CFG,$USER;

    $ssql="";
    if($search!=""){
        $ssql = "u.firstname LIKE '%$search%' OR u.lastname LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%' OR ud.name LIKE '%$search%' OR u.department LIKE '%$search%' OR u.idnumber LIKE '%$search%' OR u.nic LIKE '%$search%'";
        $pieces = explode(" ", $search);

        if(sizeof($pieces)>1){
            $ssql .= "OR concat(u.lastname,' ',u.firstname) LIKE '%$search%' OR concat(u.firstname,u.lastname) LIKE '%$search%' OR concat(u.firstname,' ',u.lastname) LIKE '%$search%'";
        }

        $search =$ssql;
    }
   // //$LOGGER->info('$search - '.json_encode($search));
    if($node==false){
        $hn = hierarchy_get_node_by_user($USER->id);
       // $hn = hierarchy_get_node_by_user(2);
    }else{
        $hn = hierarchy_get_node($node);
    }
    $contextid = $context->id;
    $contextlevel = $context->contextlevel;
    $aviod_creator ="";
    if($contextlevel==50 && !$withcoursecreator){
        $creator= $DB->get_record('course_pool_course_creator',['courseid'=>$context->instanceid]);
        if($creator){
            $aviod_creator =" AND u.id not in ({$creator->creatorid})";
        }
    }
    if(!$hn){
        return false;
    }
    $str = hierarchy_get_path_by_node_str($hn);
    if($str){
        if($mode ==1){
            $select = "AND u.hierarchy like ('$str')";
        }else{
            $select = "AND u.hierarchy like ('$str%')";
        }
    }

    $select = "$select AND u.deleted <> 1 AND u.id > 1";
    $params =[] ;//array('guestid' => 2);
    if ($search != "") {
        $search = "AND (". $search .")";
    }
    $limit="";
    if (!$count && $page != -1) {
        $limit .= " LIMIT " . $page * $perpage . ", $perpage";
    }


    $notinuserid ="";
    $tmp=[];
    if(sizeof($capabilitynotin)>0){
        foreach ($capabilitynotin as $con) {
            $contextnotin =$con[0];
            $capabilitynotin =$con[1];
            list($insql2, $params2) = $DB->get_in_or_equal($capabilitynotin);
            $params2[] = $contextnotin->id;
            $contextid2 = $contextnotin->id;
            $contextlevel2 = $contextnotin->contextlevel;
            $sql = "SELECT rc.roleid as id 
                    FROM {role_capabilities} rc  
                    WHERE rc.capability $insql2 
                    AND rc.permission =1  
                    AND rc.roleid in 
                            (SELECT DISTINCT(ra.roleid) 
                            FROM {role_assignments} ra 
                            INNER JOIN {context} con on con.id= ra.contextid WHERE  con.id=? )";

            $withoutpermision = $DB->get_records_sql($sql, $params2);
            if (count($withoutpermision) > 0) {
                $roleid2 = array_keys($withoutpermision);
                $roleid2 = implode(',', $roleid2);
                $sqlnotin= "SELECT DISTINCT(ra.userid) as id 
                                FROM {role_assignments} ra
 			                    INNER JOIN {context} cn on cn.id =ra.contextid 
 				                WHERE ra.contextid = {$contextid2} 
 				                AND  roleid in ({$roleid2}) 
 				                AND cn.contextlevel = {$contextlevel2}";
                $userlist=$DB->get_fieldset_sql($sqlnotin);
            }
            //  var_dump($userlist);
            $tmp =array_merge($tmp,$userlist);
        }

        //$tmp = (array)$tmp;
        $tmp = array_values($tmp);
        $tmp = implode(',', $tmp);
        $notinuserid=" AND u.id not in($tmp)";
    }


    $editable=[];
    list($insql, $params) = $DB->get_in_or_equal($capability);
    $params[]=$context->id;
    $sql = "SELECT rc.roleid as id 
              FROM {role_capabilities} rc  
              WHERE rc.capability $insql 
              AND rc.permission =1  
              AND rc.roleid in 
                    (SELECT DISTINCT(ra.roleid) 
                      from {role_assignments} ra 
                      INNER JOIN {context} con on con.id= ra.contextid WHERE  con.id=? )";




    $havepermision = $DB->get_records_sql($sql,$params);
    if (count($havepermision)>0) {
        $roleid = array_keys($havepermision);
        $roleid =implode(',',$roleid);

        $filed =" u.* ";
        if($count){
            $filed ="COUNT(u.id) count ";
        }
        $sql = "SELECT $filed FROM  
                    {user} u
                    LEFT JOIN {user_designation} ud on ud.id = u.designation
                      WHERE u.id in 
                            (SELECT DISTINCT(ra.userid) as instanceid from {role_assignments} ra
 			                  INNER JOIN {context} cn on cn.id =ra.contextid 
 				                        WHERE ra.contextid = {$contextid} 
 				                          AND  roleid in ({$roleid}) 
 				                          AND cn.contextlevel = {$contextlevel}) 
 				      $notinuserid $search  $select $aviod_creator 
                      ORDER BY u.id  DESC $limit";       //50 =CONTEXT_COURSE;
        //$LOGGER->info('$sql new - '.$sql);
        if($count) {
            $editable = $DB->get_record_sql($sql)->count;
        }else{
            $editable = $DB->get_records_sql($sql);
        }

    }
    //$LOGGER->info('count - '.$count);
    return $editable;
}

function get_enrolled_users_with_role_and_hierarchy($courseid,$roleid,$node=false,$mode=1,$search="",$page=-1,$perpage=10,$count=false,$activeonly =true){

    global $DB,$USER,$LOGGER;
    $selected_users=[];

    $ssql="";
    $en_instances = enrol_get_instances($courseid, false);
    if(!sizeof($en_instances)){
        return false;
    }
    $tmpins=[];
    if ($en_instances) {
        foreach ($en_instances as $inst) {
            $tmpins[]=$inst->id;
        }
    }
   // //$LOGGER->info('iaaaaanddfsdfsd');

    //var_dump($tmpins);
    $instances = implode(",",$tmpins);
    if($search!=""){
        $ssql = "u.firstname LIKE '%$search%' OR u.lastname LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%' OR ud.name LIKE '%$search%' OR u.department LIKE '%$search%' OR u.idnumber LIKE '%$search%' OR u.nic LIKE '%$search%'";
        $pieces = explode(" ", $search);

        if(sizeof($pieces)>1){
            $ssql .= "OR concat(u.lastname,' ',u.firstname) LIKE '%$search%' OR concat(u.firstname,u.lastname) LIKE '%$search%' OR concat(u.firstname,' ',u.lastname) LIKE '%$search%'";
        }

        $search =$ssql;
    }

    if($node==false){
        $hn = hierarchy_get_node_by_user($USER->id);
       // $hn = hierarchy_get_node_by_user(2);
    }else{
        //$LOGGER->info(json_encode($node));
        $hn = hierarchy_get_node($node);
    }
   // //$LOGGER->info('iaaaaanddfsdfsd');

  //  //$LOGGER->info('hn -'.json_encode($hn));
    if(!$hn){
        return false;
    }
    $str = hierarchy_get_path_by_node_str($hn);
    if($str){
        if($mode ==1){
            $select = "AND u.hierarchy like ('$str')";
        }else{
            $select = "AND u.hierarchy like ('$str%')";
        }
    }

    $select = "$select AND u.deleted <> 1 AND u.id > 1";
    $params =[] ;//array('guestid' => 2);
    if ($search != "") {
        $search = "AND (". $search .")";
    }
    $limit="";
    if (!$count && $page != -1) {
        $limit .= " LIMIT " . $page * $perpage . ", $perpage";
    }
    $activeonlywheres="";
    if($activeonly){
        $now = round(time(), -2);
        $where1 = "AND ue.status =  0 AND  en.status = 0";
        $where2 = "ue.timestart < $now AND (ue.timeend = 0 OR ue.timeend > $now)";
        $activeonlywheres = "$where1 AND $where2";
    }

    $coursecontext =context_course::instance($courseid);
   // //$LOGGER->info('iaaaaan');
    list($ctxcondition2, $ctxparams2) = $DB->get_in_or_equal($roleid, SQL_PARAMS_NAMED, 'role');
    $params = array_merge($params, $ctxparams2);
    $sql="SELECT DISTINCT(u.id),u.firstnamephonetic,u.lastnamephonetic,u.middlename,u.alternatename,u.firstname,u.lastname,u.email,ra.contextid,ra.component,u.department,u.idnumber,u.email,u.designation,ud.name as designtion ,ue.timestart ,ue.timeend,en.enrol as instname FROM {role_assignments} ra
             JOIN {user} u ON u.id = ra.userid
             INNER JOIN {user_enrolments} ue on u.id = ue.userid
             INNER JOIN {enrol} en on en.id = ue.enrolid 
             LEFT JOIN {user_designation} ud ON ud.id = u.designation
             JOIN {context} ctx ON ra.contextid = ctx.id
             WHERE u.id <> 1 AND u.deleted = 0 AND u.confirmed = 1
             AND ctx.id = $coursecontext->id
             AND ue.enrolid in ({$instances})
             AND ra.roleid $ctxcondition2 $select $search $activeonlywheres GROUP BY u.id $limit";
    if($count){
      //  //$LOGGER->info('in');
        $sql="SELECT count(DISTINCT(u.id)) as count 
              FROM {role_assignments} ra
             JOIN {user} u ON u.id = ra.userid
             INNER JOIN {user_enrolments} ue on u.id = ue.userid
             INNER JOIN {enrol} en on en.id = ue.enrolid 
             LEFT JOIN {user_designation} ud ON ud.id = u.designation
             JOIN {context} ctx ON ra.contextid = ctx.id
             WHERE u.id <> 1 AND u.deleted = 0 AND u.confirmed = 1
             AND ctx.id = $coursecontext->id
             AND ue.enrolid in ({$instances})
             AND ra.roleid $ctxcondition2 $select $search $activeonlywheres ";


     //   //$LOGGER->info('$sql   dsfdsf -'.$sql);
        $selected_users=  $DB->get_record_sql($sql,$params);
     //   //$LOGGER->info('$selected_users -'.json_encode($selected_users->count));
        return $selected_users->count;
    }
   // //$LOGGER->info($sql);

    $selected_users=  $DB->get_records_sql($sql,$params);
    foreach($selected_users as $id=>$user){
        $users[] = $user;
    }
   // //$LOGGER->info('$users -'.json_encode($users));
    return $users;
}

function get_enrolled_users_quiz_attempts_with_role($courseid,$quizid,$roleid,$node=false,$mode=1,$search="",$page=-1,$perpage=10,$count=false,$activeonly =true){

    global $DB,$USER,$LOGGER;
    $selected_users=[];
    $ssql="";
    $en_instances = enrol_get_instances($courseid, false);
    if(!sizeof($en_instances)){
        return false;
    }
    $tmpins=[];
    if ($en_instances) {
        foreach ($en_instances as $inst) {
            $tmpins[]=$inst->id;
        }
    }

    //var_dump($tmpins);
    $instances = implode(",",$tmpins);
    if($search!=""){
        $ssql = "u.firstname LIKE '%$search%' OR u.lastname LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%' OR ud.name LIKE '%$search%' OR u.department LIKE '%$search%' OR u.idnumber LIKE '%$search%' OR u.nic LIKE '%$search%'";
        $pieces = explode(" ", $search);

        if(sizeof($pieces)>1){
            $ssql .= "OR concat(u.lastname,' ',u.firstname) LIKE '%$search%' OR concat(u.firstname,u.lastname) LIKE '%$search%' OR concat(u.firstname,' ',u.lastname) LIKE '%$search%'";
        }

        $search =$ssql;
    }

    if($node==false){
        $hn = hierarchy_get_node_by_user($USER->id);
        // $hn = hierarchy_get_node_by_user(2);
    }else{
        $hn = hierarchy_get_node($node);
    }

    if(!$hn){
        return false;
    }
    $str = hierarchy_get_path_by_node_str($hn);
    if($str){
        if($mode ==1){
            $select = "AND u.hierarchy like ('$str')";
        }else{
            $select = "AND u.hierarchy like ('$str%')";
        }
    }
   // //$LOGGER->info('iaaaaanddfsdfsd');

    $select = "$select AND u.deleted <> 1 AND u.id > 1";
    $params =[] ;//array('guestid' => 2);
    if ($search != "") {
        $search = "AND (". $search .")";
    }
    $limit="";
    if (!$count && $page != -1) {
        $limit .= " LIMIT " . $page * $perpage . ", $perpage";
    }
    $activeonlywheres="";
    if($activeonly){
        $now = round(time(), -2);
        $where1 = "AND ue.status =  0 AND  en.status = 0";
        $where2 = "ue.timestart < $now AND (ue.timeend = 0 OR ue.timeend > $now)";
        $activeonlywheres = "$where1 AND $where2";
    }

    $coursecontext =context_course::instance($courseid);
   // //$LOGGER->info('iaaaaan');
    list($ctxcondition2, $ctxparams2) = $DB->get_in_or_equal($roleid, SQL_PARAMS_NAMED, 'role');
    $params = array_merge($params, $ctxparams2);


    $sql="SELECT qa.* ,u.firstnamephonetic,u.lastnamephonetic,u.middlename,u.alternatename,u.firstname,u.lastname,u.email,ra.contextid,ra.component,u.department,u.idnumber,u.email,u.designation,ud.name as designtion ,ue.timestart ,ue.timeend,en.enrol as instname 
             FROM {quiz_attempts} qa
             INNER JOIN {role_assignments} ra on qa.userid =ra.userid
             JOIN {user} u ON u.id = ra.userid
             INNER JOIN {user_enrolments} ue on u.id = ue.userid
             INNER JOIN {enrol} en on en.id = ue.enrolid 
             LEFT JOIN {user_designation} ud ON ud.id = u.designation
             JOIN {context} ctx ON ra.contextid = ctx.id
             WHERE u.id <> 1 AND u.deleted = 0 AND u.confirmed = 1
             AND qa.quiz =$quizid 
             AND ctx.id = $coursecontext->id
             AND ue.enrolid in ({$instances})
             AND ra.roleid $ctxcondition2 $select $search $activeonlywheres $limit";
    if($count){
        //  //$LOGGER->info('in');
        $sql="SELECT count(DISTINCT(qa.id)) as count 
              FROM {quiz_attempts} qa
             INNER JOIN {role_assignments} ra on qa.userid =ra.userid
             JOIN {user} u ON u.id = ra.userid
             INNER JOIN {user_enrolments} ue on u.id = ue.userid
             INNER JOIN {enrol} en on en.id = ue.enrolid 
             LEFT JOIN {user_designation} ud ON ud.id = u.designation
             JOIN {context} ctx ON ra.contextid = ctx.id
             WHERE u.id <> 1 AND u.deleted = 0 AND u.confirmed = 1
             AND qa.quiz =$quizid 
             AND ctx.id = $coursecontext->id
             AND ue.enrolid in ({$instances})
             AND ra.roleid $ctxcondition2 $select $search $activeonlywheres ";



        $selected_users=  $DB->get_record_sql($sql,$params);
        return $selected_users->count;
    }
//    //$LOGGER->info('$roleid   dsfdsf -'.json_encode($params));
//    //$LOGGER->info('$roleid   dsfdsf -'.json_encode($roleid));
//    //$LOGGER->info($sql);

    $selected_users=  $DB->get_records_sql($sql,$params);
    foreach($selected_users as $id=>$user){
        $users[] = $user;
    }
    // //$LOGGER->info('$users -'.json_encode($users));
    return $users;
}

function download_hierachy(){
    global $DB, $CFG;
    $sql = "SELECT hn1.id,hn1.level,hn2.label as parent ,hn1.label,hn1.abbreviation,hn1.color,hn1.reference FROM {hierarchy_node} hn1 left join {hierarchy_node} hn2 on hn2.id = hn1.parent";
    $u =$DB->get_records_sql($sql);
    $data[] = ["id",'level','parent','label','abbreviation','color','reference'];
    foreach ($u as $d){
        $row =[];
        $row[] = $d->id;
        $row[] = $d->level;
        $row[] = $d->parent;
        $row[] = $d->label;
        $row[] = $d->abbreviation;
        $row[] = $d->color;
        $row[] = $d->reference;
        $data[] =$row;
    }
    return array_values($data);
}

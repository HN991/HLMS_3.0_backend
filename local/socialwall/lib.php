<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

//require_once($CFG->dirroot . '/local/hierarchy/lib.php');
//require_once($CFG->dirroot . '/fop-lib.php');
//require_once($CFG->dirroot . '/local/fop/locallib.php');
//require_once($CFG->dirroot. "/local/certificate/templates/template.php");

//require_once($CFG->dirroot.'/local/leaderboard/lib.php');
require_once($CFG->dirroot.'/user/lib.php');

function get_post($postid)
{
    global $DB;
        $data = $DB->get_record('local_social_wall_post', ["id"=>$postid,"deleted"=>0]);
    return $data;
}

function get_post_list($start, $perpage, $search, $order, $companyid = 0)
{
    global $DB;

    $tmp = ["id", "title", "type", 'link', 'sync_status', 'created'];

    $sort = "id ASC";

    if ($order) {
        $sort = $tmp[$order[0]['column']] . " " . $order[0]['dir'];
    }
    if ($search != "") {
        $search = "%$search%";
        $data = $DB->get_records_select('local_social_wall_post', 'deleted=0 AND companyid = '."$companyid".' AND title like ?', [$search], $sort, '*', $start, $perpage);
    } else {
        $data = $DB->get_records_select('local_social_wall_post', "deleted=0 AND companyid = ".$companyid."", [], $sort, '*', $start, $perpage);
    }
    return $data;
}

function get_post_list_count($search, $companyid = 0)
{
    global $DB;
    if ($search != "") {

        $search = "%$search%";
        $data = $DB->get_records_select('local_social_wall_post', 'deleted=0 AND companyid = '."$companyid".' AND title like ?', [$search]);
    } else {
        $data = $DB->get_records_select('local_social_wall_post', "deleted=0 AND companyid = ".$companyid."");
    }
    return sizeof($data);
}

function local_socialwall_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array())
{
    global $LOGGER;
   // $LOGGER->info("dsadassadsad");
    if ($context->contextlevel != CONTEXT_SYSTEM) {
        return false;
    }
    $itemid = (int)array_shift($args);

    $fs = get_file_storage();
    $filename = array_pop($args);
    if (empty($args)) {
        $filepath = '/';
    } else {
        $filepath = '/' . implode('/', $args) . '/';
    }
   // $LOGGER->info($filepath);
    $file = $fs->get_file($context->id, 'local_socialwall', $filearea, $itemid, $filepath, $filename);

    if (!$file) {
        return false;
    }
    send_stored_file($file, 0, 0, false, $options); // download MUST be forced - security!

}

function local_socialwall_get_comment($postid)
{
    global $DB, $USER;
    $node = get_node_by_user($USER->id);
    $rep = $DB->get_records_sql('select p.*, concat(u.firstname ," ", u.lastname) as name from {local_social_wall_postcommnt} p Inner join {user} u on u.id =p.created_by where p.postid =? and p.hide_status = 0', [$postid]);
    return $rep;
}

function local_socialwall_get_comment_admin($postid)
{
    global $DB, $USER;
   // $node = get_node_by_user($USER->id);
    $rep = $DB->get_records_sql('select p.*, concat(u.firstname ," ", u.lastname) as name from {local_social_wall_postcommnt} p Inner join {user} u on u.id =p.created_by where p.postid =?', [$postid]);
    return $rep;
}

function local_socialwall_create_comment($postid, $comment)
{
    global $DB, $USER,$LOGGER;
    $LOGGER->info("sdasdasdasda");
    $node = get_node_by_user($USER->id);
    $data = new stdClass();
    $data->postid = $postid;
    $data->node = $node->id;
    $data->comment = $comment;
    $data->created_by = $USER->id;
    $data->created = time();
    $data->updated = time();
    $rep = $DB->insert_record('local_social_wall_postcommnt', $data);
    if ($rep) {
        $data->id = $rep;
        return $data;
    } else {
        return false;
    }
}

function local_socialwall_update_comment($postid, $comment)
{
    global $DB, $USER;

    $data = $DB->get_record("local_social_wall_postcommnt", ["postid" => $postid, "created_by" => $USER->id]);
    if ($data) {
        $data->postid = $postid;
        $data->comment = $comment;
        $data->updated = time();
        $DB->update_record('local_social_wall_postcommnt', $data);
        return $data;
    } else {
        return false;
    }
}

function local_socialwall_delete_comment($commentid)
{
    global $DB, $USER,$LOGGER;

    $LOGGER->info($commentid);
    $LOGGER->info($USER->id);
    $data = $DB->get_record("local_social_wall_postcommnt", ["id" => $commentid, "created_by" => $USER->id]);
    if ($data) {
        $rep = $DB->delete_records('local_social_wall_postcommnt', ["id" => $commentid]);
        return $rep;
    } else {
        return false;
    }
}

function local_socialwall_delete_comment_admin($commentid)
{
    global $DB, $USER;

    //local/socialwall:manage
    $syscontext = context_system::instance();
    if (!has_capability("local/socialwall:manage", $syscontext, $USER)){
        return false;
    }
    $data = $DB->get_record("local_social_wall_postcommnt", ["id" => $commentid]);
    if ($data) {
        $rep = $DB->delete_records('local_social_wall_postcommnt', ["id" => $commentid]);
        return $rep;
    } else {
        return false;
    }
}
function local_socialwall_hide_comment_admin($commentid)
{
    global $DB, $USER;
    $syscontext = context_system::instance();
    if (!has_capability("local/socialwall:manage", $syscontext, $USER)){
        return false;
    }
    $data = $DB->get_record("local_social_wall_postcommnt", ["id" => $commentid]);
    if ($data) {
        if($data->hide_status){
            $data->hide_status=0;
        }else{
            $data->hide_status=1;
        }
        return  $DB->update_record("local_social_wall_postcommnt",$data);
     //   return $rep;
    } else {
        return false;
    }
}

function local_socialwall_set_like($postid)
{
    global $DB, $USER;
    $exdata = $DB->get_record("local_social_wall_post_like", ["postid" => $postid, "created_by" => $USER->id]);
    if ($exdata) {
        return true;
    }
    $node = get_node_by_user($USER->id);
    $data = new stdClass();
    $data->postid = $postid;
    $data->node = $node->id;
    $data->likes = 1;
    $data->created_by = $USER->id;
    $data->created = time();
    $data->updated = time();
    $rep = $DB->insert_record('local_social_wall_post_like', $data);
    if ($rep) {
        $data->id = $rep;
        return $data;
    } else {
        return false;
    }
}

function local_socialwall_set_unlike($postid)
{
    global $DB, $USER;
    $exdata = $DB->get_record("local_social_wall_post_like", ["postid" => $postid, "created_by" => $USER->id]);
    if (!$exdata) {
        return true;
    }
    $rep = $DB->delete_records('local_social_wall_post_like', ["id" => $exdata->id]);
    return $rep;
}

function local_socialwall_get_likes($postid)
{
    global $USER, $DB;
    $node = get_node_by_user($USER->id);
    $likes = $DB->get_records("local_social_wall_post_like", ["postid" => $postid, "node" => $node->id]);
    $exdata = $DB->get_record("local_social_wall_post_like", ["postid" => $postid, "created_by" => $USER->id]);
    $isliked = false;
    if ($exdata) {
        $isliked = true;
    }
    return ["count" => sizeof($likes), "liked" => $isliked];
}


function local_socialwall_get_slider()
{
    $stingrut = get_config("local_socialwall", "socialwall.tagline");

    $allpieces = json_decode($stingrut);
    $data = [];
    $tmp = [];
    $context = context_system::instance();
    $fs = get_file_storage();
    $files = $fs->get_area_files(1, 'local_socialwall', 'wallbanners', 0, 'sortorder', false);
    $files = array_values($files);
    $url = '';
    $i = 0;
    foreach ($files as $file) {
        $url = moodle_url::make_pluginfile_url($context->id, 'local_socialwall', 'wallbanners', 0, $file->get_filepath(), $file->get_filename());
        $url->param('refresh', rand(1, 10000));
        $url = service_pluginfile_url($url->out());
        $tmp[] = $url;
    }
    $data["url"] = $tmp;
    if (isset($allpieces->wall_tagline_1)) {
        $data["tagline1"] = $allpieces->wall_tagline_1;
    }
    if (isset($allpieces->wall_tagline_2)) {
        $data["tagline2"] = $allpieces->wall_tagline_2;
    }

    return $data;
}

function local_socialwall_get_slider_web()
{
    $stingrut = get_config("local_socialwall", "socialwall.tagline");

    $allpieces = json_decode($stingrut);
    $data = [];
    $tmp = [];
    $context = context_system::instance();
    $fs = get_file_storage();
    $files = $fs->get_area_files(1, 'local_socialwall', 'wallbanners', 0, 'sortorder', false);
    $files = array_values($files);
    $url = '';
    $i = 0;
    foreach ($files as $file) {
        $url = moodle_url::make_pluginfile_url($context->id, 'local_socialwall', 'wallbanners', 0, $file->get_filepath(), $file->get_filename());
        $url->param('refresh', rand(1, 10000));
        $tmp[] = $url->out();
    }
    $data["url"] = $tmp;
    if (isset($allpieces->wall_tagline_1)) {
        $data["tagline1"] = $allpieces->wall_tagline_1;
    }
    if (isset($allpieces->wall_tagline_2)) {
        $data["tagline2"] = $allpieces->wall_tagline_2;
    }

    return $data;
}

function get_post_image($type,$courseid,$userid,$postid,$badgeid=0,$certificate=0){
    global $LOGGER,$DB,$CFG;
    $url ="";
    //$LOGGER->info($type);
    if($type =="course"){
        //$LOGGER->info($courseid);
        $url =local_fop::get_course_image($courseid);

    }else if($type =="user"){
        $getuser = $DB->get_record('user',["id"=>$userid]);
        $url =get_user_profile_image($getuser);

    }else if($type =="badge"){
        $coursecontext  = context_course::instance($courseid,IGNORE_MISSING);
        $fileurl = moodle_url::make_pluginfile_url($coursecontext->id, 'badges', 'badgeimage', $badgeid, '/', 'f1');
        $fileurl->param('refresh', rand(1, 10000));
        $url = $fileurl->out();

        // $LOGGER->info(json_encode($courseid));

    }else if($type =="certificate"){
        $exist = $DB->get_records('local_certificate', array('id'=>$certificate));
        //$LOGGER->info(json_encode($certificate));
        
        if($exist){
            foreach ($exist as $e) {
                $tmpClass = new local_certificate_templates();
                $template = $tmpClass->get_certificate_template_by_id($e->certificate);
                $url = $CFG->wwwroot . '/local/certificate/templates/' . $template->dir . '/' . $template->file;
            }
        }
    }else if($type =="post"){
       // $LOGGER->info(json_encode($postid));
        $context =context_system::instance();
        $fs = get_file_storage();
        $files = $fs->get_area_files(1, 'local_socialwall', 'socialwall', $postid, 'sortorder', false);
        $files = array_values($files);
        $url = '';
        $array =[];
       // $LOGGER->info(json_encode($files));
        foreach ($files as $file) {
           // $LOGGER->info(json_encode($file));
            $url = moodle_url::make_pluginfile_url($context->id, 'local_socialwall', 'socialwall', $file->get_itemid(), $file->get_filepath(), $file->get_filename());
            //$LOGGER->info(json_encode($url));
            $url->param('refresh', rand(1, 10000));
            $array[]=["image"=>$url->out()];
        }
        //$LOGGER->info(json_encode($array));
        return $array;
    }else{
        $url ="";
    }
    return[["image"=>$url]];
}


function get_user_profile_image($user = null){
    global $CFG, $PAGE, $USER;

    if (!isset($user)) $user = $USER;

    $path = '';
    if ($user->picture == 0) {
        $path = $CFG->wwwroot . '/theme/fop/pix/defaultuser/l_' . strtolower(substr($user->firstname, 0, 1)) . '.png';
    } else {
        $upic = new user_picture($user);
        $upic->size = 100;
        $path = $upic->get_url($PAGE)->out();
    }

    return $path;
}

function socialwall_get_leaderboard($limit = 20){
    global $DB, $PAGE, $USER, $CFG;

    $manager = block_xp_manager::get(1);
    $levelsdata = $manager->get_levels_data();

    $pos = 0;
    $leaders = [];
    $ret = leaderboard_get($USER->id, $limit);
    $nodes = nodes_get();
        //var_dump($ret);
       foreach( $nodes as $n){
            foreach($ret as $l){
                if($n->abbreviation==$l->abbreviation){
                    $pos++;
                    $u = user_get_users_by_id([$l->userid])[$l->userid];

                    $rawdata = $DB->get_record("block_xp", array("userid" => $u->id), "*");

                    $currentlavel = "Beginner";
                    if ($levelsdata["desc"] == null || $levelsdata["xp"][2] > $rawdata->xp) {
                        $currentlavel = "Beginner";
                    } else {
                        $currentlavel = $levelsdata["desc"][$rawdata->lvl];
                    }

                    $user = new stdClass();
                    $user->id = $u->id;
                    $user->name = fullname($u);
                    $user->label = $l->label;
                    //$user->rank = $l->rank;
                    $user->me = $u->id == $USER->id;
                    $user->level = $currentlavel;
                    $user->points = $l->xp;
                    $user->avatar = get_user_profile_image($u);

                    $leaders[] = $user;
                }
            }
        }
    
       // var_dump($leaders); exit();
        return $leaders;
}


function local_socialwall_set_token_notification($token){
    global $DB,$CFG, $PAGE, $USER;

    $exuser=$DB->get_record('local_social_wall_noti_token',["userid"=>$USER->id]);

    if($exuser){
        $exuser->token =$token;
       $return= $DB->update_record('local_social_wall_noti_token',$exuser);
    }else{
        $data =new stdClass();
        $data->userid =$USER->id;
        $data->token =$token;
        $return= $DB->insert_record('local_social_wall_noti_token',$data);
    }

    return ["status"=>$return];
}

function local_socialwall_get_badges($userid){
    global $DB, $PAGE, $USER, $CFG,$LOGGER;
    require_once($CFG->dirroot . '/local/gamification/lib.php');
    require_once($CFG->libdir . '/badgeslib.php');
//    $userid=getuserid($userid,'id');
//    if($userid==0){
//        $data["badges"]=[];
//    }

    $all_Badges = badges_get_user_badges($userid);

    $temp = [];
    foreach ($all_Badges as $issued) {
        $badge = new badge($issued->id);
        $bgcontext = $badge->get_context();;
        $fileurl = moodle_url::make_pluginfile_url($bgcontext->id, 'badges', 'badgeimage', $badge->id, '/', 'f1');
        $temp[]=["url"=>"$fileurl","courseid"=>$issued->courseid,"badgename"=>$badge->name,"description"=>$badge->description];
    }

    return $temp;
}

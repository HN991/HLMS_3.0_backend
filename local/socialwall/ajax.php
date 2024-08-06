<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */


define('AJAX_SCRIPT', true);
require_once('../../config.php');
require_once("$CFG->libdir/filelib.php");
require_once("$CFG->libdir/resourcelib.php");
require_once("$CFG->libdir/filestorage/stored_file.php");
require_once("$CFG->dirroot/local/socialwall/lib.php");
require_once("$CFG->dirroot/local/socialwall/classes/helper.php");
$action = required_param('action', PARAM_ALPHA);


$context = context_system::instance();
require_sesskey();
$PAGE->set_context(context_system::instance());

$outcome = new stdClass;
$outcome->outcome = false;
$outcome->response = true;
echo $OUTPUT->header();
switch ($action) {
    case 'createpost':
       
        $title = required_param('post', PARAM_TEXT);
        $postType = required_param('postType', PARAM_TEXT);
        $nodes = required_param('nodes', PARAM_TEXT);
        $nodes = array_unique($nodes);
        $link = optional_param('link', '', PARAM_TEXT);
        $mimetype = "";
        if ($postType == "attachment") {
//            $tempFile = $_FILES['attachmentfile']['tmp_name'];          //3
//            $targetPath = $CFG->dataroot . '/temp/'; //4
//            $file_name = $_FILES['attachmentfile']['name'];
//            $targetFile = $targetPath . $_FILES['attachmentfile']['name'];  //5
//            $LOGGER->info("=================");
//            $LOGGER->info(json_encode($targetFile));
//            $LOGGER->info(json_encode($title));
//            $LOGGER->info(json_encode($postType));
//            $LOGGER->info(json_encode($nodes));
//            $LOGGER->info(json_encode($link));
//            $LOGGER->info("=================");
////            if (move_uploaded_file($tempFile, $targetFile)) {
                $data = new stdClass();
                $data->title = $title;
                $data->type = "attachment";
                $data->mimetype = "image";
                $data->sync_status = 0;
                $data->created_by = $USER->id;
                $data->created = time();
                $data->updated = time();
                $rep = $DB->insert_record('local_social_wall_post', $data);

//                $fs = get_file_storage();
//                $draftitemid = file_get_submitted_draft_itemid('socialwall');
//
//                $context = context_system::instance();
//                $file_record = array('contextid' => $context->id, 'component' => 'local_socialwall', 'filearea' => 'socialwall',
//                    'itemid' => $rep, 'filepath' => '/', 'filename' => 'attachement',
//                    'timecreated' => time(), 'timemodified' => time());
//                $fs->create_file_from_pathname($file_record, $targetFile);
                $outcome->response = true;
                $outcome->outcome = $rep;
                $outcome->error = false;
//            } else {
//                $rep = false;
//                $outcome->error = true;
//            }
        } else if ($postType != 'attachment') {
            $data = new stdClass();
            $data->title = $title;
            $data->type = $postType;
            $data->link = $link;
            $data->sync_status = 0;
            $data->created_by = $USER->id;
            $data->created = time();
            $data->updated = time();
            $rep = $DB->insert_record('local_social_wall_post', $data);
            $outcome->error = false;
        } else {
            $outcome->outcome = false;
            $outcome->error = true;
            break;
        }

        if ($rep) {
            //$nodes = json_decode($nodes);
            if (sizeof($nodes) > 0) {
                foreach ($nodes as $node) {
                    $nodeData = new stdClass();
                    $nodeData->postid = $rep;
                    $nodeData->node = $node;
                    $nodeData->created_by = $USER->id;
                    $nodeData->created = time();
                    $nodeData->updated = time();
                    $DB->insert_record('local_social_wall_post_nodes', $nodeData);
                }
            }
        }
        $outcome->outcome = $rep;
        break;
    case 'uploadimage':
        $postid = required_param('postid', PARAM_TEXT);
        if (!empty($_FILES)) {
            $tempFile = $_FILES['attachmentfile']['tmp_name'];          //3
            $targetPath = $CFG->dataroot . '/temp/'; //4
            $file_name = $_FILES['attachmentfile']['name'];
            $targetFile = $targetPath . $_FILES['attachmentfile']['name'];  //5

          
            if (move_uploaded_file($tempFile, $targetFile)) {
                $fs = get_file_storage();
                $draftitemid = file_get_submitted_draft_itemid('socialwall');
                $context = context_system::instance();
                $file_record = array('contextid' => $context->id, 'component' => 'local_socialwall', 'filearea' => 'socialwall',
                    'itemid' => $postid, 'filepath' => '/', 'filename' => $file_name,
                    'timecreated' => time(), 'timemodified' => time());
                $fs->create_file_from_pathname($file_record, $targetFile);
                $outcome->response = true;
             //   $outcome->error = false;
                $rep =true;
            } else {
                $rep = false;
                $outcome->error = "File upload error";
            }
        }
        $outcome->outcome = $rep;
        break;
    case 'getpostlist':
        $start = required_param("start", PARAM_INT);
        $length = required_param("length", PARAM_INT);
        $draw = required_param("draw", PARAM_INT);
        $search = optional_param("search", '', PARAM_TEXT);
        $search = $search["value"];
        $page = $start / $length;

        //$order = optional_param_array("order", false, PARAM_TEXT);
          $order = null;

        $getdata = get_post_list($start, $length, $search, $order);
        $data = [];
        foreach ($getdata as $d) {
            $d->sync_status = $d->sync_status == 1 ? "Post sent" : "Pending";
            $d->created = date("Y-m-d H:i", $d->created);
//            $tmp=[];
//            foreach ($d as $q){
//                $tmp[]= $q;
//            }
            $data[] = $d;
        }
        $count = get_post_list_count($search);
        $outcome->error = false;
        $outcome->draw = $draw;
        $outcome->recordsTotal = $count;
        $outcome->recordsFiltered = $count;
        $outcome->data = $data;
        break;

    case "deletepost":

        $postid = required_param('postid', PARAM_INT);
        $post = $DB->get_record('local_social_wall_post', ["id" => $postid]);
        if ($post) {
            // $nodes = $DB->get_records('local_social_wall_post_nodes', ["postid" => $post->id]);
            // if ($nodes) {
            //     foreach ($nodes as $node) {
            //         $node->deleted = 1;
            //         $DB->update_record('local_social_wall_post_nodes', $node);
            //     }
            // }
            $post->deleted = 1;
            $DB->update_record('local_social_wall_post', $post);
            $outcome->outcome = true;
            $outcome->error = false;
        }

        break;

    case "deleteComment":
        $commentid = required_param('comment', PARAM_INT);
        $outcome->outcome =local_socialwall_delete_comment_admin($commentid);
        $outcome->error =false;
        break;
    case "hideComment":
        $commentid = required_param('comment', PARAM_INT);
        $outcome->outcome =local_socialwall_hide_comment_admin($commentid);
        $outcome->error =false;
        break;
    
    case 'createcomment':
        $post_id = required_param('post_id', PARAM_TEXT);
        $comment = required_param('comment', PARAM_TEXT);
        $outcome->outcome =local_socialwall_create_comment($post_id,$comment);
        $outcome->error =false;
        break;

    case 'deletemycomment':
        // $post_id = required_param('post_id', PARAM_TEXT);
        $commentid= required_param('comment', PARAM_INT);
        $outcome->outcome =local_socialwall_delete_comment($commentid);
        $outcome->error =false;
        break;

    case 'likepost':
        $post_id = required_param('post_id', PARAM_TEXT);
        $outcome->outcome =local_socialwall_set_like($post_id);
        $outcome->error =false;
        break;

    case 'unlikepost':
        $post_id = required_param('post_id', PARAM_TEXT);
        $outcome->outcome =local_socialwall_set_unlike($post_id);
        $outcome->error =false;
        break;

    case 'getpost':
        $nodeid = required_param('nodeid', PARAM_INT);
        $end = required_param('end', PARAM_INT);
        $start = required_param('start', PARAM_INT);
                $curl = curl_init();
                curl_setopt($curl, CURLOPT_URL,$CFG->wwwroot."/local/socialwall/getfeed.php");
                 
                
                        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
                
                        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
                
                        curl_setopt($curl, CURLOPT_VERBOSE, true);
                
                        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, TRUE);
                
                        curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "POST");
                
                        curl_setopt($curl, CURLOPT_POSTREDIR, 3);
                
                        curl_setopt($curl, CURLOPT_RETURNTRANSFER, TRUE);
                
                        curl_setopt($curl, CURLOPT_HTTP_VERSION , CURL_HTTP_VERSION_2TLS);
                        curl_setopt($curl, CURLOPT_POSTFIELDS,"nodeid={$nodeid}&start={$start}&end={$end}");
                 
                
                        $response = curl_exec($curl);
                
                        $feed_post = json_decode($response, true);

        foreach ($feed_post as &$post){
            $type="";
            $courseid =0;
            if($post["verb"] =="course_assigned" && isset($post["activities"][0]["object"])){
                $courseid   =$post["activities"][0]["object"];
                $type = "course";
            }

            $postid=0;
            if($post["verb"]  =="post" && isset($post["activities"][0]["object"])){
                if($post["activities"][0]["type"] =="course"){
                    $type = "course";
                    $courseid = $post["activities"][0]["link"];
                }else{
                    $postid   =$post["activities"][0]["object"];
                    $type = "post";
                }

                // $likes =local_socialwall_get_likes($post["activities"][0]["object"]);
                // $post["likes"]=$likes["count"];
                // $comments = local_socialwall_get_comment($post["activities"][0]["object"]);
                // $post["comments_count"]=sizeof($comments);
                // $post["islike"]=$likes["liked"];
                // $arrcommnet=[];
                // foreach ($comments as $comment){
                //     $image =get_post_image("user",0,$comment->created_by,0,0,0);
                //     $comment->avatar =$image[0]["image"];
                //     $arrcommnet[]=$comment;
                // }
                // $post["comments"]=$arrcommnet;
            }

            $batchid =0;
            if($post["verb"]  =="badge_awarded" && isset($post["activities"][0]["object"])){
                $batchid   =$post["activities"][0]["object"];
                $courseid   =$post["activities"][0]["courseid"];
                $type = "badge";
            }

            $certificate =0;
            if($post["verb"]  =="certificate_awarded" && isset($post["activities"][0]["object"])){
                $certificate   =$post["activities"][0]["object"];
                $type = "certificate";
            }

            $userid =0;

            //$LOGGER->info($type ." | ".$post["verb"]." | ".$courseid." | ".$userid." | ".$postid." | ".$batchid." | ".$certificate);
            $post["images"] = get_post_image($type,$courseid,$userid,$postid,$batchid,$certificate);

            if(isset($post["activities"][0]["actor"])){
                $type = "user";
                $userid =$post["activities"][0]["actor"];
                $post["actor_image"] = get_post_image($type,$coursid,$userid,$postid,$batchid,$certificate);
            }
        }
        $outcome->outcome=$feed_post;
         $outcome->error =false;
        break;

    case 'getimage':

        $type = required_param('type', PARAM_TEXT);
        $coursid = optional_param('coursid', 0,PARAM_INT);
        $userid = optional_param('userid', 0,PARAM_INT);
        $postid = optional_param('postid', 0,PARAM_INT);
        $batchid = optional_param('batchid', 0,PARAM_INT);
        $certificate = optional_param('certificate', 0,PARAM_INT);

       $image = get_post_image($type,$coursid,$userid,$postid,$batchid,$certificate);
        $outcome->outcome=$image;
        $outcome->error =false;
        break;

    case 'getleaderboard':

        $leaderboard= socialwall_get_leaderboard();
        foreach ($leaderboard as $user){
            $user->badges = local_socialwall_get_badges($user->id);
        }
        $outcome->outcome =$leaderboard;
        $outcome->error =false;
        break;

    case 'allcomments':
        $post_id = required_param('post_id', PARAM_TEXT);
        $outcome->outcome =local_socialwall_get_comment($post_id);
        $outcome->error =false;
        break;
}


echo json_encode($outcome);

echo $OUTPUT->footer();

?>

<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

require_once('../../config.php');
//require_once($CFG->dirroot . '/fop-lib.php');
require_once "$CFG->dirroot/local/socialwall/locallib.php";
require_once "$CFG->dirroot/local/socialwall/lib.php";
// require_once($CFG->dirroot . '/local/hierarchy/lib.php');
// require_once($CFG->dirroot . '/local/assign/course/lib.php');

require_login();

$context = context_system::instance();
//iomad::require_capability("moodle/user:manage", $context);

$sitecontext = context_system::instance();
iomad::require_capability("local/socialwall:manage", $sitecontext);

 require_capability("local/socialwall:manage", $sitecontext);
//$CFG->hierarchy_enable= false;
$PAGE->set_context($context);
$PAGE->set_pagelayout("custom");
$PAGE->set_url('/local/socialwall/view.php', array());
$PAGE->set_title("View Social wall post");
//$PAGE->set_heading("View Social Wall post");
//$PAGE->requires->js('/local/authorization/js/jquery.twbsPagination.min.js', false);

require_once(__DIR__ . '/../../config.php');

echo $OUTPUT->header();
$id = required_param('id', PARAM_INT);

$post = get_post($id);
$comments = local_socialwall_get_comment_admin($id);
?>
<style>
    #footer{
        position: fixed;
    }
</style>


<div id="view-socialwall">
    <div class="row heading">
        <div class="col-xs-12 page-header">
            <div class="container" style="padding: 0">
                <h1 class="page-title">View Social wall post</h1>
                <p class="page-description"></p>
            </div>
        </div>
    </div>
    <div class="col-xs-6">
       <div>
           <h1>Title : <?php echo $post->title?></h1>
       </div>
       <div>
           <h3>Type : <?php echo $post->type=="attachment"? "Pictures" :$post->type ?></h3>
        </div>
        <div>
            <h3>Created : <?php echo date("d-m-Y H:i",$post->created)?></h3>
        </div>
        <div>
        <?php
            if($post->type =="link"){
                    $url= get_post_image("post","","",$id);
                    if(sizeof($url)>0){
                        echo "<img class='image-post' src='".$u[0]["image"]."'>";
                    }
                    echo "<h3>Link :$post->link</h3>";
            }else if($post->type =="attachment"){
                $url= get_post_image("post","","",$id);
            }else if($post->type =="course"){
                $url= get_post_image("course",$post->link);
                $couse = $DB->get_record('course',["id"=>$post->link]);
                if($couse){
                  echo  "<h3>Course : $couse->fullname </h3>";
                }
            }else if($post->type =="youtube"){
                echo "<iframe width=\"560\" height=\"315\"  src='$post->link'  frameborder='0'  allowfullscreen></iframe>";
            }
            foreach ($url as $u){
                echo "<img class='image-post' src='".$u["image"]."'>";
            }
        ?>
        </div>
    </div>
    <div class="col-xs-6">
        <div class="comment-list">
            <?php //echo json_encode($comments)
            if(sizeof($comments)>0){
                foreach ($comments as $comment){
                    $userimage = get_post_image("user","",$comment->created_by,"");
                    echo "<div class='comment-div'>
                    <div class='userdetails'>
                        <img class='userimage' src='".$userimage[0]["image"]."'>
                        <p>$comment->name</p>
                        <div class='action-button'>
                            <a href=\"#\"  style=\"margin: 33px;\" data-toggle=\"tooltip\" title=\"comment delete\" onclick='deleteComment(".$comment->id.")'><span class=\"glyphicon glyphicon-trash\" ></span></a>";
                    if($comment->hide_status){
                        echo "<a href=\"#\"  style=\"margin: 33px;\" data-toggle=\"tooltip\" title=\"comment unhide\" onclick='hideComment(".$comment->id.")'><span class=\"glyphicon glyphicon-eye-close\" ></span></a>";

                    }else{
                        echo "<a href=\"#\"  style=\"margin: 33px;\" data-toggle=\"tooltip\" title=\"comment hide\" onclick='hideComment(".$comment->id.")'><span class=\"glyphicon glyphicon-eye-open\" ></span></a>";
                    }
                    echo "       </div>
                    </div>
                    <div>
                       <p>$comment->comment</p>
                    </div>
                  </div>";
                }
            }else{
                  echo "<div class='comment-div'>No Comments</div>";
            }

            ?>
        </div>
    </div>
</div>
<script>
   function deleteComment(id) {

        var req = {
            comment: id
        };
        swal({
                title: "Are you sure?",
                text: "Do you want to delete this post?",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#DD6B55",
                confirmButtonText: "Yes",
                cancelButtonText: "No",
                closeOnConfirm: false,
                closeOnCancel: false
            },
            function (isConfirm) {
                if (isConfirm) {
                    callfop('/local/socialwall/ajax.php', 'deleteComment', req, function (ret) {
                        if (ret.error == false) {
                            swal("Deleted!", "Post has been deleted.", "success");
                            location.reload();
                        }
                        else {
                            swal("Cancelled", ret.outcome, "error");
                        }
                    });
                } else {
                    swal("Cancelled", "Post has not been removed.", "error");
                }

            });
    }
   function hideComment(id) {
       var req = {
           comment: id
       };

       callfop('/local/socialwall/ajax.php', 'hideComment', req, function (ret) {
           if (ret.error == false) {
               swal("Hide!", "Post has been hide.", "success");
               location.reload();
           }
           else {
               swal("Cancelled", ret.outcome, "error");
           }
       });
   }
</script>
<?php

echo $OUTPUT->footer();

?>

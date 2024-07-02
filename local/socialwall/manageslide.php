<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

require_once('../../config.php');
require_once($CFG->dirroot . '/fop-lib.php');
require_once "$CFG->dirroot/local/socialwall/locallib.php";
require_once($CFG->dirroot . '/local/hierarchy/lib.php');

require_login();

$context = context_system::instance();
//require_capability("moodle/user:create", $context);

//$sitecontext = context_system::instance();

 require_capability("local/socialwall:manage", $context);
//$CFG->hierarchy_enable= false;
$PAGE->set_context($context);
$PAGE->set_pagelayout("fopadmin");
$PAGE->set_url('/local/socialwall/manage.php', array());
$PAGE->set_title("Manage Social wall");
$PAGE->set_heading("Manage Social Wall");
$PAGE->requires->js('/local/authorization/js/jquery.twbsPagination.min.js', false);
$NODE = get_node_by_user($USER->id);
$nodes = array();
$selectednode = [];

$tree = [];
if ($NODE !== false) {
    $tree=   hierarchy_buildTree($selectednode);
}

echo $OUTPUT->header();
?>
<link rel="stylesheet" href="<?php echo $CFG->wwwroot?>/local/socialwall/socialwall.css">


<div id="manage-socialwall">

    <div class="row heading">
        <div class="col-xs-12 page-header">
            <div class="container" style="padding: 0">
                <h1 class="page-title">Manage Slides</h1>
                <p class="page-description"></p>
            </div>
        </div>
    </div>
    <div class="container-fluid" style="margin-top: 20px;">
        <?php

        $filemanageropts = array('subdirs' => 0, 'maxbytes' => 10000000, 'maxfiles' => 5, 'context' => $context);
        $mform = new socialwall_form(null, ['filemanageropts' => $filemanageropts]);
        $itemid = 0;


        //Banner Images
        $draftitemid3 = file_get_submitted_draft_itemid('wallbanners');
        $entry2 = new stdClass();
        file_prepare_draft_area($draftitemid3, $context->id, 'local_socialwall', 'wallbanners', $itemid, $filemanageropts);
        $entry2->wallbanners = $draftitemid3;
        $mform->set_data($entry2);



        if ($fromform = $mform->get_data()) {
            file_save_draft_area_files($draftitemid3, $context->id, 'local_socialwall', 'wallbanners', $itemid, $filemanageropts);

            //special cases preprocess
            $stingrut["wall_tagline_1"] = $fromform->wall_tagline_1;
            $stingrut["wall_tagline_2"] = $fromform->wall_tagline_2;
            $pieces = json_encode($stingrut);
            set_config("socialwall.tagline", $pieces, "local_socialwall");

        }

        $stingrut=   get_config( "local_socialwall","socialwall.tagline");
        $allpieces = json_decode($stingrut);
        if(isset($allpieces->wall_tagline_1)){
            $data["wall_tagline_1"] =$allpieces->wall_tagline_1;
        }
        if(isset($allpieces->wall_tagline_2)){
            $data["wall_tagline_2"] =$allpieces->wall_tagline_2;
        }

        $mform->set_data($data);
        $mform->display();


        ?>
    </div>

</div>



<?php

echo $OUTPUT->footer();

?>

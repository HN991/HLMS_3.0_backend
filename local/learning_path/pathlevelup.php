<?php
/**
 * Created by IntelliJ IDEA.
 * User: dzero
 * Date: 12/16/15
 * Time: 5:02 PM
 */


require_once('../../config.php');
require_once('../../fop-lib.php');
require_once("$CFG->dirroot/local/learning_path/lib.php");
force_login();

$context = context_system::instance();

require_capability('local/learning_path:manual_stepup', $context);
$PAGE->set_context($context);
$PAGE->set_title("Path Step Up");
$PAGE->set_heading("Path authorization");

$PAGE->set_pagelayout("fopadmin");
$PAGE->set_url('/local/learning_path/pathlevelup.php', array());
$PAGE->requires->js('/local/authorization/js/jquery.twbsPagination.min.js', false);
$PAGE->requires->css('/local/authorization/style/authorization.css');
echo $OUTPUT->header();

$requestid = optional_param('requestid', false, PARAM_INT);
$unauthorized = optional_param('unauthorized', false, PARAM_TEXT);
$authorized = optional_param('authorized', false, PARAM_TEXT);

$dataobject = $DB->get_record('learning_path_manual_stepup', ["id" => $requestid]);

$userprogress = $DB->get_record('learning_path_progress', ["userid" => $dataobject->userid, "stepid" => $dataobject->stepid,]);

if ($userprogress && $dataobject) {
    $dataobject->stepupby = $USER->id;
    $dataobject->timeupdated = time();
    $DB->update_record('learning_path_manual_stepup', $dataobject);

    $userprogress->status = 3;
    $userprogress->timeupdated = time();
    $DB->update_record('learning_path_progress', $userprogress);

    $lpath = $DB->get_record('learning_paths', ["id" => $userprogress->learning_path]);

    lpath_completion_course_stepup($lpath, $userprogress->userid);
    lpath_send_email("stepcomplete", $data = ["lpath" => $lpath, "step" => $dataobject->stepid, "userid" => $dataobject->userid]);
}

?>
<div id="pathSetup">

    <div class="row heading">
        <div class="col-xs-12 page-header">
            <div class="container" style="padding: 0">
                <h1 class="page-title"> <img
                            src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/learningpath_icon.png' ?>'
                            style="margin-right: 10px; display: inline-block">Path Step Up</h1>
                <p class="page-description"></p>
            </div>
        </div>
    </div>

    <div class="authorization">
        <div class="form-inline">
            <input type="text" class="searchcoursename form-control" id="searchpathename" placeholder="Find Path Name">

            <input type="button" class="btn-cancel" id="btn-cancel" value="Clear">
        </div>
        <table id="tblauthorization">
            <thead>
            <tr>
                <th id="courseid">Request ID</th>
                <th id='coursename'>Path Name</th>
                <th>Name</th>
                <th>Current Step</th>
                <th>Step Completed date</th>
                <th id='actions'>Action</th>
            </tr>
            </thead>
            <tbody>
            <?php

            /*$get_authorizationdetail =$DB->get_records("authorization", null, 'status asc,creatdate desc');
            $arrayCategories =array();
            foreach($get_authorizationdetail as $tmps){
                $username=$DB->get_record('user', array('id'=> $tmps->userid));
                $course_name=$DB->get_record('course', array('id'=> $tmps->courseid));

                $authorized_by=new stdClass();

                if($tmps->authorizedby==0){
                    $authorized_by->firstname= "";
                    $authorized_by->lastname= "";
                }else {
                    $authorized_by = $DB->get_record('user', array('id' => $tmps->authorizedby));
                }

                $arrayCategories[$tmps->courseid] = array("courseid" => $tmps->courseid,"coursename" => $course_name->fullname, "userid" =>$tmps->userid ,"username" =>$username->firstname." ".$username->lastname ,"creatdate" =>$tmps->creatdate,"authorizedby" =>$authorized_by->firstname." ".$authorized_by->lastname,"authorizeddate" =>$tmps->authorizeddate,"status" =>$tmps->status);

            }

            foreach($arrayCategories as $arrayCategoriesid => $setval){

                echo'<tr><td>'.$setval ["courseid"].'</td>
                <td><a href='.$CFG->wwwroot.'/course/view.php?id='.$setval ["courseid"].' class="coursename">'.$setval ["coursename"].'</a></td>
                <td>'.$setval ["userid"].'</td>
                <td><a href='.$CFG->wwwroot.'/local/users/profile.php?='.$setval ["userid"].' class="username">'.$setval ["username"].'</a></td>
                <td>'.date("Y-m-d ", $setval ["creatdate"]).'</td>';


                if($setval ["authorizedby"]!==0){
                    echo' <td>'.$setval ["authorizedby"].'</td>';
                }else{
                    echo' <td></td>'  ;
                }
                 if($setval ["authorizeddate"]!=  0){
                        echo'<td>'.date("Y-m-d ", $setval ["authorizeddate"]).'</td>';
                }else{
                     echo'<td></td>';
                }

                echo' <td>';

                $icon = 'glyphicon-lock';

                if($setval ["status"]==0) {
                    echo'<label class="btn alert-danger">Unauthorized</label>';
                    $icon = 'glyphicon-ok';
                    //echo '<input type="button" class="btn statusbtn" data-toggle="modal" data-target="#myModal" value="Change Status" data-coursename="'.$setval ["coursename"].'"  data-status="'.$setval ["status"].'" data-courseid="'.$setval ["courseid"].'"></td></tr>';
                    //change Change Status button prformance
                }else{
                    echo'<label class="btn alert-info">Authorized</label>';
                }

                echo '</td><td>';

               echo '<button class="btn statusbtn glyphicon '.$icon.'" data-toggle="modal" data-target="#myModal" value="" data-coursename="'.$setval ["coursename"].'"  data-status="'.$setval ["status"].'" data-courseid="'.$setval ["courseid"].'"></button><a class="btn statusbtn glyphicon glyphicon-time" href="'.$CFG->wwwroot.'/local/authorization/history.php?courseid='.$setval ["courseid"].'"></a></td></tr>';

            }
            //echo $arrayCategories["84"]["coursid"];*/
            ?>

            </tbody>
        </table>

        <ul id="pagination"></ul>

    </div>
    <div class="modal fade" id="myModal" role="dialog">
        <div class="modal-dialog">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"></button>
                    <h4 class="modal-title">Change Status</h4>
                </div>
                <form method='post'>
                    <div class="modal-body">
                        <input type="text" style="display: none; visibility: hidden" id="requestid"
                               name="requestid"></br>
                        <label>Path Name :- &nbsp;</label><label id="coursename"></label>
                        </br>
                        <label>Step Name :- &nbsp;</label><label id="stepname"></label>
                        </br>

                    </div>
                    <div class="modal-footer">
                        <input type="submit" class="authorizedbtn" value="Mark as Completed" name="authorized">
                    </div>
                </form>
            </div>

        </div>
    </div>

</div>

<script>

    var pagination;
    var PAGE = 0;
    var PERPAGE = 10;
    var SEARCH = {}; //should be {"course":"abcd", "creator":"admin"}
    var isFirstTime = true;

    HIERARCHY.mode = 0;
    document.addEventListener(HIERARCHY.events.NodeSelect, function (e) {
        CURRENT_NODE = e.id;
        loadPage(0, -1);
    });

    document.addEventListener(HIERARCHY.events.ModeChange, function (e) {
        loadPage(0, -1);
    });

    function loadPage(page, status) {
        CURRENT_NODE = HIERARCHY.current;
        var req = {
            page: page,
            perpage: PERPAGE,
            search: JSON.stringify(SEARCH),
            node: CURRENT_NODE,
            mode: HIERARCHY.mode,
            status: status,

        };
        console.log(req);
        callfop('/local/learning_path/ajax.php', 'getuserpendingstepup', req, function (ret) {
            $('#tblauthorization tbody').html('');
            if (ret.error == false) {
                PAGE = ret.page;
                $('#tblauthorization tbody').html('');
                if (ret.outcome !== false) {
                    $.each(ret.outcome, function (i, val) {
                        var status = "";
                        var lable = "";
                        var icon = ""

                        var tr = ["<tr>",
                            "<td id='courseid'>", val.id, "</td>",
                            "<td id='coursename'>",
                            "<a href='<?php echo $CFG->wwwroot; ?>/local/learning_path/paths.php?id=", val.id, "' ",
                            "class='coursename'>", val.name, "</a>",
                            "</td>",
                            "<td>", val.firstname," " ,val.lastname, "</td>",
                            "<td>", val.stepname, "</td>",
                            "<td>", val.timecreated, "</td>",
                            "<td id='actions'>",
                            "<button class='btn statusbtn toggleauth glyphicon glyphicon-lock' data-toggle='modal' data-target='#myModal' ",
                            " data-coursename='", val.name, " ' data-stepname='", val.stepname, " ' data-status='", val.status, "' ",
                            " data-requestid='", val.id, "'>",
                            "</button>",
                            "</td>",
                            "</tr>"];

                        tr = tr.join("");

                        $('#tblauthorization tbody').append($(tr));
                    });

                    $(".showstatus").click(function () {

                    });
                    $(".toggleauth").click(toggleauth_click);
                } else {
                    $('#tblauthorization tbody').html("");
                }

                $('#pagination').remove();
                $('.authorization').append($('<ul id="pagination"></ul>'));

                pagination = $('#pagination').twbsPagination({
                    totalPages: Math.ceil(ret.count / PERPAGE),
                    initiateStartPageClick: false,
                    startPage: PAGE + 1,
                    onPageClick: function (event, page) {
                        loadPage(page - 1, status);

                    }
                });
            }
        });
    }

    function toggleauth_click() {
        $('input#requestid').val($(this).data('requestid'));
        $('label#coursename').text($(this).data('coursename'));
        $('label#stepname').text($(this).data('stepname'));
        $status = $(this).data('status')
    }

    $("#searchpathename").keyup(searchpathename_keyup);

    function searchpathename_keyup() {
        var status = $("#status").val();
        SEARCH.path = $(this).val();
        PAGE = 0;
        loadPage(PAGE, status);

    }

    $('#btn-cancel').click(function () {
        $("#searchcoursename").val("");
        $("#searchcreator").val("");
        $("#status").val("-1");
        SEARCH.creator = "";
        SEARCH.path = "";
        loadPage(PAGE, -1);
    })

    $(document).ready(function () {
        loadPage(PAGE, -1);
    });

    $('#status').change(function (e) {
        var status = $("#status").val();
        loadPage(PAGE, status);
    });

</script>
<?php
echo $OUTPUT->footer();
?>

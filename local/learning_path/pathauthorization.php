<?php
/**
 * Created by IntelliJ IDEA.
 * User: dzero
 * Date: 12/16/15
 * Time: 5:02 PM
 */


require_once('../../config.php');
require_once('../../fop-lib.php');
force_login();
require_once($CFG->dirroot . '/local/emailtemplate/lib.php');
require_once('lib.php');

$context = context_system::instance();

require_capability('local/learning_path:publish', $context);
$PAGE->set_context($context);
$PAGE->set_title("Path authorization");
$PAGE->set_heading("Path authorization");

$PAGE->set_pagelayout("admin");
$PAGE->set_url('/local/learning_path/pathauthorization.php', array());
$PAGE->requires->js('/local/authorization/js/jquery.twbsPagination.min.js', false);
$PAGE->requires->css('/local/authorization/style/authorization.css');
echo $OUTPUT->header();

$pathid = optional_param('pathid', false, PARAM_INT);
$unauthorized = optional_param('unauthorized', false, PARAM_TEXT);
$authorized = optional_param('authorized', false, PARAM_TEXT);

$LOGGER->info('$pathid - ' . json_encode($pathid));
$LOGGER->info('$unauthorized - ' . json_encode($unauthorized));
$LOGGER->info('$authorized - ' . json_encode($authorized));

$dataobject = $DB->get_record('learning_paths', ["id" => $pathid]);
if ($unauthorized !== false && ($dataobject->status == 1 || $dataobject->status == 2)) {
    $dataobject->status = 0;
    $dataobject->authorizedby = null;
    $dataobject->authorizeddate = 0;
    $LOGGER->info('$dataobject - ' . json_encode($dataobject));


    $DB->update_record('learning_paths', $dataobject);
    lpath_send_email("pathauthorization", $data = ["lpath" => $dataobject, "status" => "Rejected"]);
    lpath_cache_update($dataobject->id);
}

if ($authorized !== false && ($dataobject->status == 0 || $dataobject->status == 1)) {
    $dataobject->status = 2;
    $dataobject->authorizedby = $USER->id;
    $dataobject->authorizeddate = time();
    $LOGGER->info('$dataobject - ' . json_encode($dataobject));

    $DB->update_record('learning_paths', $dataobject);
    lpath_send_email("pathauthorization", $data = ["lpath" => $dataobject, "status" => "Approved"]);
    lpath_cache_update($dataobject->id);

}
?>

<div id="pathAuthorization">
    <div class="row heading">
        <div class="col-xs-12 page-header">
            <div class="container" style="padding: 0">
                <h1 class="page-title"><img
                            src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/learningpath_icon.png' ?>'
                            style="margin-right: 10px; display: inline-block">Path Authorization</h1>
                <p class="page-description"></p>
            </div>
        </div>
    </div>

    <div class="authorization">
        <div class="form-inline">
            <input type="text" class="searchcoursename form-control" id="searchpathename" placeholder="Find Path Name">
            <select class="form-control" id="status" style="margin-top: 19px;margin-right: 16px;height:45px !important">
                <option value="-1">Select Status</option>
                <option value="0">Unauthorized</option>
                <option value="1">Pending Authorization</option>
                <option value="2">Authorized</option>
            </select>
            <input type="button" class="btn-cancel" id="btn-cancel" value="Clear">
        </div>
        <table id="tblauthorization">
            <thead>
            <tr>
                <th id="courseid">Path ID</th>
                <th id='coursename'>Path Name</th>
                <th>Creator</th>
                <th>Path Created Date</th>
                <th>Authorized By</th>
                <th>Authorized Date</th>
                <th>Status</th>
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
                    <input type="text" style="display: none; visibility: hidden" id="pathid" name="pathid"></br>
                    <label>Path Name :- &nbsp;</label><label id="coursename"></label>
                    </br>

                </div>
                <div class="modal-footer">
                    <input type="submit" class="unauthorizedbtn btn-cancel" value="Unauthorize" name="unauthorized">
                    <input type="submit" class="authorizedbtn" value="Authorize" name="authorized">
                </div>
            </form>
        </div>

    </div>
</div>
<script>

    var pagination;
    var PAGE = 0;
    var PERPAGE = 10;
    var SEARCH = {}; //should be {"course":"abcd", "creator":"admin"}
    var isFirstTime = true;

    function loadPage(page, status) {
        var req = {
            page: page,
            perpage: PERPAGE,
            search: JSON.stringify(SEARCH),
            status: status,
        };

        callfop('/local/learning_path/ajax.php', 'getpathsalldetails', req, function (ret) {
            $('#tblauthorization tbody').html('');
            if (ret.error == false) {
                PAGE = ret.page;
                $('#tblauthorization tbody').html('');
                if (ret.outcome !== false) {
                    $.each(ret.outcome, function (i, val) {
                        var status = "";
                        var lable = "";
                        var icon = ""
                        if (val.status == 0) {
                            status = "danger";
                            lable = "DRAFT";
                            icon = "glyphicon-ok";
                        } else if (val.status == 1) {
                            status = "info";
                            lable = "PENDING AUTHORIZATION";
                            icon = "glyphicon-ok";
                        } else {
                            status = "success";
                            lable = "AUTHORIZED";
                            icon = "glyphicon-lock";
                        }
                        var tr = ["<tr>",
                            "<td id='courseid'>", val.id, "</td>",
                            "<td id='coursename'>",
                            "<a href='<?php echo $CFG->wwwroot; ?>/local/learning_path/paths.php?id=", val.id, "' ",
                            "class='coursename'>", val.name, "</a>",
                            "</td>",
                            "<td>", val.creatby, "</td>",
                            "<td>", val.timecreated, "</td>",
                            "<td>", val.status == 0 ? "N/A" : val.authorizedby, "</td>",
                            "<td>", val.status == 0 ? "N/A" : val.authorizeddate, "</td>",
                            "<td>",

                            "<label class='btn alert-",
                            status,
                            "'>", lable, "</label>",


                            "</td>",
                            "<td id='actions'>",
                            "<button class='btn statusbtn toggleauth glyphicon ", icon, "' data-toggle='modal' data-target='#myModal' ",
                            " data-coursename='", val.name, "' data-status='", val.status, "' ",
                            " data-pathid='", val.id, "'>",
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
        $('input#pathid').val($(this).data('pathid'));
        $('label#coursename').text($(this).data('coursename'));
        $status = $(this).data('status')
        if ($status == 0) {
            $('.unauthorizedbtn').addClass('hidden');
            $('.authorizedbtn').removeClass('hidden');
        } else if ($status == 2) {
            $('.authorizedbtn').addClass('hidden');
            $('.unauthorizedbtn').removeClass('hidden');
        }
        else {
            $('.authorizedbtn').removeClass('hidden');
            $('.unauthorizedbtn').removeClass('hidden');
        }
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

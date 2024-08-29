<?php

/**
 * Created by IntelliJ IDEA.
 * User: chathura
 * Date: 13/11/18
 * Time: 4:29 PM
 */

require_once("../../config.php");
//require_once("../../fop-lib.php");
require_once('lib.php');

//force_login();

$context = context_system::instance();

$PAGE->set_context($context);
$PAGE->set_pagelayout("custom");
$PAGE->set_url($CFG->wwwroot . "/local/learning_path/all_paths.php");
$PAGE->requires->js(new moodle_url('/local/learning_path/js/platform.js'), false);

$PAGE->set_title("Learning Paths");
$PAGE->set_heading("Learning Paths");

echo $OUTPUT->header();

?>
    <style>
        #footer {
            display: none;
            /*bottom: 0;*/
            /*position: fixed;*/
        }
        .all_lpaths .lpath_background .search_div {
    display: flex;
    margin-bottom: 10px;
}

h2, h3, h4, p, * {
    font-weight: 300;
}
        .all_lpaths .lpath_background .search_div {
    display: flex;
    margin-bottom: 10px;
}
        .all_lpaths .lpath_background .search_div .left-addon input {
    padding-left: 30px;
}
.all_lpaths .lpath_background .search_div .left-addon i {
    left: 0;
}

.all_lpaths .lpath_background .search_div .inner-addon i {
    position: absolute;
    padding: 12px 10px;
    pointer-events: none;
}
.all_lpaths .lpath_background .search_div .inner-addon i {
    color: #78909C;
}
.fa {
    display: inline-block;
    font: normal normal normal 14px/1 FontAwesome;
    font-size: inherit;
    text-rendering: auto;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}
.all_lpaths .lpath_background .search_div .left-addon input {
    padding-left: 30px;
}

.all_lpaths .lpath_background .search_div .inner-addon input {
    padding-left: 30px;
    border: none;
    -webkit-box-shadow: 0px 2px 3px rgba(0, 0, 0, 0.16);
    -moz-box-shadow: 0px 2px 3px rgba(0, 0, 0, 0.16);
    box-shadow: 0px 2px 3px rgba(0, 0, 0, 0.16);
    height: 36px;
    border-radius: 3px;
    width: 100%;
}

.all_lpaths .lpath_background .search_div .inner-addon {
    position: relative;
    padding: 0;
    width: 74%;
    margin-right: 10px;
}

.all_lpaths .lpath_background .search_div .addNew_btn {
    min-width: 173px !important;
    height: 36px;
    line-height: 0;
    font-size: 14px;
    font-weight: 500;
    float: right;
    margin-right: 0;
    padding: 0;
}

.button_base {
    border: none !important;
    min-width: 143px !important;
    padding: 0 30px;
    height: 42px;
    line-height: 42px;
    font-size: 14px;
    font-weight: 400;
    box-shadow: 0 2px 2px 0 rgba(0, 0, 0, 0.05), 0 1px 4px 0 rgba(0, 0, 0, 0.08), 0 3px 1px -2px rgba(0, 0, 0, 0.2);
    margin: 0;
    margin-right: 10px;
    color: #fff;
    background: #eb2651;
    border-radius: 3px !important;
    display: inline-block;
    text-decoration: none;
    border-radius: 0;
}
.btn {
    display: inline-block;
    margin-bottom: 0;
    font-weight: normal;
    text-align: center;
    white-space: nowrap;
    vertical-align: middle;
    -ms-touch-action: manipulation;
    touch-action: manipulation;
    cursor: pointer;
    background-image: none;
    border: 1px solid transparent;
    padding: 6px 12px;
    font-size: 14px;
    line-height: 1.42857143;
    border-radius: 4px;
    -webkit-user-select: none;
    -moz-user-select: none;
    -ms-user-select: none;
    user-select: none;
}
.all_lpaths .lpathlist-main-div .lpath_icon {
    text-align: center;
    padding: 10px 0;
}
.all_lpaths .lpathlist-main-div {
    position: relative;
    background: #fff;
    cursor: pointer;
    border-radius: 3px;
    margin-bottom: 10px;
    text-align: right;
    border: 1px solid #CFD8DC;
}
.all_lpaths .lpathlist-main-div .lpath-name {
    font-size: 14px;
    color: #CD113D;
    font-weight: 500;
}
.all_lpaths .lpath_background .search_div {
    display: flex;
    margin-bottom: 10px;
}
.all_lpaths .lpath_background .search_div .inner-addon {
    position: relative;
    padding: 0;
    width: 74%;
    margin-right: 10px;
}
.col-xs-1 {
    width: 8.33333333%;
}
.col-xs-1, .col-xs-2, .col-xs-3, .col-xs-4, .col-xs-5, .col-xs-6, .col-xs-7, .col-xs-8, .col-xs-9, .col-xs-10, .col-xs-11, .col-xs-12 {
    float: left;
}
.all_lpaths .lpathlist-main-div .button_set {
    float: right;
    padding-bottom: 10px;
}
.all_lpaths .lpathlist-main-div .button_set .teambtn {
    background-color: transparent;
    border: none;
    color: #eb2651;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
}

input, button, select, textarea {
    font-family: inherit;
    font-size: inherit;
    line-height: inherit;
}
.all_lpaths .lpathlist-text-div {
    text-align: left;
    padding: 10px;
    border: none;
}
.col-xs-11 {
    width: 91.66666667%;
}
.all_lpaths .lpath_background .search_div .left-addon i {
    left: 0;
}

.all_lpaths .lpath_background .search_div .inner-addon i {
    position: absolute;
    padding: 12px 10px;
    pointer-events: none;
}
.all_lpaths .lpath_background .search_div .inner-addon i {
    color: #78909C;
}
.fa {
    display: inline-block;
    font: normal normal normal 14px/1 FontAwesome;
    font-size: inherit;
    text-rendering: auto;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}
.all_lpaths .lpath_background .search_div .left-addon input {
    padding-left: 30px;
}

.all_lpaths .lpath_background .search_div .inner-addon input {
    padding-left: 30px;
    border: none;
    -webkit-box-shadow: 0px 2px 3px rgba(0, 0, 0, 0.16);
    -moz-box-shadow: 0px 2px 3px rgba(0, 0, 0, 0.16);
    box-shadow: 0px 2px 3px rgba(0, 0, 0, 0.16);
    height: 36px;
    border-radius: 3px;
    width: 100%;
}
.col-sm-6 {
    flex: 0 0 50%;
    max-width: 100%;
}
    </style>

    <div class="all_lpaths">
        <div class="row heading">
            <div class="col-xs-12 page-header">
                <div class="col-sm-6 col-sm-offset-3" style="padding: 0">
                    <h1 class="page-title"> <img src='<?php //echo $CFG->wwwroot . '/theme/fop/pix/learning_path/learningpath_icon.png' ?>' style="margin-right: 10px;"> Learning Paths</h1>
                    <p class="page-description"></p>
                </div>
            </div>
        </div>
        <div class="lpath_background">
            <div class="col-sm-6 col-sm-offset-3">

                <div class="form-inline search_div">
                    <div class="form-group inner-addon left-addon col-xs-9">
                        <i class="fa fa-search " aria-hidden="true"></i>
                        <input type="email" class="form-control" id="searchpathename" placeholder="Search learning paths">
                    </div>

                    <button class="btn button_base addNew_btn col-xs-3" onclick='addnew()'>Add New Learning Path</button>

                </div>

                <div class="lpaths" id="lpaths">
                </div>

            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <script>

        $(function () {
            $('#lpaths').css({'height': (($(window).height()) - 175) + 'px'});

            $(window).bind('resize', function () {
                $('#lpaths').css({'height': (($(window).height()) - 175) + 'px'});
            });
        });

        $(document).ready(function () {
           
            getaction();

        })
        var SEARCH ="";


        function getaction() {
            var data = { 'search':SEARCH}
            $('#lpaths').html('');
            callfop('/local/learning_path/ajax.php', 'getpaths', data, function (rep) {
                if (!rep.error) {
                    var data = rep.outcome;
                    console.log(data.length)
                    for (var i = 0; i < data.length; i++) {
                        var html = "";
                        html += "<div class='lpathlist-main-div'>";
                        html += "<div class='row' style='margin:0'>";
                        html += "<div class='col-xs-1 lpath_icon'>";
                        html += "<img src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/LP_icon.png' ?>'>";
                        html += "</div>";
                        html += "<div class='col-xs-11' style='    padding: 0;'>";
                        html += "<div class='lpathlist-text-div'>";
                        html += "<p class='lpath-name'>" + data[i].name + "</p>";
                        html += "<p class='lpath-description'>" + data[i].description + "</p>";
                        html += "<div class='button_set'>";
                        html += "<button class='teambtn'  onclick='manage(" + data[i].id + ")' >Manage User</button>";
                        html += "<button class='teambtn'  onclick='assign(" + data[i].id + ")' >Assign Users</button>";
                        html += "<button class='teambtn'  onclick='editpath(" + data[i].id + ")'> <i class=\"fa fa-pencil\" aria-hidden=\"true\"></i> </button>";
                        html += "<button class='teambtn'  onclick='deletepath(" + data[i].id + ")'> <i class=\"fa fa-trash\" aria-hidden=\"true\"></i> </button>";
                        html += "</div>";
                        html += "</div>";
                        html += "</div>";
                        html += "</div>";
                        html += "</div>";
                        $('#lpaths').append(html);
                    }
                } else {
                    swal(rep.outcome, 'Error');
                }
            });
        }
        $("#searchpathename").keyup(searchpathename_keyup);
        function searchpathename_keyup(){
            SEARCH = $(this).val();
            getaction();

        }
        function editpath(id) {
            window.location.href = "<?php echo $CFG->wwwroot ?>/local/learning_path/edit.php?id=" + id;
        }

        function assign(id) {
            var data = {'id': id}
            callfop('/local/learning_path/ajax.php', 'canassignpath', data, function (rep) {
                if (!rep.error) {
                    window.location.href = "<?php echo $CFG->wwwroot ?>/local/learning_path/manual_path_assigning.php?id=" + id;
                } else {
                    swal("Warning!", rep.outcome, "warning");
                }
            });

        }
        function manage(id) {
            var data = {'id': id}
            callfop('/local/learning_path/ajax.php', 'canassignpath', data, function (rep) {
                if (!rep.error) {
                    window.location.href = "<?php echo $CFG->wwwroot ?>/local/learning_path/manage_users.php?id=" + id;
                } else {
                    swal("Warning!", rep.outcome, "warning");
                }
            });

        }

        function addnew() {
            window.location.href = "<?php echo $CFG->wwwroot ?>/local/learning_path/edit.php";
        }

        function deletepath(pathid) {

            swal({
                    title: "Are you sure?",
                    text: "Do you want to delete this path?",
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
                        var data = {
                            'pathid': pathid,
                        }
                        callfop("/local/learning_path/ajax.php", "deletepath", data, function (ret) {
                            if (!ret.error) {
                                console.log(ret.outcome);
                                getaction();
                                swal("Deleted!", "Path has been deleted.", "success");


                            } else {
                                swal("Cancelled", '', "error");
                            }
                        });
                    } else {
                        swal("Cancelled", "", "error");
                    }

                });
            getaction();
        }
    </script>
<?php
echo $OUTPUT->footer();
?>
<?php
/**
 * Created by PhpStorm.
 * User: chathura
 * Date: 6/4/19
 * Time: 5:42 PM
 */


require_once('../../config.php');
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_pagelayout("custom");
$PAGE->set_url('/local/learning_path/edit.php', array());
$PAGE->requires->css('/local/learning_path/styles/awesomplete.css');
$PAGE->requires->js(new moodle_url('/local/learning_path/JS/awesomplete.min.js'), false);
$PAGE->requires->js(new moodle_url('/local/learning_path/js/platform.js'), false);

echo $OUTPUT->header();
require_once $CFG->dirroot . '/local/learning_path/lib.php';


$id = optional_param('id', false, PARAM_INT);
$edit = false;
if ($id) {
    $edit = true;
}

 $pathdata = lpath_get_path($id);



//echo json_encode($pathdata);

?>

<style>
    .level_div_footer {
        border: 1px solid #dddcdc;
        width: 100%;
        padding: 15px;
        margin-top: 25px;

    .enroll-btn {
        background-color: #00C853;
        color: #ffffff;
        font-size: 14px;
        font-weight: 400;
    }

    }

    @keyframes loading-1 {
        0% {
            -webkit-transform: rotate(0deg);
            transform: rotate(0deg);
        }
        100% {
            -webkit-transform: rotate(180deg);
            transform: rotate(180deg);
        }
    }

    @keyframes loading-2 {
        0% {
            -webkit-transform: rotate(0deg);
            transform: rotate(0deg);
        }
        100% {
            -webkit-transform: rotate(144deg);
            transform: rotate(144deg);
        }
    }

    @keyframes loading-3 {
        0% {
            -webkit-transform: rotate(0deg);
            transform: rotate(0deg);
        }
        100% {
            -webkit-transform: rotate(90deg);
            transform: rotate(90deg);
        }
    }

    @keyframes loading-4 {
        0% {
            -webkit-transform: rotate(0deg);
            transform: rotate(0deg);
        }
        100% {
            -webkit-transform: rotate(36deg);
            transform: rotate(36deg);
        }
    }

    @keyframes loading-5 {
        0% {
            -webkit-transform: rotate(0deg);
            transform: rotate(0deg);
        }
        100% {
            -webkit-transform: rotate(126deg);
            transform: rotate(126deg);
        }
    }


</style>


<div id='learning_path'>
    <div class="row heading">
        <div class="col-xs-12 page-header">
            <div class="container" style="padding: 0">
                <h1 class="page-title"> <img src='<?php //echo $CFG->wwwroot . '/theme/fop/pix/learning_path/learningpath_icon.png' ?>' style="margin-right: 10px; display: inline-block"> Manage Learning Path</h1>
                <p class="page-description"></p>
            </div>
        </div>
    </div>
    <div class='container-fluid' style="padding: 10px 10px">

        <div class="editPaths">
            <div id="pathstatus">
                <?php if ($edit) { ?>
                    <?php if ($pathdata->status == LPATH_STATUS_DRAFT) { ?>
                        <button type="button" class="btn btn-secondary" id="btnpath-status-change"
                                onclick="path_status_change(<?php echo $id ?>)">Request to publish
                        </button>
                    <?php } elseif ($pathdata->status == LPATH_STATUS_REQUEST_TO_PUBLISH) { ?>
                        <p id='strpath-status-change'>Your request has been send to approve</p>

                    <?php } else { ?>
                        <button type="button" class="btn btn-secondary" id="btnpath-status-change"
                                onclick="path_status_change(<?php echo $id ?>)">Change to draft mode
                        </button>
                    <?php } ?>
                    <button type="button" class="btn btn-secondary saveBtn button_base"
                            onclick="pathsave_edited(<?php echo $id ?>)">Save
                    </button>
                <?php } else { ?>
                    <button type="button" class="btn btn-secondary saveBtn button_base" onclick="pathsave()">Save
                    </button>

                <?php } ?>
            </div>

            <div class="addPaths_form">
                <div class="form-group addTittle">
                    <input type="text" class="form-control" id="lpath-name" placeholder="Add tittle here"
                           value="<?php echo $pathdata->name ?>">
                </div>
                <div class="form-group addDescription">
                <textarea type="text-area" class="form-control" id="lpath-description" rows="5"
                          placeholder="Add description here "><?php echo $pathdata->description ?></textarea>
                </div>
                <div class="form-group enrollmentDrop">
                    <select id="enrollmethod" class="form-control"
                            value="<?php echo $pathdata->enrol_method ?>">
                        <option value="-1" disabled selected>Enrollment Method</option>
                        <option value="0" <?php echo (isset($pathdata->enrol_method) && $pathdata->enrol_method == 0) ? 'selected' : '' ?> >
                            On assignment
                            only
                        </option>
                        <option value="1" <?php echo (isset($pathdata->enrol_method) && $pathdata->enrol_method == 1) ? 'selected' : '' ?>>
                            Open access
                        </option>
                    </select>
                </div>
            </div>
            <?php if($edit){?>
            <div id="lpath-edit-warning">
                If you edit a learning path, you need to "Send to publish" and publish in-order for the the users to access it.
                    </br>
                You cannot edit courses in a milestone if the users are already following it.
            </div>
            <?php }?>
            <br/>

            <div style="overflow: auto">
                <div class='learning_progress addLearningpaths' id="learning_progress">

                </div>

                <br/>

                <div class='level_div' id="level_div">


                </div>
            </div>
        </div>

    </div>


</div>
<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
<script>
    function pathsave_edited(id) {
        var lpathname = $('#lpath-name').val();
        var lpathdescription = $('#lpath-description').val();
        var enrollmethod = $('#enrollmethod').val();
        var data = {
            "id": id,
            "lpathname": lpathname,
            "lpathdescription": lpathdescription,
            "enrollmethod": enrollmethod,
        }
        callfop('/local/learning_path/ajax.php', 'updatepath', data, function (rep) {
            if (!rep.error) {
                console.log(rep);
                swal("Updated!", "Path has been updated.", "success");
            }
        })

    }

    function pathsave() {
        var lpathname = $('#lpath-name').val();
        var lpathdescription = $('#lpath-description').val();
        var enrollmethod = $('#enrollmethod').val();
        var data = {
            "lpathname": lpathname,
            "lpathdescription": lpathdescription,
            "enrollmethod": enrollmethod,
        }
        callfop('/local/learning_path/ajax.php', 'createpath', data, function (rep) {
            if (!rep.error) {
                var id = rep.outcome["id"];
                swal("New Path!", "Path has been added.", "success");
                window.location.href = "<?php echo $CFG->wwwroot ?>/local/learning_path/edit.php?id=" + id;
            }
        })
    }
</script>

<?php if ($edit) { ?>

    <div class="modal" tabindex="-1" role="dialog" id="modal-addnew-step">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"></button>
                    <h5 class="modal-title">Add Milestone</h5>
                </div>
                <div class="modal-body add_milestone">
                    <input type="hidden" class="form-control" id="lpath-stepid" value="">

                    <div class="form-horizontal">
                        <div class="form-group">
                            <label class="control-label col-sm-3">Step milestone</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" id="stepname"
                                       placeholder="Type milestone name">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-sm-3">Duration by days</label>
                            <div class="col-sm-9">
                                <input type="number" class="form-control" id="duration" min="0" placeholder="Duration"
                                       style="width: 25%;">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="control-label col-sm-3">Completion Method</label>
                            <div class="col-sm-9">
                                <select id="completionmethod" class="form-control" style="width: 100%">
                                    <option value="-1" disabled selected>Select Completion Method</option>
                                    <option value="0">Course Completion</option>
                                    <option value="1">Manual Completion</option>
                                </select>
                            </div>
                        </div>

                        <div class="tag_Div">

                            <div class="form-group">
                                <label class="control-label col-sm-3">Add Courses</label>
                                <div class="col-sm-9">
                                    <input id="select_course" style="width: 100%;"
                                           class="form-control awesomplete"
                                           data-list="#mylist" value=""
                                           placeholder="Type course name to add"/>
                                    <ul id="mylist" hidden>

                                    </ul>
                                    <div id="selected_courses"></div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" onclick="savestep()">Save changes</button>
                    <button type="button" class="btn btn-cancel" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <script>

        <?php echo 'var pathid=' . $id . ';';?>
        $(document).ready(function () {
            getpathdata(pathid);
            getcourses();
        })


        function getpathdata(id) {
            var data = {
                "id": id
            }
            callfop('/local/learning_path/ajax.php', 'getpathdata', data, function (rep) {
                if (!rep.error) {
                    data = rep.outcome.steps;
                    learning_progress_bar(data);
                    learning_step_data(data);
                    console.log(rep);
                    $('document').ready(function () {
                        var step = $('.level_div .panel-body');
                        oldheight=0;
                        $.each(step,function (key,value) {
                            console.log(value);
                            var height=$(this).innerHeight();
                            console.log(height);
                            if(height>oldheight){
                                oldheight=height;
                            }
                        })
                        $('.level_div .panel-body').css('height',oldheight+75);
                    })
                }
            });
        }

        function learning_progress_bar(data) {
            var html1 = "";
            for (var i = 0; i < data.length; i++) {
                console.log(data[i]);
                html1 += "<div class='step lock' >";
                html1 += "<div class='step-progress'></div>";
                html1 += "<div class='icon-wrapper'>";
                html1 += "<div class='level_div'>";
//                html1 += "<div class='step-text'>" + data[i].name + "</div>";
                html1 += "<svg class='icon icon-checkmark' xmlns='http://www.w3.org/2000/svg' width='32' height='32'>";
                html1 += "<path class='path1'  d='M14.667 7.333a2.148 2.148 0 0 1 2.1 2.1V19.9a2.148 2.148 0 0 1-2.1 2.1H2.1A2.148 2.148 0 0 1 0 19.9V9.424a2.148 2.148 0 0 1 2.1-2.1h1.048v-2.1a4.756 4.756 0 0 1 1.571-3.667A5.541 5.541 0 0 1 8.386-.014a4.914 4.914 0 0 1 3.667 1.571 5.541 5.541 0 0 1 1.571 3.667v2.1zm-3.038 0v-2.1a3.249 3.249 0 0 0-.943-2.3 3.248 3.248 0 0 0-5.552 2.3v2.1zm-4.714 8.8a2.025 2.025 0 1 0-.629-1.467 2.068 2.068 0 0 0 .628 1.467z'></path>";
                html1 += "</svg>";
                html1 += "</div></div></div>";
            }

            html1 += "<div class='step add_new' >";
            html1 += "<div class='step-progress'></div>";
            html1 += "<div class='icon-wrapper'>";
            html1 += "<div class='level_div'>";
//            html1 += "<div class='step-text'>Add New Step</div>";
            html1 += "<svg class='icon icon-checkmark' xmlns='http://www.w3.org/2000/svg' width='32' height='32'>";

            html1 += "</svg>";
            html1 += "</div></div></div>";

            html1 += "<div class='step add_new' >";
            html1 += "<div class='step-progress'></div>";
            html1 += "<div class='icon-wrapper'>";
            html1 += "<div class='level_div'>";
//            html1 += "<div class='step-text'>Add New Step</div>";
            html1 += "<svg class='icon icon-checkmark' xmlns='http://www.w3.org/2000/svg' width='32' height='32'>";

            html1 += "</svg>";

            html1 += "</div></div></div>";
            html1 += "<div class='step add_new' >";
            html1 += "<div class='icon-wrapper'>";
            html1 += "<div class='level_div'>";
//            html1 += "<div class='step-text'>Add New Step</div>";
            html1 += "<svg class='icon icon-checkmark' xmlns='http://www.w3.org/2000/svg' width='32' height='32'>";
            html1 += "</svg>";
            html1 += "</div></div></div>";

            $('#learning_progress').html(html1);
            var steps = $(".step");
            console.dir(steps);
            setTimeout(function () {
                steps.each(function (index) {
                    var _t = $(this);
                    setTimeout(function () {
                        _t.addClass('done');
                    }, 1250 * index * 1.5);
                });
            }, 500);
        }

        function learning_step_data(data) {
            var html1 = "";
            for (var i = 0; i < data.length; i++) {
                console.log(data[i]);
                html1 += "<div class='col-md-4 table-cell'>";
                html1 += "<div class='panel panel-default'>";
                html1 += "<div class='panel-heading'>" + data[i].name + "</div>";
                html1 += "<div class='panel-body'>";
//                html1 += "Course Name";
                html1 += "<ul>";
                var items = data[i].items;
                for (var k = 0; k < items.length; k++) {
                    html1 += "<li>" + items[k].fullname + "</li>";
                }
                html1 += "</ul>";
                html1 += "   </div>";
                html1 += "<div class='panel-footer'>";
                html1 += "<div style='float: left'>";
                html1 += "<p style='font-weight: 500'>" + data[i].completion_method + "</p>";
//                html1 += "Duration";
                html1 += "<p  style='font-weight: 500'>" + data[i].duration + " days</p>";
                html1 += "</div>";
                html1 += "<div class='btn-group pull-right' role='group' aria-label='Basic example'>";
                html1 += "<button type='button' class='btn btn-secondary' onclick='editstep(" + data[i].id + ")' style='margin: 0 10px;'><i class=\"fa fa-pencil\" aria-hidden=\"true\"></i></button>";
                html1 += "<button type='button' class='btn btn-secondary' onclick='deletestep(" + data[i].id + ")'><i class=\"fa fa-trash\" aria-hidden=\"true\"></i></button>";
                html1 += "</div>";
                html1 += "</div></div></div>";
            }

            console.log(data[i]);
            html1 += "<div class='col-md-4 add_mil table-cell'>";
            html1 += "<div class='panel panel-default' onclick='addnewstep()'>";
            html1 += "<div class='panel-body' style='text-align: center'>";
            html1 += " <p class='add_p' style='font-size: 12px; font-weight: 500'> Add Milestone </p>";
            html1 += " <img class='add_milestoneIcon' src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/add_milestone.png' ?>'>";
            html1 += "</div></div></div>";

            html1 += "<div class='col-md-4 table-cell'>";
            html1 += "<div class='panel panel-default' >";
            html1 += "<div class='panel-heading' style='height: 41px'></div>";
            html1 += "<div class='panel-body' style='text-align: center'>";
            html1 += " <img class='add_milestoneIcon' src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/para.png' ?>'>";
            html1 += "</div></div></div>";

            html1 += "<div class='col-md-4 table-cell'>";
            html1 += "<div class='panel panel-default' >";
            html1 += "<div class='panel-heading' style='height: 41px'></div>";
            html1 += "<div class='panel-body' style='text-align: center'>";
            html1 += " <img class='add_milestoneIcon' src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/para.png' ?>'>";
            html1 += "</div></div></div>";
            $('#level_div').html(html1);
        }

        function editstep(stepid) {

            var data = {
                'stepid': stepid
            }
            $('#selected_courses').html();
            callfop("/local/learning_path/ajax.php", "getstep", data, function (ret) {
                if (!ret.error) {

                    console.log(ret.outcome);
                    data = ret.outcome;
                    $('#stepname').val(data.name);
                    $('#duration').val(data.duration);
                    $('#completionmethod').val(data.completion_methods);
                    $('#lpath-stepid').val(stepid);

                    if(!data.canedit){
                        $('.tag_Div').css('display','none');
                    }else{
                        $('.tag_Div').css('display','blocks');
                    }
                    var items = data.items;
                    for (var i = 0; i < items.length; i++) {
                        var tmphtml = "<span class='course-card' id='selected_course_" + items[i].courseid + "' data-id='" + items[i].courseid + "'>" + items[i].fullname + "<button class='del_btn' onclick='remove_selected_course(" + items[i].courseid + ")'> <i class=\"fa fa-times-circle\" aria-hidden=\"true\"></i> </button></span>"
                        $('#selected_courses').append(tmphtml);
                    }

                    $('#modal-addnew-step').modal('show');
                }
            });
        }

        function deletestep(stepid) {


            swal({
                    title: "Are you sure?",
                    text: "Do you want to delete this step?",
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
                            'stepid': stepid,
                        }
                        callfop("/local/learning_path/ajax.php", "deletestep", data, function (ret) {
                            if (!ret.error) {
                                console.log(ret.outcome);
                                getpathdata(pathid);
                                clearmodal();
                                swal("Deleted!", "Step has been deleted.", "success");
                                $('#btnpath-status-change').css('display', 'blocks');
                                $('#strpath-status-change').css('display', 'none');

                            } else {
                                swal("Cancelled", '', "error");
                            }
                        });
                    } else {
                        swal("Cancelled", "", "error");
                    }

                });
        }

        function addnewstep() {
            clearmodal()
            $('#modal-addnew-step').modal('show');
        }

        function savestep() {
            var allcourses = $('#selected_courses .course-card');
            var courses = [];
            allcourses.each(function (e) {
                courses.push($(this).data('id'));
            });
            var stepname = $('#stepname').val();
            var duration = $('#duration').val();
            var completionmethod = $('#completionmethod').val();
            var stepid = $('#lpath-stepid').val();
            if (!stepid) {
                var data = {
                    'pathid': pathid,
                    "stepname": stepname,
                    "duration": duration,
                    "completionmethod": completionmethod,
                    "courses": courses
                }
                callfop("/local/learning_path/ajax.php", "addstep", data, function (ret) {
                    if (!ret.error) {
                        console.log(ret.outcome);
                        getpathdata(pathid);
                        clearmodal();
                        $('#modal-addnew-step').modal('hide');
                        $('#btnpath-status-change').css('display', 'blocks');
                        $('#strpath-status-change').css('display', 'none');
                    }

                });
            } else {
                var data = {
                    'stepid': stepid,
                    'pathid': pathid,
                    "stepname": stepname,
                    "duration": duration,
                    "completionmethod": completionmethod,
                    "courses": courses
                }
                callfop("/local/learning_path/ajax.php", "updatestep", data, function (ret) {
                    if (!ret.error) {
                        console.log(ret.outcome);
                        getpathdata(pathid);
                        clearmodal();
                        $('#modal-addnew-step').modal('hide');
                        $('#btnpath-status-change').css('display', 'blocks');
                        $('#strpath-status-change').css('display', 'none');
                    }
                });
            }
        }

        function remove_selected_course(trainerid) {
            $('#selected_course_' + trainerid).remove();
        }

        function getcourses() {
            var req = {};
            //LOADER.showWait();
            callfop("/local/learning_path/ajax.php", "getcourses", req, function (ret) {
                if (ret.outcome) {
                    console.log(ret.outcome);
                    if (nlist) nlist.destroy();


                    $("#mylist").html("");
                    var k = [];
                    var html = "";
                    $.each(ret.outcome, function (i, course) {
                        var s = course.fullname;
                        k.push(s);
                        html += "<li class='mylist-select' value='" + course.id + "' >" + s + "</li>";
                    });
                    $("#mylist").html(html);
                    nlist = new Awesomplete('input#select_course.awesomplete', {
                        minChars: 1,
                        list: "#mylist"
                    });

                    window.addEventListener("awesomplete-selectcomplete", function (e) {
                        $('input.awesomplete').val("").select();
                        console.log(e.text.label);
                        console.log(e.text.value);
                        if ($('#selected_course_' + e.text.value).length == 0) {
                            var tmphtml = "<span class='course-card' id='selected_course_" + e.text.value + "' data-id='" + e.text.value + "'>" + e.text.label + "<button class='del_btn' onclick='remove_selected_course(" + e.text.value + ")'> <i class=\"fa fa-times-circle\" aria-hidden=\"true\"></i> </button></span>"
                            $('#selected_courses').append(tmphtml);
                        }
                        nlist.close();
                    }, false);
                    //  LOADER.hideWait();
                }
            });


        }

        var nlist;

        function clearmodal() {
            $('#stepname').val("");
            $('#duration').val("");
            $('#completionmethod').val(0);
            $('#selected_courses').html('');
            $('#lpath-stepid').val('');
        }

        function path_status_change(pathid) {
            var lpathname = $('#lpath-name').val();
            var lpathdescription = $('#lpath-description').val();
            var data = {
                "pathid": pathid,
            }
          //  LOADER.showWait();
            callfop('/local/learning_path/ajax.php', 'changepathstatus', data, function (rep) {
                LOADER.hideWait();
                if (!rep.error) {
                    window.location.href = "<?php echo $CFG->wwwroot ?>/local/learning_path/edit.php?id=" + pathid;
                }
            })
        }


    </script>



<?php } ?>
<?php
echo $OUTPUT->footer();
?>


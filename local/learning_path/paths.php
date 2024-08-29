<?php

require_once('../../config.php');
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_pagelayout("custom");
$PAGE->set_url('/local/learning_path/paths.php', array());
echo $OUTPUT->header();
require_once $CFG->dirroot . '/local/learning_path/lib.php';


$id = required_param('id', PARAM_INT);
$userid = optional_param('userid',false, PARAM_INT);
$isenroll = is_enroll_to_path($id);
if(!$userid){
    $userid=$USER->id;
}

if($userid != $USER->id && can_assign_path($id)){
    $isenroll =true;
}


if ($isenroll) {
    $pathdata = lpath_get_path($id, true,$userid);
} else {
    $pathdata = lpath_get_path($id,false,$userid);
}

if($pathdata->status != LPATH_STATUS_PUBLISH){
    echo "You dont have permission";
    echo $OUTPUT->footer();
    die();
}

if ($pathdata->enrol_method == LPATH_ENROLMETHOD_MANUAL && !$isenroll) {
    if (has_capability('local/learning_path:update', $context) || isManager() || is_siteadmin()) {

    } else {
        echo "You dont have permission";
        echo $OUTPUT->footer();
        die();
    }
}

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

    #footer {
        position: fixed;
    }
</style>


<div id='learning_path'>

    <div class="row heading">
        <div class="col-xs-12 page-header">
            <div class="container" style="padding: 0">
                <h1 class="page-title"><img
                            src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/learningpath_icon.png' ?>'
                            style="margin-right: 10px;"> Learning Paths</h1>
                <p class="page-description"></p>
            </div>
        </div>
    </div>

    <div class='container-fluid'>


        <h3 class='main_topic'><?php echo $pathdata->name ?></h3>

        <p class='learning_path_para'><?php echo $pathdata->description ?></p>

        <br/>
        <?php
        $search = "and lp.id =$id and u.id=$userid";
        $rep = get_user_to_pending_stepup(-1, 10, $search, true);
        if (intval($rep->count) > 0) {
            ?>
            <div id="lpath-edit-warning">
                Wait, until manually update your milestone was completed.
            </div>
        <?php } ?>
        <div style="    overflow-y: auto;">
            <div class='learning_progress'>
                <?php
                for ($v = 0; $v < $pathdata->step_count; $v++) {

                    if ($pathdata->steps[$v]->status == 'complete') {
                        echo "<div class='step done'>";
                        if ($v != $pathdata->step_count - 1) {
                            echo "<div class='step-progress'></div>";
                        }
                        echo "<div class='icon-wrapper'>

                            <div class='step-text'> Milestone " . ($v + 1) . "</div>";

                        echo "<svg class='icon icon-checkmark' viewBox='0 0 32 32'>
                                    <path class='path1' d='M27 4l-15 15-7-7-5 5 12 12 20-20z'></path>
                              </svg>";
                        echo "</div>
                                </div>";


                    } elseif ($pathdata->steps[$v]->status == 'inprogress') {


                        echo "<div class='step unlock' >";
                        if ($v != $pathdata->step_count - 1) {
                            echo "<div class='step-progress'></div>";
                        }
                        echo "<div class='icon-wrapper'>
                    <div class='level_div'>
                            <div class='step-text'> Milestone " . ($v + 1) . "</div>";


                        echo "
<div >
			<div class='progress-circle' data-percentage='" . round($pathdata->steps_name[$v][1], -1) . "' style='top:-2.2em'>
				<span class='progress-circle-left'>
					<span class='progress-circle-bar'></span>
				</span>
				<span class='progress-circle-right'>
					<span class='progress-circle-bar'></span>
				</span>


<svg class=\"icon icon-checkmark\" style='top:0px' xmlns=\"http://www.w3.org/2000/svg\" width=\"16.762\" height=\"22\">
                                <path class='path1' data-name=\"Path 3393\"
                                      d=\"M14.667 7.333h-1.048v-2.1a5.238 5.238 0 0 0-10.476 0h1.99a3.25 3.25 0 0 1 6.5 0v2.1H2.1a2.1 2.1 0 0 0-2.1 2.1V19.9A2.1 2.1 0 0 0 2.1 22h12.571a2.1 2.1 0 0 0 2.1-2.1V9.429a2.1 2.1 0 0 0-2.104-2.096zm-6.286 9.533a2.1 2.1 0 1 1 2.1-2.1 2.1 2.1 0 0 1-2.1 2.101z\"></path>
                            </svg>
                            </div>
		</div>
                            
                            ";

                        echo "

                        </div>
                    </div>
                     </div>";


                    } else {
                        echo "<div class='step lock' >";
                        if ($v != $pathdata->step_count - 1) {
                            echo "<div class='step-progress'></div>";
                        }
                        echo "<div class='icon-wrapper'>
                    <div class='level_div'>
                           <div class='step-text'> Milestone " . ($v + 1) . "</div>";


                        echo " <svg class='icon icon-checkmark' xmlns=\"http://www.w3.org/2000/svg\" width=\"32\"
                                 height=\"32\">
                                <path class='path1'
                                      d=\"M14.667 7.333a2.148 2.148 0 0 1 2.1 2.1V19.9a2.148 2.148 0 0 1-2.1 2.1H2.1A2.148 2.148 0 0 1 0 19.9V9.424a2.148 2.148 0 0 1 2.1-2.1h1.048v-2.1a4.756 4.756 0 0 1 1.571-3.667A5.541 5.541 0 0 1 8.386-.014a4.914 4.914 0 0 1 3.667 1.571 5.541 5.541 0 0 1 1.571 3.667v2.1zm-3.038 0v-2.1a3.249 3.249 0 0 0-.943-2.3 3.248 3.248 0 0 0-5.552 2.3v2.1zm-4.714 8.8a2.025 2.025 0 1 0-.629-1.467 2.068 2.068 0 0 0 .628 1.467z\"></path>
                            </svg>";

                        echo "</div>
                    </div>
                     </div>";
                    }


                }
                ?>
            </div>

            <br/>

            <div class='level_div'>

                <?php
                foreach ($pathdata->steps as $step) {
                    echo "<div class='col-md-4 table-cell'>
                        <div class='panel panel-default'>
                            <div class='panel-heading'>$step->name</div>
                            <div class='panel-body'>
                                <ul>";
                    foreach ($step->items as $item) {
                        echo "<li><a style='color: #000; font-size: 12px; font-weight: 400; width: 100%;' href='$CFG->wwwroot/course/view.php?id=$item->courseid'>$item->fullname</a>";
                        if (isset($item->progress) && intval($item->progress) == 100) {
                            echo "<icon class='glyphicon glyphicon-ok-sign' style='float:right;color: #00c853;'></icon>";
                        }
                        echo "</li>";
                    }
                    echo "</ul>
                            </div>
                            <div class='panel-footer'>
                            <p style='color: #000; font-size: 12px; font-weight: 400'>$step->completion_method</p>
                            <p style='color: #000; font-size: 12px; font-weight: 400'>$step->duration days</p>
                            </div>
                        </div>
                    </div>";
                }
                ?>

            </div>
        </div>


    </div>
    <?php //if (!$isenroll && !is_siteadmin() && !isManager()) { ?>
        <?php if (!$isenroll && !is_siteadmin()) { ?>
        <div class='level_div_footer' style="    padding-bottom: 78px;">

            <button class='btn enroll-btn' id="enroll-learning-path">Enroll to this learning path</button>

        </div>
    <?php } ?>
</div>

<script>
    var steps = $(".step.done");
    <?php echo 'var pathid=' . $id . ';';?>
    setTimeout(function () {
        steps.each(function (index) {
            var _t = $(this);
            setTimeout(function () {
                _t.addClass('done');
            }, 1250 * index * 1.5);
        });
    }, 500);


    $('#enroll-learning-path').click(function () {
        var data = {
            'pathid': pathid
        }
        callfop("/local/learning_path/ajax.php", "enrolllearningpath", data, function (ret) {
            if (!ret.error) {
                console.log(ret.outcome);

                swal("Enrolled!", "", "success");
                var url = "<?php echo $CFG->wwwroot?>/local/learning_path/paths.php?id=" + pathid;
                window.location.replace(url);
            } else {
                swal("Cancelled", '', "error");
            }
        });
    })

    $('document').ready(function () {
        var step = $('.level_div .panel-body');
        oldheight = 0;
        $.each(step, function (key, value) {
            console.log(value);
            var height = $(this).innerHeight();
            console.log(height);
            if (height > oldheight) {
                oldheight = height;
            }
        })
        $('.level_div .panel-body').css('height', oldheight + 75);
    })


</script>

<?php
echo $OUTPUT->footer();
?>


<!--<div class='panel-footer'>Badge(s) to be achieved-->
<!--    <div class='badges_list'>-->
<!--        <img class='badges' src='$CFG->wwwroot/theme/fop/pix/learning_path/badge_1.png'>-->
<!--        <img class='badges' src='$CFG->wwwroot/theme/fop/pix/learning_path/badge_1.png'>-->
<!--    </div>-->
<!--</div>-->
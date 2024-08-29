<?php

/**
 * Created by PhpStorm.
 * User: rangi
 * Date: 4/3/19
 * Time: 10:45 AM
 */

require_once('../../config.php');
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_pagelayout("custom");
$PAGE->set_url('/local/learning_path/paths.php', array());

$PAGE->requires->css('/local/learning_path/styles/awesomplete.css');
$PAGE->requires->js(new moodle_url('/local/learning_path/JS/awesomplete.min.js'), false);
$PAGE->requires->js(new moodle_url('/local/learning_path/js/platform.js'), false);

require_login();
echo $OUTPUT->header();
require_once $CFG->dirroot . '/local/learning_path/lib.php';
?>

<style>
    #footer{
        position: fixed;
    }
    .thumbnail .caption {
    padding: 9px;
    color: #333;
    line-height: 1.42857143;
}
#learningPath_main #learning_path_dives .paths-box {
    display: flex;
}
.col-xs-4 {
    width: 33.33333333%;
}
#learningPath_main #learning_path_dives .paths-box .thumbnail .paths-topic {
    font-size: 14px;
    color: #eb2651;
    font-weight: 500;
    margin-top: 10px;
}
#learningPath_main #learning_path_dives .paths-box .thumbnail .paths-containt {
    font-size: 12px;
    font-weight: 400;
}
#learningPath_main #learning_path_dives .paths-box .badges_div {
    display: block;
    min-height: 115px;
    min-width: 300px;
}
.thumbnail {
    display: block;
    padding: 4px;
    margin-bottom: 20px;
    line-height: 1.42857143;
    background-color: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    -webkit-transition: border 0.2s ease-in-out;
    -o-transition: border 0.2s ease-in-out;
    transition: border 0.2s ease-in-out;
}

#learningPath_main #learning_path_dives .paths-box .thumbnail .view_btn {
    width: 95%;
    background-color: #eb2651;
    color: #fff;
    font-size: 12px;
    height: 40px;
   
}


</style>

<div id="learningPath_main">

    <div class="row heading">
        <div class="col-xs-12 page-header">
            <div class="container" style="padding: 0">
                <h1 class="page-title"> <img src='<?php //echo $CFG->wwwroot . '/theme/fop/pix/learning_path/learningpath_icon.png' ?>' style="margin-right: 10px; display: inline-block"> Learning Paths</h1>
                <p class="page-description"></p>
            </div>
        </div>
    </div>

    <div class="container">
        <div id="learning_path_dives">

            <div class="row div_flex-row">
                <?php
                $paths = get_all_lpaths();
              //  var_dump($paths);
                if(isset($paths->error)){
                    echo $paths->outcome;
                }else {
                    foreach ($paths as $path) {
                        $isenrol = is_enroll_to_path($path->id);
                        echo "<div class='col-xs-4 paths-box'>
                        <div class='thumbnail'>
                         
                            <div class='caption'>
                                <h3 class='paths-topic'>$path->name</h3>
                                <p class='paths-containt'>$path->description</p>
        
                                <div class='badges_div'>";


                        if ($isenrol) {
                            echo " <p class='enrolled_badge'> <i class=\"fa fa-check-circle\" aria-hidden=\"true\"></i> Enrolled</p>  ";
                        }

                        echo " </div>   
  
           <button class='btn view_btn btn-pathview'  data-id='$path->id'>View</button>
                            </div>
                        </div>
                    </div>";
                    }
                }
                ?>
            </div>


        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
<script>
    $(document).ready(function () {
        $('.btn-pathview').click(function () {
            var apthid = $(this).data('id');
            var url = "<?php echo $CFG->wwwroot?>/local/learning_path/paths.php?id=" + apthid;
            window.location.replace(url);
        })
    })


</script>

<?php
echo $OUTPUT->footer();
?>


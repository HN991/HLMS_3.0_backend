<?php
require_once('../../config.php');
//require_once($CFG->dirroot . '/fop-lib.php');
//$PAGE->requires->css(new moodle_url("$CFG->wwwroot/local/socialwall/src/images-grid.css"));
//$PAGE->requires->js(new moodle_url("$CFG->wwwroot/local/socialwall/src/images-grid.js"), false);


// for feeds
//require_once('classes/helper.php');

// for socialwall misc..
//require_once('lib.php');


$context = context_system::instance();
$PAGE->set_context($context);

require_login();
$PAGE->set_pagelayout("custom");

$PAGE->set_title("Social Wall");
$PAGE->set_heading("Social Wall");

$PAGE->set_url($CFG->wwwroot . "/local/socialwall/index.php");

//$PAGE->requires->js('/local/reports2/report2/js/datepicker.js', false);
//$PAGE->requires->css('/local/reports2/styles/awesomplete.css');
//$PAGE->requires->js(new moodle_url('/local/reports2/report2/awesomplete.min.js'), true);

//$from = optional_param('from', strtotime("-30 day"), PARAM_TEXT);
//$to = optional_param('to', time(), PARAM_TEXT);

//require_capability('local/socialwall:modify', $context);

$mode = optional_param('mode', 0, PARAM_INT);

$node = null;
// if ($CFG->hierarchy_enable) {
//     $mynode = hierarchy_get_node_by_user($USER->id);
//     $node = optional_param('node', $mynode->id, PARAM_INT);
//     $node = hierarchy_get_node($node);
// } else {
//     $node = hierarchy_get_node_by_user();
// }

echo $OUTPUT->header();

$min_comments = 3;
//$user_img = get_user_profile_image();


// Getting socialwall slider....

//$slider_path = local_socialwall_get_slider_web();
// $tagline_count = sizeof($slider_path);
// $slider_count = sizeof($slider_path["url"]);

//*****************************************************************************************************************************

// Getting Feed posts starts....
//$feed_post=socialwall_helper::get_feeds($node->id);

//*****************************************************************************************************************************
?>
            <link href="//maxcdn.bootstrapcdn.com/bootstrap/3.3.0/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">
<script src="//maxcdn.bootstrapcdn.com/bootstrap/3.3.0/js/bootstrap.min.js"></script>
<script src="//code.jquery.com/jquery-1.11.1.min.js"></script>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link href="input_file/css/fileinput.css" media="all" rel="stylesheet" type="text/css"/>
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" crossorigin="anonymous">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="input_file/js/plugins/buffer.min.js" type="text/javascript"></script>
    <script src="input_file/js/plugins/filetype.min.js" type="text/javascript"></script>
    <script src="input_file/js/plugins/piexif.js" type="text/javascript"></script>
    <script src="input_file/js/plugins/sortable.js" type="text/javascript"></script>
    <script src="input_file/js/locales/fr.js" type="text/javascript"></script>
    <script src="input_file/js/locales/es.js" type="text/javascript"></script>


    
 <script src="<?php echo $CFG->wwwroot.'/local/socialwall/input_file/js/fileinput.js' ?>"></script> 
<script src="<?php echo $CFG->wwwroot.'/local/socialwall/input_file/js/fileinput.min.js' ?>"></script>  

<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
 <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.3.7/dist/css/bootstrap.min.css" integrity="sha384-BVYiiSIFeK1dGmJRAkycuHAHRg32OmUcww7on3RYdg4Va+PmSTsz/K68vbdEjh4u" crossorigin="anonymous"> 
<script src="<?php echo $CFG->wwwroot.'/local/socialwall/jquery.dataTables.min.js' ?>"></script>
<script src="<?php echo $CFG->wwwroot.'/local/socialwall/js/platform.js' ?>"></script>
<link href="<?php echo $CFG->wwwroot.'/local/socialwall/jquery.dataTables.min.css' ?>" rel="stylesheet">

<!-- styles starts -->

<style>
    ::placeholder {
        /* Chrome, Firefox, Opera, Safari 10.1+ */
        color: #373737 !important;
        opacity: 1;
        /* Firefox */
    }

    :-ms-input-placeholder {
        /* Internet Explorer 10-11 */
        color: #373737 !important;
    }

    ::-ms-input-placeholder {
        /* Microsoft Edge */
        color: #373737 !important;
    }

    body {
        background-color: #ECEFF1 !important;
    }

    /*
  Fade content bs-carousel with hero headers
  Code snippet by maridlcrmn (Follow me on Twitter @maridlcrmn) for Bootsnipp.com
  Image credits: unsplash.com
  */

    /********************************/
    /*       Fade Bs-carousel       */
    /********************************/
    .fade-carousel {
        position: relative;
        height: 50%;
        width: 100%;
        height: 520px;
    }

    .fade-carousel .carousel-inner .item {
        height: 520px;
    }

    .fade-carousel .carousel-indicators > li {
        margin: 0 2px;
        background-color: #fff;
        border-color: #fff;
        opacity: .7;
    }

    .fade-carousel .carousel-indicators > li.active {
        width: 10px;
        height: 10px;
        opacity: 1;
    }

    /********************************/
    /*          Hero Headers        */
    /********************************/
    .hero {
        position: absolute;
        bottom: 25px;
        left: 25px;
        color: white;
    }


    .fade-carousel .carousel-inner .item .hero {
        opacity: 0;
        -webkit-transition: 2s all ease-in-out .1s;
        -moz-transition: 2s all ease-in-out .1s;
        -ms-transition: 2s all ease-in-out .1s;
        -o-transition: 2s all ease-in-out .1s;
        transition: 2s all ease-in-out .1s;
    }

    .fade-carousel .carousel-inner .item.active .hero {
        opacity: 1;
        -webkit-transition: 2s all ease-in-out .1s;
        -moz-transition: 2s all ease-in-out .1s;
        -ms-transition: 2s all ease-in-out .1s;
        -o-transition: 2s all ease-in-out .1s;
        transition: 2s all ease-in-out .1s;
    }

    /* The hero image */
    .hero-image {
        position: relative;
        border-radius: 5px;
        background-image: linear-gradient(rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.5));
        height: 50%;
        width: 100%;
        height: 520px;
        background-position: center;
        background-repeat: no-repeat;
        background-size: cover;
    }

    .hero-text {
        position: absolute;
        bottom: 25px;
        left: 25px;
        color: white;
    }

    .hero-text h6 {
        font-weight: 700 !important;
    }

    .hero-text p {
        color: white !important;
    }

    .hero-text button:hover {
        background-color: #555;
        color: white;
    }


    /********************************/
    /*       Slides backgrounds     */
    /********************************/
    .fade-carousel .slides .slide {
        position: relative;
        border-radius: 5px;
        background-image: linear-gradient(rgba(0, 0, 0, 0), rgba(0, 0, 0, 0.5)), url("./assets/cover.png");
        height: 50%;
        width: 100%;
        height: 312px;
        background-position: center;
        background-repeat: no-repeat;
        background-size: cover;
        position: relative;
    }

    .btn-comment{
        top: 7px;
        position: relative;
    }
    /********************************/
    /*          Media Queries       */
    /********************************/
    @media screen and (min-width: 980px) {
        .hero {
            width: 980px;
        }
    }

    @media screen and (max-width: 640px) {
        .hero h1 {
            font-size: 4em;
        }
    }

    .panel {
        margin-bottom: 0px;
        border-radius: 5px;
    }

    .container {
        padding-top: 15px;
    }

    .comment-box {
        position: relative;
        width: auto;
        overflow-wrap: break-word;
        padding-left: 15px !important;
        padding-right: 40px !important;
        padding-top: 5PX !important;
        padding-bottom: 5PX !important;
        padding: 10px;
        border-radius: 6px;
        background-color: #F3F3F3;
        width: fit-content;
        width: 97%;
    }

    ::placeholder {
        color: red;
        }

    .lb-row {
        border-radius: 5px;
        margin-top: 5px;
        margin-right: auto;
        margin-left: auto;
        width: 100%;
        position: relative;
        max-height: 60px;
        padding: 10px 8px;
    }

    .lb-row:nth-child(odd) {
        background-color: #f6f8f9 !important;
        }

    .gray {
        background-color: #f6f8f9 !important;
    }

    .white {
        background-color: #fff !important;
    }

    .lb-row-mine {
        border-radius: 5px;
        color: #fff !important;
        background-color: #0055FF;
        margin-top: 5px;
        margin-right: auto;
        margin-left: auto;
        width: 100%;
        position: relative;
        max-height: 60px;
        padding: 10px 8px;
        /* min-width:400px; */
    }

    .name {
        font-weight:100;
        font-size:15px;
    }

    .lb-row-mine p {
        color: #fff !important;
    }

    .extra-badge-count {
        font-weight: 300;
        margin:auto;
        text-align: center;
        border-radius: 50%;
        height: 35px;
        width: 35px;
        background-color: #686868;
        color: #fff;
        font-size: 12px;
        padding: 6px;
        right: 10px;
        top: 0px;
        position: absolute;
    }

    .lb-name {
        white-space: nowrap;
        overflow: hidden;
        /* padding: 10px 0px; */
        text-overflow: ellipsis;
    }

    .level {
        font-size: 12px;
        font-weight:900;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .badge-div {
        display: inline-block;
        border-radius: 50%;
        height: 30px;
        width: 30px;
        background-repeat: no-repeat !important;
        background-position: center !important;
        text-align: center !important;
        vertical-align: middle;
        background-size: cover;
        margin-right: 10px;
    }

    .cert-badge-div {
        display: inline-block;
        border-radius: 50%;
        height: 70px;
        width: 70px;
        background-color:#000;
        background-repeat: no-repeat !important;
        background-position: center !important;
        text-align: center !important;
        vertical-align: middle;
        background-size: cover;
        margin-right: 10px;
    }

    .badge-container {
        padding: 5px 0px 5px 8px;
        white-space: nowrap;
        overflow: hidden;
        position: relative;
    }

    .leaderboard-dev {
        background-size: 20px 20px;
        background-repeat: no-repeat !important;
        background-position: center !important;
        text-align: center !important;
        vertical-align: middle;
        /* background-color: #ECEFF1; */
    }

    .card-img-top {
        vertical-align: middle;
        width: 100%;
        border-top-left-radius: calc(.25rem - 1px);
        border-top-right-radius: calc(.25rem - 1px);
    }

    .vcenter {
        display: inline-block;
        vertical-align: middle;
        float: none;
    }

    .post-main-text {
        /* padding-left: 15px; */
        line-height: normal;
        font-size: 15px;
        font-weight: 600;
    }

    .posted-date {
        color: #8E8E8E;
        /* padding-left: 15px; */
        padding-top: 5px;
        line-height: normal;
    }

    .border {
        border: #686868;
    }

    .posted-by {
        color: #058ed9;
        font-weight: 600;
    }

    .leader-board-number {
        font-weight: 700;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate3d(-50%, -50%, 0);
    }

    #footer {
        display: none;
    }

    .video-share-text {
        padding-top: 15px;
        padding-bottom: 5px;
        font-weight: 600;
    }

    .link-share-link {
        padding-top: 15px;
        padding-bottom: 5px;
        /* font-weight:600; */
    }

    .link-share-link a {
        color: #536162;
        /* font-weight: 700; */
    }

    .label-admin {
        background-color: #8E8E8E;
    }

    .liked {
        fill: #3498db;
    }

    .unliked {
        fill: #000;
    }

    .label {
        padding: 3px 7px;
        margin-right: 5px;
        font-size: 85%;
        font-weight: 500;
        border-radius: 3px;
    }

    .comment-circle {
        width: 65px;
        height: 65px;
        border-radius: 50%;
        background: #ECEFF1;
        margin: auto;
    }

    .comment-box-container {
        padding-left: 0px;
        text-align: left;
        width: 82%;
    }

    .comment-row {
        margin-top: 10px;
        margin-bottom: 10px;
    }

    /* -----
    SVG Icons - svgicons.sparkk.fr
    ----- */

    .svg-icon {
        width: 1.3em;
        height: 1.3em;
        vertical-align: middle;
    }

    .send-btn {
        transform: rotate(45deg);
    }

    .comment-option {
        transform: rotate(90deg);
    }

    .svg-icon path,
    .svg-icon polygon,
    .svg-icon rect {
        fill: #949494;
    }

    .svg-icon circle {
        stroke: #4691f6;
        stroke-width: 1;
    }

    .post-head-text-container {
        padding-left: 0px;
    }

    .btn-clear {
        background-color: transparent;
        border: none;
        padding: 0px;
    }

    .float-right{
        float:right;
    }

    .btn {
        padding: 0px;
    }

    .comment-btn {
        position: absolute;
        top: 12px;
        right: 22px;
        transform: translate3d(100%, -19%, 0);
    }

    .btn-comment-delete {
        width: 90px !important;
    }

    .best-three{
        /* padding-top:10px; */
        background-image: url('./assets/leaderbaord_bg.png') !important;
        /* background-repeat: no-repeat !important; */
        background-position: center !important;
        height:auto;
    }

    .leaders-row{
        width:100%;
        height:auto;
        margin:0px;
        margin-bottom:50px;

    }
    .node_name{
            padding:12px 10px;
            font-weight:600;
        }

    .node_div{
        padding:15px 10px 20px   
    }

    @media (min-width: 768px) {
        .panel{
            padding: 5px;
        }

        .comment-box {
        margin-left:8px;
        width: 97%;
        }
        .post-main-text {
            padding-left: 12px;
            line-height: normal;
            font-weight: 600;
        }

        .posted-date {
            padding-left: 12px;
            padding-top: 5px;
            line-height: normal;
        }

        .cert-badge-div {
            display: inline-block;
            border-radius: 50%;
            height: 55px;
            width: 55px;
            background-repeat: no-repeat !important;
            background-position: center !important;
            text-align: center !important;
            vertical-align: middle;
            background-size: cover;
            margin-right: 10px;
        }
        .leaders-row {
            /*  */
        }

        .caret {
            vertical-align: middle;
        }
    }


    @media (min-width: 1024px) {
        .post-main-text {
            /* padding-left: 20px; */
            line-height: normal;
            font-weight: 600;
        }

        .posted-date {
            /* padding-left: 21px; */
            padding-top: 5px;
            line-height: normal;
        }
    }

    @media (min-width: 1440px) {
        .post-main-text {
            /* padding-left: 20px; */
            line-height: normal;
            font-weight: 600;
        }

        .posted-date {
            /* padding-left: 21px; */
            padding-top: 5px;
            line-height: normal;
        }
    }

    #leaderboard #first3 .possdiv {
        background-color: aquamarine;
        text-align: center;
        width: 25px;
    }
    #leaderboard #first3 .imgdiv{
        width: 50px;
        display: inline-block;
     }
    #leaderboard #first3 .imgdiv img {
        width: 50px;
        height: auto;
    }
</style>

<div class="container-fluid">
    <div class="container">

        <!-- Carousel  Sarts **************************-->
        <div class="carousel fade-carousel slide" data-ride="carousel" data-interval="6000" id="bs-carousel">
            <!-- Indicators -->
            <ol class="carousel-indicators">
                <?php
                for ($i = 0; $i < $slider_count; $i++) { ?>

                    <li data-target="#bs-carousel" data-slide-to="<?php echo $i ?>"
                        class="<?php echo ($i == 0) ? 'active' : 'inactive'; ?>"></li>

                    <?php
                }
                ?>
            </ol>

            <!-- Wrapper for slides -->
            <div class="carousel-inner">
                <?php
                for ($i = 0; $i < $slider_count; $i++) { ?>
                    <div class="item slides <?php echo ($i == 0) ? 'active' : 'inactive'; ?>">
                        <div class="hero-image"
                             style="background-image: url('<?php echo($slider_path["url"][$i]); ?>');">
                            <div class="hero-text">
                                <h6 style="font-size:17px"><?php echo($slider_path['tagline1']) ?></h6>
                                <p style="margin:0px"><?php echo($slider_path['tagline2']) ?></p>
                            </div>
                        </div>
                    </div>

                    <?php
                }
                ?>
            </div>
        </div>
        <!-- Carousel  Ends **************************-->

        <div class="row" style="display:block">
            <!-- Left Column  Sarts **************************-->
            <div class="col-sm-7 col-xs-12" style="padding-right:5px; height: 100vh; margin:10px 0px;" >
                <div id="postList"></div>
            </div>
            <!-- Left Column Ends **************************-->

        <div class="col-sm-5 col-xs-12" style="padding-left:16px; height: 100%; margin-top:10px; background-color: none;">
                <!-- Leaderboard Starts-->
                  <div class="panel best-three" style="margin-top:10px;">
                  <!-- <div class=""> -->
                    <div style="margin:15px 10px; font-size:14px; font-weight:700 !important;">
                      Leaderboard
                    </div>
                    <div id="leader_new" class="row leaders-row"></div>
                  <!-- <div class="panel" style="margin-top:0px;">
                    <div class="panel" style="margin-top:10px;">
                        <div id="other" class="other"></div>
                    </div>
                  </div> -->
              </div>
        </div>

    </div>
</div>


<!-- ********* -->
<script>
    //var nodeid =<?php //echo $node->id;?>;
    var nodeid ="";
    var userid = <?php echo $USER->id;?>;
    var userimage = "<?php echo $user_img; ?>";
    var username = "<?php echo $USER->firstname ." ". $USER->lastname ; ?>";
   var more =true;
   var wait=false;
    window.onscroll = function(ev) {
        if(more == true){
            if ((window.innerHeight + window.scrollY) >= document.body.offsetHeight) {
                seemore()
            }
        }
        
    };

    var  start =0;
    var  end =5;
    $('document').ready(function () {
        getPost();
        getLeaderBoard();
    })
    function seemore() {
        start = end;
        end = start+5;
        getPost();
    }

    function getPost() {
        var data = {}
        data.nodeid = nodeid;
        data.start = start;
        data.end = end;
         console.log("getpost");
        if(!wait){
            wait =true
            callfop("/local/socialwall/ajax.php", "getpost", data, function (rep) {
                console.log("==============rep==================");
                console.log(rep);
                wait =false;
                if (!rep.error) {

                    // console.log(rep);
                    if(rep.outcome.length >0){
                        for (var i = 0; i < rep.outcome.length; i++) {
                            var post = rep.outcome[i];
                            // console.log(post);
                            var posthtml = "";
                            if (post.verb == "post") {
                                var type = post["activities"][0]["type"]
                                if (type == 'youtube') {
                                    posthtml = video_post(post)
                                    $("#postList").append(posthtml);
                                }
                                if (type == 'link') {
                                    posthtml = link_post(post)
                                    $("#postList").append(posthtml);
                                    set_feedimages(post['activities'][0]['object'],post["images"]);
                                }

                                if(type=='course'){
                                    posthtml= course_post(post);
                                    $("#postList").append(posthtml);
                                }

                                if(type=='attachment'){
                                    posthtml= attachment_post(post);
                                    $("#postList").append(posthtml);
                                    set_feedimages(post['activities'][0]['object'],post["images"]);
                                }

                            } else if (post.verb == "course_assigned") {
                                posthtml = course_assigned_post(post);
                                $("#postList").append(posthtml);
                            } else if (post.verb == "badge_awarded") {
                                posthtml = badge_awarded_post(post);
                                $("#postList").append(posthtml);
                            } else if (post.verb == "certificate_awarded") {
                                posthtml = certificate_awarded_post(post);
                                $("#postList").append(posthtml);
                            }
                        }
                    }else{
                        more =false;
                        end = start;
                        start = end-5;
                    }

                } else {
                    end = start;
                    start = end-5;
                   // swal("something went wrong try again later");
                }
            })
        }else{
            end = start;
            start = end-5;
        }

    }

    function video_post(feed_post) {

        var posted_date =feed_post["activities"][0]["time"]
        var feeder_img_path = feed_post['actor_image'][0]["image"];
        var posthtm ="";
        var text =`<text class='posted-by'>${feed_post['activities'][0]['_by']['name']}</text>`;

        posthtml = `
            <div class='panel' style='margin-top:10px' id="post-${feed_post['activities'][0]['object']}">
                <div class='panel-body'>
                   ${post_header(feed_post,text)}
                <div class='embed-responsive embed-responsive-16by9' style='margin-top:15px;'>
                    <iframe class='embed-responsive-item' src='${feed_post['activities'][0]['link']}' allowfullscreen></iframe>
                </div>
                <div style='padding-top:10px;'>
                    <h4 style='font-weight:600'>${feed_post['activities'][0]['title'] ? feed_post['activities'][0]['title']:""}</h4>
                </div>
                ${setcomment_likes_bar(feed_post)}
                ${post_comments(feed_post)}
            </div>
        </div>`
        return posthtml
    }

    function link_post(feed_post) {

        var posted_date =feed_post["activities"][0]["time"]
        var posthtm ="";
        var text =`<text class='posted-by'>${feed_post['activities'][0]['_by']['name']}</text>`;

        posthtml = `
        <div class='panel' style='margin-top:10px' id="post-${feed_post['activities'][0]['object']}">
            <div class='panel-body'>
                ${post_header(feed_post,text)}
                <div class='' id="postgallery${feed_post['activities'][0]['object']}" style='margin-top:15px;>
                </div>
                
                <div style='padding-top:5px;'>
                    
                </div>
                <div style='padding-top:5px;'>
                <a style="overflow-wrap: anywhere;" target="blank" href= "${feed_post['activities'][0]['link']}"> ${feed_post['activities'][0]['link']}</a>
                <br>
                <h4 style='font-weight:600'>${feed_post['activities'][0]['title'] ? feed_post['activities'][0]['title']:""}</h4>
                </div>
            ${setcomment_likes_bar(feed_post)}
            ${post_comments(feed_post)}
            </div>
        </div>
        <br>
`;
        set_feedimages(feed_post['activities'][0]['object'],feed_post["images"]);
        return posthtml
    }
    
    function course_post(feed_post) {
        var posted_date =feed_post["activities"][0]["time"];
        var course_path = "<?php echo $CFG->wwwroot . '/course/view.php?id=';?>" +feed_post["activities"][0]["link"];
        var posthtm ="";
        var text =`<text class='posted-by'>${feed_post['activities'][0]['_by']['name']}</text> has shared a course`;
        posthtml = `
        <div class='panel' style='margin-top:10px' id="post-${feed_post['activities'][0]['object']}">
            <div class='panel-body'>
                ${post_header(feed_post,text)}
                
                <a href='${course_path}' target='blank'>
                    <div class="embed-responsive embed-responsive-16by9" id='postgallery${feed_post['activities'][0]['object']}'
                                style="margin-top:10px ;width: 100%; background-image: url('${feed_post["images"][0]["image"]}') !important;
                                        background-repeat: no-repeat !important;
                                        background-position: center !important;
                                        background-color: #1c1e21;
                                        border:5px solid #1c1e21;
                                        text-align: center !important;
                                        vertical-align: middle;
                                        background-size: contain;">
                    </div>
                </a>
                <div style='padding-top:10px;'>
                        <h5 style='font-weight:600'>${feed_post['activities'][0]['course']}</h5>
                </div>
                <div style='padding-top:0px;'>
                        <h4 style='font-weight:600'>${feed_post['activities'][0]['title']}</h4>
                </div>
            ${setcomment_likes_bar(feed_post)}
            ${post_comments(feed_post)}
            </div>
        </div>`;
        return posthtml;
    }
    
    function attachment_post(feed_post) {

        // console.log(feed_post["activities"][0]);
        var images_count = feed_post["images"].length
        var posthtml ="";
        var text =`<text class='posted-by'>${feed_post['activities'][0]['_by']['name']}</text>`;
        var posted_date =feed_post["activities"][0]["time"];
        posthtml =`
            <div class='panel' style='margin-top:10px' id="post-${feed_post['activities'][0]['object']}">
                <div class='panel-body'>
                    ${post_header(feed_post,text)}
                    <div id='postgallery${feed_post['activities'][0]['object']}'></div>

                    <div style='padding-top:10px;'>
                        <h4 style='font-weight:600'>${feed_post['activities'][0]['title']}</h4>
                    </div>

                ${setcomment_likes_bar(feed_post)}
                ${post_comments(feed_post)}
                </div>
            </div>`;
     return posthtml;
    }

    function course_assigned_post(feed_post) {

        var image_path = (feed_post['images'][0]["image"]);
        var feeder_img = feed_post['actor_image'][0]["image"];
        var posted_date = feed_post["created_at"]// feeder_img[0]['image'];
        var text =`<text class='posted-by'>${feed_post['activities'][0]['_to']['name']}</text> has been assigned to a new course`;

        //---------------------------------------------------------------
        var posthtml = `
            <div class='panel' style='margin-top:10px' id="post-${feed_post['activities'][0]['object']}">
                <div class='panel-body'>
                    ${post_header(feed_post,text)}
                    <a href='#' data-toggle='modal' data-target='#1'>
                        <div class='embed-responsive embed-responsive-16by9' style='margin-top:10px ;width: 100%; background-image: url("${image_path}") !important; background-repeat: no-repeat !important;background-position: center !important;text-align: center !important;vertical-align: middle;background-size: cover;'>
                        </div>
                    </a>
                    <div class='modal fade' id='1' tabindex='-1' role='dialog'>
                        <div class='modal-dialog modal-lg' role='document'>
                            <div class='modal-content'>
                                <button type='button' class='close' data-dismiss='modal' aria-label='Close'><span aria-hidden='true'>×</span></button>
                                <div class='modal-body'>
                                    <img style='width:100%' src="${image_path}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style='padding-top:10px;'>
                        <h4 style='font-weight:600'>${feed_post['activities'][0]['course']}</h4>
                    </div>
                    <div style='line-height: normal;'>
                        Course deadline: ${feed_post['activities'][0]['deadline']}
                    </div>
                </div>
            </div>`;
        return posthtml
    }

    function badge_awarded_post(feed_post) {

        var image_path = (feed_post['images'][0]["image"]);
        var images_count = feed_post["images"].length;
        var posthtml ="";
        var text =`<text class="posted-by">${feed_post["activities"][0]["_to"]["name"]}</text> has earned, ${feed_post["activities"][0]["badge"]["name"]} badge`;
        var posted_date =feed_post["activities"][0]["time"];
        posthtml =`
           <div class="panel" style="margin-top:10px" id="post-${feed_post['activities'][0]['object']}">
                <div class="panel-body">
                    ${post_header(feed_post,text)}
                    <div class="" style="height: 100px; border: 1px solid #cfd8dc; margin: 15px;">
                        <div class="row" style="height: fit-content; margin:auto;">
                            <div style="height: 100%; width:100%; display: inline-block;">
                                <img src="${image_path}" style="background: #eceff1 0% 0% no-repeat padding-box; padding: 10px; object-fit: cover; width: 100px; height: 100%;"
                            </div>
                            <div style="height: 100%; margin: 10px; display: inline-block; width: calc(100% - 135px);">
                                <p style="font-size: 16px; font-weight: 700; color: black;">
                                    ${feed_post["activities"][0]["badge"]["name"]}
                                </p>
                                <p style="font-size: 12px; font-weight: 300; color: black;">
                                    ${feed_post["activities"][0]["badge"]["description"]}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>`;
        return posthtml;
    }

    function certificate_awarded_post(feed_post) {

        var image_path = (feed_post['images'][0]["image"]);
        var images_count = feed_post["images"].length
        var posthtml ="";
        var text =`<text class="posted-by">${feed_post["activities"][0]["_to"]["name"]}</text> has achieved "${feed_post["activities"][0]["quiz"]}" Certificate`;
        var posted_date =feed_post["activities"][0]["time"];
        posthtml =`
           <div class="panel" style="margin-top:10px" id="post-${feed_post['activities'][0]['object']}">
                <div class="panel-body">
                    ${post_header(feed_post,text)}
                    <a href="#" data-toggle="modal" data-target="#2">
                        <div class="embed-responsive embed-responsive-16by9"
                             style="margin-top:10px ;width: 100%; background-image: url('${image_path}') !important;
                                     background-repeat: no-repeat !important;
                                     background-position: center !important;
                                     background-color: #1c1e21;
                                     border:5px solid #1c1e21;
                                     text-align: center !important;
                                     vertical-align: middle;
                                     background-size: contain;">
                        </div>
                    </a>
                    <div class="modal fade" id="2" tabindex="-1" role="dialog">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">×</span></button>
                                <div class="modal-body">
                                    <img style="width:100%" src="${image_path}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="padding-top:10px;">
                        <h4 style="font-weight:600">${feed_post["activities"][0]["quiz"]}</h4>
                    </div>
                    <div style="line-height: normal;">
                        Certificate of Completion
                    </div>
                </div>
            </div>`;
        return posthtml;
    }

    function post_header(feed_post,text) {
        var posthtml ="";
        //var posted_date =feed_post["activities"][0]["time"];
        var posted_datex =feed_post["activities"][0]["time"];
        var posted_date = new Date(new Date(posted_datex).getTime() + (5*60+30)*60000);
        
        // console.log(feed_post["actor_image"][0]["image"]);
        posted_time = new Date(posted_date).toLocaleTimeString();
        posted_date = new Date(posted_date).toDateString().split(' ').slice(1).join(' ');
        let url = feed_post["actor_image"][0]["image"];
        posthtml =`<div class='row'>
                    <div class='col-xs-3 col-sm-3 col-md-2'style='padding-left:15px; padding-right:0px;'>
                        <div style="width: 75px; height: 75px; border-radius: 50%; background: #ECEFF1; background-repeat: no-repeat; background-size: contain;background-image: url('${url}');">
                        </div>
                    </div>
                    <div class='col-xs-9 col-sm-9 post-head-text-container'style='height: 75px; line-height: 75px; padding-top:15px; text-align: left;'>
                        <div class='row post-main-text' style=''>
                            ${text}
                        </div>
                        <div class='row posted-date'>
                            <span class='label label-admin'>Admin</span> ${posted_date} @ ${posted_time}
                        </div>
                    </div>
                </div>
                `;
        return posthtml;
    }

    function set_feedimages(id,imgesArray){
            var images =[];
            for (var i =0;i<imgesArray.length ; i++) {
                images.push(imgesArray[i]['image'])
            }
            // console.log(images)
            $('#postgallery'+id).imagesGrid({
                images: images
            });
    }

    function setcomment_likes_bar(feed_post) {
        var posthtml ="";
        if(feed_post["verb"]=="post"){
            var postid = feed_post['activities'][0]['object'];
            var isliked = feed_post['islike'];
            var likes = feed_post['likes'];
            var commentsCount = feed_post['comments_count'];
            var comments = feed_post['comments'];
            posthtml=`
            <div class="row">
                <div class="vcenter" style="padding-left:15px;">
                    <div style="height:4em;  padding:10px 0px; text-align:center;">
                        <button class="btn-clear" id="btn_like${postid}"
                                onclick="post_like(${postid})">
                            <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px"
                                 width="25" height="25"
                                 viewBox="0 0 172 172"
                                 style=" fill:#000000;">
                                <g fill="none" fill-rule="nonzero" stroke="none" stroke-width="1"
                                   stroke-linecap="butt" stroke-linejoin="miter"
                                   stroke-miterlimit="10"
                                   stroke-dasharray="" stroke-dashoffset="0" font-family="none"
                                   font-weight="none" font-size="13px" text-anchor="none"
                                   style="mix-blend-mode: normal">
                                    <path d="M0,172v-172h172v172z" fill="none"></path>
                                    <g id="like-icon${postid}"
                                       class="${isliked == true ? 'liked' : 'unliked'}">
                                        <path d="M79.12,10.32c-1.89469,0 -3.44,1.54531 -3.44,3.44v26.66l-13.76,35.26v72.24c1.42438,4.00438 5.83188,6.88 10.32,6.88h65.36c7.59219,0 13.76,-6.16781 13.76,-13.76c0,-2.83531 -0.90031,-5.44219 -2.365,-7.6325c5.36156,-1.88125 9.245,-7.01437 9.245,-13.0075c0,-3.37281 -1.20937,-6.42312 -3.225,-8.815c3.99094,-2.40531 6.665,-6.82625 6.665,-11.825c0,-3.37281 -1.20937,-6.42312 -3.225,-8.815c3.99094,-2.40531 6.665,-6.82625 6.665,-11.825c0,-7.59219 -6.16781,-13.76 -13.76,-13.76h-50.31c2.09625,-6.63812 5.59,-18.51687 5.59,-24.08c0,-12.95375 -9.48687,-30.96 -18.8125,-30.96zM10.32,65.36c-0.98094,0 -1.92156,0.44344 -2.58,1.1825c-0.65844,0.73906 -0.98094,1.70656 -0.86,2.6875l10.32,82.56c0.215,1.72 1.70656,3.01 3.44,3.01h30.96c1.89469,0 3.44,-1.53187 3.44,-3.44v-82.56c0,-1.89469 -1.54531,-3.44 -3.44,-3.44zM39.56,130.72c2.84875,0 5.16,2.31125 5.16,5.16c0,2.84875 -2.31125,5.16 -5.16,5.16c-2.84875,0 -5.16,-2.31125 -5.16,-5.16c0,-2.84875 2.31125,-5.16 5.16,-5.16z">
                                        </path>
                                    </g>
                                </g>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="vcenter" style="padding-left:0px;">
                    <div style="height:3em; padding:10px 0px; text-align:left;">
                        <text style="vertical-align:middle;"
                              id="like_count${postid}">${likes}</text>
                    </div>
                </div>

                <div class="vcenter" style="padding-right:0px; padding-left:15px;">
                    <svg xmlns="http://www.w3.org/2000/svg" x="0px" y="0px"
                         width="25" height="25"
                         viewBox="0 0 172 172"
                         style=" fill:#000000;">
                        <g fill="none" fill-rule="nonzero"
                           stroke="none" stroke-width="1" stroke-linecap="butt"
                           stroke-linejoin="miter" stroke-miterlimit="10" stroke-dasharray=""
                           stroke-dashoffset="0" font-family="none" font-weight="none"
                           font-size="13px" text-anchor="none" style="mix-blend-mode: normal">
                            <path d="M0,172v-172h172v172z" fill="none">
                            </path>
                            <g fill="#000">
                                <path d="M139.75,21.5h-107.5c-5.93758,0 -10.75,4.81242 -10.75,10.75v118.25l30.659,-28.66667h87.591c5.934,0 10.75,-4.816 10.75,-10.75v-78.83333c0,-5.93758 -4.816,-10.75 -10.75,-10.75z">
                                </path>
                            </g>
                        </g>
                    </svg>
                </div>
                <div class="vcenter" style="padding-left:0px;">
                    <div style="height:3em; padding:10px 0px; text-align:left;">
                        <text style="vertical-align:middle;"
                              id="comment_count${postid}">${commentsCount}</text>
                    </div>
                </div>
                ${commentsCount > 1 ? '<div class="vcenter" style="padding-left:15px;"> <div style="height:3em; padding:10px 0px; text-align:left;"> <button onclick="showmorecomments('+postid+')" id="c-btn'+postid+'"  class="btn-clear" style="color:#058ed9; font-weight:600;">View all comments</button> </div> </div>' : ''}</div>
            </div>
            `;
        }
        return posthtml;
    }

    function post_comments(feed_post) {
        // console.log("comments");
        var posthtml = "";
        if(feed_post["verb"]=="post") {
            var postid = feed_post['activities'][0]['object'];
            var isliked = feed_post['islike'];
            var likes = feed_post['likes'];
            var commentsCount = feed_post['comments_count'];
            var comments = feed_post['comments'];
            // console.log(feed_post)
            posthtml = `
             <div class="row">
                <div class="col-sm-2 vcenter" style="padding-right:0px">
                    <div style="width: 65px; min-height: 65px; padding-right: 0px; margin:auto; border-radius: 50%; background: #ECEFF1; font-weight:500;background-repeat: no-repeat !important;
                            background-size: contain; background-image: url('<?php echo $user_img; ?>') !important;">
                    </div>
                </div>
                <div class="col-sm-9 vcenter"
                     style="min-height: 75px; line-height: 75px; padding-top:15px; text-align: left; padding-left: 0px; width:80%">
                    <div style="padding-left:5px; line-height: normal; font-size:19px; font-weight:500">
                        <input id="post-comment-input-${postid}"
                               style="display:inline; width:92%; border:0px; overflow-wrap: break-word;"
                               type="text" class="form-control"
                               aria-describedby="comment" placeholder="Add comment">
                        <button onclick="send_comment(${postid})" class="btn-clear float-right btn-comment">
                            <svg class="svg-icon send-btn" viewBox="0 0 20 20">
                                <path d="M17.218,2.268L2.477,8.388C2.13,8.535,2.164,9.05,2.542,9.134L9.33,10.67l1.535,6.787c0.083,0.377,0.602,0.415,0.745,0.065l6.123-14.74C17.866,2.46,17.539,2.134,17.218,2.268 M3.92,8.641l11.772-4.89L9.535,9.909L3.92,8.641z M11.358,16.078l-1.268-5.613l6.157-6.157L11.358,16.078z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            <div id="comments${postid}">
            </div>
            `;
            // console.log(comments.length)
            if(comments.length >0){
                posthtml = posthtml+ commentview(comments[0],postid,false);
            }
            if(comments.length >1){
                for (var i = 1; i < comments.length; i++) {

                    posthtml = posthtml+ commentview(comments[i],postid,true);
                }
            }

        }
        return posthtml;
    }

    function commentview(comment,postid,showmore) {
        // console.log(comment)
        if(showmore){
            posthtml =`<div id="comment-${comment["id"]}" class="row comment-row showmore${postid}" style="display: none">`;
        }else{
            posthtml =`<div id="comment-${comment["id"]}" class="row comment-row" >`;
        }

        posthtml =posthtml +`
                    <div class="col-sm-2 vcenter" style="padding-right:0px;">
                        <div class="comment-circle"
                             style="background-image: url('${comment["avatar"]}') !important;
                                     background-repeat: no-repeat !important;
                                     background-size: contain;">
                        </div>
                    </div>
                    <div class="col-sm-9 vcenter comment-box-container">
                        <div class="comment-box">`;

        if(comment["created_by"] == userid){
            posthtml =posthtml +`
                            <button type="button" class="btn btn-clean comment-btn dropdown-toggle" type="button" id="dropdownMenu${comment["id"]}" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Left Align">
                                  <svg class="svg-icon comment-option" viewBox="0 0 20 20">
                                    <path stroke="gray" fill="gray" fill-opacity="1" stroke-opacity="1" d="M3.936,7.979c-1.116,0-2.021,0.905-2.021,2.021s0.905,2.021,2.021,2.021S5.957,11.116,5.957,10
                                      S5.052,7.979,3.936,7.979z M3.936,11.011c-0.558,0-1.011-0.452-1.011-1.011s0.453-1.011,1.011-1.011S4.946,9.441,4.946,10
                                      S4.494,11.011,3.936,11.011z M16.064,7.979c-1.116,0-2.021,0.905-2.021,2.021s0.905,2.021,2.021,2.021s2.021-0.905,2.021-2.021
                                      S17.181,7.979,16.064,7.979z M16.064,11.011c-0.559,0-1.011-0.452-1.011-1.011s0.452-1.011,1.011-1.011S17.075,9.441,17.075,10
                                      S16.623,11.011,16.064,11.011z M10,7.979c-1.116,0-2.021,0.905-2.021,2.021S8.884,12.021,10,12.021s2.021-0.905,2.021-2.021
                                      S11.116,7.979,10,7.979z M10,11.011c-0.558,0-1.011-0.452-1.011-1.011S9.442,8.989,10,8.989S11.011,9.441,11.011,10
                                      S10.558,11.011,10,11.011z"></path>
                                  </svg>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-right comment-btn btn-comment-delete" style="padding:7px" aria-labelledby="dropdownMenu${comment["id"]}">
                                <li>
                                    <button type="button" onclick="delete_comment(${comment["id"]},${postid})" id="deleteComment${comment["id"]}" class="btn" style="background-color:white;">
                                        <svg class="svg-icon" style="display:inline;" viewBox="0 0 20 20">
                                            <path stroke="gray" fill="gray" fill-opacity="1" stroke-opacity="1"  d="M17.114,3.923h-4.589V2.427c0-0.252-0.207-0.459-0.46-0.459H7.935c-0.252,0-0.459,0.207-0.459,0.459v1.496h-4.59c-0.252,0-0.459,0.205-0.459,0.459c0,0.252,0.207,0.459,0.459,0.459h1.51v12.732c0,0.252,0.207,0.459,0.459,0.459h10.29c0.254,0,0.459-0.207,0.459-0.459V4.841h1.511c0.252,0,0.459-0.207,0.459-0.459C17.573,4.127,17.366,3.923,17.114,3.923M8.394,2.886h3.214v0.918H8.394V2.886z M14.686,17.114H5.314V4.841h9.372V17.114z M12.525,7.306v7.344c0,0.252-0.207,0.459-0.46,0.459s-0.458-0.207-0.458-0.459V7.306c0-0.254,0.205-0.459,0.458-0.459S12.525,7.051,12.525,7.306M8.394,7.306v7.344c0,0.252-0.207,0.459-0.459,0.459s-0.459-0.207-0.459-0.459V7.306c0-0.254,0.207-0.459,0.459-0.459S8.394,7.051,8.394,7.306"></path>
                                        </svg>
                                        <p class="btn-clean" style="display:inline; font-weight:600">Delete</p>
                                    </button>
                                </li>
                            </ul>`;
        }


        posthtml =posthtml +`<div class="row"
                                 style="padding:10px; font-size:14px; color:#373737; line-height: normal;  font-weight:400;">
                                ${comment["name"]}
                            </div>
                            <div class="row"
                                 style="font-weight:700; padding:10px; padding-top:0px; line-height: normal; color:#373737">
                                ${comment["comment"]}
                            </div>
                        </div>
                    </div>
                </div>`;
        return posthtml;
    }

    function post_like(p_id) {

        var data = {};
        data.post_id = p_id;

        var element = document.getElementById("like-icon" + p_id);
        var liked = element.classList.contains("liked");
        var current_like_count = parseInt(document.getElementById("like_count" + p_id).innerHTML);

        if (liked == true) {
            callfop("/local/socialwall/ajax.php", "unlikepost", data, function (rep) {
                // console.log(rep);
                if (!rep.error) {
                    var new_like_count = current_like_count - 1;
                    var element = document.getElementById("like-icon" + p_id);
                    element.classList.remove("liked");
                    element.classList.add("unliked");
                    document.getElementById("like_count" + p_id).innerHTML = new_like_count

                } else {
                    swal("something went wrong try again later");
                }
            })

        } else {
            callfop("/local/socialwall/ajax.php", "likepost", data, function (rep) {
                // console.log(rep);
                if (!rep.error) {
                    var new_like_count = current_like_count + 1;
                    var element = document.getElementById("like-icon" + p_id);
                    element.classList.remove("unliked");
                    element.classList.add("liked");
                    document.getElementById("like_count" + p_id).innerHTML = new_like_count
                } else {
                    swal("something went wrong try again later");
                }
            })
        }

    }

    function send_comment(p_id) {
        // alert(p_id);
        var data = {};
        data.post_id = p_id;
        data.comment = document.getElementById("post-comment-input-" + p_id).value;
        var current_comment_count = parseInt(document.getElementById("comment_count" + p_id).innerHTML);
        // alert(current_comment_count);

        callfop("/local/socialwall/ajax.php", "createcomment", data, function (rep) {
            // console.log(rep.outcome.comment);
            if (!rep.error) {
                var comment=rep.outcome
                 comment["avatar"]= userimage;
                 comment["name"]= username;
                var new_comment = commentview(rep.outcome,p_id,false)

                $("#comments" + p_id).append(new_comment);

                var new_comment_count = current_comment_count + 1;
                document.getElementById("comment_count" + p_id).innerHTML = new_comment_count;
            } else {
                swal("something went wrong try again later");
            }
            document.getElementById("post-comment-input-" + p_id).value = "";
        })
    }

    function delete_comment(commentid,p_id) {
        var data = {};
        data.comment = commentid;
        // console.log(data);

        var current_comment_count = parseInt(document.getElementById("comment_count" + p_id).innerHTML);
        // console.log(current_comment_count);
        callfop("/local/socialwall/ajax.php", "deletemycomment", data, function (rep) {
            // console.log(rep);
            if (!rep.error) {
                $("#comment-" + commentid).html("");
                document.getElementById("comment_count" + p_id).innerHTML = current_comment_count-1;
            } else {
                swal("something went wrong try again later");
            }
        })
    }

    function showmorecomments(postid) {
        current_action = document.querySelector("#c-btn"+postid).innerHTML;

        if (current_action == 'View all comments') {

            $(".showmore"+postid).css('display',"block");
            document.querySelector("#c-btn"+postid).innerHTML = "Show less";

        }else if(current_action == 'Show less'){

            $(".showmore"+postid).css('display',"none");
            document.querySelector("#c-btn"+postid).innerHTML = "View all comments";

        }
        
    }

    function getLeaderBoard(){
        var data={}
        callfop("/local/socialwall/ajax.php", "getleaderboard", data, function (rep) {
           if(!rep.error){

           // leaderboard =rep.outcome;
            var label;
            var divOpn = '<div class="col-md-12 node_div">';
            var divCls = '</div>';

            
                for(var j=0;j<rep.outcome.length;j++){
                    var html1 ='';
                    var html2 ='';
                    var html3 ='';
                    
                    if(j==0){
                        label = rep.outcome[j]['label'];
                    }
                    if(label == rep.outcome[j]['label']){
                            html1 ='<div id="first">'+
                                    '<div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-1" style="background-image: url('+rep.outcome[j]['avatar']+') !important;background-repeat: no-repeat !important;background-position: center !important;text-align: center !important;vertical-align: middle;background-size: cover;height:60px;border-radius:10px">'+
                                        '<div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FFFF00, #FF9100); border-radius:12px; top: 80%; margin: 0 auto; height:35px; width:35px; position: relative;">'+
                                            '<div class="leader-board-number" data-toggle="tooltip" data-placement="bottom" title="'+rep.outcome[j]['name']+'">1</div>'+
                                        '</div>'+
                                    '</div>'+
                                '</div>';

                        if(rep.outcome.length > j+1 && label == rep.outcome[j+1]['label']){

                            html2 = '<div id="second">'+
                                    '<div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-2"  style="background-image: url('+rep.outcome[j+1]['avatar']+') !important; background-repeat: no-repeat !important; background-position: center !important;text-align: center !important;vertical-align: middle;background-size: cover;height:60px;border-radius:10px;margin-left: 8.33333333%;">'+
                                        '<div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FFFFFF, #CFD8DC); border-radius:12px; top: 80%; margin: 0 auto; height:35px; width:35px; position: relative;">'+
                                            '<div class="leader-board-number" data-toggle="tooltip" data-placement="bottom" title='+rep.outcome[j+1]['name']+'>2</div>'+
                                        '</div>'+
                                    '</div>'+
                                '</div>';

                            j=j+1;

                        if(rep.outcome.length > j+1 && label == rep.outcome[j+1]['label']){

                            html3 ='<div id="third">'+
                                        '<div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-2"  style="background-image: url('+rep.outcome[j+1]['avatar']+') !important;background-repeat: no-repeat !important;background-position: center !important;text-align: center !important;vertical-align: middle;background-size: cover;height:60px;border-radius:10px;margin-left: 8.33333333%;">'+
                                            '<div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FFFFFF, #CFD8DC); border-radius:12px; top: 80%; margin: 0 auto; height:35px; width:35px; position: relative;">'+
                                                '<div class="leader-board-number" data-toggle="tooltip" data-placement="bottom" title='+rep.outcome[j+1]['name']+'>3</div>'+
                                            '</div>'+
                                        '</div>'+
                                    '<div>'; 

                                j=j+1;
                            }
                        }
                       
                    
                    }else{

                        label = rep.outcome[j]['label'];

                        if(label == rep.outcome[j]['label']){
                            html1 ='<div id="first">'+
                                    '<div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-1" style="background-image: url('+rep.outcome[j]['avatar']+') !important;background-repeat: no-repeat !important;background-position: center !important;text-align: center !important;vertical-align: middle;background-size: cover;height:60px;border-radius:10px">'+
                                        '<div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FFFF00, #FF9100); border-radius:12px; top: 80%; margin: 0 auto; height:35px; width:35px; position: relative;">'+
                                            '<div class="leader-board-number" data-toggle="tooltip" data-placement="bottom" title='+rep.outcome[j]['name']+'>1</div>'+
                                        '</div>'+
                                    '</div>'+
                                '</div>';

                        
                            if(rep.outcome.length > j+1 && label == rep.outcome[j+1]['label']){

                                html2 = '<div id="second">'+
                                        '<div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-2" style="background-image: url('+rep.outcome[j+1]['avatar']+') !important; background-repeat: no-repeat !important; background-position: center !important;text-align: center !important;vertical-align: middle;background-size: cover;height:60px;border-radius:10px;margin-left: 8.33333333%;">'+
                                            '<div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FFFFFF, #CFD8DC); border-radius:12px; top: 80%; margin: 0 auto; height:35px; width:35px; position: relative;">'+
                                                '<div class="leader-board-number" data-toggle="tooltip" data-placement="bottom" title='+rep.outcome[j+1]['name']+'>2</div>'+
                                            '</div>'+
                                        '</div>'+
                                    '</div>';

                                j=j+1;
                            
                                if(rep.outcome.length > j+1 && label == rep.outcome[j+1]['label']){

                                    html3 ='<div id="third">'+
                                                '<div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-2"  style="background-image: url('+rep.outcome[j+1]['avatar']+') !important;background-repeat: no-repeat !important;background-position: center !important;text-align: center !important;vertical-align: middle;background-size: cover;height:60px;border-radius:10px;margin-left: 8.33333333%;">'+
                                                    '<div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FFFFFF, #CFD8DC); border-radius:12px; top: 80%; margin: 0 auto; height:35px; width:35px; position: relative;">'+
                                                        '<div class="leader-board-number" data-toggle="tooltip" data-placement="bottom" title='+rep.outcome[j+1]['name']+'>3</div>'+
                                                    '</div>'+
                                                '</div>'+
                                            '<div>'; 

                                        j=j+1;
                                    }
                            

                            }
                        }

                            
                    }

                   
                    $("#leader_new").append(divOpn + '<div class="col-md-12 node_name">'+label + '</div>'+ html2 + html1 + html3 + divCls);
                   // exit();
                }
                    // for(var i=0;i<3;i++){
                    // // if(rep.outcome[i]['label'] == 'Merchandising'){
                    //         if (i==0) {
                    //                 var html = firstdiv(leaderboard[i]);
                    //                 $("#first").append(html);

                    //         }else if(i==1){
                    //                 var html = seconddiv(leaderboard[i]);
                    //                 $("#second").append(html);

                    //         }else if(i==2){
                    //                 var html = thirddiv(leaderboard[i]);
                    //                 $("#third").append(html);

                    //         }

                    // // }
                        
                    // }
              

            //    if (3<leaderboard.length){
            //        for(var i=3;i<leaderboard.length;i++){

            //             var html = otherdiv(leaderboard[i]);
            //             $("#other").append(html);

            //             var badges_count = leaderboard[i].badges["length"];
            //             // var badges_count = leaderboard[i].badges["length"];

            //             var bc_id = leaderboard[i].id;

            //             var badges = "";
            //             if (badges_count >= 1) {
            //                 for (let b = 0; b < 3 ; b++) {
            //                     // console.log(i);
            //                     let url = leaderboard[i].badges[b] && leaderboard[i].badges[b].url? leaderboard[i].badges[b].url : null;
            //                     if (url) {
            //                         var badge_dev = `<div class="badge-div" style="background-image: url('${url}');"></div>`;  
            //                     badges += badge_dev;
            //                     }
            //                 }
            //                 $("#bc"+bc_id).html(badges);
                            
            //                 if (badges_count > 3) {
            //                    var badge_dev = `<div class="extra-badge-count"><p style="margin-bottom: 0px;margin-top: 4px; color:#fff;">+${badges_count-3}</p>
            //                                     </div>`;  
            //                     badges += badge_dev;
                            
            //                 $("#bc"+bc_id).html(badges);  
            //                 }
            //             }
                        
                        

            //        }
            //    }

              // $("#other").append();
           }
        })
    }
    
    function seconddiv(data) {
        var html ="";
        html = `<div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-2"  style="background-image: url('${data.avatar}') !important;
                        background-repeat: no-repeat !important;
                        background-position: center !important;
                        text-align: center !important;
                        vertical-align: middle;
                        background-size: cover;
                        height:80px">
                        <div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FFFFFF, #CFD8DC); border-radius:12px; top: 80%; margin: 0 auto; height:40px; width:40px; position: relative;">
                            <div class="leader-board-number">2</div>
                        </div>
                      </div>
                      `;
        return html
    }                  

    function thirddiv(data) {
        var html ="";
        html = `
                <div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-1" style="background-image: url('${data.avatar}') !important;
                    background-repeat: no-repeat !important;
                    background-position: center !important;
                    text-align: center !important;
                    vertical-align: middle;
                    background-size: cover;
                    height:80px">
                    <div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FF9300, #9F4E4E); border-radius:12px; top: 80%; margin: 0 auto; height:40px; width:40px; position: relative;">
                        <div class="leader-board-number">3</div>
                    </div>
                </div>
                `;
        return html
    }

    function firstdiv(data) {
        var html ="";
        html = `
                <div class="col-sm-3 col-sm-offset-1 col-md-2 col-md-offset-1" style="background-image: url('${data.avatar}') !important;
                    background-repeat: no-repeat !important;
                    background-position: center !important;
                    text-align: center !important;
                    vertical-align: middle;
                    background-size: cover;
                    height:80px">
                    <div style="box-shadow: 0px 3px 5px #aaaaaa; background-image: linear-gradient(-45deg, #FFFF00, #FF9100); border-radius:12px; top: 80%; margin: 0 auto; height:40px; width:40px; position: relative;">
                        <div class="leader-board-number">1</div>
                    </div>
                    </div>
                `;
        return html
    }

    function otherdiv(data) {
        // console.log(data.id);
        var id = data.id;
        // console.log("...............");
        // var badges_count = data.badges["length"];

        var html ="";
        var badge_dev="";
    
        html =`
        <div class="row lb-row">
                    <div class="col-sm-1 my-auto" style="padding:10px; background-color:;">
                      <p style="font-weight:700; text-align:center; margin:0px;">${data.position}</p>
                    </div>
                    <div class="col-sm-3 col-md-2" style="background-color:;">
                      <div style="background-image: url('${data.avatar}');
                            height:40px;
                            width:40px;
                            background-repeat: no-repeat !important;
                            background-position: center !important;
                            text-align: center !important;
                            vertical-align: middle;
                            background-size: cover;">
                        </div>
                      </div>
                    <div class="col-sm-4 col-md-4 lb-name">
                        <div class="row">
                        <div class="col-md-12 name">
                            ${data.name} 
                        </div>
                        <div class="col-md-12 level">
                            ${data.level}
                        </div> 
                        </div>
                    </div>
                    <div id="bc${id}" class="col-sm-2 col-xs-2 col-md-3 col-sm-4 col-lg-5 badge-container" style="">
                    ${badge_dev}
                    </div>
                    
        `;
        return html;
    }
</script>


<?php
echo $OUTPUT->footer();
?>
</body>

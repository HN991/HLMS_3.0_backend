<?php
/**
 * Created by PhpStorm.
 * User: chathura
 * Date: 5/14/19
 * Time: 5:05 PM
 */

define('CLI_SCRIPT', true);
require_once(dirname(dirname(dirname(__FILE__))).'/config.php');
require_once ($CFG->dirroot.'/local/learning_path/lib.php');

$createpath =true;
$enroluser= false;
$stepup =false;
//if($createpath) {
//    $name = "Starter Path1";
//    $description = "Stimulate your mind as you test your typing speed with this standard English paragraph typing test. Watch your typing speed and accuracy increase as you learn about a variety of new topics! Over 40 typing test selections available. 44 general selections available.";
//    $duration = 100; //days
//
//    $lpath = lpath_create($name, $description, $duration);
//    if ($lpath) {
//        $lpathid = $lpath->id;
//        var_dump($lpathid);
//        $name = "Step 1";
//        $description = "";
//        $order = 1;
//        $items = [58];
//        $duration = 50;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
//        $name = "Step 2";
//        $description = "";
//        $order = 2;
//        $items = [64];
//        $duration = 50;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
////$lpathid =2;
//        var_dump($lpathid);
//        $name = "Step3";
//        $description = "";
//        $order = 3;
//        $items = [51, 53];
//        $duration = 25;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
//
////$lpathid =2;
//        var_dump($lpathid);
//        $name = "Step4";
//        $description = "kinds of  it’s just that simple";
//        $order = 4;
//        $items = [40, 45];
//        $duration = 25;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
//
//        var_dump($lpathid);
//        $name = "Step5";
//        $description = "kinds of  it’s just that simple";
//        $order = 4;
//        $items = [40, 45];
//        $duration = 25;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
//
//        var_dump($lpathid);
//        $name = "Step6";
//        $description = "kinds of  it’s just that simple";
//        $order = 4;
//        $items = [40, 45];
//        $duration = 25;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
//
//        var_dump($lpathid);
//        $name = "Step7";
//        $description = "kinds of  it’s just that simple";
//        $order = 4;
//        $items = [40, 45];
//        $duration = 25;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
//
//        var_dump($lpathid);
//        $name = "Step8";
//        $description = "kinds of  it’s just that simple";
//        $order = 4;
//        $items = [40, 45];
//        $duration = 25;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
//
//        var_dump($lpathid);
//        $name = "Step9";
//        $description = "kinds of  it’s just that simple";
//        $order = 4;
//        $items = [40, 45];
//        $duration = 25;//days
//
//        lpath_add_step($lpathid, $name, $description, $order, $duration, $items);
//
//        lpath_cache_update_all();
//    }
//}
//if($enroluser) {
//    $lpath = 1;
//    $userids[] = 6;
//    $timestart = time();
//    enrol_user_to_learining_path($lpath, $userids, $timestart, 1);
//}
//
//if($stepup){
//    $lpath =1;
//    $userid =6;
//    lpath_completion_course_stepup($lpath,$userid);
//}


lpath_completion_course_stepup(13,268);
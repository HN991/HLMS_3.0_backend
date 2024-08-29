<?php
/**
 * Created by PhpStorm.
 * User: Dell-PC
 * Date: 7/1/2016
 * Time: 11:58 AM
 */


namespace local_learning_path\task;
use context_module;
use Horde\Socket\Client\Exception;
require_once("$CFG->dirroot/local/learning_path/lib.php");
global $CFG;


class learning_path_cron_task extends \core\task\scheduled_task {

    public function get_name() {

        return "Learning path cron task";
    }

    public function execute() {
        global $DB ,$CFG,$LOGGER, $USER;

       $data= $DB->get_records('learning_path_users',["enrol_method"=>LPATH_ENROLMETHOD_MANUAL ,"enrol_status"=>LPATH_ENROLMENT_STATUS_NOTSTARTED]);

        foreach ($data as $d){
            $lpath= $DB->get_record('learning_paths',["id"=>$d->learning_path]);
            $rep= lpath_completion_course_stepup($lpath,$d->userid);
            if($rep){
                $d->enrol_status =LPATH_ENROLMENT_STATUS_COMPLETED;
                $DB->update_record('learning_path_users',$d);
                lpath_send_email("pathassign",$data=["lpath"=>$lpath,"userid"=>$d->userid]);
            }
        }
        return true;
    }


}
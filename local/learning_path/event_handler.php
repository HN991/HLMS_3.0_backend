<?php
/**
 * Created by IntelliJ IDEA.
 * User: dryize
 * Date: 8/15/14
 * Time: 2:23 PM
 */

defined('MOODLE_INTERNAL') || die;

require_once($CFG->dirroot."/local/learning_path/lib.php");




class learning_path_event_handler{

    public static function course_completed(\core\event\course_completed $event){
        global $CFG, $DB,$LOGGER,$SITE;

        $eventdata = $event->get_record_snapshot('course_completions', $event->objectid);
        $userid = $event->relateduserid;
        $courseid = $event->courseid;

        $sql ="SELECT si.* ,lpp.learning_path, lpp.userid,lpp.progress,lpp.status FROM {learning_path_step_items} si inner join {learning_path_progress} lpp on lpp.stepid=si.stepid  WHERE courseid =? and lpp.userid =? group by lpp.learning_path";

        $LOGGER->info('Course Complete'.json_encode($sql));
      $data =  $DB->get_records_sql($sql,array($courseid,$userid));
        $LOGGER->info('$data'.json_encode($data));

        if($data){
            foreach ($data as $d){
                $lpath =$DB->get_record('learning_paths',["id"=>$d->learning_path]);
             $rep=  lpath_completion_course_stepup($lpath,$userid);
            }
        }

        return true;
    }



    public static function course_deleted(core\event\course_deleted $event){
        global $CFG, $DB,$LOGGER,$SITE;

        $eventdata = $event->get_record_snapshot('course_completions', $event->objectid);
        $userid = $event->relateduserid;
        $courseid = $event->courseid;

        $LOGGER->info('$event->courseid deleted - '.$event->courseid);


        $LOGGER->info('$event->courseid deleted - '.$event->courseid);
        $sql ="SELECT lps.* FROM {learning_path_step_items} lpsi inner join {learning_path_steps} lps on lpsi.stepid =lps.id  where lpsi.courseid =? group by lps.learning_path";
        $rep= $DB->get_records_sql($sql,[$event->courseid]);
        $rep1= $DB->delete_records('learning_path_step_items',["courseid"=>$event->courseid]);
        if($rep){
            foreach ($rep as $r){
                lpath_cache_update($r->learning_path);
            }
        }
        return $rep1;
    }

    public static function course_updated(core\event\course_updated $event){
        global $CFG, $DB,$LOGGER,$SITE;

        $eventdata = $event->get_record_snapshot('course_completions', $event->objectid);
        $userid = $event->relateduserid;
        $courseid = $event->courseid;

        $LOGGER->info('$event->courseid deleted - '.$event->courseid);
        $sql ="SELECT lps.* FROM {learning_path_step_items} lpsi inner join {learning_path_steps} lps on lpsi.stepid =lps.id  where lpsi.courseid =? group by lps.learning_path";
        $rep= $DB->get_records_sql($sql,[$event->courseid]);

         if($rep){
             foreach ($rep as $r){
                 lpath_cache_update($r->learning_path);
             }
         }

        return $rep;
    }
}
<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

defined('MOODLE_INTERNAL') || die();
//require_once(dirname(__FILE__) . '/../../../fop-lib.php');
//require_once(dirname(__FILE__) . '/../../course_pool/lib.php');
//require_once(dirname(__FILE__) . '/../../hierarchy/lib.php');
require_once "$CFG->dirroot/vendor/autoload.php";

class socialwall_helper
{


    /**
     *
     * @param \core\event\base $event The event.
     * @param int $time
     * @return boolean
     * @throws dml_exception
     */
    public static function postCreate($event, $time = 0)
    {
        global $DB, $LOGGER, $CFG;
        $data = [];
        $node = 0;
        $user = false;
        $companyId = 0;
        switch ($event->eventname) {
            case '\core\event\course_assgined':
                $getcourse = get_course($event->courseid);
                $other = unserialize($event->other);
                $_to = self::ger_user_byid($other["userid"]);
                $_by = self::ger_user_byid($event->userid);
                if (!$_to || !$_by) {
                    break;
                }
                if ($getcourse) {
                    $data = [
                        "actor" => $event->userid,
                        "verb" => "course_assigned",
                        "object" => $getcourse->id,
                        "deadline" => $other["end"],
                        "course" => $getcourse->fullname,
                        "_to" => ["id" => $_to->id, "name" => $_to->firstname . " " . $_to->lastname],
                        "_by" => ["id" => $_by->id, "name" => $_by->firstname . " " . $_by->lastname]
                    ];
                }
                $user = $_to;
                break;

            case '\core\event\badge_awarded1':
                $getcourse = get_course($event->courseid);
                $_to = self::ger_user_byid($event->userid);
                $other = unserialize($event->other);
                $badge = false;
                if (isset($event->objectid)) {
                    $badge = $DB->get_record('badge', ["id" => $event->objectid]);
                    if (!$badge) {
                        break;
                    }
                }

                if ($getcourse) {
                    $data = [
                        "actor" => $event->userid,
                        "verb" => "badge_awarded",
                        "object" => $badge->id,
                        "course" => $getcourse->fullname,
                        "courseid" => $getcourse->id,
                        "_to" => ["id" => $_to->id, "name" => $_to->firstname . " " . $_to->lastname],
                        "badge" => ["id" => $badge->id, "name" => $badge->name, "description" => $badge->description],
                    ];
                }
                $user = $_to;
                break;

            case '\core\event\user_graded':

                $_to = self::ger_user_byid($event->userid);
                $certificate = $DB->get_record('local_certificate', array('courseid' => $event->courseid));
                $mod = $DB->get_record('course_modules', ["id" => $event->quizid]);
                if (!$mod) {
                    return false;
                }
                $getquiz = $DB->get_record('quiz', ["id" => $mod->instance]);
                if ($certificate && $getquiz) {
                    $data = [
                        "actor" => $event->userid,
                        "verb" => "certificate_awarded",
                        "object" => $certificate->id,
                        "quiz" => $getquiz->name,
                        "quizid" => $getquiz->id,
                        "_to" => ["id" => $_to->id, "name" => $_to->firstname . " " . $_to->lastname],
                    ];
                }

                $user = $_to;
                break;
            case 'wall_post':
                $_by = self::ger_user_byid($event->created_by);

                if ($_by) {
                    $data = [
                        "actor" => $event->created_by,
                        "verb" => "post",
                        "type" => $event->type,
                        "title" => $event->title,

                        "mimetype" => $event->mimetype,
                        "link" => $event->link,
                        "object" => $event->id,
                        "_by" => ["id" => $_by->id, "name" => $_by->firstname . " " . $_by->lastname]
                    ];

                    if ($event->type == "course") {
                        $getcourse = get_course($event->link);
                        $data["course"] = $getcourse->fullname;
                    }
                    $companyId = $event->companyid;
                    $node = $event->node;
                    $user = $_by;
                }
                break;
        }
        
        $rep = self::add_stream($data, $user, $node, $companyId);
        if ($rep) {
            switch ($event->eventname) {
                case '\core\event\user_graded':
                    $date = $event;
                    unset($date->eventname);
                    $date->socialwall_updated = 1;

                    $DB->update_record('local_certificate_issued', $date);
                    break;
            }
        }
        return $rep;
    }

    public static function postUpdate($id, $event, $time = 0)
    {
        global $DB;

        $data = [];
        $node = 0;
        $user = false;
        switch ($event->eventname) {
            case 'wall_post':
                $_by = self::ger_user_byid($event->created_by);
                if ($_by) {
                    $data = [
                        "actor" => $event->created_by,
                        "verb" => "post",
                        "title" => $event->title,
                        "type" => $event->type,
                        "mimetype" => $event->mimetype,
                        "link" => $event->link,
                        "object" => $event->id,
                        "_by" => ["id" => $_by->id, "name" => $_by->firstname . " " . $_by->lastname]
                    ];
                    $node = $event->node;
                    $user = $_by;
                }
                break;
        }
        $rep = self::update_stream($id, $data, $user, $node);

        if ($rep) {
            switch ($event->eventname) {
                case '\core\event\user_graded':
                    $date = $event;
                    unset($date->eventname);
                    $date->socialwall_updated = 1;

                    $DB->update_record('local_certificate_issued', $date);
                    break;
            }
        }
        return $rep;
    }

    public static function postDelete($id, $node, $companyId)
    {
        global $DB, $LOGGER, $USER, $CFG;
        //$client = new GetStream\Stream\Client($CFG->getStream["key"], $CFG->getStream["secret"]);
        $client = self::getClient($companyId);

        if ($node && $id) {
            $feed = $client->feed('node', $node);
            $return = $feed->removeActivity($id);
        }
        return $return;
    }

    private static function add_stream($data, $user, $node = 0, $companyId)
    {
        global $CFG;
       //$client = new GetStream\Stream\Client('64yjwf9ykdbg', '9sjjkpgjzzhb3d78p7dbmq5j9bs3r8m8vrtdfafsk65r9qgfqsk8faum4hpnzdn3');
        $client = self::getClient($companyId);
        $return = false;
        if ($node == 0) {
            $h = explode('/', $user->hierarchy);
            $h = $h[count($h) - 1];
        } else {
            $h = $node;
        }

        if ($h && sizeof($data) > 0) { 
            $feed = $client->feed('node', $h);
            $return = $feed->addActivity($data);
        }
        return $return;
    }

    private static function update_stream($id, $data, $user, $node = 0)
    {
        global $CFG;
        $client = new GetStream\Stream\Client($CFG->getStream["key"], $CFG->getStream["secret"]);
        $return = false;
        if ($node == 0) {
            $h = explode('/', $user->hierarchy);
            $h = $h[count($h) - 1];
        } else {
            $h = $node;
        }

        if ($h && $id) {
            $feed = $client->feed('node', $h);
            $return = $feed->removeActivity($id);
        }

        if ($h && sizeof($data) > 0) {
            $feed = $client->feed('node', $h);
            $return = $feed->addActivity($data);
        }
        return $return;
    }

    private static function ger_user_byid($userid)
    {
        global $DB;
        return $DB->get_record('user', ["id" => $userid]);
    }

    public static function get_feeds($node,$start,$end)
    {

        global $CFG;
        if($node == ""){
            $node = $_POST['nodeid'];
            $start = $_POST['start'];
            $end = $_POST['end'];
        }else{
            $node = 9;
            $start = 0;
            $end = 5;
        }
        
        $limit = $end - $start;
        $client = new GetStream\Stream\Client('sxwaqbrvy3b4', 'u7ppkw8s4meha267b54m8hz2qw4p5acdd8f87ccu7yw55htgzsvfrw99dcurnqse');
        $userToken = $client->createUserSessionToken(9);
        $feed = $client->feed('node', 9);
        $data = $feed->getActivities($start,$limit);
        echo json_encode($data['results']);

    }

    private static function getClient($companyId)
    {
        global $DB;
        $client = 0;
        $keyString = $DB->get_record('company', ["id" => $companyId]);
        if(!empty($keyString)){
            $s_key = $keyString->custom1;
            $c_key = $keyString->custom2;
            $client = new GetStream\Stream\Client($s_key, $c_key);
        }
        return $client;
       
    }
}

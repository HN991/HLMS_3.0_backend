<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */


define('CLI_SCRIPT', 1);

require_once(dirname(__FILE__) . '/../../../config.php');
require_once(dirname(__FILE__) . '/../classes/helper.php');


echo "Creating feed using logs\n";
echo "=================================";

$getconfig = get_config('local_socialwall', 'socialwall.last');

echo "=================================";

if ($getconfig == "") {
    $rs = $DB->get_recordset_sql('SELECT * FROM {logstore_standard_log} 
                                            WHERE eventname LIKE "%course_assgined" OR eventname LIKE "%badge_awarded" 
                                            ORDER BY id DESC 
                                            LIMIT 0,100');
} else {
    $rs = $DB->get_recordset_sql('SELECT * FROM {logstore_standard_log} 
                                        WHERE (eventname LIKE "%course_assgined" OR
                                            eventname LIKE "%badge_awarded" ) AND timecreated > ?', [$getconfig]);
}

$lastevent = 0;
if ($rs) {
    foreach ($rs as $event) {
        echo "Updating {$event->id}\n";
        echo "Updating {$event->eventname}\n";
        socialwall_helper::postCreate($event, $event->timecreated);
        $lastevent = $event->timecreated;
    }
    if ($lastevent) {
        set_config("socialwall.last", $lastevent, "local_socialwall");
    }
}

// $cetificates = $DB->get_records('local_certificate_issued', ["socialwall_updated" => 0]);
// if ($cetificates) {
//     foreach ($cetificates as $cetificate) {
//         $cetificate->eventname = '\core\event\user_graded';
//         socialwall_helper::postCreate($cetificate, 0);
//     }
// }
echo "==============local_social_wall_post===================";

$socialwall = $DB->get_records('local_social_wall_post', ["sync_status" => 0, "deleted" => 0]);


if ($socialwall) {
    foreach ($socialwall as $post) {
      
        $nodes = $DB->get_records('local_social_wall_post_nodes', ["postid" => $post->id, "sync_status" => 0, "deleted" => 0]);
       // if (sizeof($nodes) > 0) {
            foreach ($nodes as $node) {
                $post->eventname = 'wall_post';
                $post->node = $node->node;
                $rep = socialwall_helper::postCreate($post, 0);

                if ($rep) {
                    $node->sync_status = 1;
                    $node->sync_id = $rep["id"];
                    $DB->update_record('local_social_wall_post_nodes', $node);
                }
            }
            if ($rep) {

                $post->sync_status = 1;
                $DB->update_record('local_social_wall_post', $post);

            }
        //}
    }
}

$nodes = $DB->get_records('local_social_wall_post_nodes', ["sync_status" => 1, "deleted" => 1]);
if (sizeof($nodes) > 0) {
    foreach ($nodes as $node) {
        $rep = socialwall_helper::postDelete($node->sync_id, $node->node, $nodes->companyid);

        if ($rep) {
            $node->deleted = 2;
            $node->post_updated = 0;
            $node->sync_id = "";
            $DB->update_record('local_social_wall_post_nodes', $node);
        }
    }
}

$rs->close();

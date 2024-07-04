<?php

if(isset($_POST['nodeid'])){
    $node = $_POST['nodeid'];
    $start = $_POST['start'];
    $end = $_POST['end'];
}else{
    $node = 1;
    $start = 0;
    $end = 5;
}
$limit = $end - $start;
require_once '../../config-fop.php';
require_once('../../vendor/autoload.php');

global $CFG;

// LIVE SOCIAL WALL KEYS ADDED ********
$client = new GetStream\Stream\Client('96dsjrvg3ad2', 'a8kxs3773bmqra4ekdbmxavhkh8423u7eptc3a22m6fw67t9tjzme5kz3xfuvw57');
//$client = new GetStream\Stream\Client($CFG->getStream["key"], $CFG->getStream["secret"]);

$feed = $client->feed('node', $node);
$data = $feed->getActivities($start,$limit);

echo json_encode($data['results']);




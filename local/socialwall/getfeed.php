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
$client = new GetStream\Stream\Client('bzgfzvm6mvhv', '6va5sew77qdp3xemp5fj3s6xhkwcz8t3p8fh9857babkkp3y7qkdyfpy522cycuh');
//$client = new GetStream\Stream\Client($CFG->getStream["key"], $CFG->getStream["secret"]);
$feed = $client->feed('node', $node);
$data = $feed->getActivities($start,$limit);

echo json_encode($data['results']);




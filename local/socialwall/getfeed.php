<?php

if(isset($_POST['nodeid'])){
    $node = $_POST['nodeid'];
    $start = $_POST['start'];
    $end = $_POST['end'];
}else{
    $node = 9;
    $start = 0;
    $end = 20;
}
$limit = $end - $start;
require_once('../../vendor/autoload.php');

global $CFG;
// LIVE SOCIAL WALL KEYS ADDED ********
$client = new GetStream\Stream\Client('64yjwf9ykdbg', '9sjjkpgjzzhb3d78p7dbmq5j9bs3r8m8vrtdfafsk65r9qgfqsk8faum4hpnzdn3');
$feed = $client->feed('node', $node);
$data = $feed->getActivities($start,$limit);

echo json_encode($data['results']);




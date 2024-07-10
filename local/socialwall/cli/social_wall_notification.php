<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */


define('CLI_SCRIPT', 1);

require_once(dirname(__FILE__) . '/../../../config.php');
require_once(dirname(__FILE__) . '/../classes/notification.php');


echo "Creating notification\n";

$socialwall = new socialwall_notification();
$socialwall->socialwall_notification_get_users();

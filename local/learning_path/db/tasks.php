<?php
/**
 * Created by PhpStorm.
 * User: Dell-PC
 * Date: 7/1/2016
 * Time: 11:29 AM
 */


$tasks = array(
    array(
        'classname' => 'local_learning_path\task\learning_path_cron_task',
        'blocking' => 0,
        'minute' => '*',
        'hour' => '*',
        'day' => '*',
        'dayofweek' => '*',
        'month' => '*'
    )
);
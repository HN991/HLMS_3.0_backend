<?php
/**
 * Created by IntelliJ IDEA.
 * User: dryize
 * Date: 8/15/14
 * Time: 2:21 PM
 */


$observers = array(


    array(
        'eventname'   => '\core\event\course_completed',
        'callback'    => 'learning_path_event_handler::course_completed',
        'includefile' => 'local/learning_path/event_handler.php'
    ),

    array(
        'eventname'   => '\core\event\course_deleted',
        'callback'    => 'learning_path_event_handler::course_deleted',
        'includefile' => 'local/learning_path/event_handler.php'
    ),
);
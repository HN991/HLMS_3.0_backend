<?php

namespace local_learning_path\event;
use core\event\base;

defined('MOODLE_INTERNAL') || die();

/**
 * Created by PhpStorm.
 * User: dryize
 * Date: 1/13/16
 * Time: 11:58 AM
 */
class learning_path_step_completed extends base
{

    /**
     * Override in subclass.
     *
     * Set all required data properties:
     *  1/ crud - letter [crud]
     *  2/ edulevel - using a constant self::LEVEL_*.
     *  3/ objecttable - name of database table if objectid specified
     *
     * Optionally it can set:
     * a/ fixed system context
     *
     * @return void
     */
    protected function init()
    {
        $this->data['crud'] = 'c'; // c(reate), r(ead), u(pdate), d(elete)
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'learning_path_step_completed';
    }

}
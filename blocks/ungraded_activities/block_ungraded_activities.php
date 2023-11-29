<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Tool for sorting question categories in alphabetical order.
 *
 * @package   block_ungraded_activities
 * @copyright  2023 Suneet Sharma<suneet@lds-international.in>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

//use core_completion\progress;

class block_ungraded_activities  extends block_base {

    /**
     * @var bool Flag to indicate whether the header should be hidden or not.
     */
    private $headerhidden = true;

    function init() {
       //$this->title = get_string('pluginname', 'block_ungraded_activities');
       $this->title = "";
    }
    function applicable_formats() {
        return array('all' => true);
    }
    //use multiple time block
     public function instance_allow_multiple() {  
            return true;
        }

    function get_content () {
        global $DB,$CFG;
        // require_once($CFG->dirroot."/course/externallib.php");
        // if ($this->content !== null) {
        //     return $this->content;
        //   }
        // $this->content = new stdClass();
         /* echo $this->config->config_title_desc;
          echo "<pre>";
          print_r($this->config);
          echo "</pre>";
          die;*/
       
       $html = '<p><a hre="'.$CFG->wwwroot.'/blocks/ungraded_activities/index.php">View Activity Grading</a></p>';
        $this->content->text= $html;    
       return $this->content;
    
    }

}
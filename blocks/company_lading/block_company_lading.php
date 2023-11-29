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

class block_company_lading extends block_list {

    /**
     * @var bool Flag to indicate whether the header should be hidden or not.
     */
    private $headerhidden = true;

    function init() {
        $this->title = get_string('pluginname', 'block_company_lading');
    }
    function get_content () {
		$this->content = new stdClass;
        $this->content->items = array();
        $this->content->icons = array();
        $this->content->footer = '';
       // $this->content->items[] = html_writer::tag('H6', 'show Courses');
		$branchlist = $CFG->wwwroot . '/iomad-IOMAD/blocks/company_lading/ladingsetting.php';	
         $this->content->items[] = html_writer::tag('a', '<i class="fa fa-list" aria-hidden="true"></i> Landing Page Setting', array('href' => $branchlist));
	    return $this->content;

    }

}

 



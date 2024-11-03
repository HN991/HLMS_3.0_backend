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
 * Declare web services
 *
 * @package    local_iomadlearninpath
 * @copyright  2018 Howard Miller (howardsmiller@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = array(

    'local_iomad_socialwall_like' => array(
        'classname' => 'local_iomad_socialwall_external',
        'methodname' => 'like',
        'classpath' => 'local/socialwall/externallib.php',
        'description' => 'Add like to socialwall',
        'type' => 'read',
        'ajax' => true,
    ),

    'local_iomad_socialwall_unlike' => array(
        'classname' => 'local_iomad_socialwall_external',
        'methodname' => 'unlike',
        'classpath' => 'local/socialwall/externallib.php',
        'description' => 'Unlike to socialwall',
        'type' => 'read',
        'ajax' => true,
    ),

    'local_iomad_socialwall_createcomment' => array(
        'classname' => 'local_iomad_socialwall_external',
        'methodname' => 'createcomment',
        'classpath' => 'local/socialwall/externallib.php',
        'description' => 'like count to socialwall',
        'type' => 'read',
        'ajax' => true,
    ),

    'local_iomad_socialwall_deletecomment' => array(
        'classname' => 'local_iomad_socialwall_external',
        'methodname' => 'deletecomment',
        'classpath' => 'local/socialwall/externallib.php',
        'description' => 'delete comment to socialwall',
        'type' => 'read',
        'ajax' => true,
    ),
    'local_iomad_socialwall_updatecomment' => array(
        'classname' => 'local_iomad_socialwall_external',
        'methodname' => 'updatecomment',
        'classpath' => 'local/socialwall/externallib.php',
        'description' => 'delete comment to socialwall',
        'type' => 'read',
        'ajax' => true,
    ),
    'local_iomad_socialwall_getcomment' => array(
        'classname' => 'local_iomad_socialwall_external',
        'methodname' => 'getcomment',
        'classpath' => 'local/socialwall/externallib.php',
        'description' => 'delete comment to socialwall',
        'type' => 'read',
        'ajax' => true,
    ),
    'local_iomad_socialwall_profileimage' => array(
        'classname' => 'local_iomad_socialwall_external',
        'methodname' => 'profileimage',
        'classpath' => 'local/socialwall/externallib.php',
        'description' => 'profile images to socialwall',
        'type' => 'read',
        'ajax' => true,
    ),
    'local_iomad_socialwall_image' => array(
        'classname' => 'local_iomad_socialwall_external',
        'methodname' => 'socialwallimage',
        'classpath' => 'local/socialwall/externallib.php',
        'description' => 'Post images to socialwall',
        'type' => 'read',
        'ajax' => true,
    )


);

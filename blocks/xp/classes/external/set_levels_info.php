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
 * External function.
 *
 * @package    block_xp
 * @copyright  2018 Frédéric Massart
 * @author     Frédéric Massart <fred@branchup.tech>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_xp\external;
use context_helper;
use moodle_database;
use stdClass;
use block_xp\local\leaderboard\course_user_leaderboard;
use block_xp\local\xp\user_state;
use block_xp\local\utils\user_utils;
use block_xp\di;

/**
 * External function.
 *
 * @package    block_xp
 * @copyright  2018 Frédéric Massart
 * @author     Frédéric Massart <fred@branchup.tech>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_levels_info extends external_api {

    protected $leaderboard;

    /**
     * External function parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'userid' => new external_value(PARAM_INT),
            'courseid' => new external_value(PARAM_INT),
        ]);
    }

    public static function execute($userid,$courseid) {

        $params = self::validate_parameters(self::execute_parameters(), compact('userid','courseid'));
        $userid = $params['userid'];
        $courseid = $params['courseid'];
        $db = di::get('db');
        $sql = 'SELECT * FROM {block_xp} WHERE courseid = :courseid';
        $entries = $db->get_recordset_sql($sql, $params);
        $data = [];
        foreach ($entries as $entry) {
           
            $data[] = [
                'id' => $entry->id,
                'userpic' => "",
               'userid' => $entry->userid,
                'xp' => $entry->xp,
                'courseid' => $entry->courseid,
                'lvl' => $entry->lvl,
                'progress' => "",             

            ];
        }

        // $config = \block_xp\di::get('config');
        // $resolver = \block_xp\di::get('badge_url_resolver');
        // $data = json_decode($config->get('levelsdata'), true);
        // if (!$data) {
        //     $levelsinfo = \block_xp\local\xp\algo_levels_info::get_level_from_xp($resolver);
        // } else {
        //     $levelsinfo = new \block_xp\local\xp\algo_levels_info($data, $resolver);
        // }

        

        // var_dump( $levelsinfo);die();



        return $data;
    }


        /**
     * External function return values.
     *
     * @return external_value
     */
    public static function execute_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT),
                'userpic' => new external_value(PARAM_RAW),
                'userid' => new external_value(PARAM_INT),
                'xp' => new external_value(PARAM_INT),
                'courseid' => new external_value(PARAM_ALPHANUMEXT),
                'lvl' => new external_value(PARAM_ALPHANUMEXT),
                'progress' => new external_value(PARAM_RAW),
            ])
        );
    }

}

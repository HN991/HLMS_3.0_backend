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
use block_xp\local\xp\levels_info; 
use block_xp\local\xp\algo_levels_info;
use user_picture;
/**
 * External function.
 *
 * @package    block_xp
 * @copyright  2018 Frédéric Massart
 * @author     Frédéric Massart <fred@branchup.tech>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_levels_info extends external_api {

   // protected $leaderboard;
    protected $levelsinfo;


    // public function __construct(levels_info $levelsinfo) {
    //     $this->levelsinfo = $levelsinfo;
        
    // }

    /**
     * External function parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'companyid' => new external_value(PARAM_INT),
            'courseid' => new external_value(PARAM_INT),
        ]);
    }

    public static function execute($companyid,$courseid) {
        global $PAGE;

        $params = self::validate_parameters(self::execute_parameters(), compact('companyid','courseid'));
        $userid = $params['companyid'];
        $courseid = $params['courseid'];
        $db = di::get('db');

                $sql = 'SELECT u.id as id, u.picture, u.firstname as fname, u.lastname as lname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, 
                u.alternatename, u.imagealt, u.username, x.xp, x.lvl,x.courseid, x.id as xid,x.userid
                FROM {block_xp} x
                JOIN {user} u
                ON x.userid = u.id
                Join {company_users} c
                ON c.userid = u.id
            WHERE courseid = :courseid AND companyid = :companyid ORDER BY x.xp DESC';
                $entries = $db->get_recordset_sql($sql, $params);
                $level = new set_levels_info();

        $data = [];
        foreach ($entries as $entry) {

            $userpicture = new user_picture($entry);
            $userpicture->size = 1; 
            $profileimageurl = $userpicture->get_url($PAGE);
            $data[] = [
                'id' => $entry->xid,
                'userpic' => $profileimageurl->out(false),
                'name' => $entry->fname." ".$entry->lname,
                'userid' => $entry->userid,
                'xp' => $entry->xp,
                'courseid' => $entry->courseid,
                'lvl' => $level->get_user_level((int)$entry->xp,'lvl',$courseid),   
                'levelName' => $level->get_user_level((int)$entry->xp,'levelName',$courseid),   
                'balanceValue' => $level->get_user_level((int)$entry->xp,'balanceValue',$courseid),   
                'progress'  => $level->get_user_level((int)$entry->xp,'progress',$courseid),     
            ];
        }
        return $data;
    }

    function getValueByKey($array, $key) {
        if (array_key_exists($key, $array)) {
            return $array[$key];
        } else {
            return null; 
        }
    }

    function calculatePercentage($part, $whole) {
        if ($whole != 0) {
            return ($part / $whole) * 100;
        } else {
            return 0; 
        }
    }
    

    public function get_user_level($xp, $keyVal, $courseid) {
        global $DB;
        $sql = "SELECT *
            FROM {block_xp_config} 
            WHERE courseid = $courseid";
            $rs = $DB->get_recordset_sql($sql);
            foreach ($rs as $row) {
                $levelData = $row->levelsdata;
            }
        $config = \block_xp\di::get('config');
        $resolver = \block_xp\di::get('badge_url_resolver');
        $data = json_decode($levelData, true);


            $levelsinfo = new algo_levels_info($data, $resolver);
            $level = new set_levels_info();
            $levelsinfoXp = $levelsinfo->get_level_from_xp($xp);
            //$getBadgeUrl =$levelsinfoXp->get_badge_url();            
            $getLevel =$levelsinfoXp->get_level();
            $levelName = $level->getValueByKey($data["name"], $getLevel);
            $nextLevelvalue = $level->getValueByKey($data["xp"], $getLevel);
            $balanceValue = $nextLevelvalue - $xp;
            $progress = $level->calculatePercentage($xp, $nextLevelvalue);

            switch ($keyVal) {
                case 'lvl':
                  return $getLevel;
                  break;
                case 'levelName':
                  return $levelName;
                  break;
                case 'balanceValue':
                  return $balanceValue;
                  break;
                case 'progress':
                  return $progress;
                  break;  
                default:
                 return "";
              }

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
                'userid' => new external_value(PARAM_RAW),
                'name' => new external_value(PARAM_RAW),
                'xp' => new external_value(PARAM_INT),
                'courseid' => new external_value(PARAM_ALPHANUMEXT),
                'lvl' => new external_value(PARAM_ALPHANUMEXT),
                'levelName' => new external_value(PARAM_RAW),
                'balanceValue' => new external_value(PARAM_INT),
                'progress' => new external_value(PARAM_RAW),
            ])
        );
    }
    
}

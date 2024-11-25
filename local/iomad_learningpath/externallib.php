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
 * Web service declarations
 *
 * @package    local_iomadlearninpath
 * @copyright  2018 Howard Miller (howardsmiller@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/local/iomad/lib/iomad.php');

class local_iomad_learningpath_external extends external_api {

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function activate_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Learning Path'),
                'state' => new external_value(PARAM_INT, 'Active (1) / deactivate (0)'),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function activate_returns() {
        return new external_value(PARAM_BOOL, 'True if active state set correctly');
    }

    /**
     * Activate / Deactivate learning path
     * @param int $pathid
     * @param int $state
     * @throws invalid_parameter_exception
     */
    public static function activate($pathid, $state) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::activate_parameters(), ['pathid' => $pathid, 'state' => $state]);

        // Find the learning path.
        if (!$path = $DB->get_record('iomad_learningpath', array('id' => $params['pathid']))) {
            throw new invalid_parameter_exception("Learning Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Check state
        if (($params['state'] != 0) && ($params['state'] != 1)) {
            throw new invalid_parameter_exception("State can only be 0 or 1. Value was $state");
        }

        // Set the new state.
        $path->active = $params['state'];
        $DB->update_record('iomad_learningpath', $path);

        return true;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function getprospectivecourses_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of (target) learning path'),
                'filter' => new external_value(PARAM_TEXT, 'Filter course list returned', VALUE_DEFAULT, ''),
                'category' => new external_value(PARAM_INT, 'Show only courses in this category (and children)', VALUE_DEFAULT, 0),
                'program' => new external_value(PARAM_INT, 'Show only courses assigned to this program license', VALUE_DEFAULT, 0),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function getprospectivecourses_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                    'id' => new external_value(PARAM_INT, 'Course ID'),
                    'fullname' => new external_value(PARAM_TEXT, 'Course fullname'),
                    'shortname' => new external_value(PARAM_TEXT, 'Course shortname'),
                    'image' => new external_value(PARAM_URL, 'Course image'),
                )
            )
        );
    }

    /**
     * Get list of possible courses
     * @param int $pathid
     * @param int $filter
     * @param int $category (id) (0 = show all)
     * @param array $excludeids
     * @throws invalid_parameter_exception
     */
    public static function getprospectivecourses($pathid, $filter = '', $category = 0, $program = 0) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::getprospectivecourses_parameters(),
            ['pathid' => $pathid, 'filter' => $filter, 'category' => $category, 'program' => $program]);

        // Find learning path and company
        $path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']], '*', MUST_EXIST);
        $company = $DB->get_record('company', ['id' => $path->company]);
        $companyid = $company->id;

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Set up the company path object.
        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);

        // Update the path licenseid.
        $companypaths->assign_license_to_plan($pathid, $program);

        // Get full list of prospective courses
        $courses = $companypaths->get_prospective_courses($params['pathid'], $params['filter'], $params['category'], $params['program']);

        // Just the bits we need
        $pcs = [];
        foreach ($courses as $course) {
            $pcs[] = [
                'id' => $course->id,
                'fullname' => $course->fullname,
                'shortname' => $course->shortname,
                'image' => $course->image,
            ];
        }

        return $pcs;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function addcourses_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path'),
                'courseids' => new external_multiple_structure(new external_value(PARAM_INT, 'Course ID'), 'List of course IDs to add'),
                'groupid' => new external_value(PARAM_INT, 'ID of group. If 0 just add to lowest numbered group', VALUE_DEFAULT, 0),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function addcourses_returns() {
        return new external_value(PARAM_BOOL, 'True if courses added correctly');
    }

    /**
     * Add courses to learning path
     * @param int $pathid
     * @param array $courseids
     * $param int $groupid (0 = add to lowest group)
     * @throws invalid_parameter_exception
     */
    public static function addcourses($pathid, $courseids, $groupid = 0) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::addcourses_parameters(), ['pathid' => $pathid, 'courseids' => $courseids, 'groupid' => $groupid]);

        // get path
        if (!$path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']])) {
            throw new invalid_parameter_exception("Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Add courses
        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);
        $companypaths->add_courses($params['pathid'], $params['courseids'], $params['groupid']);

        return true;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function removecourses_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path'),
                'courseids' => new external_multiple_structure(new external_value(PARAM_INT, 'Course ID'), 'List of course IDs to remove'),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function removecourses_returns() {
        return new external_value(PARAM_BOOL, 'True if courses removed correctly');
    }

    /**
     * Remove courses from learning path
     * @param int $pathid
     * @param array $courseids
     * @throws invalid_parameter_exception
     */
    public static function removecourses($pathid, $courseids) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::removecourses_parameters(), ['pathid' => $pathid, 'courseids' => $courseids]);

        // get path
        if (!$path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']])) {
            throw new invalid_parameter_exception("Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Remove courses
        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);
        $companypaths->remove_courses($params['pathid'], $params['courseids']);

        return true;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function getcourses_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path'),
                'groupid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path group (0 = return all)', VALUE_DEFAULT, 0),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function getcourses_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                    'id' => new external_value(PARAM_INT, 'Course ID'),
                    'groupid' => new external_value(PARAM_INT, 'Group ID'),
                    'fullname' => new external_value(PARAM_TEXT, 'Course fullname'),
                    'shortname' => new external_value(PARAM_TEXT, 'Course shortname'),
                    'image' => new external_value(PARAM_URL, 'Course image'),
                )
            )
        );
    }

    /**
     * Get list of courses in learning path
     * @param int $pathid
     * @param int $groupid
     * @throws invalid_parameter_exception
     */
    public static function getcourses($pathid, $groupid = 0) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::getcourses_parameters(), ['pathid' => $pathid, 'groupid' => $groupid]);

        // get path
        if (!$path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']])) {
            throw new invalid_parameter_exception("Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Get full list of courses
        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);
        $courses = $companypaths->get_courselist($params['pathid'], $params['groupid']);

        // Just the bits we need
        $ccs = [];
        foreach ($courses as $course) {
            $ccs[] = [
                'id' => $course->courseid,
                'groupid' => $params['groupid'],
                'fullname' => $course->fullname,
                'shortname' => $course->shortname,
                'image' => $course->image,
            ];
        }

        return $ccs;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function ordercourses_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path'),
                'courses' => new external_multiple_structure(
                    new external_single_structure(
                        array(
                            'courseid' => new external_value(PARAM_INT, 'id of course'),
                            'groupid' => new external_value(PARAM_INT, 'id of group'),
                        )
                    )
                ),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function ordercourses_returns() {
        return new external_value(PARAM_BOOL, 'True if courses ordered correctly');
    }

    /**
     * Find course in list of (path) courses
     * @param array $courses
     * @param int $courseid
     * @return object or bool
     */
    protected static function find_course($courses, $courseid) {
        foreach ($courses as $course) {
            if ($course->course == $courseid) {
                return $course;
            }
        }

        return false;
    }

    /**
     * Order courses in learning path
     * (Valid) new course ids will simply be added in that position
     * Missing ones get deleted
     * @param int $pathid
     * @param array $courses of arrays {int courseid, int groupid}
     * @throws invalid_parameter_exception
     */
    public static function ordercourses($pathid, $courses) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::ordercourses_parameters(), ['pathid' => $pathid, 'courses' => $courses]);

        // get path
        if (!$path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']])) {
            throw new invalid_parameter_exception("Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);
        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);

        // Find any new ones and add them
        // Also make a list of courseids for delete phase.
        $courseids = [];
        foreach ($params['courses'] as $course) {
            $courseids[] = $course['courseid'];
            if (!$DB->record_exists('iomad_learningpathcourse', ['path' => $params['pathid'], 'course' => $course['courseid']])) {
                $companypaths->add_courses($path->id, [$course['courseid']], $course['groupid']);
            }
        }

        // Find any missing ones and delete them
        $oldcourses = $DB->get_records('iomad_learningpathcourse', ['path' => $params['pathid']]);
        foreach ($oldcourses as $oldcourse) {
            if (!in_array($oldcourse->course, $courseids)) {
                $companypaths->remove_courses($path->id, [$oldcourse->course]);
            }
        }

        // Work through courses.
        $sequence = 1;
        foreach ($params['courses'] as $course) {
            $oldcourse = $DB->get_record('iomad_learningpathcourse', ['path' => $params['pathid'], 'course' => $course['courseid']], '*', MUST_EXIST);

            // Update sequence.
            $oldcourse->groupid = $course['groupid'];
            $oldcourse->sequence = $sequence;
            $sequence++;
            $DB->update_record('iomad_learningpathcourse', $oldcourse);
        }

        $users = $DB->get_records('iomad_learningpathuser', ['pathid' => $params['pathid']]);
        if(!empty($users)){
            foreach ($users as $val) {
              $info = self::add_enroled($val->userid, $params['pathid']);
            }

        }
        return true;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function deletepath_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path'),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function deletepath_returns() {
        return new external_value(PARAM_BOOL, 'True if courses added correctly');
    }

    /**
     * Delete learning path
     * @param int $pathid
     * @throws invalid_parameter_exception
     */
    public static function deletepath($pathid) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::deletepath_parameters(), ['pathid' => $pathid]);

        // get path
        if (!$path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']])) {
            throw new invalid_parameter_exception("Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Get full list of prospective courses
        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);

        // Delete path
        $companypaths->deletepath($params['pathid']);

        return true;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function copypath_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path'),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function copypath_returns() {
        return new external_value(PARAM_BOOL, 'True if path copied correctly');
    }

    /**
     * Copy learning path
     * @param int $pathid
     * @throws invalid_parameter_exception
     */
    public static function copypath($pathid) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::copypath_parameters(), ['pathid' => $pathid]);

        // get path
        if (!$path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']])) {
            throw new invalid_parameter_exception("Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Get full list of prospective courses
        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);

        // Copy path
        $companypaths->copypath($params['pathid']);

        return true;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function getprospectiveusers_parameters() {
        return new external_function_parameters(
            array(
                'companyid' => new external_value(PARAM_INT, 'ID of Iomad Company'),
                'pathid' => new external_value(PARAM_INT, 'ID learning path'),
                'filter' => new external_value(PARAM_TEXT, 'Filter user list returned', VALUE_DEFAULT, ''),
                'profilefieldid' => new external_value(PARAM_INT, 'Filter by user profilefield', VALUE_DEFAULT, 0),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function getprospectiveusers_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                    'id' => new external_value(PARAM_INT, 'User ID'),
                    'fullname' => new external_value(PARAM_TEXT, 'User fullname'),
                    'email' => new external_value(PARAM_TEXT, 'User email'),
                )
            )
        );
    }

    /**
     * Get list of possible users
     * @param int $companyid
     * @param int $pathid
     * @param int $filter
     * @throws invalid_parameter_exception
     */
    public static function getprospectiveusers($companyid, $pathid, $filter, $profilefieldid) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::getprospectiveusers_parameters(),
            ['companyid' => $companyid, 'pathid' => $pathid, 'filter' => $filter, 'profilefieldid' => $profilefieldid]);

        // Find/validate company
        if (!$company = $DB->get_record('company', ['id' => $params['companyid']])) {
            throw new invalid_parameter_exception("Company with id = {$params['companyid']} does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Get lists of users
        $companypaths = new local_iomad_learningpath\companypaths($params['companyid'], $context);
        $users = $companypaths->get_prospective_users($params['pathid'], $params['filter'], $params['profilefieldid']);

        return $users;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function addusers_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path'),
                'userids' => new external_multiple_structure(new external_value(PARAM_INT, 'User ID'), 'List of user IDs to add'),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function addusers_returns() {
        return new external_value(PARAM_BOOL, 'True if users added correctly');
    }

    /**
     * Add users to learning path
     * @param int $pathid
     * @param array $userids
     * @throws invalid_parameter_exception
     */
    public static function addusers($pathid, $userids) {
        global $DB, $USER;

        // Validate params
        $params = self::validate_parameters(self::addusers_parameters(), ['pathid' => $pathid, 'userids' => $userids]);

        // get path
        if (!$path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']])) {
            throw new invalid_parameter_exception("Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        $sql = "SELECT me.*,lp.groupid,lg.duration
        FROM {iomad_learningpath} l
        JOIN {iomad_learningpathcourse} lp ON l.id = lp.path
        JOIN {iomad_learningpathgroup} lg ON lp.groupid = lg.id
        JOIN {enrol} me ON lp.course = me.courseid
        WHERE l.id = :pathid AND me.enrol = 'manual'  ORDER BY l.id ASC";
            $params_en = ['pathid' => $pathid ];
            $enrolments = $DB->get_records_sql($sql, $params_en);

            $setarray =[];
            $group = [];
            $enrolled = [];
            $enrolledInfo=[];
            $enrolledInfo = new stdClass;
            $status = false;
            $end="";

            foreach ($enrolments as $val) {

                if(!empty($setarray)){

                    if(!in_array($val->groupid, $setarray)){

                        $timeArray = explode(",", $end);
                        $lastTime = end($timeArray);
                        $startDate  = $lastTime;
                        $startDateSet = date('Y-m-d H:i:s',$lastTime);
                        $endDate = strtotime($startDateSet .' +'.$val->duration .' days');
                        $endT = ",".$endDate;
                    
                    }else{
                        foreach ($groups as $inf) {
                            if($inf["id"] == $val->groupid){
                                $startDate = $inf['start'];
                                $endDate = $inf['end'];
                            }
                        }
                    }

                }else{
                    $startDate = time();
                    $toDate = date('Y-m-d H:i:s',time());
                    $endDate = strtotime($toDate .' +'.$val->duration .' days');
                    $endT = ",".$endDate;
                }  

                    $duration = $val->duration;
                    $startTime =  $startDate;
                    $endTime =  $endDate;
                    $end .= $endT;
                    $setarray[] = $val->groupid;
                    $group['id'] = $val->groupid;  
                    $group['start'] = $startDate;  
                    $group['end'] = $endDate;  
                    $groups[]= $group;


                $info = $DB->get_record('user_enrolments', array('userid' => $userids[0], 'enrolid' => $val->id));
                $enrolled = new stdClass;
                if (empty($info)) {
                    $enrolled->userid = $userids[0];
                    $enrolled->enrolid = $val->id;
                    $enrolled->status = 0;
                    $enrolled->timestart = $startTime;
                    $enrolled->timeend = $endTime;
                    $enrolled->modifierid = $USER->id;
                    $enrolled->timecreated = time();
                    $enrolled->timemodified = time();
                    $DB->insert_record( 'user_enrolments', $enrolled );
                }else{

                    $enrolled->id = $info->id;
                    $enrolled->modifierid = $USER->id;
                    $enrolled->timeend = $endTime;
                    $enrolled->timemodified = time();
                    $DB->update_record('user_enrolments', $enrolled);

                }     

            }
        // Add users
        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);
        $companypaths->add_users($params['pathid'], $params['userids']);
        return true;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function getusers_parameters() {
        return new external_function_parameters(
            array(
                'companyid' => new external_value(PARAM_INT, 'ID of Iomad Company'),
                'pathid' => new external_value(PARAM_INT, 'ID learning path'),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function getusers_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                    'id' => new external_value(PARAM_INT, 'User ID'),
                    'fullname' => new external_value(PARAM_TEXT, 'User fullname'),
                    'email' => new external_value(PARAM_TEXT, 'User email'),
                )
            )
        );
    }

    /**
     * Get list of path users
     * @param int $companyid
     * @param int $pathid
     * @throws invalid_parameter_exception
     */
    public static function getusers($companyid, $pathid) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::getprospectiveusers_parameters(), ['companyid' => $companyid, 'pathid' => $pathid]);

        // Find/validate company
        if (!$company = $DB->get_record('company', ['id' => $params['companyid']])) {
            throw new invalid_parameter_exception("Company with id = {$params['companyid']} does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        // Get lists of users
        $companypaths = new local_iomad_learningpath\companypaths($params['companyid'], $context);
        $allusers = $companypaths->get_users($params['pathid']);

        // massage list
        $users = [];
        foreach ($allusers as $alluser) {
            $user = new stdClass;
            $user->id = $alluser->id;
            $user->fullname = $alluser->fullname;
            $user->email = $alluser->email;
            $users[] = $user;
        }

        return $users;
    }

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function removeusers_parameters() {
        return new external_function_parameters(
            array(
                'pathid' => new external_value(PARAM_INT, 'ID of Iomad Learning Path'),
                'userids' => new external_multiple_structure(new external_value(PARAM_INT, 'User IDs'), 'List of course IDs to remove'),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function removeusers_returns() {
        return new external_value(PARAM_BOOL, 'True if users removed correctly');
    }

    /**
     * Remove users from learning path
     * @param int $pathid
     * @param array $userids
     * @throws invalid_parameter_exception
     */
    public static function removeusers($pathid, $userids) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::removeusers_parameters(), ['pathid' => $pathid, 'userids' => $userids]);

        // get path
        if (!$path = $DB->get_record('iomad_learningpath', ['id' => $params['pathid']])) {
            throw new invalid_parameter_exception("Path with id = $pathid does not exist");
        }

        // Find/validate company
        $companyid = $path->company;
        if (!$company = $DB->get_record('company', ['id' => $companyid])) {
            throw new invalid_parameter_exception("Company with id = $companyid does not exist");
        }

        // Security
        $context = context_system::instance();
        self::validate_context($context);
        iomad::require_capability('local/iomad_learningpath:manage', $context, $companyid);

        $companypaths = new local_iomad_learningpath\companypaths($companyid, $context);
        $companypaths->delete_users($params['pathid'], $params['userids']);

        return true;
    }


    public static function learningpath_parameters() {
        return new external_function_parameters(
            array(
                'companyid' => new external_value(PARAM_INT, 'ID of Iomad Company'),
                 'userid' => new external_value(PARAM_INT, 'User ID'),
            )
        );
    }

    /**
     * Returns description of method result
     * @return external_description
     */
    public static function learningpath_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                    'id' => new external_value(PARAM_INT, 'ID'),
                    'name' => new external_value(PARAM_TEXT, 'Name'),
                    'companyId' => new external_value(PARAM_INT, 'Company id'),
                    'description' => new external_value(PARAM_TEXT, 'description'),
                    'enrolMethod' => new external_value(PARAM_INT, 'enrolMethod'),
                   // 'duration' => new external_value(PARAM_INT, 'duration'),
                    'img' => new external_value(PARAM_TEXT, 'img'),
                    'status' => new external_value(PARAM_INT, 'status'),
                    'stepDetails' => new external_multiple_structure(
                        new external_single_structure(
                                array(
                                    'stepId' => new external_value(PARAM_TEXT, 'step id'),
                                    'stepName' => new external_value(PARAM_TEXT, 'step name'),
                                    'duration' => new external_value(PARAM_INT, 'duration'),
                                    'courseDetails' => new external_multiple_structure(
                                        new external_single_structure(
                                                array(
                                                'courseId' => new external_value(PARAM_TEXT, 'courseName'),
                                                     'courseName' => new external_value(PARAM_TEXT, 'courseName'),
                                                     'sequence' => new external_value(PARAM_TEXT, 'sequence'),
                                                     'timeenrolled' => new external_value(PARAM_TEXT, 'timeenrolled'),
                                                    'timestarted' => new external_value(PARAM_TEXT, 'timestarted'),
                                                    'timecompleted' => new external_value(PARAM_TEXT, 'timecompleted'),
                                                    'enrolled' => new external_value(PARAM_INT, 'enrolled'),
                                                    'started' => new external_value(PARAM_INT, 'started'),
                                                    'completed' => new external_value(PARAM_INT, 'completed'),
                                                    'courseEnrolledTime' => new external_value(PARAM_TEXT, 'courseEnrolledTime'),
                                                    'courseStartTime' => new external_value(PARAM_TEXT, 'courseStartTime'),
                                                    'courseEndTime' => new external_value(PARAM_TEXT, 'courseEndTime')
                                                )
                                        )
                                )


                                )
                        )
                )
                    
                )
            )
        );
    }



    /**
     * Get list of possible users
     * @param int $companyid
     * @param int $pathid
     * @param int $filterPARAM_INT
     * @throws invalid_parameter_exception
     */
    public static function learningpath($companyid, $userid) {
        global $DB;



        // Validate params
        $params = self::validate_parameters(self::learningpath_parameters(),
            ['companyid' => $companyid, 'userid' => $userid]);
     
            $sql = "SELECT lp.*, lu.pathid, lu.userid
            FROM {iomad_learningpath} lp
            JOIN {iomad_learningpathuser} lu ON lp.id = lu.pathid
           WHERE lu.userid = :userid AND lp.company = :companyid AND lp.enrolmethod =:enrolmethod  ORDER BY lp.id ASC";
        $fs = get_file_storage();

        $params = ['userid' => $userid, 'companyid' => $companyid, 'enrolmethod' => 0];
        $path = $DB->get_records_sql($sql, $params);
          
            if (!empty($path)) {
            $list = [];
            $udetail = [];

            $context = context_system::instance();

            foreach ($path as $val) {
                $list = new stdClass;
                $list->id = $val->id;


                $thumb = $fs->get_file($context->id, 'local_iomad_learningpath', 'thumbnail', $val->id, '/', 'thumbnail.png');
                $val->linkedit = new \moodle_url('/local/iomad_learningpath/editpath.php', ['id' => $val->id]);

                if ($thumb) {
                    $linkthumbnail = \moodle_url::make_pluginfile_url_learningpath($thumb->get_contextid(), $thumb->get_component(), $thumb->get_filearea(),
                        $thumb->get_itemid(), $thumb->get_filepath(), $thumb->get_filename());
                } else {
                    $linkthumbnail = "";
                }

            $stepDetails =    $DB->get_records('iomad_learningpathgroup', ['learningpath' => $val->id]);
            $path = [];
            $paths= [];
                    foreach ($stepDetails as $step) {
                        $path = new stdClass;
                        $path->stepId = $step->id;
                        $path->stepName = $step->name;
                        $path->duration = $step->duration;
                        
                                $courseDetails = $DB->get_records('iomad_learningpathcourse', ['path' => $val->id,'groupid' => $step->id]);
                                $udetail = [];
                                $udetails=[];
                                

                                foreach ($courseDetails as $pro) {

                                    $courseInfo = $DB->get_record('course', ['id' => $pro->course]);
                                    $courseProgress = $DB->get_record('course_completions', ['id' => $pro->course, 'userid' => $userid]);

                                    $sql_en = "SELECT u.*
                                    FROM {enrol} e
                                    JOIN {user_enrolments} u ON e.id = u.enrolid
                                   WHERE e.courseid = :courseid AND u.userid = :userid AND u.status = 0";
                                           $params_en = ['courseid' => $pro->course, 'userid' => $userid];
                                           $enrolledinfo = $DB->get_record_sql($sql_en, $params_en);

                                           if(!empty($enrolledinfo)){
                                            $timeenrolled = 1;
                                            $timeStart= ($enrolledinfo->timestart != 0) ? date('Y-m-d H:i:s',$enrolledinfo->timestart) : 0; 
                                            $timeEnd = ($enrolledinfo->timeend != 0) ? date('Y-m-d H:i:s',$enrolledinfo->timeend) : 0; 
                                            $timeCreated = ($enrolledinfo->timecreated != 0) ? date('Y-m-d H:i:s',$enrolledinfo->timecreated) : 0; 
                                           }else{
                                            $timeenrolled = 0;
                                            $timeStart= 0;
                                            $timeEnd = 0;
                                            $timeCreated = 0;
                                           }
                                           

                                    $udetail = new stdClass;
                                    $udetail->courseId = $pro->course;
                                    $udetail->courseName = $courseInfo->fullname;
                                    $udetail->sequence = $pro->sequence;
                                    $udetail->timeenrolled = $courseProgress->timeenrolled;
                                    $udetail->timestarted = $courseProgress->timestarted;
                                    $udetail->timecompleted = $courseProgress->timecompleted;

                                    $udetail->courseEnrolledTime = $timeCreated;
                                    $udetail->courseStartTime = $timeStart;
                                    $udetail->courseEndTime = $timeEnd;

                                    $udetail->enrolled = $timeenrolled;
                                    $udetail->started = ($courseProgress->timestarted != 0) ?  1 : 0 ;
                                   // $udetail->completed = ($courseProgress->timecompleted != 0) ? 1 : 0 ;
                                    $completed = \core_completion\progress::get_course_progress_percentage($courseInfo, $userid);
                                    $udetail->completed = ($completed == 100) ? 1 : 0 ;
                                    $udetails[] = $udetail;

                                }
                        $path->courseDetails= $udetails;       
                        $paths[] = $path;
                    }
                $list->stepDetails = $paths;
                $list->name = $val->name;
                $list->companyId = $val->company;
                $list->description = strip_tags($val->description);
                $list->enrolMethod = $val->enrolmethod;
                $list->status = $val->active;
                $list->img = $linkthumbnail;
                $lists[] = $list;
            }

        }
            $sql_openaccess = "SELECT lp.*
            FROM {iomad_learningpath} lp
           WHERE lp.company = :companyid AND lp.enrolmethod =:enrolmethod  ORDER BY lp.id ASC";

            $params_op = ['companyid' => $companyid, 'enrolmethod' => 1];
            $path_openaccess = $DB->get_records_sql($sql_openaccess, $params_op);

            if (!$path && !$path_openaccess) {
                throw new invalid_parameter_exception("Company with company_id = {$params['companyid']} or userid ={$userid} does not exist");
            }

            $list_op = [];
            $udetail_op = [];
            foreach ($path_openaccess as $val_op) {
                $list_op = new stdClass;
                $list_op->id = $val_op->id;


                $thumb = $fs->get_file($context->id, 'local_iomad_learningpath', 'thumbnail', $val_op->id, '/', 'thumbnail.png');
                $val_op->linkedit = new \moodle_url('/local/iomad_learningpath/editpath.php', ['id' => $val_op->id]);

                if ($thumb) {
                    $linkthumbnail_op = \moodle_url::make_pluginfile_url_learningpath($thumb->get_contextid(), $thumb->get_component(), $thumb->get_filearea(),
                        $thumb->get_itemid(), $thumb->get_filepath(), $thumb->get_filename());
                } else {
                    $linkthumbnail_op = "";
                }
                
            $stepDetails_op =    $DB->get_records('iomad_learningpathgroup', ['learningpath' => $val_op->id]);
            $path_op = [];
            $paths_op= [];
                    foreach ($stepDetails_op as $step_op) {
                        $path_op = new stdClass;
                        $path_op->stepId = $step_op->id;
                        $path_op->stepName = $step_op->name;
                        $path_op->duration = $step_op->duration;
                        
                                $courseDetails_op = $DB->get_records('iomad_learningpathcourse', ['path' => $val_op->id,'groupid' => $step_op->id]);
                                $udetail_op = [];
                                $udetails_op=[];
                                

                                foreach ($courseDetails_op as $pro_op) {

                                    $courseInfo_op = $DB->get_record('course', ['id' => $pro_op->course]);
                                    $courseProgress_op = $DB->get_record('course_completions', ['id' => $pro_op->course, 'userid' => $userid]);

                                    $sql_en_op = "SELECT u.*
                                    FROM {enrol} e
                                    JOIN {user_enrolments} u ON e.id = u.enrolid
                                   WHERE e.courseid = :courseid AND u.userid = :userid AND u.status = 0";
                                           $params_en_op = ['courseid' => $pro_op->course, 'userid' => $userid];
                                           $enrolledinfo_op = $DB->get_record_sql($sql_en_op, $params_en_op);

                                           if(!empty($enrolledinfo_op)){
                                            $timeenrolled_op = 1;
                                            $timeStart_op= ($enrolledinfo_op->timestart != 0) ? date('Y-m-d H:i:s',$enrolledinfo_op->timestart) : 0;
                                            $timeEnd_op = ($enrolledinfo_op->timeend != 0) ? date('Y-m-d H:i:s',$enrolledinfo_op->timeend) : 0; 
                                            $timeCreated_op = ($enrolledinfo_op->timecreated != 0) ? date('Y-m-d H:i:s',$enrolledinfo_op->timecreated) : 0; 
                                           }else{
                                            $timeenrolled_op = 0;
                                            $timeStart_op= 0;
                                            $timeEnd_op = 0;
                                            $timeCreated_op = 0;
                                           }                                 

                                    $udetail_op = new stdClass;
                                    $udetail_op->courseId = $pro_op->course;
                                    $udetail_op->courseName = $courseInfo_op->fullname;
                                    $udetail_op->sequence = $pro_op->sequence;
                                    $udetail_op->timeenrolled = $courseProgress_op->timeenrolled;
                                    $udetail_op->timestarted = $courseProgress_op->timestarted;
                                    $udetail_op->timecompleted = $courseProgress_op->timecompleted;
                                    $udetail_op->enrolled = $timeenrolled_op;

                                    $udetail_op->courseEnrolledTime = $timeCreated_op;
                                    $udetail_op->courseStartTime = $timeStart_op;
                                    $udetail_op->courseEndTime = $timeEnd_op;

                                    $udetail_op->started = ($courseProgress_op->timestarted != 0) ?  1 : 0 ;
                                   // $udetail->completed = ($courseProgress->timecompleted != 0) ? 1 : 0 ;
                                    $completed_op = \core_completion\progress::get_course_progress_percentage($courseInfo_op, $userid);
                                    $udetail_op->completed = ($completed_op == 100) ? 1 : 0 ;
                                    $udetails_op[] = $udetail_op;

                                }
                        $path_op->courseDetails= $udetails_op;       
                        $paths_op[] = $path_op;
                    }
                $list_op->stepDetails = $paths_op;
                $list_op->name = $val_op->name;
                $list_op->companyId = $val_op->company;
                $list_op->description = strip_tags($val_op->description);
                $list_op->enrolMethod = $val_op->enrolmethod;
                $list_op->status = $val_op->active;
                $list_op->img = $linkthumbnail_op;
                $lists[] = $list_op;
            }


        return $lists;
    }


    public static function enrolled_parameters() {
        return new external_function_parameters(
            array(
                 'userid' => new external_value(PARAM_INT, 'User ID'),
                 'pathid' => new external_value(PARAM_INT, 'Path ID')
            )
        );
    }


    public static function enrolled_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                     'status' => new external_value(PARAM_BOOL, 'Status'),
                )
            )
        );
    }
      /**
     * Get list of possible users
     * @param int $companyid
     * @param int $pathid
     * @param int $filterPARAM_INT
     * @throws invalid_parameter_exception
     */
    public static function enrolled($userid, $pathid) {
        global $DB;
        
        // Validate params
        $params = self::validate_parameters(self::enrolled_parameters(),
            ['userid' => $userid, 'pathid' => $pathid]);

            $sql = "SELECT me.*,lp.groupid,lg.duration
            FROM {iomad_learningpath} l
            JOIN {iomad_learningpathcourse} lp ON l.id = lp.path
            JOIN {iomad_learningpathgroup} lg ON lp.groupid = lg.id
            JOIN {enrol} me ON lp.course = me.courseid
            WHERE l.id = :pathid AND me.enrol = 'manual'  ORDER BY l.id ASC";
            $params_en = ['pathid' => $pathid ];
            $enrolments = $DB->get_records_sql($sql, $params_en);
            
            if (!$enrolments) {
                throw new invalid_parameter_exception("Company with pathid = {$params['pathid']} does not exist");
            }
            $setarray =[];
            $group = [];
            $enrolled = [];
            $enrolledInfo=[];
            $enrolledInfo = new stdClass;
            $status = false;
            $end="";
                    foreach ($enrolments as $val) {               
                    if(!empty($setarray)){

                        if(!in_array($val->groupid, $setarray)){

                            $timeArray = explode(",", $end);
                            $lastTime = end($timeArray);

                            $startDate  = $lastTime;
                            $startDateSet = date('Y-m-d H:i:s',$lastTime);
                            $endDate = strtotime($startDateSet .' +'.$val->duration .' days');
                            $endT = ",".$endDate;
                        
                        }else{
                            foreach ($groups as $inf) {
                                if($inf["id"] == $val->groupid){
                                    $startDate = $inf['start'];
                                    $endDate = $inf['end'];
                                }
                            }
                    }
                    }else{
                        $startDate = time();
                        $toDate = date('Y-m-d H:i:s',time());
                        $endDate = strtotime($toDate .' +'.$val->duration .' days');
                        $endT = $endDate;
                    }  

                    

                    $duration = $val->duration;
                    $startTime =  $startDate;
                    $endTime =  $endDate;
                    $end .= $endT;
                    $setarray[] = $val->groupid;
                    $group['id'] = $val->groupid;  
                    $group['start'] = $startDate;  
                    $group['end'] = $endDate;  
                    $groups[]= $group;
                                    $info = $DB->get_record('user_enrolments', array('userid' => $userid, 'enrolid' => $val->id));
                                    $completion = $DB->get_record('course_completions', array('userid' => $userid, 'course' => $val->courseid));
                                    $enrolled = new stdClass;
                                    if (empty($info)) {
                                        $enrolled->userid = $userid;
                                        $enrolled->enrolid = $val->id;
                                        $enrolled->status = 0;
                                        $enrolled->timestart = $startTime;
                                        $enrolled->timeend = $endTime;
                                        $enrolled->modifierid = $userid;
                                        $enrolled->timecreated = time();
                                        $enrolled->timemodified = time();
                                        $saveData = $DB->insert_record( 'user_enrolments', $enrolled );
                                        if (empty($completion) && $saveData) {
                                            $courseEnrolled = new stdClass;
                                            $courseEnrolled->userid = $userid;
                                            $courseEnrolled->course = $val->courseid;
                                            $courseEnrolled->timeenrolled = time();
                                            $DB->insert_record( 'course_completions', $courseEnrolled );
                                            $status = true; 
                                        }     
                                    }else{
                                        $enrolled->id = $info->id;
                                        $enrolled->modifierid = $userid;
                                        $enrolled->timeend = $endTime;
                                        $enrolled->timemodified = time();
                                        $DB->update_record('user_enrolments', $enrolled);
                                        $status = true; 
                                    }
                                }

                                $enrolledInfo->status = $status;
                                $details[] = $enrolledInfo;
                            return $details;
                        }

            public static function add_enroled($userid, $pathid) {
            global $DB;

                $sql = "SELECT me.*,lp.groupid,lg.duration
                FROM {iomad_learningpath} l
                JOIN {iomad_learningpathcourse} lp ON l.id = lp.path
                JOIN {iomad_learningpathgroup} lg ON lp.groupid = lg.id
                JOIN {enrol} me ON lp.course = me.courseid
                WHERE l.id = :pathid AND me.enrol = 'manual'  ORDER BY l.id ASC";
                $params_en = ['pathid' => $pathid ];
                $enrolments = $DB->get_records_sql($sql, $params_en);
                
                if (!$enrolments) {
                    return true;
                }
                $setarray =[];
                $group = [];
                $enrolled = [];
                //$enrolledInfo=[];
                $enrolledInfo = new stdClass;
                $status = false;
                $end="";
                        foreach ($enrolments as $val) {               
                        if(!empty($setarray)){

                            if(!in_array($val->groupid, $setarray)){

                                $timeArray = explode(",", $end);
                                $lastTime = end($timeArray);

                                $startDate  = $lastTime;
                                $startDateSet = date('Y-m-d H:i:s',$lastTime);
                                $endDate = strtotime($startDateSet .' +'.$val->duration .' days');
                                $endT = ",".$endDate;
                            
                            }else{
                                foreach ($groups as $inf) {
                                    if($inf["id"] == $val->groupid){
                                        $startDate = $inf['start'];
                                        $endDate = $inf['end'];
                                    }
                                }
                        }
                        }else{
                            $startDate = time();
                            $toDate = date('Y-m-d H:i:s',time());
                            $endDate = strtotime($toDate .' +'.$val->duration .' days');
                            $endT = $endDate;
                        }  

                        

                        $duration = $val->duration;
                        $startTime =  $startDate;
                        $endTime =  $endDate;
                        $end .= $endT;
                        $setarray[] = $val->groupid;
                        $group['id'] = $val->groupid;  
                        $group['start'] = $startDate;  
                        $group['end'] = $endDate;  
                        $groups[]= $group;
                                        $info = $DB->get_record('user_enrolments', array('userid' => $userid, 'enrolid' => $val->id));
                                        $completion = $DB->get_record('course_completions', array('userid' => $userid, 'course' => $val->courseid));
                                        $enrolled = new stdClass;
                                        if (empty($info)) {
                                            $enrolled->userid = $userid;
                                            $enrolled->enrolid = $val->id;
                                            $enrolled->status = 0;
                                            $enrolled->timestart = $startTime;
                                            $enrolled->timeend = $endTime;
                                            $enrolled->modifierid = $userid;
                                            $enrolled->timecreated = time();
                                            $enrolled->timemodified = time();
                                            $saveData = $DB->insert_record( 'user_enrolments', $enrolled );
                                            if (empty($completion) && $saveData) {
                                                $courseEnrolled = new stdClass;
                                                $courseEnrolled->userid = $userid;
                                                $courseEnrolled->course = $val->courseid;
                                                $courseEnrolled->timeenrolled = time();
                                                $DB->insert_record( 'course_completions', $courseEnrolled );
                                                $status = true; 
                                            }     
                                        }else{
                                            $enrolled->id = $info->id;
                                            $enrolled->modifierid = $userid;
                                            $enrolled->timeend = $endTime;
                                            $enrolled->timemodified = time();
                                            $DB->update_record('user_enrolments', $enrolled);
                                            $status = true; 
                                        }
                                    }

                                    $enrolledInfo->status = $status;
                                    $details[] = $enrolledInfo;
                                return $details;
        }

}

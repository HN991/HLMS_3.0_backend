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

class local_learning_path_external extends external_api {

  /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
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
                    'duration' => new external_value(PARAM_INT, 'duration'),
                   // 'stepCount' => new external_value(PARAM_INT, 'step_count'),
                    'img' => new external_value(PARAM_TEXT, 'img'),
                    'status' => new external_value(PARAM_INT, 'status'),
                    'stepDetails' => new external_multiple_structure(
                        new external_single_structure(
                                array(
                                    'stepName' => new external_value(PARAM_TEXT, 'step name'),
                                    'description' => new external_value(PARAM_TEXT, 'description'),
                                    'stepsOrder' => new external_value(PARAM_INT, 'steps_order'),
                                    'duration' => new external_value(PARAM_INT, 'duration'),
                                    'completionMethods' => new external_value(PARAM_INT, 'completion_methods'),
                                    'completionData' => new external_value(PARAM_TEXT, 'completion_data'),


                                    'userProgress' => new external_multiple_structure(
                                        new external_single_structure(
                                                array(
                                                    'progress' => new external_value(PARAM_TEXT, 'progress'),
                                                    'status' => new external_value(PARAM_INT, 'status'),
                                                    'completedtime' => new external_value(PARAM_TEXT, 'completedtime')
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
     
            if (!$path = $DB->get_records('learning_paths', ['company_id' => $params['companyid']])) {
                throw new invalid_parameter_exception("Company with company_id = {$params['companyid']} does not exist");
            }
    
            $lpath = new local_learning_path_external();
            $list = [];
            $udetail = [];
            foreach ($path as $val) {
                $list = new stdClass;
                $list->id = $val->id;
            $stepDetails =    $DB->get_records('learning_path_steps', ['learning_path' => $val->id]);
            $path = [];
            $paths= [];
                    foreach ($stepDetails as $step) {
                        $path = new stdClass;
                        $path->stepName = $step->name;
                        $path->description = $step->description;
                        $path->stepsOrder = $step->steps_order;
                        $path->duration = $step->duration;
                        $path->completionMethods = $step->completion_methods;
                        $path->completionData = $step->completion_data;
                       
                        
                                $userprogress = $DB->get_records('learning_path_progress', ['learning_path' => $val->id, 'userid' => $userid, 'stepid' => $step->id]);
                                $udetail = [];
                                $udetails=[];
                                foreach ($userprogress as $pro) {

                                    $udetail = new stdClass;
                                    $udetail->progress = $pro->progress;
                                    $udetail->status = $pro->status;
                                    $udetail->completedtime = $pro->completedtime;
                                    $udetails[] = $udetail;

                                }
                        $path->userProgress= $udetails;       
                        $paths[] = $path;
                    }
                $list->stepDetails = $paths;
                $list->name = $val->name;
                $list->companyId = $val->company_id;
                $list->description = $val->description;
                $list->enrolMethod = $val->enrol_method;
                $list->duration = $val->duration;
                $list->stepCount = $val->step_count;
                $list->status = $val->status;
                $list->img = "";

                $lists[] = $list;
            }
        return $lists;
    }

}

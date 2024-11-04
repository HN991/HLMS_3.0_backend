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

class local_iomad_socialwall_external extends external_api {

    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function like_parameters() {
        return new external_function_parameters(
            array(
                'companyid' => new external_value(PARAM_INT, 'Company id'),
                'userid' => new external_value(PARAM_INT, 'User id'),
                'postid' => new external_value(PARAM_INT, 'Post id')
            )
        );
    }


    public static function like_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                     'status' => new external_value(PARAM_BOOL, 'Status'),
                )
            )
        );
    }

    /**
     * socialwall like
     * @param int $userid
     * @param int $postid
     * @param int $companyid
     * @throws invalid_parameter_exception
     */
    public static function like($companyid, $userid, $postid) {
        global $DB,$USER;

        // Validate params
        $params = self::validate_parameters(self::like_parameters(), ['companyid' => $companyid, 'userid' => $userid, 'postid' => $postid]);

        // Find the learning path.
        if (!$path = $DB->get_record('local_social_wall_post', array('id' => $params['postid']))) {
            throw new invalid_parameter_exception("Socialwall Post with id = $postid does not exist");
        }

        $department = $DB->get_record('department', array('company' => $companyid, 'name' => $USER->department));
        $exdata = $DB->get_record("local_social_wall_post_like", ["postid" => $postid, "created_by" => $userid]);
        $status = false;
        $likeArry = new stdClass;
        if ($exdata) {
            $status = false;
        }else{
            $data = new stdClass();
            $data->postid = $postid;
            $data->node = $department->id;
            $data->likes = 1;
            $data->created_by = $userid;
            $data->created = time();
            $data->updated = time();
           
            $rep = $DB->insert_record('local_social_wall_post_like', $data);
            if ($rep) {
                $status = true;
            } else {
                $status = false;
            }
        } 
        $likeArry->status = $status;
        $details[] = $likeArry;
        return $details;
    }

     /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function unlike_parameters() {
        return new external_function_parameters(
            array(
                'userid' => new external_value(PARAM_INT, 'User id'),
                'postid' => new external_value(PARAM_INT, 'Post id')
            )
        );
    }


    public static function unlike_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                     'status' => new external_value(PARAM_BOOL, 'Status'),
                )
            )
        );
    }

    /**
     * socialwall unlike
     * @param int $userid
     * @param int $postid
     * @throws invalid_parameter_exception
     */
    public static function unlike($userid, $postid) {
        global $DB,$USER;

        // Validate params
        $params = self::validate_parameters(self::unlike_parameters(), ['userid' => $userid, 'postid' => $postid]);

        // Find the learning path.
        if (!$path = $DB->get_record('local_social_wall_post', array('id' => $params['postid']))) {
            throw new invalid_parameter_exception("Socialwall Post with id = $postid does not exist");
        }
        $exdata = $DB->get_record("local_social_wall_post_like", ["postid" => $postid, "created_by" => $userid]);
        $unlikeArry = new stdClass;

        if (empty($exdata)) {
            $status = false;
        }else{
            $rep = $DB->delete_records('local_social_wall_post_like', ["postid" => $postid, "created_by" => $userid]);

            if ($rep) {
                $status = true;
            } else {
                $status = false;
            }
        } 
        $unlikeArry->status = $status;
        $details[] = $unlikeArry;
        return $details;
    }


    public static function createcomment_parameters() {
        return new external_function_parameters(
            array(
                'userid' => new external_value(PARAM_INT, 'User id'),
                'postid' => new external_value(PARAM_INT, 'Post id'),
                'comment' => new external_value(PARAM_TEXT, 'Comment')
            )
        );
    }


    public static function createcomment_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                     'status' => new external_value(PARAM_BOOL, 'Status'),
                )
            )
        );
    }

    /**
     * socialwall create comment
     * @param int $userid
     * @param int $postid
     * @param int $comment
     * @throws invalid_parameter_exception
     */
    public static function createcomment($userid, $postid, $comment) {
        global $DB,$USER;

        // Validate params
        $params = self::validate_parameters(self::createcomment_parameters(), ['userid' => $userid, 'postid' => $postid, 'comment' => $comment]);

        // Find the learning path.
        if (!$path = $DB->get_record('local_social_wall_post', array('id' => $params['postid']))) {
            throw new invalid_parameter_exception("Socialwall Post with id = $postid does not exist");
        }

        $department = $DB->get_record('department', array('name' => $USER->department));
        $status = false;
        $createObj = new stdClass;

        $data = new stdClass();
        $data->postid = $postid;
        $data->node = $department->id;
        $data->comment = $comment;
        $data->created_by = $userid;
        $data->created = time();
        $data->updated = time();
        $rep = $DB->insert_record('local_social_wall_postcommnt', $data);
            if ($rep) {
                $status = true;
            } else {
                $status = false;
            }
        $createObj->status = $status;
        $details[] = $createObj;
        return $details;
    }

    public static function deletecomment_parameters() {
        return new external_function_parameters(
            array(
                'userid' => new external_value(PARAM_INT, 'User id'),
                'commentid' => new external_value(PARAM_INT, 'Comment id')
            )
        );
    }


    public static function deletecomment_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                     'status' => new external_value(PARAM_BOOL, 'Status'),
                )
            )
        );
    }

    /**
     * socialwall delete comment
     * @param int $userid
     * @param int $commentid
     * @throws invalid_parameter_exception
     */
    public static function deletecomment($userid, $commentid) {
        global $DB;

        // Validate params
        $params = self::validate_parameters(self::deletecomment_parameters(), ['userid' => $userid, 'commentid' => $commentid]);

        // Find the learning path.
        if (!$comment = $DB->get_record('local_social_wall_postcommnt', array('id' => $params['commentid']))) {
            throw new invalid_parameter_exception("Socialwall Comment with id = $commentid does not exist");
        }
        $commentObj = new stdClass;
        $data = $DB->get_record("local_social_wall_postcommnt", ["id" => $commentid, "created_by" => $userid]);
        if ($data) {
            $status = $DB->delete_records('local_social_wall_postcommnt', ["id" => $commentid]);
        } else {
            $status = false;
        }
        $commentObj->status = $status;
        $details[] = $commentObj;
        return $details;
    }


    public static function updatecomment_parameters() {
        return new external_function_parameters(
            array(
                'userid' => new external_value(PARAM_INT, 'User id'),
                'commentid' => new external_value(PARAM_INT, 'Comment id'),
                'comment' => new external_value(PARAM_TEXT, 'Comment')
            )
        );
    }


    public static function updatecomment_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                     'status' => new external_value(PARAM_BOOL, 'Status'),
                )
            )
        );
    }

    /**
     * socialwall create comment
     * @param int $userid
     * @param int $postid
     * @param int $comment
     * @throws invalid_parameter_exception
     */
    public static function updatecomment($userid, $commentid, $comment) {
        global $DB,$USER;

        // Validate params
        $params = self::validate_parameters(self::updatecomment_parameters(), ['userid' => $userid, 'commentid' => $commentid, 'comment' => $comment]);

        // Find the learning path.
        if (!$path = $DB->get_record('local_social_wall_postcommnt', array('id' => $params['commentid'], 'created_by' => $params['userid']))) {
            throw new invalid_parameter_exception("Socialwall post comment with id = $commentid does not exist");
        }

        $status = false;
        $createObj = new stdClass;
        $data = new stdClass();
        $data->id = $commentid;
        $data->comment = $comment;
        $data->updated = time();
        $rep = $DB->update_record('local_social_wall_postcommnt', $data);
            if ($rep) {
                $status = true;
            } else {
                $status = false;
            }
        $createObj->status = $status;
        $details[] = $createObj;
        return $details;
    }

    public static function getcomment_parameters() {
        return new external_function_parameters(
            array(
                'postid' => new external_value(PARAM_INT, 'Post id')
            )
        );
    }


    public static function getcomment_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                    'LikeCount' => new external_value(PARAM_TEXT, 'Name'),
                    'likeInfo' => new external_multiple_structure(
                        new external_single_structure(
                                array(
                                    'id' => new external_value(PARAM_INT, 'step id'),
                                    'likes' => new external_value(PARAM_INT, 'step name'),
                                    'userId' => new external_value(PARAM_INT, 'duration'),
                                    'userId' => new external_value(PARAM_TEXT, 'duration'),
                                    'time' => new external_value(PARAM_TEXT, 'duration')
                                )
                        )
                                ),
                    'commentList' => new external_multiple_structure(
                        new external_single_structure(
                                array(
                                    'id' => new external_value(PARAM_INT, 'step id'),
                                    'postid' => new external_value(PARAM_INT, 'step name'),
                                    'userId' => new external_value(PARAM_INT, 'duration'),
                                    'name' => new external_value(PARAM_TEXT, 'duration'),
                                    'comment' => new external_value(PARAM_TEXT, 'duration'),
                                    'time' => new external_value(PARAM_TEXT, 'duration')
                                )
                        )
                )
                    
                )
            )
        );
    }

    /**
     * socialwall like
     * @param int $userid
     * @param int $postid
     * @param int $companyid
     * @throws invalid_parameter_exception
     */
    public static function getcomment($postid) {
        global $DB,$USER;

        // Validate params
        $params = self::validate_parameters(self::getcomment_parameters(), ['postid' => $postid]);

        // Find the learning path.
        if (!$path = $DB->get_record('local_social_wall_post', array('id' => $params['postid']))) {
            throw new invalid_parameter_exception("Socialwall Post with id = $postid does not exist");
        }

        $sql = "SELECT co.*, u.firstname, u.lastname
          FROM {local_social_wall_postcommnt} co
          inner JOIN {user} u ON co.created_by = u.id
         WHERE co.postid = :postid ORDER BY co.id ASC";
            $params_co = ['postid' => $postid ];
            $comments = $DB->get_records_sql($sql, $params_co);
        $likes = $DB->get_records("local_social_wall_post_like", ["postid" => $postid]);


        $commentDetails=[];
        $likeDetails = [];
        $commentInfo=[];
        $details= new stdClass;
        foreach ($comments as $val) {
            $comment = new stdClass;
            $comment->id = $val->id;
            $comment->postid = $val->postid;
            $comment->name = $val->firstname." ".$val->lastname;

            $comment->comment = $val->comment;
            $comment->userId = $val->created_by;
            $comment->time =  date('Y-m-d H:i:s',$val->created);
            $commentDetails[] = $comment;
        }
        foreach ($likes as $val) {
            $like = new stdClass;
            $like->id = $val->id;
            $like->likes = $val->likes;
            $like->userId = $val->created_by;
            $like->time =  date('Y-m-d H:i:s',$val->created);
            $likeDetails[] = $like;
        }
        $details->LikeCount= count($likes); 
        $details->likeInfo= $likeDetails;      
        $details->commentList= $commentDetails;       
        $commentInfo[] = $details;
        return $commentInfo;
    }

    public static function profileimage_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                    'userid' => new external_value(PARAM_INT, 'User id'),
                    'userpic' => new external_value(PARAM_TEXT, 'User image'),
                    'postInfo' => new external_multiple_structure(
                        new external_single_structure(
                                array(
                                    'postid' => new external_value(PARAM_INT, 'step id'),
                                    'image' => new external_value(PARAM_TEXT, 'step name')
                                )
                        )
                    )
                    
                )
            )
        );
    }

    public static function profileimage_parameters() {
        return new external_function_parameters(
            array(
                'userid' => new external_value(PARAM_INT, 'User id'),
            )
        );
    }

    public static function profileimage($userid) {
        global $DB,$PAGE;
        $params = self::validate_parameters(self::profileimage_parameters(), ['userid' => $userid]);
        $userDetails = $DB->get_record('user', array('id' => $params['userid']));
        if (!$userDetails) {
            throw new invalid_parameter_exception("User id = $userid does not exist");
        }
        $data = new stdClass;
        $context =context_system::instance();
        $fs = get_file_storage();
        $images = [];
        $array =[];
        $userpicture = new user_picture($userDetails);
        $userpicture->size = 1; 
        $profileimageurl = $userpicture->get_url($PAGE);
       
        $postDetails = $DB->get_records('local_social_wall_post', array('created_by' => $params['userid'], 'mimetype' => 'image' ));
       
        if(!empty($postDetails)){

            foreach ($postDetails as $info) {
             $files = $fs->get_area_files(1, 'local_socialwall', 'socialwall', $info->id, 'sortorder', false);
             $files = array_values($files);
             $url = '';
             $inf = new stdClass;
            foreach ($files as $file) {
                $url = moodle_url::make_pluginfile_url_socialwall($context->id, 'local_socialwall', 'socialwall', $file->get_itemid(), $file->get_filepath(), $file->get_filename());
                $inf->image = $url;
                $inf->postid = $info->id;
                $array[]= $inf;
            } 
        }
        }

        $data->userid = $userid;
        $data->postInfo = $array;
        $data->userpic = $profileimageurl->out(false);
        $images[] = $data;
        return $images;
    }

    public static function socialwallimage_returns() {
        return new external_multiple_structure(
            new external_single_structure(
                array(
                    'postid' => new external_value(PARAM_INT, 'post id'),
                    'image' => new external_value(PARAM_TEXT, 'post image')
                )
            )
        );
    }

    public static function  socialwallimage_parameters() {
        return new external_function_parameters(
            array(
                'postid' => new external_value(PARAM_INT, 'Post id'),
            )
        );
    }

    public static function socialwallimage($postid) {
        global $DB,$PAGE;
        $params = self::validate_parameters(self::socialwallimage_parameters(), ['postid' => $postid]);
        $context =context_system::instance();
        $fs = get_file_storage();
        $files = $fs->get_area_files(1, 'local_socialwall', 'socialwall', $postid, 'sortorder', false);
        $files = array_values($files);
        $url = '';
        $array =[];
        foreach ($files as $file) {
            $url = moodle_url::make_pluginfile_url_socialwall($context->id, 'local_socialwall', 'socialwall', $file->get_itemid(), $file->get_filepath(), $file->get_filename());
            $array[]=["image"=>$url,"postid"=>$postid];
        }
       return $array;
    }


}

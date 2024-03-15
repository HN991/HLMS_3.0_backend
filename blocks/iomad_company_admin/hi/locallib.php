<?php
/**
 * Created by IntelliJ IDEA.
 * User: dryize
 * Date: 8/14/14
 * Time: 10:38 AM
 */

/**
 * Local stuff for hierarchy plugin.
 *
 * @package    local_hierarchy
 * @copyright  2014 onwards Prabath Perera (dryize@gmail.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


defined('MOODLE_INTERNAL') || die;


function get_node_by_user($userid){
    global $DB, $LOGGER;
    $cohort = $DB->get_record('cohort_members', array('userid'=>$userid),'*',IGNORE_MULTIPLE);
    if($cohort===false) return false;
    return $DB->get_record('hierarchy_node', array('reference'=>$cohort->cohortid));
}

function get_parent_node($node){
    global $DB;
    return $DB->get_record("hierarchy_node",array("id"=>$node->parent));
}
//9,1
function is_parent_node($parentid,$child){
    if(!is_object($child)){
        $child = hierarchy_get_node($child);
    }
    while(($tmp=get_parent_node($child))!==false){
        if($tmp->id == $parentid){
            return true;
        } else {
            $child = hierarchy_get_node($tmp->id);
        }
    }
    return false;
}

function hierarchy_gen_abbrevation($name){
    $list = explode(' ', $name);
    $abb = '';
    foreach ($list as $word){
        if($word != 'and' && $word != '&'){
            $abb .= strtoupper(substr($word,0,1));
        }
    }

    $abb = $result = preg_replace("/[^A-Z]+/", "", $abb);
    return substr($abb,0,3);
}

function hierarchy_get_top_node(){
    global $DB;
    return $DB->get_record('hierarchy_node', ['parent' => 0]);
}
function hierarchy_update_from_csv($targetPath,$update){
    global $DB, $CFG, $LOGGER;

    if(!$update) {
        hierarchy_clear_all();
    }
    $row = 1;
    $ukey = 'idnumber';
    $count = 0;
    $processed = 0;
    $nodecount = 0;
    if (($handle = fopen($targetPath, "r")) !== FALSE) {

        //read header
        $data = fgetcsv($handle, 0, ",");
        $top = hierarchy_get_top_node();

        if(!$top || !$data){
            //echo "fail 2";
            return false;
        }

        $data[0] = strtolower($data[0]);

        $paramInt = false;
        switch ($data[0]){
            case 'employee id': $ukey = 'idnumber';
                $paramInt = true;
                break;
            case 'email': $ukey = 'email';
                break;
            case 'username': $ukey = 'username';
                break;
        }


        $departments[strtolower($top->label)] = $top;

        while (($parts = fgetcsv($handle)) !== FALSE) {

            $parts = clean_param_array($parts ,PARAM_TEXT);
            $uid = array_shift($parts);
            $parts = preg_replace("/[^A-Za-z0-9 :-]/", '', $parts);



            $abbreviations =[];
            $tmpparts=[];
            if(count($parts)>2){
                for($i=0;$i < count($parts);$i++){
                    $abbreviations[] =$parts[$i];
                    $i++;
                    $tmpparts[] =$parts[$i];
                }
                $parts =$tmpparts;
            }
            $dep = strtolower(implode('::', $parts));
            if(empty($dep)) continue;

            if(!array_key_exists($dep, $departments)) {
                $path = strtolower($top->label);

                foreach ($parts as $key=>$part) {

                 //   $LOGGER->debug('$part'.json_encode($part));
                    if (empty(trim($part))) break;
                    if (!array_key_exists("{$path}::{$part}", $departments) ) {

                    //    $LOGGER->debug("Creating Node: {$part}");

                        if ($update) {
                            //check exsisting node
                        //    $LOGGER->debug("Node Existing: " . json_encode($departments[$path]));
                            $node = $DB->get_record('hierarchy_node', ["parent" => $departments[$path]->id, "label" => $part]);
                         //   $LOGGER->debug("Node Existing: " . json_encode($node));
                            if (!$node) {
                                $abbrevation="";
                                if(isset($abbreviations[$key])>0){
                                    $abbrevation = $abbreviations[$key];
                                }else{
                                    $abbrevation= hierarchy_gen_abbrevation($part);
                                }
                                $random_color ='#'.random_color();
                                $node = hierarchy_create_node($part, $departments[$path],
                                    $random_color, $abbrevation);
                            }
                        } else {
                            $abbrevation="";
                            if(sizeof($abbreviations[$key])>0){
                                $abbrevation = $abbreviations[$key];
                            }else{
                                $abbrevation= hierarchy_gen_abbrevation($part);
                                }
                            $random_color ='#'.random_color();
                            $node = hierarchy_create_node($part, $departments[$path],
                                $random_color, $abbrevation);
                        }

                        if ($node === false) {
                            throw new Exception('Node creation failed: ' . $part);
                        }
                        $departments["{$path}::{$part}"] = $node;
                        $nodecount++;
                    }
                    $path = "{$path}::{$part}";
                }
                if ($uid) {
                    if ($paramInt) {
                        $user = $DB->get_record_sql("SELECT id,email FROM {user} WHERE {$ukey} = ?", [$uid]);
                    } else {
                        $user = $DB->get_record('user', [$ukey => $uid], 'id,email');
                    }

                if ($user) {
                    //remove user from old nodes
                    $DB->delete_records('cohort_members', ['userid' => $user->id]);
                    //add user to new node
                    if (!$update) {
                        $tmpnode = hierarchy_get_node_by_user($user->id);
                        if ($tmpnode) {
                            hierarchy_remove_user_from_node($tmpnode, $user->id);
                        }
                    }
                    hierarchy_add_user_to_node($departments[$path], $user->id);

                    $processed++;
                } else {
                    $LOGGER->error("Hierarchy Gen: user not found [{$uid}]");
                }
            }
            }
            $count++;
        }
        fclose($handle);
        $msg = "$processed users was assigned, $count users found, $nodecount nodes was created.";
     //   $LOGGER->debug("Hierarchy Gen: [{$msg}]");
        return $msg;
    }else{
        return false;
    }

}

function random_color_part() {
    return str_pad( dechex( mt_rand( 0, 255 ) ), 2, '0', STR_PAD_LEFT);
}

function random_color() {
    return random_color_part() . random_color_part() . random_color_part();
}


function hierarchy_initialize(){
    global $DB, $CFG, $USER;
    //add top node
    $sitename =isset($CFG->sitename) ? $CFG->sitename :"LMS";
    $cohort = new stdClass();
    $cohort->name=$sitename;
    $cohort->description="Top Level node";
    $cohort->contextid=context_system::instance()->id;
    $cohort->id= cohort_add_cohort($cohort);

    $level = new stdClass();
    $level->id=null;
    $level->parent=0;
    $level->name="Top Level";
    $level->label=$sitename;
    $level->id=$DB->insert_record("hierarchy_level",$level);

    $node = new stdClass();
    $node->level=$level->id;
    $node->parent=0;
    $node->label=$sitename;
    $node->abbreviation=hierarchy_gen_abbrevation($sitename);
    $node->reference=$cohort->id;
    $node->id = $DB->insert_record("hierarchy_node",$node);

    //assign current user
    hierarchy_add_user_to_node($node,$USER->id);
}

function hierarchy_clear_all(){
    global $DB,$LOGGER;

   // $LOGGER->debug("[HIERARCHY Clear All]");
    $tx = $DB->start_delegated_transaction();

    try {
        //delete all
        $cohorts = cohort_get_all_cohorts(0,100);
        while($cohorts['totalcohorts'] > 0) {
          //  $LOGGER->debug("[HIERARCHY Cohorts] [{$cohorts['totalcohorts']}] => " . count($cohorts['cohorts']));
            foreach ($cohorts['cohorts'] as $cohort) {
             //   $LOGGER->debug("Deleting Cohort: {$cohort->id}");
                cohort_delete_cohort($cohort);
            }
            $cohorts = cohort_get_all_cohorts(0,100);
        }
            $DB->execute('TRUNCATE TABLE {hierarchy_node}');
            $DB->execute('TRUNCATE TABLE {hierarchy_departments}');
            $DB->execute('TRUNCATE TABLE {hierarchy_level}');
        hierarchy_initialize();
        $DB->execute('UPDATE {user} set hierarchy = null');
      //  $LOGGER->debug("Committing Hierarchy Clear");
        $DB->commit_delegated_transaction($tx);
        return true;
    }catch (Exception $ex){
     //   $LOGGER->debug("[HIERARCHY Clear All] [{$ex->getMessage()}]");
        $DB->rollback_delegated_transaction($tx,$ex);
        return false;
    }
}

function build_hierarchy_treeview(array $elements , $parentId = 0) {
    $branch = array();
    foreach ($elements as $element) {
        if ($element['parent'] == $parentId) {
            $children = build_hierarchy_treeview($elements, $element['id']);
            if ($children) {
                $element['nodes'] = $children;
            }
            $branch[] = $element;
        }
    }
    return $branch;
}

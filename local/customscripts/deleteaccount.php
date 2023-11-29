<?php
require('../../config.php');
require_once('deleteaccountform.php');
require_login();

global $DB,$USER,$CFG;
require_once($CFG->dirroot.'/user/lib.php');
$pageurl = new moodle_url('/local/customscripts/deleteaccount.php');
$pagetitle = 'Delete User Records';
$PAGE->set_title($pagetitle);
$PAGE->set_url($pageurl);
$PAGE->set_pagelayout('standard');
$PAGE->navigation->extend_for_user($user);
$PAGE->navbar->add("Delete Records", $pageurl);
$statusmessage="";
echo $OUTPUT->header();
$OUTPUT->heading($pagetitle);
?>
<link rel="stylesheet" href="css/custom.css">
<div class="C_ours_e">
    <div class="container">
        <div class="dash-heading">
            <h3  class="text-center">Remove User </h3> 

        </div>
    </div>
</div>
<?php
$addformaaa = new course_mappingform();
if ($addformaaa->is_cancelled()) {
   redirect($CFG->wwwroot). "/my"; 
}
elseif($addform = $addformaaa->get_data())
{
  $userlist = explode(",",$addform->userid);
  if(is_siteadmin()){
    foreach ($userlist as $userid) {
      // $userdata = $DB->get_record('user',array("id"=>$userid,"deleted"=>0));
      $userdata = $DB->get_record_sql('SELECT * FROM {user} WHERE id = "'.$userid.'" OR email = "'.$userid.'" AND deleted = 0',array()); 
      try {
        $transaction = $DB->start_delegated_transaction();
        //$DB->set_debug(true);

        /*Deletion start*/
        user_delete_user($userdata);
        // Assuming that all deletion completed successfully

        //$DB->set_debug(false);

        if($addform->audit ==0){
          $transaction->allow_commit();
        }
        $statusmessage = '<div clss="alert alert-success">Sucessfully deleted</div>';
      }catch(Exception $e) {
        //$DB->set_debug(false);
        $transaction->rollback($e);
        $statusmessage = '<div clss="alert alert-danger">Failed to delete record, try again...</div>';
      }
    }
  }else{
    $currentuser = $DB->get_record('company_users',array("userid"=>$USER->id));
        // pass id here
        foreach ($userlist as $userid) {
          // $userdata = $DB->get_record('user',array("id"=>$userid,"deleted"=>0));
          $userdata = $DB->get_record_sql('SELECT * FROM `mdl_user` WHERE id = "'.$userid.'" OR email = "'.$userid.'" AND deleted = 0',array());
          
          $company_users = $DB->get_record_sql('SELECT * FROM `mdl_company_users` WHERE companyid = '.$currentuser->companyid.' AND userid = "'.$userdata->id.'" ',array());        

          if(!empty($company_users)){
            try {
              $transaction = $DB->start_delegated_transaction();
             // $DB->set_debug(true);

              /*Deletion start*/
              user_delete_user($userdata);
              // Assuming that all deletion completed successfully

              //$DB->set_debug(false);

              if($addform->audit ==0){
                $transaction->allow_commit();
              }
              $statusmessage = '<div clss="alert alert-success">Sucessfully deleted</div>';
            }catch(Exception $e) {
              //$DB->set_debug(false);
              $transaction->rollback($e);
              $statusmessage = '<div clss="alert alert-danger">Failed to delete record, try again...</div>';
            }
          }else{
            echo "user id '".$userid."' are not your company user <br>";
          }
          
        }
  }
}

$addformaaa->set_data($data);
$addformaaa->display();
 echo $statusmessage;

?>


<?php
echo $OUTPUT->footer();

?>
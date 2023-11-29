<?php
require('../../config.php');
require_once($CFG->dirroot.'/lib/enrollib.php');
require_once('ladingsettingform.php');
require_login();
$id = optional_param('id', 0, PARAM_INT);
$PAGE->set_context(context_system::instance());
global $DB, $USER;
$pagetitle = 'Company Home Setting';
$PAGE->set_title($pagetitle);
echo $OUTPUT->header();
$userId = $USER->id;
$company_users = $DB->get_record_sql('SELECT cu.*,rs.roleid FROM {role_assignments} as rs INNER JOIN {role} as r ON r.id = rs.roleid INNER JOIN {company_users} as cu ON cu.userid = rs.userid WHERE r.shortname Like ? AND rs.userid= ?',array('companymanager',$USER->id));
if(!empty($company_users)){
?>
    <div class="container">
    	<div class="dash-heading">
        <h3  class="text-center">Compnay Home Setting</h3> 

    	</div>
    </div>
    <?php
    $addformaaa = new course_mappingform();
    if ($addformaaa->is_cancelled()) {
    	 redirect($CFG->wwwroot). "/my"; 
    }
    elseif($addform = $addformaaa->get_data())
    {
        $landing_pageid = $DB->get_record_sql('SELECT * FROM {company_landing_page} WHERE company_id = ?',array($company_users->companyid));
        if(empty($landing_pageid)){
            $fromform = new stdClass();
            $fromform->company_id   = $company_users->companyid;
            $fromform->user_id      = $company_users->userid;
            $fromform->abouttitle   = $addform->abouttitle;
            $fromform->abouttext    = $addform->abouttext['text'];
            $fromform->aboutimage   = $addform->aboutimage;
            $fromform->sliderimages = $addform->sliderimages;
            /*$fromform->slider2      = $addform->bannerimage2;
            $fromform->slider3      = $addform->bannerimage3;*/
            $fromform->created_date = time();
            $table = 'company_landing_page';
            $ladingpageid = $DB->insert_record($table, $fromform);
        }else{
            $ladingpageid =  $landing_pageid->id;
            $updatelanding = new stdClass();
            $updatelanding->id           = $landing_pageid->id;
            $updatelanding->user_id      = $company_users->userid;
            $updatelanding->abouttitle   = $addform->abouttitle;
            $updatelanding->abouttext    = $addform->abouttext['text'];
            $updatelanding->aboutimage   = $addform->aboutimage;
            $updatelanding->sliderimages = $addform->sliderimages;
            $updatelanding->slider2      = $addform->bannerimage2;
            $updatelanding->slider3      = $addform->bannerimage3;
            $updatelanding->updated_date = time();
           /* echo "<pre>";
            print_r($addform);
            die;*/
            $updateRecords=$DB->update_record('company_landing_page', $updatelanding);
        }
        file_save_draft_area_files($addform->aboutimage, $systemcontext->id, 'landingpage', "aboutimage", $ladingpageid);
        file_save_draft_area_files($addform->sliderimages, $systemcontext->id, 'landingpage', "sliderimages", $ladingpageid);
        file_save_draft_area_files($addform->bannerimage2, $systemcontext->id, 'landingpage', "bannerimage2", $ladingpageid);
        file_save_draft_area_files($addform->bannerimage3, $systemcontext->id, 'landingpage', "bannerimage3", $ladingpageid);
        redirect(new moodle_url($CFG->wwwroot.'/blocks/company_lading/ladingsetting.php'),'Data Saved Successfully.', null, \core\output\notification::NOTIFY_SUCCESS);

    }
    $landingdetails = $DB->get_record_sql('SELECT * FROM {company_landing_page} WHERE company_id = ?',array($company_users->companyid));
    /*echo "<pre>";
    print_r($landingdetails);
    echo "</pre>";*/

    $landingimages->aboutimage = file_get_submitted_draft_itemid('aboutimage');
    file_prepare_draft_area($landingimages->aboutimage, $systemcontext->id, 'landingpage', 'aboutimage', $landingdetails->id);

    $landingimages->sliderimages = file_get_submitted_draft_itemid('sliderimages');
    file_prepare_draft_area($landingimages->sliderimages, $systemcontext->id, 'landingpage', 'sliderimages', $landingdetails->id);

    $data = new stdClass(); 
    $data->aboutimage       = $landingimages->aboutimage;
    $data->sliderimages     = $landingimages->sliderimages;
    $data->abouttitle      = $landingdetails->abouttitle;
    $data->abouttext['text']      = $landingdetails->abouttext;
    $addformaaa->set_data($data);
    $addformaaa->display();
}else{ 
    redirect(new moodle_url($CFG->wwwroot.'/my'),'Not access this page.', null, \core\output\notification::NOTIFY_SUCCESS);
}


?>

<style>
header#page-header .card {
    display:none;
}
</style> 


<?php  echo $OUTPUT->footer(); ?>
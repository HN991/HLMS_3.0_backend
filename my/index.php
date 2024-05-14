<?php


require_once('../config.php');
require_once(dirname(__FILE__) . '/../config.php'); // Creates $PAGE.
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->dirroot.'/user/filters/lib.php');
require_once($CFG->dirroot.'/blocks/iomad_company_admin/lib.php');

// How many per page.
$perpage      = optional_param('perpage', 30, PARAM_INT);
$search      = optional_param('search', '', PARAM_CLEAN);// Search string.
$departmentid = optional_param('deptid', 0, PARAM_INTEGER);
$courseid    = optional_param('courseid', 1, PARAM_INTEGER);
$fromraw = optional_param_array('compfromraw', null, PARAM_INT);
$toraw = optional_param_array('comptoraw', null, PARAM_INT);
$yearfrom = optional_param_array('fromarray', null, PARAM_INT);
$yearto = optional_param_array('toarray', null, PARAM_INT);

$systemcontext = context_system::instance();
require_login(); // Adds to $PAGE, creates $output.
//iomad::require_capability('local/report_completion_monthly:view', $systemcontext);

// Set the companyid
$companyid = iomad::get_my_companyid($systemcontext);

// Correct the navbar.
// Set the name for the page.
$linktext = get_string('pluginname', 'local_report_completion_monthly');

// Set the url.
$linkurl = new moodle_url('/my/index.php');



$params = array();
$PAGE->set_context($context);
$PAGE->set_url('/my/index.php', $params);

$PAGE->set_pagetype('my-index');
$PAGE->blocks->add_region('content');




$PAGE->set_pagelayout('custom');

// Get the renderer.
$output = $PAGE->get_renderer('block_iomad_company_admin');

// Javascript for fancy select.
// Parameter is name of proper select form element followed by 1=submit its form
$PAGE->requires->js_call_amd('block_iomad_company_admin/department_select', 'init', array('deptid', 1, optional_param('deptid', 0, PARAM_INT)));

echo $output->header();

// Check the department is valid.
if (!empty($departmentid) && !company::check_valid_department($companyid, $departmentid)) {
    print_error('invaliddepartment', 'block_iomad_company_admin');
}

// Get the associated department id.
$company = new company($companyid);
$parentlevel = company::get_company_parentnode($company->id);
$companydepartment = $parentlevel->id;

// Deal with the user optional profile search.
$urlparams = $params;
$baseurl = new moodle_url(basename(__FILE__), $urlparams);
$returnurl = $baseurl;

// Work out where the user sits in the company department tree.
if (\iomad::has_capability('block/iomad_company_admin:edit_all_departments', \context_system::instance())) {
    $userlevels = array($parentlevel->id => $parentlevel->id);
} else {
    $userlevels = $company->get_userlevel($USER);
}
$userhierarchylevel = key($userlevels);
if ($departmentid == 0 ) {
    $departmentid = $userhierarchylevel;
}

// Get the company additional optional user parameter names.
$foundobj = iomad::add_user_filter_params($params, $companyid);
$idlist = $foundobj->idlist;
$foundfields = $foundobj->foundfields;

// Set up the user search parameters.
if ($courseid == 1) {
    $searchinfo = iomad::get_user_sqlsearch($params, $idlist, $sort, $dir, $departmentid, true, true);
} else {
    $searchinfo = iomad::get_user_sqlsearch($params, $idlist, $sort, $dir, $departmentid, false, false);
}
// Set up the initial SQL for the form.
$selectsql = "DISTINCT lit.id,lit.timecompleted";
$fromsql = "{user} u JOIN {local_iomad_track} lit ON (u.id = lit.userid) JOIN {company_users} cu ON (u.id = cu.userid AND lit.userid = cu.userid AND lit.companyid = cu.companyid)";
$wheresql = $searchinfo->sqlsearch . " AND cu.companyid = :companyid AND lit.timecompleted IS NOT NULL $departmentsql $companysql $coursesql $timesql";
$sqlparams = array('companyid' => $companyid, 'courseid' => $courseid) + $searchinfo->searchparams;

// Get the full list of completions.
$results = $DB->get_records_sql("SELECT $selectsql FROM $fromsql WHERE $wheresql", $sqlparams);

// User login details


$currentdepartment = company::get_departmentbyid($departmentid);
$showdepartments = company::get_subdepartments_list($currentdepartment);
$showdepartments[$departmentid] = $departmentid;
$departmentsql_user = " AND d.id IN (" . implode(',', array_keys($showdepartments)) . ")";

// Set up the initial SQL for the form.
$selectsql = "DISTINCT u.*,cu.companyid,u.email,url.created,url.firstlogin as urlfirstlogin,url.lastlogin as urllastlogin,url.logincount";
$fromsql = "{user} u JOIN {local_report_user_logins} url ON (u.id = url.userid) JOIN {company_users} cu ON (u.id = cu.userid) JOIN {department} d ON (cu.departmentid = d.id)";
$wheresql = $searchinfo->sqlsearch . " AND cu.companyid = :companyid $departmentsql_user $companysql";
$countsql = "SELECT COUNT( DISTINCT u.id ) FROM $fromsql WHERE $wheresql";
$sqlparams = array('companyid' => $companyid) + $searchinfo->searchparams;

$totalusers = $DB->count_records_sql($countsql, $sqlparams);
$loggedinusers = $DB->count_records_sql("SELECT COUNT(DISTINCT u.id) FROM $fromsql WHERE url.logincount > 0 AND $wheresql", $sqlparams); 

if($loggedinusers != null){
  $percentageusers = get_string('percents', 'moodle', number_format($loggedinusers * 100 / $totalusers, 2));

}else{
  $percentageusers = 0;
}

//----------------------


// Set up some defaults.
$seriesarray = array();
// Get the calendar type used - see MDL-18375.
$calendartype = \core_calendar\type_factory::get_calendar_instance();
$dateformat = $calendartype->get_date_order();
$montharray = array("01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12");
$monthstringarray = array_values($dateformat['month']);

// Work through the results.
foreach ($results as $result) {
    $year = date('Y', $result->timecompleted);
    $month = date('m', $result->timecompleted);
    $both = date('Y-m', $result->timecompleted);

    // Do we have something recorded for this month?
    if (empty($seriesarray[$year])) {
        //if not set it up.
        $seriesarray[$year] = array();
    }
    // If there isn't already an entry it becomes == 1.
    if (empty($seriesarray[$year][$month])) {
        $seriesarray[$year][$month] = 1;
    } else {
        // Or we add one to it.
        $seriesarray[$year][$month]++;
    }
}
// sort this by date.
ksort($seriesarray);

// Create any missing months as the chart needs them..
foreach (array_keys($seriesarray) as $year) {
    foreach($montharray as $month) {
        if (empty($seriesarray[$year][$month])) {
            $seriesarray[$year][$month] = 0;
        }
    }
    ksort($seriesarray[$year]);
}

if(!empty($seriesarray[$year])){
  $time_completed_data = json_encode(array_values($seriesarray[$year]));
}else{
  $time_completed_data = "[0,0,0,0,0,0,0,0,0,0,0,0]";
}


$selectsql = "DISTINCT lit.id,lit.timestarted";
$fromsql = "{user} u JOIN {local_iomad_track} lit ON (u.id = lit.userid) JOIN {company_users} cu ON (u.id = cu.userid AND lit.userid = cu.userid AND lit.companyid = cu.companyid)";
$wheresql = $searchinfo->sqlsearch . " AND cu.companyid = :companyid AND lit.timestarted IS NOT NULL $departmentsql $companysql $coursesql $timesql";
$sqlparams = array('companyid' => $companyid, 'courseid' => $courseid) + $searchinfo->searchparams;

// Get the full list of completions.
$results = $DB->get_records_sql("SELECT $selectsql FROM $fromsql WHERE $wheresql", $sqlparams);

// Set up some defaults.
$seriesarray = array();
// Get the calendar type used - see MDL-18375.
$calendartype = \core_calendar\type_factory::get_calendar_instance();
$dateformat = $calendartype->get_date_order();
$montharray = array("01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12");
$monthstringarray = array_values($dateformat['month']);

// Work through the results.
foreach ($results as $result) {
    $year = date('Y', $result->timestarted);
    $month = date('m', $result->timestarted);
    $both = date('Y-m', $result->timestarted);

    // Do we have something recorded for this month?
    if (empty($seriesarray[$year])) {
        //if not set it up.
        $seriesarray[$year] = array();
    }
    // If there isn't already an entry it becomes == 1.
    if (empty($seriesarray[$year][$month])) {
        $seriesarray[$year][$month] = 1;
    } else {
        // Or we add one to it.
        $seriesarray[$year][$month]++;
    }
}
// sort this by date.
ksort($seriesarray);

// Create any missing months as the chart needs them..
foreach (array_keys($seriesarray) as $year) {
    foreach($montharray as $month) {
        if (empty($seriesarray[$year][$month])) {
            $seriesarray[$year][$month] = 0;
        }
    }
    ksort($seriesarray[$year]);
}


if(!empty($seriesarray[$year])){
  $time_started_data = json_encode(array_values($seriesarray[$year]));
}else{
  $time_started_data = "[0,0,0,0,0,0,0,0,0,0,0,0]";

}



$selectsql = "DISTINCT lit.id,lit.timeenrolled";
$fromsql = "{user} u JOIN {local_iomad_track} lit ON (u.id = lit.userid) JOIN {company_users} cu ON (u.id = cu.userid AND lit.userid = cu.userid AND lit.companyid = cu.companyid)";
$wheresql = $searchinfo->sqlsearch . " AND cu.companyid = :companyid AND lit.timeenrolled IS NOT NULL $departmentsql $companysql $coursesql $timesql";
$sqlparams = array('companyid' => $companyid, 'courseid' => $courseid) + $searchinfo->searchparams;

// Get the full list of completions.
$results = $DB->get_records_sql("SELECT $selectsql FROM $fromsql WHERE $wheresql", $sqlparams);

// Set up some defaults.
$seriesarray = array();
// Get the calendar type used - see MDL-18375.
$calendartype = \core_calendar\type_factory::get_calendar_instance();
$dateformat = $calendartype->get_date_order();
$montharray = array("01", "02", "03", "04", "05", "06", "07", "08", "09", "10", "11", "12");
$monthstringarray = array_values($dateformat['month']);

// Work through the results.
foreach ($results as $result) {
    $year = date('Y', $result->timeenrolled);
    $month = date('m', $result->timeenrolled);
    $both = date('Y-m', $result->timeenrolled);

    // Do we have something recorded for this month?
    if (empty($seriesarray[$year])) {
        //if not set it up.
        $seriesarray[$year] = array();
    }
    // If there isn't already an entry it becomes == 1.
    if (empty($seriesarray[$year][$month])) {
        $seriesarray[$year][$month] = 1;
    } else {
        // Or we add one to it.
        $seriesarray[$year][$month]++;
    }
}
// sort this by date.
ksort($seriesarray);

// Create any missing months as the chart needs them..
foreach (array_keys($seriesarray) as $year) {
    foreach($montharray as $month) {
        if (empty($seriesarray[$year][$month])) {
            $seriesarray[$year][$month] = 0;
        }
    }
    ksort($seriesarray[$year]);
}

if(!empty($seriesarray[$year])){
$time_enrolled_data = json_encode(array_values($seriesarray[$year]));
}else{
  $time_enrolled_data = "[0,0,0,0,0,0,0,0,0,0,0,0]";
}
$month = json_encode($monthstringarray);


// Create the chart and all the series data for it.
$chart = new core\chart_bar();
foreach ($seriesarray as $year => $values) {
        $series = new core\chart_series("$year (".array_sum($values) . ")", array_values($values));
        $chart->add_series($series);
}

//-------------------------donut chart---------------------------------------------------

require_once($CFG->libdir.'/completionlib.php');
require_once($CFG->dirroot.'/local/iomad_track/lib.php');
require_once($CFG->dirroot.'/local/iomad_track/db/install.php');
require_once($CFG->dirroot.'/blocks/iomad_company_admin/lib.php');

// Params.
$courseid = optional_param('courseid', 0, PARAM_INT);
$participant = optional_param('participant', 0, PARAM_INT);
$download = optional_param('download', 0, PARAM_CLEAN);
$firstname       = optional_param('firstname', 0, PARAM_CLEAN);
$lastname      = optional_param('lastname', '', PARAM_CLEAN);
$showsuspended = optional_param('showsuspended', 0, PARAM_INT);
$showhistoric = optional_param('showhistoric', 1, PARAM_BOOL);
$email  = optional_param('email', 0, PARAM_CLEAN);
$timecreated  = optional_param('timecreated', 0, PARAM_CLEAN);
$sort         = optional_param('sort', '', PARAM_ALPHA);
$dir          = optional_param('dir', 'ASC', PARAM_ALPHA);
$page         = optional_param('page', 0, PARAM_INT);
$perpage      = optional_param('perpage', $CFG->iomad_max_list_users, PARAM_INT);        // How many per page.
$acl          = optional_param('acl', '0', PARAM_INT);           // Id of user to tweak mnet ACL (requires $access).
$coursesearch = optional_param('coursesearch', '', PARAM_CLEAN);// Search string.
$departmentid = optional_param('deptid', 0, PARAM_INTEGER);
$completiontype = optional_param('completiontype', 0, PARAM_INT);
$charttype = optional_param('charttype', '', PARAM_CLEAN);
$showcharts = optional_param('showcharts', $CFG->iomad_showcharts, PARAM_BOOL);
$confirm = optional_param('confirm', 0, PARAM_INT);
$fromraw = optional_param_array('compfromraw', null, PARAM_INT);
$toraw = optional_param_array('comptoraw', null, PARAM_INT);
$yearfrom = optional_param_array('fromarray', null, PARAM_INT);
$yearto = optional_param_array('toarray', null, PARAM_INT);
$showpercentage = optional_param('showpercentage', 0, PARAM_INT);

require_login();
$context = context_system::instance();

// get output renderer
$output = $PAGE->get_renderer('block_iomad_company_admin');

// Set the companyid
if ($viewchildren && $canseechildren && !empty($departmentid) && company::can_manage_department($departmentid)) {
    $departmentrec = $DB->get_record('department', ['id' => $departmentid]);
    $realcompanyid = iomad::get_my_companyid($context);
    $companyid = $departmentrec->company;
    $realcompany = new company($realcompanyid);
    $selectedcompany = new company($companyid);
} else {
    $companyid = iomad::get_my_companyid($context);
    $realcompanyid = $companyid;
    $realcompany = new company($realcompanyid);
}


// Work out department level.
$company = new company($companyid);
if ($viewchildren && $canseechildren) {
    $parentlevel = company::get_company_parentnode($realcompany->id);
} else {
    $parentlevel = company::get_company_parentnode($company->id);
}
$companydepartment = $parentlevel->id;

// Work out where the user sits in the company department tree.
if (\iomad::has_capability('block/iomad_company_admin:edit_all_departments', \context_system::instance())) {
    $userlevels = array($parentlevel->id => $parentlevel->id);
} else {
    $userlevels = $company->get_userlevel($USER);
}

$userhierarchylevel = key($userlevels);
if ($departmentid == 0 ) {
    $departmentid = $userhierarchylevel;
}


// Are we showing the overview table?
if (empty($courseid)) {
    // Set up the course display table.
    $coursetable = new \local_report_completion\tables\course_table('local_report_completion_course_table');
   // $coursetable->is_downloading($download, format_string($company->get('name')) . ' course completion report all courses', 'local_report_coursecompletion_course123');
        // Display the header.
    
        
    

    // Deal with any course searches.
    $searchparams = array();
    if (!empty($coursesearch)) {
        $coursesearchsql = " AND courseid IN (" . join(',', array_keys($company->get_menu_courses(true))) . ") AND " . $DB->sql_like('coursename', ':coursename', false, false);
        $searchparams['coursename'] = "%" . $coursesearch . "%";
    } else {
        $coursesearchsql = " AND courseid IN (" . join(',', array_keys($company->get_menu_courses(true))) . ") ";
    }
  
    // Set up the SQL for the table.
    $selectsql = "courseid as id, coursename, $departmentid AS departmentid, $showsuspended AS showsuspended, companyid";
    $fromsql = "{local_iomad_track}";
    $sqlparams = array('companyid' => $companyid) + $searchparams;

    $wheresql = "companyid = :companyid $coursesearchsql group by courseid, coursename, companyid";

    // Set up the headers.
    $courseheaders = [get_string('coursename', 'local_report_completion')];
    $coursecolumns = ['coursename'];

    // Set up the rest of the headers for the table.
    if (iomad::has_capability('block/iomad_company_admin:licensemanagement_view', $context) &&
        $haslicenses) {
        if ($showcharts) {
            $courseheaders[] = get_string('licenseallocated', 'local_report_user_license_allocations');
            $courseheaders[] = get_string('usersummary', 'local_report_completion');
            $coursecolumns[] = 'licenseallocated';
            $coursecolumns[] = 'usersummary';
        } else {
            $courseheaders[] = get_string('licenseallocated', 'local_report_user_license_allocations');
            $courseheaders[] = get_string('licenseused', 'block_iomad_company_admin');
            $coursecolumns[] = 'licenseuserallocated';
            $coursecolumns[] = 'licenseuserused';
        }
    } else {
        if ($showcharts) {
            $courseheaders[] = get_string('usersummary', 'local_report_completion');
            $coursecolumns[] = 'usersummary';
        } else {
            $courseheaders[] = get_string('started', 'question');
            $courseheaders[] = get_string('inprogressusers', 'local_report_completion');
            $courseheaders[] = get_string('completedusers', 'local_report_completion');
            $coursecolumns[] = 'userstarted';
            $coursecolumns[] = 'userinprogress';
            $coursecolumns[] = 'usercompleted';
        }
    }

    echo '<style>.chart-table 
    {
        display: none !important;
    }
    .flexible{
      display: none !important;
    }
    .block_mycourses{
      display: none !important;
    }
    .course_name{
        margin: auto;
        width: 40%;
        border: 3px solid green;
        padding: 10px;
    }
    .course_name h3 {
        margin: 0;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
      }
    .chart-image{
        height: 35vh !important;
    }
    </style>';

    $coursetable->set_sql($selectsql, $fromsql, $wheresql, $sqlparams);


     $coursetable->define_columns($coursecolumns);

  

     $coursetable->out(100, true);

    

   
      foreach ($coursetable->rawdata as $row) {
        $arr[] =$coursetable->col_dashboard_usersummary($row);
        
      }
  

  }


  require_once($CFG->dirroot . '/my/lib.php');

  redirect_if_major_upgrade_required();
  
  // TODO Add sesskey check to edit
  $edit   = optional_param('edit', null, PARAM_BOOL);    // Turn editing on and off
  $reset  = optional_param('reset', null, PARAM_BOOL);
  
  require_login();
  
  $hassiteconfig = has_capability('moodle/site:config', context_system::instance());
  if ($hassiteconfig && moodle_needs_upgrading()) {
      redirect(new moodle_url('/admin/index.php'));
  }
  
  $strmymoodle = get_string('myhome');
  
  if (empty($CFG->enabledashboard)) {
      // Dashboard is disabled, so the /my page shouldn't be displayed.
      $defaultpage = get_default_home_page();
      if ($defaultpage == HOMEPAGE_MYCOURSES) {
          // If default page is set to "My courses", redirect to it.
          redirect(new moodle_url('/my/courses.php'));
      } else {
          // Otherwise, raise an exception to inform the dashboard is disabled.
          throw new moodle_exception('error:dashboardisdisabled', 'my');
      }
  }
  
  if (isguestuser()) {  // Force them to see system default, no editing allowed
      // If guests are not allowed my moodle, send them to front page.
      if (empty($CFG->allowguestmymoodle)) {
          redirect(new moodle_url('/', array('redirect' => 0)));
      }
  
      $userid = null;
      $USER->editing = $edit = 0;  // Just in case
      $context = context_system::instance();
      $PAGE->set_blocks_editing_capability('moodle/my:configsyspages');  // unlikely :)
      $strguest = get_string('guest');
      $pagetitle = "$strmymoodle ($strguest)";
  
  } else {        // We are trying to view or edit our own My Moodle page
      $userid = $USER->id;  // Owner of the page
      $context = context_user::instance($USER->id);
      $PAGE->set_blocks_editing_capability('moodle/my:manageblocks');
      $pagetitle = $strmymoodle;
  }
  
  // Get the My Moodle page info.  Should always return something unless the database is broken.
  if (!$currentpage = my_get_page($userid, MY_PAGE_PRIVATE)) {
      throw new \moodle_exception('mymoodlesetup');
  }
  
  // Start setting up the page
  
  
  if (!isguestuser()) {   // Skip default home page for guests
      if (get_home_page() != HOMEPAGE_MY) {
          if (optional_param('setdefaulthome', false, PARAM_BOOL)) {
              set_user_preference('user_home_page_preference', HOMEPAGE_MY);
          } else if (!empty($CFG->defaulthomepage) && $CFG->defaulthomepage == HOMEPAGE_USER) {
              $frontpagenode = $PAGE->settingsnav->add(get_string('frontpagesettings'), null, navigation_node::TYPE_SETTING, null);
              $frontpagenode->force_open();
              $frontpagenode->add(get_string('makethismyhome'), new moodle_url('/my/', array('setdefaulthome' => true)),
                      navigation_node::TYPE_SETTING);
          }
      }
  }
  
  // Toggle the editing state and switches
  if (empty($CFG->forcedefaultmymoodle) && $PAGE->user_allowed_editing()) {
      if ($reset !== null) {
          if (!is_null($userid)) {
              require_sesskey();
              if (!$currentpage = my_reset_page($userid, MY_PAGE_PRIVATE)) {
                  throw new \moodle_exception('reseterror', 'my');
              }
              redirect(new moodle_url('/my'));
          }
      } else if ($edit !== null) {             // Editing state was specified
          $USER->editing = $edit;       // Change editing state
      } else {                          // Editing state is in session
          if ($currentpage->userid) {   // It's a page we can edit, so load from session
              if (!empty($USER->editing)) {
                  $edit = 1;
              } else {
                  $edit = 0;
              }
          } else {
              // For the page to display properly with the user context header the page blocks need to
              // be copied over to the user context.
              if (!$currentpage = my_copy_page($USER->id, MY_PAGE_PRIVATE)) {
                  throw new \moodle_exception('mymoodlesetup');
              }
              $context = context_user::instance($USER->id);
              $PAGE->set_context($context);
              $PAGE->set_subpage($currentpage->id);
              // It's a system page and they are not allowed to edit system pages
              $USER->editing = $edit = 0;          // Disable editing completely, just to be safe
          }
      }
  
      // Add button for editing page
      $params = array('edit' => !$edit);
  
      $resetbutton = '';
      $resetstring = get_string('resetpage', 'my');
      $reseturl = new moodle_url("$CFG->wwwroot/blocks/iomad_company_admin/index_2.php", array('edit' => 1, 'reset' => 1));
  
      if (!$currentpage->userid) {
          // viewing a system page -- let the user customise it
          $editstring = get_string('updatemymoodleon');
          $params['edit'] = 1;
      } else if (empty($edit)) {
          $editstring = get_string('updatemymoodleon');
      } else {
          $editstring = get_string('updatemymoodleoff');
          $resetbutton = $OUTPUT->single_button($reseturl, $resetstring);
      }
  
      $url = new moodle_url("$CFG->wwwroot/blocks/iomad_company_admin/index_2.php", $params);
      $button = '';
      if (!$PAGE->theme->haseditswitch) {
          $button = $OUTPUT->single_button($url, $editstring);
      }
      $PAGE->set_button($resetbutton . $button);
  
  } else {
      $USER->editing = $edit = 0;
  }
  
  
  if (core_userfeedback::should_display_reminder()) {
      core_userfeedback::print_reminder_block();
  }
  
  echo $OUTPUT->addblockbutton('content');
  
  echo $OUTPUT->custom_block_region('content');
  
  
  //echo $OUTPUT->footer();
  
  // Trigger dashboard has been viewed event.
  $eventparams = array('context' => $context);
  $event = \core\event\dashboard_viewed::create($eventparams);
  $event->trigger();
  
  
?>
  
  <!-- Google Font: Source Sans Pro -->
  <!-- Font Awesome -->
  <!-- Theme style -->
  <link rel="stylesheet" href="../blocks/iomad_company_admin/dist/css/adminlte.min.css">

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-6">

 <!-- PIE CHART -->
 <div class="card">
 <div class="card-header" style="color:#2d3436">
                <h3 class="card-title">Total users & loging details</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <canvas id="pieChart" style="min-height: 200px; height: 200px; max-height: 200px; max-width: 100%;"></canvas>

                <h5 class="card-title"><span class="float-right badge bg-info">Total User: &nbsp;<?php echo $totalusers; ?></span>&nbsp;</h5>


                <h5 class="card-title"> &nbsp;<span class="float-right badge bg-success">Loging User:&nbsp;<?php echo $loggedinusers; ?></span> </h5></br>

                <h5 class="card-title">Loging Percentage: <?php echo $percentageusers; ?></h5>


              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- AREA CHART -->
            <div class="card">
              <div class="card-header" style="color:#2d3436">
                <h3 class="card-title">Courses Completion by month</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="areaChart_completion" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <div class="card ">
              <div class="card-header"  style="color:#2d3436">
                <h3 class="card-title">Courses Enrolled by month</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="areaChart_enrolled" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <div class="card " >
              <div class="card-header"  style="color:#2d3436">
                <h3 class="card-title">Courses Started by month</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="areaChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

          



          </div>
          <!-- /.col (LEFT) -->
          <div class="col-md-6">
            <!-- LINE CHART -->
            <div class="card">
              <div class="card-header"  style="color:#2d3436">
                <h3 class="card-title">Overall Courses Completion by month</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="lineChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- BAR CHART -->
            <div class="card ">
              <div class="card-header"  style="color:#2d3436">
                <h3 class="card-title">Overall Courses Completion by month</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="barChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- STACKED BAR CHART -->
            <div class="card ">
              <div class="card-header"  style="color:#2d3436">
                <h3 class="card-title">Overall Courses Completion by month</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="stackedBarChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
            </div>
          <!-- /.col -->
        </div>
        <!-- /.row -->
            <div class="row">
          <div class="col-12">
            <div class="card">

            <div class="card">
              <div class="card-header"  style="color:#2d3436">
                <h3 class="card-title">Completion report by Courses</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              </div>

              <div class="card-body">
                <div class="row">
              <?php 
              
              if(!empty($arr)){
              $x=0; foreach ($arr as $data) {  $x++; 
                
                $name[] = $data["name"];
                $completed[] = $data["completed"];
                $started[] = $data["started"];

               
                
                ?>
               <div class="col-4 col-md-3 text-center">
                  <canvas id="donutChart-<?php echo $x; ?>" style="min-height: 150px; height: 150px; max-height: 150px; max-width: 100%;"></canvas>
                  <h3 class="card-title"><?php echo $data["name"]; ?></h3>
                </div>
              <?php }}else{
                echo "Courses not available";
              }


               $cs_name = json_encode($name);
               $completed = json_encode($completed);
               $started = json_encode($started);
              
              ?>
                </div>
                <!-- /.row -->
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
          </div>
          <!-- /.col -->
        </div>
        <!-- /.row -->
        <div class="row">
          <div class="col-12">
            

          <div class="card">
              <div class="card-header"  style="color:#2d3436">
                <h3 class="card-title">Completion report by Courses</h3>

                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="barChart1" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
          </div>
          <!-- /.col -->
        </div>


<!-- jQuery -->
<script src="../blocks/iomad_company_admin/plugins/jquery/jquery.min.js"></script>
<script src="../blocks/iomad_company_admin/plugins/chart.js/Chart.min.js"></script>
<script>
  $(function () {
    /* ChartJS
     * -------
     * Here we will create a few charts using ChartJS
     */

    //--------------
    //- AREA CHART -
    //--------------

    // Get context with jQuery - using jQuery's .get() method.
    var areaChartCanvas = $('#areaChart').get(0).getContext('2d')
    var areaChartCanvas_complition = $('#areaChart_completion').get(0).getContext('2d')
    var areaChartCanvas_enrolled = $('#areaChart_enrolled').get(0).getContext('2d')

    var corsesData = {
      labels  : <?php echo $cs_name ?>,
      datasets: [
        {
          label               : 'Completion',
          backgroundColor     : '#55efc4',
          borderColor         : '#55efc4',
          pointRadius          : false,
          pointColor          : '#0f0b03',
          pointStrokeColor    : 'rgba(15, 11, 3,1)',
          pointHighlightFill  : '#0f0b03',
          pointHighlightStroke: 'rgba(15, 11, 3,1)',
          data                :  <?php echo $completed ?>,
        },
        {
          label               : 'Started',
          backgroundColor     : '#fdcb6e',
          borderColor         : '#fdcb6e',
          pointRadius         : false,
          pointColor          : 'rgba(210, 214, 222, 1)',
          pointStrokeColor    : '#3b8bba',
          pointHighlightFill  : '#fff',
          pointHighlightStroke: 'rgba(220,220,220,1)',
          data                :  <?php echo $started ?>,
        },
      ]
    }
    

    var areaChartData = {
      labels  : <?php echo $month ?>,
      datasets: [
        {
          label               : 'Started',
          backgroundColor     : '#0984e3',
          borderColor         : '#0984e3',
          pointRadius         : false,
          pointColor          : 'rgba(210, 214, 222, 1)',
          pointStrokeColor    : '#3b8bba',
          pointHighlightFill  : '#fff',
          pointHighlightStroke: 'rgba(220,220,220,1)',
          data                :  <?php echo $time_started_data ?>,
        },
        {
          label               : 'Enrolled',
          backgroundColor     : '#fdcb6e',
          borderColor         : '#fdcb6e',
          pointRadius         : false,
          pointColor          : 'rgba(245, 197, 66, 1)',
          pointStrokeColor    : '#c1c7d1',
          pointHighlightFill  : '#fff',
          pointHighlightStroke: 'rgba(245, 197, 66, 1)',
          data                :  <?php echo $time_enrolled_data ?>,
        },
        {
          label               : 'Completion',
          backgroundColor     : '#55efc4',
          borderColor         : '#55efc4',
          pointRadius          : false,
          pointColor          : '#0f0b03',
          pointStrokeColor    : 'rgba(15, 11, 3,1)',
          pointHighlightFill  : '#0f0b03',
          pointHighlightStroke: 'rgba(15, 11, 3,1)',
          data                :  <?php echo $time_completed_data ?>,
        },
      ]
    }

    var areaChartDataCompletion = {
      labels  : <?php echo $month ?>,
      datasets: [
        {
          label               : 'Completion',
          backgroundColor     : '#55efc4',
          borderColor         : '#55efc4',
          pointRadius          : false,
          pointColor          : '#0f0b03',
          pointStrokeColor    : 'rgba(15, 11, 3,1)',
          pointHighlightFill  : '#0f0b03',
          pointHighlightStroke: 'rgba(15, 11, 3,1)',
          data                :  <?php echo $time_completed_data ?>,
        },
      ]
    }

    var areaChartDataStarted = {
      labels  : <?php echo $month ?>,
      datasets: [
        {
          label               : 'Started',
          backgroundColor     : '#0984e3',
          borderColor         : '#0984e3',
          pointRadius         : false,
          pointColor          : 'rgba(210, 214, 222, 1)',
          pointStrokeColor    : '#3b8bba',
          pointHighlightFill  : '#fff',
          pointHighlightStroke: 'rgba(220,220,220,1)',
          data                :  <?php echo $time_started_data ?>,
        },
       
      ]
    }

    var areaChartDataEnrolled = {
      labels  : <?php echo $month ?>,
      datasets: [
        {
          label               : 'Enrolled',
          backgroundColor     : '#fdcb6e',
          borderColor         : '#fdcb6e',
          pointRadius         : false,
          pointColor          : 'rgba(245, 197, 66, 1)',
          pointStrokeColor    : '#c1c7d1',
          pointHighlightFill  : '#fff',
          pointHighlightStroke: 'rgba(245, 197, 66, 1)',
          data                :  <?php echo $time_enrolled_data ?>,
        },
      ]
    }

    var areaChartOptions = {
      maintainAspectRatio : false,
      responsive : true,
      legend: {
        display: true
      },
      scales: {
        xAxes: [{
          gridLines : {
            display : false,
          }
        }],
        yAxes: [{
          gridLines : {
            display : false,
          }
        }]
      }
    }

    // This will get the first returned node in the jQuery collection.
    new Chart(areaChartCanvas, {
      type: 'line',
      data: areaChartDataStarted,
      options: areaChartOptions
    })

    new Chart(areaChartCanvas_complition, {
      type: 'line',
      data: areaChartDataCompletion,
      options: areaChartOptions
    })


    new Chart(areaChartCanvas_enrolled, {
      type: 'line',
      data: areaChartDataEnrolled,
      options: areaChartOptions
    })

    //-------------
    //- LINE CHART -
    //--------------
    var lineChartCanvas = $('#lineChart').get(0).getContext('2d')
    var lineChartOptions = $.extend(true, {}, areaChartOptions)
    var lineChartData = $.extend(true, {}, areaChartData)
    lineChartData.datasets[0].fill = false;
    lineChartData.datasets[1].fill = false;
    lineChartData.datasets[2].fill = false;
    lineChartOptions.datasetFill = false

    var lineChart = new Chart(lineChartCanvas, {
      type: 'line',
      data: lineChartData,
      options: lineChartOptions
    })

    //-------------
    //- DONUT CHART -
    //-------------
    // Get context with jQuery - using jQuery's .get() method.
    <?php $x=0; foreach ($arr as $data) {  $x++?>
          var donutChartCanvas = $('#donutChart-<?php echo $x; ?>').get(0).getContext('2d')
   
    var donutData        = {
      labels: [
          'Completed',
          'Started',
      ],
      datasets: [
        {
          data: [<?php echo $data["completed"] ?>,<?php echo $data["started"] ?>],
          backgroundColor : ['#fdcb6e', '#55efc4'],
        }
      ]
    }
    var donutOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(donutChartCanvas, {
      type: 'doughnut',
      data: donutData,
      options: donutOptions
    })
    <?php } ?>
    //-------------
    //- PIE CHART -
    //-------------
    // Get context with jQuery - using jQuery's .get() method.
   
    var pieData        = {
      labels: [
          'Total User',
          'Loggin User',
      ],
      datasets: [
        {
          data: [<?php echo $totalusers ?>,<?php echo $loggedinusers ?>],
          backgroundColor : ['#55efc4', '#fdcb6e'],
        }
      ]
    }

    var pieChartCanvas = $('#pieChart').get(0).getContext('2d')
    var pieData        = pieData;
    var pieOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(pieChartCanvas, {
      type: 'pie',
      data: pieData,
      options: pieOptions
    })

    //-------------
    //- BAR CHART -
    //-------------
    var barChartCanvas = $('#barChart').get(0).getContext('2d')
    var barChartData = $.extend(true, {}, areaChartData)
    var temp0 = areaChartData.datasets[0]
    var temp1 = areaChartData.datasets[1]
    barChartData.datasets[0] = temp1
    barChartData.datasets[1] = temp0

    var barChartOptions = {
      responsive              : true,
      maintainAspectRatio     : false,
      datasetFill             : false
    }

    new Chart(barChartCanvas, {
      type: 'bar',
      data: barChartData,
      options: barChartOptions
    })

    var barChartCanvas = $('#barChart1').get(0).getContext('2d')
    var barChartData1 = $.extend(true, {}, corsesData)
    var temp0 = corsesData.datasets[0]
    var temp1 = corsesData.datasets[1]
    barChartData1.datasets[0] = temp1
    barChartData1.datasets[1] = temp0

    var barChartOptions = {
      responsive              : true,
      maintainAspectRatio     : false,
      datasetFill             : false
    }

    new Chart(barChartCanvas, {
      type: 'bar',
      data: barChartData1,
      options: barChartOptions
    })

    //---------------------
    //- STACKED BAR CHART -
    //---------------------
    var stackedBarChartCanvas = $('#stackedBarChart').get(0).getContext('2d')
    var stackedBarChartData = $.extend(true, {}, barChartData)

    var stackedBarChartOptions = {
      responsive              : true,
      maintainAspectRatio     : false,
      scales: {
        xAxes: [{
          stacked: true,
        }],
        yAxes: [{
          stacked: true
        }]
      }
    }

    new Chart(stackedBarChartCanvas, {
      type: 'bar',
      data: stackedBarChartData,
      options: stackedBarChartOptions
    })
  })
</script>

<?php

echo $output->footer();

?>
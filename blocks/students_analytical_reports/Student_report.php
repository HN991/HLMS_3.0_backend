<?php
require_once('../../config.php');
global $DB, $USER, $CFG, $PAGE;

$sql = 'SELECT c.* FROM {user_enrolments} ue INNER JOIN {enrol} e ON ue.enrolid=e.id INNER JOIN {course} c ON e.courseid = c.id WHERE ue.userid = ?';
$data = $DB->get_records_sql($sql, array($USER->id));
$user = $DB->get_record('user', array("id" => $USER->id));


$html = '<div class="page-center">

    <h4>Name of Student : Abhishek Kumar</h4>
    <h4>Student Information :Undifine Information</h4>
  
    <div class="down_sep">
        <table>
        <tr>
            <th>Coures Name</td>
            <th>Coures Progress</td>
            <th>Coures Complition(Status)</td>
        </tr>
        
        ';
    foreach ($data as $value) {

$html .= '<tr>
            <td>'.$value->fullname. '</td>
            <td>5%</td>
            <td>Inprogressing</td>
        </tr>';
    }
$html .= '
        <tr>
            <td>Development Mobile Application</td>
            <td>0%</td>
            <td>Not Started</td>
        </tr>
        <tr>
            <td>Development Web Application</td>
            <td>100%</td>
            <td>Completed</td>
        </tr>
        </table>
    </div>

</div>';


echo $OUTPUT->header();
// echo '<pre>';
// print_r($data);
// echo '</pre>';
echo $html;
echo $OUTPUT->footer();


?>

<style>
    .down_sep {
        width: 100%;
        max-width: 100%;
    }

    tbody tr:nth-child(1) {
        font-size: 21px;
    }

    div#region-main-box .page-center h4 {
        margin: 20px;
        align-self: baseline;
    }

    div#region-main-box .page-center {
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        flex-direction: column;
    }

    table {
        font-family: arial, sans-serif;
        border-collapse: collapse;
        width: 100%;
    }

    td,
    th {
        border: 1px solid #000;
        text-align: center;
        padding: 8px;
        font-weight: bold;
    }

    tr:nth-child(even) {
        background-color: #dddddd;
    }
</style>
<?php
/**
 * Created by IntelliJ IDEA.
 * User: dzero
 * Date: 12/16/15
 * Time: 5:02 PM
 */

require_once('../../config.php');
require_once "$CFG->dirroot/local/users/locallib.php";
require_once "$CFG->dirroot/local/training_management/manage_batches_lib.php";

require_once($CFG->dirroot . '/local/hierarchy/lib.php');

require_login();

$context = context_system::instance();
require_capability("moodle/user:create", $context);

$sitecontext = context_system::instance();


$PAGE->set_context($context);
$PAGE->set_pagelayout("fopadmin");
$PAGE->set_url('/local/users/index.php', array());
$PAGE->set_title("Learning path user management");
$PAGE->set_heading("Learning path user management");
$PAGE->requires->js('/local/authorization/js/jquery.twbsPagination.min.js', false);

$canview = true;

$mode = optional_param('mode', 0, PARAM_INT);
$lpath = required_param('id', PARAM_INT);

$node = null;
if ($CFG->hierarchy_enable) {
    $mynode = hierarchy_get_node_by_user($USER->id);
    $node = optional_param('node', $mynode->id, PARAM_INT);
    $node = hierarchy_get_node($node);
} else {
    $node = hierarchy_get_node_by_user();
}

$pathdata = $DB->get_record('learning_paths', ["id" => $lpath]);

echo $OUTPUT->header();
?>

<style>
    .row {
        margin-left: -15px;
        margin-right: 0px;
    }

    #errormsgemail a {
        display: none;
    }

    tbody#uploadusertable tr td span a {
        display: none;
    }

</style>

<div id="manage_user">

    <div class="row heading">
        <div class="col-xs-12 page-header">
            <h1 class="page-title"><img
                        src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/learningpath_icon.png' ?>'
                        style="margin-right: 10px; display: inline-block">Learning path user management</h1>
            <p class="page-description"></p>
        </div>
    </div>

    <div class="table-responsive">
        <div id="success_message"></div>
        <p style="margin-left: 20px">Path name :&nbsp;<?php echo $pathdata->name ?></p>
        <button class="clearclass" id="clearsearch"
                style="background-color: #7f8fab;border: none;color: white;padding: 0px;text-align: center;text-decoration: none;display: inline-block;margin: 10px 2px;border-radius: 50%;position: absolute;right: 20px;z-index: 1;width: 21px;opacity:0.7">
            X
        </button>

        <table style="position:none !important;padding: 7px 0px !important;" id="example" class="display" width="100%"
               cellspacing="0">
            <thead>
            <tr>
                <!-- <th></th> -->
                <th>Enrollment Id</th>
                <th>Full name</th>
                <th>Email</th>
                <th>Designtion</th>
                <th>Emp. ID</th>
                <th>Hierarchy</th>
                <th>Start Date</th>
                <th>Current Milestone</th>
                <th>Path Progress</th>
                <th>Completed Date</th>
                <th>userid</th>
                <th style="padding-left: 58px !important;width: 53px;">Actions</th>
            </tr>
            </thead>
            <tfoot>
            <tr>
                <!-- <th></th> -->
                <th>Enrollment Id</th>
                <th>Full name</th>
                <th>Email</th>
                <th>Designtion</th>
                <th>Emp. ID</th>
                <th>Hierarchy</th>
                <th>Start Date</th>
                <th>Current Milestone</th>
                <th>Path Progress</th>
                <th>Completed Date</th>
                <th>userid</th>
                <th style="padding-left: 58px !important;width: 53px;">Actions</th>
            </tr>
            </tfoot>
        </table>
    </div>

</div>


<div class="modal fade" id="mdl-useroverwrite" role="dialog">
    <div class="modal-dialog">

        <!-- Modal content-->
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"></button>
                <h4 class="modal-title">User overwrite</h4>
            </div>
            <div class="modal-body">

                <div class="mdl-part" style="    margin-bottom: 25px;">
                    <h6>Path Re-assign</h6>

                    <button class="btn button_base" id="btnpath-re-assign">Re-assign to path</button>
                </div>

                <div class="mdl-part">

                    <h6>Extend Current step</h6>


                    <p class="current_duration">Current duration: 24 days, Expires on 23/08/2019 </p>

                    <p class="current_duration">Extend duration by:</p>

                    <div class="mdlinline-form">

                    <input type="number" class="form-control" id="input-duration" min="0" placeholder="Eg: 25"
                           style="width: 25%;">

                    <span class="days-count">Days</span>

                    <button class="btn button_base" id="btn-extend">Extend</button>
                    </div>

                </div>

            </div>
        </div>
        <!--                <div class="modal-footer">-->
        <!--                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>-->
        <!--                </div>-->
    </div>

</div>
</div>


<script src="<?php echo $CFG->wwwroot . '/local/users/jquery.dataTables.min.js' ?>"></script>
<link href="<?php echo $CFG->wwwroot . '/local/users/jquery.dataTables.min.css' ?>" rel="stylesheet">
<link href="<?php echo $CFG->wwwroot ?>/local/users/user.css" rel="stylesheet">
<script src='<?php echo "$CFG->wwwroot/local/course_pool/bootstrap-treeview.js"; ?>'></script>

<script>
    var lpath =<?php echo $lpath;?>;
    var uMode = 0;
    var uNode = 0;
    var SELECTED_NODEID = null;

    <?php if($CFG->hierarchy_enable) { ?>
    document.addEventListener(HIERARCHY.events.NodeSelect, function (e) {
        uNode = e.id;
        console.log('Node: ' + e.id);
        table.ajax.reload();
        // table.ajax.url(M.cfg.wwwroot + '/local/users/ajax.php?' + req).load();
    });

    document.addEventListener(HIERARCHY.events.ModeChange, function (e) {
        //uNode = HIERARCHY.current;
        uMode = e.mode;
        console.log('Mode: ' + e.mode);
        //var req = {node : uNode , mode : uMode};
        table.ajax.reload();
        // table.ajax.url(M.cfg.wwwroot + '/local/users/ajax.php?' + req).load();
    });
    <?php
    if ($mode == 1) {
        echo "HIERARCHY.setToOnly();";
    } else {
        echo "HIERARCHY.setToAll();";
    }
    ?>
    HIERARCHY.render(HIERARCHY.DB({id: "<?php echo $node->id; ?>"}).get()[0]);
    <?php } ?>

    function format(d) {

        // `d` is the original data object for the row
        return '<table cellpadding="5" cellspacing="0" border="0" style="padding-left:50px;">' +
            '<tr>' +
            '<td>Full name:</td>' +
            '<td>' + d.firstname + '</td>' +
            '</tr>' +
            '<tr>' +
            '<td>Extension number:</td>' +
            '<td>' + d.lastname + '</td>' +
            '</tr>' +
            '<tr>' +
            '<td>Extra info:</td>' +
            '<td>And any further details here (images etc)...</td>' +
            '</tr>' +
            '</table>';
    }

    var tree = <?php echo json_encode($tree)?>;
    $('#tree').treeview({
        selectedBackColor: '#d31145',
        color: "black !important",
        data: getTree(),
    });

    function getTree() {
        return tree;
    }

    $('#tree').on('nodeSelected', function (event, data) {
        SELECTED_NODEID = data.id;
        console.log(data);
    });

    $('#tree').on('nodeUnselected', function (event, data) {
        SELECTED_NODEID = null;
    });

    $(document).ready(function () {

        var userdata = [];
        table = $('#example').DataTable({
            // "dom": '<"top"fl>rt<"bottom"pi><"clear">',
            "serverSide": true,
            "paging": true,
            "ajax": {
                "url": M.cfg.wwwroot + '/local/learning_path/ajax.php',
                "type": "POST",
                "data": function (d) {
                    d.sesskey = M.cfg.sesskey;
                    d.action = "get_user_list";
                    d.node = uNode;
                    d.mode = uMode;
                    d.lpath = lpath;
                },
            },
            "columns": [

                {"data": "id"},
                {
                    "orderable": true,
                    "render": function (data, type, row) {
                        return row.firstname + " " + row.lastname;
                    },
                },
                {"data": "email"},
                {"data": "designationname"},
                {"data": "idnumber"},
                {"data": "hierarchy"},
                {"data": "timestart"},
                {"data": "stepname"},
                {"data": "progress"},
                {"data": "timecompleted"},
                {"data": "userid", "visible": false},
                {
                    "orderable": false,
                    "data": "Actions",
                    "defaultContent": '',
                    "render": function () {
                        return '<a href="#" id="edituserbtn" data-toggle="tooltip" title="User edit"><span class="glyphicon glyphicon-edit" ></span></a><a href="#" id="deleteuserbtn" style="margin: 33px;" data-toggle="tooltip" title="User enrollment delete"><span class="glyphicon glyphicon-trash" ></span></a><a href="#" id="progressuserbtn"> <i class="fa fa-code-fork" aria-hidden="true" style="font-size: 17px;"></i> </a>';
                    },
                },
            ],
            "order": [[0, 'asc']],

            "language": {
                "search": "_INPUT_",
                "searchPlaceholder": "Search users with Name, Email or Employee ID"
            }
        });

        // Add event listener for opening and closing details
        $('#example tbody').on('click', 'td.details-control', function () {
            console.log("Comming");
            var tr = $(this).closest('tr');
            var tdi = tr.find("i.fa");
            var row = table.row(tr);

            if (row.child.isShown()) {
                // This row is already open - close it
                row.child.hide();
                tr.removeClass('shown');
                tdi.first().removeClass('fa-minus-square');
                tdi.first().addClass('fa-plus-square');
            }
            else {
                // Open this row
                console.log(row.data());

                row.child(format(row.data())).show();
                tr.addClass('shown');
                tdi.first().removeClass('fa-plus-square');
                tdi.first().addClass('fa-minus-square');
            }
        });
    });


    $(document).on("click", "a[id='deleteuserbtn']", function (e) {
        var tr = $(this).closest('tr');
        var row = table.row(tr);
        var id = row.data().id;
        var req = {
            id: id
        };
        swal({
                title: "Are you sure?",
                text: "Do you want to delete this user?",
                type: "warning",
                showCancelButton: true,
                confirmButtonColor: "#DD6B55",
                confirmButtonText: "Yes",
                cancelButtonText: "No",
                closeOnConfirm: false,
                closeOnCancel: false
            },
            function (isConfirm) {
                if (isConfirm) {
                    callfop('/local/learning_path/ajax.php', 'deleteuser', req, function (ret) {
                        if (ret.outcome == true) {
                            swal("Deleted!", "User has been deleted.", "success");
                            table.ajax.reload();
                        }
                        else {
                            swal("Cancelled", ret.outcome, "error");
                        }
                    });
                } else {
                    swal("Cancelled", "User has not been removed.", "error");
                }

            });
    });

    $(document).on("click", "a[id='progressuserbtn']", function (e) {
        var tr = $(this).closest('tr');
        var row = table.row(tr);
        var user = row.data().userid;
        window.open(M.cfg.wwwroot + "/local/learning_path/paths.php?id=" + lpath + "&userid=" + user);
    });

    $(document).on("click", "a[id='edituserbtn']", function (e) {
        var tr = $(this).closest('tr');
        var row = table.row(tr);
        var user = row.data().userid;
        $('#btn-extend').data('pathid', lpath);
        $('#btn-extend').data('userid', user);
        $('#input-duration').val("");
        $('#mdl-useroverwrite').modal('show');

    });

    $('#btn-extend').click(function () {
        var duration = $('#input-duration').val();
        var pathid = $('#btn-extend').data('pathid');
        var userid = $('#btn-extend').data('userid');
        var data = {
            "pathid": pathid,
            "userid": userid,
            "duration": duration
        }
        callfop('/local/learning_path/ajax.php', 'stepextend', data, function (ret) {
            if (ret.outcome == true) {
                $('#mdl-useroverwrite').modal('hide');
                swal("", "Setp extended successfully", "success");
                table.ajax.reload();
            }
            else {
                swal("Cancelled", ret.outcome, "error");
            }
        });
    })
    $('#btnpath-re-assign').click(function () {
        var pathid = $('#btn-extend').data('pathid');
        var userid = $('#btn-extend').data('userid');
        var data = {
            "pathid": pathid,
            "userid": userid

        }
        callfop('/local/learning_path/ajax.php', 'reassign', data, function (ret) {
            if (ret.outcome == true) {
                $('#mdl-useroverwrite').modal('hide');
                swal("", "Path Re-assign successfully", "success");
                table.ajax.reload();
            }
            else {
                swal("Cancelled", ret.outcome, "error");
            }
        });

    })
</script>


<?php
echo $OUTPUT->footer();
?>

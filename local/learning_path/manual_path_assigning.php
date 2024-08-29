<?php
/**
 * Created by IntelliJ IDEA.
 * User: dryize
 * Date: 9/12/14
 * Time: 1:50 PM
 */

require_once("../../config.php");


require_once("../../fop-lib.php");

require_once('lib.php');
force_login();

$context = context_system::instance();
require_capability('local/learning_path:assign', $context);

$selected_users = optional_param('selected_users', null, PARAM_TEXT);
$pathid = required_param('id', PARAM_INT);


if ($selected_users !== null) {
    $selected_users = explode(',', $selected_users);
    $tmp = $DB->get_records_list('user', 'id', $selected_users, 'id', 'id, username, firstname, lastname, department, aim, idnumber');
    $selected_users = array();
    foreach ($tmp as $user) {
        array_push($selected_users, $user);
    }
}
//var_dump($selected_courses);

//mp($selected_courses);
$PAGE->set_context($context);
$PAGE->set_title("Learning path assigning");
$PAGE->set_heading("Learning path assigning");
$PAGE->set_pagelayout("custom");
$PAGE->set_url($CFG->wwwroot . "/local/learning_path/manual_path_assigning.php");

echo $OUTPUT->header();

if (!can_assign_path($pathid)) {
    echo "You dont have permission";
    echo $OUTPUT->footer();
    die();
}
?>
<style>
    .alternate .description {
        margin: 0;
        padding: 0;
        height: 30px;
        line-height: 30px;
        margin-top: 30px;
    }

    .alternate img {
        display: block !important;
        margin: 0;
        padding: 0;
        float: right;
    }

    .assign-course .navset > div {
        text-align: center;
    }

    .assign-course .navset input {
        margin: 0 !important;
    }
</style>

<div id="maualpath_assing">

    <div class="row heading">
        <div class="col-xs-12 page-header">
            <h1 class="page-title"><img
                        src='<?php echo $CFG->wwwroot . '/theme/fop/pix/learning_path/learningpath_icon.png' ?>'
                        style="margin-right: 10px; display: inline-block">Learning path Assigning</h1>
        </div>
        <!--    <div class="col-xs-6 page-header" style="text-align: right;">-->
        <!--        <div class="alternate">-->
        <!--            <p class="description">Select Users</p>-->
        <!---->
        <!--        </div>-->
        <!--    </div>-->
    </div>

    <div class="assign-course step1 col-xs-12" style="float: none">
        <div class="row panels panelset clearfix">
            <div>
                <div style="padding-bottom: 38px;">
                    <?php if (isset($CFG->hierarchy_node_category)) { ?>
                        <div class="form-group">
                            <label class="control-label col-sm-3" for="name">Channel:</label>
                            <div class="col-sm-3">
                                <button type="button" class="btn btn-default btn-sm dropdown-toggle"
                                        style="min-width: 126px" data-toggle="dropdown">Select Channel <span
                                            class="caret" style="vertical-align: middle"></span></button>
                                <ul class="dropdown-menu" id="addtrainne-node-category-dropdown"
                                    style="min-width: 126px">
                                    <li><a href='#' class='small' data-value='-1' tabIndex='-1'><input type='checkbox'/>All
                                            Channels</a></li>
                                    <li><a href='#' class='small' data-value='0' tabIndex='-1'><input
                                                    class='list-checkbox' type='checkbox'/>Other</a></li>
                                    <?php
                                    global $DB;
                                    $node_categories = null;
                                    if (isset($CFG->hierarchy_node_category)) {
                                        $node_categories = $CFG->hierarchy_node_category;
                                        if ($node_categories) {
                                            foreach ($node_categories as $key => $value) {
                                                echo " <li><a href='#' class='small' data-value='$key' tabIndex='-1'><input class='list-checkbox' type='checkbox'/>$value</a></li>";
                                            }
                                        }
                                    }
                                    ?>
                                </ul>
                            </div>
                        </div>
                    <?php } ?>
                    <div class="form-group">
                        <label class="control-label col-sm-3" for="name">Designation Type:</label>
                        <div class="col-sm-3">
                            <button type="button" class="btn btn-default btn-sm designation-dropdown dropdown-toggle"
                                    data-toggle="dropdown">Select Designation type <span class="caret"
                                                                                         style="vertical-align: middle"></span>
                            </button>
                            <ul class="dropdown-menu" id="addtrainne-user-designation-dropdown"
                                style="height: 300px; overflow: scroll;">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-addon" id=""><i class="fa fa-search"
                                                                             aria-hidden="true"></i></span>
                                    <input type="text" class="form-control designation-search-box" placeholder="Search"
                                           aria-describedby="sizing-addon1">
                                </div>
                                <li><a href='#' class='small' data-value='0' tabIndex='-1'><input type='checkbox'
                                                                                                  checked/>All
                                        Designations</a></li>
                                <li><a href='#' class='small' data-value='null' tabIndex='-1'><input
                                                class='list-checkbox' type='checkbox'/>Other</a></li>
                                <?php
                                global $DB;
                                $userdesignations = null;
                                $userdesignations = $DB->get_records('user_designation', ["deleted" => 0]);
                                if ($userdesignations) {
                                    foreach ($userdesignations as $userdesignation) {
                                        echo " <li><a href='#' class='small' data-value='$userdesignation->id' tabIndex='-1'><input class='list-checkbox' type='checkbox' />$userdesignation->name [$userdesignation->code]</a></li>";
                                    }
                                }
                                ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="all box" id="allusers">
                    <div class="table-body">
                        <div class="container-fluid header">
                            <div class="row">
                                <div class="col-xs-6 text">All Users</div>
                                <div class="col-xs-6">
                                    <div class="search">
                                        <input type="text" placeholder="Search users">
                                        <span class="glyphicon glyphicon-remove"></span>
                                    </div>
                                </div>
                                <span class="action sendall">
                    <i class="fa fa-2x fa-angle-double-right" aria-hidden="true"></i>
                </span>
                            </div>
                        </div>
                        <div class="container-fluid users elems">
                            <p>Please select a node in the hierarchy</p>
                        </div>
                    </div>
                    <div class="paging">
                    </div>
                </div>
                <div class="selected box" id="selected-users">
                    <div class="table-body">
                        <div class="container-fluid header">
                            <div class="row">
                                <div class="col-xs-6 text">Selected Users</div>
                                <div class="col-xs-6">

                                </div>
                                <span class="action removeall">
                      <i class="fa fa-2x fa-angle-double-left" aria-hidden="true"></i>
                  </span>
                            </div>
                        </div>
                        <div class="container-fluid users elems">

                        </div>
                    </div>
                </div>
            </div>
            <div class="navset">
                <div class="col-xs-3"></div>
                <div class="col-xs-3">


                    <input type="button" onclick="collect_data()" value="Enroll" class="btn previous">


                </div>

                <div class="col-xs-3"></div>
            </div>
        </div>
    </div>


    <div class="full-curtain" id="full-curtain"></div>

</div>

<script>

    $('#editing-switch').hide();

    var loaded_users = <?php echo($selected_users !== null ? json_encode($selected_users) : 'null'); ?>;

    if (loaded_users != null && loaded_users.length > 0) {
        for (var i = 0; i < loaded_users.length; i++) {
            $('#selected-users .container-fluid.users').append(userRow(loaded_users[i]));
        }
    }
    var addtrainnenodecategory = [];
    var addtrainneuserdesignations = [];
    addtrainneuserdesignations = select_all_dropdown('#addtrainne-user-designation-dropdown', 1);
    $('#addtrainne-node-category-dropdown a').on('click', function (event) {

        var $target = $(event.currentTarget),
            val = $target.attr('data-value'),
            $inp = $target.find('input'),
            idx;

        if (( idx = addtrainnenodecategory.indexOf(val) ) > -1) {
            if (val == -1) {
                addtrainnenodecategory = select_all_dropdown('#addtrainne-node-category-dropdown', 0);
            }
            addtrainnenodecategory.splice(idx, 1);
            setTimeout(function () {
                $inp.prop('checked', false)
            }, 0);
        } else {
            addtrainnenodecategory.push(val);
            if (val == -1) {
                addtrainnenodecategory = select_all_dropdown('#addtrainne-node-category-dropdown', 1);
            }
            setTimeout(function () {
                $inp.prop('checked', true)
            }, 0);
        }
        $(event.target).blur();
        loadAllPage(0);
        // console.log(addtrainnenodecategory);

        return false;
    });
    $('#addtrainne-user-designation-dropdown a').on('click', function (event) {
        var $target = $(event.currentTarget),
            val = $target.attr('data-value'),
            $inp = $target.find('input'),
            idx;

        if (( idx = addtrainneuserdesignations.indexOf(val) ) > -1) {
            if (val == 0) {
                addtrainneuserdesignations = select_all_dropdown('#addtrainne-user-designation-dropdown', 0);
            }
            addtrainneuserdesignations.splice(idx, 1);
            setTimeout(function () {
                $inp.prop('checked', false)
            }, 0);
        } else {
            addtrainneuserdesignations.push(val);
            if (val == 0) {
                addtrainneuserdesignations = select_all_dropdown('#addtrainne-user-designation-dropdown', 1);
            }
            setTimeout(function () {
                $inp.prop('checked', true)
            }, 0);
        }
        loadAllPage(0);
        $(event.target).blur();
        var userdesignationsDropdownText = "";
        if (addtrainneuserdesignations.length == 1) {
            userdesignationsDropdownText = $('a[data-value="' + userdesignations[0] + '"]').text();
        } else if (addtrainneuserdesignations.length > 1) {
            userdesignationsDropdownText = addtrainneuserdesignations.length + " Selected";
        } else {
            userdesignationsDropdownText = "Select Designation";
        }
        $('.designation-dropdown').html(userdesignationsDropdownText + '<span class="caret" style="vertical-align: middle"></span>');

        //   console.log(addtrainnenodecategory);

        return false;
    });

    $(".designation-search-box").keyup(function () {
        console.log($(this).val());
        var filter = $(this).val();
        var found = false;
        $("#addtrainne-user-designation-dropdown li a").each(function () {
            console.log($(this));
            if ($(this).html().search(new RegExp(filter, "i")) < 0) {
                $(this).parent().fadeOut();
                //console.log("fa-" + $(this).parent().parent().parent());
            } else {
                $(this).parent().show();
                found = true;
                // console.log($(this).parent().parent().parent());
            }
        });
    });

    function select_all_dropdown(divid, status) {
        var tmparray = [];
        var checkbox = $(divid + ' a');
        if (status) {
            checkbox.each(function (obj) {
                var $target = $(this);
                val = $target.attr('data-value');
                $inp = $(this).find('.list-checkbox');
                $inp.prop('checked', true);
                if (tmparray.indexOf(val) < 0) {
                    tmparray.push(val);
                    //   console.log(tmparray);
                }
            })
        } else {
            checkbox.each(function (obj) {
                var $target = $(this);
                val = $target.attr('data-value');
                $inp = $(this).find('.list-checkbox');
                $inp.prop('checked', false);
            })
            //  console.log(tmparray);
        }
        return tmparray;
    }

    function addUserRow(user) {

        var department = (typeof(user.department) == "undefined") ? "N/A" : user.department;
        var idNum = (user.idnumber == "") ? "N/A" : user.idnumber;

        return '<div data-user=\'' + btoa(unescape(encodeURIComponent(JSON.stringify(user)))) + '\' data-id="' + user.id + '" class="row user dark">' +
            '<div class="wrapper">' +
            '<span>' + user.firstname + ' ' + user.lastname + '</span>' +
            '<span class="depatment">Department : ' + department + '</span>' +
            '<span class="idnumber">ID : ' + idNum + '</span>' +
            '</div>' +
            '<span onclick="adduser(' + user.id + ')" class="glyphicon glyphicon-arrow-right adduser"></span>' +
            '</div>';
    }

    function userRow(user) {

        var department = (typeof(user.department) == "undefined") ? "N/A" : user.department;
        var idNum = (user.idnumber == "") ? "N/A" : user.idnumber;

        return '<div data-user=\'' + btoa(unescape(encodeURIComponent(JSON.stringify(user)))) + '\' data-id="' + user.id + '" class="row user">' +
            '<div class="wrapper">' +
            '<span>' + user.firstname + ' ' + user.lastname + '</span>' +
            '<span class="depatment">Department : ' + department + '</span>' +
            '<span class="idnumber">ID : ' + idNum + '</span>' +
            '</div>' +
            '<span onclick="removeuser(' + user.id + ')" class="glyphicon glyphicon-remove removeuser"></span>' +
            '</div>';
    }

    var SEARCH_ALL = '';
    var PAGE = 0;
    var STATE = 0;
    var _PERPAGE = 4;

    var CURRENT_NODE = 1;
    <?php echo 'var pathid=' . $pathid . ';';?>
    function collect_data() {
        var data = get_selected_usres();
        if (data.length == 0) {
            alert("Select at least one user");
            return false;
        }

        var data = {
            'pathid': pathid,
            'userid': JSON.stringify(data),
        }
        callfop("/local/learning_path/ajax.php", "manualuserenroment", data, function (ret) {
            if (!ret.error) {
                console.log(ret.outcome);
                swal("Enrolment!", "Path Enrolment Success.", "success");
                window.location.href = "<?php echo $CFG->wwwroot ?>/local/learning_path/all_paths.php";
            } else {
                swal("Cancelled", '', "error");
            }
        });


        console.log(data);
    }

    function get_selected_usres() {
        var sel = [];
        $('#selected-users .users .user').each(function (index, val) {
            sel.push($(val).data('id'));
        });
        return sel;
    }

    function loadAllPage(id) {
        if (!lock()) return;
        CURRENT_NODE = HIERARCHY.current;
        $('#allusers .container-fluid.users').html('<img src="<?php echo $CFG->wwwroot;?>/local/hierarchy/loader.gif">');
        var req = {
            page: id, perpage: _PERPAGE, "search": SEARCH_ALL,
            count: 1, node: CURRENT_NODE, mode: HIERARCHY.mode,
            nodecategory: JSON.stringify(addtrainnenodecategory),
            designations: JSON.stringify(addtrainneuserdesignations)
        };

        callfop("/local/hierarchy/ajax.php", "node_users", req, function (data) {

            if (data.error == false) {
                var selected = get_selected_usres();
                var html = "";
                PAGES = data.pages;
                $.each(data.users, function (i, user) {
                    if (!selected.contains(Number(user.id))) {
                        html += addUserRow(user);
                    }
                });
                $('#allusers .container-fluid.users').html(html);

                var pages = "Page " + (data.page + 1) + " of " + data.pages + "( " + data.count + " users )";
                var html = '<button class="arrow prev" onclick="prev();"></button><div class="pages">' + pages
                    + '</div><button class="arrow next" onclick="next();"></button>';
                $('#allusers .paging').html(html);
            }
            unlock();
        });
    }

    $('#allusers .search input').keypress(function (e) {
        if (e.which == 13) {
            SEARCH_ALL = $('#allusers .search input').val();
            loadAllPage(0);
            $('#allusers .search span').show();
            updateNext();

        }
    });

    $('#allusers .search span').click(function (e) {
        SEARCH_ALL = "";
        $('#allusers .search input').val("");
        loadAllPage(0);
        $('#allusers .search span').hide();
    });


    $('.removeall').click(function (e) {
        var elem = $('#selected-users .users.elems');
        elem.html('');
        loadAllPage(0);
    });
    $('#allusers .sendall').click(function (e) {
        if (!lock()) return;
        CURRENT_NODE = HIERARCHY.current;
        $('#allusers .container-fluid.users').html('');
        var req = {
            page: 0, perpage: 5000, "search": "",
            count: 0, node: CURRENT_NODE, mode: HIERARCHY.mode
        };

        callfop("/local/hierarchy/ajax.php", "node_users", req, function (data) {
            if (typeof data == "string") data = JSON.parse(data);
            if (data.error == false) {
                var selected = get_selected_usres();
                var html = "";
                $.each(data.users, function (i, user) {
                    if (!selected.contains(Number(user.id))) {
                        html += userRow(user);
                    }
                });
                $('#selected-users .container-fluid.users').append(html);
                $('#allusers .paging').html('');
            }
            unlock();
            updateNext();
        });

    });

    function adduser(id) {
        var elem = $('#allusers .user[data-id=' + id + ']');
        var user = elem.data('user');
        user = JSON.parse(atob(user));
        $('#selected-users .container-fluid.users').append(userRow(user));
        elem.remove();
        updateNext();


    }

    function removeuser(id) {
        var elem = $('#selected-users .user[data-id=' + id + ']');
        var user = elem.data('user');
        user = JSON.parse(atob(user));
        $('#allusers .container-fluid.users').append(addUserRow(user));
        elem.remove();
        updateNext();


    }

    document.addEventListener(HIERARCHY.events.NodeSelect, function (e) {
        CURRENT_NODE = e.id;
        loadAllPage(0);
    });

    document.addEventListener(HIERARCHY.events.ModeChange, function (e) {
        loadAllPage(0);
    });

    function next() {
        if (PAGE < PAGES - 1) {
            PAGE++;
            loadAllPage(PAGE);
        }
    }

    function prev() {
        if (PAGE > 0) {
            PAGE--;
            loadAllPage(PAGE);
        }
    }

    var AJAX_PENDING = false;

    function lock() {
        if (AJAX_PENDING) return false;
        else {
            AJAX_PENDING = true;
            HIERARCHY.lock();
            LOADER.showWait();
            return true;
        }
    }

    function unlock() {
        AJAX_PENDING = false;
        HIERARCHY.unlock();
        LOADER.hideWait();
        return true;
    }

    HIERARCHY.setToOnly();

    function updateNext() {
        ($('#selected-users .users.elems .row.user').length > 0) ? $('.btn.next').prop("disabled", false) : $('.btn.next').prop("disabled", true);
    }

    updateNext();
</script>

<?php
echo $OUTPUT->footer();
?>


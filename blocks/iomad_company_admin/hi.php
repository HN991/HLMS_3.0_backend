<?php
/**
 * Created by IntelliJ IDEA.
 * User: dryize
 * Date: 8/12/14
 * Time: 4:29 PM
 */

require_once("../../config.php");
require_once('lib.php');
require_once('lib_hi.php');
require_once('hi/locallib.php');


$PAGE->requires->js('/blocks/iomad_company_admin/hi/d3.v3.min.js',true);
$PAGE->requires->css('/blocks/iomad_company_admin/hi/bootstrap4-toggle.min.css',true);
$PAGE->requires->css('/blocks/iomad_company_admin/hi/colpick.css',true);
$PAGE->requires->css('/blocks/iomad_company_admin/hi/styles.css');
$syscontext = context_system::instance();
require_capability("local/hierarchy:nodes_modify", $syscontext);
$PAGE->set_pagelayout("admin");
$PAGE->set_context($syscontext);
$PAGE->add_body_class("admin");
$PAGE->set_url($CFG->wwwroot . "/blocks/iomad_company_admin/hi.php");

$PAGE->set_title("Manage Hierarchy");
$PAGE->set_heading("Manage Hierarchy");

echo $OUTPUT->header();

$CAN_EDIT = true;

//if (has_capability('local/hierarchy:levels_modify', $syscontext)) $CAN_EDIT =true;

/*****
 * Process Upload CSV
 */


$start = time();
$NODE = get_node_by_user($USER->id);
if(is_siteadmin()){
    $NODE = hierarchy_get_top_node();
}

if($NODE===false){
    print_error("You don't have permission");
}

$node = null;
$node = $NODE;
$tree = [];


if(isset($_FILES['csvFile']) &&
    (is_siteadmin() || has_capability('local/hierarchy:import_from_file',$syscontext) && $NODE->parent==0)){
    $file = $_FILES['csvFile'];
    $update = optional_param('update',true,PARAM_BOOL);
    if (!file_exists($CFG->dataroot . '/upload/')) {
        mkdir($CFG->dataroot . '/upload/', 0777, true);
    }

    $targetPath = $CFG->dataroot . '/upload/' . time() . ".csv"; //4

    if($file['type'] != 'text/csv'){
        $csvMsg = "<p class='bg-warning'>Uploaded file was not a csv file.</p>";
    }else if(move_uploaded_file( $file["tmp_name"], $targetPath)){
        $msg = hierarchy_update_from_csv($targetPath,$update);
        if($msg !== false){
            $csvMsg = "<p>{$msg}</p>";
        }else{
            $csvMsg = "<p class='bg-warning'>fail.</p>";
        }
    }else{
        $csvMsg = "<p class='bg-warning'>fail.</p>";
    }
}

$users = array();

/**** Hierarchy Tree ****/
$nodes = getChilds($NODE->id,true);//has_capability('local/hierarchy:levels_modify', $syscontext)
//$NODE->members = getCount($NODE->reference);
$NODE->members = getCount($NODE->reference);
$NODE->children = $nodes;

function rColor(){
    $rand = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9', 'a', 'b', 'c', 'd', 'e', 'f');
    $color = '#'.$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)].$rand[rand(0,15)];
    return $color;
}

function getCount($ref){
    global $DB;
  //  $c = $DB->count_records('cohort_members',array('cohortid' => $ref));
    $c = $DB->count_records_sql("SELECT count(*) FROM {cohort_members} cm, {user} u WHERE u.id=cm.userid and u.deleted=0 AND u.confirmed=1 and cm.cohortid = $ref");
    return $c;
}

function getChilds($id,$addE=false){
    $t = hierarchy_get_child_nodes(1);
    $data = null;
    if(count($t)>0){
        $data =array();
        foreach($t as $t2) {
            $t2->members = getCount($t2->reference);
            $t2->children = getChilds($t2->id,$addE);
            if($t2->abbreviation==null || $t2->abbreviation==""){
                $t2->abbreviation = substr($t2->label,0,1);
            }
            if($t2->children==null) {
                $t2->children = array();
            }
            //}
            array_push($data,$t2);
        }
    }else{
        $add = new stdClass();
        $add->abbreviation = "+";
        $add->children = null;
        $add->add = true;
        $add->id = intval($id) + 11200 + rand(123,12314);
        $add->parent = $id;
        $add->color = "#525250";
        return array($add);
    }

  if($addE) {
    $add = new stdClass();
    $add->abbreviation = "+";
    $add->children = null;
    $add->add = true;
    $add->id = intval($t2->id) + 11340 + rand(123,12314);
    $add->parent = $t2->parent;
    $add->color = "#525250";
    array_push($data, $add);
  }
    return $data;
}



?>
<script src='<?php echo "$CFG->wwwroot/blocks/iomad_company_admin/hi/bootstrap-treeview.js"; ?>'></script>

<style>

    .modal-content{
        padding: 0px 0px !important;
    }

    #editing-switch-div .toggle.btn{
          width: 150.375px !important;
          height: 38px !important;
          margin-bottom: 20px !important;
      }

</style>

<div class="row heading">
    <div class="col-xs-12 page-header">
        <p class="page-description">
            <?php if(!empty($csvMsg)) echo $csvMsg; ?>
        </p>
    </div>
</div>
<div class="container-fluid hierarchy">
    <div class="row" style="width: 960px;margin: 0 auto;">
        <div class="link unselectable" id="editing-switch-div">
            <input type="checkbox"  id="editing-switch"  data-on="EDITING ON" data-off="EDITING OFF" data-toggle="toggle" data-onstyle="outline-primary" data-offstyle="outline-secondary">
        </div>
        <div style="margin-left: 20px">
            <button onclick="download_hierachy_csv();" class="btn btn-danger">Download Hierarchy</button>
        </div>
    </div>
    <div class="row">
        <div id="graph"></div>
    </div>
    <div class="row details" id="details">
        <div class="container heading">
            <div class="inner">
                <h4>Properties <span></span></h4>
            </div>
        </div>
        <div class="container panels">
            <div class="row">
                <div id="properties" class="box">
                    <div class="form-group clearfix btn-edit">
                        <p style="float: left; padding: 10px 12px; padding-bottom: 0px;">Click the icon to edit the selected node.</p>
                        <?php
                            if (has_capability('local/hierarchy:nodes_modify', $syscontext)){
                                echo '<div class="elem" style="display: none" data-toggle="tooltip" data-placement="top" title="Edit details">
<i class="icon fa fa-pencil-square-o fa-fw " aria-hidden="true"></i>
</div>';
                            }
                        ?>
                    </div>
                    <div class="form-group">
                        <div class="label">Name</div>
                        <div class="elem"> <input disabled type="text" class="form-control" id="inputName" size="30" ></div>
                        <div class="clearfix"></div>
                    </div>
                    <div class="form-group">
                        <div class="label">Acronym</div>
                        <div class="elem"><input disabled type="text" class="form-control" id="inputAcronym" maxlength="5" size="5"></div>
                        <button class="cwheel" id="inputColor" disabled></button>
                        <div class="clearfix"></div>
                    </div>
                    <?php
                    if(isset($CFG->hierarchy_node_category)){
                    ?>
                    <div class="form-group">
                        <div class="label">Category</div>
                        <div class="elem">
                            <select id="inputCategory" class="form-control" name="category" style="width: 225px;" disabled>
                                <option value='0' class="unassigned" style="font-weight: 600">Not set Category</option>
                                <?php
                                   if(isset($CFG->hierarchy_node_category)){
                                        $nod_categorys =$CFG->hierarchy_node_category;
                                       foreach($nod_categorys as $key=>$value){
                                           echo "<option  value='$key'>$value</option>";
                                       }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="clearfix"></div>
                    </div>
                    <?php   } ?>

                    <div class="form-group">
<?php
    if ($CAN_EDIT){
        echo '<button class="btn btn-default save" disabled >Save</button>
            <button class="btn btn-default delete" disabled>Delete Node</button>';
    }
?>
                        <div class="clearfix"></div>
                    </div>
                </div>
                <div class="break"></div>
                <div id="detail" class="box">
                    <span class="users">250 users in this node</span>
                    <span class="msg">To view, add or remove users go to user manager view</span>
                    <div class="form-group">
                        <button class="btn btn-default btn-netural" data-toggle="modal" data-target="#usersDialog">User Manager</button>
                    </div>
                </div>
                <div class="clearfix"></div>
            </div>
            <?php if(is_siteadmin() || has_capability('local/hierarchy:import_from_file',$syscontext) && $NODE->parent==0) { ?>
                <div class="row" style="border-top: #bebbbb 2px solid;background-color: #f2dede">
                    <h3 style="padding-left: 10px">Danger Zone</h3>

                    <div class="row" style="background-color: transparent">
                        <div class="box" style="background-color: transparent;padding: 10px">
                            <form  enctype="multipart/form-data" method="post" action="<?php echo $CFG->wwwroot;?>/local/hierarchy/index.php" id="csvForm">
                                <div class="form-group">
                                    <label for="csvFile">File input</label>
                                    <input type="file" name="csvFile" id="csvFile">
                                    <p class="help-block">Upload a csv file. Sample file can be downloaded <a href="<?php echo $CFG->wwwroot;?>/local/hierarchy/sample_hierarcy_update.csv">here</a>.</p>
                                </div>
                            </form>
                            <button style="float: right;" onclick="upload_csv()" class="btn btn-danger">Save</button>
                        </div>
                        <div class="break-dangerzone" ></div>

                        <div class="box" style="background-color:  transparent;padding-left: 15%;padding-top: 5%;">
                            <button onclick="clear_hierarchy();" class="btn btn-danger">Clear Hierarchy</button>
                        </div>
                    </div>

                </div>
            <?php } ?>

        </div>

    </div>

    <div class="modal fade" id="usersDialog" tabindex="-1" role="dialog" aria-labelledby="usersDialogLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true"></span><span class="sr-only">Close</span></button>
                    <h4 class="modal-title" id="usersDialogLabel">Add/Remove Users <span style='font-size:16px; font-weight:400;'></span></h4>
                </div>
                <div class="modal-body clearfix panelset">
                    <div class="all-users box elems">
                        <div class="table-body">
                            <div class="container-fluid header ">
                                <div class="row">
                                    <div class="col-xs-6 text">Eligible users</div>
                                    <div class="col-xs-6">
                                        <div class="search">
                                            <input type="text" placeholder="Search">
                                            <span class="fa fa-close"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="container-fluid users elems">
                                <div class="row user">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="selected-users box">
                        <div class="table-body">
                            <div class="container-fluid header">
                                <div class="row">
                                    <div class="col-xs-6 text">Selected Users</div>
                                    <div class="col-xs-6">
                                        <div class="search">
                                            <input type="text" placeholder="Search">
                                            <span class="fa fa-close"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="container-fluid users elems">

                                <div class="row user">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer clearfix">
                    <div class="paging">
                        <button class="arrow prev"><i class="fa fa-chevron-left" aria-hidden="true"></i></button>
                        <div class="pages">
                        </div>
                        <button class="arrow next"><i class="fa fa-chevron-right" aria-hidden="true"></i></button>
                    </div>
                    <button type="button" class="button_base" id="edit-user" onclick="editUsers()">Add/Remove Users</button>
                    <button type="button" class="button_base" id="ok-user" data-dismiss="modal">Ok</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="myModal" role="dialog">
        <div class="modal-dialog" style="max-width: 1000px !important; width: 500px !important">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Move Users</h4>
                    <button id="popupbox" type="button" class="close" data-dismiss="modal">
                        <i class="fa fa-close" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div id="error_message"></div>
                    <div class="col-md-12" style="padding-left: 0;">
                        <div class="row">
                            <div class="col-md-12">
                                <label for="exampleInputEmail1">Hierarchy*</label>
                                <div id="tree" style="overflow: auto;overflow-y: auto;height: 411px;">
                                </div>
                            </div>
                        </div>
                    </div>
                    <input type="button" class="btn" value="Move and Delete" id="move-and-delete">
                    <input type="button" class="btn" value="Cancel" onClick="closeModel()">
                </div>
            </div>
        </div>
    </div>

    <script src="<?php echo $CFG->wwwroot;?>/blocks/iomad_company_admin/hi/bootstrap4-toggle.min.js"></script>
    <script src="<?php echo $CFG->wwwroot;?>/blocks/iomad_company_admin/hi/colpick.js"></script>
    <script>

            var SEARCH ='';
            var SEARCH_ALL ='';
            var PAGE =0;
            var STATE =0;
            var _PERPAGE = -1;
            var SELECTED_NODEID = null;
            var PAGES = 0;
            var AJAX_PENDING = false;
            var rootNode = <?php echo json_encode($NODE); ?>;//new TAFFY();
            var tree = <?php echo json_encode($tree)?>;
            var canEdit = false;

            resetUsersPop();
            function editUsers(){
                $('#usersDialog').addClass('edit');

                STATE=1;
                SEARCH='';
                $('#usersDialog .selected-users .search input').val("");
                $('#usersDialog .all-users .search input').val("");
                $('#usersDialog .modal-footer #edit-user').hide();
                $('#usersDialog .modal-dialog').animate({ 'width' : '980px'},300,function(){});
                $('#usersDialog .selected-users').animate({ 'width' : '470px'},300,function(){
                });
                setTimeout(function () {
                    $('#usersDialog .all-users').show(0);
                    $('#usersDialog .all-users').animate({ 'width' : '470px'},300,function(){
                        loadAllPage(0);
                        loadPage(-1);
                    });
                }, 200);

            }
            function resetUsersPop(){
                $('#usersDialog').removeClass('edit');
                $('#usersDialog .modal-footer #edit-user').show();
                $('#usersDialog .modal-dialog').css({ 'width' : '820px'});
                $('#usersDialog .selected-users').css({ 'width' : '100%'});
                $('#usersDialog .all-users').css({ 'width' : '0px','display' : 'none'});
            }
            function calcPerpage(){
                var h = $('#usersDialog .modal-body .users').height();
                // h = h - 80;
                _PERPAGE = Math.floor(h / 81);
                if(_PERPAGE<2) _PERPAGE =2;
            }
            function loadPage(id){
                $('#usersDialog .selected-users .container-fluid.users').html('<img src="<?php echo $CFG->wwwroot;?>/local/hierarchy/pix/loader.gif">');
                var req = {
                    page : id, perpage : _PERPAGE,
                    "search" : SEARCH, count : 1,
                    node : $('#properties').data('id')
                };
                console.log(req)
                callfop("/local/hierarchy/ajax.php","node_users",req,function(data){
                    if (typeof data == "string") data = JSON.parse(data);
                    if(data.error==false){
                        var html="";
                        if(STATE==0) PAGES=data.pages;
                        $.each(data.users ,function(i, user){
                            html += userRow(user);
                        });
                        $('#usersDialog .selected-users .container-fluid.users').html(html);

                        if(STATE==0) {
                            var pages = "Page " + (data.page+1 > data.pages ? data.pages : data.page + 1) + " of " + PAGES + " ( " + data.count + " users ) ";
                            $('#usersDialog .paging .pages').html(pages);
                        }
                    }
                })
            }
            function loadAllPage(id){
                $('#usersDialog .all-users .container-fluid.users').html('<img src="<?php echo $CFG->wwwroot;?>/local/hierarchy/pix/loader.gif">');
                var req = {
                    page : id, perpage : _PERPAGE, "search" : SEARCH_ALL,
                    count : 1, node : $('#properties').data('id')
                };

                callfop("/local/hierarchy/ajax.php","unassigned_users",req,function(data){
                    if (typeof data == "string") data = JSON.parse(data);
                    if(data.error==false){
                        var html="";
                        PAGES=data.pages;
                        $.each(data.users ,function(i, user){
                            html += addUserRow(user);
                        });
                        $('#usersDialog .all-users .container-fluid.users').html(html);

                        if(STATE==1) {
                            var pages = "Page " + (data.page+1 > data.pages ? data.pages : data.page + 1) + " of " + PAGES + "( " + data.count + " users )";
                            $('#usersDialog .paging .pages').html(pages);
                        }
                    }
                })
            }
            function userRow(user){
                return '<div data-user=\''+ btoa(unescape(encodeURIComponent(JSON.stringify(user)))) +'\' data-id="' + user.id + '" class="row user">' +
                    '<div class="wrapper">' +
                    '<span>' + user.firstname + ' ' + user.lastname + '</span>' +
                    '<span class="depatment">Department : ' + user.department+'</span>' +
                    '<span class="idnumber">ID : ' + user.idnumber+'</span>' +
                    '</div>' +
                    '<span onclick="removeuser('+ user.id +')" class="fa fa-chevron-left removeuser"></span>' +
                    '</div>';
            }
            function addUserRow(user){
                return '<div data-user=\''+ btoa(unescape(encodeURIComponent(JSON.stringify(user)))) +'\' data-id="' + user.id + '" class="row user dark">' +
                    '<div class="wrapper">' +
                    '<span>' + user.firstname + ' ' + user.lastname + '</span>' +
                    '<span class="depatment">Department : ' + user.department+'</span>' +
                    '<span class="idnumber">ID : ' + user.idnumber+'</span>' +
                    '</div>' +
                    '<span onclick="adduser('+ user.id +')" class="fa fa-chevron-right adduser"></span>' +
                    '</div>';
            }
            function adduser(id){
                if(!lock()) return false;
                var elem = $('#usersDialog .all-users .user.dark[data-id=' + id + ']');
                var user = JSON.parse(atob(elem.data('user')));

                callfop("/local/hierarchy/ajax.php","assign_user",{'node' : $('#properties').data('id'), 'user' : user.id},function(data) {
                    if (typeof data == "string") data = JSON.parse(data);
                    if (data.error == false) {
                        $('#usersDialog .selected-users .container-fluid.users').append(userRow(user));
                        elem.remove();
                    }
                    unlock();
                });
            }
            function removeuser(id){
                if(!lock()) return false;
                var elem = $('#usersDialog .selected-users .user[data-id=' + id + ']');
                var user = JSON.parse(atob(elem.data('user')));

                callfop("/local/hierarchy/ajax.php","remove_user",{'node' : $('#properties').data('id'), 'user' : user.id},function(data) {
                    if (typeof data == "string") data = JSON.parse(data);
                    if (data.error == false) {
                        $('#usersDialog .all-users .container-fluid.users').append(addUserRow(user));
                        elem.remove();
                    }
                    unlock();
                });
            }
            function colorToHex(color) {
                if (color.substr(0, 1) === '#') {
                    return color;
                }
                var digits = /(.*?)rgb\((\d+), (\d+), (\d+)\)/.exec(color);

                var r = parseInt(digits[2]);
                var g = parseInt(digits[3]);
                var b = parseInt(digits[4]);

                return "#" + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
            }
            function enable_edit(){
                $('#inputName').prop('disabled', false);
                $('#inputAcronym').prop('disabled', false);
                $('#inputColor').prop('disabled', false);
                $('#properties .btn.save').prop('disabled', false);
                $('#properties .btn.delete').prop('disabled', false);
                $('#inputCategory').prop('disabled', false);
            }
            function disable_edit(){
                $('#inputName').prop('disabled', true);
                $('#inputAcronym').prop('disabled', true);
                $('#inputColor').prop('disabled', true);
                $('#properties .btn.save').prop('disabled', true);
                $('#properties .btn.delete').prop('disabled', true);
                $('#inputCategory').prop('disabled', true);
            }
            function lock(){
                if(AJAX_PENDING) return false;
                else{
                    AJAX_PENDING = true;
                    return true;
                }
            }
            function unlock(){
                AJAX_PENDING = false;
                return true;
            }
            function getTree() {
                return tree;
            }
            function closeModel() {
                $('#myModal').modal('hide');
            }

            function getRandomColor() {
                var letters = '0123456789ABCDEF'.split('');
                var color = '#';
                for (var i = 0; i < 6; i++ ) {
                    color += letters[Math.floor(Math.random() * 16)];
                }
                return color;
            }

            $('document').ready(function () {
                $('#usersDialog').on('shown.bs.modal', function (e) {
                    console.log('model show')
                    SEARCH ='';
                    SEARCH_ALL ='';
                    PAGE =0;
                    STATE=0;
                    $('#usersDialog').removeClass('edit');
                    $('#usersDialog .modal-body').css({'height' : (window.innerHeight-230) +"px"});
                    $('#usersDialog .users').css({'height' : (window.innerHeight-320) +"px"});
                    STATE=0;
                    console.log('model show')
                    calcPerpage();
                    loadPage(0);
                });//496 405
                $('#usersDialog').on('hidden.bs.modal', function (e) {
                    console.log('model hidden')
                    resetUsersPop();
                });

                $('#usersDialog .paging .arrow.next').click(function(e){
                    if(PAGE < PAGES-1){
                        PAGE++;
                        if(STATE==0)loadPage(PAGE);
                        else loadAllPage(PAGE);
                    }
                });
                $('#usersDialog .paging .arrow.prev').click(function(e){
                    if(PAGE >0){
                        PAGE--;
                        if(STATE==0)loadPage(PAGE);
                        else loadAllPage(PAGE);
                    }
                });
                $('#usersDialog .selected-users .search input').keypress(function(e) {
                    if(e.which == 13) {
                        SEARCH = $('#usersDialog .selected-users .search input').val();
                        if(STATE==0)loadPage(0);
                        else loadPage(-1);
                        $('#usersDialog .selected-users .search span').show();
                    }
                });
                $('#usersDialog .all-users .search input').keypress(function(e) {
                    console.log(STATE);
                    if(e.which == 13) {
                        SEARCH_ALL = $('#usersDialog .all-users .search input').val();
                        if(STATE==1)loadAllPage(0);
                        else loadAllPage(-1);
                        $('#usersDialog .all-users .search span').show();
                    }
                });

                $('#usersDialog .selected-users .search span').click(function(e){
                    SEARCH = "";
                    $('#usersDialog .selected-users .search input').val("");
                    if(STATE==0)loadPage(-1);
                    else loadPage(0);
                    $('#usersDialog .selected-users .search span').hide();
                });

                $('#usersDialog .all-users .search span').click(function(e){
                    SEARCH = "";
                    $('#usersDialog .all-users .search input').val("");
                    if(STATE==0)loadAllPage(0);
                    else loadAllPage(-1);
                    $('#usersDialog .all-users .search span').hide();
                });
            })
            $('#inputColor').colpick({
                layout:'rgbhex',
                submit:0,
                colorScheme:'dark',
                color : '0f0',
                onChange:function(hsb,hex,rgb,el,bySetColor) {
                    $(el).css('background-color','#'+hex);
                    $(el).css('top',400);

                },
                onShow:function () {
                    $('.colpick').css('top',400);
                    $('.colpick').css('left', 390.5);
                }
            }).keyup(function(){
                $(this).colpickSetColor(this.value);
            });

            $('#properties .btn-edit .elem').click(function(e){
                enable_edit();
           });
            $('#properties .btn.save').click(function(e){
            HIERARCHY_M.save({
                node : $('#properties').data('id'),
                label : $('#inputName').val(),
                abbreviation : $('#inputAcronym').val(),
                category:$('#inputCategory option:selected').val(),
                color : colorToHex($('#inputColor').css( "background-color" ))
            },function(status){
                if(status==true){
                    var _node = $('.node#'+$('#properties').data('id'))
                    _node.css('fill', $('#inputColor').css( "background-color" ));
                    _node.find('text').html($('#inputAcronym').val());
                    disable_edit();
                }else{
                    alert("Failed to save (" + status + ")");
                }
            });
        });

            $(document).ready(function () {
                $('#properties .btn.delete').click(function(e){

                    Swal.fire({
                        title: 'What to want to do with existing hierarchy node users?',
                        text: "",
                        icon: 'warning',
                        showDenyButton:true,
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Move them to a diferent node',
                        denyButtonText: 'Remove them from hierarchy'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            var req = {};
                            req.selectednode = $('#properties').data('id');
                            callfop('/local/hierarchy/ajax.php', 'getNodeTree', req,  (ret) => {
                                if (ret.error == false) {
                                    createTree2(ret)
                                    $('#myModal').modal('show');
                                }
                                //   LOADER.hideWait();
                            });


                        }else if(result.isDenied){
                            HIERARCHY_M.delete($('#properties').data('id'),0,function(status){

                            });
                        }
                    })

                });
            })
            $('#move-and-delete').click(function () {
                console.log($('#properties').data('id'));
                console.log(SELECTED_NODEID);
                HIERARCHY_M.delete($('#properties').data('id'),SELECTED_NODEID,function(status){
                    console.log(status)
                    if(status ==true){
                        Swal.fire('','Node deleted successfully','success');
                        closeModel()
                    }else{
                        Swal.fire('',status,'error')
                    }

                });

            })
            var HIERARCHY_M = new (function() {

                var margin = {
                        top: 0,
                        right: 0,
                        bottom: 0,
                        left: 0
                    },
                    width = 960 - margin.right - margin.left,
                    height = 490 - margin.top - margin.bottom;

                var i = 0,
                    duration = 750,
                    rectW = 50,
                    radius = 25,
                    plus_radius = 15,
                    rectH = 50;

                var tree = d3.layout.tree().nodeSize([70, 40]);
                var diagonal = d3.svg.diagonal()
                    .projection(function (d) {
                        return [d.x , d.y ];
                    });

                var svg = d3.select("#graph").append("svg").attr("width", width).attr("height", height)
                    .call(zm = d3.behavior.zoom().scaleExtent([1,1]).on("zoom", redraw)).append("g")
                    .attr("transform", "translate(" + width/2 + "," + 50 + ")");

                //necessary so that zoom knows where to zoom and unzoom from
                zm.translate([width/2, 50]);

                rootNode.x0 = 0;
                rootNode.y0 = height / 2;

                function collapse(d) {
                    if (d.children) {
                        d._children = d.children;
                        d._children.forEach(collapse);
                        d.children = null;
                    }
                }

                if(rootNode.children!==null)rootNode.children.forEach(collapse);
                update(rootNode);

                setLabel(rootNode);


                function findNode(id,d) {
                    if(d.id==id){
                        return d;
                    }else if (d.children) {
                        for(var i=0;i< d.children.length;i++) {
                            var tmp= findNode(id, d.children[i]);
                            if(tmp!=undefined || tmp!=null)return tmp;
                        }
                        return null;
                    }
                }

        <?php if ($CAN_EDIT){ ?>
                this.save =function(node,callback){
                    callfop("/local/hierarchy/ajax.php","update_child",node,function(data){
                        //data=JSON.parse(data);
                        if(data.error==false){
                            var n=findNode(data.data.id,rootNode);
                            if(n==null){
                                alert("Error!");return;
                            }
                            n.color=data.data.color;
                            n.label=data.data.label;
                            n.abbreviation =data.data.abbreviation;
                            console.log(data.data)
                            update(rootNode);
                            disable_edit();
                            callback(true);
                        }else{
                            callback(data.msg);
                        }

                    });
                }

                this.delete =function(id,newnode,callback){
                    console.log(id)
                    console.log(newnode)
                    var node=findNode(id,rootNode);
                    if(node.children==undefined || node.children.length==1) {
                        callfop("/local/hierarchy/ajax.php", "delete_node", {"node": id,"newnode":newnode }, function (data) {
                            //data=JSON.parse(data);
                            if(data.error==false){
                                deleteNode(id,rootNode);
                                update(rootNode);
                                callback(true);
                            }else{
                                callback(data.msg);
                            }
                        });
                    }else{
                        alert("Cannot delete nodes with child nodes");
                    }
                }

                function deleteNode(id,d){
                    if (d.children) {
                        for(var i=0;i< d.children.length;i++) {
                            if(d.children[i].id==id){
                                d.children.splice(i,1);
                                return;
                            }
                        }
                        for(var i=0;i< d.children.length;i++) {
                            if(d.children[i].children!=undefined && d.children[i].children.length>0 ){
                                deleteNode(id, d.children[i]);
                            }
                        }
                    }
                }
        <?php } ?>
                function redraw() {
                    svg.attr("transform",
                            "translate(" + d3.event.translate + ")"
                            + " scale(" + d3.event.scale + ")");
                }

                this.reset = function() {
                    collapse(rootNode);
                    update(rootNode);
                    svg.attr("transform",
                            "translate(" + width/2 + "," + 50 + ")"
                            + " scale(1)");
                };

                function getPath(d){
                    if(d.parent && d.parent.id!=0){
                        var t=getPath(d.parent);

                        return  (t!=="" ? t + " / " : "") + d.abbreviation;
                    }else{
                        return "";
                    }
                }

                function setLabel(d){
                    if(!d.path) {
                        d.path=  getPath(d);
                    }
                    $('#details .heading h4 span').html("(" + d.path + ")");
                    $('#usersDialog #usersDialogLabel span').html("[ " + d.path + " ]")
                    console.log(d);
                    $('#properties').data('id', d.id);
                    $('#inputName').val(d.label);
                    $('#detail .users').html(d.members + " users in this node");
                    $('#inputAcronym').val(d.abbreviation===false ? "" : d.abbreviation);
                    $('#inputColor').css({ "background-color" : d.color});
                    $('#inputColor').colpickSetColor = colorToHex($('#inputColor').css("background-color"));
                    if(d.category ==null){
                        $('#inputCategory').val(0);
                    }else{
                        $('#inputCategory').val(d.category);
                    }
                }

                // Toggle children on click.
                function nodeClick(z) {

                    console.log("nodeClick");
                    console.log(z);
                    console.log("======nodeClick=========");
                    if (z.children) {
                        z._children = z.children;
                        z.children = null;
                    } else {
                        z.children = z._children;
                        z._children = null;
                    }

                    setLabel(z);
        <?php if ($CAN_EDIT){ ?>
                    if (z.add === true) {
                        callfop("/local/hierarchy/ajax.php","add_child",{
                            node : z.parent.id,
                            label : "",
                            abbreviation : "",
                            color : getRandomColor()
                        },function(data){
                           if(data!==false){
                               //node = JSON.parse(data);
                               node = data;
                               node.children = [];
                               node.children.push({
                                   id : node.id+5591,
                                   parent : node.id,
                                   abbreviation : "+",
                                   add : true
                               });
                               z.parent.children.push(node);
                               update(rootNode);
                               setLabel(node);
                           }
                        });
                    }else{
                        update(z);
                    }
                    console.log("----");
                    console.log(z);
                    console.log("=========================");
        <?php } else { echo "update(d);"; } ?>
                }

                var iid = 2133;
                var newNode;


                update(rootNode);

                function update(source) {
                    console.log(source);
                    console.log("rootNode");
                    console.log(rootNode);
                    // Compute the new tree layout.
                    var nodes = tree.nodes(rootNode).reverse(),
                        links = tree.links(nodes);

                    // Normalize for fixed-depth.
                    nodes.forEach(function (d) {
                        d.y = d.depth * 100;
                    });

                    // Update the nodes…
                    var node = svg.selectAll("g.node")
                        .data(nodes, function (d) {
                            return d.id || (d.id = ++i);
                        });

                    // Enter any new nodes at the parent's previous position.
                    var nodeEnter = node.enter().append("g")
                        .attr("class", function (d) {
                            if (d.abbreviation == "+") return "node add";
                            else return "node normal";
                        })
                        .attr("style", function (d) {
                            if (d.abbreviation == "+") return "display: none";
                            else return "";
                        })
                        .attr("id", function (d) {
                            return d.id;
                        })
                        .attr("data-parent", function (d) {
                            return d.parent.id;
                        })
                        .attr("transform", function (d) {
                            return "translate(" + source.x0 + "," + source.y0 + ")";
                        })
                        .on("click", nodeClick);

                    nodeEnter.append("circle")
                        .attr("r", function (d) {
                            if (d.abbreviation == "+") return plus_radius;
                            else return radius;
                        })
                        // .attr("height", rectH)
                        .attr("stroke-width", function (d) {
                            if (d.abbreviation == "+") return 0;
                            else return 1;
                        })
                        .style("fill", function (d) {
                            return d.color;
                        });

                    nodeEnter.append("text")
                        .attr("dy", ".35em")
                        .attr("text-anchor", "middle")
                        .text(function (d) {
                            return (d.abbreviation===false ? "" : d.abbreviation);

                        });

                    // Transition nodes to their new position.
                    var nodeUpdate = node.transition()
                        .duration(duration)
                        .attr("transform", function (d) {
                            return "translate(" + d.x + "," + d.y + ")";
                        });

                    nodeUpdate.select("circle")
                        .attr("r", function (d) {
                            if (d.abbreviation == "+") return plus_radius;
                            else return radius;
                        })
                        //.attr("height", rectH)
                        .attr("stroke-width", function (d) {
                            if (d.abbreviation == "+") return 0;
                            else return 1;
                        })
                        .style("fill", function (d) {
                            return d.color;
                        });

                    nodeUpdate.select("text")
                        .style("fill-opacity", 1);

                    // Transition exiting nodes to the parent's new position.
                    var nodeExit = node.exit().transition()
                        .duration(duration)
                        .attr("transform", function (d) {
                            return "translate(" + source.x + "," + source.y + ")";
                        })
                        .remove();

                    nodeExit.select("circle")
                        .attr("r", function (d) {
                            if (d.abbreviation == "+") return plus_radius;
                            else return radius;
                        })
                        .attr("stroke-width", function (d) {
                            if (d.abbreviation == "+") return 0;
                            else return 1;
                        });

                    nodeExit.select("text");

                    // Update the links…
                    var link = svg.selectAll("path.link")
                        .data(links, function (d) {
                            return d.target.id;
                        });

                    // Enter any new links at the parent's previous position.
                    link.enter().insert("path", "g")
                        .attr("class", function (d) {
                            if (d.target.abbreviation == "+") return "link add";
                            else return "link";
                        })
                        .attr("style", function (d) {
                            if (d.target.abbreviation == "+") return "display: none";
                            else return "";
                        })
                        //.attr("x", rectW / 2)
                        //.attr("y", rectH / 2)
                        .attr("d", function (d) {
                            var o = {
                                x: source.x0,
                                y: source.y0
                            };
                            return diagonal({
                                source: o,
                                target: o
                            });
                        });

                    // Transition links to their new position.
                    link.transition()
                        .duration(duration)
                        .attr("d", diagonal);

                    // Transition exiting nodes to the parent's new position.
                    link.exit().transition()
                        .duration(duration)
                        .attr("d", function (d) {
                            var o = {
                                x: source.x,
                                y: source.y
                            };
                            return diagonal({
                                source: o,
                                target: o
                            });
                        })
                        .remove();

                    // Stash the old positions for transition.
                    nodes.forEach(function (d) {
                        d.x0 = d.x;
                        d.y0 = d.y;
                    });
                    if (!canEdit) {

                    } else {
                        $('.hierarchy .add').css('display', 'block');
                    }
                 console.log(source);
                }
            })();

            function download_hierachy_csv() {
                callfop('/local/hierarchy/ajax.php', 'download_hierachy', {}, function (ret) {
                    if (ret.error == false) {

                        let data = ret.data;
                        let csvContent = ''

                        data.forEach(row => {
                            console.log(row)
                            csvContent += (Array.isArray(row) ? row.join(',') : "")  + '\n'
                        })

                        var blob = new Blob([csvContent], {type: "text/csv"});
                        var url = window.URL.createObjectURL(blob);
                        var anchor = document.createElement("a");
                        anchor.href = url;
                        anchor.download = "demo.csv";
                        anchor.click();
                        window.URL.revokeObjectURL(url);
                        anchor.remove();
                    }else{

                    }
                });
            }

</script>

<?php if ($CAN_EDIT) { ?>
    <script type="text/javascript">
            $('#editing-switch').change(function() {
                console.log('')
                if($(this).prop('checked')){
                    canEdit =true;
                    editingOn();
                }else{
                    canEdit =false;
                    editingOff();
                }
            })

            function editingOn() {
               // $('#editing-switch .text').html('EDITING ON');
                $('.hierarchy .add').css('display', 'block');
                $('#properties .btn-edit .elem').css('display', 'block');
            }

            function editingOff() {
              //  $('#editing-switch .text').html('EDITING OFF');
                $('.hierarchy .add').css('display', 'none');
                $('#properties .btn-edit .elem').css('display', 'none');
            }
            $('.hierarchy .add').css('display', 'none');

            function bindEditEvents() {

            }

            $('#editing-switch').show();


            function clear_hierarchy() {
                Swal.fire({
                        title: "Are you sure?",
                        text: "You will not be able to recover the hierarchy once cleared!",
                        type: "warning",
                        showCancelButton: true,
                        confirmButtonColor: "#DD6B55",
                        confirmButtonText: "Yes, Clear it!",
                        closeOnConfirm: false
                    }).then((result) =>{
                        if(result.isConfirmed){
                          //  LOADER.showWait();
                            callfop('/local/hierarchy/ajax.php', 'clear', {}, function (ret) {
                                if (ret.error == false) {
                                    Swal.fire("Deleted!", "Your hierarchy is cleared. Wait for the page to reload.", "success");
                                    document.location.reload();
                                }else{
                            //        LOADER.hideWait()
                                    Swal.fire("Failed!","Error occured while processing the request.", "error");
                                }
                            });
                        }
                    });
            }


            function upload_csv(){
                Swal.fire({
                        title: "Are you sure?",
                        text: "Your hierarchy will be completely update from the csv file.",
                        type: "warning",
                        showCancelButton: true,
                        confirmButtonColor: "#DD6B55",
                        confirmButtonText: "Yes, Import it!",
                        closeOnConfirm: false
                    }).then((result) =>{
                        if(result.isConfirmed) {
                            document.getElementById('csvForm').submit();
                        }
                    });
            }


    </script>
</div>

<?php
}

?>
<script>
    // var $=jQuery.noConflict(true)
    // var jq16=$;
        function createTree2 (ret) {
            jq16('#tree').treeview({
                emptyIcon: "fa",
                selectedBackColor: '#d31145',
                color: "black !important",
                expandIcon: "fa fa-plus",
                collapseIcon: "fa fa-minus",
                data: ret.data,
            });

            jq16('#tree').on('nodeSelected', function (event, data) {
                SELECTED_NODEID = data.id;
            });

            jq16('#tree').on('nodeUnselected', function (event, data) {
                SELECTED_NODEID = null;
            });
        }
</script>
<?php
echo $OUTPUT->footer();

?>



<?php
/**
 * @package     local_socialwall
 * @developer   Databox Technologies Pvt Ltd
 */

require_once('../../config.php');
//require_once($CFG->dirroot . '/fop-lib.php');
require_once "$CFG->dirroot/local/socialwall/locallib.php";
//require_once($CFG->dirroot . '/local/hierarchy/lib.php');
//require_once($CFG->dirroot . '/local/assign/course/lib.php');


require_login();

$context = context_system::instance();
//iomad::require_capability("moodle/user:manage", $context);

$sitecontext = context_system::instance();
iomad::require_capability("local/socialwall:manage", $sitecontext);


//$CFG->hierarchy_enable= false;
$PAGE->set_context($context);
$PAGE->set_pagelayout("custom");
$PAGE->set_url('/local/socialwall/manage.php', array());
 $PAGE->set_title("Manage Social wall");
 $PAGE->set_heading("Manage Social Wall");
// $PAGE->requires->js('/local/socialwall/js/jquery.twbsPagination.min.js', false);
//$NODE = get_node_by_user($USER->id);
$nodes = array();
$selectednode = [];

$tree = [];
if ($NODE !== false) {
   // $tree=   hierarchy_buildTree($selectednode);
}

$companyid = iomad::get_my_companyid($context);
$company = new company($companyid);
$departmentslist = company::get_all_departments($company->id);
$parentlevel = company::get_company_parentnode($companyid);
$departmenttree = company::get_all_subdepartments_raw($parentlevel->id);




//$courses = get_assignable_courses();
echo $OUTPUT->header();
?>
<style>

.tree, .tree ul {
    margin:0;
    padding:0;
    list-style:none
}
.tree ul {
    margin-left:1em;
    position:relative
}
.tree ul ul {
    margin-left:.5em
}
.tree ul:before {
    content:"";
    display:block;
    width:0;
    position:absolute;
    top:0;
    bottom:0;
    left:0;
    border-left:1px solid
}
.tree li {
    margin:0;
    padding:0 1em;
    line-height:2em;
    color:#369;
    font-weight:700;
    position:relative
}
.tree ul li:before {
    content:"";
    display:block;
    width:10px;
    height:0;
    border-top:1px solid;
    margin-top:-1px;
    position:absolute;
    top:1em;
    left:0
}
.tree ul li:last-child:before {
    background:#fff;
    height:auto;
    top:1em;
    bottom:0
}
.indicator {
    margin-right:5px;
}
.tree li a {
    text-decoration: none;
    color:#369;
}
.tree li button, .tree li button:active, .tree li button:focus {
    text-decoration: none;
    color:#369;
    border:none;
    background:transparent;
    margin:0px 0px 0px 0px;
    padding:0px 0px 0px 0px;
    outline: 0;
}

    .button_base {
    border: none !important;
    min-width: 143px !important;
    padding: 0 30px;
    height: 42px;
    line-height: 42px;
    font-size: 14px;
    font-weight: 400;
    box-shadow: 0 2px 2px 0 rgba(0, 0, 0, 0.05), 0 1px 4px 0 rgba(0, 0, 0, 0.08), 0 3px 1px -2px rgba(0, 0, 0, 0.2);
    margin: 0;
    margin-right: 10px;
    color: #fff;
    background: #7f2877;
    background: #751d7a;
    border-radius: 3px !important;
    display: inline-block;
    text-decoration: none;
    border-radius: 0;
}
    </style>
<link rel="stylesheet" href="<?php echo $CFG->wwwroot?>/local/socialwall/socialwall.css">

<div id="manage-socialwall">
    <div class="container-fluid" style="margin-top: 20px;">
        <!-- <button type="button" id="add-slider" class="button_base" style="margin-bottom: 20px;">Manage Slider</button> -->
        <div class="row">
            <div class="col-md-8">
                <div class="input-group rediobtn" style="margin-top: 10px">
                    <label class="radio-inline">
                        <input type="radio" name="optradio" class="radio-link" value="link" checked>Link
                    </label>
                    <label class="radio-inline">
                        <input type="radio" name="optradio" class="radio-link" value="attachment">Pictures
                    </label>
                    <label class="radio-inline">
                        <input type="radio" name="optradio" class="radio-link" value="youtube">Youtube
                    </label>
                    <!-- <label class="radio-inline">
                        <input type="radio" name="optradio" class="radio-link" value="course">Course
                    </label> -->
                </div>
                <div class="form-group">
                    <label for="post-title">Post </label>
                    <textarea class="form-control" id="post-title" placeholder="Post" rows="10" style="width: 100%"></textarea>
                </div>


                <div class="input-group" id="link-div">
                    <label id="basic-addon1">Link</label>
                    <input type="text" class="form-control" id="link" placeholder="link" aria-describedby="basic-addon1">
                </div>

                <div class="input-group" id="course-div" style="display: none">
                    <label for="course-select">Course</label>
                    <select class="form-control" id="course-select">
                        <?php
                        if($courses){
                            foreach ($courses as $course){
                                echo " <option value='$course->id'>$course->fullname</option>";
                            }
                        }
                        ?>
                    </select>
                </div>

                <!-- <div class="form-group files" d="attachment-div">
                <label for="input-attachment"> Attachment </label>
                <input type="file" class="form-control" multiple="" id="input-attachment" name="attachmentfile[]">
                </div> -->
              

                <!-- <div class="input-group " id="attachment-div" >
                    <div class='content-input-box'>
                        <label for="input-attachment">Attachment</label>
                        <input id="input-attachment" name="attachmentfile[]" multiple type="file" class="file-loading">
                    </div>
                </div> -->

        <div class="form-group">
            <div class="file-loading">
                <input id="input-attachment" type="file" multiple class="file" name="attachmentfile[]"  data-overwrite-initial="false" data-min-file-count="2" data-theme="fa5">
            </div>
        </div>



            </div>

            <div class="col-md-4 right-panel">
            <link href="//maxcdn.bootstrapcdn.com/bootstrap/3.3.0/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">
<script src="//maxcdn.bootstrapcdn.com/bootstrap/3.3.0/js/bootstrap.min.js"></script>
<script src="//code.jquery.com/jquery-1.11.1.min.js"></script>
<!------ Include the above in your HEAD tag ---------->

<div class="container" style="margin-top:30px;">
    <div class="row">
        <div class="col-md-4">
        
       <?php //var_dump($departmenttree->children); ?>

            <ul id="tree1">

                <li><a href="#"><?php echo $departmenttree->name ?></a>

                   <?php foreach ($departmenttree->children as $childcompany) { ?>

                    
                   <ul>
                        
                        <li><a href="#"><?php echo $childcompany->name; ?></a>
                        <?php if(!empty($childcompany->children)){ 
                            foreach ($childcompany->children as $child) {
                            ?>
                            <ul>
                                <li><a href="#"><?php echo $child->name ?></a></li>
                            </ul>
                         <?php } } ?>

                        </li>

                    </ul>


                    
                    <?php } ?>

                </li>
            </ul>
        </div>
        
        
    </div>

            </div>
        </div>
        <button type="button" id="add-post" class="button_base add-post">Publish Post</button>

        <div class="table-responsive">

            <table style="position:none !important;padding: 7px 0px !important;" id="example" class="display" width="100%" cellspacing="0">
                <thead>
                <tr>
                    <!-- <th></th> -->
                    <th>No.</th>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Link</th>
                    <th>Sync status</th>
                    <th>Created Date</th>
                    <th style="padding-right:66px !important; padding-left: 70px !important;width: 53px;">Actions</th>
                </tr>
                </thead>
                <tfoot>
                <tr>
                    <!-- <th></th> -->
                    <th>No.</th>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Link</th>
                    <th>Sync status</th>
                    <th>Created Date</th>
                    <th style="padding-right:66px !important; padding-left: 70px !important;width: 53px;">Actions</th>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link href="input_file/css/fileinput.css" media="all" rel="stylesheet" type="text/css"/>
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css" crossorigin="anonymous">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@3.4.1/dist/js/bootstrap.min.js" crossorigin="anonymous"></script>
    <script src="input_file/js/plugins/buffer.min.js" type="text/javascript"></script>
    <script src="input_file/js/plugins/filetype.min.js" type="text/javascript"></script>
    <script src="input_file/js/plugins/piexif.js" type="text/javascript"></script>
    <script src="input_file/js/plugins/sortable.js" type="text/javascript"></script>
    <script src="input_file/js/locales/fr.js" type="text/javascript"></script>
    <script src="input_file/js/locales/es.js" type="text/javascript"></script>


    
 <script src="<?php echo $CFG->wwwroot.'/local/socialwall/input_file/js/fileinput.js' ?>"></script> 
<script src="<?php echo $CFG->wwwroot.'/local/socialwall/input_file/js/fileinput.min.js' ?>"></script>  

<link href="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/1.1.3/sweetalert.min.js"></script>
 <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@3.3.7/dist/css/bootstrap.min.css" integrity="sha384-BVYiiSIFeK1dGmJRAkycuHAHRg32OmUcww7on3RYdg4Va+PmSTsz/K68vbdEjh4u" crossorigin="anonymous"> 
<script src="<?php echo $CFG->wwwroot.'/local/socialwall/jquery.dataTables.min.js' ?>"></script>
<script src="<?php echo $CFG->wwwroot.'/local/socialwall/js/platform.js' ?>"></script>
<link href="<?php echo $CFG->wwwroot.'/local/socialwall/jquery.dataTables.min.css' ?>" rel="stylesheet">
<script>
$.fn.extend({
    treed: function (o) {
      
      var openedClass = 'glyphicon-minus-sign';
       var closedClass = 'glyphicon-plus-sign';
      
      if (typeof o != 'undefined'){
        if (typeof o.openedClass != 'undefined'){
        openedClass = o.openedClass;
        }
        if (typeof o.closedClass != 'undefined'){
        closedClass = o.closedClass;
        }
      };
      
        //initialize each of the top levels
        var tree = $(this);
        tree.addClass("tree");
        tree.find('li').has("ul").each(function () {
            var branch = $(this); //li with children ul
            branch.prepend("<i class='indicator glyphicon " + closedClass + "'></i>");
            branch.addClass('branch');
            branch.on('click', function (e) {
                if (this == e.target) {
                    var icon = $(this).children('i:first');
                    icon.toggleClass(openedClass + " " + closedClass);
                    $(this).children().children().toggle();
                }
            })
            branch.children().children().toggle();
        });
        //fire event from the dynamically added icon
      tree.find('.branch .indicator').each(function(){
        $(this).on('click', function () {
            $(this).closest('li').click();
           
        });
      });
        //fire event to open branch if the li contains an anchor instead of text
        tree.find('.branch>a').each(function () {
            $(this).on('click', function (e) {
                $(this).closest('li').click();
              
                e.preventDefault();
            });
        });
        //fire event to open branch if the li contains a button instead of text
        tree.find('.branch>button').each(function () {
            $(this).on('click', function (e) {
                $(this).closest('li').click();
                
                e.preventDefault();
            });
        });
    }
});

//Initialization of treeviews

$('#tree1').treed();

$("#add-post").click(function () {
        
        var posetTitle=  $("#post-title").val();
        var link=  $("#link").val();
        var posttype= postType;

       // if(posetTitle !="" && SELECTEDNODES.length >0){
            if(posetTitle !=""){
            //var filesCount = $('#input-attachment').fileinput('getFilesCount');
           var filesCount = 1;
            if(filesCount>0 && posttype == "attachment"){
                $("#input-attachment").prop("disabled",true).addClass('disabled');
                create_post(posetTitle,posttype,"",filesCount)
                $(".filesCount-messag").css("display","none");
            }else if(posttype == "course"){
                link = $("#course-select").val();
                console.log(link);
                create_post(posetTitle,posttype,link,filesCount)
            }else if(link !="" && posttype != "attachment"){
                create_post(posetTitle,posttype,link,filesCount)
            }else{
                swal("Required field missing");
            }
        }else{
            swal("Required field missing");
        }
    });

    $("#add-slider").click(function () {
        window.location = '<?php echo $CFG->wwwroot.'/local/socialwall/manageslide.php' ?>'
    })
    $(document).ready(function () {

        var userdata = [];
      
        table = $('#example').DataTable({
            "serverSide": true,
            "paging": true,
            "ajax": {
                "url": M.cfg.wwwroot + '/local/socialwall/ajax.php',
                "type": "POST",
                "data": function (d) {
                    d.sesskey = M.cfg.sesskey;
                    d.action = "getpost_list";
                },
            },
            "columns": [
                {"data": "id"},
                {"data": "title"},
                {"data": "type"},
                {"data": "link"},
                {"data": "sync_status"},
                {"data": "created"},
                {
                    "orderable": false,
                    "data": "Actions",
                    "defaultContent": '',
                    "render": function (data, type, row) {
                        console.log("================row===============");
                        console.log(row);
                        var html = "<div  class='btn-action-div'>";
                        //html = html + '<a href="#" id="editPost" data-toggle="tooltip" title="User edit"><span class="glyphicon glyphicon-edit" ></span></a>' +
                        html = html + '<a href="#" id="deletePost" style="margin: 33px;" data-toggle="tooltip" title="Post delete"><span class="glyphicon glyphicon-trash" ></span></a>' +
                            '<a href="#" id="viewPost" style="margin: 33px;" data-toggle="tooltip" title="view"><span class="glyphicon glyphicon-eye-open" ></span></a>' +
                            '</div>';

                        return html;
                    },
                },
            ],
            "order": [[0, 'asc']],
            // "language": {
            //     "search": "_INPUT_",
            //     "searchPlaceholder": "Search users with Name, Email or Employee ID"
            // },

        });
    });
    $(document).on("click", "a[id='deletePost']", function (e) {
        var tr = $(this).closest('tr');
        var row = table.row(tr);
        var id = row.data().id;
        var req = {
            postid: id
        };
        swal({
                title: "Are you sure?",
                text: "Do you want to delete this post?",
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
                    callfop('/local/socialwall/ajax.php', 'deletepost', req, function (ret) {
                        console.log(ret);
                        if (ret.error == false) {
                            swal("Deleted!", "Post has been deleted.", "success");
                            table.ajax.reload();
                        }
                        else {
                            swal("Cancelled", ret.outcome, "error");
                        }
                    });
                } else {
                    swal("Cancelled", "Post has not been removed.", "error");
                }

            });
    });

    $(document).on("click", "a[id='viewPost']", function (e) {
        var tr = $(this).closest('tr');
        var row = table.row(tr);
        var id = row.data().id;
        var path ="<?php echo $CFG->wwwroot."/local/socialwall/view.php"?>";
        window.location.href = path+"?id="+id;
        //location.reload();
    });
    //    ======================================================================js tree ==============================
    var postType='link';
    $(".radio-link").change(function(){
            console.log(this.value);

            if(this.value =="attachment"){
                $("#attachment-div").removeClass("divdisable");
                $("#link-div").css("display","block");
                $("#course-div").css("display","none");
                $("#link-div input").attr("readonly","true");
                postType = this.value;
            }else if(this.value =="course"){
                $("#attachment-div").addClass("divdisable");
                $("#attachment-div").addClass("divdisable");
                $("#course-div").css("display","block");
                $("#link-div").css("display","none");
                postType = this.value;
            }else if(this.value =="youtube"){
                $("#link-div").css("display","block");
                $("#course-div").css("display","none");
                $("#link-div input").removeAttr("readonly","false");
                $("#attachment-div").addClass("divdisable");
                postType = this.value;
            }else{
                $("#link-div").css("display","block");
                $("#course-div").css("display","none");
                $("#link-div input").removeAttr("readonly","false");
                $("#attachment-div").removeClass("divdisable");
              //  $("#attachment-div").addClass("divdisable");
                postType = this.value;
            }
    })
    $("document").ready(function () {
        setTimeout(function () {
            $(".radio-link[value='link']").prop("checked", true);
        },1000)
    })

    SELECTEDNODES = [];
    var tree = <?php echo json_encode($tree)?>;
    $('#tree').treeview({
        showTags: true,
        showCheckbox: true,
        color: "black !important",
        data: getTree(),
    });

    function getTree() {
        return tree;
    }

    $('#tree').on('nodeChecked', function (e, node) {
        checked(node);
    });
    $('#tree').on('nodeUnchecked', function (e, node) {
        unchecked(node);
    });

    function checked(node) {
        SELECTEDNODES.push(node.id);
        console.log(SELECTEDNODES);
        var children = node['nodes'];
        if (children != undefined) {
            for (var i = 0; i < children.length; i++) {
                $('#tree').treeview('checkNode', [children[i].nodeId, {silent: true}]);
                checked(children[i]);
            }
        } else {
            return true;
        }
        return true;
    }

    function unchecked(node) {
        if ((idx = SELECTEDNODES.indexOf(node.id) ) > -1) {
            SELECTEDNODES.splice(idx, 1);
        }
        console.log(SELECTEDNODES);
        var children = node['nodes'];
        if (children != undefined) {
            for (var i = 0; i < children.length; i++) {
                $('#tree').treeview('uncheckNode', [children[i].nodeId, {silent: true}]);
                unchecked(children[i]);
            }
        } else {
            return true;
        }
        return true;
    }

    function get_nodedata() {
        data = {
            parentnodeid: JSON.stringify([]),
            nodecategory: JSON.stringify([]),
            childnodes: JSON.stringify(SELECTEDNODES),
        }
        return JSON.stringify(data)
    }

    //    ======================================================================js tree end===========================

    $("#add-post123").click(function () {
        
        alert("ccccc");
        var posetTitle=  $("#post-title").val();
        var link=  $("#link").val();
        var posttype= postType;

        if(posetTitle !="" && SELECTEDNODES.length >0){
            var filesCount = $('#input-attachment').fileinput('getFilesCount');
            if(filesCount>0 && posttype == "attachment"){
                $("#input-attachment").prop("disabled",true).addClass('disabled');
                    create_post(posetTitle,posttype,"",filesCount)
                $(".filesCount-messag").css("display","none");
            }else if(posttype == "course"){
                link = $("#course-select").val();
                console.log(link);
                create_post(posetTitle,posttype,link,filesCount)
            }else if(link !="" && posttype != "attachment"){
                create_post(posetTitle,posttype,link,filesCount)
            }else{
                swal("Required field missing");
            }
        }else{
                swal("Required field missing");
        }
    });
    $("#input-attachment").fileinput({
        uploadUrl: "<?php echo $CFG->wwwroot?>/local/socialwall/ajax.php",
        uploadAsync: true,
        overwriteInitial: false,
      //  previewFileIcon: '<i class="fa fa-file"></i>',
        allowedPreviewTypes: 'image', // set to empty, null or false to disable preview for all types
        initialPreviewAsData: true,
        allowedFileTypes: ["image"],
        previewFileIconSettings:'<i  class="fa fa-file-movie-o text-warning"></i>',

    });
    function upload_attachment_1(postid) {
        $('#input-attachment').on('filepreupload', function (event, data, previewId, index) {
            data.form.append('action', "uploadimage");
            data.form.append('postid', postid);
            data.form.append('sesskey', '<?php echo sesskey()?>');
        });
        //$('#input-attachment').fileinput('upload');
        $('#input-attachment').on('filebatchuploadcomplete', function (event, preview, config, tags, extraData) {
  
            // var form = data.form, files = data.files, extra = data.extra,
            console.log('File Batch Uploaded', preview, config, tags, extraData);
            swal({
                html:true,
                title: "Post created successfully",
                text:"",
                confirmButtonText: "Close",
            },function (isConfirm) {
                location.reload();
            });
        });
    }

    function upload_attachment(outcome) {
        var formData = new FormData()
        var files = $('#input-attachment')[0].files[0]; 
        formData.append('attachmentfile', files); 
        formData.append('postid', outcome);
        formData.append('sesskey', '<?php echo sesskey()?>');
            callfopFormdata("/local/socialwall/ajax.php","uploadimage",formData,function (rep) {
            swal({
                html:true,
                title: "Post created successfully",
                text:"",
                confirmButtonText: "Close",
            },function (isConfirm) {
                location.reload();
            });
        })
    }

    function create_post(posetTitle,postType,link,filesCount) {
        
        var data = {
            post:posetTitle,
            postType:postType,
            nodes:JSON.stringify(SELECTEDNODES),
            link:link
        }
        callfop("/local/socialwall/ajax.php","createpost",data,function (rep) {
            if(!rep.error){
                if((postType =="attachment" || postType =="link") && filesCount>0){
                    upload_attachment(rep.outcome);
                }else{
                    swal({
                        html:true,
                        title: "Post created successfully",
                        text:"",
                        confirmButtonText: "Close",
                    },function (isConfirm) {
                        location.reload();
                    });
                }
            }else{
                swal("something went wrong try again later");
            }
        })
    }




</script>
<?php

echo $OUTPUT->footer();

?>

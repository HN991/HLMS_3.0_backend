/**
 * _
 * Created by dryize on 4/1/14.
 */


var loginpanel=false;

$("#btn_login").focus();
$("#btn_login").keydown(function(event){
    if(event.keyCode==13){
        login();
    }
});

$('#btn_login').click(function(e){
    login();
});

function login(){
    $("#login-panel").stop().slideToggle("slow");
    $("#login-curtain").stop().toggle();
}
$(document).ready(function(){
    var t = $(".header").outerHeight();
    t = t + $(".footer").outerHeight();
    t = t + 40; //footer margin
    if ($("#admin-bar").length > 0) t = t + $("#admin-bar").outerHeight(); //160 admin-bar height
    if ($(".page-header").length > 0) t = t + 160; //160 Page-header height
    t = $(window).innerHeight() - t;
    $(".container-fluid.main").css("min-height",t+"px");
    $("body>.main").css("min-height",t+"px");
});


function callfop(path, func, data,callback){
    data.sesskey    = M.cfg.sesskey;
    data.action     = func;
    $.ajax({
        type    : "POST",
        url     : M.cfg.wwwroot + path,
        data    : data
    }).done(function(respond) {
        if(typeof respond === "string"){
            console.log("string object => " + respond);
            try {
                respond = JSON.parse(respond);
            }
            catch(err) {
                console.log("parse failed");
                console.log(err);
            }
        }
        console.log( respond );
        callback( respond );
    }).fail(function(reason) {
        console.log(reason)
        callback( false );
    });
}

function callfopFormdata(path, func, formdata,callback){
    formdata.append("sesskey", M.cfg.sesskey);
    formdata.append("action", func);
    $.ajax({
        type    : "POST",
        url     : M.cfg.wwwroot + path,
        data    : formdata,
        processData: false,
        contentType: false,
    }).done(function(respond) {
        if(typeof respond === "string"){
            console.log("string object => " + respond);
            try {
                respond = JSON.parse(respond);
            }
            catch(err) {
                console.log("parse failed");
                console.log(err);
            }
        }
        console.log( respond );
        callback( respond );
    }).fail(function(reason) {
        console.log(reason)
        callback( false );
    });
}

function Platform(debug){

    var MIN_SLIDE_TIME = 5 * 1000;

    var points =0;
    var INITIAL_POINTS =  parseInt(M.fop.user_points);

    //console.debug(INITIAL_POINTS);

    var debug = true;
    var startTime = new Date();
    var lastTime = 0;

    PNotify.prototype.options.delay = 3000;


    this.log = function(data){
        if(debug)console.log(data);
    }

    this.SetData = function(element, value){
        //if(debug)console.debug("FOP : " + element + " - " + value);
        if(element == "cmi.location"){
            slideEvent(value);
        }

    };

    this.commit = function(){
        setTimeout(savePoints(),0);
    };



    var viewCount =0;
    function slideEvent(id){
        var now = new Date().getTime();
        if(lastTime==0){
            lastTime = now;
            return;
        }
        var diff = now - lastTime;
        lastTime =now;

        if(diff >= MIN_SLIDE_TIME ){
            viewCount++;
            if(viewCount > 20){
                points +=7;
            }else if(viewCount>10){
                points +=5;
            }else if(viewCount>5){
                points +=2;
            }else{
                points +=1;
            }
            updatePoints();
        }
    }

    function updatePoints(){
        $("#top_bar_ponts span").html( INITIAL_POINTS + points);
        if(points>0)savePoints();
    }

    function savePoints(){
        if(points==0) return;
        var save = points;
        points=0;
        INITIAL_POINTS +=save;
        callfop("/local/points/ajax.php","addcontent",{p: save,id: M.fop.content.id, t: M.fop.content.type},function(resp){
            if(resp == false || resp == "500"){
                points +=save;
                INITIAL_POINTS -=save;
            }
        });
    }


    function AsyncCall(func,params){
        func(params);
    }

    /***************** Progress handle ******************/

    this.content_start = function(){
        $.ajax({
            type : "POST",
            url : M.cfg.wwwroot + "/mod/"+ M.fop.content.type +"/ajax.php",
            data : { i: M.fop.content.id, e: "start" }
        });
    }

    this.content_end = function(){
        $.ajax({
            type : "POST",
            url : M.cfg.wwwroot + '/mod/'+ M.fop.content.type +'/ajax.php',
            data : { "i": M.fop.content.id, "e": "end" }
        });
    };

    this.content_progress = function(progress){
        $.ajax({
            type : "POST",
            url : M.cfg.wwwroot + "/mod/"+ M.fop.content.type +"/ajax.php",
            data : { i: M.fop.content.id, e: "progress", p : progress }
        });
    };


    /***************** Content Navigation ***************/

    this.next_content = function(){
        var i=$(".list-group.content.current").data("loc");
        i++;
        //if(i>0 && i<=chapter_location){

        try {
           // document.location = $(".list-group.content[data-loc='" + i + "'] a").attr('href');
            var a =$(".list-group.content[data-loc='" + i + "'] a");
            if(a.length>0) {
                document.location = a.attr("href");
            }
        }catch (err){

        }
        //}
    }

    this.previous_content = function(){
        var i=$("#top-chapters li.set.selected li.current a").data("loc");
        i--;
        if(i>0 && i<=chapter_location){
            document.location = $("#top-chapters li.content a[data-loc='" + i + "']").attr("href");
        }
    };

    this.next_chapter = function(){
        this.next_content();
    };

    this.previous_chapter = function(){
        this.previous_content();
    };

    this.chapter_bar_html = function(){
        return chapter_html();
    };

    var chapter_location =0;
    function chapter_html(){

        var resp ={};
        var html="";
        resp.title = "";
        chapter_location=0;
        for(var i=0;i<M.fop.chapters.length;i++){
            var chapter = M.fop.chapters[i];
            if(chapter.modules.length>0) {
                var chapters = chapter_content_list(chapter);

                if (chapters.current) {
                    html += '<li class="set selected" >';
                    resp.chapter = i;
                    resp.title = chapters.title;
                } else {
                    html += '<li class="set" >';
                }
                html += '<ul class="nav resource-nav">';
                html += '<li class="chapter-info w-100 d-block">';
                html += '<span class="pull-left ctitle unselectable">Chapter ' + (i+1) + "</span>";  //<a href="' + chapters.url + '">Chapter ' + i + '</a>
                html += '<span class="pull-right cprogress" style="display:none;">0%</span>';
                html += "</li>";
                html += chapters.html;
                html += "</ul></li>";

                if (chapters.lesson > -1)
                    resp.lesson = chapters.lesson;
            }
        }
        resp.html = html;
        return resp;

        //return html + chapter_content_list() +'</ul></li>';
    }

    function chapter_content_list(chapter){
        var resp = {};
        resp.html ="";
        resp.current=false;
        resp.lesson = -1;
        var url="";
        for(var i=0;i<chapter.modules.length;i++){
            var module = chapter.modules[i];
            if (module.type !="mobilevideo") {
                chapter_location++;
                if(module.id== M.fop.content.id){
                    resp.current=true;
                    resp.html += '<li class="content current">';
                    resp.title = module.name;
                    resp.lesson = i;
                }else{
                    resp.html += '<li class="content">';
                }
                url =M.cfg.wwwroot + "/mod/" + module.type + "/view.php?id="+module.id;
                if(i==1) resp.url=url;
                resp.html += '<a  data-toggle="tooltip" data-placement="top" title="' + module.name + '" data-loc="'+chapter_location+'" class="icon '+module.type+'" href="' + url +'" data-id="'+module.id+'" > </a>';
                resp.html += "</li>";
            }
        }
        return resp ;
    }

    this.setCookie = function (cname, cvalue) {
        var d = new Date();
        d.setTime(d.getTime() + 60*60*1000);
        var expires = "expires="+d.toGMTString();
        document.cookie = cname + "=" + cvalue + "; " + expires;
    };

    this.getCookie = function getCookie(cname) {
        var name = cname + "=";
        var ca = document.cookie.split(";");
        for(var i=0; i<ca.length; i++) {
            var c = ca[i].trim();
            if (c.indexOf(name) == 0) return c.substring(name.length,c.length);
        }
        return "";
    };

    this.notify ={};

    this.notify.success = function(title,text){
        new PNotify({
            title: title,
            text: text,
            type: "success"
        });
    }

    this.notify.error = function(title,text){
        new PNotify({
            title: title,
            text: text,
            type: "error"
        });
    }

}


var FOP = new Platform(true);



/*Array.prototype.contains = function(obj) {
    var i = this.length;
    while (i--) {
        if (this[i] === obj) {
            return true;
        }
    }
    return false;
}*/

jQuery.fn.rotate = function(degrees) {
    $(this).css({"-webkit-transform" : "rotate("+ degrees +"deg)",
        "-moz-transform" : "rotate("+ degrees +"deg)",
        "-ms-transform" : "rotate("+ degrees +"deg)",
        transform : "rotate("+ degrees +"deg)"});
    return $(this);
};

var LOADER =(function () {
    var pleaseWaitDiv = $("#lms-loader");
    return {
        showWait: function() {
            pleaseWaitDiv.show();
        },
        hideWait: function () {
            pleaseWaitDiv.hide();
        },

    };
})();


var FRONTPAGE_NAV = new function(){

    var DB = null;
    var CONTAINER = null;
    var FILTER_BAR_C = null;
    var FILTER_BAR_S = null;
    var FILTER_BAR = null;
    var ANIME = null;
    var LEVEL =1;
    var SELECTED = 9;

    var COLORS = [ "#FFBE0D", "#4AF70B", "#0D4EFF", "#4AF70B", "#0D4EFF", "#FFBE0D", "#4AF70B", "#0D4EFF", "#FFBE0D" ];

    this.getDB = function(){return DB};

    this.init = function(cat){
        DB = TAFFY(cat);

        CONTAINER = $("#course-boxes").isotope({
            itemSelector: ".course",
            layoutMode: "fitRows",
            filter : ""
        });

        FILTER_BAR = $("#filters");
        FILTER_BAR_C = $("#filters .current");
        FILTER_BAR_S = $("#filters .selected");
        //$(box(0,"All","",9)).hide().appendTo(FILTER_BAR_S).show(100);
        renderList(9,0,"");
    }

    function renderList(id, level,filter){
        FILTER_BAR_C.html("");
        var t=level;

        var c =FILTER_BAR.find(".filter").length;
        if(c==0){
            FILTER_BAR.width("930px");
            FILTER_BAR_C.width("930px");
        }else if(c==1){
            FILTER_BAR.width("800px");
            FILTER_BAR_C.width("520px");
        }else if(c==2){
            FILTER_BAR.width("540px");
            FILTER_BAR_C.width("0px");
        }
        DB({parent : id.toString()}).each(function (record,recordnumber) {
            $(box(t,record,id,filter)).hide().appendTo(FILTER_BAR_C).show(500);
            t++;
        });

        if(id==9){
            FILTER_BAR.addClass("all");
        }else{
            FILTER_BAR.removeClass("all");
        }
    }

    this.remove = function(id){
        var elem=null;
        FILTER_BAR_S.find(".filter").each(function(i){
            elem = $(this);

        });

    };

    this.filter = function(filter,id){
        event.stopPropagation();
        if(id==SELECTED) return;
        SELECTED = id;
        var level = 0;
        console.log(filter + " = " +id);
        CONTAINER.isotope({ filter : filter});
        var elem = $(".filter.filter"+id);
        if(elem.parent().hasClass("selected")){
            var r=false;
            FILTER_BAR_S.find(".filter").each(function(){
                if( $(this).hasClass("filter"+id)){
                    r=true;
                }else if(r){
                    $(this).hide().remove();
                }
            });
            level = FILTER_BAR_S.find(".filter").length;
        }else {
            level = FILTER_BAR_S.find(".filter").length+1;
            changeDiv(elem, FILTER_BAR_C, FILTER_BAR_S);
            if(id==9){
                level=0;
                FILTER_BAR_S.html("");
            }
        }
        /*   FILTER_BAR_C.find(".filter").hide(900, function(){
         //$(this).remove();
         })*/
        renderList(id,level,filter);
    }

    function changeDiv(clickedButton, soff, eoff2)
    {
        clickedButton.appendTo(eoff2)
        /*if(clickedButton && clickedButton.offset()) {
         ANIME = $('<div id="anim-shell"></div>').appendTo('body');
         soff = soff.offset();
         var eoff = eoff2.offset();
         ANIME.css({'position': 'absolute', top: soff.top, left: (clickedButton.offset().left)});
         clickedButton.appendTo(ANIME);
         ANIME.animate({top: eoff.top + 'px', left: (eoff.left + eoff2.width()) + 'px'}, 700, function () {
         clickedButton.appendTo(eoff2)
         ANIME.remove();
         });
         }*/
    }

    function box(level, obj, prevId, prevFilter){
        var html = ["<div class='filter filter"];
        html.push(obj["id"]);
        html.push(" level");
        html.push(level);
        html.push(" ");
        html.push(obj["color"]);
        html.push("' onclick='FRONTPAGE_NAV.filter(\"");
        html.push(obj["filter"]);
        html.push('","');
        html.push(obj["id"]);
        html.push("\");' >");
        html.push(obj["name"]);
        html.push("<div class='cbtn' onclick='FRONTPAGE_NAV.filter(\"");
        html.push(prevFilter);
        html.push('","');
        html.push(prevId);
        html.push("\");'>X</div> </div>");
        return html.join("");
    }

}();


/*Question auto selector*/
/*$('body#page-question-edit .createnewquestion form input[type="submit"]').click(function(){
    setTimeout(function(){
        $('.choosercontainer #qtype_qtype_multichoice').prop('checked', true);
        $('.choosercontainer .alloptions .option').removeClass('selected');
        $('.choosercontainer .alloptions .option label[for="qtype_qtype_multichoice"]').parent().addClass('selected');
        $('.choosercontainer #chooseform form').submit();
    }, 500);
});*/



$("body#page-question-category .boxwidthwide h3").click(function () {
    var ul = $($(this).parent().find("ul")[0]);
    if ($(this).hasClass("expand")){
        ul.css({height: 0, "padding-top":"auto", "padding-bottom":"auto"});
    } else {
        ul.css({height: "auto", "padding-top":"20px"});
    }
    $(this).toggleClass("expand");
});

var li = $("body#page-question-category .boxwidthwide ul li");
var i = $('<i class="fa fa-caret-right" aria-hidden="true"></i>');
li.prepend(i);
$.each(li, function (index, val) {
   if ($(val).find("ul").length == 0){
       $(val).find("i").remove();
       $(val).css("padding-left", 30)
   }
});
li.find("i").click(function () {
    var ul = $($(this).parent().find("ul")[0]);
    if ($(this).hasClass("expand")){
        ul.css("height", "0");
        $(this).removeClass("fa-caret-down").addClass("fa-caret-right");
    } else {
        ul.css("height", "auto");
        $(this).removeClass("fa-caret-right").addClass("fa-caret-down");
    }
    $(this).toggleClass("expand");
});


function setCookie(cname, cvalue, exdays) {
    var d = new Date();
    d.setTime(d.getTime() + exdays*24*60*60*1000);
    var expires = "expires="+d.toGMTString();
    document.cookie = cname + "=" + cvalue + "; " + expires +";path=/";
}

$("#btn-admin").click(function () {
    var on = $("#btn-admin .tgl").prop("checked");
    set_adminbar(on);
});

function set_adminbar(on) {
    if (on) {
        $("#admin-bar").show();
        $("#btn-admin .tgl").attr("checked", true);
        window.localStorage.setItem("adminbar", 1 );
    } else {
        $("#admin-bar").hide();
        window.localStorage.removeItem("adminbar");
    }
}

$(document).ready(function () {
    var on = window.localStorage.getItem("adminbar");
    if (on == null){
        on = false;
    }else{
        on = true
    }
    set_adminbar(on);




    $("body#page-mod-quiz-attempt .quiz-attempt .gapfill .questiontxt input").attr("placeholder", "Type your answer here");
});



console.log("Admin Pages Advanced Options");
var showhideadvance = "<a id='showhideadvance'>Show advanced option</a>";

$("#id_generalheader .fcontainer").prepend(showhideadvance);
$("body#page-question-type-multichoice #id_answerhdr .fcontainer").prepend(showhideadvance);
$("body#page-question-type-shortanswer #id_answerhdr .fcontainer").prepend(showhideadvance);
$("body#page-question-type-numerical #id_answerhdr .fcontainer").prepend(showhideadvance);
$("body#page-question-type-multichoiceset #id_answerhdr .fcontainer").prepend(showhideadvance);

function toggleAdvancedGeneral(obj) {
    var fitems = $(obj).parent().find(".fitem");
    $.each(fitems, function (index, value) {
        var o = $(value);
        if (!o.hasClass("required") && o.attr("id") != "fitem_id_correctanswer") o.toggleClass("hide")
    });
}
toggleAdvancedGeneral($("#id_generalheader .fcontainer #showhideadvance"));

function toggleAdvancedAnswers(obj) {
    var fitems = $(obj).parent().find(".fitem");
    $.each(fitems, function (index, value) {
        var o = $(value);
        if (o.attr("id") && o.attr("id").indexOf("fitem_id_feedback") > -1){
            o.toggleClass("hide")
        }
    });
}
toggleAdvancedAnswers($("#id_answerhdr .fcontainer #showhideadvance"));

var target_e, target_c;
$(".mform #showhideadvance").click(function () {
    if ($(this).parent().parent().attr("id") == "id_generalheader") {
        toggleAdvancedGeneral(this);
    } else if ($(this).parent().parent().attr("id") == "id_answerhdr") {
        toggleAdvancedAnswers(this)
    }
    if ($(this).html()=="Show advanced option"){
        $(this).html("Hide advanced option");
    } else {
        $(this).html("Show advanced option");
    }
});

var gauge_c, gauge_e;
function initMeters() {

var opts = {
    lines: 12, // The number of lines to draw
    angle: 0, // The length of each line
    lineWidth: 0.08, // The line thickness
    pointer: {
        length: 0.58, // The radius of the inner circle
        strokeWidth: 0.035, // The rotation offset
        color: "#4DB6AC" // Fill color
    },
    limitMax: "true",   // If true, the pointer will not go past the end of the gauge
    colorStart: "#6A1B9A",   // Colors
    colorStop: "#6A1B9A",    // just experiment with them
    strokeColor: "#E0E0E0",   // to see which ones work best for you
    generateGradient: true
};
var target_e = document.getElementById("exam-meter"); // your canvas element
if (target_e) {
    gauge_e = new Gauge(target_e).setOptions(opts); // create sexy gauge!
    gauge_e.maxValue = 100; // set max gauge value
    gauge_e.animationSpeed = 32; // set animation speed (32 is default value)
}

var opts = {
    lines: 12, // The number of lines to draw
    angle: 0, // The length of each line
    lineWidth: 0.08, // The line thickness
    pointer: {
        length: 0.58, // The radius of the inner circle
        strokeWidth: 0.035, // The rotation offset
        color: "#4DB6AC" // Fill color
    },
    limitMax: "true",   // If true, the pointer will not go past the end of the gauge
    colorStart: "#E65100",   // Colors
    colorStop: "#E65100",    // just experiment with them
    strokeColor: "#E0E0E0",   // to see which ones work best for you
    generateGradient: true
};

var target_c = document.getElementById("ccompletion-meter"); // your canvas element
if (target_c) {
    gauge_c = new Gauge(target_c).setOptions(opts); // create sexy gauge!
    gauge_c.maxValue = 100; // set max gauge value
    gauge_c.animationSpeed = 32; // set animation speed (32 is default value)
}

}


function getCookie(cname) {
    var name = cname + "=";
    var ca = document.cookie.split(";");
    for (var i = 0; i < ca.length; i++) {
        var c = ca[i];
        while (c.charAt(0) == " ") {
            c = c.substring(1);
        }
        if (c.indexOf(name) == 0) {
            return c.substring(name.length, c.length);
        }
    }
    return "";
}


$("body#page-question-type-shortanswer .mform").submit(function( event ) {
    var has2orMoreHundreds = 0;
    $.each($(".mform #id_answerhdr .felement select"), function () {
        if ($(this).val() == "1.0") has2orMoreHundreds++;
        if (has2orMoreHundreds > 1){
            alert( 'You cannot have "100%" marks in two different answers.' );
            event.preventDefault();
            return false;
        }
    });
});

$(document).ready(function(){
    $("#id_format_excel").attr("checked", true);

    $('[data-toggle="tooltip"]').tooltip();
});


window.mobilecheck = function () {
    var check = false;
    (function (a) {
        if (/(android|bb\d+|meego).+mobile|avantgo|bada\/|blackberry|blazer|compal|elaine|fennec|hiptop|iemobile|ip(hone|od)|iris|kindle|lge |maemo|midp|mmp|mobile.+firefox|netfront|opera m(ob|in)i|palm( os)?|phone|p(ixi|re)\/|plucker|pocket|psp|series(4|6)0|symbian|treo|up\.(browser|link)|vodafone|wap|windows ce|xda|xiino/i.test(a) || /1207|6310|6590|3gso|4thp|50[1-6]i|770s|802s|a wa|abac|ac(er|oo|s\-)|ai(ko|rn)|al(av|ca|co)|amoi|an(ex|ny|yw)|aptu|ar(ch|go)|as(te|us)|attw|au(di|\-m|r |s )|avan|be(ck|ll|nq)|bi(lb|rd)|bl(ac|az)|br(e|v)w|bumb|bw\-(n|u)|c55\/|capi|ccwa|cdm\-|cell|chtm|cldc|cmd\-|co(mp|nd)|craw|da(it|ll|ng)|dbte|dc\-s|devi|dica|dmob|do(c|p)o|ds(12|\-d)|el(49|ai)|em(l2|ul)|er(ic|k0)|esl8|ez([4-7]0|os|wa|ze)|fetc|fly(\-|_)|g1 u|g560|gene|gf\-5|g\-mo|go(\.w|od)|gr(ad|un)|haie|hcit|hd\-(m|p|t)|hei\-|hi(pt|ta)|hp( i|ip)|hs\-c|ht(c(\-| |_|a|g|p|s|t)|tp)|hu(aw|tc)|i\-(20|go|ma)|i230|iac( |\-|\/)|ibro|idea|ig01|ikom|im1k|inno|ipaq|iris|ja(t|v)a|jbro|jemu|jigs|kddi|keji|kgt( |\/)|klon|kpt |kwc\-|kyo(c|k)|le(no|xi)|lg( g|\/(k|l|u)|50|54|\-[a-w])|libw|lynx|m1\-w|m3ga|m50\/|ma(te|ui|xo)|mc(01|21|ca)|m\-cr|me(rc|ri)|mi(o8|oa|ts)|mmef|mo(01|02|bi|de|do|t(\-| |o|v)|zz)|mt(50|p1|v )|mwbp|mywa|n10[0-2]|n20[2-3]|n30(0|2)|n50(0|2|5)|n7(0(0|1)|10)|ne((c|m)\-|on|tf|wf|wg|wt)|nok(6|i)|nzph|o2im|op(ti|wv)|oran|owg1|p800|pan(a|d|t)|pdxg|pg(13|\-([1-8]|c))|phil|pire|pl(ay|uc)|pn\-2|po(ck|rt|se)|prox|psio|pt\-g|qa\-a|qc(07|12|21|32|60|\-[2-7]|i\-)|qtek|r380|r600|raks|rim9|ro(ve|zo)|s55\/|sa(ge|ma|mm|ms|ny|va)|sc(01|h\-|oo|p\-)|sdk\/|se(c(\-|0|1)|47|mc|nd|ri)|sgh\-|shar|sie(\-|m)|sk\-0|sl(45|id)|sm(al|ar|b3|it|t5)|so(ft|ny)|sp(01|h\-|v\-|v )|sy(01|mb)|t2(18|50)|t6(00|10|18)|ta(gt|lk)|tcl\-|tdg\-|tel(i|m)|tim\-|t\-mo|to(pl|sh)|ts(70|m\-|m3|m5)|tx\-9|up(\.b|g1|si)|utst|v400|v750|veri|vi(rg|te)|vk(40|5[0-3]|\-v)|vm40|voda|vulc|vx(52|53|60|61|70|80|81|83|85|98)|w3c(\-| )|webc|whit|wi(g |nc|nw)|wmlb|wonu|x700|yas\-|your|zeto|zte\-/i.test(a.substr(0, 4))) check = true;
    })(navigator.userAgent || navigator.vendor || window.opera);
    return check;
};

function validateEmail(email) {
    var re = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
    return re.test(String(email).toLowerCase());
}
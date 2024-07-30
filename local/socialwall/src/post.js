function send(post_id) {
    var post_id = post_id;

    callfop

    alert(post_id);
    
    $.ajax({
                type: 'POST',
                url: '../lib.php',
                success: function(data) {
                    alert(data);
                    // $("p").text(data);

                }
            });

}
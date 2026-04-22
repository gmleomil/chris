$(document).ready(function(){
    // Message Alert 
    $.ajax({
        type : 'GET',
        url : './message-alert.php',
    }).then(function(response){

        if(response){
            var data = JSON.parse(response);
            swal(data[0], data[1], data[2]);
        }


    }).fail(function(response){
        alert("There was a problem in your connection! \n Status: " + response.status);
    });

});
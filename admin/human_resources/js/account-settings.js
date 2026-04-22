$(document).ready(function(){
    $('#show-password').on('click', function(){
        if(this.checked == true){
            $('#password').attr("type", "text");
        }
        else{
            $('#password').attr("type", "password");
        }
    });
});
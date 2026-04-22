function getTimeInSchedule(id){
    $.ajax({
        type : 'POST',
        url : './ajax-process.php',
        data : {
            action : 'getTimeIn_TimeOutSchedule',
            id : id
        }
    }).then(function(response){
        var value = JSON.parse(response);
        $('#update-id-input-time-in').val(value.Id);
        $('#update-time-in-input').val(value.Time_In);
        
    }).fail(function(response){
        alert(response.status);
    });

}

function getTimeOutSchedule(id){
    $.ajax({
        type : 'POST',
        url : './ajax-process.php',
        data : {
            action : 'getTimeIn_TimeOutSchedule',
            id : id
        }
    }).then(function(response){
        var value = JSON.parse(response);
        $('#update-id-input-time-out').val(value.Id);
        $('#update-time-out-input').val(value.Time_Out);
        
    }).fail(function(response){
        alert(response.status);
    });

}

function getWatchIncentivesTimeInSchedule(id){
    $.ajax({
        type : 'POST',
        url : './ajax-process.php',
        data : {
            action : 'getWatchIncentivesTimeInSchedule',
            id : id
        }
    }).then(function(response){
        var value = JSON.parse(response);
        $('#update-id-input-watch-incentives-timeIn').val(value.Id);
        $('#update-watch-incentives-timeIn-input').val(value.Watch_Incentives_Time_In);
        
    }).fail(function(response){
        alert(response.status);
    });
}

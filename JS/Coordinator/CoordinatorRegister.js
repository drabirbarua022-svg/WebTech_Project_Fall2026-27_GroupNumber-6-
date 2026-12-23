function CheckStaffId()
{
    let staffId = document.getElementById("staffId").value;
    let response = document.getElementById("staffIdResponse");
    let xhttp = new XMLHttpRequest();
    xhttp.onreadystatechange = function(){
        if(this.readyState == 4 && this.status == 200)
        {
            response.innerHTML = this.responseText;
        }
        else if(this.readyState == 4)
        {
            response.innerHTML = "Error " + this.responseText;
        }
    };
    xhttp.open("POST", "../../Controller/Coordinator/CoordinatorController.php?check=1", true);
    xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttp.send("checkStaffId=1&staffId=" + encodeURIComponent(staffId));
}

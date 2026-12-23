<?php
function validateStaffId($StaffId)
{
    if ($StaffId == "") return "Staff ID Is Required";
    if (!preg_match("/^CO-[0-9]{4}$/", $StaffId)) return "Use this format: CO-2001.";
    return "";
}
function validatePassword($Password)
{
    if ($Password == "") return "Password Is Required";
    if (strlen($Password) < 8) return "Password Must be at least 8 characters";
    if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[\\W_]).{8,}$/", $Password)) return "Please follow the rules";
    return "";
}
?>

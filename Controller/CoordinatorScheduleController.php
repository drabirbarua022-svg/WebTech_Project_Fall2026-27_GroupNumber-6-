<?php
function validateScheduleDate($Date)
{
    $Tomorrow = strtotime("tomorrow");
    $LastDate = strtotime("+30 days", strtotime("today"));
    $ChosenDate = strtotime($Date);
    if (!$ChosenDate || $ChosenDate < $Tomorrow || $ChosenDate > $LastDate) return "Choose a date from tomorrow to 30 days from today.";
    return "";
}
function validateScheduleCentre($Centre)
{
    if (!in_array($Centre, array("Dhaka", "Chattogram", "Sylhet", "Rajshahi", "Khulna", "Barishal", "Rangpur", "Mymensingh"), true)) return "Choose a centre.";
    return "";
}
function validateScheduleTime($Time)
{
    if (!in_array($Time, array("09:00", "11:00", "13:00", "15:00"), true)) return "Choose a time slot.";
    return "";
}
?>

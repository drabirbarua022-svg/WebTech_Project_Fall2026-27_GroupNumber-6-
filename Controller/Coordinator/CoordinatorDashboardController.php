<?php
function validateTaskText($TaskText)
{
    if (strlen($TaskText) < 5 || strlen($TaskText) > 80) return "Enter 5 to 80 characters.";
    return "";
}
function validateTaskPriority($Priority)
{
    if (!in_array($Priority, array("Low", "Normal", "High"), true)) return "Choose a priority.";
    return "";
}
?>

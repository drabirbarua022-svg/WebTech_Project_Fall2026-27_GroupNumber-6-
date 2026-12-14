<?php
function validateName($Name)
{
    if ($Name == "") return "Name Is Required";
    if (!preg_match("/^[a-zA-Z. ]{2,50}$/", $Name)) return "Name Must be 2-50 letters (Space and dot will be allowed)";
    return "";
}
?>

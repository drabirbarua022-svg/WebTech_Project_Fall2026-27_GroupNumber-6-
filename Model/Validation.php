<?php
function validateRequesterName($value) {
    if ($value === "") return "Name is required.";
    if (!preg_match("/^[a-zA-Z. ]{3,50}$/", $value)) return "Name must be 3-50 letters (spaces and dots are allowed).";
    return "";
}
function validateRequesterEmail($value) {
    if ($value === "") return "Email is required.";
    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) return "Enter a valid email address.";
    return "";
}
function validateRequesterPhone($value) {
    if ($value === "") return "Phone is required.";
    if (!preg_match('/^(?:\\+?88)?01[3-9]\\d{8}$/', $value)) return "Enter a valid Bangladesh phone number.";
    return "";
}
function validateRequesterUsername($value) {
    if ($value === "") return "Username is required.";
    if (!preg_match("/^[a-zA-Z0-9_]{4,20}$/", $value)) return "Username must be 4-20 characters (letters, numbers, underscore).";
    return "";
}
function validateRequesterPassword($value) {
    if ($value === "") return "Password is required.";
    if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[\\W_]).{8,}$/", $value))
        return "Password must contain 8 characters, uppercase, lowercase, number and special character.";
    return "";
}
?>
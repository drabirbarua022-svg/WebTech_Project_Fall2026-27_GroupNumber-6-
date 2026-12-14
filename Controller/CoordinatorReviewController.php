<?php
function validateReviewStatus($Status)
{
    if (!in_array($Status, array("Under Review", "Needs More Information", "Closed"), true)) return "Choose a valid status.";
    return "";
}
function validateReviewRemarks($Status, $Remarks)
{
    if (strlen($Remarks) > 250) return "Remarks must be 250 characters or fewer.";
    if (in_array($Status, array("Needs More Information", "Closed"), true) && strlen($Remarks) < 10) return "Write at least 10 characters for this status.";
    return "";
}
?>

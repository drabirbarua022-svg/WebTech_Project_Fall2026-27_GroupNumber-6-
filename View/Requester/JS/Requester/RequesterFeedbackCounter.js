document.addEventListener("DOMContentLoaded", function () {
    var commentBox = document.getElementById("feedbackComment");
    var counter = document.getElementById("feedbackCounter");

    if (!commentBox || !counter) {
        return;
    }

    function updateFeedbackCounter() {
        var currentLength = commentBox.value.length;
        counter.textContent = currentLength + "/300 characters";

        if (currentLength > 270) {
            counter.className = "error";
        } else {
            counter.className = "";
        }
    }

    commentBox.addEventListener("input", updateFeedbackCounter);
    updateFeedbackCounter();
});

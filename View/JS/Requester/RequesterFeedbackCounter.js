document.addEventListener("DOMContentLoaded", function () {
    const commentBox = document.getElementById("feedbackComment");
    const counter = document.getElementById("feedbackCounter");

    if (!commentBox || !counter) {
        return;
    }

    function updateFeedbackCounter() {
        const currentLength = commentBox.value.length;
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

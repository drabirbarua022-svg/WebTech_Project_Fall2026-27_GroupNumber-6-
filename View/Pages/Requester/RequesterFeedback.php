<?php include "../../../Controller/RequesterFeedbackController.php"; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Requester Feedback | DonorConnect</title>

    <link rel="stylesheet" href="../../Design/Style.css">
</head>

<body>

    <header class="header">
        <h1>DonorConnect</h1>
        <p>Connecting Blood Donors with Those in Need</p>
    </header>

    <nav class="topnav">
        <a href="../../../index.html">Home</a>
        <a href="RequesterRequest.php">Request Blood</a>
        <a href="RequesterStatus.php">Request Status</a>
        <a href="RequesterFeedback.php">Feedback</a>
        <a href="RequesterLogout.php">Logout</a>
    </nav>

    <main class="container">

        <section class="card">
            <h2>Give Feedback</h2>
            <p>Share your experience with DonorConnect.</p>

            <form id="feedbackForm" method="post" action="">

                <fieldset>
                    <legend>Feedback Information</legend>

                    <table>
                        <tr>
                            <td>
                                <label for="completedRequest">Related Request (Optional):</label>
                            </td>
                            <td>
                                <select id="completedRequest" name="completedRequest">
                                    <option value="">General Feedback (No Request)</option>
                                    <?php foreach ($RequesterRequests as $RequesterRequest) { ?>
                                        <option value="<?php echo (int)$RequesterRequest["request_id"]; ?>">
                                            <?php echo htmlspecialchars($RequesterRequest["request_code"] . " - " . $RequesterRequest["status"], ENT_QUOTES, "UTF-8"); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                                <p class="error" id="completedRequestError"></p>
                            </td>
                        </tr>

                        <tr>
                            <td>
                                <label for="rating">Rating:</label>
                            </td>
                            <td>
                                <select id="rating" name="rating">
                                    <option value="">Select Rating</option>
                                    <option value="1">1 Star</option>
                                    <option value="2">2 Stars</option>
                                    <option value="3">3 Stars</option>
                                    <option value="4">4 Stars</option>
                                    <option value="5">5 Stars</option>
                                </select>

                                <p id="ratingWords"></p>
                                <p class="error" id="ratingError"></p>
                            </td>
                        </tr>

                        <tr>
                            <td>
                                <label>Feedback Topic:</label>
                            </td>
                            <td>
                                <label>
                                    <input type="checkbox" name="topic[]" value="Website Experience">
                                    Website Experience
                                </label>

                                <br>

                                <label>
                                    <input type="checkbox" name="topic[]" value="Communication">
                                    Communication
                                </label>

                                <br>

                                <label>
                                    <input type="checkbox" name="topic[]" value="Response Time">
                                    Response Time
                                </label>

                                <br>

                                <label>
                                    <input type="checkbox" name="topic[]" value="Overall Service">
                                    Overall Service
                                </label>

                                <p class="error" id="topicError"></p>
                            </td>
                        </tr>

                        <tr>
                            <td>
                                <label for="feedbackComment">Comments:</label>
                            </td>
                            <td>
                                <textarea id="feedbackComment" name="feedbackComment"
                                          maxlength="300"
                                          oninput="updateFeedbackCounter()"></textarea>

                                <p id="feedbackCounter">0/300 characters</p>
                                <p class="error" id="feedbackCommentError"></p>
                            </td>
                        </tr>

                        <tr>
                            <td>
                                <label>Would you recommend DonorConnect?</label>
                            </td>
                            <td>
                                <label>
                                    <input type="radio"
                                           name="recommend"
                                           value="Yes">
                                    Yes
                                </label>

                                <label>
                                    <input type="radio"
                                           name="recommend"
                                           value="No">
                                    No
                                </label>

                                <p class="error" id="recommendError"></p>
                            </td>
                        </tr>
                    </table>

                    <button type="submit" class="btn">
                        Submit Feedback
                    </button>

                    <p class="message"><?php echo htmlspecialchars($Message); ?></p>

                </fieldset>

            </form>
        </section>

        <section class="card">
            <h2>Submitted Feedback</h2>

            <h3>Average Rating: <span><?php echo htmlspecialchars((string)$AverageRating); ?></span>/5</h3>

            <div id="feedbackList">
                <?php foreach ($Feedbacks as $Feedback) { ?>
                    <div class="card"><p>Request: <?php echo htmlspecialchars($Feedback["request_code"] ?? "General Feedback", ENT_QUOTES, "UTF-8"); ?></p><p>Rating: <?php echo (int)$Feedback["rating"]; ?>/5</p><p>Topics: <?php echo htmlspecialchars($Feedback["topics"]); ?></p><p><?php echo htmlspecialchars($Feedback["comment"]); ?></p><p>Recommend: <?php echo htmlspecialchars($Feedback["recommendation"]); ?></p></div>
                <?php } ?>
                <?php if (count($Feedbacks) == 0) echo "<p>No feedback submitted yet.</p>"; ?>
            </div>
        </section>

    </main>

    <footer class="footer">
        <p>&copy; 2026 DonorConnect. All rights reserved.</p>
    </footer>

    

    <script src="../../JS/Requester/RequesterFeedbackCounter.js"></script>

</body>
</html>

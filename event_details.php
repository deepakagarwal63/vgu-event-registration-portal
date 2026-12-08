<?php
date_default_timezone_set('Asia/Kolkata');
// Report Chapter 4.3: Event Details & Participant Registration Module
require_once 'db_connect.php';

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$message = "";
$msg_type = "";

// 1. यदि फॉर्म सबमिट हुआ है (POST Request) तो Server-side Validation और Save करें
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $event_id = (int)$_POST['event_id'];
    $participant_name = trim($_POST['participant_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    // Server-side validation (Report Sec 5.3)
    if (empty($participant_name) || empty($email) || empty($phone)) {
        $message = "All required fields must be filled out.";
        $msg_type = "alert-error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please provide a valid email format.";
        $msg_type = "alert-error";
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $message = "Phone number must be exactly 10 digits.";
        $msg_type = "alert-error";
    } else {
        // Check duplicate registration for the same event & email
        $dup_stmt = $conn->prepare("SELECT registration_id FROM registrations WHERE event_id = ? AND email = ?");
        $dup_stmt->bind_param("is", $event_id, $email);
        $dup_stmt->execute();
        $dup_stmt->store_result();

        if ($dup_stmt->num_rows > 0) {
            $message = "You have already registered for this event with this email address.";
            $msg_type = "alert-error";
        } else {
            // Prepared Statement for SQL Injection Security (Report Sec 5.3)
            $stmt = $conn->prepare("INSERT INTO registrations (event_id, participant_name, email, phone) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $event_id, $participant_name, $email, $phone);

            if ($stmt->execute()) {
                $message = "Registration Successful! Thank you, " . htmlspecialchars($participant_name) . ". Your seat is confirmed.";
                $msg_type = "alert-success";
            } else {
                $message = "Error saving registration. Please try again.";
                $msg_type = "alert-error";
            }
            $stmt->close();
        }
        $dup_stmt->close();
    }
}

// 2. चुने गए इवेंट की जानकारी लाना
$stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ? AND status = 'published'");
$stmt->bind_param("i", $event_id);
$stmt->execute();
$event_result = $stmt->get_result();
$event = $event_result->fetch_assoc();
$stmt->close();

// कुल रजिस्ट्रेशन की गिनती निकालना
$reg_count = 0;
if ($event) {
    $c_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM registrations WHERE event_id = ?");
    $c_stmt->bind_param("i", $event_id);
    $c_stmt->execute();
    $reg_count = $c_stmt->get_result()->fetch_assoc()['total'];
    $c_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Details & Registration | VGU Event Portal</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/script.js"></script>
</head>
<body>

<header>
    <div class="nav-container">
        <div class="logo">
            <h1>VGU Event Portal</h1>
            <p>Online Event Registration & Management System</p>
        </div>
        <nav>
            <a href="index.php">Home / Events</a>
            <a href="my_registration.php">My Registrations</a>
            <a href="admin/login.php">Admin Login</a>
        </nav>
    </div>
</header>

<div class="container">
    <a href="index.php" class="btn btn-secondary" style="margin-bottom: 1.5rem;">&larr; Back to All Events</a>

    <?php if ($event): ?>
        <div class="card-box">
            <h2 style="color: #1e3a8a; margin-bottom: 1rem;"><?php echo htmlspecialchars($event['title']); ?></h2>
            <div class="event-meta">
                <p><strong>Date:</strong> <?php echo date("d M Y", strtotime($event['event_date'])); ?></p>
                <p><strong>Time:</strong> <?php echo date("h:i A", strtotime($event['event_time'])); ?></p>
                <p><strong>Venue:</strong> <?php echo htmlspecialchars($event['venue']); ?></p>
                <p><strong>Capacity:</strong> <?php echo (int)$event['capacity']; ?> Seats (Registered: <?php echo $reg_count; ?>)</p>
            </div>
            <p style="font-size: 1.05rem; color: #334155;"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
        </div>

        <div class="card-box">
            <h3 style="color: #1e3a8a; margin-bottom: 1rem;">Participant Online Registration Form</h3>

            <?php if (!empty($message)): ?>
                <div class="alert <?php echo $msg_type; ?>"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if ($reg_count >= $event['capacity']): ?>
                <div class="alert alert-error">Sorry, registrations for this event are full!</div>
            <?php else: ?>
                <form method="POST" action="event_details.php?id=<?php echo (int)$event['event_id']; ?>" onsubmit="return validateRegistrationForm();">
                    <input type="hidden" name="event_id" value="<?php echo (int)$event['event_id']; ?>">

                    <div class="form-group">
                        <label for="participant_name">Full Name *</label>
                        <input type="text" id="participant_name" name="participant_name" placeholder="Enter your full name" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" placeholder="example@vgu.ac.in" required>
                    </div>

                    <div class="form-group">
                        <label for="phone">Mobile Number (10 Digits) *</label>
                        <input type="text" id="phone" name="phone" placeholder="9876543210" maxlength="10" required>
                    </div>

                    <button type="submit" class="btn">Submit Registration</button>
                </form>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card-box">
            <h3>Event Not Found</h3>
            <p>The event you are looking for does not exist or has been unpublished.</p>
        </div>
    <?php endif; ?>
</div>

<footer>
    <p>&copy; 2026 Online Event Registration & Management Portal | Dept. of Computer Applications, VGU Jaipur</p>
</footer>

</body>
</html>

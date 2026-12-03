<?php
// Report Chapter 3.1 & 4.3: Participant Confirmation & Registration Status Module
require_once 'db_connect.php';

$search_email = "";
$registrations = null;
$searched = false;

if ($_SERVER["REQUEST_METHOD"] == "POST" || isset($_GET['email'])) {
    $search_email = trim(isset($_POST['email']) ? $_POST['email'] : $_GET['email']);
    if (!empty($search_email) && filter_var($search_email, FILTER_VALIDATE_EMAIL)) {
        $searched = true;
        $stmt = $conn->prepare("
            SELECT r.registration_id, r.participant_name, r.email, r.phone, r.created_at, r.status,
                   e.title, e.event_date, e.event_time, e.venue
            FROM registrations r
            JOIN events e ON r.event_id = e.event_id
            WHERE r.email = ?
            ORDER BY r.created_at DESC
        ");
        $stmt->bind_param("s", $search_email);
        $stmt->execute();
        $registrations = $stmt->get_result();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Registration Status | VGU Event Portal</title>
    <link rel="stylesheet" href="assets/style.css">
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

<div class="container" style="max-width: 800px;">
    <div class="card-box">
        <h2 style="color: #1e3a8a; margin-bottom: 0.5rem;">Check Your Registration & Event Pass</h2>
        <p style="color: #555; margin-bottom: 1.5rem;">Enter the email address you used during registration to view your confirmed event pass.</p>

        <form method="POST" action="my_registration.php" style="display: flex; gap: 0.8rem; flex-wrap: wrap;">
            <input type="email" name="email" value="<?php echo htmlspecialchars($search_email); ?>" placeholder="Enter your registered email..." required style="flex: 1; min-width: 240px; padding: 0.75rem; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 1rem;">
            <button type="submit" class="btn">Check Status</button>
        </form>
    </div>

    <?php if ($searched): ?>
        <?php if ($registrations && $registrations->num_rows > 0): ?>
            <?php while ($row = $registrations->fetch_assoc()): ?>
                <div class="card-box" style="border-left: 5px solid #16a34a;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 1rem;">
                        <h3 style="color: #1e3a8a;"><?php echo htmlspecialchars($row['title']); ?></h3>
                        <span style="background: #dcfce7; color: #166534; padding: 0.3rem 0.8rem; border-radius: 20px; font-weight: bold; font-size: 0.9rem;">
                            <?php echo htmlspecialchars($row['status']); ?> (Pass #<?php echo (int)$row['registration_id']; ?>)
                        </span>
                    </div>
                    <div class="event-meta">
                        <p><strong>Participant Name:</strong> <?php echo htmlspecialchars($row['participant_name']); ?></p>
                        <p><strong>Email / Phone:</strong> <?php echo htmlspecialchars($row['email']); ?> | <?php echo htmlspecialchars($row['phone']); ?></p>
                        <p><strong>Event Date & Time:</strong> <?php echo date("d M Y", strtotime($row['event_date'])); ?> at <?php echo date("h:i A", strtotime($row['event_time'])); ?></p>
                        <p><strong>Venue:</strong> <?php echo htmlspecialchars($row['venue']); ?></p>
                        <p><strong>Registered On:</strong> <?php echo date("d M Y, h:i A", strtotime($row['created_at'])); ?></p>
                    </div>
                    <button onclick="window.print()" class="btn btn-secondary" style="font-size: 0.85rem;">Print Event Pass</button>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="alert alert-error">No registration records found for <strong><?php echo htmlspecialchars($search_email); ?></strong>.</div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<footer>
    <p>&copy; 2026 Online Event Registration & Management Portal | Dept. of Computer Applications, VGU Jaipur</p>
</footer>

</body>
</html>

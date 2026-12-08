<?php
date_default_timezone_set('Asia/Kolkata');
require_once 'db_connect.php';
$sql = "SELECT * FROM events WHERE status = 'published' ORDER BY event_date ASC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Event Registration & Management Portal | VGU</title>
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
<div class="container">
    <div class="hero-banner">
        <h2>Upcoming College Events & Workshops</h2>
        <p>Browse upcoming seminars, workshops, hackathons, and cultural events at Vivekananda Global University. Select an event to view full details and register online.</p>
        <div style="margin-top: 1.2rem;">
            <input type="text" id="eventSearch" onkeyup="filterEvents()" placeholder="Search events by title, venue, or keyword..." style="width: 100%; max-width: 450px; padding: 0.75rem; border: 1px solid #93c5fd; border-radius: 6px; font-size: 1rem;">
        </div>
    </div>
    <div class="events-grid" id="eventsGrid">
        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="event-card">
                    <div>
                        <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                        <div class="event-meta">
                            <p><strong>Date:</strong> <?php echo date("d M Y", strtotime($row['event_date'])); ?></p>
                            <p><strong>Time:</strong> <?php echo date("h:i A", strtotime($row['event_time'])); ?></p>
                            <p><strong>Venue:</strong> <?php echo htmlspecialchars($row['venue']); ?></p>
                            <p><strong>Seat Capacity:</strong> <?php echo (int)$row['capacity']; ?></p>
                        </div>
                        <p class="event-desc"><?php $desc = htmlspecialchars($row['description']); echo strlen($desc) > 120 ? substr($desc, 0, 120) . '...' : $desc; ?></p>
                    </div>
                    <a href="event_details.php?id=<?php echo (int)$row['event_id']; ?>" class="btn"><?php echo (time() >= strtotime($row['event_date'] . ' ' . $row['event_time'])) ? 'Registration Closed' : 'View Details & Register'; ?></a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="card-box"><p>No upcoming published events available at the moment.</p></div>
        <?php endif; ?>
    </div>
</div>
<footer><p>&copy; 2026 Online Event Registration & Management Portal | Dept. of Computer Applications, VGU Jaipur</p></footer>
<script>
function filterEvents() {
    const query = document.getElementById('eventSearch').value.toLowerCase();
    document.querySelectorAll('.event-card').forEach(card => {
        card.style.display = card.innerText.toLowerCase().includes(query) ? 'flex' : 'none';
    });
}
</script>
</body>
</html>

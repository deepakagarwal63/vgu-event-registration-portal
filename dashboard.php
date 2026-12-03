<?php
// Report Chapter 4.3: Event Management, Analytics & Registration Management Modules
session_start();
require_once '../db_connect.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Export to CSV / Excel Feature
if (isset($_GET['export_csv'])) {
    $exp_event_id = (int)$_GET['export_csv'];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=event_registrations_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Registration ID', 'Event Title', 'Participant Name', 'Email', 'Phone', 'Registered At', 'Status']);

    if ($exp_event_id > 0) {
        $stmt = $conn->prepare("SELECT r.registration_id, e.title, r.participant_name, r.email, r.phone, r.created_at, r.status FROM registrations r JOIN events e ON r.event_id = e.event_id WHERE r.event_id = ? ORDER BY r.created_at DESC");
        $stmt->bind_param("i", $exp_event_id);
        $stmt->execute();
        $res = $stmt->get_result();
    } else {
        $res = $conn->query("SELECT r.registration_id, e.title, r.participant_name, r.email, r.phone, r.created_at, r.status FROM registrations r JOIN events e ON r.event_id = e.event_id ORDER BY r.created_at DESC");
    }

    while ($row = $res->fetch_assoc()) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}

$message = "";
$msg_type = "";

// Add or Update Event
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['save_event'])) {
    $edit_id = (int)$_POST['edit_id'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $venue = trim($_POST['venue']);
    $capacity = (int)$_POST['capacity'];
    $status = $_POST['status'];

    if ($edit_id > 0) {
        $stmt = $conn->prepare("UPDATE events SET title=?, description=?, event_date=?, event_time=?, venue=?, capacity=?, status=? WHERE event_id=?");
        $stmt->bind_param("sssssisi", $title, $description, $event_date, $event_time, $venue, $capacity, $status, $edit_id);
        if ($stmt->execute()) {
            $message = "Event updated successfully!";
            $msg_type = "alert-success";
        }
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO events (title, description, event_date, event_time, venue, capacity, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssis", $title, $description, $event_date, $event_time, $venue, $capacity, $status);
        if ($stmt->execute()) {
            $message = "New event added successfully!";
            $msg_type = "alert-success";
        }
        $stmt->close();
    }
}

// Delete Event
if (isset($_GET['delete_id'])) {
    $del_id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM events WHERE event_id = ?");
    $stmt->bind_param("i", $del_id);
    if ($stmt->execute()) {
        $message = "Event deleted successfully!";
        $msg_type = "alert-success";
    }
    $stmt->close();
}

// Fetch Event for Editing
$edit_event = null;
if (isset($_GET['edit_id'])) {
    $e_id = (int)$_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM events WHERE event_id = ?");
    $stmt->bind_param("i", $e_id);
    $stmt->execute();
    $edit_event = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Live Analytics Summary Queries
$total_events = $conn->query("SELECT COUNT(*) AS c FROM events WHERE status='published'")->fetch_assoc()['c'];
$total_regs = $conn->query("SELECT COUNT(*) AS c FROM registrations")->fetch_assoc()['c'];
$total_cap = $conn->query("SELECT COALESCE(SUM(capacity), 0) AS s FROM events WHERE status='published'")->fetch_assoc()['s'];
$remaining_seats = max(0, $total_cap - $total_regs);

$events = $conn->query("SELECT * FROM events ORDER BY event_date ASC");

$filter_event_id = isset($_GET['view_reg']) ? (int)$_GET['view_reg'] : 0;
if ($filter_event_id > 0) {
    $reg_stmt = $conn->prepare("SELECT r.*, e.title AS event_title FROM registrations r JOIN events e ON r.event_id = e.event_id WHERE r.event_id = ? ORDER BY r.created_at DESC");
    $reg_stmt->bind_param("i", $filter_event_id);
    $reg_stmt->execute();
    $registrations = $reg_stmt->get_result();
} else {
    $registrations = $conn->query("SELECT r.*, e.title AS event_title FROM registrations r JOIN events e ON r.event_id = e.event_id ORDER BY r.created_at DESC");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | VGU Event Portal</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<header>
    <div class="nav-container">
        <div class="logo">
            <h1>Admin Dashboard</h1>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
        </div>
        <nav>
            <a href="../index.php" target="_blank">View Public Site</a>
            <a href="logout.php" style="background: #dc2626;">Logout</a>
        </nav>
    </div>
</header>

<div class="container">

    <!-- Live Analytics Summary Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="card-box" style="margin-bottom: 0; border-top: 4px solid #2563eb; text-align: center;">
            <p style="color: #64748b; font-weight: 600;">Published Events</p>
            <h2 style="font-size: 2.2rem; color: #1e3a8a; margin-top: 0.4rem;"><?php echo (int)$total_events; ?></h2>
        </div>
        <div class="card-box" style="margin-bottom: 0; border-top: 4px solid #16a34a; text-align: center;">
            <p style="color: #64748b; font-weight: 600;">Total Registrations</p>
            <h2 style="font-size: 2.2rem; color: #166534; margin-top: 0.4rem;"><?php echo (int)$total_regs; ?></h2>
        </div>
        <div class="card-box" style="margin-bottom: 0; border-top: 4px solid #d97706; text-align: center;">
            <p style="color: #64748b; font-weight: 600;">Available Seats Remaining</p>
            <h2 style="font-size: 2.2rem; color: #b45309; margin-top: 0.4rem;"><?php echo (int)$remaining_seats; ?></h2>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert <?php echo $msg_type; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <!-- Add / Edit Event Form -->
    <div class="card-box">
        <h2 style="color: #1e3a8a; margin-bottom: 1rem;">
            <?php echo $edit_event ? "Edit Event" : "Add New Event"; ?>
        </h2>
        <form method="POST" action="dashboard.php">
            <input type="hidden" name="edit_id" value="<?php echo $edit_event ? (int)$edit_event['event_id'] : 0; ?>">

            <div class="form-group">
                <label>Event Title *</label>
                <input type="text" name="title" value="<?php echo $edit_event ? htmlspecialchars($edit_event['title']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label>Event Description *</label>
                <textarea name="description" rows="3" required><?php echo $edit_event ? htmlspecialchars($edit_event['description']) : ''; ?></textarea>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="event_date" value="<?php echo $edit_event ? $edit_event['event_date'] : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Time *</label>
                    <input type="time" name="event_time" value="<?php echo $edit_event ? $edit_event['event_time'] : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Venue *</label>
                    <input type="text" name="venue" value="<?php echo $edit_event ? htmlspecialchars($edit_event['venue']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label>Seat Capacity *</label>
                    <input type="number" name="capacity" min="1" value="<?php echo $edit_event ? (int)$edit_event['capacity'] : 50; ?>" required>
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status">
                        <option value="published" <?php echo ($edit_event && $edit_event['status'] == 'published') ? 'selected' : ''; ?>>Published</option>
                        <option value="draft" <?php echo ($edit_event && $edit_event['status'] == 'draft') ? 'selected' : ''; ?>>Draft (Hidden)</option>
                    </select>
                </div>
            </div>

            <button type="submit" name="save_event" class="btn">
                <?php echo $edit_event ? "Update Event" : "Publish Event"; ?>
            </button>
            <?php if ($edit_event): ?>
                <a href="dashboard.php" class="btn btn-secondary">Cancel Edit</a>
            <?php endif; ?>
        </form>
    </div>

    <!-- Manage Events Table -->
    <div class="card-box" style="overflow-x: auto;">
        <h2 style="color: #1e3a8a; margin-bottom: 1rem;">Manage Events</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Date & Time</th>
                    <th>Venue</th>
                    <th>Capacity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($ev = $events->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo (int)$ev['event_id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($ev['title']); ?></strong></td>
                        <td><?php echo date("d M Y", strtotime($ev['event_date'])) . " " . date("h:i A", strtotime($ev['event_time'])); ?></td>
                        <td><?php echo htmlspecialchars($ev['venue']); ?></td>
                        <td><?php echo (int)$ev['capacity']; ?></td>
                        <td><?php echo ucfirst($ev['status']); ?></td>
                        <td>
                            <a href="dashboard.php?view_reg=<?php echo (int)$ev['event_id']; ?>#reg-section" class="btn" style="padding: 0.3rem 0.6rem; font-size: 0.85rem;">Registrations</a>
                            <a href="dashboard.php?edit_id=<?php echo (int)$ev['event_id']; ?>" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 0.85rem;">Edit</a>
                            <a href="dashboard.php?delete_id=<?php echo (int)$ev['event_id']; ?>" class="btn btn-danger" style="padding: 0.3rem 0.6rem; font-size: 0.85rem;" onclick="return confirm('Are you sure you want to delete this event?');">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Participant Registrations List -->
    <div class="card-box" id="reg-section" style="overflow-x: auto;">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <h2 style="color: #1e3a8a;">Participant Registrations</h2>
            <div>
                <a href="dashboard.php?export_csv=<?php echo $filter_event_id; ?>" class="btn" style="background: #16a34a; padding: 0.45rem 0.9rem; font-size: 0.9rem;">Export to CSV / Excel</a>
                <?php if ($filter_event_id > 0): ?>
                    <a href="dashboard.php#reg-section" class="btn btn-secondary" style="padding: 0.45rem 0.9rem; font-size: 0.9rem;">Show All Registrations</a>
                <?php endif; ?>
            </div>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Reg ID</th>
                    <th>Event Name</th>
                    <th>Participant Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Registered At</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($registrations && $registrations->num_rows > 0): ?>
                    <?php while ($reg = $registrations->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo (int)$reg['registration_id']; ?></td>
                            <td><?php echo htmlspecialchars($reg['event_title']); ?></td>
                            <td><?php echo htmlspecialchars($reg['participant_name']); ?></td>
                            <td><?php echo htmlspecialchars($reg['email']); ?></td>
                            <td><?php echo htmlspecialchars($reg['phone']); ?></td>
                            <td><?php echo date("d M Y, h:i A", strtotime($reg['created_at'])); ?></td>
                            <td><span style="color: #166534; font-weight: bold;"><?php echo htmlspecialchars($reg['status']); ?></span></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">No registrations found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<footer>
    <p>&copy; 2026 Online Event Registration & Management Portal | Admin Panel</p>
</footer>

</body>
</html>

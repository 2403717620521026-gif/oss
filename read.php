<?php
require 'config.php';

// Tell the browser to never cache this page. Without this, some
// browsers will show a stale saved copy of this list instead of
// re-fetching it from the server, which can make newly added or
// edited students appear "missing" even though they're in the DB.
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Simple search by name or branch
$search = trim($_GET['search'] ?? '');

try {
    if ($search !== '') {
        $stmt = $conn->prepare(
            "SELECT * FROM students WHERE full_name LIKE ? OR branch LIKE ? ORDER BY created_at DESC"
        );
        $like = "%$search%";
        $stmt->bind_param("ss", $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query("SELECT * FROM students ORDER BY created_at DESC");
    }
} catch (mysqli_sql_exception $e) {
    $queryError = "Could not load students: " . htmlspecialchars($e->getMessage());
}

require 'header.php';
?>

<h2>All Registered Students</h2>

<?php if (isset($_GET['added'])): ?>
    <div class="success-box">✅ Student registered successfully.</div>
<?php endif; ?>

<?php if (isset($_GET['deleted'])): ?>
    <div class="success-box">🗑️ Profile deleted successfully.</div>
<?php endif; ?>

<?php if (isset($_GET['updated'])): ?>
    <div class="success-box">✅ Profile updated successfully.</div>
<?php endif; ?>

<?php if (isset($queryError)): ?>
    <div class="error-box"><?= $queryError ?></div>
<?php endif; ?>

<form method="GET" action="read.php" class="search-bar">
    <input type="text" name="search" placeholder="Search by name or branch..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn">Search</button>
    <?php if ($search !== ''): ?>
        <a href="read.php" class="btn btn-secondary">Clear</a>
    <?php endif; ?>
</form>

<?php if (isset($result) && $result->num_rows > 0): ?>
<table>
    <tr>
        <th>Name</th>
        <th>Branch</th>
        <th>Year</th>
        <th>Budget</th>
        <th>Sleep</th>
        <th>Cleanliness</th>
        <th>Actions</th>
    </tr>
    <?php while ($row = $result->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($row['full_name']) ?></td>
        <td><?= htmlspecialchars($row['branch']) ?></td>
        <td><?= htmlspecialchars($row['year_of_study']) ?></td>
        <td>₹<?= htmlspecialchars($row['budget']) ?></td>
        <td><?= htmlspecialchars($row['sleep_schedule']) ?></td>
        <td><?= htmlspecialchars($row['cleanliness']) ?></td>
        <td class="actions-cell">
            <a href="view.php?id=<?= $row['id'] ?>">View & Match</a>
            <a href="update.php?id=<?= $row['id'] ?>">Edit</a>
            <a href="delete.php?id=<?= $row['id'] ?>" onclick="return confirm('Delete this profile?');">Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<?php elseif (isset($result)): ?>
    <p>No students found.</p>
<?php endif; ?>

<?php require 'footer.php'; ?>

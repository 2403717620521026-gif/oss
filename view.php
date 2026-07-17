<?php
require 'config.php';

$id = $_GET['id'] ?? null;
if (!$id || !ctype_digit((string)$id)) {
    die("Invalid student ID.");
}

// ---------- Fetch this student ----------
$stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student not found.");
}

// ---------- Fetch everyone else ----------
$stmt2 = $conn->prepare("SELECT * FROM students WHERE id != ?");
$stmt2->bind_param("i", $id);
$stmt2->execute();
$others = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

/*
 * ---------- Simple Compatibility Scoring ----------
 * We compare 5 lifestyle attributes. Each match adds 20 points,
 * so the maximum possible score is 100.
 * This is intentionally simple (no external library, no complex
 * math) so it is easy to explain during a viva.
 */
function compatibilityScore($a, $b) {
    $score = 0;

    if ($a['sleep_schedule'] === $b['sleep_schedule']) $score += 20;
    if ($a['cleanliness']    === $b['cleanliness'])    $score += 20;
    if ($a['smoking']        === $b['smoking'])        $score += 20;
    if ($a['study_habit']    === $b['study_habit'])    $score += 20;

    // Budget is "compatible" if within ₹1000 of each other
    if (abs($a['budget'] - $b['budget']) <= 1000) $score += 20;

    return $score;
}

// Calculate score for every other student and sort descending
$matches = [];
foreach ($others as $other) {
    $matches[] = [
        'student' => $other,
        'score'   => compatibilityScore($student, $other)
    ];
}
usort($matches, fn($x, $y) => $y['score'] <=> $x['score']);

require 'header.php';
?>

<h2><?= htmlspecialchars($student['full_name']) ?>'s Profile</h2>

<div class="card">
    <span class="badge"><?= htmlspecialchars($student['branch']) ?></span>
    <span class="badge">Year <?= htmlspecialchars($student['year_of_study']) ?></span>
    <span class="badge">₹<?= htmlspecialchars($student['budget']) ?>/month</span>
    <span class="badge"><?= htmlspecialchars($student['sleep_schedule']) ?></span>
    <span class="badge"><?= htmlspecialchars($student['cleanliness']) ?></span>
    <span class="badge"><?= htmlspecialchars($student['smoking']) ?></span>
    <span class="badge"><?= htmlspecialchars($student['study_habit']) ?></span>
    <p>Email: <?= htmlspecialchars($student['email']) ?> | Age: <?= htmlspecialchars($student['age']) ?> | Gender: <?= htmlspecialchars($student['gender']) ?></p>
</div>

<p>
    <a href="update.php?id=<?= $student['id'] ?>" class="btn">Edit</a>
    <a href="read.php" class="btn btn-secondary">Back to List</a>
</p>

<h2>Best Roommate Matches</h2>

<?php if (empty($matches)): ?>
    <p>No other students to compare with yet.</p>
<?php else: ?>
    <table>
        <tr>
            <th>Name</th>
            <th>Branch</th>
            <th>Sleep</th>
            <th>Cleanliness</th>
            <th>Smoking</th>
            <th>Budget</th>
            <th>Compatibility</th>
        </tr>
        <?php foreach ($matches as $m): ?>
        <tr>
            <td><a href="view.php?id=<?= $m['student']['id'] ?>"><?= htmlspecialchars($m['student']['full_name']) ?></a></td>
            <td><?= htmlspecialchars($m['student']['branch']) ?></td>
            <td><?= htmlspecialchars($m['student']['sleep_schedule']) ?></td>
            <td><?= htmlspecialchars($m['student']['cleanliness']) ?></td>
            <td><?= htmlspecialchars($m['student']['smoking']) ?></td>
            <td>₹<?= htmlspecialchars($m['student']['budget']) ?></td>
            <td class="score"><?= $m['score'] ?>%</td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<?php require 'footer.php'; ?>

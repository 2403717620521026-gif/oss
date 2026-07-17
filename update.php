<?php
require 'config.php';

$id = $_GET['id'] ?? $_POST['id'] ?? null;

if (!$id || !ctype_digit((string)$id)) {
    die("Invalid student ID.");
}

$errors = [];

// ---------- Fetch existing record ----------
try {
    $stmt = $conn->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $form = $result->fetch_assoc();

    if (!$form) {
        die("Student not found.");
    }
} catch (mysqli_sql_exception $e) {
    die("Database error while fetching student: " . htmlspecialchars($e->getMessage()));
}

// ---------- Handle form submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach (['full_name','email','age','gender','branch','year_of_study','budget','sleep_schedule','cleanliness','smoking','study_habit'] as $key) {
        $form[$key] = trim($_POST[$key] ?? '');
    }

    // ---------- VALIDATION (same rules as create.php) ----------
    if ($form['full_name'] === '' || !preg_match("/^[a-zA-Z\s]{2,100}$/", $form['full_name'])) {
        $errors[] = "Full name should only contain letters and spaces.";
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (!ctype_digit((string)$form['age']) || $form['age'] < 16 || $form['age'] > 30) {
        $errors[] = "Age must be a number between 16 and 30.";
    }
    if (!in_array($form['gender'], ['Male', 'Female', 'Other'])) {
        $errors[] = "Please select a valid gender.";
    }
    if ($form['branch'] === '') {
        $errors[] = "Branch is required.";
    }
    if (!ctype_digit((string)$form['year_of_study']) || $form['year_of_study'] < 1 || $form['year_of_study'] > 5) {
        $errors[] = "Year of study must be a number between 1 and 5.";
    }
    if (!ctype_digit((string)$form['budget']) || $form['budget'] <= 0) {
        $errors[] = "Budget must be a positive number.";
    }
    if (!in_array($form['sleep_schedule'], ['Early Bird', 'Night Owl'])) {
        $errors[] = "Please select a sleep schedule.";
    }
    if (!in_array($form['cleanliness'], ['Very Clean', 'Moderate', 'Messy'])) {
        $errors[] = "Please select a cleanliness level.";
    }
    if (!in_array($form['smoking'], ['Smoker', 'Non-Smoker'])) {
        $errors[] = "Please select a smoking preference.";
    }
    if (!in_array($form['study_habit'], ['Study in Room', 'Study in Library'])) {
        $errors[] = "Please select a study habit.";
    }

    // Email must stay unique, but ignore the current student's own row
    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM students WHERE email = ? AND id != ?");
        $check->bind_param("si", $form['email'], $id);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $errors[] = "This email is already used by another student.";
        }
        $check->close();
    }

    // ---------- UPDATE ----------
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare(
                "UPDATE students SET full_name=?, email=?, age=?, gender=?, branch=?,
                 year_of_study=?, budget=?, sleep_schedule=?, cleanliness=?, smoking=?, study_habit=?
                 WHERE id=?"
            );
            // 12 values are bound below (11 fields + id), so the type
            // string must have exactly 12 letters:
            // full_name(s) email(s) age(i) gender(s) branch(s)
            // year_of_study(i) budget(i) sleep_schedule(s) cleanliness(s)
            // smoking(s) study_habit(s) id(i)
            $stmt->bind_param(
                "ssissiissssi",
                $form['full_name'], $form['email'], $form['age'], $form['gender'], $form['branch'],
                $form['year_of_study'], $form['budget'], $form['sleep_schedule'], $form['cleanliness'],
                $form['smoking'], $form['study_habit'], $id
            );
            $stmt->execute();
            header("Location: read.php?updated=1");
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = "Update failed: " . htmlspecialchars($e->getMessage());
        }
    }
}

require 'header.php';
?>

<h2>Edit Student Profile</h2>

<?php if (!empty($errors)): ?>
    <div class="error-box">
        <b>Please fix the following:</b>
        <ul>
            <?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="update.php?id=<?= $id ?>">
    <input type="hidden" name="id" value="<?= $id ?>">

    <label>Full Name</label>
    <input type="text" name="full_name" value="<?= htmlspecialchars($form['full_name']) ?>">

    <label>Email</label>
    <input type="text" name="email" value="<?= htmlspecialchars($form['email']) ?>">

    <label>Age</label>
    <input type="text" name="age" value="<?= htmlspecialchars($form['age']) ?>">

    <label>Gender</label>
    <select name="gender">
        <?php foreach (['Male','Female','Other'] as $g): ?>
            <option value="<?= $g ?>" <?= $form['gender']===$g?'selected':'' ?>><?= $g ?></option>
        <?php endforeach; ?>
    </select>

    <label>Branch</label>
    <input type="text" name="branch" value="<?= htmlspecialchars($form['branch']) ?>">

    <label>Year of Study (1-5)</label>
    <input type="text" name="year_of_study" value="<?= htmlspecialchars($form['year_of_study']) ?>">

    <label>Monthly Budget (₹)</label>
    <input type="text" name="budget" value="<?= htmlspecialchars($form['budget']) ?>">

    <label>Sleep Schedule</label>
    <select name="sleep_schedule">
        <?php foreach (['Early Bird','Night Owl'] as $s): ?>
            <option value="<?= $s ?>" <?= $form['sleep_schedule']===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>

    <label>Cleanliness</label>
    <select name="cleanliness">
        <?php foreach (['Very Clean','Moderate','Messy'] as $c): ?>
            <option value="<?= $c ?>" <?= $form['cleanliness']===$c?'selected':'' ?>><?= $c ?></option>
        <?php endforeach; ?>
    </select>

    <label>Smoking</label>
    <select name="smoking">
        <?php foreach (['Smoker','Non-Smoker'] as $s): ?>
            <option value="<?= $s ?>" <?= $form['smoking']===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>

    <label>Study Habit</label>
    <select name="study_habit">
        <?php foreach (['Study in Room','Study in Library'] as $s): ?>
            <option value="<?= $s ?>" <?= $form['study_habit']===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>

    <div class="actions">
        <button type="submit" class="btn">Save Changes</button>
        <a href="read.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require 'footer.php'; ?>

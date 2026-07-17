<?php
require 'config.php';

$errors = [];

// Keep submitted values so the form isn't wiped if validation fails
$form = [
    'full_name' => '', 'email' => '', 'age' => '', 'gender' => '',
    'branch' => '', 'year_of_study' => '', 'budget' => '',
    'sleep_schedule' => '', 'cleanliness' => '', 'smoking' => '', 'study_habit' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect + trim input
    foreach ($form as $key => $val) {
        $form[$key] = trim($_POST[$key] ?? '');
    }

    // ---------- VALIDATION ----------
    if ($form['full_name'] === '') {
        $errors[] = "Full name is required.";
    } elseif (!preg_match("/^[a-zA-Z\s]{2,100}$/", $form['full_name'])) {
        $errors[] = "Full name should only contain letters and spaces.";
    }

    if ($form['email'] === '') {
        $errors[] = "Email is required.";
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if ($form['age'] === '' || !ctype_digit($form['age']) || $form['age'] < 16 || $form['age'] > 30) {
        $errors[] = "Age must be a number between 16 and 30.";
    }

    if (!in_array($form['gender'], ['Male', 'Female', 'Other'])) {
        $errors[] = "Please select a valid gender.";
    }

    if ($form['branch'] === '') {
        $errors[] = "Branch is required.";
    }

    if ($form['year_of_study'] === '' || !ctype_digit($form['year_of_study']) || $form['year_of_study'] < 1 || $form['year_of_study'] > 5) {
        $errors[] = "Year of study must be a number between 1 and 5.";
    }

    if ($form['budget'] === '' || !ctype_digit($form['budget']) || $form['budget'] <= 0) {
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

    // Check for duplicate email using a prepared statement
    if (empty($errors)) {
        $check = $conn->prepare("SELECT id FROM students WHERE email = ?");
        $check->bind_param("s", $form['email']);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $errors[] = "This email is already registered.";
        }
        $check->close();
    }

    // ---------- INSERT (Create) ----------
    // We use a prepared statement with bound parameters. This is the
    // standard defense against SQL injection: the query structure and
    // the user data are sent to MySQL separately.
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare(
                "INSERT INTO students
                (full_name, email, age, gender, branch, year_of_study, budget, sleep_schedule, cleanliness, smoking, study_habit)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            // Type string: s=string, i=integer (11 fields -> 11 letters)
            // order: full_name(s) email(s) age(i) gender(s) branch(s)
            //        year_of_study(i) budget(i) sleep_schedule(s)
            //        cleanliness(s) smoking(s) study_habit(s)
            $stmt->bind_param(
                "ssissiissss",
                $form['full_name'],
                $form['email'],
                $form['age'],
                $form['gender'],
                $form['branch'],
                $form['year_of_study'],
                $form['budget'],
                $form['sleep_schedule'],
                $form['cleanliness'],
                $form['smoking'],
                $form['study_habit']
            );
            $stmt->execute();
            $stmt->close();

            // IMPORTANT: redirect to read.php instead of just re-rendering
            // this page. Without this redirect, the browser can end up
            // showing a cached version of read.php when you navigate
            // there, making it look like the new student never got added.
            header("Location: read.php?added=1");
            exit;
        } catch (mysqli_sql_exception $e) {
            $errors[] = "Could not save your profile due to a database error: " . htmlspecialchars($e->getMessage());
        }
    }
}

require 'header.php';
?>

<h2>Register Your Profile</h2>

<?php if (!empty($errors)): ?>
    <div class="error-box">
        <b>Please fix the following:</b>
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="create.php">

    <label>Full Name</label>
    <input type="text" name="full_name" value="<?= htmlspecialchars($form['full_name']) ?>">

    <label>Email</label>
    <input type="text" name="email" value="<?= htmlspecialchars($form['email']) ?>">

    <label>Age</label>
    <input type="text" name="age" value="<?= htmlspecialchars($form['age']) ?>">

    <label>Gender</label>
    <select name="gender">
        <option value="">-- Select --</option>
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
        <option value="">-- Select --</option>
        <?php foreach (['Early Bird','Night Owl'] as $s): ?>
            <option value="<?= $s ?>" <?= $form['sleep_schedule']===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>

    <label>Cleanliness</label>
    <select name="cleanliness">
        <option value="">-- Select --</option>
        <?php foreach (['Very Clean','Moderate','Messy'] as $c): ?>
            <option value="<?= $c ?>" <?= $form['cleanliness']===$c?'selected':'' ?>><?= $c ?></option>
        <?php endforeach; ?>
    </select>

    <label>Smoking</label>
    <select name="smoking">
        <option value="">-- Select --</option>
        <?php foreach (['Smoker','Non-Smoker'] as $s): ?>
            <option value="<?= $s ?>" <?= $form['smoking']===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>

    <label>Study Habit</label>
    <select name="study_habit">
        <option value="">-- Select --</option>
        <?php foreach (['Study in Room','Study in Library'] as $s): ?>
            <option value="<?= $s ?>" <?= $form['study_habit']===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
    </select>

    <div class="actions">
        <button type="submit" class="btn">Register</button>
    </div>
</form>

<?php require 'footer.php'; ?>

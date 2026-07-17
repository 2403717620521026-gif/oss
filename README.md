# Dorm Roommate Matcher — PHP & MySQL Micro Project

A simple dynamic web app where students register their lifestyle
preferences (sleep schedule, cleanliness, smoking, study habit, budget)
and get matched with the most compatible roommates from the database.

## 1. Setup (XAMPP / WAMP / MAMP)

1. Install XAMPP (or WAMP/MAMP) if you don't have it — it bundles
   Apache + PHP + MySQL, which is all this project needs.
2. Copy the whole `dorm_roommate_matcher` folder into your server's
   web root:
   - XAMPP (Windows): `C:\xampp\htdocs\dorm_roommate_matcher`
   - XAMPP (Linux/Mac): `/opt/lampp/htdocs/dorm_roommate_matcher`
3. Start **Apache** and **MySQL** from the XAMPP control panel.
4. Open **phpMyAdmin** (`http://localhost/phpmyadmin`) → click **Import**
   → choose `database.sql` → **Go**.
   (This creates the `dorm_matcher` database, the `students` table,
   and inserts 5 sample students.)
5. Visit `http://localhost/dorm_roommate_matcher/index.php` in your browser.

If your MySQL username/password is different from the default
(`root` / empty password), edit them at the top of `config.php`.

## 2. File structure — what each file does

```
dorm_roommate_matcher/
├── database.sql     -> Creates the database, table, sample rows
├── config.php        -> Opens the MySQL connection (mysqli), used by every page
├── header.php         -> Shared page header/navbar (included everywhere)
├── footer.php          -> Shared page footer (included everywhere)
├── index.php            -> Home page
├── create.php             -> CREATE: registration form + INSERT query
├── read.php                 -> READ: lists all students, has a search box
├── update.php                 -> UPDATE: edit form + UPDATE query
├── delete.php                   -> DELETE: removes a student row
├── view.php                       -> Shows one profile + roommate match scores
└── css/style.css                    -> All styling
```

## 3. How to explain each evaluation criterion

### a) Database Design & PHP–MySQL Connectivity (5 marks)
- Table: `students` in `database.sql`, one row per student, with
  columns like `sleep_schedule`, `cleanliness`, `smoking`, `budget` etc.
  using `ENUM` types to restrict values at the database level.
- Connection happens once in `config.php` using `mysqli`, wrapped in
  a `try/catch` — every other page does `require 'config.php';` to
  reuse that single `$conn` object (good practice: one place to
  change credentials).

### b) CRUD Operations (5 marks)
| Operation | File | Query type |
|---|---|---|
| Create | `create.php` | `INSERT INTO students (...) VALUES (...)` |
| Read | `read.php`, `view.php` | `SELECT * FROM students ...` |
| Update | `update.php` | `UPDATE students SET ... WHERE id = ?` |
| Delete | `delete.php` | `DELETE FROM students WHERE id = ?` |

All four use **prepared statements** (`$conn->prepare(...)` +
`bind_param(...)`) instead of directly inserting variables into SQL
strings — this is what prevents SQL injection. This is worth
mentioning explicitly to your evaluator.

### c) User Input Validation & Error Handling (5 marks)
- **Client-side friendliness**: dropdowns (`<select>`) are used for
  fixed-choice fields (gender, cleanliness, etc.) so the user can't
  type garbage values.
- **Server-side validation** (`create.php` / `update.php`):
  - Required-field checks (`=== ''`)
  - Regex check on name (`preg_match` — letters/spaces only)
  - `filter_var(..., FILTER_VALIDATE_EMAIL)` for email format
  - `ctype_digit()` + range checks for age / year / budget
  - `in_array()` checks so only allowed ENUM values are accepted
  - Duplicate-email check via a `SELECT` before inserting/updating
  - All validation errors are collected in an `$errors[]` array and
    shown together at the top of the form, with the user's previously
    typed values kept (so they don't have to retype everything).
- **Database error handling**: `config.php` enables
  `mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT)` so any
  DB failure throws an exception, which is caught with `try/catch`
  and shown as a friendly message instead of a blank page or raw
  PHP warning.
- **XSS protection**: every value printed back to HTML is wrapped in
  `htmlspecialchars()`.

### d) UI Design (HTML & CSS) & Overall Functionality (5 marks)
- Single shared `css/style.css`, consistent header/nav on every page
  (via `header.php`/`footer.php` includes — explain this as "DRY,
  don't repeat yourself").
- Clean card/table layout, color-coded success/error boxes, confirm
  dialog before delete (`onclick="return confirm(...)"`).
- **Extra feature** (nice talking point in your demo): `view.php`
  computes a simple **compatibility score** between the selected
  student and every other student by comparing 5 lifestyle
  attributes (sleep schedule, cleanliness, smoking, study habit,
  budget within ₹1000) — each match adds 20%, giving a score out of
  100%, sorted to show best matches first. It's a plain `foreach` +
  `usort`, no external libraries, so it's easy to explain line by line.

## 4. Suggested demo flow for your viva

1. Show `database.sql` → explain table structure.
2. Open `index.php` → walk through the navbar.
3. `create.php` → register a new student, show validation by
   submitting an empty form first, then a bad email, then a valid one.
4. `read.php` → show the list, use the search box.
5. `view.php` → open a profile, show the compatibility score table.
6. `update.php` → edit a field, show it reflects on `read.php`.
7. `delete.php` → delete a test student, show confirm dialog.
8. Briefly show `config.php` and one `bind_param()` call to explain
   how SQL injection is prevented.

## 5. Notes
- No frameworks or JavaScript libraries used — plain PHP, HTML, CSS —
  so every line is easy for you to explain.
- If you'd like, you can extend it later by adding login/authentication,
  but that isn't required for these evaluation criteria.

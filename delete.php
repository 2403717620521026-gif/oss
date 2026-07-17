<?php
require 'config.php';

$id = $_GET['id'] ?? null;

// Validate that id is a positive integer before touching the database
if (!$id || !ctype_digit((string)$id)) {
    die("Invalid student ID.");
}

try {
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        die("Student not found or already deleted.");
    }

    header("Location: read.php?deleted=1");
    exit;
} catch (mysqli_sql_exception $e) {
    die("Could not delete student: " . htmlspecialchars($e->getMessage()));
}

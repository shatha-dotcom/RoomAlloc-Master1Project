<?php
/**
 * AJAX: import students from an Excel/CSV file into a course.
 *
 * POST (multipart) { course_id, import_file, csrf_token }.
 * Column A = student email, Column B = password (plain text).
 *
 * Flow: create student accounts → generate room-sized sections for the course
 * (if none yet) → distribute students across the sections → return a report.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_once BASE_PATH . '/includes/scheduler.php';
require_once BASE_PATH . '/includes/excel.php';

require_admin();
require_csrf();

$courseId = (int) ($_POST['course_id'] ?? 0);
$course = db_one('SELECT id, course_code, title, department_id, expected_students FROM courses WHERE id = ?', [$courseId]);
if (!$course) {
    json_error('Course not found.', 404);
}

/* ---- Validate the upload ---- */
if (empty($_FILES['import_file']) || ($_FILES['import_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_error('Please choose a file to upload.', 422);
}
$file = $_FILES['import_file'];
if ($file['size'] > 5 * 1024 * 1024) {
    json_error('File too large (max 5 MB).', 422);
}
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['xlsx', 'csv', 'xls'], true)) {
    json_error('Unsupported file type. Upload an .xlsx or .csv file.', 422);
}

/* ---- Parse ---- */
try {
    $rows = excel_read($file['tmp_name'], $ext);
} catch (Throwable $e) {
    json_error($e->getMessage(), 422);
}

// Campus for created students = the course department's campus.
$campus = db_scalar(
    "SELECT CASE WHEN building LIKE '%Fanar%' THEN 'Fanar Campus'
                 WHEN building LIKE '%Nabatieh%' THEN 'Nabatieh Campus'
                 ELSE 'Hadath Campus' END
       FROM departments WHERE id = ?", [(int) $course['department_id']]) ?: 'Hadath Campus';

$report = ['total' => 0, 'created' => 0, 'duplicates' => 0, 'failed' => 0, 'enrolled' => 0, 'errors' => []];
$studentIds = [];

db()->beginTransaction();
try {
    foreach ($rows as $row) {
        $email = strtolower(trim((string) ($row[0] ?? '')));
        $pw    = trim((string) ($row[1] ?? ''));
        if ($email === '') { continue; }                 // skip blank rows
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // skip header / invalid
            // Only count as failure if it looks like a data row (has a password).
            if ($pw !== '') { $report['failed']++; $report['errors'][] = "Invalid email: {$email}"; }
            continue;
        }
        $report['total']++;

        $existing = db_one('SELECT id, role FROM users WHERE email = ?', [$email]);
        if ($existing) {
            if ($existing['role'] === ROLE_STUDENT) {
                $report['duplicates']++;
                $studentIds[] = (int) $existing['id'];
            } else {
                $report['failed']++;
                $report['errors'][] = "Email already used by a non-student: {$email}";
            }
            continue;
        }
        if ($pw === '') { $report['failed']++; $report['errors'][] = "Missing password: {$email}"; continue; }

        $name = ucwords(str_replace(['.', '_', '-'], ' ', explode('@', $email)[0]));
        db_run('INSERT INTO users (full_name, email, password, role, department_id, campus) VALUES (?,?,?,?,?,?)',
            [$name, $email, $pw, ROLE_STUDENT, (int) $course['department_id'], $campus]);
        $studentIds[] = db_last_id();
        $report['created']++;
    }
    $studentIds = array_values(array_unique($studentIds));

    /* ---- Enroll them in the COURSE. Sections are created later by the AI
           scheduler, sized to the rooms that actually exist. ---- */
    foreach ($studentIds as $sid) {
        $stmt = db_run('INSERT IGNORE INTO course_enrollments (course_id, student_id) VALUES (?,?)', [$courseId, $sid]);
        if ($stmt->rowCount() > 0) { $report['enrolled']++; }
    }
    $total = (int) db_scalar('SELECT COUNT(*) FROM course_enrollments WHERE course_id = ?', [$courseId]);
    db_run('UPDATE courses SET expected_students = ? WHERE id = ?', [$total, $courseId]);

    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    json_error(APP_DEBUG ? $e->getMessage() : 'Import failed. Please check the file and try again.', 500);
}

$report['sections'] = (int) db_scalar('SELECT COUNT(*) FROM course_sections WHERE course_id = ?', [$courseId]);
$report['errors'] = array_slice($report['errors'], 0, 20); // cap the detail list

json_ok($report, "Imported {$report['created']} new student(s), {$report['enrolled']} enrolment(s) into {$course['course_code']}. "
    . 'Now run "AI Suggest Schedule & Rooms" to create the sections and assign students.');

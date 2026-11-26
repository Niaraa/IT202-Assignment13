<?php
$searched = $_SERVER['REQUEST_METHOD'] === 'POST';
$input = $_POST['name'] ?? '';
$name = is_string($input) ? trim($input) : '';
$students = [];
$error = '';

if ($searched && $name !== '') {
    $stage = 'Database connection';

    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        require __DIR__ . '/db.php';

        if (!isset($conn) || !($conn instanceof mysqli)) {
            throw new RuntimeException('db.php must create $conn.');
        }

        $stage = 'Student query';
        $stmt = $conn->prepare(
            'SELECT Name, ID, Major FROM Student WHERE Name = ?'
        );
        $stmt->bind_param('s', $name);
        $stmt->execute();
        $stmt->bind_result($studentName, $studentId, $major);

        while ($stmt->fetch()) {
            $students[] = [$studentName, $studentId, $major];
        }

        $stmt->close();
    } catch (Throwable $e) {
        $error = $stage . ' failed. Error code: ' . (int) $e->getCode();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Week 13 Student Lookup</title>
</head>
<body>
    <form method="post">
        <label for="name">Student Name</label>
        <input type="text" id="name" name="name" required>
        <button type="submit">Submit</button>
    </form>

    <?php if ($error !== ''): ?>
        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif ($searched): ?>
        <table border="1">
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Student ID</th>
                    <th>Major</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as [$student, $id, $program]): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $student, ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $id ?></td>
                        <td><?= htmlspecialchars((string) $program, ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$students): ?>
            <p>No matching student found.</p>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
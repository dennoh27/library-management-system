<?php
session_start();
// Verify librarian is logged in
if (!isset($_SESSION['librarian_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'db_connect.php';

$message = '';
$message_class = '';

// Handle Registering a New Student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_student'])) {
    $student_id = trim($_POST['student_id']);
    $name       = trim($_POST['name']);
    $class      = trim($_POST['class']);

    if (!empty($student_id) && !empty($name) && !empty($class)) {
        try {
            // Check if Student_ID already exists
            $check = $pdo->prepare("SELECT Student_ID FROM Student WHERE Student_ID = :id");
            $check->execute(['id' => $student_id]);
            
            if ($check->rowCount() > 0) {
                $message = "Error: Student ID already exists.";
                $message_class = "error-msg";
            } else {
                // Insert new record into Student table
                $stmt = $pdo->prepare("INSERT INTO Student (Student_ID, Name, Class) VALUES (:id, :name, :class)");
                $stmt->execute([
                    'id'    => $student_id,
                    'name'  => $name,
                    'class' => $class
                ]);
                $message = "Student successfully registered!";
                $message_class = "success-msg";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $message_class = "error-msg";
        }
    }
}

// Fetch all students for the registry view
try {
    $stmt = $pdo->query("SELECT * FROM Student ORDER BY Name ASC");
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching student registry: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management - Student Registry</title>
    <style>
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            margin: 0;
            background-color: #f4f6f9;
            display: flex;
        }
        /* Sidebar Layout styling */
        .sidebar {
            width: 250px;
            height: 100vh;
            background-color: #2c3e50;
            color: white;
            position: fixed;
            padding-top: 20px;
        }
        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 22px;
        }
        .sidebar a {
            display: block;
            color: #bdc3c7;
            padding: 15px 25px;
            text-decoration: none;
            font-size: 16px;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #34495e;
            color: white;
            border-left: 4px solid #3498db;
        }
        /* Main page layout */
        .main-content {
            margin-left: 250px;
            padding: 30px;
            width: calc(100% - 250px);
            box-sizing: border-box;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header h1 { margin: 0; color: #2c3e50; }
        
        .btn-primary {
            background-color: #2563eb;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }
        .btn-primary:hover { background-color: #1d4ed8; }

        /* Registry Table Card container */
        .registry-card {
            background-color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            padding: 14px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        th { background-color: #f8fafc; color: #64748b; }
        
        /* Modal Form overlay style mapping */
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.4);
            justify-content: center; align-items: center;
        }
        .modal-content {
            background-color: white;
            padding: 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .modal-header {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px;
        }
        .modal-header h3 { margin: 0; color: #2c3e50; }
        .close-modal { font-size: 24px; cursor: pointer; color: #94a3b8; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }

        .success-msg { background-color: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .error-msg { background-color: #f2dede; color: #d9534f; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Library Admin</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_books.php">Books Inventory</a>
        <a href="manage_students.php" class="active">Students Registry</a>
        <a href="issue_book.php">Issue a Book</a>
        <a href="return_book.php">Return Processes</a>
        <a href="logout.php">Log Out</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Students Registry</h1>
            <button class="btn-primary" onclick="toggleModal(true)">+ Register Student</button>
        </div>

        <?php if (!empty($message)): ?>
            <div class="<?php echo $message_class; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="registry-card">
            <table>
                <thead>
                    <tr>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Class / Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($students) > 0): ?>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($student['Student_ID']); ?></td>
                                <td><strong><?php echo htmlspecialchars($student['Name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($student['Class']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="3" style="text-align: center; color: #64748b;">No students registered in system yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal" id="studentModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Register Student Profile</h3>
                <span class="close-modal" onclick="toggleModal(false)">&times;</span>
            </div>
            <form action="manage_students.php" method="POST">
                <div class="form-group">
                    <label>Student ID (Numeric Identifier)</label>
                    <input type="number" name="student_id" required min="1">
                </div>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required placeholder="e.g. John Doe">
                </div>
                <div class="form-group">
                    <label>Class / Course Group</label>
                    <input type="text" name="class" required placeholder="e.g. Grade 10-A, BSCS-3">
                </div>
                <button type="submit" name="add_student" class="btn-primary" style="width: 100%; margin-top: 10px;">Register Student</button>
            </form>
        </div>
    </div>

    <script>
        function toggleModal(show) {
            document.getElementById('studentModal').style.display = show ? 'flex' : 'none';
        }
    </script>
</body>
</html>
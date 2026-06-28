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

// Handle processing a book checkout request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['issue_book'])) {
    $issue_id    = trim($_POST['issue_id']);
    $book_id     = trim($_POST['book_id']);
    $borrower_id = trim($_POST['borrower_id']);
    $issue_date  = trim($_POST['issue_date']);
    $due_date    = trim($_POST['due_date']);

    if (!empty($issue_id) && !empty($book_id) && !empty($borrower_id) && !empty($issue_date) && !empty($due_date)) {
        try {
            // Begin transaction to ensure data safety across multiple updates
            $pdo->beginTransaction();

            // 1. Check if the transaction Issue ID is already taken
            $check_id = $pdo->prepare("SELECT Issue_ID FROM Book_issue WHERE Issue_ID = :id");
            $check_id->execute(['id' => $issue_id]);

            if ($check_id->rowCount() > 0) {
                $message = "Error: Issue ID already exists.";
                $message_class = "error-msg";
                $pdo->rollBack();
            } else {
                // 2. Verify book stock availability
                $check_book = $pdo->prepare("SELECT Quantity FROM Book WHERE Book_ID = :book_id");
                $check_book->execute(['book_id' => $book_id]);
                $book = $check_book->fetch();

                if (!$book) {
                    $message = "Error: Book ID not found in inventory.";
                    $message_class = "error-msg";
                    $pdo->rollBack();
                } elseif ($book['Quantity'] <= 0) {
                    $message = "Error: This book is currently out of stock and cannot be issued.";
                    $message_class = "error-msg";
                    $pdo->rollBack();
                } else {
                    // 3. Verify student exists in the database
                    $check_student = $pdo->prepare("SELECT Student_ID FROM Student WHERE Student_ID = :student_id");
                    $check_student->execute(['student_id' => $borrower_id]);

                    if ($check_student->rowCount() == 0) {
                        $message = "Error: Student ID not found in registration registry.";
                        $message_class = "error-msg";
                        $pdo->rollBack();
                    } else {
                        // STRICT POLICY CHECK: Check if the student has ANY outstanding unreturned book loans
                        $check_unreturned = $pdo->prepare("SELECT COUNT(*) AS unreturned_count 
                                                            FROM Book_issue 
                                                            WHERE Borrower_ID = :student_id 
                                                            AND Issue_ID NOT IN (SELECT Issue_ID FROM Book_return)");
                        $check_unreturned->execute(['student_id' => $borrower_id]);
                        $unreturned_result = $check_unreturned->fetch();

                        if ($unreturned_result['unreturned_count'] > 0) {
                            $message = "Restriction: This student has a book currently checked out and must return it before borrowing another.";
                            $message_class = "error-msg";
                            $pdo->rollBack();
                        } else {
                            // 4. Log the transaction in the Book_issue table
                            $issue_stmt = $pdo->prepare("INSERT INTO Book_issue (Issue_ID, Book_ID, Borrower_ID, Issue_DATE, Due_DATE) 
                                                         VALUES (:issue_id, :book_id, :borrower_id, :issue_date, :due_date)");
                            $issue_stmt->execute([
                                'issue_id'    => $issue_id,
                                'book_id'     => $book_id,
                                'borrower_id' => $borrower_id,
                                'issue_date'  => $issue_date,
                                'due_date'    => $due_date
                            ]);

                            // 5. Deduct 1 from book inventory count 
                            $update_qty = $pdo->prepare("UPDATE Book SET Quantity = Quantity - 1 WHERE Book_ID = :book_id");
                            $update_qty->execute(['book_id' => $book_id]);

                            // Commit changes completely
                            $pdo->commit();
                            
                            $message = "Success: Book successfully issued to the student!";
                            $message_class = "success-msg";
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Database Error: " . $e->getMessage();
            $message_class = "error-msg";
        }
    }
}

// Fetch lists to populate dropdown selection menus
$books = $pdo->query("SELECT Book_ID, Title FROM Book WHERE Quantity > 0 ORDER BY Title ASC")->fetchAll();

// Fetch students and determine if they currently hold an active, unreturned checkout record
$students = $pdo->query("SELECT s.Student_ID, s.Name,
                        (SELECT COUNT(*) FROM Book_issue bi 
                         WHERE bi.Borrower_ID = s.Student_ID 
                         AND bi.Issue_ID NOT IN (SELECT Issue_ID FROM Book_return)) AS active_loans
                        FROM Student s ORDER BY s.Name ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management - Issue Book</title>
    <style>
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            margin: 0;
            background-color: #f4f6f9;
            display: flex;
        }
        /* Sidebar layout styling */
        .sidebar {
            width: 250px;
            height: 100vh;
            background-color: #2c3e50;
            color: white;
            position: fixed;
            padding-top: 20px;
        }
        .sidebar h2 { text-align: center; margin-bottom: 30px; font-size: 22px; }
        .sidebar a { display: block; color: #bdc3c7; padding: 15px 25px; text-decoration: none; font-size: 16px; }
        .sidebar a:hover, .sidebar a.active { background-color: #34495e; color: white; border-left: 4px solid #3498db; }
        
        /* Form content panel design layout */
        .main-content {
            margin-left: 250px;
            padding: 30px;
            width: calc(100% - 250px);
            box-sizing: border-box;
        }
        .header h1 { margin: 0 0 30px 0; color: #2c3e50; }

        .form-card {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            max-width: 600px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #475569; font-size: 14px; }
        .form-group input, .form-group select {
            width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; font-size: 15px;
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        
        .btn-submit {
            background-color: #2563eb; color: white; padding: 12px 24px; border: none; border-radius: 6px;
            cursor: pointer; font-weight: 600; font-size: 16px; width: 100%; margin-top: 10px;
        }
        .btn-submit:hover { background-color: #1d4ed8; }

        .success-msg { background-color: #d4edda; color: #155724; padding: 14px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: 500; }
        .error-msg { background-color: #f2dede; color: #d9534f; padding: 14px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: 500; border-left: 5px solid #d9534f; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Library Admin</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_books.php">Books Inventory</a>
        <a href="manage_students.php">Students Registry</a>
        <a href="issue_book.php" class="active">Issue a Book</a>
        <a href="return_book.php">Return Processes</a>
        <a href="logout.php">Log Out</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>New Book Loan</h1>
        </div>

        <?php if (!empty($message)): ?>
            <div class="<?php echo $message_class; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="form-card">
            <form action="issue_book.php" method="POST">
                <div class="form-group">
                    <label>Issue Transaction ID (Unique Identification Number)</label>
                    <input type="number" name="issue_id" required min="1" placeholder="e.g. 1001">
                </div>

                <div class="form-group">
                    <label>Select Book Title</label>
                    <select name="book_id" required>
                        <option value="">-- Choose Book from Inventory --</option>
                        <?php foreach ($books as $book): ?>
                            <option value="<?php echo $book['Book_ID']; ?>">
                                [ID #<?php echo $book['Book_ID']; ?>] <?php echo htmlspecialchars($book['Title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Select Student / Borrower</label>
                    <select name="borrower_id" required>
                        <option value="">-- Select Student Profile --</option>
                        <?php foreach ($students as $student): ?>
                            <?php if ($student['active_loans'] > 0): ?>
                                <option value="<?php echo $student['Student_ID']; ?>" style="color: #a0aec0; background-color: #edf2f7;">
                                    [ID #<?php echo $student['Student_ID']; ?>] <?php echo htmlspecialchars($student['Name']); ?> (⚠️ Has Unreturned Book)
                                </option>
                            <?php else: ?>
                                <option value="<?php echo $student['Student_ID']; ?>">
                                    [ID #<?php echo $student['Student_ID']; ?>] <?php echo htmlspecialchars($student['Name']); ?>
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Issue Date</label>
                        <input type="date" id="issue_date" name="issue_date" required value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Due Date (Return Deadline)</label>
                        <input type="date" id="due_date" name="due_date" required value="<?php echo date('Y-m-d', strtotime('+14 days')); ?>">
                    </div>
                </div>

                <button type="submit" name="issue_book" class="btn-submit">Process Book Issue</button>
            </form>
        </div>
    </div>

</body>
</html>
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

// Handle processing a book return request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['process_return'])) {
    $issue_id    = trim($_POST['issue_id']);
    $return_date = date('Y-m-d'); // Captures current system date for the return ledger

    if (!empty($issue_id)) {
        try {
            // Begin transaction to guarantee operational consistency across tables
            $pdo->beginTransaction();

            // 1. Verify that the book loan exists and has not been returned yet
            $check_loan = $pdo->prepare("SELECT Book_ID FROM Book_issue WHERE Issue_ID = :issue_id");
            $check_loan->execute(['issue_id' => $issue_id]);
            $loan = $check_loan->fetch();

            $check_returned = $pdo->prepare("SELECT Return_ID FROM Book_return WHERE Issue_ID = :issue_id");
            $check_returned->execute(['issue_id' => $issue_id]);

            if (!$loan) {
                $message = "Error: This Issue Transaction ID does not exist.";
                $message_class = "error-msg";
                $pdo->rollBack();
            } elseif ($check_returned->rowCount() > 0) {
                $message = "Notification: This book has already been marked as returned.";
                $message_class = "error-msg";
                $pdo->rollBack();
            } else {
                // 2. Log the insertion inside the Book_return table
                $return_stmt = $pdo->prepare("INSERT INTO Book_return (Issue_ID, Return_DATE) VALUES (:issue_id, :return_date)");
                $return_stmt->execute([
                    'issue_id'    => $issue_id,
                    'return_date' => $return_date
                ]);

                // 3. Return the book to the warehouse inventory (Increment stock count by 1)
                $update_qty = $pdo->prepare("UPDATE Book SET Quantity = Quantity + 1 WHERE Book_ID = :book_id");
                $update_qty->execute(['book_id' => $loan['Book_ID']]);

                // Commit the atomic operations safely
                $pdo->commit();

                $message = "Success: Book return registered smoothly! The student's borrowing restriction has been removed.";
                $message_class = "success-msg";
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
            $message = "Database Error: " . $e->getMessage();
            $message_class = "error-msg";
        }
    }
}

// Fetch all outstanding, active book loans that have not yet been returned
$active_loans = $pdo->query("SELECT bi.Issue_ID, bi.Issue_DATE, bi.Due_DATE, b.Title, s.Name AS Student_Name, s.Student_ID 
                             FROM Book_issue bi
                             JOIN Book b ON bi.Book_ID = b.Book_ID
                             JOIN Student s ON bi.Borrower_ID = s.Student_ID
                             WHERE bi.Issue_ID NOT IN (SELECT Issue_ID FROM Book_return)
                             ORDER BY bi.Due_DATE ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management - Return Processes</title>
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
        
        /* Layout structures */
        .main-content {
            margin-left: 250px;
            padding: 30px;
            width: calc(100% - 250px);
            box-sizing: border-box;
        }
        .header h1 { margin: 0 0 30px 0; color: #2c3e50; }

        .content-card {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        /* Table element stylings */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table th, table td {
            padding: 14px 18px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 15px;
        }
        table th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: 600;
        }
        
        /* Interactive Buttons */
        .btn-return {
            background-color: #10b981;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        }
        .btn-return:hover { background-color: #059669; }

        .success-msg { background-color: #d4edda; color: #155724; padding: 14px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: 500; }
        .error-msg { background-color: #f2dede; color: #d9534f; padding: 14px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-weight: 500; }
        .no-data { text-align: center; color: #718096; padding: 30px; font-style: italic; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Library Admin</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_books.php">Books Inventory</a>
        <a href="manage_students.php">Students Registry</a>
        <a href="issue_book.php">Issue a Book</a>
        <a href="return_book.php" class="active">Return Processes</a>
        <a href="logout.php">Log Out</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Active Book Outstandings & Returns</h1>
        </div>

        <?php if (!empty($message)): ?>
            <div class="<?php echo $message_class; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="content-card">
            <h3>Pending Book Hand-ins</h3>
            <table>
                <thead>
                    <tr>
                        <th>Issue ID</th>
                        <th>Student Details</th>
                        <th>Book Title</th>
                        <th>Issue Date</th>
                        <th>Due Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($active_loans) > 0): ?>
                        <?php foreach ($active_loans as $loan): ?>
                            <tr>
                                <td>#<?php echo $loan['Issue_ID']; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($loan['Student_Name']); ?></strong><br>
                                    <small style="color: #718096;">ID: #<?php echo $loan['Student_ID']; ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($loan['Title']); ?></td>
                                <td><?php echo $loan['Issue_DATE']; ?></td>
                                <td>
                                    <?php 
                                        $is_overdue = (strtotime($loan['Due_DATE']) < strtotime(date('Y-m-d')));
                                        if ($is_overdue) {
                                            echo '<span style="color: #d9534f; font-weight: bold;">' . $loan['Due_DATE'] . ' (Overdue)</span>';
                                        } else {
                                            echo $loan['Due_DATE'];
                                        }
                                    ?>
                                </td>
                                <td>
                                    <form action="return_book.php" method="POST" onsubmit="return confirm('Are you sure you want to mark this book as returned?');">
                                        <input type="hidden" name="issue_id" value="<?php echo $loan['Issue_ID']; ?>">
                                        <button type="submit" name="process_return" class="btn-return">Accept Return</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">There are no outstanding unreturned book loans inside the register.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>
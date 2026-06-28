<?php
// Start the session and verify that the librarian is logged in
session_start();
if (!isset($_SESSION['librarian_id'])) {
    header("Location: login.php");
    exit;
}

// Include database connection
require_once 'db_connect.php';

// Fetch real-time statistics from the database
try {
    // 1. Total Books Count
    $stmt = $pdo->query("SELECT SUM(Quantity) AS total_books FROM Book");
    $total_books = $stmt->fetch()['total_books'] ?? 0;

    // 2. Total Registered Students
    $stmt = $pdo->query("SELECT COUNT(*) AS total_students FROM Student");
    $total_students = $stmt->fetch()['total_students'] ?? 0;

    // 3. Total Books Currently Borrowed
    // (An issue that hasn't been logged in the return table yet)
    $stmt = $pdo->query("SELECT COUNT(*) AS active_issues FROM Book_issue WHERE Issue_ID NOT IN (SELECT Issue_ID FROM Book_return)");
    $active_issues = $stmt->fetch()['active_issues'] ?? 0;

    // 4. Total Overdue Books
    // (Active issues where the due date is strictly less than today's date)
    $stmt = $pdo->prepare("SELECT COUNT(*) AS overdue FROM Book_issue WHERE Due_DATE < :today AND Issue_ID NOT IN (SELECT Issue_ID FROM Book_return)");
    $stmt->execute(['today' => date('Y-m-d')]);
    $overdue_books = $stmt->fetch()['overdue'] ?? 0;

    // 5. Fetch Recent Activity (Last 5 books issued)
    $stmt = $pdo->query("SELECT bi.Issue_ID, b.Title, s.Name, bi.Issue_DATE 
                         FROM Book_issue bi 
                         JOIN Book b ON bi.Book_ID = b.Book_ID 
                         JOIN Student s ON bi.Borrower_ID = s.Student_ID 
                         ORDER BY bi.Issue_DATE DESC LIMIT 5");
    $recent_issues = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Error loading dashboard data: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management - Dashboard</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            background-color: #f4f6f9;
            display: flex;
        }
        /* Sidebar layout */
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
            color: #ecf0f1;
        }
        .sidebar a {
            display: block;
            color: #bdc3c7;
            padding: 15px 25px;
            text-decoration: none;
            font-size: 16px;
            transition: all 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: #34495e;
            color: white;
            border-left: 4px solid #3498db;
        }
        .logout-btn {
            background-color: #c0392b !important;
            color: white !important;
            margin-top: 50px;
        }
        .logout-btn:hover {
            background-color: #e74c3c !important;
        }
        /* Main Panel content */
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
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 15px;
        }
        .header h1 {
            margin: 0;
            color: #2c3e50;
        }
        .welcome-msg {
            font-size: 16px;
            color: #7f8c8d;
        }
        /* Stats Grid cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        .card {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            border-top: 4px solid #3498db;
        }
        .card.students { border-top-color: #2ecc71; }
        .card.issued { border-top-color: #f1c40f; }
        .card.overdue { border-top-color: #e74c3c; }
        .card h3 {
            margin: 0 0 10px 0;
            color: #7f8c8d;
            font-size: 14px;
            text-transform: uppercase;
        }
        .card .number {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }
        /* Recent Transactions Table */
        .data-section {
            background-color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .data-section h2 {
            margin-top: 0;
            color: #2c3e50;
            font-size: 18px;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        th, td {
            padding: 12px 15px;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
        }
        tr:hover {
            background-color: #f8fafc;
        }
    </style>
</head>
<body>

    <!-- Sidebar Navigation Menu -->
    <div class="sidebar">
        <h2>Library Admin</h2>
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="manage_books.php">Books Inventory</a>
        <a href="manage_students.php">Students Registry</a>
        <a href="issue_book.php">Issue a Book</a>
        <a href="return_book.php">Return Processes</a>
        <a href="logout.php" class="logout-btn">Log Out</a>
    </div>

    <!-- Main Dynamic Content Workspace -->
    <div class="main-content">
        <div class="header">
            <h1>Dashboard</h1>
            <div class="welcome-msg">
                Logged in as: <strong><?php echo htmlspecialchars($_SESSION['librarian_name']); ?></strong>
            </div>
        </div>

        <!-- Metric Scoreboard Cards -->
        <div class="stats-grid">
            <div class="card">
                <h3>Total Copies in Library</h3>
                <div class="number"><?php echo $total_books; ?></div>
            </div>
            <div class="card students">
                <h3>Registered Borrowers</h3>
                <div class="number"><?php echo $total_students; ?></div>
            </div>
            <div class="card issued">
                <h3>Active Loans</h3>
                <div class="number"><?php echo $active_issues; ?></div>
            </div>
            <div class="card overdue">
                <h3>Overdue Delays</h3>
                <div class="number"><?php echo $overdue_books; ?></div>
            </div>
        </div>

        <!-- Interactive Tables Section -->
        <div class="data-section">
            <h2>Recent Active Book Loans</h2>
            <?php if (count($recent_issues) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Issue ID</th>
                            <th>Book Title</th>
                            <th>Student / Borrower</th>
                            <th>Date Borrowed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_issues as $issue): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($issue['Issue_ID']); ?></td>
                                <td><strong><?php echo htmlspecialchars($issue['Title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($issue['Name']); ?></td>
                                <td><?php echo htmlspecialchars($issue['Issue_DATE']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="color: #7f8c8d; margin: 0;">No books have been checked out yet.</p>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>
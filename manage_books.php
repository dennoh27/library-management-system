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

// 1. Handle Adding a New Book
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_book'])) {
    $book_id   = trim($_POST['book_id']);
    $title     = trim($_POST['title']);
    $author    = trim($_POST['author']);
    $publisher = trim($_POST['publisher']);
    $quantity  = trim($_POST['quantity']);

    if (!empty($book_id) && !empty($title) && !empty($author) && !empty($publisher) && isset($quantity)) {
        try {
            $check = $pdo->prepare("SELECT Book_ID FROM Book WHERE Book_ID = :id");
            $check->execute(['id' => $book_id]);
            
            if ($check->rowCount() > 0) {
                $message = "Error: Book ID already exists.";
                $message_class = "error-msg";
            } else {
                $stmt = $pdo->prepare("INSERT INTO Book (Book_ID, Title, Author, Publisher, Quantity) VALUES (:id, :title, :author, :publisher, :qty)");
                $stmt->execute([
                    'id' => $book_id,
                    'title' => $title,
                    'author' => $author,
                    'publisher' => $publisher,
                    'qty' => $quantity
                ]);
                $message = "Book successfully added to the inventory!";
                $message_class = "success-msg";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $message_class = "error-msg";
        }
    }
}

// 2. NEW FEATURE: Handle Updating an Existing Book
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_book'])) {
    $book_id   = trim($_POST['edit_book_id']);
    $title     = trim($_POST['edit_title']);
    $author    = trim($_POST['edit_author']);
    $publisher = trim($_POST['edit_publisher']);
    $quantity  = trim($_POST['edit_quantity']);

    if (!empty($book_id) && !empty($title) && !empty($author) && !empty($publisher) && isset($quantity)) {
        try {
            $stmt = $pdo->prepare("UPDATE Book SET Title = :title, Author = :author, Publisher = :publisher, Quantity = :qty WHERE Book_ID = :id");
            $stmt->execute([
                'title'     => $title,
                'author'    => $author,
                'publisher' => $publisher,
                'qty'       => $quantity,
                'id'        => $book_id
            ]);
            $message = "Book details successfully updated!";
            $message_class = "success-msg";
        } catch (PDOException $e) {
            $message = "Update failed: " . $e->getMessage();
            $message_class = "error-msg";
        }
    }
}

// Fetch all books for the inventory table view
try {
    $stmt = $pdo->query("SELECT * FROM Book ORDER BY Title ASC");
    $books = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching inventory: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management - Book Inventory</title>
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

        .btn-edit {
            background-color: #f59e0b;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 13px;
        }
        .btn-edit:hover { background-color: #d97706; }

        /* Inventory Table container */
        .inventory-card {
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
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge.instock { background-color: #d4edda; color: #155724; }
        .badge.outofstock { background-color: #f8d7da; color: #721c24; }

        /* Form Modal overlay background */
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0,0,0,0.4);
            justify-content: center; align-items: center;
            z-index: 1000;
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
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; font-size: 14px; color: #475569; }
        .form-group input { width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box; }
        .form-group input[readonly] { background-color: #f1f5f9; color: #64748b; cursor: not-allowed; }

        .success-msg { background-color: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .error-msg { background-color: #f2dede; color: #d9534f; padding: 12px; border-radius: 6px; margin-bottom: 20px; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Library Admin</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_books.php" class="active">Books Inventory</a>
        <a href="manage_students.php">Students Registry</a>
        <a href="issue_book.php">Issue a Book</a>
        <a href="return_book.php">Return Processes</a>
        <a href="logout.php">Log Out</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Books Inventory</h1>
            <button class="btn-primary" onclick="openAddModal()">+ Add New Book</button>
        </div>

        <?php if (!empty($message)): ?>
            <div class="<?php echo $message_class; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <div class="inventory-card">
            <table>
                <thead>
                    <tr>
                        <th>Book ID</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Publisher</th>
                        <th>Available Copies</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($books) > 0): ?>
                        <?php foreach ($books as $book): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars($book['Book_ID']); ?></td>
                                <td><strong><?php echo htmlspecialchars($book['Title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($book['Author']); ?></td>
                                <td><?php echo htmlspecialchars($book['Publisher']); ?></td>
                                <td><?php echo htmlspecialchars($book['Quantity']); ?></td>
                                <td>
                                    <?php if ($book['Quantity'] > 0): ?>
                                        <span class="badge instock">Available</span>
                                    <?php else: ?>
                                        <span class="badge outofstock">Out of Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn-edit" onclick="openEditModal(
                                        '<?php echo htmlspecialchars($book['Book_ID'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($book['Title'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($book['Author'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($book['Publisher'], ENT_QUOTES); ?>',
                                        '<?php echo htmlspecialchars($book['Quantity'], ENT_QUOTES); ?>'
                                    )">Edit</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #64748b;">No books registered in system.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal" id="bookModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Register New Book</h3>
                <span class="close-modal" onclick="closeModal('bookModal')">&times;</span>
            </div>
            <form action="manage_books.php" method="POST">
                <div class="form-group">
                    <label>Book ID (Numeric Code)</label>
                    <input type="number" name="book_id" required min="1">
                </div>
                <div class="form-group">
                    <label>Book Title</label>
                    <input type="text" name="title" required>
                </div>
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author" required>
                </div>
                <div class="form-group">
                    <label>Publisher</label>
                    <input type="text" name="publisher" required>
                </div>
                <div class="form-group">
                    <label>Quantity (Total Stock)</label>
                    <input type="number" name="quantity" required min="0">
                </div>
                <button type="submit" name="add_book" class="btn-primary" style="width: 100%; margin-top: 10px;">Add to Records</button>
            </form>
        </div>
    </div>

    <div class="modal" id="editBookModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Modify Book Details</h3>
                <span class="close-modal" onclick="closeModal('editBookModal')">&times;</span>
            </div>
            <form action="manage_books.php" method="POST">
                <div class="form-group">
                    <label>Book ID (Primary Key - Read Only)</label>
                    <input type="number" id="edit_id" name="edit_book_id" readonly>
                </div>
                <div class="form-group">
                    <label>Book Title</label>
                    <input type="text" id="edit_title" name="edit_title" required>
                </div>
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" id="edit_author" name="edit_author" required>
                </div>
                <div class="form-group">
                    <label>Publisher</label>
                    <input type="text" id="edit_publisher" name="edit_publisher" required>
                </div>
                <div class="form-group">
                    <label>Quantity (Total Stock)</label>
                    <input type="number" id="edit_quantity" name="edit_quantity" required min="0">
                </div>
                <button type="submit" name="edit_book" class="btn-primary" style="width: 100%; margin-top: 10px; background-color: #f59e0b;">Save Changes</button>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('bookModal').style.display = 'flex';
        }

        // Catch row information and inject into the Edit form view inputs
        function openEditModal(id, title, author, publisher, quantity) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_author').value = author;
            document.getElementById('edit_publisher').value = publisher;
            document.getElementById('edit_quantity').value = quantity;
            
            document.getElementById('editBookModal').style.display = 'flex';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal windows if user clicks outside the inner box
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
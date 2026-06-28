<?php
// Include the database connection file
require_once 'db_connect.php';

$message = '';
$message_class = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $librarian_id = trim($_POST['librarian_id']);
    $name         = trim($_POST['name']);
    $username     = trim($_POST['username']);
    $password     = trim($_POST['password']);

    if (!empty($librarian_id) && !empty($name) && !empty($username) && !empty($password)) {
        try {
            // 1. Check if Librarian_ID or Username already exists
            $check_stmt = $pdo->prepare("SELECT Librarian_ID, Username FROM Librarian WHERE Librarian_ID = :id OR Username = :user");
            $check_stmt->execute(['id' => $librarian_id, 'user' => $username]);
            
            if ($check_stmt->rowCount() > 0) {
                $message = "Error: Librarian ID or Username already taken.";
                $message_class = "error-msg";
            } else {
                // 2. Hash the password for security
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                /* NOTE: If you want to stick strictly to your original plain-text login file, 
                change $hashed_password to just $password below. However, hashing is highly recommended!
                */

                // 3. Insert the new librarian into the database
                $insert_stmt = $pdo->prepare("INSERT INTO Librarian (Librarian_ID, Name, Username, Password) VALUES (:id, :name, :user, :pass)");
                $insert_stmt->execute([
                    'id'   => $librarian_id,
                    'name' => $name,
                    'user' => $username,
                    'pass' => $hashed_password 
                ]);

                $message = "Registration successful! You can now log in.";
                $message_class = "success-msg";
            }
        } catch (PDOException $e) {
            $message = "Database error: " . $e->getMessage();
            $message_class = "error-msg";
        }
    } else {
        $message = "Please fill in all fields.";
        $message_class = "error-msg";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library System - Register Librarian</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }
        .register-container {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 400px;
        }
        h2 {
            margin-top: 0;
            color: #333333;
            text-align: center;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #666666;
            font-weight: 600;
        }
        input[type="text"], input[type="number"], input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #cccccc;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 14px;
        }
        input:focus {
            border-color: #28a745;
            outline: none;
        }
        button {
            width: 100%;
            padding: 12px;
            background-color: #28a745;
            border: none;
            color: white;
            font-size: 16px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s;
            margin-top: 10px;
        }
        button:hover {
            background-color: #218838;
        }
        .error-msg {
            color: #d9534f;
            background-color: #f2dede;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: center;
        }
        .success-msg {
            color: #155724;
            background-color: #d4edda;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: center;
        }
        .login-link {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }
        .login-link a {
            color: #0056b3;
            text-decoration: none;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="register-container">
    <h2>Register Librarian</h2>
    
    <?php if (!empty($message)): ?>
        <div class="<?php echo $message_class; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form action="register.php" method="POST">
        <div class="form-group">
            <label for="librarian_id">Librarian ID (Number)</label>
            <input type="number" id="librarian_id" name="librarian_id" required min="1">
        </div>
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required>
        </div>
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autocomplete="username">
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="new-password">
        </div>
        <button type="submit">Register Account</button>
    </form>

    <div class="login-link">
        Already have an account? <a href="login.php">Log In here</a>
    </div>
</div>

</body>
</html>
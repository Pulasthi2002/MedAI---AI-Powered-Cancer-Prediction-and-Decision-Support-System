<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'config.php';

// Ensure user is either admin or staff
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'staff'])) {
    header('Location: login.php');
    exit();
}

// Check if user is admin for admin-specific actions
$isAdmin = ($_SESSION['role'] === 'admin');

// Fetch existing users
$sql = "SELECT * FROM users";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Med AI</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <!-- Animate.css for transitions -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <!-- Hover.css for button hover effects -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/hover.css/2.3.1/css/hover-min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(to bottom, rgba(255,255,255,0.15) 0%, rgba(0,0,0,0.15) 100%), radial-gradient(at top center, rgba(255,255,255,0.40) 0%, rgba(0,0,0,0.40) 120%) #989898;
            background-blend-mode: multiply,multiply;
            color: #333;
        }
        .container {
            max-width: 900px;
            margin-top: 50px;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        h3 {
            font-weight: 600;
            color: #007bff;
            margin-bottom: 20px;
        }
        .form-control, .custom-select {
            border-radius: 8px;
            padding: 12px 20px;
            box-shadow: 0px 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }
        .form-control:focus, .custom-select:focus {
            border-color: #007bff;
            box-shadow: 0px 0px 8px rgba(0, 123, 255, 0.5);
        }
        .btn-primary {
            background-color: #007bff;
            border-radius: 8px;
            padding: 10px 30px;
            transition: transform 0.3s ease, background-color 0.3s ease;
        }
        .btn-primary:hover {
            transform: scale(1.05);
            background-color: #0056b3;
        }
        table {
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0px 6px 12px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }
        th, td {
            padding: 15px;
            text-align: center;
        }
        th {
            background-color: #007bff;
            color: #fff;
            font-weight: 500;
            text-transform: uppercase;
        }
        td {
            transition: background-color 0.3s ease;
        }
        td:hover {
            background-color: #f0f8ff;
        }
        .btn-warning, .btn-danger {
            border-radius: 8px;
            padding: 8px 20px;
        }
        .btn-warning:hover {
            background-color: #e0a800;
        }
        .btn-danger:hover {
            background-color: #c82333;
        }
        #editUserContainer {
            opacity: 0;
            transition: opacity 0.5s ease;
        }
        #editUserContainer.show {
            opacity: 1;
        }
    </style>
</head>
<body>
<div class="container">
    <!-- Add New User Form -->
    <h3 class="animate__animated animate__fadeInDown">Add New User</h3>
    <form id="addUserForm" class="animate__animated animate__fadeInUp">
        <div class="form-group">
            <label for="name">Name:</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
        <div class="form-group">
            <label for="password">Password:</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <div class="form-group">
            <label for="role">Role:</label>
            <select class="custom-select" id="role" name="role" required>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
                <option value="customer">Customer</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary hvr-bob">Add User</button>
    </form>

    <div id="editUserContainer"></div>

    <!-- User Management Table -->
    <h3 class="animate__animated animate__fadeInDown mt-5">User Management</h3>
    <table class="table table-bordered table-hover animate__animated animate__fadeInUp">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['name']); ?></td>
                    <td><?= htmlspecialchars($row['email']); ?></td>
                    <td><?= ucfirst(htmlspecialchars($row['role'])); ?></td>
                    <td>
                        <button class="btn btn-sm btn-warning editUser" data-id="<?= htmlspecialchars($row['id']); ?>">Edit</button>
                        <button class="btn btn-sm btn-danger deleteUser" data-id="<?= htmlspecialchars($row['id']); ?>">Delete</button>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
<script>
    // Load edit user form
    $(document).on('click', '.editUser', function() {
        var userId = $(this).data('id');
        $.get('processes/edit_user_form.php', { id: userId }, function(data) {
            $('#editUserContainer').html(data).addClass('show');
        });
    });

    // Handle user deletion
    $(document).on('click', '.deleteUser', function() {
        if (confirm('Are you sure you want to delete this user?')) {
            var userId = $(this).data('id');
            $.post('processes/delete_user.php', { id: userId }, function(response) {
                alert(response);
                location.reload();
            });
        }
    });

    // Handle add user form submission
    $(document).on('submit', '#addUserForm', function(event) {
        event.preventDefault();
        $.ajax({
            url: 'processes/add_user.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                alert(response);
                $('#addUserForm')[0].reset();
                location.reload();
            },
            error: function() {
                alert('Error adding user.');
            }
        });
    });

    // Handle edit user form submission
    $(document).on('submit', '#editUserForm', function(event) {
        event.preventDefault();
        $.ajax({
            url: 'processes/edit_user.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                alert(response);
                $('#editUserContainer').html('').removeClass('show'); // Clear the edit user form
                location.reload();
            },
            error: function() {
                alert('Error updating user.');
            }
        });
    });
</script>
</body>
</html>

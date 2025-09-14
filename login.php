<?php
// index.php - Login page only
session_start();
// Check for logout success message
if (isset($_GET['logout']) && $_GET['logout'] === 'success') {
    $logout_message = "You have been successfully logged out.";
}

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header("Location: admin/dashboard.php");
    } else {
        header("Location: user/dashboard.php");
    }
    exit();
}

// Database connection for login only
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "catering_system";

$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$login_error = "";
$register_error = "";
$register_success = "";

// Handle login
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!empty($email) && !empty($password)) {
        $sql = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                // Regenerate session ID to prevent session fixation
                session_regenerate_id(true);

                // Set all session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['created'] = time();
                $_SESSION['last_activity'] = time();
                $_SESSION['login_time'] = time();
                $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
                $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];

                // Debug output
                error_log("User logged in: " . $user['email'] . " with role: " . $user['role']);

                // Close session to release lock
                session_write_close();

                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: user/dashboard.php");
                }
                exit();
            } else {
                $login_error = "Invalid password";
            }
        } else {
            $login_error = "User not found";
        }
        $stmt->close();
    } else {
        $login_error = "Please fill in all fields";
    }
}

// Handle registration
if (isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (!empty($name) && !empty($email) && !empty($password) && !empty($confirm_password)) {
        if ($password !== $confirm_password) {
            $register_error = "Passwords do not match";
        } else {
            // Check if user already exists
            $check_sql = "SELECT * FROM users WHERE email = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $email);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $register_error = "User already exists with this email";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $sql = "INSERT INTO users (name, email, password) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $name, $email, $hashed_password);

                if ($stmt->execute()) {
                    $register_success = "Registration successful. Please login.";
                } else {
                    $register_error = "Error: " . $stmt->error;
                }
                $stmt->close();
            }
            $check_stmt->close();
        }
    } else {
        $register_error = "Please fill in all fields";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CaterLink - Authentication</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            --primary: #E53E3E;
            --primary-dark: #C53030;
            --secondary: #FED7D7;
            --accent: #F59E0B;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f7f7f7;
        }

        .login-container {
            background: linear-gradient(135deg, #fdfcfb 0%, #e2d1c3 100%);
            min-height: 100vh;
        }

        .login-form {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            background: var(--primary);
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
        }

        .form-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(229, 62, 62, 0.1);
        }

        .toggle-forms {
            color: var(--primary);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .toggle-forms:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .alert-error {
            background-color: #FED7D7;
            border-left: 4px solid var(--primary);
        }

        .alert-success {
            background-color: #C6F6D5;
            border-left: 4px solid #38A169;
        }
    </style>
</head>

<body class="login-container">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8 login-form p-10">
            <div>
                <img class="mx-auto h-16 w-auto" src="resources\images\img1.png" alt="logo">
                <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                    CaterLink Management System
                </h2>
                <p class="mt-2 text-center text-sm text-gray-600" id="form-subtitle">
                    Sign in to access your catering management dashboard
                </p>
            </div>

            <!-- Login Form -->
            <form class="mt-8 space-y-6" method="POST" id="loginForm">
                <div class="rounded-md shadow-sm -space-y-px">
                    <div>
                        <label for="email" class="sr-only">Email address</label>
                        <input id="email" name="email" type="email" autocomplete="email" required
                            class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-red-500 focus:border-red-500 focus:z-10 sm:text-sm form-input"
                            placeholder="Email address">
                    </div>
                    <div>
                        <label for="password" class="sr-only">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                            class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-red-500 focus:border-red-500 focus:z-10 sm:text-sm form-input"
                            placeholder="Password">
                    </div>
                </div>

                <?php if ($login_error): ?>
                    <div class="alert-error px-4 py-3 rounded relative">
                        <span class="block sm:inline"><?php echo $login_error; ?></span>
                    </div>
                <?php endif; ?>

                <div>
                    <button type="submit" name="login"
                        class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white btn-primary">
                        Sign in
                    </button>
                </div>

                <div class="text-center">
                    <span class="toggle-forms text-sm" data-target="registerForm">
                        Don't have an account? Register now
                    </span>
                </div>
            </form>

            <!-- Register Form (Hidden by default) -->
            <form class="mt-8 space-y-6 hidden" id="registerForm" method="POST">
                <div class="rounded-md shadow-sm -space-y-px">
                    <div>
                        <label for="name" class="sr-only">Full Name</label>
                        <input id="name" name="name" type="text" autocomplete="name" required
                            class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-t-md focus:outline-none focus:ring-red-500 focus:border-red-500 focus:z-10 sm:text-sm form-input"
                            placeholder="Full Name">
                    </div>
                    <div>
                        <label for="reg_email" class="sr-only">Email address</label>
                        <input id="reg_email" name="email" type="email" autocomplete="email" required
                            class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-red-500 focus:border-red-500 focus:z-10 sm:text-sm form-input"
                            placeholder="Email address">
                    </div>
                    <div>
                        <label for="reg_password" class="sr-only">Password</label>
                        <input id="reg_password" name="password" type="password" autocomplete="new-password" required
                            class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 focus:outline-none focus:ring-red-500 focus:border-red-500 focus:z-10 sm:text-sm form-input"
                            placeholder="Password">
                    </div>
                    <div>
                        <label for="confirm_password" class="sr-only">Confirm Password</label>
                        <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password"
                            required
                            class="appearance-none rounded-none relative block w-full px-3 py-2 border border-gray-300 placeholder-gray-500 text-gray-900 rounded-b-md focus:outline-none focus:ring-red-500 focus:border-red-500 focus:z-10 sm:text-sm form-input"
                            placeholder="Confirm Password">
                    </div>
                </div>

                <?php if ($register_error): ?>
                    <div class="alert-error px-4 py-3 rounded relative">
                        <span class="block sm:inline"><?php echo $register_error; ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($register_success): ?>
                    <div class="alert-success px-4 py-3 rounded relative">
                        <span class="block sm:inline"><?php echo $register_success; ?></span>
                    </div>
                <?php endif; ?>

                <div>
                    <button type="submit" name="register"
                        class="group relative w-full flex justify-center py-2 px-4 border border-transparent text-sm font-medium rounded-md text-white btn-primary">
                        Register
                    </button>
                </div>

                <div class="text-center">
                    <span class="toggle-forms text-sm" data-target="loginForm">
                        Already have an account? Sign in
                    </span>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Toggle between login and register forms
        document.querySelectorAll('.toggle-forms').forEach(element => {
            element.addEventListener('click', function () {
                const targetForm = this.getAttribute('data-target');
                document.querySelectorAll('form').forEach(form => {
                    form.classList.add('hidden');
                });
                document.getElementById(targetForm).classList.remove('hidden');

                // Update subtitle
                if (targetForm === 'registerForm') {
                    document.getElementById('form-subtitle').textContent = 'Create a new account to get started';
                } else {
                    document.getElementById('form-subtitle').textContent = 'Sign in to access your catering management dashboard';
                }
            });
        });

        // Form validation
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function (e) {
                let valid = true;
                const inputs = this.querySelectorAll('input[required]');

                inputs.forEach(input => {
                    if (!input.value.trim()) {
                        valid = false;
                        input.classList.add('border-red-500');
                    } else {
                        input.classList.remove('border-red-500');
                    }
                });

                // Password confirmation check
                const password = this.querySelector('input[name="password"]');
                const confirmPassword = this.querySelector('input[name="confirm_password"]');

                if (password && confirmPassword && password.value !== confirmPassword.value) {
                    valid = false;
                    confirmPassword.classList.add('border-red-500');
                    alert('Passwords do not match');
                }

                if (!valid) {
                    e.preventDefault();
                }
            });
        });

        // Clear error styles when typing
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('input', function () {
                this.classList.remove('border-red-500');
            });
        });
    </script>
</body>

</html>
<?php
session_start();
include("includes/config.php");

if($_SERVER['REQUEST_METHOD'] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    if(!empty($email) && !empty($password)) {
        $query = "SELECT * FROM students WHERE email = '$email' LIMIT 1";
        $result = mysqli_query($con, $query);
        
        if($result) {
            if(mysqli_num_rows($result) > 0) {
                $user_data = mysqli_fetch_assoc($result);
                
                if($user_data['password'] == $password) {
                    $_SESSION['student_id'] = $user_data['student_id'];
                    $_SESSION['student_email'] = $user_data['email'];
                    $_SESSION['student_name'] = $user_data['full_name'];
                    
                    header("Location: dashboard.php");
                    exit();
                }
            }
        }
        echo "<script type ='text/javascript'> alert('wrong username or password')</script>";
    }
    else{
        echo "<script type ='text/javascript'> alert('wrong username or password')</script>";
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Library Pro</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Background Animation -->
    <div class="bg-animation">
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
    </div>

    <!-- Main Container -->
    <div class="container-fluid">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-lg-4 col-md-6 col-sm-8">
                <!-- Glassmorphism Card -->
                <div class="glass-card">
                    <!-- Header -->
                    <div class="text-center mb-4">
                        <div class="logo">
                            <i class="fas fa-book-open"></i>
                            <span>LIBRARY<span class="text-accent">PRO</span></span>
                        </div>
                        <h2 class="mt-3">Member Login</h2>
                        <p class="text-muted">Access your library dashboard</p>
                    </div>

                    <!-- Login Form -->
                    <form id="loginForm" method="POST">
                        <!-- Email Field -->
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <div class="input-container">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" 
                                       class="form-control" 
                                       id="email" 
                                       placeholder="Enter your email"
                                       name="email"
                                       required>
                            </div>
                        </div>

                        <!-- Password Field -->
                        <div class="form-group">
                            <label class="form-label">Password</label>
                            <div class="input-container">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" 
                                       class="form-control" 
                                       id="password" 
                                       placeholder="Enter your password"
                                       name="password"
                                       required>
                                <button type="button" class="password-toggle" id="togglePassword">
                                    <i class="fas fa-eye-slash"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Options -->
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remember">
                                <label class="form-check-label" for="remember">Remember me</label>
                            </div>
                            <a href="#" class="text-decoration-none forgot-link">Forgot password?</a>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-login w-100 py-3">
                            <span class="btn-text">Sign In</span>
                            <div class="spinner-border spinner-border-sm d-none" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </button>

                        <!-- Divider -->
                        <div class="divider my-4">
                            <span>or continue with</span>
                        </div>

                        <!-- Social Login -->
                        <div class="social-buttons">
                            <button type="button" class="social-btn">
                                <i class="fab fa-google"></i> Google
                            </button>
                            <button type="button" class="social-btn">
                                <i class="fab fa-microsoft"></i> Office 365
                            </button>
                        </div>

                        <!-- Footer -->
                        <div class="text-center mt-4">
                            <p class="mb-0">New to Library? 
                                <a href="#" class="signup-link">Request access</a>
                            </p>
                        </div>
                    </form>
                </div>

                <!-- System Info -->
                <div class="system-info mt-3 text-center">
                    <small class="text-muted">
                        <i class="fas fa-shield-alt me-1"></i> Secure SSL Connection
                        <span class="mx-2">•</span>
                        v2.4.1
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="js/script.js"></script>
</body>
</html>
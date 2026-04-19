<?php
session_start();
include("includes/config.php");

// Check if user is logged in
if (!isset($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$student_id = $_SESSION['student_id'];

// Get student details
$student_query = "SELECT * FROM students WHERE student_id = '$student_id'";
$student_result = mysqli_query($con, $student_query);
$student = mysqli_fetch_assoc($student_result);

// Get borrowed books for this student
$borrowed_query = "
    SELECT bb.*, b.title, b.author, b.isbn 
    FROM borrowed_books bb 
    JOIN books b ON bb.book_id = b.book_id 
    WHERE bb.student_id = '$student_id' 
    AND bb.status IN ('borrowed', 'overdue')
    ORDER BY bb.due_date ASC";
$borrowed_result = mysqli_query($con, $borrowed_query);

// Get borrowing history
$history_query = "
    SELECT bb.*, b.title, b.author 
    FROM borrowed_books bb 
    JOIN books b ON bb.book_id = b.book_id 
    WHERE bb.student_id = '$student_id' 
    AND bb.status = 'returned'
    ORDER BY bb.return_date DESC 
    LIMIT 10";
$history_result = mysqli_query($con, $history_query);

// Get reservations
$reservations_query = "
    SELECT r.*, b.title, b.author 
    FROM reservations r 
    JOIN books b ON r.book_id = b.book_id 
    WHERE r.student_id = '$student_id' 
    AND r.status IN ('pending', 'active')
    ORDER BY r.reservation_date DESC";
$reservations_result = mysqli_query($con, $reservations_query);

// Get fines
$fines_query = "
    SELECT f.*, b.title 
    FROM fines f 
    JOIN borrowed_books bb ON f.borrow_id = bb.borrow_id 
    JOIN books b ON bb.book_id = b.book_id 
    WHERE f.student_id = '$student_id' 
    AND f.status = 'pending' 
    ORDER BY f.created_at DESC";
$fines_result = mysqli_query($con, $fines_query);

// Get notifications
$notifications_query = "
    SELECT * FROM notifications 
    WHERE student_id = '$student_id' 
    AND is_read = FALSE 
    ORDER BY created_at DESC 
    LIMIT 5";
$notifications_result = mysqli_query($con, $notifications_query);
$unread_notifications = mysqli_num_rows($notifications_result);

// Get available books for borrowing
$available_books_query = "
    SELECT b.*, 
           (SELECT COUNT(*) FROM reservations r WHERE r.book_id = b.book_id AND r.status = 'pending') as pending_reservations
    FROM books b 
    WHERE b.available_copies > 0 
    ORDER BY b.title ASC 
    LIMIT 10";
$available_books_result = mysqli_query($con, $available_books_query);

// Calculate days until due
function getDaysUntilDue($due_date) {
    $today = new DateTime();
    $due = new DateTime($due_date);
    $interval = $today->diff($due);
    return $interval->days * ($interval->invert ? -1 : 1);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | <?php echo $student['full_name']; ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Dashboard CSS -->
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
        <div class="container-fluid">
            <!-- Logo -->
            <a class="navbar-brand" href="dashboard.php">
                <div class="logo">
                    <i class="fas fa-book-open text-primary"></i>
                    <span>LIBRARY<span class="text-accent">PRO</span></span>
                </div>
            </a>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Navigation Items -->
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <!-- Notifications -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative" href="#" id="notificationDropdown" 
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-bell fa-lg"></i>
                            <?php if ($unread_notifications > 0): ?>
                                <span class="badge bg-danger notification-badge"><?php echo $unread_notifications; ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end notification-dropdown" 
                             aria-labelledby="notificationDropdown">
                            <h6 class="dropdown-header">Notifications</h6>
                            <?php if (mysqli_num_rows($notifications_result) > 0): ?>
                                <?php while ($notification = mysqli_fetch_assoc($notifications_result)): ?>
                                    <a class="dropdown-item notification-item" href="#">
                                        <div class="notification-content">
                                            <div class="notification-icon">
                                                <i class="fas fa-<?php echo $notification['type'] == 'due_reminder' ? 'clock' : 
                                                                   ($notification['type'] == 'overdue' ? 'exclamation-triangle' : 
                                                                   ($notification['type'] == 'reservation_ready' ? 'check-circle' : 'money-bill')); ?>"></i>
                                            </div>
                                            <div>
                                                <p class="mb-0"><?php echo $notification['message']; ?></p>
                                                <small class="text-muted"><?php echo date('M d, h:i A', strtotime($notification['created_at'])); ?></small>
                                            </div>
                                        </div>
                                    </a>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-center text-muted py-2">No new notifications</p>
                            <?php endif; ?>
                        </div>
                    </li>

                    <!-- User Profile -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" 
                           id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="avatar">
                                <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                            </div>
                            <div class="user-info ms-2 d-none d-md-block">
                                <div class="user-name"><?php echo $student['full_name']; ?></div>
                                <div class="user-role">Student</div>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <div class="dropdown-header">
                                <div class="avatar avatar-lg">
                                    <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                                </div>
                                <div class="mt-2">
                                    <strong><?php echo $student['full_name']; ?></strong>
                                    <div class="text-muted"><?php echo $student['email']; ?></div>
                                </div>
                            </div>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="#">
                                <i class="fas fa-user me-2"></i>Profile
                            </a>
                            <a class="dropdown-item" href="#">
                                <i class="fas fa-cog me-2"></i>Settings
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item text-danger" href="includes/logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container-fluid mt-5 pt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2 col-md-3 sidebar">
                <div class="sidebar-sticky">
                    <ul class="nav flex-column">
                        <li class="nav-item active">
                            <a class="nav-link" href="#">
                                <i class="fas fa-home me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#current-borrowings">
                                <i class="fas fa-book me-2"></i>My Books
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#reservations">
                                <i class="fas fa-bookmark me-2"></i>Reservations
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#borrow-history">
                                <i class="fas fa-history me-2"></i>History
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#fines">
                                <i class="fas fa-money-bill me-2"></i>Fines
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#available-books">
                                <i class="fas fa-search me-2"></i>Browse Books
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content Area -->
            <div class="col-lg-10 col-md-9 main-content">
                <!-- Welcome Card -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="welcome-card">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h1>Welcome back, <?php echo $student['full_name']; ?>!</h1>
                                    <p class="text-muted">Here's your library activity at a glance</p>
                                    <div class="row mt-3">
                                        <div class="col-auto">
                                            <div class="stat-card">
                                                <div class="stat-icon bg-primary">
                                                    <i class="fas fa-book"></i>
                                                </div>
                                                <div class="stat-content">
                                                    <h3><?php echo $student['currently_borrowed']; ?>/<?php echo $student['max_books_allowed']; ?></h3>
                                                    <p>Books Borrowed</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <div class="stat-card">
                                                <div class="stat-icon bg-warning">
                                                    <i class="fas fa-clock"></i>
                                                </div>
                                                <div class="stat-content">
                                                    <h3><?php echo mysqli_num_rows($reservations_result); ?></h3>
                                                    <p>Active Reservations</p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <?php 
                                            $total_fines = 0;
                                            while ($fine = mysqli_fetch_assoc($fines_result)) {
                                                $total_fines += $fine['amount'];
                                            }
                                            mysqli_data_seek($fines_result, 0); // Reset pointer
                                            ?>
                                            <div class="stat-card">
                                                <div class="stat-icon bg-danger">
                                                    <i class="fas fa-money-bill"></i>
                                                </div>
                                                <div class="stat-content">
                                                    <h3>₹<?php echo number_format($total_fines, 2); ?></h3>
                                                    <p>Pending Fines</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 text-center">
                                    <div class="avatar avatar-xxl">
                                        <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                                    </div>
                                    <h5 class="mt-3"><?php echo $student['full_name']; ?></h5>
                                    <p class="text-muted">
                                        <?php echo $student['department']; ?> • Year <?php echo $student['year']; ?>
                                    </p>
                                    <span class="badge bg-success">Active Account</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Borrowings -->
                <div class="row mb-4" id="current-borrowings">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3><i class="fas fa-book me-2"></i>Currently Borrowed Books</h3>
                            </div>
                            <div class="card-body">
                                <?php if (mysqli_num_rows($borrowed_result) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Book Title</th>
                                                    <th>Author</th>
                                                    <th>Borrow Date</th>
                                                    <th>Due Date</th>
                                                    <th>Days Remaining</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($book = mysqli_fetch_assoc($borrowed_result)): 
                                                    $days_remaining = getDaysUntilDue($book['due_date']);
                                                ?>
                                                    <tr>
                                                        <td>
                                                            <strong><?php echo $book['title']; ?></strong><br>
                                                            <small class="text-muted">ISBN: <?php echo $book['isbn']; ?></small>
                                                        </td>
                                                        <td><?php echo $book['author']; ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($book['borrow_date'])); ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($book['due_date'])); ?></td>
                                                        <td>
                                                            <?php if ($days_remaining >= 0): ?>
                                                                <span class="badge bg-success"><?php echo $days_remaining; ?> days</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-danger">Overdue by <?php echo abs($days_remaining); ?> days</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($book['status'] == 'borrowed'): ?>
                                                                <span class="badge bg-info">Borrowed</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-danger">Overdue</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($book['status'] == 'borrowed'): ?>
                                                                <button class="btn btn-sm btn-primary return-btn" 
                                                                        data-borrow-id="<?php echo $book['borrow_id']; ?>"
                                                                        data-book-title="<?php echo htmlspecialchars($book['title']); ?>">
                                                                    Return
                                                                </button>
                                                            <?php else: ?>
                                                                <button class="btn btn-sm btn-danger pay-fine-btn"
                                                                        data-borrow-id="<?php echo $book['borrow_id']; ?>">
                                                                    Pay Fine
                                                                </button>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                        <h5>No books currently borrowed</h5>
                                        <p class="text-muted">Browse books below to start borrowing</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Reservations -->
                <div class="row mb-4" id="reservations">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3><i class="fas fa-bookmark me-2"></i>My Reservations</h3>
                            </div>
                            <div class="card-body">
                                <?php if (mysqli_num_rows($reservations_result) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Book Title</th>
                                                    <th>Author</th>
                                                    <th>Reservation Date</th>
                                                    <th>Status</th>
                                                    <th>Expiry</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($reservation = mysqli_fetch_assoc($reservations_result)): ?>
                                                    <tr>
                                                        <td><?php echo $reservation['title']; ?></td>
                                                        <td><?php echo $reservation['author']; ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($reservation['reservation_date'])); ?></td>
                                                        <td>
                                                            <?php if ($reservation['status'] == 'pending'): ?>
                                                                <span class="badge bg-warning">Pending</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-success">Ready for Pickup</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($reservation['expiry_date']): ?>
                                                                <?php echo date('M d, Y', strtotime($reservation['expiry_date'])); ?>
                                                            <?php else: ?>
                                                                <span class="text-muted">-</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($reservation['status'] == 'active'): ?>
                                                                <button class="btn btn-sm btn-success borrow-btn" 
                                                                        data-book-id="<?php echo $reservation['book_id']; ?>">
                                                                    Borrow Now
                                                                </button>
                                                            <?php endif; ?>
                                                            <button class="btn btn-sm btn-outline-danger cancel-reservation-btn"
                                                                    data-reservation-id="<?php echo $reservation['reservation_id']; ?>">
                                                                Cancel
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-bookmark fa-3x text-muted mb-3"></i>
                                        <h5>No active reservations</h5>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Available Books -->
                <div class="row mb-4" id="available-books">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3><i class="fas fa-search me-2"></i>Available Books for Borrowing</h3>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php if (mysqli_num_rows($available_books_result) > 0): ?>
                                        <?php while ($book = mysqli_fetch_assoc($available_books_result)): ?>
                                            <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                                                <div class="book-card">
                                                    <div class="book-cover">
                                                        <i class="fas fa-book fa-3x"></i>
                                                    </div>
                                                    <div class="book-info">
                                                        <h6><?php echo $book['title']; ?></h6>
                                                        <p class="text-muted"><?php echo $book['author']; ?></p>
                                                        <div class="book-meta">
                                                            <span class="badge bg-light text-dark">
                                                                <i class="fas fa-copy"></i> <?php echo $book['available_copies']; ?> available
                                                            </span>
                                                            <?php if ($book['pending_reservations'] > 0): ?>
                                                                <span class="badge bg-warning">
                                                                    <i class="fas fa-users"></i> <?php echo $book['pending_reservations']; ?> waiting
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <button class="btn btn-primary btn-sm mt-2 w-100 borrow-book-btn" 
                                                                data-book-id="<?php echo $book['book_id']; ?>"
                                                                data-book-title="<?php echo htmlspecialchars($book['title']); ?>"
                                                                <?php echo ($student['currently_borrowed'] >= 3) ? 'disabled' : ''; ?>>
                                                            <?php echo ($student['currently_borrowed'] >= 3) ? 'Limit Reached' : 'Borrow Book'; ?>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <div class="text-center py-5">
                                            <i class="fas fa-book fa-3x text-muted mb-3"></i>
                                            <h5>No books available at the moment</h5>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent History -->
                <div class="row" id="borrow-history">
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h3><i class="fas fa-history me-2"></i>Recent History</h3>
                            </div>
                            <div class="card-body">
                                <?php if (mysqli_num_rows($history_result) > 0): ?>
                                    <div class="timeline">
                                        <?php while ($history = mysqli_fetch_assoc($history_result)): ?>
                                            <div class="timeline-item">
                                                <div class="timeline-marker"></div>
                                                <div class="timeline-content">
                                                    <h6><?php echo $history['title']; ?></h6>
                                                    <p class="text-muted mb-1">Borrowed: <?php echo date('M d, Y', strtotime($history['borrow_date'])); ?></p>
                                                    <p class="text-muted mb-0">Returned: <?php echo date('M d, Y', strtotime($history['return_date'])); ?></p>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-history fa-3x text-muted mb-3"></i>
                                        <h5>No borrowing history</h5>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Fines -->
                    <div class="col-md-6 mb-4" id="fines">
                        <div class="card h-100">
                            <div class="card-header">
                                <h3><i class="fas fa-money-bill me-2"></i>Pending Fines</h3>
                            </div>
                            <div class="card-body">
                                <?php if (mysqli_num_rows($fines_result) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Book</th>
                                                    <th>Reason</th>
                                                    <th>Amount</th>
                                                    <th>Date</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($fine = mysqli_fetch_assoc($fines_result)): ?>
                                                    <tr>
                                                        <td><?php echo $fine['title']; ?></td>
                                                        <td><?php echo $fine['reason']; ?></td>
                                                        <td class="text-danger fw-bold">₹<?php echo number_format($fine['amount'], 2); ?></td>
                                                        <td><?php echo date('M d, Y', strtotime($fine['created_at'])); ?></td>
                                                        <td>
                                                            <button class="btn btn-sm btn-success pay-fine-btn"
                                                                    data-fine-id="<?php echo $fine['fine_id']; ?>">
                                                                Pay Now
                                                            </button>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                        <div class="text-end mt-3">
                                            <h5>Total Due: ₹<?php echo number_format($total_fines, 2); ?></h5>
                                            <button class="btn btn-danger" id="pay-all-fines">Pay All Fines</button>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-money-bill fa-3x text-muted mb-3"></i>
                                        <h5>No pending fines</h5>
                                        <p class="text-muted">Keep up the good work!</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer mt-auto py-3 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <span class="text-muted">Library Management System v2.0</span>
                </div>
                <div class="col-md-6 text-end">
                    <span class="text-muted">© 2024 University Library. All rights reserved.</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom JS -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Return Book
            document.querySelectorAll('.return-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const borrowId = this.dataset.borrowId;
                    const bookTitle = this.dataset.bookTitle;
                    
                    Swal.fire({
                        title: 'Return Book',
                        text: `Are you sure you want to return "${bookTitle}"?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, return it',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('includes/return_book.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({ borrow_id: borrowId })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Success!', data.message, 'success').then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire('Error!', data.message, 'error');
                                }
                            });
                        }
                    });
                });
            });

            // Borrow Book
            document.querySelectorAll('.borrow-book-btn, .borrow-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const bookId = this.dataset.bookId;
                    const bookTitle = this.dataset.bookTitle || 'this book';
                    
                    Swal.fire({
                        title: 'Borrow Book',
                        text: `Borrow "${bookTitle}" for 14 days?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, borrow it',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('includes/borrow_book.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({ 
                                    student_id: '<?php echo $student_id; ?>',
                                    book_id: bookId 
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Success!', data.message, 'success').then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire('Error!', data.message, 'error');
                                }
                            });
                        }
                    });
                });
            });

            // Pay Fine
            document.querySelectorAll('.pay-fine-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const fineId = this.dataset.fineId || this.dataset.borrowId;
                    
                    Swal.fire({
                        title: 'Pay Fine',
                        text: 'Are you sure you want to pay this fine?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, pay now',
                        cancelButtonText: 'Cancel'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            fetch('pay_fine.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({ fine_id: fineId })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire('Success!', data.message, 'success').then(() => {
                                        location.reload();
                                    });
                                } else {
                                    Swal.fire('Error!', data.message, 'error');
                                }
                            });
                        }
                    });
                });
            });

            // Pay All Fines
            document.getElementById('pay-all-fines')?.addEventListener('click', function() {
                Swal.fire({
                    title: 'Pay All Fines',
                    text: 'Are you sure you want to pay all pending fines?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, pay all',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        fetch('pay_all_fines.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({ student_id: '<?php echo $student_id; ?>' })
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Success!', data.message, 'success').then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire('Error!', data.message, 'error');
                            }
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>
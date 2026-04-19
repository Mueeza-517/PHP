<?php
session_start();
include("includes/config.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $student_id = mysqli_real_escape_string($con, $data['student_id']);
    $book_id = mysqli_real_escape_string($con, $data['book_id']);
    
    $query = "CALL borrow_book('$student_id', $book_id, 14)";
    
    if (mysqli_query($con, $query)) {
        echo json_encode(['success' => true, 'message' => 'Book borrowed successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($con)]);
    }
}
?>
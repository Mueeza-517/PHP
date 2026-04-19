<?php
session_start();
include("includes/config.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $borrow_id = mysqli_real_escape_string($con, $data['borrow_id']);
    
    $query = "CALL return_book($borrow_id)";
    
    if (mysqli_query($con, $query)) {
        echo json_encode(['success' => true, 'message' => 'Book returned successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($con)]);
    }
}
?>
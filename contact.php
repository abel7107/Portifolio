<?php
// contact.php

// Set headers to allow cross-origin requests (if necessary) and return JSON
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");
header('Content-Type: application/json');

// Include database connection
require_once 'db_connect.php';

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit();
}

// Get JSON data from POST body
$data = json_decode(file_get_contents("php://input"));

if (!isset($data->name) || !isset($data->email) || !isset($data->message)) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
    exit();
}

// Sanitize inputs
$name = htmlspecialchars(strip_tags(trim($data->name)));
$email = filter_var(trim($data->email), FILTER_SANITIZE_EMAIL);
$message = htmlspecialchars(strip_tags(trim($data->message)));

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'Invalid email format.']);
    exit();
}

// Basic length validation
if (strlen($name) < 2 || strlen($message) < 5) {
     http_response_code(400); // Bad Request
     echo json_encode(['status' => 'error', 'message' => 'Name or message too short.']);
     exit();
}

// Ensure the database connection ($conn) is available
if (!isset($conn)) {
     http_response_code(500); // Internal Server Error
     echo json_encode(['status' => 'error', 'message' => 'Database connection error.']);
     exit();
}

try {
    // Prepare SQL statement
    $stmt = $conn->prepare("INSERT INTO messages (name, email, message) VALUES (:name, :email, :message)");
    
    // Bind parameters
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':message', $message);
    
    // Execute query
    if ($stmt->execute()) {
        http_response_code(201); // Created
        echo json_encode([
            'status' => 'success', 
            'message' => 'Thank you for your message. I will get back to you soon!'
        ]);
    } else {
        http_response_code(500); // Internal Server Error
        echo json_encode(['status' => 'error', 'message' => 'Failed to send message. Please try again.']);
    }
} catch(PDOException $e) {
    http_response_code(500); // Internal Server Error
    // In production, you might not want to expose the exact SQL error
    echo json_encode([
        'status' => 'error', 
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>

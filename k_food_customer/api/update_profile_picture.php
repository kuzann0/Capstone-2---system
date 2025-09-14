<?php
require_once '../config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

try {
    if (!isset($_FILES['profile_picture'])) {
        echo json_encode(['success' => false, 'message' => 'No file uploaded']);
        exit();
    }
    
    $uploadDir = '../uploads/profile/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $result = handleFileUpload($_FILES['profile_picture'], $uploadDir);
    
    if ($result['success']) {
        // Update database with new filename
        $stmt = $conn->prepare("UPDATE users SET profile_picture = ? WHERE user_id = ?");
        $stmt->bind_param("si", $result['filename'], $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            // Delete old profile picture if it exists and is not the default
            $stmt = $conn->prepare("SELECT profile_picture FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $oldPicture = $stmt->get_result()->fetch_assoc()['profile_picture'];
            
            if ($oldPicture !== 'default.jpg' && file_exists($uploadDir . $oldPicture)) {
                unlink($uploadDir . $oldPicture);
            }
            
            echo json_encode(['success' => true, 'filename' => $result['filename']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating database']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => $result['message']]);
    }
    
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred']);
}
?>

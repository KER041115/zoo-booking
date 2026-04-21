<?php
/**
 * File upload configuration for receipt uploads
 */

// Define upload directory path
define('UPLOAD_DIR', __DIR__ . '/../uploads/receipts/');

// Maximum file size 2MB
define('MAX_FILE_SIZE', 2 * 1024 * 1024);

// Allowed file types
$ALLOWED_TYPES = array('image/jpeg', 'image/png', 'image/jpg', 'application/pdf');
$ALLOWED_EXTENSIONS = array('jpg', 'jpeg', 'png', 'pdf');

// Create upload directory if not exists
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

/**
 * Upload receipt file
 */
function uploadReceipt($file, $booking_id) {
    global $ALLOWED_TYPES, $ALLOWED_EXTENSIONS;
    
    // Check if file exists
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array('success' => false, 'message' => 'No file uploaded');
    }
    
    // Check upload error
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors = array(
            UPLOAD_ERR_INI_SIZE => 'File too large (server limit)',
            UPLOAD_ERR_FORM_SIZE => 'File too large (form limit)',
            UPLOAD_ERR_PARTIAL => 'File only partially uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
        );
        $error_msg = isset($errors[$file['error']]) ? $errors[$file['error']] : 'Unknown upload error';
        return array('success' => false, 'message' => $error_msg);
    }
    
    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        return array('success' => false, 'message' => 'File too large. Max 2MB.');
    }
    
    // Check file type using finfo
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime_type, $ALLOWED_TYPES)) {
        return array('success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, PDF');
    }
    
    // Check file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $ALLOWED_EXTENSIONS)) {
        return array('success' => false, 'message' => 'Invalid file extension. Allowed: jpg, jpeg, png, pdf');
    }
    
    // Generate safe filename
    $filename = 'receipt_' . $booking_id . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filepath = UPLOAD_DIR . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return array('success' => true, 'filename' => $filename, 'message' => 'Upload successful');
    }
    
    return array('success' => false, 'message' => 'Failed to save file');
}

/**
 * Delete receipt file
 */
function deleteReceipt($filename) {
    if (empty($filename)) return false;
    $filepath = UPLOAD_DIR . $filename;
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * Get receipt file path for display
 */
function getReceiptPath($filename) {
    if (empty($filename)) return '';
    return 'uploads/receipts/' . $filename;
}
?>
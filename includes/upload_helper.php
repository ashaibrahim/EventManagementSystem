<?php
/**
 * Poster upload helper (CR-03)
 * Checks the file on the server (not only in the browser) and saves it
 * with a random name, so a script file cannot be uploaded and run.
 */

/**
 * Validate and save an uploaded poster.
 * Returns the saved file name, or null and sets $error.
 */
function savePoster($file, &$error)
{
    $allowed = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
    ];
    $maxBytes = 2 * 1024 * 1024; // 2 MB

    if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = "Poster upload failed.";
        return null;
    }

    if ($file['size'] > $maxBytes) {
        $error = "Poster is too large. The maximum size is 2 MB.";
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        $error = "Poster must be a JPG, PNG, GIF or WEBP image.";
        return null;
    }

    // Check the real content, not just the file name
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || $info['mime'] !== $allowed[$ext]) {
        $error = "The uploaded file is not a valid image.";
        return null;
    }

    $newName = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/' . $newName)) {
        $error = "Failed to save poster.";
        return null;
    }

    return $newName;
}

<?php
/**
 * Media File Upload Handler
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../helpers/response.php';

class MediaUploader {
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    private const MAX_FILE_SIZE = 25 * 1024 * 1024; // 25 MB max

    /**
     * Handles upload of an image file
     * @param array $file $_FILES item
     * @param string $subfolder 'portfolio' | 'store' | 'blog' | 'general'
     * @return array ['success' => bool, 'path' => string, 'error' => string]
     */
    public static function upload(array $file, string $subfolder = 'general'): array {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['success' => false, 'error' => 'Invalid file parameter.'];
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_NO_FILE:
                return ['success' => false, 'error' => 'No file was uploaded.'];
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return ['success' => false, 'error' => 'File size exceeds server upload limit.'];
            default:
                return ['success' => false, 'error' => 'Unknown upload error occurred.'];
        }

        if ($file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'error' => 'File is too large. Maximum allowed size is 25MB.'];
        }

        // Validate MIME type safely using finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!array_key_exists($mime, self::ALLOWED_MIMES)) {
            return ['success' => false, 'error' => 'Invalid file format. Only JPG, PNG, and WebP images are allowed.'];
        }

        $ext = self::ALLOWED_MIMES[$mime];
        
        // Clean subfolder name
        $safeSubfolder = preg_replace('/[^a-z0-9_-]/i', '', $subfolder) ?: 'general';

        // Root uploads folder
        $baseDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeSubfolder;
        if (!is_dir($baseDir)) {
            if (!mkdir($baseDir, 0755, true)) {
                return ['success' => false, 'error' => 'Failed to create upload destination directory.'];
            }
        }

        // Generate clean unique filename
        $originalBase = pathinfo($file['name'], PATHINFO_FILENAME);
        $slug = slugify($originalBase);
        $uniqueName = sprintf('%s_%s.%s', $slug, bin2hex(random_bytes(4)), $ext);
        $destPath = $baseDir . DIRECTORY_SEPARATOR . $uniqueName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return ['success' => false, 'error' => 'Failed to move uploaded file to target location.'];
        }

        // Relative path for database and public web usage
        $webPath = 'uploads/' . $safeSubfolder . '/' . $uniqueName;

        return [
            'success'   => true,
            'path'      => $webPath,
            'mime'      => $mime,
            'file_name' => $uniqueName,
            'size'      => $file['size']
        ];
    }
}


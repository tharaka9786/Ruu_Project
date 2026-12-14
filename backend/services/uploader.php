<?php
/**
 * Media File Upload Handler (Hardened for Shared Hosting)
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../helpers/response.php';

class MediaUploader {
    private const ALLOWED_MIMES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png'  => ['png'],
        'image/webp' => ['webp']
    ];

    private const ALLOWED_SUBFOLDERS = ['portfolio', 'store', 'blog', 'general'];

    // 8 MB limit: safely below InfinityFree's 10 MB file cap and compatible with shared PHP upload limits
    private const MAX_FILE_SIZE = 8 * 1024 * 1024;

    /**
     * Handles upload of an image file securely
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

        if (!is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'error' => 'Invalid upload source.'];
        }

        if ($file['size'] <= 0 || $file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'error' => 'File must be between 1 byte and 8MB for web hosting compatibility.'];
        }

        // Strict subfolder allowlist to prevent path traversal
        $safeSubfolder = in_array($subfolder, self::ALLOWED_SUBFOLDERS, true) ? $subfolder : 'general';

        // Validate original extension allowlist first
        $originalName = basename((string) ($file['name'] ?? ''));
        $originalExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($originalExt, $allowedExtensions, true)) {
            return ['success' => false, 'error' => 'Invalid file extension. Only JPG, JPEG, PNG, and WebP images are allowed.'];
        }

        // Validate MIME type safely using finfo
        if (!class_exists('finfo')) {
            return ['success' => false, 'error' => 'Server file verification extension is unavailable.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!array_key_exists($mime, self::ALLOWED_MIMES)) {
            return ['success' => false, 'error' => 'Invalid file content. Only valid JPG, PNG, and WebP images are allowed.'];
        }

        // Ensure extension matches detected MIME type
        if (!in_array($originalExt, self::ALLOWED_MIMES[$mime], true)) {
            return ['success' => false, 'error' => 'File extension does not match image format.'];
        }

        // Verify actual image dimensions (blocks disguised executables/scripts)
        $imageInfo = @getimagesize($file['tmp_name']);
        if ($imageInfo === false || empty($imageInfo[0]) || empty($imageInfo[1])) {
            return ['success' => false, 'error' => 'Uploaded file is not a valid image.'];
        }

        $ext = self::ALLOWED_MIMES[$mime][0];

        // Root uploads folder
        $baseDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $safeSubfolder;
        if (!is_dir($baseDir)) {
            if (!mkdir($baseDir, 0755, true)) {
                return ['success' => false, 'error' => 'Failed to create upload destination directory.'];
            }
        }

        // Ensure uploads/.htaccess exists even on fresh deploys
        $uploadsHtaccess = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . '.htaccess';
        if (!file_exists($uploadsHtaccess)) {
            @file_put_contents(
                $uploadsHtaccess,
                "# Disable script execution in uploads\n<FilesMatch \"\\.(php|php[0-9]?|phtml|phar|pl|py|jsp|asp|aspx|sh|cgi|exe)$\">\n    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n</FilesMatch>\n"
            );
        }

        // Generate clean unique filename
        $originalBase = pathinfo($originalName, PATHINFO_FILENAME);
        $slug = slugify($originalBase);
        $uniqueName = sprintf('%s_%s.%s', $slug, bin2hex(random_bytes(4)), $ext);
        $destPath = $baseDir . DIRECTORY_SEPARATOR . $uniqueName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            return ['success' => false, 'error' => 'Failed to move uploaded file to target location.'];
        }

        @chmod($destPath, 0644);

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

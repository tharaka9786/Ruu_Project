<?php
/**
 * Lightweight File-Based Rate Limiter (Shared Hosting Compatible — No Redis Required)
 * Includes automatic probabilistic cleanup of expired rate-limit files to bound inode usage.
 * Ruu Arts Backend
 */

/**
 * Returns client IP address safely
 */
function getClientIp(): string {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP)) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Hashes an identifier for safe rate-limit storage filenames
 */
function rateLimitKeyHash(string $bucket, string $identifier): string {
    return hash('sha256', $bucket . '|' . $identifier);
}

/**
 * Returns rate-limit storage directory and ensures it is protected and writable
 */
function getRateLimitDir(): string {
    $storageRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage';
    $dir = $storageRoot . DIRECTORY_SEPARATOR . 'ratelimit';

    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $htaccess = $storageRoot . DIRECTORY_SEPARATOR . '.htaccess';
    if (!file_exists($htaccess) && is_dir($storageRoot) && is_writable($storageRoot)) {
        @file_put_contents(
            $htaccess,
            "Require all denied\n<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n"
        );
        @chmod($htaccess, 0644);
    }

    return $dir;
}

/**
 * Probabilistic cleanup of expired rate-limit files to prevent unbounded inode accumulation
 */
function pruneExpiredRateLimits(string $dir, int $maxAgeSeconds = 3600): void {
    if (!is_dir($dir) || !is_writable($dir)) {
        return;
    }

    $now = time();
    $checked = 0;
    $handle = @opendir($dir);
    if (!$handle) {
        return;
    }

    while (($entry = readdir($handle)) !== false && $checked < 100) {
        if ($entry === '.' || $entry === '..' || substr($entry, -5) !== '.json') {
            continue;
        }
        $checked++;
        $filePath = $dir . DIRECTORY_SEPARATOR . $entry;
        $mtime = @filemtime($filePath);
        if ($mtime !== false && ($now - $mtime) > $maxAgeSeconds) {
            @unlink($filePath);
        }
    }
    closedir($handle);
}

/**
 * Checks whether an action is currently rate-limited without incrementing
 */
function isRateLimited(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): bool {
    $dir = getRateLimitDir();
    $file = $dir . DIRECTORY_SEPARATOR . rateLimitKeyHash($bucket, $identifier) . '.json';
    if (!is_file($file)) {
        return false;
    }

    $raw = @file_get_contents($file);
    $data = $raw ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return false;
    }

    $cutoff = time() - $windowSeconds;
    $attempts = array_values(array_filter($data['attempts'] ?? [], static fn($ts) => is_int($ts) && $ts >= $cutoff));
    return count($attempts) >= $maxAttempts;
}

/**
 * Records an attempt and returns true if allowed, false if rate limit exceeded
 */
function consumeRateLimit(string $bucket, string $identifier, int $maxAttempts, int $windowSeconds): bool {
    $dir = getRateLimitDir();
    if (!is_dir($dir) || !is_writable($dir)) {
        // Fail open cleanly rather than throwing PHP warnings if shared filesystem is temporarily read-only
        return true;
    }

    // Periodic inode cleanup (~4% of requests)
    if (mt_rand(1, 25) === 1) {
        pruneExpiredRateLimits($dir, max(3600, $windowSeconds));
    }

    $file = $dir . DIRECTORY_SEPARATOR . rateLimitKeyHash($bucket, $identifier) . '.json';
    $now = time();
    $cutoff = $now - $windowSeconds;
    $attempts = [];

    $fp = @fopen($file, 'c+');
    if ($fp) {
        if (@flock($fp, LOCK_EX)) {
            $contents = stream_get_contents($fp);
            $decoded = $contents ? json_decode($contents, true) : null;
            if (is_array($decoded['attempts'] ?? null)) {
                foreach ($decoded['attempts'] as $ts) {
                    if (is_int($ts) && $ts >= $cutoff) {
                        $attempts[] = $ts;
                    }
                }
            }

            if (count($attempts) >= $maxAttempts) {
                @flock($fp, LOCK_UN);
                @fclose($fp);
                return false;
            }

            $attempts[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode(['attempts' => $attempts]));
            fflush($fp);
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        @chmod($file, 0640);
    }

    return true;
}

/**
 * Clears rate limit counter (e.g. after successful login)
 */
function clearRateLimit(string $bucket, string $identifier): void {
    $dir = getRateLimitDir();
    $file = $dir . DIRECTORY_SEPARATOR . rateLimitKeyHash($bucket, $identifier) . '.json';
    if (is_file($file)) {
        @unlink($file);
    }
}

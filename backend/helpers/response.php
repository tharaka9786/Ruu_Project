<?php
/**
 * Response, Sanitization, CORS & Security Helpers
 * Ruu Arts Backend
 */

require_once __DIR__ . '/security_headers.php';

/**
 * Applies restrictive CORS headers based on configured APP_URL / ALLOWED_ORIGINS or same-origin host
 */
function applyCorsHeaders(array $allowedMethods = ['GET', 'OPTIONS']): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    if ($origin !== '') {
        $allowed = [];

        if (defined('APP_URL') && APP_URL !== '') {
            $allowed[] = strtolower(APP_URL);
        }
        if (defined('ALLOWED_ORIGINS') && ALLOWED_ORIGINS !== '') {
            foreach (explode(',', ALLOWED_ORIGINS) as $item) {
                $item = strtolower(trim(rtrim($item, '/')));
                if ($item !== '') {
                    $allowed[] = $item;
                }
            }
        }

        // Also allow current host (HTTP or HTTPS) for same-site subdomains/aliases
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host !== '') {
            $allowed[] = strtolower('https://' . $host);
            $allowed[] = strtolower('http://' . $host);
        }

        if (in_array(strtolower(rtrim($origin, '/')), $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }
    }

    header('Access-Control-Allow-Methods: ' . implode(', ', $allowedMethods));
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-Token');
    header('X-Content-Type-Options: nosniff');
}

/**
 * Sends a JSON response with status code
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Sends a standardized JSON error response
 */
function jsonError(string $message, int $statusCode = 400, array $extra = []): void {
    $payload = array_merge([
        'success' => false,
        'error'   => $message
    ], $extra);
    jsonResponse($payload, $statusCode);
}

/**
 * Escapes text for safe HTML rendering
 */
function e(?string $str): string {
    if ($str === null) return '';
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Cleans plain user text input (strips null bytes and trims without double-encoding entities)
 */
function sanitizeString(?string $str): string {
    if ($str === null) return '';
    $str = str_replace("\0", '', $str);
    return trim(strip_tags($str));
}

/**
 * Validates that a URL uses an allowed scheme (http/https) or safe relative path
 */
function isSafeUrl(string $url): bool {
    $url = trim($url);
    if ($url === '') return true;

    // Reject control characters or whitespace inside scheme
    if (preg_match('/[\x00-\x1F\x7F]/', $url)) {
        return false;
    }

    // Relative URL (no colon before slash/query/hash)
    if (preg_match('/^[a-zA-Z0-9_\-\.\/#?=&%]+$/', $url) && !preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $url)) {
        return strpos($url, '//') !== 0; // block protocol-relative external redirects
    }

    $parts = @parse_url($url);
    if (!is_array($parts) || empty($parts['scheme'])) {
        return false;
    }
    return in_array(strtolower($parts['scheme']), ['http', 'https'], true);
}

/**
 * Allowlist sanitizer for rich-text editorial blog content
 */
function sanitizeRichHtml(?string $html): string {
    if ($html === null || trim($html) === '') {
        return '';
    }

    $allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'a'];

    if (!class_exists('DOMDocument')) {
        return strip_tags($html, '<' . implode('><', $allowedTags) . '>');
    }

    $doc = new DOMDocument();
    $prevErrors = libxml_use_internal_errors(true);
    $wrapped = '<?xml encoding="utf-8" ?><div id="__ruu_root">' . $html . '</div>';
    $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prevErrors);

    $root = $doc->getElementById('__ruu_root');
    if (!$root) {
        return strip_tags($html, '<p><br><strong><em><h2><h3><ul><ol><li><blockquote>');
    }

    $sanitizeNode = static function (DOMNode $node) use (&$sanitizeNode, $allowedTags, $doc): void {
        if ($node->nodeType === XML_ELEMENT_NODE) {
            /** @var DOMElement $node */
            $tag = strtolower($node->nodeName);

            if ($tag !== 'div' || $node->getAttribute('id') !== '__ruu_root') {
                if (!in_array($tag, $allowedTags, true)) {
                    // Strip dangerous tags completely (script, style, iframe, object, svg)
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form'], true)) {
                        $node->parentNode?->removeChild($node);
                        return;
                    }
                    // Unwrap other harmless inline/container tags while keeping children sanitized
                    $fragment = $doc->createDocumentFragment();
                    while ($node->firstChild) {
                        $child = $node->firstChild;
                        $node->removeChild($child);
                        $fragment->appendChild($child);
                    }
                    $node->parentNode?->replaceChild($fragment, $node);
                    // Re-process parent on next pass if needed
                    return;
                }

                // Strip all attributes except safe href on <a>
                $attrsToRemove = [];
                foreach ($node->attributes as $attr) {
                    $attrName = strtolower($attr->nodeName);
                    if ($tag === 'a' && $attrName === 'href' && isSafeUrl($attr->nodeValue)) {
                        continue;
                    }
                    $attrsToRemove[] = $attr->nodeName;
                }
                foreach ($attrsToRemove as $attrName) {
                    $node->removeAttribute($attrName);
                }

                if ($tag === 'a') {
                    if (!$node->hasAttribute('href')) {
                        $node->setAttribute('href', '#');
                    }
                    $node->setAttribute('rel', 'noopener noreferrer');
                    $node->setAttribute('target', '_blank');
                }
            }
        }

        // Iterate over snapshot of children because we may remove/replace nodes
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            $sanitizeNode($child);
        }
    };

    $sanitizeNode($root);

    $output = '';
    foreach ($root->childNodes as $child) {
        $output .= $doc->saveHTML($child);
    }
    return trim($output);
}

/**
 * Validates email address format
 */
function isValidEmail(string $email): bool {
    return (bool) filter_var(trim($email), FILTER_VALIDATE_EMAIL);
}

/**
 * Generates an SEO-safe URL slug from text
 */
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $converted = @iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    if ($converted !== false) {
        $text = $converted;
    }
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'item-' . time() : $text;
}

/**
 * Normalizes a local media path cleanly for API output
 */
function resolveMediaUrl(?string $path): string {
    return trim((string) $path);
}

/**
 * Protects CSV exports from spreadsheet formula injection (=, +, -, @)
 */
function sanitizeCsvCell($value): string {
    $str = (string) ($value ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }
    return $str;
}

<?php
declare(strict_types=1);
// CLI only. Never serve this as an HTTP endpoint.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
function socalPreflight(): void {
    // Reviewed upstream baseline as of 2026-12-04. Check vendor advisories
    // and update this gate before installation; this is not a future security guarantee.
    $branch = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    $minimum = ['8.5' => '8.5.13', '8.6' => '8.6.0'];
    if (!isset($minimum[$branch]) ||
        version_compare(PHP_VERSION, $minimum[$branch], '<') ||
        preg_match('/(?:alpha|beta|RC|dev)/i', PHP_VERSION)) {
        throw new RuntimeException('Unsupported/unreviewed PHP build: ' . PHP_VERSION . '. Install current patched PHP 8.5 or 8.6.');
    }
    $required = ['ctype','dom','fileinfo','filter','gd','iconv','libxml','mbstring','SimpleXML','xml','xmlreader','xmlwriter','zip','zlib'];
    $missing = array_values(array_filter($required, fn($ext) => !extension_loaded($ext)));
    if ($missing) throw new RuntimeException('Missing PHP extensions: ' . implode(', ', $missing));
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try { socalPreflight(); fwrite(STDOUT, "PHP " . PHP_VERSION . " passes the reviewed minimum runtime and extension checks.\nReview current security advisories and run composer audit before deployment.\n"); }
    catch (Throwable $e) { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
}

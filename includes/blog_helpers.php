<?php
/**
 * Shared blog helpers.  Place this file in  includes/blog_helpers.php
 * Used by admin.php, Kazimind_blogs.php and blog.php
 */

if (!defined('BLOG_ROOT'))      define('BLOG_ROOT', dirname(__DIR__));
if (!defined('BLOGS_FILE'))     define('BLOGS_FILE', BLOG_ROOT . '/data/blogs.json');
if (!defined('DEFAULT_AVATAR')) define('DEFAULT_AVATAR', 'assets/images/default-avatar.png');
if (!defined('MAX_IMAGES'))     define('MAX_IMAGES', 10);

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/* ---------- storage ---------- */

function getBlogs(): array
{
    if (!file_exists(BLOGS_FILE)) {
        return [];
    }
    $data = json_decode((string)file_get_contents(BLOGS_FILE), true);
    if (!is_array($data)) {
        return [];
    }
    // Normalise older posts that have no images yet
    foreach ($data as &$b) {
        if (!isset($b['images']) || !is_array($b['images'])) {
            $b['images'] = [];
        }
        $b['writer_image'] = $b['writer_image'] ?? DEFAULT_AVATAR;
    }
    unset($b);
    return array_values($data);
}

function saveBlogs(array $blogs): bool
{
    $dir = dirname(BLOGS_FILE);
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return false;
    }
    $json = json_encode(array_values($blogs), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return file_put_contents(BLOGS_FILE, $json, LOCK_EX) !== false;
}

function findBlog(array $blogs, string $id): ?array
{
    foreach ($blogs as $b) {
        if (($b['id'] ?? '') === $id) {
            return $b;
        }
    }
    return null;
}

/* ---------- display helpers ---------- */

function blogDate(array $blog, string $format = 'M j, Y'): string
{
    $ts = !empty($blog['created_at']) ? strtotime($blog['created_at']) : false;
    return $ts ? date($format, $ts) : 'Recent';
}

function blogCover(array $blog): ?string
{
    return $blog['images'][0] ?? null;
}

function blogExcerpt(string $content, int $length = 160): string
{
    $t = preg_replace('/^\s*(#{1,6}|[-*>])\s+/m', '', $content);
    $t = str_replace(['**', '*'], '', strip_tags($t));
    $t = trim(preg_replace('/\s+/u', ' ', $t));
    if (mb_strlen($t) <= $length) {
        return $t;
    }
    return rtrim(mb_substr($t, 0, $length)) . '…';
}

function readingTime(string $content): int
{
    $words = count(preg_split('/\s+/u', trim($content), -1, PREG_SPLIT_NO_EMPTY));
    return max(1, (int)ceil($words / 200));
}

/**
 * Lightweight, safe formatting for post bodies.
 *   ## Heading   ### Subheading   - list item   > quote   **bold**   *italic*
 * Everything is escaped first, so no raw HTML can get through.
 */
function inlineFormat(string $s): string
{
    $s = htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $s = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<!\*)\*(?!\s)(.+?)(?<!\s)\*(?!\*)/s', '<em>$1</em>', $s);
    return $s;
}

function renderBlogContent(string $text): string
{
    $text   = str_replace(["\r\n", "\r"], "\n", trim($text));
    $blocks = preg_split("/\n{2,}/", $text);
    $html   = '';

    foreach ($blocks as $block) {
        $lines = array_values(array_filter(explode("\n", trim($block)), fn($l) => trim($l) !== ''));
        while ($lines && preg_match('/^(#{2,3})\s+(.+)$/', trim($lines[0]), $m)) {
            $lvl   = strlen($m[1]);
            $html .= "<h{$lvl}>" . inlineFormat($m[2]) . "</h{$lvl}>";
            array_shift($lines);
        }
        if (!$lines) {
            continue;
        }

        $isList  = true;
        $isQuote = true;
        foreach ($lines as $l) {
            if (!preg_match('/^\s*[-*]\s+/', $l)) $isList = false;
            if (!preg_match('/^\s*>\s?/', $l))    $isQuote = false;
        }

        if ($isList) {
            $html .= '<ul>';
            foreach ($lines as $l) {
                $html .= '<li>' . inlineFormat(preg_replace('/^\s*[-*]\s+/', '', $l)) . '</li>';
            }
            $html .= '</ul>';
        } elseif ($isQuote) {
            $html .= '<blockquote>' . implode('<br>', array_map(
                fn($l) => inlineFormat(preg_replace('/^\s*>\s?/', '', $l)), $lines)) . '</blockquote>';
        } else {
            $html .= '<p>' . implode('<br>', array_map('inlineFormat', $lines)) . '</p>';
        }
    }
    return $html;
}

/* ---------- uploads ---------- */

function normalizeFiles($f): array
{
    $out = [];
    if (!$f || !isset($f['name'])) {
        return $out;
    }
    if (!is_array($f['name'])) {
        if ($f['error'] !== UPLOAD_ERR_NO_FILE) $out[] = $f;
        return $out;
    }
    foreach ($f['name'] as $i => $name) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = [
            'name'     => $name,
            'tmp_name' => $f['tmp_name'][$i],
            'error'    => $f['error'][$i],
            'size'     => $f['size'][$i],
        ];
    }
    return $out;
}

/** Validates by real file contents (not the browser-supplied type) and stores the image. */
function storeImage(array $file, string $relDir, string $prefix): string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Upload failed for \"{$file['name']}\" (error code {$file['error']}).");
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException("\"{$file['name']}\" is larger than 5 MB.");
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $map  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($map[$mime])) {
        throw new RuntimeException("\"{$file['name']}\" is not a supported image (use JPG, PNG, GIF or WebP).");
    }
    $absDir = BLOG_ROOT . '/' . $relDir;
    if (!is_dir($absDir) && !mkdir($absDir, 0755, true)) {
        throw new RuntimeException('Could not create the upload folder.');
    }
    $name = $prefix . '_' . bin2hex(random_bytes(6)) . '.' . $map[$mime];
    if (!move_uploaded_file($file['tmp_name'], $absDir . '/' . $name)) {
        throw new RuntimeException("Could not save \"{$file['name']}\".");
    }
    return $relDir . '/' . $name;
}

/** Deletes an uploaded image only if it lives in our upload folders and no other post uses it. */
function deleteBlogFileIfUnused(string $path, array $blogs): void
{
    $allowed = (strpos($path, 'assets/images/blogs/') === 0) || (strpos($path, 'assets/images/writers/') === 0);
    if (!$allowed || strpos($path, '..') !== false) {
        return;
    }
    foreach ($blogs as $b) {
        if (($b['writer_image'] ?? '') === $path || in_array($path, $b['images'] ?? [], true)) {
            return;
        }
    }
    $abs = BLOG_ROOT . '/' . $path;
    if (is_file($abs)) {
        @unlink($abs);
    }
}
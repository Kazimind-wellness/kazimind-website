<?php
ob_start();
session_start();
require_once __DIR__ . '/includes/blog_helpers.php';

$blogs = getBlogs();
$id    = (string)($_GET['id'] ?? '');
$blog  = findBlog($blogs, $id);

if (!$blog) {
    http_response_code(404);
    $pageTitle = "Article not found | Kazimind";
    ?>
    <link rel="stylesheet" href="assets/css/blogs-pro.css">
    <div class="kz-blogs"><div class="kb-wrap kb-main">
        <div class="kb-empty">
            <h2>Article not found</h2>
            <p>This article may have been moved or removed.</p>
            <a class="kb-btn" href="Kazimind_blogs.php">← Back to all articles</a>
        </div>
    </div></div>
    <?php
    $content = ob_get_clean();
    include 'includes/layout.php';
    exit;
}

$pageTitle = $blog['title'] . " | Kazimind";

// Newest first, so "previous"/"next" follow the blog list order
$ordered = array_reverse($blogs);
$pos = 0;
foreach ($ordered as $i => $b) { if ($b['id'] === $blog['id']) { $pos = $i; break; } }
$newer = $ordered[$pos - 1] ?? null;
$older = $ordered[$pos + 1] ?? null;
$related = array_slice(array_filter($ordered, fn($b) => $b['id'] !== $blog['id']), 0, 3);

$images = $blog['images'];
$cover  = $images[0] ?? null;

// Render the body, then drop one image after each heading (h2/h3).
// Images beyond the number of headings go to the gallery.
$bodyHtml = renderBlogContent($blog['content']);
$extra    = array_slice($images, 1);              // everything except the cover
$slots    = preg_match_all('#</h[23]>#i', $bodyHtml);
$inlineImgs = array_slice($extra, 0, $slots);     // keys 0.. => lightbox index key+1
$gallery    = array_slice($extra, count($inlineImgs));
$galleryStart = 1 + count($inlineImgs);           // lightbox index of first gallery image

$n = 0;
$bodyHtml = preg_replace_callback('#</h[23]>#i', function ($m) use (&$n, $inlineImgs, $blog) {
    if (!isset($inlineImgs[$n])) return $m[0];
    $src = e($inlineImgs[$n]);
    $idx = $n + 1;
    $n++;
    return $m[0] . '<figure class="kb-inline-img"><img src="' . $src . '" alt="" loading="lazy" data-lightbox="' . $idx . '"></figure>';
}, $bodyHtml);

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$url = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? '') . strtok($_SERVER['REQUEST_URI'] ?? '', '?') . '?id=' . urlencode($blog['id']);

$kzBannerImage = 'images/blogs.png';
$kzBannerAlt   = 'KaziMind Wellness Events Calendar';
?>
<link rel="stylesheet" href="assets/css/blogs-pro.css">
<style>
.kb-body .kb-inline-img { margin: 1.25rem 0 1.75rem; }
.kb-body .kb-inline-img img { display: block; width: 100%; height: auto; max-height: 520px; object-fit: cover; border-radius: 12px; cursor: zoom-in; }
</style>

<div class="kz-blogs">
    <div class="kb-progress" id="kbProgress"></div>

    <article class="kb-article">
        <header class="kb-art-head">
            <a class="kb-back" href="Kazimind_blogs.php">← All articles</a>
            <h1><?= e($blog['title']) ?></h1>
            <div class="kb-byline">
                <img src="<?= e($blog['writer_image']) ?>" alt="" class="kb-avatar kb-avatar-lg">
                <div>
                    <strong><?= e($blog['writer_name']) ?></strong>
                    <span><?= e(blogDate($blog, 'F j, Y')) ?> · <?= readingTime($blog['content']) ?> min read</span>
                </div>
            </div>
        </header>

        <?php if ($cover): ?>
            <figure class="kb-cover">
                <img src="<?= e($cover) ?>" alt="<?= e($blog['title']) ?>" data-lightbox="0">
            </figure>
        <?php endif; ?>

        <div class="kb-body">
            <?= $bodyHtml ?>
        </div>

        <?php if ($gallery): ?>
            <section class="kb-gallery" aria-label="Photo gallery">
                <h2>Gallery</h2>
                <div class="kb-gallery-grid count-<?= min(count($gallery), 4) ?>">
                    <?php foreach ($gallery as $i => $img): ?>
                        <button type="button" class="kb-gallery-item" data-lightbox="<?= $galleryStart + $i ?>" aria-label="Open image <?= $galleryStart + $i + 1 ?>">
                            <img src="<?= e($img) ?>" alt="" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <footer class="kb-art-foot">
            <div class="kb-share">
                <span>Share:</span>
                <a href="https://wa.me/?text=<?= urlencode($blog['title'] . ' ' . $url) ?>" target="_blank" rel="noopener">WhatsApp</a>
                <a href="https://twitter.com/intent/tweet?text=<?= urlencode($blog['title']) ?>&amp;url=<?= urlencode($url) ?>" target="_blank" rel="noopener">X</a>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($url) ?>" target="_blank" rel="noopener">Facebook</a>
                <button type="button" id="copyLink" data-url="<?= e($url) ?>">Copy link</button>
            </div>
        </footer>

        <nav class="kb-pager" aria-label="More articles">
            <?php if ($newer): ?>
                <a href="blog.php?id=<?= urlencode($newer['id']) ?>" class="kb-prev"><small>← Newer</small><strong><?= e($newer['title']) ?></strong></a>
            <?php else: ?><span></span><?php endif; ?>
            <?php if ($older): ?>
                <a href="blog.php?id=<?= urlencode($older['id']) ?>" class="kb-next"><small>Older →</small><strong><?= e($older['title']) ?></strong></a>
            <?php endif; ?>
        </nav>
    </article>

    <?php if ($related): ?>
        <section class="kb-wrap kb-related">
            <h2 class="kb-section">Keep reading</h2>
            <div class="kb-grid">
                <?php foreach ($related as $b): $c = blogCover($b); ?>
                    <a class="kb-card" href="blog.php?id=<?= urlencode($b['id']) ?>">
                        <div class="kb-card-media">
                            <?php if ($c): ?><img src="<?= e($c) ?>" alt="" loading="lazy"><?php else: ?><div class="kb-placeholder"><span>K</span></div><?php endif; ?>
                        </div>
                        <div class="kb-card-body">
                            <div class="kb-meta kb-meta-top"><span><?= e(blogDate($b)) ?></span><span class="kb-sep">·</span><span><?= readingTime($b['content']) ?> min read</span></div>
                            <h3><?= e($b['title']) ?></h3>
                            <p><?= e(blogExcerpt($b['content'], 100)) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <div class="kb-lightbox" id="kbLightbox" hidden role="dialog" aria-modal="true" aria-label="Image viewer">
        <button type="button" class="kb-lb-close" aria-label="Close">×</button>
        <button type="button" class="kb-lb-nav kb-lb-prev" aria-label="Previous image">‹</button>
        <img src="" alt="">
        <button type="button" class="kb-lb-nav kb-lb-next" aria-label="Next image">›</button>
        <span class="kb-lb-count"></span>
    </div>
</div>

<script>
(function () {
    /* reading progress */
    var bar = document.getElementById('kbProgress');
    var art = document.querySelector('.kb-article');
    function progress() {
        var r = art.getBoundingClientRect();
        var total = r.height - window.innerHeight;
        var done = Math.min(Math.max(-r.top, 0), Math.max(total, 1));
        bar.style.width = (total > 0 ? done / total * 100 : 100) + '%';
    }
    window.addEventListener('scroll', progress, { passive: true });
    window.addEventListener('resize', progress);
    progress();

    /* copy link */
    var copy = document.getElementById('copyLink');
    copy.addEventListener('click', function () {
        var done = function () { copy.textContent = 'Copied!'; setTimeout(function () { copy.textContent = 'Copy link'; }, 1800); };
        if (navigator.clipboard) navigator.clipboard.writeText(copy.dataset.url).then(done);
        else { var t = document.createElement('input'); t.value = copy.dataset.url; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); done(); }
    });

    /* lightbox */
    var images = <?= json_encode(array_values($images), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var lb = document.getElementById('kbLightbox');
    var lbImg = lb.querySelector('img'), lbCount = lb.querySelector('.kb-lb-count');
    var idx = 0;
    function render() {
        lbImg.src = images[idx];
        lbCount.textContent = images.length > 1 ? (idx + 1) + ' / ' + images.length : '';
        lb.classList.toggle('single', images.length < 2);
    }
    function open(i) { idx = i; render(); lb.hidden = false; document.body.style.overflow = 'hidden'; }
    function close() { lb.hidden = true; document.body.style.overflow = ''; }
    function step(d) { idx = (idx + d + images.length) % images.length; render(); }

    document.querySelectorAll('[data-lightbox]').forEach(function (el) {
        el.addEventListener('click', function () { open(parseInt(el.dataset.lightbox, 10)); });
    });
    lb.querySelector('.kb-lb-close').addEventListener('click', close);
    lb.querySelector('.kb-lb-prev').addEventListener('click', function () { step(-1); });
    lb.querySelector('.kb-lb-next').addEventListener('click', function () { step(1); });
    lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
    document.addEventListener('keydown', function (e) {
        if (lb.hidden) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') step(-1);
        if (e.key === 'ArrowRight') step(1);
    });
})();
</script>

<?php
$content = ob_get_clean();
include 'includes/layout.php';
?>
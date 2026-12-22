<?php
ob_start();
session_start();
require_once __DIR__ . '/includes/blog_helpers.php';

$pageTitle = "Kazimind Blogs";
$blogs = array_reverse(getBlogs());          // newest first
$featured = $blogs[0] ?? null;
$rest = array_slice($blogs, 1);

/** Renders every image of a post as a crossfading slideshow (a single image stays static). */
function kbSlides(array $b, string $eager = 'lazy'): string {
    $out = '';
    foreach ($b['images'] as $i => $img) {
        $out .= '<img class="kb-slide' . ($i === 0 ? ' active' : '') . '" src="' . e($img)
              . '" alt="' . ($i === 0 ? e($b['title']) : '') . '" loading="' . ($i === 0 ? $eager : 'lazy') . '">';
    }
    if (count($b['images']) > 1) {
        $out .= '<span class="kb-dots" aria-hidden="true">' . str_repeat('<i></i>', count($b['images'])) . '</span>';
    }
    return $out;
}

$kzBannerImage = 'images/blogs.png';
$kzBannerAlt   = 'KaziMind Wellness blogs';
?>
<link rel="stylesheet" href="assets/css/blogs-pro.css">

<div class="kz-blogs">
    <header class="kb-hero">
        <div class="kb-wrap">
            <span class="kb-eyebrow">The Kazimind Journal</span>
            <h1>Insights for a calmer, healthier mind</h1>
            <p>Practical tips, expert voices and real stories to support your wellness journey.</p>
            <?php if ($blogs): ?>
                <div class="kb-search">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>
                    <input type="search" id="kbSearch" placeholder="Search articles…" aria-label="Search articles">
                </div>
            <?php endif; ?>
        </div>
    </header>

    <main class="kb-wrap kb-main">
        <?php if (!$blogs): ?>
            <div class="kb-empty">
                <h2>No articles published yet</h2>
                <p>We're preparing valuable content for your wellness journey. Please check back soon.</p>
            </div>
        <?php else: ?>

            <?php if ($featured): $fc = blogCover($featured); ?>
                <a class="kb-featured kb-item" href="blog.php?id=<?= urlencode($featured['id']) ?>"
                   data-search="<?= e(mb_strtolower($featured['title'] . ' ' . $featured['writer_name'] . ' ' . blogExcerpt($featured['content'], 300))) ?>">
                    <div class="kb-featured-media kb-slider">
                        <?php if ($fc): ?>
                            <?= kbSlides($featured, 'eager') ?>
                        <?php else: ?>
                            <div class="kb-placeholder"><span>K</span></div>
                        <?php endif; ?>
                    </div>
                    <div class="kb-featured-body">
                        <span class="kb-badge">Latest</span>
                        <h2><?= e($featured['title']) ?></h2>
                        <p><?= e(blogExcerpt($featured['content'], 220)) ?></p>
                        <div class="kb-meta">
                            <img src="<?= e($featured['writer_image']) ?>" alt="" class="kb-avatar">
                            <span><strong><?= e($featured['writer_name']) ?></strong></span>
                            <span class="kb-sep">·</span><span><?= e(blogDate($featured)) ?></span>
                            <span class="kb-sep">·</span><span><?= readingTime($featured['content']) ?> min read</span>
                        </div>
                        <span class="kb-cta">Read article <span aria-hidden="true">→</span></span>
                    </div>
                </a>
            <?php endif; ?>

            <?php if ($rest): ?>
                <h2 class="kb-section">More articles</h2>
                <div class="kb-grid" id="kbGrid">
                    <?php foreach ($rest as $b): $c = blogCover($b); ?>
                        <a class="kb-card kb-item" href="blog.php?id=<?= urlencode($b['id']) ?>"
                           data-search="<?= e(mb_strtolower($b['title'] . ' ' . $b['writer_name'] . ' ' . blogExcerpt($b['content'], 300))) ?>">
                            <div class="kb-card-media kb-slider">
                                <?php if ($c): ?>
                                    <?= kbSlides($b) ?>
                                <?php else: ?>
                                    <div class="kb-placeholder"><span>K</span></div>
                                <?php endif; ?>
                            </div>
                            <div class="kb-card-body">
                                <div class="kb-meta kb-meta-top">
                                    <span><?= e(blogDate($b)) ?></span>
                                    <span class="kb-sep">·</span>
                                    <span><?= readingTime($b['content']) ?> min read</span>
                                </div>
                                <h3><?= e($b['title']) ?></h3>
                                <p><?= e(blogExcerpt($b['content'], 130)) ?></p>
                                <div class="kb-card-foot">
                                    <span class="kb-author">
                                        <img src="<?= e($b['writer_image']) ?>" alt="" class="kb-avatar">
                                        <?= e($b['writer_name']) ?>
                                    </span>
                                    <span class="kb-more">Read more →</span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p class="kb-noresults" id="kbNoResults" hidden>No articles match your search.</p>
        <?php endif; ?>
    </main>
</div>

<script>
(function () {
    var box = document.getElementById('kbSearch');
    if (!box) return;
    var items = document.querySelectorAll('.kb-item');
    var none = document.getElementById('kbNoResults');
    var section = document.querySelector('.kb-section');
    box.addEventListener('input', function () {
        var q = box.value.trim().toLowerCase(), shown = 0;
        items.forEach(function (el) {
            var hit = !q || el.dataset.search.indexOf(q) !== -1;
            el.style.display = hit ? '' : 'none';
            if (hit) shown++;
        });
        none.hidden = shown !== 0;
        if (section) section.style.display = q ? 'none' : '';
    });
})();
</script>

<script>
(function () {
    /* Auto-rotating image slideshow for posts with several images */
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.kb-slider').forEach(function (box, n) {
        var slides = box.querySelectorAll('.kb-slide');
        if (slides.length < 2) return;
        var dots = box.querySelectorAll('.kb-dots i'), cur = 0, timer;
        function show(i) {
            slides[cur].classList.remove('active'); if (dots[cur]) dots[cur].classList.remove('on');
            cur = i % slides.length;
            slides[cur].classList.add('active'); if (dots[cur]) dots[cur].classList.add('on');
        }
        if (dots[0]) dots[0].classList.add('on');
        if (reduce) return;
        function start() { stop(); timer = setInterval(function () { show(cur + 1); }, 2000 + (n % 4) * 400); }
        function stop() { clearInterval(timer); }
        box.parentNode.addEventListener('mouseenter', stop);
        box.parentNode.addEventListener('mouseleave', start);
        document.addEventListener('visibilitychange', function () { document.hidden ? stop() : start(); });
        setTimeout(start, (n % 4) * 700);
    });
})();
</script>

<?php
$content = ob_get_clean();
include 'includes/layout.php';
?>
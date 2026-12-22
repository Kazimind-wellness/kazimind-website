<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
$isLoggedIn = isset($_SESSION['user']);

if ($isLoggedIn) {
    $email = $_SESSION['user']['email'];

    $stmt = $pdo->prepare("UPDATE users SET last_active = NOW() WHERE email = ?");
    $stmt->execute([$email]);
}

/* ---- helpers for the new header ---- */
$kzCurrent = basename($_SERVER['PHP_SELF']);

if (!function_exists('kzActive')) {
    // returns " is-active" when the current page is in the given list
    function kzActive(array $pages, string $current): string
    {
        return in_array($current, $pages, true) ? ' is-active' : '';
    }
}

$kzDisplayName = '';
$kzInitial = '';
if ($isLoggedIn) {
    $u = $_SESSION['user'];
    $kzDisplayName = !empty($u['name']) ? $u['name'] : strstr($u['email'], '@', true);
    $kzDisplayName = $kzDisplayName ?: $u['email'];
    $kzInitial = mb_strtoupper(mb_substr($kzDisplayName, 0, 1));
}
?>

<!-- header  -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!--====== BASIC SEO ======-->
    <title>Kazimind Wellness</title>

    <meta name="description" content="Kazimind Wellness Centre provides professional mental health services, therapy, counseling, and holistic wellness programs. Visit the official Kazimind website for services, appointments, and resources.">

    <meta name="keywords" content="Kazimind, Kazimind Wellness, wellness center Kenya, therapy Kenya, counseling services, mental health Kenya, Kazimind Nanyuki">

    <meta name="author" content="Kazimind Wellness">

    <!--====== OPEN GRAPH (For Social Media Sharing) ======-->
    <meta property="og:title" content="Kazimind Wellness | Official Website">
    <meta property="og:description" content="Kazimind Wellness Centre provides mental health, therapy, and wellness services in Kenya.">
    <meta property="og:url" content="https://kazimind.com">
    <meta property="og:type" content="website">

    <!--====== TWITTER CARD ======-->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Kazimind Wellness | Official Website">
    <meta name="twitter:description" content="Kazimind Wellness Centre provides mental health, therapy, and wellness services in Kenya.">
    <meta name="twitter:image" content="https://kazimind.com/images/yourmainimage.jpg">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kaushan+Script&family=Titillium+Web:ital,wght@0,200;0,300;0,400;0,600;0,700;0,900;1,200;1,300;1,400;1,600;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/h-footer.min.css">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="icon" type="image/png" href="images/icon_K.png">
</head>

<!-- Top utility bar (desktop only) -->
<div class="kz-topbar">
    <div class="kz-topbar-inner">
        <span class="kz-tagline"> Cultivating Minds</span>
        <ul class="kz-topbar-links">
            <li><a href="services.php#faqH1">FAQs</a></li>
            <li><a href="upComingEvents.php">Events</a></li>
            <li><a href="contactUs.php">Contact</a></li>
        </ul>
    </div>
</div>

<!-- Main header -->
<header class="kz-header" id="kzHeader">
    <div class="kz-nav">

        <a href="./" class="kz-logo" aria-label="Kazimind Wellness – Home">
            <img src="images/kazi-mind-high-resolution-logo-transparent.webp" alt="Kazimind Logo">
        </a>

        <nav class="kz-menu-wrap" id="kzMenu" aria-label="Main navigation">
            <ul class="kz-menu">
                <li class="kz-item">
                    <a class="kz-link<?= kzActive(['index.php'], $kzCurrent) ?>" href="./">Home</a>
                </li>

                <li class="kz-item">
                    <button type="button" class="kz-trigger<?= kzActive(['aboutUs.php', 'ourTeam.php', 'areasOfFocus.php'], $kzCurrent) ?>" aria-haspopup="true" aria-expanded="false">
                        Who We Are <i class="fa-solid fa-chevron-down kz-chevron"></i>
                    </button>
                    <ul class="kz-dropdown">
                        <li><a href="aboutUs.php" class="<?= trim(kzActive(['aboutUs.php'], $kzCurrent)) ?>"> About Us</a></li>
                        <li><a href="ourTeam.php" class="<?= trim(kzActive(['ourTeam.php'], $kzCurrent)) ?>"> Our Team</a></li>
                        <li><a href="areasOfFocus.php" class="<?= trim(kzActive(['areasOfFocus.php'], $kzCurrent)) ?>">Areas Of Focus</a></li>
                    </ul>
                </li>

                <li class="kz-item">
                    <button type="button" class="kz-trigger<?= kzActive(['services.php', 'upComingEvents.php', 'Kazimind_blogs.php'], $kzCurrent) ?>" aria-haspopup="true" aria-expanded="false">
                        What We Do <i class="fa-solid fa-chevron-down kz-chevron"></i>
                    </button>
                    <ul class="kz-dropdown">
                        <li><a href="services.php"> Services</a></li>
                        <li><a href="services.php#faqH1"> FAQs</a></li>
                        <li><a href="upComingEvents.php" class="<?= trim(kzActive(['upComingEvents.php'], $kzCurrent)) ?>"> Upcoming Events Calendar</a></li>
                        <li><a href="Kazimind_blogs.php" class="<?= trim(kzActive(['Kazimind_blogs.php'], $kzCurrent)) ?>"> Blogs</a></li>
                    </ul>
                </li>

                <li class="kz-item">
                    <button type="button" class="kz-trigger<?= kzActive(['contactUs.php'], $kzCurrent) ?>" aria-haspopup="true" aria-expanded="false">
                        Connect With Us <i class="fa-solid fa-chevron-down kz-chevron"></i>
                    </button>
                    <ul class="kz-dropdown">
                        <li><a href="contactUs.php" class="<?= trim(kzActive(['contactUs.php'], $kzCurrent)) ?>"> Contact Us</a></li>
                    </ul>
                </li>

                <!-- Drawer-only actions (hidden on desktop) -->
                <li class="kz-mobile-only">
                    <a href="bookAppointment.php" class="kz-btn kz-btn-primary"><i class="fa-regular fa-calendar-check"></i> Book An Appointment</a>
                    <?php if ($isLoggedIn): ?>
                        <a href="profile.php" class="kz-btn kz-btn-ghost"><i class="fa-regular fa-user"></i> Profile</a>
                        <a href="userlogout.php" class="kz-btn kz-btn-ghost" style="color:#ff8a8a;"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
                    <?php else: ?>
                        <a href="signin.php" class="kz-btn kz-btn-ghost"><i class="fa-regular fa-user"></i> Sign In</a>
                    <?php endif; ?>
                </li>
            </ul>
        </nav>

        <!-- Desktop actions -->
        <div class="kz-actions">
            <a href="bookAppointment.php" class="kz-btn kz-btn-primary">
                <i class="fa-regular fa-calendar-check"></i> Book An Appointment
            </a>

            <?php if ($isLoggedIn): ?>
                <div class="kz-user">
                    <button type="button" class="kz-user-btn" aria-haspopup="true" aria-expanded="false">
                        <span class="kz-avatar"><?= htmlspecialchars($kzInitial) ?></span>
                        <span class="kz-user-name"><?= htmlspecialchars($kzDisplayName) ?></span>
                        <i class="fa-solid fa-chevron-down kz-chevron"></i>
                    </button>
                    <ul class="kz-dropdown">
                        <li><a href="profile.php"><i class="fa-regular fa-user"></i> Profile</a></li>
                        <li><a href="userlogout.php" class="kz-logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="signin.php" class="kz-btn kz-btn-ghost">Sign In</a>
            <?php endif; ?>
        </div>

        <button type="button" class="kz-burger" id="kzBurger" aria-label="Open menu" aria-controls="kzMenu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>
<div class="kz-backdrop" id="kzBackdrop"></div>

<!-- Banner -->
<?php
$kzBannerImage = $kzBannerImage ?? 'images/HEad.webp';
$kzBannerAlt   = $kzBannerAlt   ?? 'staying calm image';
?>
<div class="kz-banner">
    <img src="<?= htmlspecialchars($kzBannerImage) ?>"
         alt="<?= htmlspecialchars($kzBannerAlt) ?>"
         id="kzBannerImg">
</div>

<script>
(function () {
    var header   = document.getElementById('kzHeader');
    var burger   = document.getElementById('kzBurger');
    var menu     = document.getElementById('kzMenu');
    var backdrop = document.getElementById('kzBackdrop');
    var bannerImg = document.getElementById('kzBannerImg');
    var isMobile = function () { return window.innerWidth <= 991; };

    /* ----- sticky header state + banner parallax (one rAF-throttled listener) ----- */
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var ticking = false;

    function onScroll() {
        var y = window.scrollY;
        header.classList.toggle('is-scrolled', y > 24);
        if (bannerImg && !reduceMotion && y < 900) {
            bannerImg.style.transform = 'translate3d(0,' + (y * 0.18) + 'px,0)';
        }
        ticking = false;
    }
    window.addEventListener('scroll', function () {
        if (!ticking) { requestAnimationFrame(onScroll); ticking = true; }
    }, { passive: true });
    onScroll();

    /* ----- mobile drawer ----- */
    function setDrawer(open) {
        menu.classList.toggle('is-open', open);
        burger.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-visible', open);
        burger.setAttribute('aria-expanded', open);
        burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        document.body.style.overflow = open ? 'hidden' : '';
        if (!open) closeAllDropdowns();
    }

    burger.addEventListener('click', function () {
        setDrawer(!menu.classList.contains('is-open'));
    });
    backdrop.addEventListener('click', function () { setDrawer(false); });

    /* ----- dropdowns (click/tap toggles; hover handled in CSS on desktop) ----- */
    var toggles = document.querySelectorAll('.kz-trigger, .kz-user-btn');

    function closeAllDropdowns(except) {
        document.querySelectorAll('.kz-item.is-open, .kz-user.is-open').forEach(function (el) {
            if (el !== except) {
                el.classList.remove('is-open');
                var b = el.querySelector('.kz-trigger, .kz-user-btn');
                if (b) b.setAttribute('aria-expanded', 'false');
            }
        });
    }

    toggles.forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var parent = btn.parentElement;
            var willOpen = !parent.classList.contains('is-open');
            closeAllDropdowns(parent);
            parent.classList.toggle('is-open', willOpen);
            btn.setAttribute('aria-expanded', willOpen);
        });
    });

    /* close on outside click (desktop) */
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.kz-item, .kz-user')) closeAllDropdowns();
    });

    /* close drawer after choosing a link */
    document.querySelectorAll('.kz-menu a').forEach(function (a) {
        a.addEventListener('click', function () { if (isMobile()) setDrawer(false); });
    });

    /* Escape closes everything */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeAllDropdowns();
            if (menu.classList.contains('is-open')) { setDrawer(false); burger.focus(); }
        }
    });

    /* reset when resizing up to desktop */
    window.addEventListener('resize', function () {
        if (!isMobile() && menu.classList.contains('is-open')) setDrawer(false);
    });
})();
</script>
<?php
ob_start();
session_start();
require 'db.php';
require 'vendor/autoload.php';
require_once __DIR__ . '/includes/blog_helpers.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

/* ------------------------------------------------------------------
 * Small helpers: CSRF, flash messages, redirects
 * ------------------------------------------------------------------ */
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

function csrfOk(): bool {
    return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '');
}
function flash(string $type, string $text): void {
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}
function redirect(string $to): void {
    header("Location: $to");
    exit;
}

// A POST bigger than post_max_size arrives completely empty
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('error', 'The upload was too large for the server. Try fewer or smaller images (limits: upload_max_filesize / post_max_size in php.ini).');
    redirect('admin.php#editor');
}

/* ------------------------------------------------------------------
 * Platform statistics
 * ------------------------------------------------------------------ */
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$activeFlag = ($dbType === 'pgsql') ? 'FALSE' : '0';
$totalSubscribers = $pdo->query("SELECT COUNT(*) FROM subscribers WHERE unsubscribed = $activeFlag")->fetchColumn();

$threshold = date('Y-m-d H:i:s', time() - 300);
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE last_active >= ?");
$stmt->execute([$threshold]);
$onlineUsers = $stmt->fetchColumn();

/* ------------------------------------------------------------------
 * Promotional email
 * ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['promo_subject'], $_POST['promo_message'])) {
    if (!csrfOk()) {
        flash('error', 'Your session expired. Please try again.');
        redirect('admin.php#email');
    }
    $subject = trim($_POST['promo_subject']);
    $body    = nl2br(trim($_POST['promo_message']));

    $subscribers = $pdo->query("SELECT email FROM subscribers WHERE unsubscribed = $activeFlag")->fetchAll(PDO::FETCH_COLUMN);

    if (!$subscribers) {
        flash('error', 'No active subscribers found.');
        redirect('admin.php#email');
    }

    set_time_limit(0);
    $sent = 0;
    $failed = 0;

    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host        = 'smtp.gmail.com';
        $mail->SMTPAuth    = true;
        $mail->Username    = $_ENV['EMAIL_USERNAME'];
        $mail->Password    = $_ENV['EMAIL_PASSWORD'];
        $mail->SMTPSecure  = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port        = 465;
        $mail->SMTPKeepAlive = true;
        $mail->setFrom($_ENV['EMAIL_USERNAME'], 'Kazimind wellness');
        $mail->isHTML(true);
        $mail->Subject = $subject;

        foreach ($subscribers as $email) {
            try {
                $mail->clearAddresses();
                $mail->addAddress($email);
                $mail->Body = $body . "<br><br><a href='{$_ENV['APP_URL']}/unsubscribe.php?email=" . urlencode($email) . "'>Unsubscribe</a>";
                $mail->send();
                $sent++;
            } catch (Exception $e) {
                $failed++;
                error_log("Mail to $email failed: " . $mail->ErrorInfo);
            }
        }
        $mail->smtpClose();
    } catch (Exception $e) {
        error_log('Mailer setup failed: ' . $e->getMessage());
        flash('error', 'Could not connect to the mail server.');
        redirect('admin.php#email');
    }

    flash($failed ? 'warning' : 'success', "Email sent to $sent of " . count($subscribers) . " subscribers" . ($failed ? " ($failed failed - see the error log)." : '.'));
    redirect('admin.php#email');
}

/* ------------------------------------------------------------------
 * Blog management
 * ------------------------------------------------------------------ */
$blogs     = getBlogs();
$editBlog  = null;
$formError = '';

// Create / update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['blog_title'])) {
    if (!csrfOk()) {
        flash('error', 'Your session expired. Please try again.');
        redirect('admin.php#editor');
    }

    $editId  = trim($_POST['blog_id'] ?? '');
    $isEdit  = $editId !== '';
    $title   = trim($_POST['blog_title']);
    $content = trim($_POST['blog_content'] ?? '');
    $writer  = trim($_POST['writer_name'] ?? '');

    $existing = null;
    $existingIndex = null;
    if ($isEdit) {
        foreach ($blogs as $i => $b) {
            if ($b['id'] === $editId) { $existing = $b; $existingIndex = $i; break; }
        }
        if ($existing === null) {
            flash('error', 'That post no longer exists.');
            redirect('admin.php#posts');
        }
    }

    $newlyStored = [];
    $kept = $existing['images'] ?? [];
    try {
        if ($title === '' || $content === '' || $writer === '') {
            throw new RuntimeException('Title, content and writer name are all required.');
        }

        // Images the admin chose to keep (only ones that really belong to this post)
        if ($existing) {
            $posted = (array)($_POST['keep_images'] ?? []);
            $kept   = array_values(array_intersect($existing['images'], $posted));
        } else {
            $kept = [];
        }

        $uploads = normalizeFiles($_FILES['images'] ?? null);
        if (count($kept) + count($uploads) > MAX_IMAGES) {
            throw new RuntimeException('A post can have at most ' . MAX_IMAGES . ' images.');
        }
        foreach ($uploads as $f) {
            $newlyStored[] = storeImage($f, 'assets/images/blogs', 'blog');
        }

        $writerImage = $existing['writer_image'] ?? DEFAULT_AVATAR;
        $oldWriterImage = $writerImage;
        $wf = $_FILES['writer_image'] ?? null;
        if ($wf && ($wf['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $writerImage   = storeImage($wf, 'assets/images/writers', 'writer');
            $newlyStored[] = $writerImage;
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'id'           => $existing['id'] ?? uniqid(),
            'title'        => $title,
            'content'      => $content,
            'writer_name'  => $writer,
            'writer_image' => $writerImage,
            'images'       => array_merge($kept, array_slice($newlyStored, 0, count($uploads))),
            'created_at'   => $existing['created_at'] ?? $now,
            'updated_at'   => $now,
        ];

        $updated = $blogs;
        if ($isEdit) { $updated[$existingIndex] = $data; } else { $updated[] = $data; }

        if (!saveBlogs($updated)) {
            throw new RuntimeException('Could not write data/blogs.json - check the folder permissions.');
        }

        // Clean up files that are no longer used
        if ($existing) {
            foreach (array_diff($existing['images'], $kept) as $old) {
                deleteBlogFileIfUnused($old, $updated);
            }
            if ($oldWriterImage !== $writerImage) {
                deleteBlogFileIfUnused($oldWriterImage, $updated);
            }
        }

        flash('success', $isEdit ? 'Post updated.' : 'Post published.');
        redirect('admin.php#posts');
    } catch (RuntimeException $e) {
        foreach ($newlyStored as $p) {
            deleteBlogFileIfUnused($p, $blogs);   // roll back uploads from this failed attempt
        }
        $formError = $e->getMessage();
        $editBlog  = $existing ?? ['id' => '', 'images' => [], 'writer_image' => DEFAULT_AVATAR];
        $editBlog['title']       = $title;
        $editBlog['content']     = $content;
        $editBlog['writer_name'] = $writer;
        $editBlog['images']      = $kept;
    }
}

// Delete (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['blog_delete'])) {
    if (!csrfOk()) {
        flash('error', 'Your session expired. Please try again.');
        redirect('admin.php#posts');
    }
    $target = findBlog($blogs, $_POST['blog_delete']);
    if ($target) {
        $remaining = array_values(array_filter($blogs, fn($b) => $b['id'] !== $target['id']));
        if (saveBlogs($remaining)) {
            foreach (array_merge($target['images'], [$target['writer_image']]) as $p) {
                deleteBlogFileIfUnused($p, $remaining);
            }
            flash('success', 'Post deleted.');
        } else {
            flash('error', 'Could not update data/blogs.json - check the folder permissions.');
        }
    }
    redirect('admin.php#posts');
}

// Edit: load post into the form
if ($editBlog === null && isset($_GET['edit_blog'])) {
    $editBlog = findBlog($blogs, (string)$_GET['edit_blog']);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$isEditing  = !empty($editBlog['id']);
$openPanel  = ($editBlog !== null || $formError) ? 'editor' : '';
$recentPosts = array_reverse($blogs);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | Kazimind</title>
    <link rel="stylesheet" href="assets/css/admin-pro.css">
</head>
<body>

<div class="shell">
    <!-- ================= Sidebar ================= -->
    <aside class="sidebar" id="sidebar">
        <div class="brand"><span class="brand-mark">K</span> Kazimind <small>Admin</small></div>
        <nav class="nav">
            <a href="#overview" data-nav="overview"><span class="ico">▦</span> Overview</a>
            <a href="#posts" data-nav="posts"><span class="ico">☰</span> Blog posts <span class="pill"><?= count($blogs) ?></span></a>
            <a href="#editor" data-nav="editor"><span class="ico">✎</span> <?= $isEditing ? 'Edit post' : 'New post' ?></a>
            <a href="#email" data-nav="email"><span class="ico">✉</span> Newsletter</a>
            <a href="#security" data-nav="security"><span class="ico">⚿</span> Security</a>
        </nav>
        <div class="sidebar-foot">
            <a href="Kazimind_blogs.php" target="_blank" rel="noopener">View blog ↗</a>
            <a href="logout.php" class="logout">Log out</a>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-btn" id="menuBtn" aria-label="Open menu">☰</button>
            <h1 id="panelTitle">Overview</h1>
            <a class="btn btn-primary btn-sm" href="admin.php#editor" id="topNew">+ New post</a>
        </header>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
        <?php endif; ?>

        <!-- ================= Overview ================= -->
        <section class="panel" id="overview" data-title="Overview">
            <div class="stats">
                <div class="stat"><span class="stat-label">Registered users</span><span class="stat-value"><?= (int)$totalUsers ?></span></div>
                <div class="stat"><span class="stat-label">Online now</span><span class="stat-value"><span class="dot"></span><?= (int)$onlineUsers ?></span></div>
                <div class="stat"><span class="stat-label">Subscribers</span><span class="stat-value"><?= (int)$totalSubscribers ?></span></div>
                <div class="stat"><span class="stat-label">Published posts</span><span class="stat-value"><?= count($blogs) ?></span></div>
            </div>

            <div class="card">
                <div class="card-head"><h2>Latest posts</h2><a href="#posts" class="link">See all</a></div>
                <?php if (!$recentPosts): ?>
                    <p class="muted">Nothing published yet. <a href="#editor">Write your first post</a>.</p>
                <?php else: ?>
                    <ul class="mini-list">
                        <?php foreach (array_slice($recentPosts, 0, 4) as $b): ?>
                            <li>
                                <?php if (blogCover($b)): ?><img src="<?= e(blogCover($b)) ?>" alt=""><?php else: ?><span class="mini-ph">✎</span><?php endif; ?>
                                <div>
                                    <strong><?= e($b['title']) ?></strong>
                                    <small><?= e($b['writer_name']) ?> · <?= e(blogDate($b)) ?></small>
                                </div>
                                <a class="link" href="admin.php?edit_blog=<?= urlencode($b['id']) ?>">Edit</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <!-- ================= Posts ================= -->
        <section class="panel" id="posts" data-title="Blog posts">
            <div class="card">
                <div class="card-head">
                    <h2>All posts <span class="muted">(<?= count($blogs) ?>)</span></h2>
                    <input type="search" id="postFilter" class="input input-sm" placeholder="Filter posts…">
                </div>

                <?php if (!$recentPosts): ?>
                    <div class="empty">
                        <h3>No posts yet</h3>
                        <p>Your published posts will show up here.</p>
                        <a class="btn btn-primary" href="#editor">Write a post</a>
                    </div>
                <?php else: ?>
                    <div class="post-list" id="postList">
                        <?php foreach ($recentPosts as $b): ?>
                            <article class="post-row" data-title="<?= e(mb_strtolower($b['title'] . ' ' . $b['writer_name'])) ?>">
                                <div class="post-thumb">
                                    <?php if (blogCover($b)): ?>
                                        <img src="<?= e(blogCover($b)) ?>" alt="">
                                        <?php if (count($b['images']) > 1): ?><span class="thumb-count">+<?= count($b['images']) - 1 ?></span><?php endif; ?>
                                    <?php else: ?>
                                        <span class="mini-ph">✎</span>
                                    <?php endif; ?>
                                </div>
                                <div class="post-info">
                                    <h3><?= e($b['title']) ?></h3>
                                    <p><?= e(blogExcerpt($b['content'], 120)) ?></p>
                                    <div class="post-meta">
                                        <img src="<?= e($b['writer_image']) ?>" alt="" class="avatar-xs">
                                        <span><?= e($b['writer_name']) ?></span>
                                        <span>·</span><span><?= e(blogDate($b)) ?></span>
                                        <span>·</span><span><?= readingTime($b['content']) ?> min read</span>
                                        <span>·</span><span><?= count($b['images']) ?> image<?= count($b['images']) === 1 ? '' : 's' ?></span>
                                    </div>
                                </div>
                                <div class="post-actions">
                                    <a class="btn btn-ghost btn-sm" href="blog.php?id=<?= urlencode($b['id']) ?>" target="_blank" rel="noopener">View</a>
                                    <a class="btn btn-soft btn-sm" href="admin.php?edit_blog=<?= urlencode($b['id']) ?>">Edit</a>
                                    <form method="POST" onsubmit="return confirm('Delete this post and its images? This cannot be undone.');">
                                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                        <input type="hidden" name="blog_delete" value="<?= e($b['id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ================= Editor ================= -->
        <section class="panel" id="editor" data-title="<?= $isEditing ? 'Edit post' : 'New post' ?>">
            <?php if ($formError): ?><div class="alert alert-error"><?= e($formError) ?></div><?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="editor-grid" id="blogForm">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="blog_id" value="<?= e($editBlog['id'] ?? '') ?>">

                <div class="card">
                    <div class="field">
                        <label for="blog_title">Title</label>
                        <input type="text" id="blog_title" name="blog_title" class="input input-lg" required
                               value="<?= e($editBlog['title'] ?? '') ?>" placeholder="Give your post a clear, engaging title">
                    </div>

                    <div class="field">
                        <label for="blog_content">Content</label>
                        <div class="toolbar" role="toolbar" aria-label="Formatting">
                            <button type="button" data-fmt="h2" title="Heading">H2</button>
                            <button type="button" data-fmt="h3" title="Subheading">H3</button>
                            <button type="button" data-fmt="bold" title="Bold"><b>B</b></button>
                            <button type="button" data-fmt="italic" title="Italic"><i>I</i></button>
                            <button type="button" data-fmt="list" title="Bulleted list">• List</button>
                            <button type="button" data-fmt="quote" title="Quote">“ Quote</button>
                            <span class="toolbar-count" id="wordCount">0 words</span>
                        </div>
                        <textarea id="blog_content" name="blog_content" class="input textarea" required
                                  placeholder="Write your post. Leave a blank line between paragraphs."><?= e($editBlog['content'] ?? '') ?></textarea>
                        <p class="hint">Formatting: <code>## Heading</code> · <code>**bold**</code> · <code>*italic*</code> · <code>- list item</code> · <code>&gt; quote</code></p>
                    </div>

                    <div class="field">
                        <label>Images <span class="muted" id="imgCount">0 / <?= MAX_IMAGES ?></span></label>
                        <div class="dropzone" id="dropzone">
                            <p><strong>Drag &amp; drop images here</strong> or <button type="button" class="link-btn" id="browseBtn">browse</button></p>
                            <small>JPG, PNG, GIF or WebP · up to 5 MB each · the first image is the cover</small>
                            <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple hidden>
                        </div>
                        <div class="thumb-grid" id="thumbGrid">
                            <?php foreach (($editBlog['images'] ?? []) as $img): ?>
                                <div class="thumb">
                                    <img src="<?= e($img) ?>" alt="">
                                    <input type="hidden" name="keep_images[]" value="<?= e($img) ?>">
                                    <button type="button" class="thumb-remove" aria-label="Remove image">×</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <aside class="side-stack">
                    <div class="card">
                        <h3 class="card-title">Author</h3>
                        <div class="field">
                            <label for="writer_name">Writer name</label>
                            <input type="text" id="writer_name" name="writer_name" class="input" required
                                   value="<?= e($editBlog['writer_name'] ?? '') ?>" placeholder="e.g. Amina Wanjiru">
                        </div>
                        <div class="field">
                            <label for="writer_image">Writer photo</label>
                            <div class="author-row">
                                <img id="writerPreview" class="avatar-lg" src="<?= e($editBlog['writer_image'] ?? DEFAULT_AVATAR) ?>" alt="">
                                <input type="file" id="writer_image" name="writer_image" class="input" accept="image/*">
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <h3 class="card-title">Publish</h3>
                        <p class="muted small"><?= $isEditing ? 'Saving updates the live post immediately.' : 'The post goes live as soon as you publish.' ?></p>
                        <div class="stack">
                            <button type="submit" class="btn btn-primary btn-block"><?= $isEditing ? 'Save changes' : 'Publish post' ?></button>
                            <?php if ($isEditing): ?>
                                <a href="blog.php?id=<?= urlencode($editBlog['id']) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-block">View live post ↗</a>
                                <a href="admin.php#posts" class="btn btn-ghost btn-block">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </aside>
            </form>
        </section>

        <!-- ================= Newsletter ================= -->
        <section class="panel" id="email" data-title="Newsletter">
            <div class="card narrow">
                <h2>Send a promotional email</h2>
                <p class="muted">Goes to all <strong><?= (int)$totalSubscribers ?></strong> active subscribers. An unsubscribe link is added automatically.</p>
                <form method="POST" onsubmit="return confirm('Send this email to all <?= (int)$totalSubscribers ?> subscribers?');">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <div class="field">
                        <label for="promo_subject">Subject</label>
                        <input type="text" id="promo_subject" name="promo_subject" class="input" required placeholder="Email subject">
                    </div>
                    <div class="field">
                        <label for="promo_message">Message</label>
                        <textarea id="promo_message" name="promo_message" class="input textarea" rows="8" required placeholder="Write your message…"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Send to subscribers</button>
                </form>
            </div>
        </section>

        <!-- ================= Security ================= -->
        <section class="panel" id="security" data-title="Security">
            <div class="card narrow">
                <h2>Change password</h2>
                <form method="POST" action="change_password.php" autocomplete="off">
                    <div class="field">
                        <label for="current_password">Current password</label>
                        <input type="password" id="current_password" name="current_password" class="input" required>
                    </div>
                    <div class="field">
                        <label for="new_password">New password</label>
                        <input type="password" id="new_password" name="new_password" class="input" required>
                    </div>
                    <div class="field">
                        <label for="confirm_password">Confirm new password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="input" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Update password</button>
                </form>
            </div>
        </section>
    </div>
</div>

<script>
(function () {
    /* ---------- panel navigation ---------- */
    const panels = [...document.querySelectorAll('.panel')];
    const links  = [...document.querySelectorAll('[data-nav]')];
    const title  = document.getElementById('panelTitle');
    const sidebar = document.getElementById('sidebar');
    const initial = <?= json_encode($openPanel) ?>;

    function show(id) {
        if (!panels.some(p => p.id === id)) id = 'overview';
        panels.forEach(p => p.classList.toggle('active', p.id === id));
        links.forEach(a => a.classList.toggle('active', a.dataset.nav === id));
        title.textContent = document.getElementById(id).dataset.title;
        sidebar.classList.remove('open');
        window.scrollTo({ top: 0 });
    }
    window.addEventListener('hashchange', () => show(location.hash.slice(1)));
    show(initial || location.hash.slice(1) || 'overview');
    document.getElementById('menuBtn').addEventListener('click', () => sidebar.classList.toggle('open'));

    /* ---------- post filter ---------- */
    const filter = document.getElementById('postFilter');
    if (filter) filter.addEventListener('input', () => {
        const q = filter.value.trim().toLowerCase();
        document.querySelectorAll('#postList .post-row').forEach(r => {
            r.style.display = r.dataset.title.includes(q) ? '' : 'none';
        });
    });

    /* ---------- editor toolbar + word count ---------- */
    const ta = document.getElementById('blog_content');
    const wc = document.getElementById('wordCount');
    function count() {
        const n = ta.value.trim() ? ta.value.trim().split(/\s+/).length : 0;
        wc.textContent = n + ' words · ' + Math.max(1, Math.ceil(n / 200)) + ' min read';
    }
    ta.addEventListener('input', count); count();

    document.querySelectorAll('[data-fmt]').forEach(btn => btn.addEventListener('click', () => {
        const s = ta.selectionStart, e = ta.selectionEnd, sel = ta.value.slice(s, e);
        const f = btn.dataset.fmt;
        let out;
        if (f === 'bold')        out = '**' + (sel || 'bold text') + '**';
        else if (f === 'italic') out = '*' + (sel || 'italic text') + '*';
        else if (f === 'h2')     out = '\n\n## ' + (sel || 'Heading') + '\n\n';
        else if (f === 'h3')     out = '\n\n### ' + (sel || 'Subheading') + '\n\n';
        else if (f === 'list')   out = sel ? sel.split('\n').map(l => '- ' + l).join('\n') : '- List item';
        else                     out = sel ? sel.split('\n').map(l => '> ' + l).join('\n') : '> Quote';
        ta.setRangeText(out, s, e, 'end');
        ta.focus(); count();
    }));

    /* ---------- multi-image picker ---------- */
    const input = document.getElementById('images');
    const grid  = document.getElementById('thumbGrid');
    const drop  = document.getElementById('dropzone');
    const MAX = <?= MAX_IMAGES ?>, MAX_BYTES = 5 * 1024 * 1024;
    let files = [];

    function refresh() {
        const dt = new DataTransfer();
        files.forEach(f => dt.items.add(f.file));
        input.files = dt.files;
        grid.querySelectorAll('.thumb-badge').forEach(b => b.remove());
        const first = grid.querySelector('.thumb');
        if (first) { const b = document.createElement('span'); b.className = 'thumb-badge'; b.textContent = 'Cover'; first.appendChild(b); }
        document.getElementById('imgCount').textContent = grid.querySelectorAll('.thumb').length + ' / ' + MAX;
    }

    function add(list) {
        for (const file of list) {
            if (!file.type.startsWith('image/')) continue;
            if (file.size > MAX_BYTES) { alert(file.name + ' is larger than 5 MB.'); continue; }
            if (grid.querySelectorAll('.thumb').length >= MAX) { alert('A post can have at most ' + MAX + ' images.'); break; }
            if (files.some(f => f.file.name === file.name && f.file.size === file.size)) continue;

            const key = Math.random().toString(36).slice(2);
            files.push({ key, file });

            const tile = document.createElement('div');
            tile.className = 'thumb'; tile.dataset.key = key;
            const img = document.createElement('img'); img.src = URL.createObjectURL(file); img.alt = '';
            const x = document.createElement('button'); x.type = 'button'; x.className = 'thumb-remove'; x.textContent = '×'; x.setAttribute('aria-label', 'Remove image');
            tile.append(img, x);
            grid.appendChild(tile);
        }
        refresh();
    }

    grid.addEventListener('click', e => {
        const x = e.target.closest('.thumb-remove');
        if (!x) return;
        const tile = x.closest('.thumb');
        if (tile.dataset.key) files = files.filter(f => f.key !== tile.dataset.key);
        tile.remove();
        refresh();
    });

    document.getElementById('browseBtn').addEventListener('click', () => input.click());
    drop.addEventListener('click', e => { if (e.target === drop) input.click(); });
    input.addEventListener('change', () => { const picked = [...input.files]; add(picked); });
    ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('over'); }));
    drop.addEventListener('drop', e => add(e.dataTransfer.files));
    refresh();

    /* ---------- writer photo preview ---------- */
    document.getElementById('writer_image').addEventListener('change', e => {
        const f = e.target.files[0];
        if (f) document.getElementById('writerPreview').src = URL.createObjectURL(f);
    });
})();
</script>
</body>
</html>
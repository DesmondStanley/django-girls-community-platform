<?php
require __DIR__ . '/includes/bootstrap.php';

$stats = [
    'members'   => (int) q_val("SELECT COUNT(*) FROM users WHERE status = 'active'"),
    'events'    => (int) q_val('SELECT COUNT(*) FROM events'),
    'resources' => (int) q_val('SELECT COUNT(*) FROM resources'),
    'mentors'   => (int) q_val("SELECT COUNT(*) FROM users WHERE is_mentor = 1 AND status = 'active'"),
];
$next = q_one('SELECT * FROM events WHERE starts_at >= NOW() ORDER BY starts_at LIMIT 1');
$upcoming = q_all('SELECT * FROM events WHERE starts_at >= NOW() ORDER BY starts_at LIMIT 3');

$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container hero-inner">
        <div>
            <h1>Learn to code with a community that has your back</h1>
            <p class="lead"><?= e(ORG_TAGLINE) ?></p>
            <div class="hero-actions">
                <?php if (is_logged_in()): ?>
                    <a class="btn btn-accent" href="dashboard.php">Open your dashboard</a>
                    <a class="btn btn-light" href="events.php">Browse events</a>
                <?php else: ?>
                    <a class="btn btn-accent" href="register.php">Join for free</a>
                    <a class="btn btn-light" href="login.php">Log in</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($next): ?>
            <div class="ticket" aria-label="Next event">
                <div class="ticket-code"><?= icon('code') ?> Coming up next</div>
                <h3><?= e($next['title']) ?></h3>
                <span class="chip"><?= e(ucfirst($next['type'])) ?></span><span class="chip"><?= e($next['category']) ?></span>
                <hr class="ticket-rule">
                <div class="ticket-meta">
                    <div><?= icon('calendar') ?> <?= e(date('l, j F Y', strtotime($next['starts_at']))) ?></div>
                    <div><?= icon('clock') ?> <?= e(date('g:i A', strtotime($next['starts_at']))) ?></div>
                    <div><?= icon('pin') ?> <?= e($next['location']) ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="container">
    <div class="numbers">
        <div><strong><?= $stats['members'] ?></strong><span>Members</span></div>
        <div><strong><?= $stats['events'] ?></strong><span>Events and workshops</span></div>
        <div><strong><?= $stats['resources'] ?></strong><span>Learning resources</span></div>
        <div><strong><?= $stats['mentors'] ?></strong><span>Mentors</span></div>
    </div>
</div>

<section class="section">
    <div class="container about reveal">
        <div>
            <h2><?= e($ABOUT_HEADING) ?></h2>
            <?php foreach ($ABOUT_TEXT as $paragraph): ?>
                <p><?= e($paragraph) ?></p>
            <?php endforeach; ?>
        </div>
        <ul class="contact-list card">
            <?php foreach ($CONTACT as $item): ?>
                <li><?= icon($item['icon']) ?> <span><?= e($item['text']) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section section-alt">
    <div class="container">
        <div class="section-head reveal">
            <h2><?= e($SERVICES_HEADING) ?></h2>
            <p class="muted">Everything a new developer needs in one place.</p>
        </div>
        <div class="grid-3">
            <?php foreach ($SERVICES as $s): ?>
                <article class="card feature reveal">
                    <div class="icon-badge"><?= icon($s['icon']) ?></div>
                    <h3 style="margin-top:14px"><?= e($s['title']) ?></h3>
                    <p><?= e($s['text']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php if ($upcoming): ?>
<section class="section">
    <div class="container">
        <div class="section-head reveal"><h2>Upcoming sessions</h2></div>
        <div class="grid">
            <?php foreach ($upcoming as $ev): ?>
                <article class="card event-card reveal">
                    <div class="event-top">
                        <div class="date-block"><b><?= e(date('j', strtotime($ev['starts_at']))) ?></b><span><?= e(date('M', strtotime($ev['starts_at']))) ?></span></div>
                        <div><h3><?= e($ev['title']) ?></h3><span class="chip"><?= e(ucfirst($ev['type'])) ?></span></div>
                    </div>
                    <div class="event-meta"><div><?= icon('pin') ?> <?= e($ev['location']) ?></div></div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-alt">
    <div class="container">
        <div class="section-head reveal"><h2>Join in three steps</h2></div>
        <div class="steps">
            <div class="step reveal"><h3>Create your account</h3><p>Sign up with your name, email and a password. It takes less than a minute.</p></div>
            <div class="step reveal"><h3>Tell us what you love</h3><p>Pick your interests so your dashboard shows the events and lessons that fit you.</p></div>
            <div class="step reveal"><h3>Learn and connect</h3><p>Register for workshops, follow tutorials, join the forum and find a mentor.</p></div>
        </div>
    </div>
</section>

<?php if (!is_logged_in()): ?>
<section class="cta">
    <div class="container cta-inner">
        <h2>Ready to write your first line of code?</h2>
        <a class="btn btn-accent" href="register.php">Create your account</a>
    </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

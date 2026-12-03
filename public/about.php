<?php

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/footer.php';

$metrics = null;
try {
    $metrics = fetchMetrics(getDbConnection());
} catch (Throwable $e) {
    error_log('EduTricity about page: ' . $e->getMessage());
}

$team = [
    ['name' => 'Varish Sharma',  'role' => 'Project Head · Lead Author', 'branch' => 'CSE', 'year' => '2nd Year', 'photo' => 'varish.jpg',
     'remark' => 'The one who started it all and keeps the whole thing running.', 'lead' => true],
    ['name' => 'Yatish Singla',  'role' => 'Co-author', 'branch' => 'CSE', 'year' => '2nd Year', 'photo' => 'yatish.jpg',
     'remark' => 'Says "it works on my machine" after every single bug. Our project\'s official chaos engineer.', 'lead' => false],
    ['name' => 'Vinayak',        'role' => 'Co-author', 'branch' => 'CSE', 'year' => '2nd Year', 'photo' => 'vinayak.jpg',
     'remark' => 'Our project\'s motto, as per him: "KHAALI".', 'lead' => false],
];
function teamInitials(string $name): string
{
    $out = '';
    foreach (preg_split('/\s+/', trim($name)) ?: [] as $w) {
        $out .= strtoupper(substr($w, 0, 1));
    }
    return substr($out, 0, 2);
}

renderHeader('About us | EduTricity');
?>
<main class="page about">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="/index.php">Home</a> <span>/</span> <span aria-current="page">About us</span></nav>

    <section class="panel about-hero">
        <p class="eyebrow">About EduTricity</p>
        <h1>Making education choices in the Tricity easier to see.</h1>
        <p class="lead">EduTricity is a free education discovery and comparison platform for students and parents in Chandigarh, Mohali and Panchkula. Instead of hopping between dozens of websites, you can find schools, colleges, universities, coaching centres and skill-development institutes in one place and compare them side by side.</p>
        <?php if ($metrics !== null): ?>
            <div class="hero-metrics about-metrics" aria-label="Platform metrics">
                <div><strong><?= e($metrics['institutions']); ?></strong><span>Institutions listed</span></div>
                <div><strong><?= e($metrics['cities']); ?></strong><span>Cities</span></div>
                <div><strong><?= e($metrics['categories']); ?></strong><span>Categories</span></div>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Our mission</h2>
        <p>Choosing where to study is one of the biggest decisions a student makes, yet the information is scattered, inconsistent and often out of date. Our goal is simple: bring the essentials together in a clean, searchable place so that you can shortlist with confidence.</p>
    </section>

    <section>
        <div class="section-heading"><div><p class="eyebrow">What you can do</p><h2>Everything in one place</h2></div></div>
        <div class="grid about-grid">
            <article class="panel about-card">
                <span aria-hidden="true">🔎</span>
                <h3>Discover</h3>
                <p>Browse schools, colleges, universities, coaching institutes and skill-development centres across the Tricity.</p>
            </article>
            <article class="panel about-card">
                <span aria-hidden="true">🎯</span>
                <h3>Search &amp; filter</h3>
                <p>Search by name, city, category or course, and narrow the list by location and type.</p>
            </article>
            <article class="panel about-card">
                <span aria-hidden="true">⚖️</span>
                <h3>Compare</h3>
                <p>Pick up to three institutions and compare location, ownership, fees, programmes and more, side by side.</p>
            </article>
            <article class="panel about-card">
                <span aria-hidden="true">📚</span>
                <h3>Explore profiles</h3>
                <p>Open an institution's page for its programmes, fee information, NIRF details and, where available, placement figures.</p>
            </article>
            <article class="panel about-card">
                <span aria-hidden="true">➕</span>
                <h3>Suggest</h3>
                <p>Can't find an institution? Sign in and suggest it. Every suggestion is reviewed before anything is published.</p>
            </article>
        </div>
    </section>

    <section class="panel">
        <h2>How we handle information</h2>
        <ul class="plain-list">
            <li><strong>Collected from public sources.</strong> Fees, rankings and programme lists come from publicly available information such as NIRF data, institution websites and education listings.</li>
            <li><strong>We never make things up.</strong> If a detail is not known, we leave it out or mark it as not available rather than guessing.</li>
            <li><strong>Official links only when verified.</strong> We show an institution's website only when we are confident it is the official one.</li>
            <li><strong>Placements are extra context.</strong> Placement figures are supplementary and can differ between sources. EduTricity is about helping you discover and compare institutions, not ranking them by packages.</li>
            <li><strong>Always confirm.</strong> Fees and rankings change every year. Check with the institution before you decide or pay anything.</li>
        </ul>
    </section>

    <section class="panel">
        <h2>Where we cover</h2>
        <p>We focus on the three cities of the Chandigarh Tricity. A small number of nearby institutions outside the region are included for reference and are clearly marked <span class="badge accent">Outside Tricity</span>.</p>
        <div class="location-tags about-tags">
            <?php foreach (TRICITY_CITIES as $c): ?>
                <a href="/index.php?city=<?= e(urlencode($c)); ?>#institutions"><?= e($c); ?></a>
            <?php endforeach; ?>
        </div>
    </section>

    <section>
        <div class="section-heading"><div><p class="eyebrow">The team</p><h2>Meet the authors</h2></div></div>
        <div class="grid team-grid">
            <?php foreach ($team as $m): ?>
                <article class="panel team-card<?= $m['lead'] ? ' is-lead' : ''; ?>">
                    <div class="avatar" aria-hidden="true">
                        <span><?= e(teamInitials($m['name'])); ?></span>
                        <img src="/assets/img/team/<?= e($m['photo']); ?>" alt="<?= e($m['name']); ?>" loading="lazy" onerror="this.remove()">
                    </div>
                    <h3><?= e($m['name']); ?></h3>
                    <p class="team-role"><?= e($m['role']); ?></p>
                    <dl class="team-meta">
                        <div><dt>Branch</dt><dd><?= e($m['branch']); ?></dd></div>
                        <div><dt>Year</dt><dd><?= e($m['year']); ?></dd></div>
                    </dl>
                    <p class="team-remark">“<?= e($m['remark']); ?>”</p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel">
        <h2>Who we are</h2>
        <p>EduTricity is a student-built, collaborative project developed by computer science students, with the aim of making local education information easier for everyone to find. It is a work in progress, and we are adding institutions, details and photographs as we verify them.</p>
    </section>

    <section class="panel about-cta">
        <div>
            <h2>Help us improve</h2>
            <p>Spotted something missing or out of date? Tell us. Your suggestions make the directory better for the next student.</p>
        </div>
        <p class="gate-actions">
            <a class="primary-btn" href="/index.php#institutions">Browse institutions</a>
            <a class="ghost-btn dark-ghost" href="/index.php#suggest">Suggest an institution</a>
        </p>
    </section>
</main>
<?php renderFooter(); ?>

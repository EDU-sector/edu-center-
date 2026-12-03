<?php

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/footer.php';

$searchQuery = clip(trim((string) ($_GET['q'] ?? '')), 100);
$selectedCategory = clip(trim((string) ($_GET['category'] ?? '')), 100);
$selectedCity = clip(trim((string) ($_GET['city'] ?? '')), 100);

$categories = [];
$cities = [];
$institutions = [];
$metrics = ['institutions' => 0, 'cities' => 0, 'categories' => 0];
$dbError = false;

try {
    $pdo = getDbConnection();
    $categories = fetchCategoryNames($pdo);
    $cities = fetchCityNames($pdo);
    $institutions = fetchInstitutions($pdo, [
        'q' => $searchQuery,
        'category' => $selectedCategory,
        'city' => $selectedCity,
    ]);
    $metrics = fetchMetrics($pdo);
} catch (Throwable $e) {
    error_log('EduTricity index error: ' . $e->getMessage());
    $dbError = true;
}

// Suggestion form feedback (set by process-suggestion.php)
$old = $_SESSION['suggest_old'] ?? [];
unset($_SESSION['suggest_old']);

/** Build a directory URL keeping the other active filters. */
function directoryUrl(array $override = []): string
{
    global $searchQuery, $selectedCategory, $selectedCity;
    $params = array_merge(['q' => $searchQuery, 'category' => $selectedCategory, 'city' => $selectedCity], $override);
    $params = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
    return '/index.php' . ($params ? '?' . http_build_query($params) : '') . '#institutions';
}

$hasFilters = $searchQuery !== '' || $selectedCategory !== '' || $selectedCity !== '';

renderHeader('EduTricity | Discover institutions across the Tricity', ['home' => true]);
?>

<div class="layout">
    <aside class="sidebar" aria-label="Navigation and filters">
        <div>
            <p class="eyebrow">Explore</p>
            <h2>EduTricity</h2>
        </div>

        <nav class="side-nav" aria-label="Sidebar navigation">
            <a href="#institutions" data-scroll>Institutions</a>
            <a href="#popular" data-scroll>Popular</a>
            <a href="#compare" data-scroll>Compare</a>
            <a href="#faqs" data-scroll>FAQs</a>
            <a href="#suggest" data-scroll>Suggest</a>
        </nav>

        <div class="side-filter">
            <h3>Categories</h3>
            <?php foreach ($categories as $category): ?>
                <a href="<?= e(directoryUrl(['category' => $category === $selectedCategory ? '' : $category])); ?>"
                   class="<?= $category === $selectedCategory ? 'is-active' : ''; ?>"><?= e($category); ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($cities): ?>
        <div class="side-filter">
            <h3>Location</h3>
            <?php foreach ($cities as $city): ?>
                <a href="<?= e(directoryUrl(['city' => $city === $selectedCity ? '' : $city])); ?>"
                   class="<?= $city === $selectedCity ? 'is-active' : ''; ?>"><?= e($city); ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </aside>

    <main>
        <?php if ($dbError): ?>
            <div class="flash error" role="alert">The institution database could not be reached right now. Please check that MySQL is running and that the <code>DB_*</code> settings in <code>.env</code> are correct.</div>
        <?php endif; ?>

        <section class="panel hero" id="popular">
            <div class="hero-copy">
                <p class="eyebrow">Education discovery for the Tricity</p>
                <h1>Find the right place to learn and grow.</h1>
                <p>Explore schools, colleges, universities, coaching centres, and skill-development institutes across Chandigarh, Mohali, and Panchkula.</p>

                <div class="hero-actions">
                    <a href="#institutions" class="primary-btn" data-scroll>Explore institutions</a>
                    <a href="#compare" class="ghost-btn light-ghost" data-scroll>Compare options</a>
                </div>

                <div class="location-tags" aria-label="Supported locations">
                    <?php foreach (TRICITY_CITIES as $c): ?>
                        <a href="<?= e(directoryUrl(['city' => $c])); ?>"><?= e($c); ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="hero-metrics" aria-label="Platform metrics">
                <div><strong><?= e($metrics['institutions']); ?></strong><span>Institutions</span></div>
                <div><strong><?= e($metrics['cities']); ?></strong><span>Cities</span></div>
                <div><strong><?= e($metrics['categories']); ?></strong><span>Categories</span></div>
            </div>
        </section>

        <section>
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Explore by type</p>
                    <h2>Education categories</h2>
                </div>
            </div>

            <div class="grid sectors-grid">
                <?php foreach ($categories as $category): ?>
                    <a class="sector-card" href="<?= e(directoryUrl(['category' => $category])); ?>">
                        <span aria-hidden="true">🎓</span>
                        <h3><?= e($category); ?></h3>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="institutions">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Discovery</p>
                    <h2>Institutions</h2>
                    <?php if ($hasFilters && !$dbError): ?>
                        <p class="result-count"><?= count($institutions); ?> result<?= count($institutions) === 1 ? '' : 's'; ?>
                            <?php if ($searchQuery !== ''): ?> for “<?= e($searchQuery); ?>”<?php endif; ?>
                            <?php if ($selectedCategory !== ''): ?> · <?= e($selectedCategory); ?><?php endif; ?>
                            <?php if ($selectedCity !== ''): ?> · <?= e($selectedCity); ?><?php endif; ?>
                        </p>
                    <?php endif; ?>
                </div>
                <?php if ($hasFilters): ?>
                    <a href="/index.php#institutions" class="ghost-btn dark-ghost">Clear filters</a>
                <?php endif; ?>
            </div>

            <?php if ($institutions === []): ?>
                <div class="panel empty-state">
                    <p><?= $dbError ? 'Institutions cannot be loaded at the moment.' : 'No institutions match your current search.'; ?></p>
                </div>
            <?php else: ?>
                <form method="get" action="/compare.php" id="compare-form" data-compare-max="3">
                    <div class="institution-grid">
                        <?php foreach ($institutions as $institution): ?>
                            <?php $site = displayableWebsite($institution['website'] ?? null); ?>
                            <?php $img = safeImageSrc($institution['image_url'] ?? null); ?>
                            <article class="institution-card">
                                <a class="card-photo" href="/institution.php?id=<?= (int) $institution['id']; ?>" tabindex="-1" aria-hidden="true">
                                    <img src="<?= e($img ?? '/assets/img/placeholder-campus.svg'); ?>"
                                         alt="<?= e($img !== null ? (($institution['image_alt'] ?? '') !== '' ? $institution['image_alt'] : $institution['name'] . ' campus') : ''); ?>"
                                         width="600" height="375" loading="lazy" decoding="async" referrerpolicy="no-referrer"<?= $img !== null ? ' data-fallback' : ''; ?>>
                                </a>
                                <div class="card-body">
                                <div class="card-top">
                                    <span class="badge neutral"><?= e($institution['category']); ?></span>
                                    <?php if (!inTricity($institution['city'])): ?>
                                        <span class="badge accent">Outside Tricity</span>
                                    <?php endif; ?>
                                </div>
                                <h3><a class="card-link" href="/institution.php?id=<?= (int) $institution['id']; ?>"><?= e($institution['name']); ?></a></h3>
                                <p class="meta"><?= e($institution['city']); ?> · <?= e($institution['ownership']); ?></p>
                                <p class="card-desc"><?= isMissing($institution['description']) ? '<span class="na">No description yet.</span>' : e($institution['description']); ?></p>
                                <ul>
                                    <li>Fee range: <?= showValue($institution['fee_range']); ?></li>
                                    <?php if (!empty($institution['program_count'])): ?>
                                        <li><?= (int) $institution['program_count']; ?> programme<?= (int) $institution['program_count'] === 1 ? '' : 's'; ?> listed</li>
                                    <?php endif; ?>
                                    <?php if ($site): ?>
                                        <li><a href="<?= e($site); ?>" target="_blank" rel="noopener noreferrer">Official website</a></li>
                                    <?php endif; ?>
                                </ul>
                                <div class="card-actions">
                                    <a class="primary-btn small" href="/institution.php?id=<?= (int) $institution['id']; ?>">View details</a>
                                    <label class="compare-check">
                                        <input type="checkbox" name="ids[]" value="<?= (int) $institution['id']; ?>" data-name="<?= e($institution['name']); ?>">
                                        <span>Compare</span>
                                    </label>
                                </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <div class="compare-tray" id="compare-tray" hidden>
                        <div class="tray-info">
                            <strong id="tray-count">0 selected</strong>
                            <span id="tray-names"></span>
                        </div>
                        <div class="tray-actions">
                            <button type="button" class="ghost-btn dark-ghost" id="tray-clear">Clear</button>
                            <button type="submit" class="primary-btn" id="tray-go">Compare selected</button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </section>

        <section id="compare" class="panel compare-intro">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Compare</p>
                    <h2>Side-by-side overview</h2>
                </div>
            </div>
            <p>Tick <strong>Compare</strong> on up to three institutions above, then press <strong>Compare selected</strong> to see them side by side: location, category, ownership, fees, programmes and more. Anything we do not have shows as “Not available”.</p>
            <p><a href="#institutions" class="primary-btn" data-scroll>Choose institutions</a></p>
        </section>

        <section id="faqs">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">FAQ</p>
                    <h2>Frequently asked questions</h2>
                </div>
            </div>

            <div class="faq-list">
                <details open>
                    <summary>What is EduTricity?</summary>
                    <p>EduTricity helps students discover and compare educational institutions across the Chandigarh Tricity region.</p>
                </details>
                <details>
                    <summary>Which locations are covered?</summary>
                    <p>We focus on Chandigarh, Mohali, and Panchkula. A few nearby institutions outside the Tricity are included and marked “Outside Tricity”.</p>
                </details>
                <details>
                    <summary>What institutions can I find here?</summary>
                    <p>Schools, colleges, universities, coaching centres, and skill-development institutes.</p>
                </details>
                <details>
                    <summary>Can I suggest a missing institution?</summary>
                    <p>Yes. Sign in (or create a free account), then use the suggestion form below. Suggestions are reviewed before anything is published.</p>
                </details>
            </div>
        </section>

        <section id="suggest" class="panel">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Suggest</p>
                    <h2>Suggest an institution</h2>
                </div>
            </div>

            <?php renderFlash(); ?>

            <?php if (!isUser()): ?>
                <div class="signin-gate">
                    <p><strong>Sign in to suggest an institution.</strong> It keeps spam out and lets us follow up if we need more detail. Browsing and comparing never need an account.</p>
                    <p class="gate-actions">
                        <a class="primary-btn" href="/login.php?next=<?= e(rawurlencode('/index.php#suggest')); ?>">Sign in</a>
                        <a class="ghost-btn dark-ghost" href="/register.php?next=<?= e(rawurlencode('/index.php#suggest')); ?>">Create account</a>
                    </p>
                </div>
            <?php else: ?>
                <p class="muted">Signed in as <strong><?= e(currentUserName()); ?></strong>. Suggestions are reviewed before anything is published.</p>
            <form id="suggest-form" method="post" action="/process-suggestion.php" class="suggest-form">
                <?= csrfField(); ?>
                <div class="hp" aria-hidden="true">
                    <label>Leave this empty <input type="text" name="contact_me_by_fax_only" tabindex="-1" autocomplete="off"></label>
                </div>
                <div class="field-row">
                    <label>
                        Institution name
                        <input type="text" name="institution" maxlength="255" placeholder="Enter institution name" value="<?= e($old['institution'] ?? ''); ?>" required>
                    </label>
                    <label>
                        Location
                        <input type="text" name="location" maxlength="150" placeholder="Chandigarh, Mohali, Panchkula" value="<?= e($old['location'] ?? ''); ?>" required>
                    </label>
                </div>

                <label>
                    Details
                    <textarea name="details" rows="4" maxlength="2000" placeholder="Share the type of institution, courses, or other useful details"><?= e($old['details'] ?? ''); ?></textarea>
                </label>

                <button type="submit" class="primary-btn">Submit suggestion</button>
            </form>
            <?php endif; ?>
        </section>
    </main>
</div>

<?php renderFooter(); ?>

<?php
/**
 * VCMS Catalog View
 * Displays searchable catalog of videos wiht Title, Certificate, and Genre Filters.
 */

if (!defined('VCMS_APP')) {
    http_response_code(404);
    exit;
}

?>

<header class="hero mb-4">
    <div>
        <p class="eyebrow">THE VIDEO CLUB COLLECTION</p>
        <h1>A Good Night Starts<br>With A Great Fild.</h1>
        <p>Explore the shelves. Find your next favorite.</p>
    </div>
    <div class ="hero emblem" aria-hidden="true">
        PLAY<br><span>REWIND<br>REPEAT.</span>
    </div>
</header>

<form class="panel search-bar mb-4" method="get" action="index.php">
    <input type="hidden" name="page" value="catalog">

    <div class="flex-grow-1">
        <label class="form-label" for="q">Search the collection</label>
        <input class="form-control" id="q" name="q" placeholder="Search by title" maxlength="100" value="<?= e($_GET['q'] ?? '') ?>">
    </div>

    <div>
        <label class="form-label" for="certificate">Certificate</label>
        <select id="certificate" name="certificate" class="form-select">
            <option value=""> All certificates</option>
            <?php foreach (['G', 'PG', 'PG13', 'GA'] as $c): ?>
                <option <?= ($_GET['certificate'] ?? '') === $c ? 'selected' : '' ?>><?= e ($c) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div>
        <label class="form-label" for="genre">Genre</label>
        <select id="genre" name="genre" class="form-select">
            <option value="">All genres</option>
            <?php foreach (['Action', 'Comedy', 'Drama', 'Horror', 'Sci-Fi', 'General'] as $g): ?>
                <option <?= ($_GET['genre'] ?? '') === $g ? 'selected' : '' ?>><?= e ($g) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <button type="submit" class="btn btn-primary">Find a film</button>
    <a href="index.php?page=catalog" class="btn btn-outline-secondary">Reset</a>
</form>

<div class="row">
    <?php foreach (($rows ?? []) as $i => $v): ?>
        <div class="col-12 col-md-6 col-xl-4">
            <article class="film-card">
                <div class="film-art tome-<?= $i % 4 ?>" aria-hidden="true">
                    <span>VCMS COLLECTION</span>
                    <strong><?= e(substr($v['title'], 0, 1)) ?></strong>
                    <span><?= e(strtoupper($v['price_band'])) ?></span>
                </div>
                <div class="p-4">
                    <div class="d-flex gap-2 mb-3 flex-wrap">
                        <span class="pill"><?= e($v['certificate']) ?></span>
                        <span class="pill">Ages <?= e($v['min_age']) ?>+</span>
                        <?php if (!empty($v['genre'])): ?>
                            <span class="pill text-capitalize"><?= e($v['genre']) ?></span>
                        <?php endif; ?>
                    </div>
                    <h3 class="h5"><?= e($v['title']) ?></h3>
                    <p class="text-secondary"><?= e($v['price_band']) ?> &middot; $<?= number_format((float)$v['daily_rate'], 2) ?> / day</p>
                    <p class="stock <?= $v['available'] ? '' : 'empty-stock' ?>">
                        <?= e($v['available']) ?> <?= ((int) $v['available'] === 1) ? 'copy' : 'copies' ?> available
                    </p>
                    <p class="copy-ids mb-0">Available Copy IDS: <?= e($v['copy_ids'] ?: 'None') ?></p>
                </div>
            </article>
        </div>
    <?php endforeach; ?>

    <?php if (empty($rows)): ?>
        <div class="col-12">
            <div class="panel text-center py-5">
                <h3 class="h5">No matching films</h3>
                <p class="text-secondary mb-0">Try a different title, certificate, or genre filter. New installations need video titles and copies added by an administrator.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<p class="small text-secondary mt-3"> Availability is refreshed when you load or search this page and is checked again at checkout.</p>
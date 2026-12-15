<?php
require_once __DIR__ . '/config/config.php';

$types = ['house', 'apartment', 'penthouse', 'villa', 'commercial', 'office', 'plot'];

/* ---------- read + validate filters (all optional) ---------- */
$city      = val_str($_GET['city'] ?? '', 2, 60);
$purpose   = val_enum($_GET['purpose'] ?? '', ['sale', 'rent']);
$type      = val_enum($_GET['type'] ?? '', $types);
$minPrice  = val_num($_GET['min_price'] ?? null, 0, PHP_INT_MAX);
$maxPrice  = val_num($_GET['max_price'] ?? null, 0, PHP_INT_MAX);
$minSize   = val_num($_GET['min_size'] ?? null, 0, PHP_INT_MAX);
$minBeds   = val_num($_GET['beds'] ?? null, 0, 20);
$minBaths  = val_num($_GET['baths'] ?? null, 0, 20);
$q         = val_str($_GET['q'] ?? '', 2, 80);
$page      = val_num($_GET['page'] ?? 1, 1, 100000) ?: 1;
$perPage   = 9;

$where = [];
$args  = [];
if ($city !== null)     { $where[] = 'p.city LIKE ?';        $args[] = '%' . $city . '%'; }
if ($purpose !== null)  { $where[] = 'p.purpose = ?';        $args[] = $purpose; }
if ($type !== null)     { $where[] = 'p.type = ?';           $args[] = $type; }
if ($minPrice !== null) { $where[] = 'p.price >= ?';         $args[] = $minPrice; }
if ($maxPrice !== null) { $where[] = 'p.price <= ?';         $args[] = $maxPrice; }
if ($minSize !== null)  { $where[] = 'p.size >= ?';          $args[] = $minSize; }
if ($minBeds !== null)  { $where[] = 'p.beds >= ?';          $args[] = $minBeds; }
if ($minBaths !== null) { $where[] = 'p.baths >= ?';         $args[] = $minBaths; }
if ($q !== null)        { $where[] = '(p.title LIKE ? OR p.location LIKE ?)'; $args[] = '%' . $q . '%'; $args[] = '%' . $q . '%'; }
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

/* ---------- count + page (real database results) ---------- */
$total = (int)db()->prepare('SELECT COUNT(*) FROM properties p ' . $sqlWhere)->fetchColumn() === 0
    ? 0 : 0; /* placeholder replaced below — see executed statement */
$stCount = db()->prepare('SELECT COUNT(*) FROM properties p ' . $sqlWhere);
$stCount->execute($args);
$total = (int)$stCount->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$st = db()->prepare(
    'SELECT p.id, p.title, p.price, p.city, p.location, p.size, p.beds, p.baths, p.purpose, p.status, ph.filename
     FROM properties p
     LEFT JOIN photos ph ON ph.property_id = p.id AND ph.is_featured = 1
     ' . $sqlWhere . '
     ORDER BY p.created_at DESC
     LIMIT ' . $perPage . ' OFFSET ' . $offset
);
$st->execute($args);
$listings = $st->fetchAll();

/* query-string helper preserved (merges overrides into current filters) */
function qs(array $overrides = []): string
{
    $q = $_GET;
    foreach ($overrides as $k => $v) {
        if ($v === null || $v === '') unset($q[$k]); else $q[$k] = $v;
    }
    unset($q['page']);
    $s = http_build_query($q);
    return $s ? '?' . $s . '&' : '?';
}

render_header('Properties — Aurum Estates');
?>
<section class="section">
  <div class="section-head">
    <div><p class="eyebrow">Real results, straight from the database</p><h2>Properties</h2></div>
    <p class="meta"><?= $total ?> listing<?= $total === 1 ? '' : 's' ?> found</p>
  </div>

  <form class="search-card" method="get" action="properties.php" aria-label="Filter properties">
    <div class="field"><label for="f-city">City</label>
      <input id="f-city" name="city" type="text" value="<?= e($city ?? '') ?>" placeholder="e.g. Lahore"></div>
    <div class="field"><label for="f-purpose">Buy / Rent</label>
      <select id="f-purpose" name="purpose">
        <option value="">Any</option>
        <option value="sale" <?= $purpose === 'sale' ? 'selected' : '' ?>>Buy</option>
        <option value="rent" <?= $purpose === 'rent' ? 'selected' : '' ?>>Rent</option>
      </select></div>
    <div class="field"><label for="f-type">Type</label>
      <select id="f-type" name="type">
        <option value="">Any type</option>
        <?php foreach ($types as $t): ?>
          <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option>
        <?php endforeach; ?>
      </select></div>
    <div class="field"><label for="f-minp">Min price</label>
      <input id="f-minp" name="min_price" type="number" min="0" value="<?= e($minPrice !== null ? (string)$minPrice : '') ?>"></div>
    <div class="field"><label for="f-maxp">Max price</label>
      <input id="f-maxp" name="max_price" type="number" min="0" value="<?= e($maxPrice !== null ? (string)$maxPrice : '') ?>"></div>
    <div class="field"><label for="f-size">Min size (sq ft)</label>
      <input id="f-size" name="min_size" type="number" min="0" value="<?= e($minSize !== null ? (string)$minSize : '') ?>"></div>
    <div class="field"><label for="f-beds">Min bedrooms</label>
      <input id="f-beds" name="beds" type="number" min="0" max="20" value="<?= e($minBeds !== null ? (string)$minBeds : '') ?>"></div>
    <div class="field"><label for="f-baths">Min bathrooms</label>
      <input id="f-baths" name="baths" type="number" min="0" max="20" value="<?= e($minBaths !== null ? (string)$minBaths : '') ?>"></div>
    <div class="field"><label for="f-q">Keyword</label>
      <input id="f-q" name="q" type="text" value="<?= e($q ?? '') ?>" placeholder="Title or area"></div>
    <button class="btn btn-emerald" type="submit">Apply Filters</button>
  </form>

  <?php if (!$listings): ?>
    <div class="empty-state" style="margin-top:1.6rem">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
      <h3>No properties match your filters</h3>
      <p>Try widening the price range or clearing a filter or two.</p>
      <a class="btn btn-outline" href="properties.php">Clear all filters</a>
    </div>
  <?php else: ?>
    <div class="card-grid" style="margin-top:1.6rem">
      <?php foreach ($listings as $p) echo property_card($p); ?>
    </div>
    <?php if ($pages > 1): ?>
      <nav class="pagination" aria-label="Pagination" style="display:flex;gap:.5rem;justify-content:center;margin-top:2rem">
        <?php for ($i = 1; $i <= $pages; $i++): if ($i == 1 || $i == $pages || abs($i - $page) <= 1): ?>
          <a class="btn <?= $i === $page ? 'btn-emerald' : 'btn-outline' ?>"
             href="properties.php?<?= e(http_build_query(array_merge($_GET, ['page' => $i]))) ?>"><?= $i ?></a>
        <?php elseif (abs($i - $page) == 2): ?><span class="meta">…</span><?php endif; endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
<?php render_footer(); ?>
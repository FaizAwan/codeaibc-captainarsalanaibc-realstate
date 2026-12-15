<?php
require_once __DIR__ . '/config/config.php';

$id = val_num($_GET['id'] ?? null, 1, PHP_INT_MAX);
if ($id === null) { flash_set('error', 'Property not found.'); redirect('properties.php'); }

$st = db()->prepare(
    'SELECT p.*, u.name AS owner_name, u.email AS owner_email
     FROM properties p JOIN users u ON u.id = p.owner_id
     WHERE p.id = ?'
);
$st->execute([$id]);
$p = $st->fetch();
if (!$p) { flash_set('error', 'Property not found.'); redirect('properties.php'); }

$ph = db()->prepare('SELECT id, filename, is_featured FROM photos WHERE property_id = ? ORDER BY is_featured DESC, id ASC');
$ph->execute([$id]);
$photos = $ph->fetchAll();

$u = auth();
$isOwner = $u && ((int)$u['id'] === (int)$p['owner_id'] || $u['role'] === 'agent');

render_header((($p['purpose'] ?? '') === 'rent' ? 'For Rent: ' : 'For Sale: ') . (string)$p['title']);
?>
<section class="section">
  <p class="meta" style="margin-bottom:1rem"><a href="properties.php">← Back to properties</a></p>

  <div data-gallery>
    <?php if ($photos): ?>
      <div class="gallery-main">
        <img src="<?= e(photo_url($photos[0]['filename'])) ?>" alt="<?= e((string)$p['title']) ?> — main photograph" width="1200" height="675" fetchpriority="high">
      </div>
      <?php if (count($photos) > 1): ?>
        <div class="thumbs">
          <?php foreach ($photos as $i => $phRow): ?>
            <button type="button" aria-label="View photo <?= $i + 1 ?> of <?= count($photos) ?>">
              <img src="<?= e(photo_url($phRow['filename'])) ?>" alt="<?= e((string)$p['title']) ?> — photo <?= $i + 1 ?>" loading="lazy" width="300" height="225">
            </button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p class="meta" style="margin-top:.5rem"><?= count($photos) ?> photo<?= count($photos) === 1 ? '' : 's' ?> — click any image to view full screen</p>
    <?php else: ?>
      <div class="gallery-main"><img src="<?= e(photo_url(null)) ?>" alt="<?= e((string)$p['title']) ?> — representative photograph" width="1200" height="675"></div>
    <?php endif; ?>
  </div>

  <div style="display:grid;gap:2rem;grid-template-columns:1fr;margin-top:2rem" class="detail-grid">
    <div>
      <p class="price" style="font-size:1.5rem"><?= e(pkr((float)$p['price'])) . (($p['purpose'] ?? '') === 'rent' ? ' / month' : '') ?></p>
      <h2 style="font-family:'Playfair Display',serif;color:var(--emerald);margin:.3rem 0"><?= e((string)$p['title']) ?></h2>
      <p class="meta"><?= e((string)$p['location']) ?>, <?= e((string)$p['city']) ?> · <?= ucfirst((string)$p['type']) ?> · <?= ucfirst((string)$p['status']) ?></p>

      <ul class="specs" style="font-size:1rem;margin:1.2rem 0">
        <li><strong><?= (int)$p['beds'] ?></strong> Bedrooms</li>
        <li><strong><?= (int)$p['baths'] ?></strong> Bathrooms</li>
        <li><strong><?= (int)$p['size'] ?></strong> sq ft</li>
      </ul>

      <h3 style="color:var(--emerald)">About this property</h3>
      <p style="line-height:1.7;color:var(--charcoal)"><?= nl2br(e((string)($p['description'] ?? 'Contact the agent for full details about this property.'))) ?></p>
    </div>

    <aside>
      <div class="agent-card">
        <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$p['owner_name'], 0, 1))) ?></span>
        <h3><?= e((string)$p['owner_name']) ?></h3>
        <p>Listed by · <a href="mailto:<?= e((string)$p['owner_email']) ?>"><?= e((string)$p['owner_email']) ?></a></p>
      </div>

      <div style="display:grid;gap:.7rem;margin-top:1.2rem">
        <a class="btn btn-gold" href="inquiry_form.php?id=<?= (int)$p['id'] ?>">Send Inquiry</a>
        <a class="btn btn-emerald" href="visit_form.php?id=<?= (int)$p['id'] ?>">Book a Site Visit</a>
        <?php if ($isOwner): ?>
          <a class="btn btn-outline" href="property_form.php?id=<?= (int)$p['id'] ?>">Edit Property &amp; Photos</a>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</section>
<?php render_footer(); ?>
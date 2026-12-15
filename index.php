<?php
require_once __DIR__ . '/config/config.php';

/* Featured + latest listings (real data, featured photo joined when present) */
$featured = db()->query(
    'SELECT p.id, p.title, p.price, p.city, p.location, p.size, p.beds, p.baths, p.purpose, p.status, ph.filename
     FROM properties p
     LEFT JOIN photos ph ON ph.property_id = p.id AND ph.is_featured = 1
     ORDER BY p.created_at DESC LIMIT 3'
)->fetchAll();

$latest = db()->query(
    'SELECT p.id, p.title, p.price, p.city, p.location, p.size, p.beds, p.baths, p.purpose, p.status, ph.filename
     FROM properties p
     LEFT JOIN photos ph ON ph.property_id = p.id AND ph.is_featured = 1
     ORDER BY p.id DESC LIMIT 6'
)->fetchAll();

$cities = db()->query(
    'SELECT city, COUNT(*) AS n FROM properties GROUP BY city ORDER BY n DESC LIMIT 6'
)->fetchAll();

$agents = db()->query(
    "SELECT id, name, email FROM users WHERE role = 'agent' ORDER BY id LIMIT 3"
)->fetchAll();

$cityPhotos = [
    'Lahore'     => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?auto=format&fit=crop&w=900&q=80',
    'Karachi'    => 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=900&q=80',
    'Islamabad'  => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=80',
    'Rawalpindi' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80',
    'Multan'     => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=80',
    'Faisalabad' => 'https://images.unsplash.com/photo-1560448204-e02f00c336c4?auto=format&fit=crop&w=900&q=80',
];

$testimonials = [
    ['Aurum Estates found us a villa in DHA within two weeks. The site visits were effortless and the agent was honest about every detail.', 'Bilal & Ayesha Raza', 'Homeowners, Lahore'],
    ['As an overseas buyer I needed agents I could trust. Verified photos, clear pricing in PKR and regular updates — excellent service.', 'Faisal Khan', 'Investor, Dubai'],
    ['Listing my apartment took minutes and the inquiries came in the same day. The dashboard makes managing everything simple.', 'Sana Malik', 'Property Owner, Islamabad'],
];

render_header('Aurum Estates — Find Your Perfect Property');
?>

<section class="hero">
  <div class="hero-media">
    <img src="<?= e(HERO_PHOTO) ?>" alt="Luxury modern villa with swimming pool at dusk" width="2000" height="1200" fetchpriority="high">
  </div>
  <div class="hero-inner">
    <h1>Find Your <em>Perfect Property</em></h1>
    <p>Premium homes, apartments and commercial spaces across Pakistan — verified listings, trusted agents, effortless visits.</p>
    <form class="search-card" action="properties.php" method="get" aria-label="Property search">
      <div class="field">
        <label for="s-city">City</label>
        <input id="s-city" name="city" type="text" placeholder="e.g. Lahore" maxlength="60">
      </div>
      <div class="field">
        <label for="s-purpose">Looking to</label>
        <select id="s-purpose" name="purpose">
          <option value="sale">Buy</option>
          <option value="rent">Rent</option>
        </select>
      </div>
      <div class="field">
        <label for="s-type">Property type</label>
        <select id="s-type" name="type">
          <option value="">Any type</option>
          <option value="house">House</option>
          <option value="apartment">Apartment</option>
          <option value="penthouse">Penthouse</option>
          <option value="villa">Villa</option>
          <option value="commercial">Commercial</option>
          <option value="office">Office</option>
          <option value="plot">Plot</option>
        </select>
      </div>
      <div class="field">
        <label for="s-max">Max price (PKR)</label>
        <input id="s-max" name="max_price" type="number" min="0" step="100000" placeholder="Any">
      </div>
      <button class="btn btn-gold" type="submit">Search</button>
    </form>
  </div>
</section>

<section class="section" aria-labelledby="cats-h">
  <div class="section-head"><div><p class="eyebrow">Explore</p><h2 id="cats-h">I want to…</h2></div></div>
  <div class="category-grid">
    <a class="category-card" href="properties.php?purpose=sale">
      <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=80" alt="Modern family house exterior" loading="lazy" width="900" height="675"><span>Buy a Home</span>
    </a>
    <a class="category-card" href="properties.php?purpose=rent">
      <img src="https://images.unsplash.com/photo-1560448204-e02f00c336c4?auto=format&fit=crop&w=900&q=80" alt="Bright modern apartment living room" loading="lazy" width="900" height="675"><span>Rent a Place</span>
    </a>
    <a class="category-card" href="<?= auth() && in_array(auth()['role'], ['owner', 'agent'], true) ? 'property_form.php' : 'register.php' ?>">
      <img src="https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80" alt="Luxury house with manicured garden" loading="lazy" width="900" height="675"><span>Sell / List Property</span>
    </a>
  </div>
</section>

<section class="section" aria-labelledby="feat-h">
  <div class="section-head"><div><p class="eyebrow">Handpicked</p><h2 id="feat-h">Featured Properties</h2></div><a class="btn btn-outline" href="properties.php">View All</a></div>
  <?php if (!$featured): ?>
    <div class="empty-state">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>
      <h3>No properties yet</h3><p>Listings will appear here as soon as owners publish them.</p>
    </div>
  <?php else: ?>
    <div class="card-grid"><?php foreach ($featured as $p) echo property_card($p); ?></div>
  <?php endif; ?>
</section>

<section class="section" aria-labelledby="latest-h">
  <div class="section-head"><div><p class="eyebrow">Fresh on the market</p><h2 id="latest-h">Latest Listings</h2></div></div>
  <?php if (!$latest): ?>
    <div class="empty-state"><h3>Nothing here yet</h3><p>New listings show up first on this page.</p></div>
  <?php else: ?>
    <div class="card-grid"><?php foreach ($latest as $p) echo property_card($p); ?></div>
  <?php endif; ?>
</section>

<section class="section" aria-labelledby="cities-h">
  <div class="section-head"><div><p class="eyebrow">Where we operate</p><h2 id="cities-h">Popular Cities</h2></div></div>
  <?php if (!$cities): ?>
    <div class="empty-state"><h3>No cities to show</h3><p>Once properties are listed, their cities appear here.</p></div>
  <?php else: ?>
    <div class="city-grid">
      <?php foreach ($cities as $c):
        $img = $cityPhotos[$c['city']] ?? FALLBACK_PHOTOS[crc32($c['city']) % count(FALLBACK_PHOTOS)]; ?>
        <a class="city-card" href="properties.php?city=<?= urlencode($c['city']) ?>">
          <img src="<?= e($img) ?>" alt="Properties in <?= e($c['city']) ?>" loading="lazy" width="600" height="450">
          <span><?= e($c['city']) ?><small><?= (int)$c['n'] ?> listing<?= $c['n'] == 1 ? '' : 's' ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="section" aria-labelledby="agents-h">
  <div class="section-head"><div><p class="eyebrow">Verified professionals</p><h2 id="agents-h">Trusted Agents</h2></div></div>
  <?php if (!$agents): ?>
    <div class="empty-state"><h3>Agents coming soon</h3><p>Our verified agent team will be listed here.</p></div>
  <?php else: ?>
    <div class="agent-grid">
      <?php foreach ($agents as $a):
        $ini = '';
        foreach (explode(' ', trim($a['name'])) as $w) { if ($w !== '') $ini .= mb_strtoupper($w[0]); if (strlen($ini) >= 2) break; } ?>
        <div class="agent-card">
          <span class="avatar" aria-hidden="true"><?= e($ini) ?></span>
          <h3><?= e($a['name']) ?></h3>
          <p><?= e($a['email']) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="section" aria-labelledby="test-h">
  <div class="section-head"><div><p class="eyebrow">Client stories</p><h2 id="test-h">What Our Clients Say</h2></div></div>
  <div class="testimonial-grid">
    <?php foreach ($testimonials as $t): ?>
      <div class="testimonial-card">
        <blockquote>“<?= e($t[0]) ?>”</blockquote>
        <cite><?= e($t[1]) ?> — <?= e($t[2]) ?></cite>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<?php render_footer(); ?>
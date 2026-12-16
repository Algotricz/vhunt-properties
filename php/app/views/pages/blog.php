<?php
ob_start();
?>
<section class="section"> <div class="container grid grid--3"> <?php foreach (blog_posts() as $i => $p): ?><a class="post card" href="/blog/<?= e($p['id']) ?>" data-reveal="<?= $i ?>"> <div class="post__meta"><span class="badge"><?= e($p['category']) ?></span><time datetime="<?= e(iso_datetime($p['pubDate'])) ?>"><?= e(date_short($p['pubDate'])) ?></time></div> <h2><?= e($p['title']) ?></h2> <p><?= e($p['description']) ?></p> <span class="post__more"><?= $p['readMinutes'] ?> min read <?= icon('arrow', 16) ?></span> </a><?php endforeach; ?> </div> </section>
<?php
render_page([
  'title' => 'Land Buying Guide for Kanyakumari & Tamil Nadu | V Hunt Properties',
  'description' => 'Plain-language guides for land and house buyers — cents to square feet, plot price calculation, documents to check and more.',
  'schema' => [breadcrumbs([['label' => 'Buyer guide', 'href' => '/blog']])],
  'page' => 'pg-blog',
], page_hero('Land buying, explained simply', 'Practical guides to help you buy land and homes in Kanyakumari with confidence.', [['label' => 'Buyer guide']], 'Buyer guide') . ' ' . ob_get_clean());

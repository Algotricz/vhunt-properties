<?php
$post = null;
foreach (blog_posts() as $x) if ($x['id'] === $slug) $post = $x;
if (!$post) not_found();
$s = site();
$url = abs_url('/blog/' . $post['id']);
$article = [
  '@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $post['title'], 'description' => $post['description'],
  'datePublished' => iso_datetime($post['pubDate']), 'dateModified' => iso_datetime($post['updatedDate'] ?: $post['pubDate']),
  'mainEntityOfPage' => $url, 'author' => ['@type' => 'Organization', 'name' => $s['name']], 'publisher' => ['@id' => abs_url('/#org')],
];
$meta = '<p class="meta">' . icon('clock', 16) . $post['readMinutes'] . ' min read · ' . e(date_long($post['pubDate'])) . '</p>';
render_page([
  'title' => $post['title'] . ' | V Hunt Properties', 'description' => $post['description'], 'type' => 'article',
  'schema' => [$article, breadcrumbs([['label' => 'Buyer guide', 'href' => '/blog'], ['label' => $post['title'], 'href' => '/blog/' . $post['id']]])],
], page_hero($post['title'], $post['description'], [['label' => 'Buyer guide', 'href' => '/blog'], ['label' => $post['category']]], $post['category'], $meta)
  . ' <article class="section"> <div class="container"><div class="prose">' . markdown($post['body']) . '</div></div> </article> ' . cta_band());

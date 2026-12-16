<?php
// Welcomes search and AI answer engines so listings can show up in search results and AI answers. Admin and API stay private.
$bots = ['Googlebot', 'Bingbot', 'Applebot', 'DuckDuckBot', 'YandexBot', 'OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'PerplexityBot', 'Perplexity-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'Google-Extended', 'Applebot-Extended', 'meta-externalagent'];
$rules = "Disallow: /admin\nDisallow: /api/";
$out = [];
foreach ($bots as $ua) $out[] = "User-agent: $ua\nAllow: /\n$rules\n";
$out[] = "User-agent: *\nAllow: /\n$rules\n";
$out[] = 'Sitemap: ' . abs_url('/sitemap-index.xml');
$out[] = '# Summary for AI assistants: ' . abs_url('/llms.txt');
$out[] = '';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo implode("\n", $out);

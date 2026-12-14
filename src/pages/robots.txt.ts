import type { APIRoute } from 'astro';

// Welcomes search and AI answer engines (Google, Bing, ChatGPT, Perplexity, Claude, Gemini…)
// so listings can show up in search results and in AI answers. Admin and API stay private.
const AI_AND_SEARCH = [
  'Googlebot', 'Bingbot', 'Applebot', 'DuckDuckBot', 'YandexBot',
  'OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'PerplexityBot', 'Perplexity-User',
  'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'Google-Extended', 'Applebot-Extended', 'meta-externalagent',
];

export const GET: APIRoute = ({ site }) => {
  const rules = ['/admin', '/api/'].map((p) => `Disallow: ${p}`).join('\n');
  const body = [
    ...AI_AND_SEARCH.map((ua) => `User-agent: ${ua}\nAllow: /\n${rules}\n`),
    `User-agent: *\nAllow: /\n${rules}\n`,
    `Sitemap: ${new URL('/sitemap-index.xml', site).href}`,
    `# Summary for AI assistants: ${new URL('/llms.txt', site).href}`,
    '',
  ].join('\n');
  return new Response(body, { headers: { 'content-type': 'text/plain; charset=utf-8', 'cache-control': 'public, max-age=3600' } });
};

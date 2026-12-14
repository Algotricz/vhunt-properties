/**
 * Email + password sign-in for the admin panel (/admin).
 *
 * Sveltia CMS opens this page in a popup (backend.base_url + auth_endpoint).
 * After a correct email/password, the popup hands the CMS a GitHub token that
 * lives only in the hosting environment, using the standard Decap/Sveltia
 * "authorizing:github" → "authorization:github:success:{token}" handshake.
 * Admins never need a GitHub account.
 *
 * Env vars:
 *   ADMIN_EMAIL           team@vhunt.com
 *   ADMIN_PASSWORD_HASH   pbkdf2$<iterations>$<saltB64>$<hashB64>  (make one: node scripts/hash-password.mjs)
 *   CMS_GITHUB_TOKEN      fine-grained GitHub token: repo Algotricz/vhunt-properties, Contents read & write
 *   ALLOWED_ORIGINS       optional extra admin origins, comma-separated (the site's own origin is always allowed)
 *
 * The password itself is never stored anywhere — only its salted PBKDF2 hash.
 */

const attempts = new Map(); // best-effort per-instance throttle
const WINDOW_MS = 15 * 60 * 1000;
const MAX_FAILS = 8;

const enc = new TextEncoder();
const b64 = (buf) => btoa(String.fromCharCode(...new Uint8Array(buf)));
const fromB64 = (s) => Uint8Array.from(atob(s), (c) => c.charCodeAt(0));

export async function hashPassword(password, iterations = 100000, salt = crypto.getRandomValues(new Uint8Array(16))) {
  const key = await crypto.subtle.importKey('raw', enc.encode(password), 'PBKDF2', false, ['deriveBits']);
  const bits = await crypto.subtle.deriveBits({ name: 'PBKDF2', hash: 'SHA-256', salt, iterations }, key, 256);
  return `pbkdf2$${iterations}$${b64(salt)}$${b64(bits)}`;
}

async function verifyPassword(password, stored) {
  const [scheme, iter, salt, hash] = String(stored || '').split('$');
  if (scheme !== 'pbkdf2' || !iter || !salt || !hash) return false;
  const candidate = await hashPassword(password, Number(iter), fromB64(salt));
  return timingSafeEqual(candidate, stored);
}

function timingSafeEqual(a, b) {
  const x = enc.encode(a);
  const y = enc.encode(b);
  let diff = x.length ^ y.length;
  for (let i = 0; i < Math.max(x.length, y.length); i++) diff |= (x[i] || 0) ^ (y[i] || 0);
  return diff === 0;
}

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

function throttled(ip) {
  const now = Date.now();
  const list = (attempts.get(ip) || []).filter((t) => now - t < WINDOW_MS);
  attempts.set(ip, list);
  return list.length >= MAX_FAILS;
}
const recordFail = (ip) => attempts.set(ip, [...(attempts.get(ip) || []), Date.now()]);

const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

function page({ error = '', email = '', handshake = null }) {
  const body = handshake
    ? `<div class="card"><img src="/brand/logo.png" alt="V Hunt Properties" class="logo"><h1>Signed in</h1><p class="sub">Opening the admin panel…</p></div>
       <script>
         (function () {
           var allowed = ${JSON.stringify(handshake.allowed)};
           var msg = ${JSON.stringify(handshake.message)};
           function onMessage(e) {
             if (e.source !== window.opener || allowed.indexOf(e.origin) === -1 || e.data !== 'authorizing:github') return;
             window.removeEventListener('message', onMessage);
             window.opener.postMessage(msg, e.origin);
             setTimeout(function () { window.close(); }, 300);
           }
           window.addEventListener('message', onMessage);
           if (window.opener) {
             allowed.forEach(function (o) { try { window.opener.postMessage('authorizing:github', o); } catch (err) {} });
           } else {
             document.querySelector('.sub').textContent = 'Please open the admin panel at /admin and sign in from there.';
           }
         })();
       </script>`
    : `<form class="card" method="post" autocomplete="on">
         <img src="/brand/logo.png" alt="V Hunt Properties" class="logo">
         <h1>Admin sign in</h1>
         <p class="sub">Manage properties, photos and site content.</p>
         ${error ? `<p class="err" role="alert">${esc(error)}</p>` : ''}
         <label for="email">Email</label>
         <input id="email" name="email" type="email" required autocomplete="username" value="${esc(email)}" autofocus>
         <label for="password">Password</label>
         <div class="pw"><input id="password" name="password" type="password" required autocomplete="current-password"><button type="button" aria-label="Show password" onclick="var i=document.getElementById('password');i.type=i.type==='password'?'text':'password'">Show</button></div>
         <button type="submit" class="go">Sign in</button>
       </form>`;
  return `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Admin sign in · V Hunt Properties</title><link rel="icon" href="/favicon-32.png">
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:1.5rem;font:16px/1.6 system-ui,-apple-system,'Segoe UI',sans-serif;color:#0f1a2b;background:#f7f6f2}
.card{width:min(100%,380px);background:#fff;border:1px solid #eeece6;border-radius:20px;padding:2rem;box-shadow:0 30px 60px -40px rgba(8,38,69,.45)}
.logo{display:block;width:150px;height:auto;margin:0 auto 1.25rem}
h1{margin:0;font:600 1.5rem/1.2 Georgia,serif;text-align:center}.sub{margin:.35rem 0 1.5rem;text-align:center;color:#6b7587;font-size:.92rem}
label{display:block;font-weight:600;font-size:.82rem;margin:0 0 .35rem}
input{width:100%;min-height:48px;padding:.7rem .9rem;margin-bottom:1rem;border:1px solid #dedbd2;border-radius:12px;font:inherit}
input:focus{outline:none;border-color:#082645;box-shadow:0 0 0 4px rgba(8,38,69,.08)}
.pw{position:relative}.pw input{padding-right:4.2rem}.pw button{position:absolute;right:.4rem;top:.4rem;height:40px;padding:0 .8rem;border:0;border-radius:9px;background:#f7f6f2;color:#082645;font:600 .8rem system-ui;cursor:pointer}
.go{width:100%;min-height:50px;border:0;border-radius:999px;background:#082645;color:#fff;font:600 1rem system-ui;cursor:pointer;margin-top:.25rem}.go:hover{background:#0d3561}
.err{background:#fef3f2;color:#b42318;border:1px solid #fecdca;padding:.6rem .8rem;border-radius:10px;font-size:.88rem}
</style></head><body>${body}</body></html>`;
}

const html = (status, body) =>
  new Response(body, {
    status,
    headers: {
      'content-type': 'text/html; charset=utf-8',
      'cache-control': 'no-store',
      'x-frame-options': 'DENY',
      'referrer-policy': 'same-origin', // keeps the Origin header on the login POST
      'x-robots-tag': 'noindex',
    },
  });

export async function handleCmsAuth(request, env = {}) {
  const url = new URL(request.url);
  const configured = env.ADMIN_EMAIL && env.ADMIN_PASSWORD_HASH && env.CMS_GITHUB_TOKEN;
  if (!configured) return html(503, page({ error: 'Admin sign-in is not set up yet. Ask the developer to add ADMIN_EMAIL, ADMIN_PASSWORD_HASH and CMS_GITHUB_TOKEN.' }));

  if (request.method === 'GET') return html(200, page({}));
  if (request.method !== 'POST') return new Response('Method not allowed', { status: 405 });

  // Only accept form posts from this page (blocks cross-site login attempts)
  const origin = request.headers.get('origin');
  if (origin && origin !== url.origin) return html(403, page({ error: 'Invalid request.' }));

  const ip = request.headers.get('cf-connecting-ip') || (request.headers.get('x-forwarded-for') || '').split(',')[0].trim() || 'unknown';
  if (throttled(ip)) return html(429, page({ error: 'Too many attempts. Please wait 15 minutes and try again.' }));

  let email = '';
  let password = '';
  try {
    const form = await request.formData();
    email = String(form.get('email') || '').trim().toLowerCase().slice(0, 200);
    password = String(form.get('password') || '').slice(0, 200);
  } catch {
    return html(400, page({ error: 'Invalid request.' }));
  }

  const emailOk = timingSafeEqual(email, String(env.ADMIN_EMAIL).trim().toLowerCase());
  const passOk = await verifyPassword(password, env.ADMIN_PASSWORD_HASH);
  if (!emailOk || !passOk) {
    recordFail(ip);
    await sleep(700);
    return html(401, page({ error: 'Incorrect email or password.', email }));
  }

  const allowed = [url.origin, ...String(env.ALLOWED_ORIGINS || '').split(',').map((s) => s.trim()).filter(Boolean)];
  const message = `authorization:github:success:${JSON.stringify({ provider: 'github', token: env.CMS_GITHUB_TOKEN })}`;
  return html(200, page({ handshake: { allowed: [...new Set(allowed)], message } }));
}

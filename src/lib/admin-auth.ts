/**
 * Admin sign-in for /admin. Email (ADMIN_EMAIL) + one shared password (ADMIN_PASSWORD) and a
 * signed, HttpOnly session cookie (SESSION_SECRET). All three are Cloudflare settings.
 */
export const COOKIE = 'vh_admin';
const DAYS = 30;
const enc = new TextEncoder();

const b64url = (buf: ArrayBuffer) =>
  btoa(String.fromCharCode(...new Uint8Array(buf))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

async function sign(secret: string, msg: string) {
  const key = await crypto.subtle.importKey('raw', enc.encode(secret), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']);
  return b64url(await crypto.subtle.sign('HMAC', key, enc.encode(msg)));
}

// Compares two strings without leaking where they differ.
async function sameText(a: string, b: string) {
  const [x, y] = await Promise.all([a, b].map((s) => crypto.subtle.digest('SHA-256', enc.encode(s))));
  const ua = new Uint8Array(x), ub = new Uint8Array(y);
  let diff = 0;
  for (let i = 0; i < ua.length; i++) diff |= ua[i] ^ ub[i];
  return diff === 0;
}

export type AdminEnv = { ADMIN_EMAIL?: string; ADMIN_PASSWORD?: string; SESSION_SECRET?: string; DB?: D1Database; MEDIA?: R2Bucket };

export const configured = (env: AdminEnv) => Boolean(env.ADMIN_PASSWORD && env.SESSION_SECRET && env.SESSION_SECRET.length >= 16);

// Checks email (when ADMIN_EMAIL is set) and password. Both are always compared, so timing reveals nothing.
export async function checkLogin(env: AdminEnv, email: string, password: string) {
  if (!configured(env)) return false;
  const wantEmail = (env.ADMIN_EMAIL || '').trim().toLowerCase();
  const [emailOk, passOk] = await Promise.all([
    sameText(email.trim().toLowerCase(), wantEmail || email.trim().toLowerCase()),
    sameText(password, env.ADMIN_PASSWORD!),
  ]);
  return emailOk && passOk;
}

export async function createSession(env: AdminEnv) {
  const exp = Date.now() + DAYS * 864e5;
  return { value: `${exp}.${await sign(env.SESSION_SECRET!, `admin:${exp}`)}`, maxAge: DAYS * 86400 };
}

export async function isAdmin(env: AdminEnv, cookie: string | undefined) {
  if (!cookie || !configured(env)) return false;
  const [exp, sig] = cookie.split('.');
  if (!exp || !sig || Number(exp) < Date.now()) return false;
  return sameText(sig, await sign(env.SESSION_SECRET!, `admin:${exp}`));
}

export const json = (status: number, body: unknown) =>
  new Response(JSON.stringify(body), { status, headers: { 'content-type': 'application/json', 'cache-control': 'no-store' } });

// Blocks cross-site form posts: write requests must come from this site.
export const sameOrigin = (request: Request, url: URL) => request.headers.get('origin') === url.origin;

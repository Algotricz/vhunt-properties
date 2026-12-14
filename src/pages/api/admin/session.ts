import type { APIRoute } from 'astro';
import { COOKIE, checkLogin, configured, createSession, isAdmin, json, sameOrigin } from '../../../lib/admin-auth';

// GET: am I signed in?  POST { email, password }: sign in.  DELETE: sign out.
export const GET: APIRoute = async ({ locals, cookies }) => {
  const env = locals.runtime.env;
  return json(200, { signedIn: await isAdmin(env, cookies.get(COOKIE)?.value), configured: configured(env) });
};

export const POST: APIRoute = async ({ request, url, locals, cookies }) => {
  const env = locals.runtime.env;
  if (!sameOrigin(request, url)) return json(403, { error: 'Wrong origin' });
  if (!configured(env)) return json(503, { error: 'Admin login is not set up yet. Add ADMIN_PASSWORD and SESSION_SECRET in Cloudflare.' });
  const { email = '', password } = (await request.json().catch(() => ({}))) as { email?: string; password?: string };
  if (typeof email !== 'string' || typeof password !== 'string' || !(await checkLogin(env, email, password))) {
    await new Promise((r) => setTimeout(r, 800)); // slows down password guessing
    return json(401, { error: 'Incorrect email or password' });
  }
  const s = await createSession(env);
  cookies.set(COOKIE, s.value, { httpOnly: true, secure: url.protocol === 'https:', sameSite: 'strict', path: '/', maxAge: s.maxAge });
  return json(200, { signedIn: true });
};

export const DELETE: APIRoute = async ({ request, url, cookies }) => {
  if (!sameOrigin(request, url)) return json(403, { error: 'Wrong origin' });
  cookies.delete(COOKIE, { path: '/' });
  return json(200, { signedIn: false });
};

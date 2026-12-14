// Cloudflare Pages Function: admin email/password sign-in (see server/cms-auth-core.js)
import { handleCmsAuth } from '../../server/cms-auth-core.js';

export async function onRequest({ request, env }) {
  return handleCmsAuth(request, env);
}

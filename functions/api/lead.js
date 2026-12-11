// Cloudflare Pages Function. Deployed automatically from /functions.
import { handleLead } from '../../server/lead-core.js';

export async function onRequestPost({ request, env }) {
  return handleLead(request, env);
}

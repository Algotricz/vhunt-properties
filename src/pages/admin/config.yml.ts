import type { APIRoute } from 'astro';
import template from '../../admin/cms-config.yml?raw';

// Builds /admin/config.yml with the site's own origin as the sign-in server,
// so the email/password popup (/api/cms-auth) runs on the same domain.
export const GET: APIRoute = ({ site }) =>
  new Response(template.replace('__AUTH_BASE_URL__', site!.origin), {
    headers: { 'content-type': 'text/yaml; charset=utf-8' },
  });

import type { APIRoute } from 'astro';
// @ts-ignore: plain JS module shared with the old hosting setup
import { handleLead } from '../../../server/lead-core.js';

// Lead forms POST here (was functions/api/lead.js on Cloudflare and api/lead.js on Vercel).
export const ALL: APIRoute = ({ request, locals }) => handleLead(request, locals.runtime.env);

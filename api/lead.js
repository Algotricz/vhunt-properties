// Vercel Function (Web-standard signature). Deployed automatically from /api.
import { handleLead } from '../server/lead-core.js';

export async function POST(request) {
  return handleLead(request, process.env);
}

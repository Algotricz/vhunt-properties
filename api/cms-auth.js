// Vercel Function: admin email/password sign-in (see server/cms-auth-core.js)
import { handleCmsAuth } from '../server/cms-auth-core.js';

export async function GET(request) {
  return handleCmsAuth(request, process.env);
}
export async function POST(request) {
  return handleCmsAuth(request, process.env);
}

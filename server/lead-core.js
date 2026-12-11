/**
 * Lead intake shared by Vercel (/api/lead.js) and Cloudflare Pages (/functions/api/lead.js).
 * Web-standard APIs only (fetch, crypto.subtle) so it runs on both runtimes.
 *
 * Env vars (set whichever you use):
 *   RESEND_API_KEY, LEAD_EMAIL_TO, LEAD_EMAIL_FROM   → email each lead via Resend
 *   LEAD_WEBHOOK_URL                                  → POST JSON (Google Sheet via Apps Script, Supabase, Zapier…)
 *   TURNSTILE_SECRET_KEY                              → verify Cloudflare Turnstile token
 *   META_PIXEL_ID, META_CAPI_TOKEN                    → Meta Conversions API "Lead" event
 *   ALLOWED_ORIGINS                                   → comma-separated, e.g. https://vhuntproperties.com
 */

const KINDS = new Set(['enquiry', 'visit', 'seller']);
const MAX = { name: 80, email: 120, message: 1500, default: 200 };
const hits = new Map(); // best-effort per-instance rate limit

const clean = (v, max = MAX.default) =>
  typeof v === 'string' ? v.replace(/[\u0000-\u001f\u007f]/g, ' ').trim().slice(0, max) : '';

const json = (status, body) =>
  new Response(JSON.stringify(body), { status, headers: { 'content-type': 'application/json', 'cache-control': 'no-store' } });

function rateLimited(ip) {
  const now = Date.now();
  const list = (hits.get(ip) || []).filter((t) => now - t < 10 * 60 * 1000);
  list.push(now);
  hits.set(ip, list);
  return list.length > 8;
}

async function sha256(s) {
  const buf = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(s));
  return [...new Uint8Array(buf)].map((b) => b.toString(16).padStart(2, '0')).join('');
}

const LABELS = {
  name: 'Name', mobile: 'Mobile', email: 'Email', property: 'Property', property_type: 'Type', location: 'Location',
  budget: 'Budget', timeline: 'Timeline', visit_date: 'Visit date', visit_slot: 'Visit time',
  land_size_cents: 'Land size (cents)', expected_price: 'Expected price', message: 'Message', page: 'Page',
};

export async function handleLead(request, env = {}) {
  if (request.method !== 'POST') return json(405, { ok: false, error: 'Method not allowed' });

  const origin = request.headers.get('origin');
  const allowed = (env.ALLOWED_ORIGINS || '').split(',').map((s) => s.trim()).filter(Boolean);
  if (allowed.length && origin && !allowed.includes(origin)) return json(403, { ok: false, error: 'Forbidden' });

  const ip = request.headers.get('cf-connecting-ip') || (request.headers.get('x-forwarded-for') || '').split(',')[0].trim() || 'unknown';
  if (rateLimited(ip)) return json(429, { ok: false, error: 'Too many requests. Please call or WhatsApp us.' });

  let body;
  try { body = await request.json(); } catch { return json(400, { ok: false, error: 'Invalid request' }); }
  if (body.website) return json(200, { ok: true }); // honeypot: pretend success

  const kind = KINDS.has(body.kind) ? body.kind : 'enquiry';
  const lead = {};
  for (const k of Object.keys(LABELS)) lead[k] = clean(body[k], MAX[k]);
  lead.mobile = lead.mobile.replace(/\D/g, '').slice(-10);

  if (lead.name.length < 2) return json(422, { ok: false, error: 'Please enter your name.' });
  if (!/^[6-9]\d{9}$/.test(lead.mobile)) return json(422, { ok: false, error: 'Please enter a valid 10-digit mobile number.' });
  if (lead.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(lead.email)) return json(422, { ok: false, error: 'Please check your email address.' });
  if (body.consent !== 'yes') return json(422, { ok: false, error: 'Please accept the contact consent.' });
  if (kind === 'visit' && !lead.visit_date) return json(422, { ok: false, error: 'Please choose a visit date.' });

  if (env.TURNSTILE_SECRET_KEY) {
    const fd = new FormData();
    fd.append('secret', env.TURNSTILE_SECRET_KEY);
    fd.append('response', clean(body['cf-turnstile-response'], 2048));
    fd.append('remoteip', ip);
    const v = await fetch('https://challenges.cloudflare.com/turnstile/v0/siteverify', { method: 'POST', body: fd }).then((r) => r.json()).catch(() => ({}));
    if (!v.success) return json(403, { ok: false, error: 'Verification failed. Please try again.' });
  }

  const attribution = typeof body.attribution === 'object' && body.attribution ? body.attribution : {};
  const record = {
    id: crypto.randomUUID(),
    kind,
    status: 'New Lead', // New Lead → Contacted → Qualified → Site Visit Scheduled → … (spec §14)
    source: clean(attribution.utm_source) || clean(attribution.referrer) || 'website',
    ...lead,
    attribution,
    created_at: new Date().toISOString(),
    user_agent: clean(request.headers.get('user-agent') || '', 300),
  };

  const tasks = [];
  const channels = [];

  if (env.RESEND_API_KEY && env.LEAD_EMAIL_TO) {
    channels.push('email');
    const title = { enquiry: 'New enquiry', visit: 'Site visit request', seller: 'New seller submission' }[kind];
    const rows = Object.entries(LABELS).filter(([k]) => lead[k]).map(([k, l]) => `<tr><td style="padding:6px 12px;color:#64748b">${l}</td><td style="padding:6px 12px"><b>${escapeHtml(lead[k])}</b></td></tr>`).join('');
    tasks.push(fetch('https://api.resend.com/emails', {
      method: 'POST',
      headers: { authorization: `Bearer ${env.RESEND_API_KEY}`, 'content-type': 'application/json' },
      body: JSON.stringify({
        from: env.LEAD_EMAIL_FROM || 'V Hunt Website <onboarding@resend.dev>',
        to: env.LEAD_EMAIL_TO.split(',').map((s) => s.trim()),
        subject: `${title}: ${lead.name} (${lead.property || lead.location || 'general'})`,
        html: `<h2 style="font-family:sans-serif;color:#082645">${title}</h2><table style="font-family:sans-serif;font-size:14px">${rows}<tr><td style="padding:6px 12px;color:#64748b">Source</td><td style="padding:6px 12px">${escapeHtml(record.source)}</td></tr></table><p style="font-family:sans-serif"><a href="https://wa.me/91${lead.mobile}">WhatsApp ${lead.name}</a> · <a href="tel:+91${lead.mobile}">Call</a></p>`,
      }),
    }).then((r) => { if (!r.ok) throw new Error('email ' + r.status); }));
  }

  if (env.LEAD_WEBHOOK_URL) {
    channels.push('webhook');
    tasks.push(fetch(env.LEAD_WEBHOOK_URL, { method: 'POST', headers: { 'content-type': 'application/json' }, body: JSON.stringify(record), redirect: 'follow' })
      .then((r) => { if (!r.ok) throw new Error('webhook ' + r.status); }));
  }

  if (!channels.length) {
    console.error('[lead] No delivery channel configured. Set RESEND_API_KEY + LEAD_EMAIL_TO or LEAD_WEBHOOK_URL.');
    return json(503, { ok: false, error: 'Online form is not set up yet.' });
  }

  const results = await Promise.allSettled(tasks);
  results.forEach((r) => r.status === 'rejected' && console.error('[lead]', r.reason));
  if (!results.some((r) => r.status === 'fulfilled')) return json(502, { ok: false, error: 'Could not deliver your request.' });

  // Meta Conversions API (fire-and-forget; dedupe with browser pixel via event_id if you add it client-side)
  if (env.META_PIXEL_ID && env.META_CAPI_TOKEN && kind !== 'seller') {
    try {
      const user_data = { ph: [await sha256('91' + lead.mobile)], client_ip_address: ip, client_user_agent: record.user_agent };
      if (lead.email) user_data.em = [await sha256(lead.email.toLowerCase())];
      if (attribution.fbclid) user_data.fbc = `fb.1.${Date.now()}.${attribution.fbclid}`;
      await fetch(`https://graph.facebook.com/v19.0/${env.META_PIXEL_ID}/events?access_token=${env.META_CAPI_TOKEN}`, {
        method: 'POST',
        headers: { 'content-type': 'application/json' },
        body: JSON.stringify({ data: [{ event_name: kind === 'visit' ? 'Schedule' : 'Lead', event_time: Math.floor(Date.now() / 1000), event_id: record.id, action_source: 'website', event_source_url: origin ? origin + lead.page : undefined, user_data, custom_data: { content_ids: lead.property ? [lead.property] : undefined } }] }),
      });
    } catch (e) { console.error('[lead] capi', e); }
  }

  return json(200, { ok: true, id: record.id });
}

function escapeHtml(s) {
  return String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
}

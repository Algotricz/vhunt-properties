import { track, attribution } from './track';
import { SITE_WA } from './wa';

const EVENTS: Record<string, string> = { enquiry: 'generate_lead', visit: 'book_site_visit', seller: 'seller_enquiry' };

function normaliseMobile(v: string) {
  const d = v.replace(/\D/g, '');
  if (d.length === 12 && d.startsWith('91')) return d.slice(2);
  if (d.length === 11 && d.startsWith('0')) return d.slice(1);
  return d;
}

function summary(data: Record<string, string>) {
  const skip = new Set(['consent', 'website', 'cf-turnstile-response', 'kind']);
  return Object.entries(data)
    .filter(([k, v]) => v && !skip.has(k))
    .map(([k, v]) => `${k.replace(/_/g, ' ')}: ${v}`)
    .join('\n');
}

document.querySelectorAll<HTMLFormElement>('form[data-lead-form]').forEach((form) => {
  const status = form.querySelector<HTMLElement>('[data-status]')!;
  const btn = form.querySelector<HTMLButtonElement>('button[type=submit]')!;
  const kind = form.dataset.kind || 'enquiry';
  const label = btn.innerHTML;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    status.dataset.state = '';
    status.textContent = '';
    if (!form.reportValidity()) return;

    const raw = Object.fromEntries(new FormData(form).entries()) as Record<string, string>;
    if (raw.website) return; // honeypot
    const mobile = normaliseMobile(raw.mobile || '');
    if (!/^[6-9]\d{9}$/.test(mobile)) {
      status.dataset.state = 'error';
      status.textContent = 'Please enter a valid 10-digit Indian mobile number.';
      form.querySelector<HTMLInputElement>('[name=mobile]')?.focus();
      return;
    }
    const payload = { ...raw, mobile, kind, page: location.pathname, attribution: attribution(), submitted_at: new Date().toISOString() };

    btn.disabled = true;
    btn.textContent = 'Sending…';
    try {
      const res = await fetch('/api/lead', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
      const out = await res.json().catch(() => ({}));
      if (!res.ok || !out.ok) throw new Error(out.error || 'Request failed');
      track(EVENTS[kind] || 'generate_lead', { property_id: raw.property || undefined, lead_type: kind, budget: raw.budget, location: raw.location });
      const done = form.parentElement?.querySelector<HTMLElement>('[data-success]');
      if (done) {
        const wa = done.querySelector<HTMLAnchorElement>('[data-wa-followup]');
        if (wa) wa.href = SITE_WA(`Hi V Hunt Properties, I just submitted a ${kind === 'seller' ? 'property listing request' : 'request'} on your website.\n${summary(raw)}`);
        form.hidden = true;
        done.hidden = false;
        done.focus();
      } else {
        status.dataset.state = 'ok';
        status.textContent = 'Thank you! Our team will call you shortly.';
        form.reset();
      }
    } catch (err) {
      status.dataset.state = 'error';
      status.innerHTML = `We couldn't send that just now. <a href="${SITE_WA('Hi V Hunt Properties,\n' + summary(raw))}" target="_blank" rel="noopener" data-track="whatsapp_click">Send the same details on WhatsApp</a> or call us.`;
    } finally {
      btn.disabled = false;
      btn.innerHTML = label;
    }
  });
});

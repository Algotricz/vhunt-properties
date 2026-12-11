# Free interim CRM: leads → Google Sheet

Until the Phase 2 admin/CRM is built, you can collect every website lead in a Google Sheet.

1. Create a Google Sheet with a tab named `Leads`.
2. Open **Extensions → Apps Script** and paste the script below.
3. Click **Deploy → New deployment → Web app**. Set *Execute as*: Me and *Who has access*: Anyone. Copy the URL.
4. Set `LEAD_WEBHOOK_URL` to that URL in Vercel / Cloudflare and redeploy.

```js
const COLS = ['created_at','kind','status','source','name','mobile','email','property','property_type','location',
  'budget','timeline','visit_date','visit_slot','land_size_cents','expected_price','message','page','id'];

function doPost(e) {
  const d = JSON.parse(e.postData.contents);
  const sh = SpreadsheetApp.getActive().getSheetByName('Leads');
  if (sh.getLastRow() === 0) sh.appendRow([...COLS, 'attribution']);
  sh.appendRow([...COLS.map((c) => d[c] || ''), JSON.stringify(d.attribution || {})]);
  return ContentService.createTextOutput(JSON.stringify({ ok: true })).setMimeType(ContentService.MimeType.JSON);
}
```

Add a `status` dropdown in the Sheet with: New Lead, Contacted, Qualified, Site Visit Scheduled, Site Visit Completed, Negotiation, Closed / Sold, Lost, Invalid, Duplicate, Not Interested.

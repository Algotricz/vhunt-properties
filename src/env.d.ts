/// <reference types="astro/client" />
/// <reference types="@cloudflare/workers-types" />

type Runtime = import('@astrojs/cloudflare').Runtime<{
  DB: D1Database;
  MEDIA: R2Bucket;
  ADMIN_EMAIL?: string;
  INDEXNOW_KEY?: string;
  ADMIN_PASSWORD?: string;
  SESSION_SECRET?: string;
  [key: string]: unknown;
}>;

declare namespace App {
  interface Locals extends Runtime {}
}

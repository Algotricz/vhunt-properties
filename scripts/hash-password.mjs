// Usage: node scripts/hash-password.mjs 'the-password'
// Prints the value for the ADMIN_PASSWORD_HASH environment variable.
import { hashPassword } from '../server/cms-auth-core.js';

const pw = process.argv[2];
if (!pw) {
  console.error("Usage: node scripts/hash-password.mjs 'password'");
  process.exit(1);
}
console.log(await hashPassword(pw));

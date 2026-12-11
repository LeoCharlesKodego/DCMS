import { execFileSync } from 'node:child_process'
import { dirname, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'

const here = dirname(fileURLToPath(import.meta.url))
const devLocal = resolve(here, '../../../backend/scripts/dev-local.sh')

/**
 * Playwright talks to its own database (backend/database/e2e.sqlite), prepared
 * from the reference seeder plus LocalPhase8DemoSeeder. It never reads or writes
 * the developer's database/local-dev.sqlite.
 */
export const E2E_EMAIL = 'kmt@example.test'
export const E2E_ADMIN_EMAIL = 'system.admin@example.test'
export const E2E_OWNER_EMAIL = 'process.owner@example.test'
export const E2E_PASSWORD = 'LocalDemo!2026'

/** Restores the seeded read/unread notification pair so each engine starts equal. */
export function seedNotifications() {
  execFileSync('bash', [devLocal, '--e2e-notifications'], { stdio: 'pipe' })
}

/** Rebuilds the fictional sample documents so lifecycle tests start from a known state. */
export function seedSampleDocuments() {
  execFileSync('bash', [devLocal, '--e2e-samples'], { stdio: 'pipe', timeout: 180_000 })
}

/** Credentials for the seeded demo KMT account. */
export function localCredentials(): { email: string; password: string } {
  return { email: E2E_EMAIL, password: E2E_PASSWORD }
}

/** Credentials for the seeded technical system administrator. */
export function adminCredentials(): { email: string; password: string } {
  return { email: E2E_ADMIN_EMAIL, password: E2E_PASSWORD }
}

/** Credentials for the seeded sample Process Owner who owns the sample drafts. */
export function ownerCredentials(): { email: string; password: string } {
  return { email: E2E_OWNER_EMAIL, password: E2E_PASSWORD }
}

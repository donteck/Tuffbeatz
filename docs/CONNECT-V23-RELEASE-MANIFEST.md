# Connect V2.3 release manifest

Decision: NO-GO for production. Development candidate only.

## Verified baseline
TUFF BEATZ commit 7e57ca601255e232c3278958046f62b6f9cbe6a9 on connect-v2-foundation.
GitHub Actions run 48824843544 (#53): both PHP 8.2 and 8.3 jobs succeeded, including syntax validation and all eleven standalone suites (123 configured cases per job).
This evidence applies to that exact commit, not subsequent changes. ELEARNZ connect-v21-api requires independent validation and a pinned reviewed SHA.

## Mandatory release evidence
- [ ] Provision isolated staging sites and databases, restricted access, verified TLS and SSH host keys, no production mail or live payments.
- [ ] Review staging workflow availability on default branch separately; do not merge the theme to main to enable dispatch.
- [ ] Run disposable WordPress runtime and schema tests, then staging preflight.
- [ ] Verify identity provider, atomic replay prevention, session revocation and student isolation.
- [ ] Verify authoritative enrollment storage and entitlement enforcement on every learning route.
- [ ] Verify actual academic synchronization with authorized records.
- [ ] Install and review Stripe SDK; verify signed webhooks, durable deduplication, reconciliation, refunds and cancellation.
- [ ] Install reviewed PDF/QR dependency; verify protected downloads, registry, consent and revocation.
- [ ] Verify analytics against authoritative records, accessibility, mobile layout, performance and security.
- [ ] Rehearse backups and restoration of theme, database and configuration; verify rollback on staging.
- [ ] Replace unsafe production deployment procedure with reviewed, protected, explicitly approved release process.
- [ ] Obtain owner approval of exact tested release SHAs and change window.

## Operational safeguards
No secrets in source or logs. Keep production credentials separate from staging. Do not enable real payments, enrollment or credential issuance based on synthetic fixtures. Preserve existing production website. Monitor error rates, authorization failures and integration health without logging student data or secrets. Stop rollout on failed acceptance checks; restore tested backup and reconcile any external payment side effects before resuming.

No deployment, migration or production authorization is implied by this manifest.

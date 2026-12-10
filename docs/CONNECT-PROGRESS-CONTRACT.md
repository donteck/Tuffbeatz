# Academic progress integration — proposed contract
Source inspection of ELEARNZ theme inc/learning-actions.php identifies uld_course_ids and uld_completed_lessons user metadata. Course membership can be self-added in the inspected handler; it is not proof of paid TUFF BEATZ entitlement. The deployed LMS version and authoritative enrollment, completion and grade APIs remain unverified.

The proposed snapshot validator accepts version 1.0 and courses with integer course_id, total_lessons, completed_lessons. Zero lessons means unknown percentage, not completion. Duplicate IDs and impossible counts fail closed. This is not a verified remote schema.

Before activation: verify immutable student mapping, independent paid entitlement, server-side course authorization, published eligible lesson denominator, assessment semantics, source timestamps, revocation and pagination. Bind every response to the requested student and tenant. Never accept browser-supplied academic records. Use authenticated HTTPS, no redirects, bounded responses, per-student cache isolation and sanitized audit events. On errors show unavailable or clearly dated stale data, never fabricated zero progress. No certificate eligibility from this validator alone.

Test cross-account isolation, revoked access, empty curriculum, duplicate IDs, negative and excessive counts, malformed JSON, stale snapshots, pagination and remote failures. No polling, API calls, storage or dashboard activation until verified.

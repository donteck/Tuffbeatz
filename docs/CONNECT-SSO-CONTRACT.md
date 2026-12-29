# Connect V2 Phase 04 — SSO contract (proposed, not enabled)

The ELEARNZ theme repository does not expose an identifiable Connect SSO module in its main tree. The deployed LMS plugin may differ. Obtain its actual authentication and enrollment contract before enabling any bridge.

Prefer OpenID Connect authorization code flow with PKCE S256 through a maintained identity provider and client library. Both sites must use registered HTTPS callback URLs, exact issuer and audience validation, signature verification against trusted keys, state and nonce validation, and one-time authorization codes. Do not use email alone as the cross-site identity key; bind immutable issuer/subject identifiers to explicitly verified student accounts.

ELEARNZ must independently verify active enrollment for each requested course, reject synthetic identities and privileged account mapping, and enforce revocation. No test payment or local application link constitutes enrollment. No credentials or tokens in logs or course URLs. Use secure HttpOnly cookies and appropriate SameSite settings. Do not silently replace an existing session belonging to another identity.

Until the server contract is verified, retain normal ELEARNZ login and do not transmit student data or generate login tokens.

## Acceptance tests
- Unauthenticated, unlinked, synthetic, expired and revoked identities denied.
- Wrong issuer, audience, signature, state, nonce, callback or PKCE verifier denied.
- Replayed code denied, including concurrent redemption.
- Course not assigned denied; enrollment revocation enforced.
- Privileged account mapping denied; existing unrelated session not overwritten.
- Logout and session expiry tested on both sites.
- No sensitive data in logs, referrers, caches or browser history.
- Existing WordPress login and studio workflows unchanged.

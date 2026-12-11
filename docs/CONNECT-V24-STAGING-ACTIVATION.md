# V2.4 staging activation

Verified baseline: 6b51d32577e93ada306bbfebfdd676a82f00cda4.
Runtime run 48825610931 succeeded (WordPress installation, theme activation, student isolation, schema installation). Quality run 48825610684 succeeded.

Operator prerequisites (not yet verified):
1. Create dedicated Hestia staging accounts and databases for staging.tuffbeatz.com and staging.elearnz.com. Do not clone personal data or production credentials.
2. Configure DNS, TLS, restricted access, disabled indexing and outbound mail, and WP_ENVIRONMENT_TYPE=staging.
3. Verify independent database and filesystem isolation. Back up staging and rehearse restoration.
4. Configure protected GitHub environment tuffbeatz-staging, restricted branch and reviewers. Set STAGING_SFTP_HOST, STAGING_SFTP_PORT, STAGING_SFTP_USER, STAGING_SFTP_KEY and STAGING_SFTP_KNOWN_HOSTS using independently verified host keys. Never paste secrets into chat or source.
5. Review workflow_dispatch availability on default branch separately. Do not merge the theme to main; production deploy triggers exist.
6. Existing staging workflow uploads in place: require backup and maintenance window before dispatch. Review exact candidate SHA and successful runtime and quality runs.
7. Run wp eval-file /absolute/path/to/tests/connect-staging-preflight.php on the dedicated TUFF BEATZ staging installation. Verify external isolation, TLS, mail and backup separately.
8. Configure separate least-privilege ELEARNZ staging API credentials and synthetic-only test flag. Validate exact staging host and API authorization.

No staging server access or deployment has been verified. Production remains NO-GO.

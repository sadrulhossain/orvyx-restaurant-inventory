# Security

Gates (part of `sh scripts/check.sh`): `php artisan security:routes`, `composer audit`, `sh scripts/check-secrets.sh`, `node scripts/check-floors.mjs`.

## Controls in place

| Area | Control |
|------|---------|
| Sign-in | PKCE S256 only; access token 1 h, refresh 30 d; tokens in memory only |
| Access | every admin route has a permission or policy; nobody can grant what they do not hold; the last superadmin is protected |
| Rate limits | signed-in 300/min per account, anonymous reads 60/min, login 10/min, PIN identify 20/min |
| Station PINs | 4 to 6 digits, stored hashed, five wrong tries lock the PIN for 15 minutes, every try audited; a PIN only names the typist (token valid 10 minutes, honoured only for accounts holding `station_pins.identify`), it never signs in or grants permissions |
| Headers | CSP per vhost, frame, content-type and referrer headers; server versions hidden |
| CORS | closed unless `CORS_ALLOWED_ORIGINS` lists an origin |
| Uploads | images checked by content, random names, served as static files |
| Secrets | secret settings encrypted and write-only |
| Audit | append-only (model and database trigger; only the retention purge may delete old entries), sensitive values redacted; sign-in and sign-out are not logged |

## Open

- The development CSP allows `'unsafe-inline'` and `'unsafe-eval'`; check the production policy before release.
- The audit log is kept forever unless `audit_retention_days` is set (minimum 30); the daily `audit:purge` then removes older entries and logs the purge. Plan disk for it otherwise.
- Image scans (Trivy) have not been run for this application; do so in the hardening phase.

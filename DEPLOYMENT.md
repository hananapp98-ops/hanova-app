# Hanova production deployment

Pushing Laravel changes to `main` triggers
`.github/workflows/deploy-production.yml`. The Flutter application is not
deployed by this workflow.

## GitHub Actions secrets

Add these repository secrets under **Settings > Secrets and variables >
Actions**:

| Secret | Example | Purpose |
| --- | --- | --- |
| `SERVER_HOST` | `185.193.19.246` | Production server IP or host |
| `SERVER_PORT` | `22` | SSH port |
| `SERVER_USER` | `deploy` | Unprivileged deployment user |
| `SERVER_SSH_KEY` | Private OpenSSH key | Authentication for the deployment user |
| `DEPLOY_PATH` | `/home/hanova-store.com/hanova` | Private Laravel application directory |
| `PUBLIC_PATH` | `/home/hanova-store.com/public_html` | Existing CyberPanel document root |

Do not store Laravel environment values, database passwords, or third-party
API keys in GitHub. Keep them in `$DEPLOY_PATH/.env` on the server.

## First deployment prerequisites

The server must have PHP 8.3 or newer, Composer, Node.js with npm, rsync,
OpenLiteSpeed, and a configured queue worker. The deployment user must own
both deployment paths and be able to restart the Laravel queue through
`php artisan queue:restart`.

Before running the workflow for the first time:

1. Create `$DEPLOY_PATH/.env` with the rotated production credentials.
2. Keep CyberPanel's document root set to
   `/home/hanova-store.com/public_html`; the workflow publishes only Laravel's
   public files there.
3. Configure the HTTPS certificate for `hanova-store.com`.
4. Add the six GitHub Actions secrets listed above.
5. Run the workflow manually once from the GitHub Actions tab, or push a
   Laravel change to `main`.

The workflow deliberately excludes `.env`, `storage`, `vendor`,
`node_modules`, and `public/storage` from synchronization. Persistent uploads
and server configuration therefore survive every deployment.

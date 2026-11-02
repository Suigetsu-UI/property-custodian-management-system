# HelioHost deployment

This deployment keeps the PCMS web application and its two internal APIs as
three separate HTTPS sites while continuing to use Supabase PostgreSQL.

## Proposed free domains

- Main PCMS: `smart-assettrack.helioho.st`
- Procurement API: `procurement.smart-assettrack.helioho.st`
- Property Core API: `property-core.smart-assettrack.helioho.st`

The exact names depend on availability when the Johnny account is created.

## Plesk document roots

Upload the three generated packages into separate directories and configure:

- Main PCMS document root: `httpdocs/pcms`
- Procurement document root: `httpdocs/procurement/public`
- Property Core document root: `httpdocs/property-core/public`

Keep each service's `config.php`, `src`, and `.env` one directory above its
public document root. Never place a service `.env` in `public`.

## Required PHP capabilities

Before adding secrets, verify that the selected PHP version provides:

- `pdo_pgsql`
- `curl` or `allow_url_fopen`
- `sodium`
- `openssl`
- Apache rewrite rules and forwarded `Authorization` headers

## Main PCMS environment

Copy the existing private PCMS environment values through Plesk's file editor,
then change only the hosting-specific values:

```ini
PCMS_BASE_URL=/
PCMS_FORCE_HTTPS=true
PROCUREMENT_SERVICE_URL=https://procurement.smart-assettrack.helioho.st
PROPERTY_CORE_SERVICE_URL=https://property-core.smart-assettrack.helioho.st
```

The main application's service tokens must exactly match the corresponding
service `.env` files. Do not email, chat, commit, or include these values in a
deployment archive.

## Service environments

Create `httpdocs/procurement/.env` from the Procurement `.env.example` and
`httpdocs/property-core/.env` from the Property Core `.env.example`. Use the
existing Supabase pooler host and the existing least-privilege database roles.
Keep `PROPERTY_CORE_ALLOW_WRITES=true` only after the read-only health and list
checks succeed.

## Safe rollout order

1. Upload all three packages without any `.env` files.
2. Verify the PHP capabilities and HTTPS certificates.
3. Add the two service `.env` files and check each `/health` endpoint.
4. Add the main PCMS `.env` and sign in with one Administrator account.
5. Test Dashboard, Procurement, Inventory, Asset Registry, Maintenance, Audit,
   Reports, AI Insights, Account Security, and User Management.
6. Test one reversible Procurement read and one controlled Property Core
   lifecycle operation.
7. Keep HostForge unchanged until the replacement passes the full regression.
8. Delete HostForge only after a separate final confirmation.

HelioHost free accounts require periodic account activity. Record the account
owner and monthly sign-in responsibility in the institutional deployment notes.

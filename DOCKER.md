# Run The Final Leap — main site (thefinalleap.top) locally with Docker

For testing on your own computer with Docker Desktop. Production still runs on cPanel; nothing here changes that.

## Start
```bash
docker compose up --build
```
Open http://localhost:8100 · emails: http://localhost:9000

Change the port if it is taken: `WEB_PORT=9000 docker compose up --build`.

## Services
- `web` — PHP 8.4 + Apache with this site (the same PHP version as the live server)
- `mailpit` — catches every email the app sends; read them at http://localhost:9000

## Sign in and try it
- Admin editor: http://localhost:8100/admin/ — the first visit asks you to create the admin password (no setup key in Docker).
- Contact and careers forms send to Mailpit.

## Useful commands
```bash
docker compose logs -f web        # PHP and Apache errors
docker compose down               # stop (keeps data)
docker compose down -v            # stop and delete the database, uploads and keys
docker compose up --build         # rebuild after changing code
```

## Not in this repository
Real settings and runtime data stay on the server and are git-ignored: `cms/config.php`, `cms/data/smtp.local.php`, `cms/data/*`, `start/data/*.csv`, `engineering-excellence-leads/*.csv`, `node_modules/`.

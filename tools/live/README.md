# Homelab webhook verification

Run against an isolated Gitea v28.4.0 fixture instance with a working Actions runner registered with the **linux** label. The driver uses an admin API token from an existing fixture setup. It creates a unique organization and a contributor in that fixture instance, triggers webhook deliveries, and checks the corresponding committed rows and Laravel event classes. It reports only identifiers, event metadata and JSON field names. The SQLite database retains the complete synthetic deliveries.

Use a fresh state directory for each run. The receiver verifies the typed payload
class, accessor values and complete PHP array against the signed JSON. It also
validates nested fields against the same Gitea structs used for the PHPStan shapes. The driver
checks the observed JSON types against the upstream manifest.

On the receiver host, place a checkout with Composer dependencies installed on the same Docker network as Gitea. Use a private state directory for the shared secret, SQLite database and report. The following example assumes a Linux Docker host and an existing fixture network.

~~~sh
umask 077
mkdir -p .live bootstrap/cache
openssl rand -hex 32 > .live/secret
touch .live/receiver.sqlite
export GITEA_WEBHOOK_LIVE_STATE="$PWD/.live"
php tools/live/router.php migrate --force
php -S 0.0.0.0:8090 tools/live/router.php
~~~

Run the receiver on an address Gitea can reach. Apply the sender's webhook host allowlist to that fixture address and port. The HTTP server is intended for isolated test traffic. Start the driver from a host that can reach the Gitea API and read the receiver's state directory.

~~~sh
python3 tools/live/exercise.py /path/to/fixture/state.json .live \
  http://private-receiver:8090/webhooks/gitea/default
~~~

The fixture state file must contain base_url and token. Keep it outside version control. The driver writes .live/report.json and exits nonzero if verification is incomplete. Keep this report outside Git as a test artifact. Update the [webhook event coverage table](../../docs/webhook-event-coverage.md) when the verified event or action set changes. Stop the receiver when done. The report names the test organization so the fixture resources can be identified later.

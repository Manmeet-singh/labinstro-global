# Visitor Analytics

## cPanel setup

1. Use **Update from Remote** and **Deploy HEAD Commit**. The release uses the existing file checks and backup. It leaves the database, authentication and existing analytics integrations alone until initialization.
2. In **Admin → Visitor Analytics**, select **Initialize analytics**. The existing database account needs CREATE TABLE and normal read/write access. PHP needs PDO MySQL, mbstring and Sodium. The module creates `va_settings`, `va_blocks`, `va_events` and a private directory at `$HOME/.labinstro-visitors` beside `labinstroglobal.com`. If necessary create this directory first with mode 0700. Keep it outside all public document roots. Back up its generated 0600 key separately from the database. Losing it prevents decryption and lookup. Restore the original key if missing.
3. Download and extract [MaxMind GeoLite2](https://dev.maxmind.com/geoip/geolite2-free-geolocation-data/) **City** and **ASN** binary databases into that private folder. Use `GeoLite2-City.mmdb` and `GeoLite2-ASN.mmdb`. Keep them current using MaxMind's update tools and license terms. Add licensed `GeoIP2-ISP.mmdb` for ISP names. ASN owner and ISP can differ. Missing or unreadable data produces unknown fields. Country rules only match resolved ISO codes.
4. Serve over HTTPS. Check that PHP REMOTE_ADDR is the visitor IP. If using a CDN or proxy, configure the web server to restore addresses only from trusted proxy ranges. Forwarded headers are ignored by PHP. Bypass shared caches for dynamic pages and the pulse endpoint. Confirm the privacy notice covers the data and retention, including suspected bot logging. Then choose 1–365 days (default 30) and enable. The switch also controls blocking. A retention reduction expires old records permanently. Existing cookies follow the lifetime set when issued.
5. Cleanup starts on requests, normally hourly in batches of 500, even when tracking is paused. For deletion during quiet periods add a daily cPanel cron job using the site's PHP CLI version.

```sh
php "$HOME/labinstroglobal.com/includes/visitor-cleanup.php"
```

## Interpretation and checks

* Only active admins and superadmins can see IPs and export cleartext CSV. Store exports securely and remove them separately. IPs use random-nonce Sodium secretbox encryption and keyed exact-match indexes. Server logs, database backups, RFQ business records and any other analytics integrations have separate retention. Explicit block rules persist until removed.
* Consenting browsers get an HttpOnly first-party identifier. Stop clears the identifier by replacing it with a refusal. DNT and Global Privacy Control suppress recording. Suspected bots are logged separately by user-agent heuristic without a persistent visitor cookie. Detection is approximate. Source uses the initial referrer host and paths exclude query strings.
* Live counts use the last 90 seconds, with foreground pulses every 30 seconds. Polling pauses after five minutes without dashboard interaction. A gap over 100 seconds ends a page heartbeat. Durations are estimates. Reports use UTC and all filters, including exact IP until cleared. Charts show dates with activity and the top 30 location and source groups. RFQs count after a successful save. Multiple submissions by one visitor count once for conversion rate.
* Blocking covers public PHP entry points loading the shared functions and request handler. Cached pages, static files and admin access are outside its scope. Analytics failures allow traffic through. Use server controls for mandatory restrictions.
* Run `php tests/visitor-analytics.php`. On staging, verify disabled behavior, consent, decline, mobile layout, product history, RFQ validation and successful submission, repeated visits, live updates, date and IP filters, CSV, removal of test blocks and purge on an expired test record. Compare a known client IP and country with the report before enabling country rules.
* MaxMind DB Reader PHP [v1.13.1](https://github.com/maxmind/MaxMind-DB-Reader-php/tree/v1.13.1) ships as `includes/mm-*.php` under the included Apache 2.0 license. The server operator supplies the databases.

## Optional location and map

* On HTTPS, consenting visitors can expand **Optional · Share approximate device location** and choose **Share location once**. The browser may use GPS, Wi-Fi or other inputs. Refusal leaves normal browsing available. The browser rounds coordinates to 0.01 degrees before transfer. The server repeats rounding, adds 800 m to reported uncertainty for rounding and rounds the radius up to 0.1 km. A shared point applies to that page view only. Update the privacy notice accordingly.
* The first successful share needs CREATE TABLE and REFERENCES privileges for the InnoDB table va_device_locations. The table stores an encrypted point tied to a page event. The foreign key deletes it with the event. Device coordinates are omitted from CSV. Historical IP labels remain unchanged. IP map estimates use the currently installed City database and may vary after database updates.
* The live map shows up to 250 recently active consenting browsers, grouped by rounded coordinates and source. Selecting a dot reveals its count and largest available estimated radius. Country and region filters still use IP data. Suspected bot counters group by network address and report events separately. The map uses local public-domain Natural Earth 1:110m land outlines. Google Maps receives a point only when an administrator opens its external link.

## International report

In **Visitor Analytics → International**, select a country or use the UAE shortcut to narrow the map, charts, product report, history and CSV. **Hide suspected bots** also removes them from the event log and export. The country summary and top products always exclude suspected bots. RFQs are attributed to the country of the submission event.

India is the home market. These reports use the IP country recorded for each event. Blank, ZZ and XX fall under Unknown. Switching tabs preserves the reporting dates, IP search and bot preference and clears country and individual history filters. A browser that changes countries during the date range can count in both markets, so individual counts may sum to more than the overall unique total.

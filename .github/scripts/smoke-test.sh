#!/usr/bin/env bash
# Smoke test a running portal site: sign-in page loads, protected pages redirect, no PHP errors.
#
# Usage: smoke-test.sh BASE_URL [EXPECTED_VERSION]
#   BASE_URL          e.g. https://portal.pingstungsthlm.nu or http://127.0.0.1:9400
#   EXPECTED_VERSION  If set, the page must load portal.css with ?ver=EXPECTED_VERSION (the new code is live).
set -euo pipefail

base="${1:?Usage: smoke-test.sh BASE_URL [EXPECTED_VERSION]}"
base="${base%/}"
version="${2:-}"
bust="smoke=$(date +%s)" # Bypass page caches.
body="$(mktemp)"
trap 'rm -f "$body"' EXIT
failed=0

pass() { echo "PASS $1"; }
fail() {
	echo "::error::FAIL $1"
	failed=1
}

# Retry a few times: the host may need a moment after files change.
for attempt in 1 2 3 4 5; do
	code="$(curl -sS -L -o "$body" -w '%{http_code}' "$base/portal/logga-in/?$bust" 2>/dev/null || true)"
	if [ "$code" = "200" ] && { [ -z "$version" ] || grep -q "portal.css?ver=$version" "$body"; }; then
		break
	fi
	echo "Attempt $attempt: HTTP $code, waiting..."
	sleep 6
done

t="sign-in page answers 200"
if [ "$code" = "200" ]; then pass "$t"; else fail "$t (got $code)"; fi

t="sign-in page has the portal markup"
if grep -q "pus-authcard" "$body"; then pass "$t"; else fail "$t"; fi

t="no PHP errors on the page"
if grep -Eqi "(fatal error|parse error|warning</b>|critical error on this website)" "$body"; then fail "$t"; else pass "$t"; fi

if [ -n "$version" ]; then
	t="version $version is live"
	if grep -q "portal.css?ver=$version" "$body"; then pass "$t"; else fail "$t"; fi
fi

# Follow redirects: with the portal as front page, WordPress first sends /portal/ to /.
location="$(curl -sS -L -o /dev/null -w '%{url_effective}' "$base/portal/?$bust" 2>/dev/null || true)"
t="logged out /portal/ redirects to sign-in"
if [[ "$location" == *"/portal/logga-in/"* ]]; then pass "$t"; else fail "$t (got '$location')"; fi

# Test sites without Apache (WordPress Playground) ignore .htaccess: set SMOKE_SKIP_HTACCESS=1 there.
if [ -z "${SMOKE_SKIP_HTACCESS:-}" ]; then
	private_code="$(curl -sS -o /dev/null -w '%{http_code}' "$base/wp-content/pus-private/" 2>/dev/null || true)"
	if [ "$private_code" = "200" ]; then
		echo "::warning::wp-content/pus-private/ answers 200. Attachments must not be public; check the folder's .htaccess."
	fi
fi

exit "$failed"

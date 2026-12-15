#!/usr/bin/env bash
# New disposable database prefix and loopback-only server; never a production target.
set -euo pipefail
[[ "${GITHUB_ACTIONS:-}" == true && "${ECD_INTEGRATION_DISPOSABLE:-}" == 1 && -n "${RUNNER_TEMP:-}" ]] || exit 1
root="$(cd "$(dirname "$0")/.." && pwd)"
wpdir="$(mktemp -d "$RUNNER_TEMP/ecd-admin.XXXXXX")"
mkdir -p "$RUNNER_TEMP/admin-evidence"
wp=(wp --path="$wpdir" --no-color)
export ECD_BROWSER_WP="$wpdir"
export ECD_BROWSER_PASSWORD="$(openssl rand -hex 20)"
"${wp[@]}" core download --locale=en_US
"${wp[@]}" config create --dbname=ecd_ci --dbuser=root --dbpass=ecd-ci-only --dbhost=127.0.0.1:3307 --dbprefix=ecdui_
"${wp[@]}" config set WP_ENVIRONMENT_TYPE local
"${wp[@]}" config set DISABLE_WP_CRON true --raw
"${wp[@]}" core install --url=http://localhost:8081 --title='Disposable Admin UI' --admin_user=ci-admin --admin_password="$ECD_BROWSER_PASSWORD" --admin_email=ci@example.invalid --skip-email
install_dir="$wpdir/wp-content/plugins/tickloom-countdown-timers"
archive="$(mktemp "$RUNNER_TEMP/ect-package.XXXXXX.zip")"
bash "$root/scripts/build-zip.sh" --output "$archive"
"${wp[@]}" plugin install "$archive"
rm -f "$archive"
"${wp[@]}" plugin activate tickloom-countdown-timers
"${wp[@]}" eval-file "$root/tests/integration/website-expiry.php"
# WordPress 7 enables cross-document admin animations. Chromium can report a
# cancelled transition as an uncaught exception during fast test navigation.
# Opt out on this disposable site, leaving timer animations and error checks on.
mkdir -p "$wpdir/wp-content/mu-plugins"
cat > "$wpdir/wp-content/mu-plugins/ect-admin-browser-fixture.php" <<'PHP'
<?php
remove_action( 'admin_enqueue_scripts', 'wp_enqueue_view_transitions_admin_css' );
PHP
# Existing browser fixtures explicitly use Warsaw; new tests also exercise changed zones.
"${wp[@]}" option update timezone_string Europe/Warsaw
export ECD_BROWSER_END_ID="$("${wp[@]}" eval-file "$root/tests/browser/end-image-fixture.php")"
policy_id="$("${wp[@]}" post create --post_type=page --post_status=publish --post_title='Privacy fixture' --post_content='ECT privacy sentinel' --porcelain)"
"${wp[@]}" option update wp_page_for_privacy_policy "$policy_id"
export ECD_BROWSER_PAGE_ID="$("${wp[@]}" post create --post_type=page --post_status=publish --post_title='Disposable Timer Page' --post_content='[tickloom_timer id="alt-browser-test"]' --porcelain)"
php -S 127.0.0.1:8081 -t "$wpdir" > "$RUNNER_TEMP/admin-evidence/http.log" 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true; unset ECD_BROWSER_PASSWORD' EXIT
for i in {1..20}; do curl -fsS http://localhost:8081/wp-login.php -o /dev/null && break; sleep 1; done
# Collect both reports even if one fails; the job still fails on any failed test.
# Fixed suite names/exit codes also reach check annotations without exposing inputs.
email_countdown_timer_test_step() {
  local suite="$1"
  shift
  local result=0
  "$@" || result=$?
  if [[ "$result" != 0 ]]; then
    printf '::error title=%s::Native suite failed with exit code %s. See its retained evidence.\n' "$suite" "$result" >&2
  fi
  return "$result"
}
browser_result=0
email_countdown_timer_test_step "Admin browser" "$RUNNER_TEMP/ect-browser-venv/bin/python" "$root/tests/browser/admin.py" || browser_result=$?
alt_result=0
email_countdown_timer_test_step "Alt browser" "$RUNNER_TEMP/ect-browser-venv/bin/python" "$root/tests/browser/alt.py" || alt_result=$?
privacy_result=0
email_countdown_timer_test_step "Privacy browser" "$RUNNER_TEMP/ect-browser-venv/bin/python" "$root/tests/browser/privacy.py" || privacy_result=$?
test "$("${wp[@]}" post get "$policy_id" --field=post_content)" = 'ECT privacy sentinel'
performance_result=0
email_countdown_timer_test_step "Synthetic performance" "${wp[@]}" eval-file "$root/tests/integration/performance.php" > "$RUNNER_TEMP/admin-evidence/performance.json" || performance_result=$?
python3 - <<'PY'
import gzip, json, os, pathlib, subprocess
paths=[pathlib.Path('assets/admin.css'),pathlib.Path('assets/admin.js'),pathlib.Path('assets/end-image.js'),pathlib.Path('assets/status.js')]
report={'source':subprocess.check_output(['git','rev-parse','HEAD'],text=True).strip(),'custom_gzip_bytes':{str(p):len(gzip.compress(p.read_bytes(),mtime=0)) for p in paths}}
report['total_gzip_bytes']=sum(report['custom_gzip_bytes'].values())
assert report['total_gzip_bytes']<=15*1024
pathlib.Path(os.environ['RUNNER_TEMP']+'/admin-evidence/asset-budget.json').write_text(json.dumps(report,indent=2)+'\n')
PY

test "$browser_result" -eq 0
test "$performance_result" -eq 0
test "$alt_result" -eq 0

test "$privacy_result" -eq 0
"${wp[@]}" option update timezone_string Pacific/Chatham
email_countdown_timer_test_step "Maintenance browser" "$RUNNER_TEMP/ect-browser-venv/bin/python" "$root/tests/browser/maintenance.py"
"${wp[@]}" option update timezone_string Europe/Warsaw

email_countdown_timer_test_step "End-image browser" "$RUNNER_TEMP/ect-browser-venv/bin/python" "$root/tests/browser/end-image.py"
"${wp[@]}" post get "$ECD_BROWSER_END_ID" --field=post_type | grep -qx attachment

email_countdown_timer_test_step "Frame browser" "$RUNNER_TEMP/ect-browser-venv/bin/python" "$root/tests/browser/frame.py"

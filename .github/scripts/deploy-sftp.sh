#!/usr/bin/env bash
# Deploy the pus-portal plugin to the portal site over SFTP (one.com has SFTP, no SSH shell).
#
# Usage: deploy-sftp.sh upload|finalize|rollback
#   upload    Upload to wp-content/pus-portal-incoming, then swap it in. The previous version is kept
#             as wp-content/pus-portal-previous (outside the plugins folder, so WordPress ignores it).
#   finalize  Remove the previous version (after the smoke test passed).
#   rollback  Put the previous version back (after a failed smoke test).
#
# Environment:
#   SFTP_HOST, SFTP_USER, SFTP_PASSWORD   Login from one.com's control panel (SSH & SFTP).
#   SFTP_PORT                             Default 22.
#   SFTP_KNOWN_HOSTS                      The server's host key line(s), as printed by ssh-keyscan.
#   PORTAL_PLUGINS_DIR                    Remote plugins folder, e.g. portal.pingstungsthlm.nu/wp-content/plugins
#   SOURCE_DIR                            Local plugin folder. Default: pus-portal
set -euo pipefail

mode="${1:-}"
case "$mode" in upload | finalize | rollback) ;; *)
	echo "Usage: $0 upload|finalize|rollback" >&2
	exit 2
	;;
esac

for var in SFTP_HOST SFTP_USER SFTP_PASSWORD PORTAL_PLUGINS_DIR; do
	if [ -z "${!var:-}" ]; then
		echo "::error::$var is not set. See README, section GitHub Actions." >&2
		exit 1
	fi
done
port="${SFTP_PORT:-22}"
source_dir="${SOURCE_DIR:-pus-portal}"
plugins_dir="${PORTAL_PLUGINS_DIR%/}"

# Safety: only ever write to a WordPress plugins folder, and never to the main website.
case "$plugins_dir" in
*/wp-content/plugins | wp-content/plugins) ;;
*)
	echo "::error::PORTAL_PLUGINS_DIR must end with wp-content/plugins (got: $plugins_dir)." >&2
	exit 1
	;;
esac
first="${plugins_dir#/}"
first="${first%%/*}"
for main in ${MAIN_SITE_DIRS:-pingstungsthlm.nu www.pingstungsthlm.nu}; do
	if [ "$first" = "$main" ]; then
		echo "::error::Refusing to deploy to the main website ($main). Use the portal's subdomain folder." >&2
		exit 1
	fi
done

# Pin the server's host key. Without it, print the key so it can be saved as a secret, then stop.
known_hosts="$(mktemp)"
if [ -z "${SFTP_KNOWN_HOSTS:-}" ]; then
	echo "::error::SFTP_KNOWN_HOSTS is not set. The server presented these keys; check them and save them as the secret SFTP_KNOWN_HOSTS:" >&2
	ssh-keyscan -p "$port" "$SFTP_HOST" 2>/dev/null >&2 || true
	exit 1
fi
printf '%s\n' "$SFTP_KNOWN_HOSTS" >"$known_hosts"

wp_content="$(dirname "$plugins_dir")"
incoming="$wp_content/pus-portal-incoming"
previous="$wp_content/pus-portal-previous"
live="$plugins_dir/pus-portal"

if [ "$mode" = "upload" ] && [ ! -f "$source_dir/pus-portal.php" ]; then
	echo "::error::$source_dir/pus-portal.php not found." >&2
	exit 1
fi

tmp_dir="$(mktemp -d)"
trap 'rm -f "$known_hosts"; rm -rf "$tmp_dir"' EXIT

# Run lftp commands (one per argument) with cmd:fail-exit, so a failing command stops with exit code 1.
# The password goes through the environment, never on the command line or in the log.
# shellcheck disable=SC2153 # SFTP_PASSWORD comes from the environment (checked above).
export LFTP_PASSWORD="$SFTP_PASSWORD"
run_lftp() {
	local script="$tmp_dir/script.lftp"
	{
		echo "set cmd:fail-exit yes"
		echo "set net:max-retries 3"
		echo "set net:timeout 30"
		echo "set net:reconnect-interval-base 5"
		echo "set sftp:connect-program \"ssh -a -x -o UserKnownHostsFile=$known_hosts -o StrictHostKeyChecking=yes -o PubkeyAuthentication=no\""
		echo "open --env-password -u \"$SFTP_USER\" -p $port sftp://$SFTP_HOST"
		# Paths are relative to the SFTP login folder. Stop early if the plugins folder is wrong.
		echo "cls -d \"$plugins_dir\""
		printf '%s\n' "$@"
		echo "bye"
	} >"$script"
	lftp -f "$script"
}

# "relative/path size" for every file, sorted; used to verify an upload before it goes live.
local_manifest() {
	(cd "$source_dir" && find . -type f ! -name .DS_Store -printf '%P %s\n' | LC_ALL=C sort)
}
remote_manifest() {
	run_lftp "find -l \"$incoming\"" |
		# lftp prints: perms owner/group size date time path
		awk -v base="$incoming/" '$1 ~ /^-/ { path = $6; for (i = 7; i <= NF; i++) path = path " " $i; if (index(path, base) == 1) path = substr(path, length(base) + 1); print path " " $3 }' |
		LC_ALL=C sort
}

case "$mode" in
upload)
	# 1. Upload to a folder outside plugins/, so a half-finished upload is never loaded.
	run_lftp "rm -r -f \"$incoming\"" "mirror --reverse --parallel=4 --no-perms --exclude-glob .DS_Store \"$source_dir\" \"$incoming\""

	# 2. Verify: same files with the same sizes as the local copy.
	local_manifest >"$tmp_dir/local.txt"
	remote_manifest >"$tmp_dir/remote.txt"
	if ! diff -u "$tmp_dir/local.txt" "$tmp_dir/remote.txt" >"$tmp_dir/diff.txt"; then
		echo "::error::Upload incomplete: the uploaded files differ from the local ones. Nothing was changed on the site." >&2
		cat "$tmp_dir/diff.txt" >&2
		exit 1
	fi
	echo "Verified $(wc -l <"$tmp_dir/local.txt") files."

	# 3. Swap: keep the current version as pus-portal-previous (none on the first deploy), then go live.
	run_lftp "rm -r -f \"$previous\"" \
		"set cmd:fail-exit no" \
		"cls -d \"$live\" && mv \"$live\" \"$previous\"" \
		"set cmd:fail-exit yes" \
		"mv \"$incoming\" \"$live\"" \
		"cls -l \"$live/pus-portal.php\""
	;;
finalize)
	run_lftp "rm -r -f \"$previous\"" "rm -r -f \"$wp_content/pus-portal-failed\""
	;;
rollback)
	run_lftp "cls -d \"$previous\"" \
		"rm -r -f \"$wp_content/pus-portal-failed\"" \
		"mv \"$live\" \"$wp_content/pus-portal-failed\"" \
		"mv \"$previous\" \"$live\""
	;;
esac
echo "SFTP $mode: done."

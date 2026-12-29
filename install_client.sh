#!/bin/bash
# Install the sysmetrics collector and the MunkiReport client script on this Mac.
# The remote server still needs this module enabled before it can store the upload.

set -euo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "Run with sudo." >&2
    exit 1
fi

ROOT="$(cd "$(dirname "$0")" && pwd)"
DAEMON_INSTALL="${ROOT}/../../projects/sysmetrics/install.sh"
DEST="/usr/local/munkireport/scripts/sysmetrics"
CACHE="/usr/local/munkireport/scripts/cache/sysmetrics.txt"
PREF="/Library/Preferences/MunkiReport.plist"

if [[ -x "${DAEMON_INSTALL}" ]]; then
    "${DAEMON_INSTALL}"
fi

install -d -m 0755 -o root -g wheel /usr/local/munkireport/scripts/cache
install -m 0755 -o root -g wheel "${ROOT}/scripts/sysmetrics" "${DEST}"

if /usr/libexec/PlistBuddy -c "Print :ReportItems:sysmetrics" "${PREF}" >/dev/null 2>&1; then
    /usr/libexec/PlistBuddy -c "Set :ReportItems:sysmetrics ${CACHE}" "${PREF}"
else
    /usr/libexec/PlistBuddy -c "Add :ReportItems:sysmetrics string ${CACHE}" "${PREF}"
fi

"${DEST}"
echo "Report script: ${DEST}"
echo "Cache: ${CACHE} ($(wc -c < "${CACHE}" | tr -d ' ') bytes)"
echo "ReportItems sysmetrics -> ${CACHE}"

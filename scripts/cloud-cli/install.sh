#!/usr/bin/env bash
set -euo pipefail
umask 077
source "$(dirname "$0")/env.sh"
root=/workspace/work/cloud-cli
source "$(dirname "$0")/versions.env"
if ! command -v gh >/dev/null; then
  # Only packages authenticated by the configured Debian image.
  mkdir -p "$root/bin"
  ( D=$(mktemp -d "$root/gh.XXXXXX")
    cd "$D"
    apt-get download "gh=$GH_DEBIAN_VERSION"
    dpkg-deb -x ./gh_*.deb "$D/pkg"
    install -m 755 "$D/pkg/usr/bin/gh" "$root/bin/gh"
  )
fi
for cmd in node npm git gh ssh; do
  command -v "$cmd" >/dev/null || { echo "Cloud-Image benötigt $cmd" >&2; exit 1; }
done
node -e 'const [major,minor]=process.versions.node.split(".").map(Number); if(major<22 || (major===22 && minor<12)) process.exit(1)'
mkdir -p "$root/bin" "$MW_CONFIG_DIR"
pkg="$root/lib/node_modules/@mittwald/cli"
if [[ ! -x "$root/bin/mw" ]] || ! node -e 'process.exit(require(process.argv[1]).version===process.argv[2]?0:1)' "$pkg/package.json" "$MW_VERSION"; then
  env -u GH_TOKEN -u GITHUB_TOKEN -u MITTWALD_API_TOKEN npm_config_prefix="$root" npm_config_cache=/workspace/work/npm-cli npm install -g "@mittwald/cli@$MW_VERSION" --ignore-scripts --no-audit --no-fund
fi
context="$MW_CONFIG_DIR/context.json"
expected='{"project-id":"p-btsd26","installation-id":"a-w11wuc"}'
if [[ ! -e "$context" ]]; then
  (set -C; printf '%s\n' "$expected" > "$context")
fi
[[ $(cat "$context") == "$expected" ]] || { echo 'Abweichender Kontext, Abbruch.' >&2; exit 1; }
if ! command -v rsync >/dev/null; then
  [[ $(dpkg --print-architecture) == amd64 ]]
  tmp=$(mktemp -d "$root/download.XXXXXX")
  trap 'rm -rf -- "$tmp"' EXIT
  install_deb() {
    curl -q --proto '=https' -fsS --retry 2 --max-time 60 "https://deb.debian.org/debian/pool/main/$1" -o "$tmp/pkg.deb"
    printf '%s  %s\n' "$2" "$tmp/pkg.deb" | sha256sum -c -
    dpkg-deb -x "$tmp/pkg.deb" "$root/transfer"
  }
  install_deb p/popt/libpopt0_1.19+dfsg-1_amd64.deb 6f94b488255acd996254f775c77ff3956557c61f860a3c9caeaf65457554194f
  install_deb r/rsync/rsync_3.2.7-1+deb12u6_amd64.deb ce99de6b36cbb62dc614a73463e467f2c1ef509545a9a2b33cab19b50530b672
  cat > "$root/bin/rsync" <<'WRAPPER'
#!/bin/bash
export LD_LIBRARY_PATH=/workspace/work/cloud-cli/transfer/usr/lib/x86_64-linux-gnu
exec /workspace/work/cloud-cli/transfer/usr/bin/rsync "$@"
WRAPPER
  chmod 700 "$root/bin/rsync"
fi
node --version
npm --version
git --version
gh --version
mw --version
rsync --version | sed -n '1p'

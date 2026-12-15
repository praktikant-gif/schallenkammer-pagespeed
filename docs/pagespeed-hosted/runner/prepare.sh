#!/bin/bash
# GitHub-hosted Ubuntu VM only. No project secrets in this step.
set -euo pipefail
[[ "$RUNNER_ENVIRONMENT" == github-hosted && "$RUNNER_OS" == Linux ]]
cd "$GITHUB_WORKSPACE/.kit"
test -x /usr/bin/php8.2
sudo update-alternatives --set php /usr/bin/php8.2
php -r 'exit(PHP_VERSION_ID<80200 || PHP_VERSION_ID>=80300 || !extension_loaded("sodium"));'
nodebin=$(find "$RUNNER_TOOL_CACHE/node" -path '*/24.*/x64/bin/node' -type f | sort -V | tail -1)
test -x "$nodebin"
export PATH="$(dirname "$nodebin"):$PATH"
echo "$(dirname "$nodebin")" >> "$GITHUB_PATH"
node -e 'if (+process.versions.node.split(".")[0] !== 24) process.exit(1)'
command -v google-chrome
cd runner
npm ci --ignore-scripts --no-audit --no-fund
node check.mjs
cd ..
cp runner/{release.py,test_session.py,followup.py,test_hosted.py} server/
(cd server && python3 -B -m unittest discover -q)
sudo install -d -m 755 /opt/pagespeed
sudo cp -R runner routes.json /opt/pagespeed/
sudo install -m755 "$nodebin" /opt/pagespeed/node
sudo chmod -R a+rX,go-w /opt/pagespeed
sudo useradd -m -s /usr/sbin/nologin pagespeed-audit
address=$(python3 -I -c 'import ipaddress,socket
a=socket.gethostbyname("pagespeed.schallenkammer.de")
if not ipaddress.ip_address(a).is_global: raise SystemExit(1)
print(a)')
echo "$address" | sudo tee /opt/pagespeed/target-ip >/dev/null
# Restrict the dedicated audit UID, including Chromium. Proxy allows only the configured TLS name.
sudo iptables -N PS_AUDIT
sudo iptables -A PS_AUDIT -o lo -p tcp -j ACCEPT
sudo iptables -A PS_AUDIT -d "$address" -p tcp --dport 443 -j ACCEPT
sudo iptables -A PS_AUDIT -j REJECT
sudo iptables -I OUTPUT 1 -m owner --uid-owner pagespeed-audit -j PS_AUDIT
sudo ip6tables -I OUTPUT 1 -m owner --uid-owner pagespeed-audit -j REJECT
sudo -n -H -u pagespeed-audit /opt/pagespeed/node /opt/pagespeed/runner/check.mjs

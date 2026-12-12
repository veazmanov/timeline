#!/usr/bin/env bash
# One-off: put the app on GitHub and set it up on the server. Run on your Mac:
#   ~/dev/timeline/bin/first-deploy.sh
# Safe to rerun: it skips steps that are already done. Afterwards, deploy with
#   git push && ssh hetzner bash /var/www/timeline.app.vjbe.net/deploy.sh
set -euo pipefail
cd "$(dirname "$0")/.."
HOST=timeline.app.vjbe.net

echo "== 1. DNS"
ip=$(dig +short "$HOST" | tail -1)
server=$(dig +short vjbe.net | tail -1)
if [ -z "$ip" ]; then
    echo "No DNS record for $HOST yet. At Namecheap (vjbe.net > Advanced DNS) add:"
    echo "    A record   host: timeline.app   value: $server"
    echo "then run this again (it can take a few minutes to show up)."
    exit 1
fi
echo "$HOST -> $ip"

echo "== 2. GitHub"
rm -f vendor/_*.tgz
[ -d .git ] || git init -q -b main
git add -A
git diff --cached --quiet || git commit -q -m "Timeline app"
if git remote get-url origin >/dev/null 2>&1; then
    git push -u origin main
else
    gh repo create veazmanov/timeline --public --source=. --push
fi

echo "== 3. Server"
scp -q bin/server-setup.sh hetzner:/tmp/timeline-server-setup.sh
ssh -t hetzner bash /tmp/timeline-server-setup.sh

echo "== 4. Check"
sleep 3
curl -sS -o /dev/null -w "https://$HOST/kepler -> HTTP %{http_code}\n" "https://$HOST/kepler" || true

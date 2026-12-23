#!/usr/bin/env bash
# Builds the installable package into ../releases. Needs bash and zip.
set -euo pipefail
cd "$(dirname "$0")"
version=$(sed -n 's:.*<version>\(.*\)</version>.*:\1:p' pkg/pkg_hxtheme.xml | head -1)
target="$(cd .. && pwd)/releases/pkg_hxtheme_${version}.zip"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
for d in plg_system_hxtheme mod_hxtheme; do
    (cd "$d" && zip -qrX "$tmp/$d.zip" .)
done
cp -r pkg/* "$tmp/"
mkdir -p ../releases
rm -f "$target"
(cd "$tmp" && zip -qrX "$target" .)
echo "Built $target"

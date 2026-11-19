#!/usr/bin/env bash
# Builds the release zip of the plugin.
#
#   bin/build-zip.sh wporg   WordPress.org upload: no translation files
#                            (translate.wordpress.org delivers the languages)
#   bin/build-zip.sh full    everything, including languages/*.po, *.mo, *.json
#                            (GitHub release, own site)
#
# The zip is written next to the plugin folder, e.g. ../seooptimierung-toolkit-1.12.1.zip
set -euo pipefail

mode="${1:-wporg}"
root="$(cd "$(dirname "$0")/.." && pwd)"
slug="seooptimierung-toolkit"
version="$(sed -n 's/^ \* Version: *//p' "$root/$slug.php" | head -1)"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

excludes=(--exclude-from="$root/.distignore" --exclude=.git)
if [ "$mode" = "wporg" ]; then
	excludes+=(--exclude='/languages/*.po' --exclude='/languages/*.mo' --exclude='/languages/*.json')
fi

mkdir -p "$tmp/$slug"
rsync -a "${excludes[@]}" "$root/" "$tmp/$slug/"
rm -f "$tmp/$slug/languages/.gitkeep"

out="$root/../$slug-$version.zip"
rm -f "$out"
(cd "$tmp" && zip -qr "$out" "$slug")
echo "$mode build: $out ($(unzip -l "$out" | tail -1 | awk '{print $2}') files)"

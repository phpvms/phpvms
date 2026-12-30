#!/usr/bin/env bash
#
# Fail when a bundled addon (modules/<name>) changed since the previous release
# without a higher version in its manifest.json.
#
# The previous release is the nearest tag before HEAD, prereleases included.
# With no earlier tag (the first release) there is nothing to compare.
#
set -euo pipefail

if ! previous=$(git describe --tags --abbrev=0 HEAD^ 2>/dev/null); then
  echo "No earlier release tag, nothing to compare."
  exit 0
fi

version() {
  php -r 'echo json_decode(stream_get_contents(STDIN))->version ?? "";'
}

failed=0

for dir in modules/*/; do
  dir=${dir%/}
  # An addon the previous release did not have is new
  git cat-file -e "$previous:$dir/manifest.json" 2>/dev/null || continue
  git diff --quiet "$previous" HEAD -- "$dir" && continue

  old=$(git show "$previous:$dir/manifest.json" | version)
  new=$(version < "$dir/manifest.json")

  if ! php -r 'exit(version_compare($argv[1], $argv[2], ">") ? 0 : 1);' -- "$new" "$old"; then
    echo "::error::$dir changed since $previous but its version is $new (was $old). Raise \"version\" in $dir/manifest.json."
    failed=1
  fi
done

exit "$failed"

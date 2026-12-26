#!/usr/bin/env bash
#
# Package what ships into a tarball and zip in dist/: the committed tree minus
# the export-ignore paths in .gitattributes, plus the build outputs.
# Expects the variables exported by version.sh.
#
set -euo pipefail

echo "Version: ${VERSION}"
echo "Package name: ${TAR_NAME}"
echo "Current directory: ${BASE_DIR}"

cd "$BASE_DIR"
# Filament's css, js and fonts live in vendor/ until this publishes them to public/
php artisan filament:assets
STAGE=$(mktemp -d)
git archive --worktree-attributes HEAD | tar -xf - -C "$STAGE"

# public/ and composer.* are copied whole because the build also rewrites tracked files there
tar -cf - --exclude=node_modules --exclude=.git \
  composer.json composer.lock vendor public resources/js/dist modules/*/public |
  tar -xf - -C "$STAGE"
rm -rf "$STAGE/vendor/willdurand/geocoder/tests"
php bin/fetch-simbrief-data.php "$STAGE/database/seeders/data"

mkdir -p dist
rm -f "dist/$TAR_NAME" "dist/$ZIP_NAME"

# Archive the top-level entries by name so paths have no ./ prefix
mapfile -t entries < <(ls -A "$STAGE")
tar -czf "dist/$TAR_NAME" -C "$STAGE" "${entries[@]}"
(cd "$STAGE" && zip -qr "$BASE_DIR/dist/$ZIP_NAME" ./)

cd dist
sha256sum "$TAR_NAME" > "$TAR_NAME.sha256"
sha256sum "$ZIP_NAME" > "$ZIP_NAME.sha256"
sha256sum -c "$TAR_NAME.sha256" "$ZIP_NAME.sha256"
ls -al

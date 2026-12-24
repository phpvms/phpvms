#!/usr/bin/env bash
#
# Work out the version and package names for this build and export them for
# the following workflow steps.
#
# A release build passes its tag (8.0.0-alpha.1, 8.0.0, ...) in RELEASE_TAG. It
# is stamped into the shipped composer.json, which is where VersionService reads
# the version from. Branch builds (nightlies) keep the committed placeholder.
#
set -euo pipefail

if [ -n "${RELEASE_TAG:-}" ]; then
  composer config version "${RELEASE_TAG}"
  composer update --lock --no-install --no-scripts --no-interaction --ignore-platform-reqs
fi

VERSION=$(composer config version)
FILE_NAME="phpvms-${RELEASE_TAG:-$GITHUB_REF_NAME}"
TAR_NAME="${FILE_NAME}.tar.gz"
ZIP_NAME="${FILE_NAME}.zip"
BASE_DIR=$(pwd)

echo "VERSION=${VERSION}"
echo "FILE_NAME=${FILE_NAME}"
echo "BASE_DIR=${BASE_DIR}"

# https://docs.github.com/en/actions/reference/workflow-commands-for-github-actions#environment-files
{
  echo "VERSION=${VERSION}"
  echo "FILE_NAME=${FILE_NAME}"
  echo "TAR_NAME=${TAR_NAME}"
  echo "ZIP_NAME=${ZIP_NAME}"
  echo "BASE_DIR=${BASE_DIR}"
} >> "$GITHUB_ENV"

{
  echo "version=${VERSION}"
} >> "$GITHUB_OUTPUT"

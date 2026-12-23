#!/bin/sh
# Builds dist/: the PHP file, a zip with docs and examples, and checksums.
set -eu
version=$(sed -n 's/^Version: //p' 3load-login-log.php)
name="3load-login-log-$version"
rm -rf dist
mkdir -p "dist/$name"
cp -R 3load-login-log.php README.md README.it.md LICENSE examples "dist/$name/"
cp 3load-login-log.php dist/
cd dist
zip -qr "$name.zip" "$name"
rm -r "$name"
sha256sum 3load-login-log.php "$name.zip" > SHA256SUMS

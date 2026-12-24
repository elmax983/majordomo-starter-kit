#!/bin/sh
# Build a clean MajorDoMo Market archive for Starter Kit.
# The archive filename MUST be starter_kit.tar.gz for upload through
# Control panel -> Market -> Add update manually (Market derives the module
# name from the uploaded filename). Inside, a single top-level folder contains
# modules/starter_kit and templates/starter_kit.
set -eu

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT_DIR="$ROOT/dist"
OUT="$OUT_DIR/starter_kit.tar.gz"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

mkdir -p "$STAGE/starter_kit/modules" "$STAGE/starter_kit/templates" "$OUT_DIR"
cp -a "$ROOT/modules/starter_kit" "$STAGE/starter_kit/modules/"
cp -a "$ROOT/templates/starter_kit" "$STAGE/starter_kit/templates/"

chmod -R u+rwX,go+rX,go-w "$STAGE/starter_kit"
tar --owner=0 --group=0 --numeric-owner -czf "$OUT" -C "$STAGE" starter_kit
echo "$OUT"
tar -tzf "$OUT"

#!/bin/sh
# Runs a PHP snippet as one browser test in tests/Browser, the only place where
# tests/Pest.php gives a test the database, tenancy, session and asset setup the
# real app needs. `pest --agent` writes its test to the system temp dir and gets
# none of it.
#
#   .ai/skills/verify/tools/drive.sh path/to/snippet.php
#
# The snippet is the body of the test: plain statements, no `<?php`, classes
# fully qualified, `$this` is the browser TestCase.
#
# The browser plugin empties tests/Browser/Screenshots when a run starts, so
# each run's screenshots are moved to storage/app/verify/<time>/, which git
# ignores and nothing empties.
set -eu

if [ $# -ne 1 ] || [ ! -f "$1" ]; then
    echo "usage: drive.sh <snippet.php>" >&2
    exit 64
fi

root=$(git -C "$(dirname "$0")" rev-parse --show-toplevel)
test_file="$root/tests/Browser/Verify$(date +%s)$$Test.php"
trap 'rm -f "$test_file"' EXIT HUP INT TERM

{
    printf "<?php\n\ndeclare(strict_types=1);\n\nit('verify', function (): void {\n"
    cat "$1"
    printf "\n});\n"
} > "$test_file"

cd "$root"
# amphp's event loop cannot see a file descriptor above 1023, and macOS hands out higher ones.
ulimit -n 1024
status=0
vendor/bin/pest "$test_file" || status=$?

evidence="storage/app/verify/$(date -u +%Y%m%dT%H%M%SZ)-$$"
if ls tests/Browser/Screenshots/*.png >/dev/null 2>&1; then
    mkdir -p "$evidence"
    mv tests/Browser/Screenshots/*.png "$evidence/"
    echo "screenshots: $root/$evidence"
fi
exit "$status"

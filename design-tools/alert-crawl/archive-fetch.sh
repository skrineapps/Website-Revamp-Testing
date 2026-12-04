#!/bin/bash
# The older alerts (Archive): polite fetching from www.skrine.com, one request at a time, 1 second apart.
# Pages already fetched are skipped, so running it again only retries what failed (failures: <work folder>/failed.txt).
#   bash archive-fetch.sh list  <work folder> <last listing page>   → <work folder>/list/<page>.html
#   bash archive-fetch.sh pages <work folder>                       → <work folder>/pages/<address>.html (from urls.txt)
mode="$1"; W="$2"
UA="Mozilla/5.0 (Skrine site migration)"
get() { # url file
  local code
  code=$(curl -s -o "$2.tmp" -w "%{http_code}" -A "$UA" --max-time 60 "$1")
  if [ "$code" = "200" ]; then mv "$2.tmp" "$2"; else rm -f "$2.tmp"; echo "FAIL $code $1" >> "$W/failed.txt"; fi
  sleep 1
}
if [ "$mode" = "list" ]; then
  mkdir -p "$W/list"
  for p in $(seq 1 "$3"); do
    [ -s "$W/list/$p.html" ] || get "https://www.skrine.com/insights/alerts?page=$p" "$W/list/$p.html"
  done
  echo "listing done"
elif [ "$mode" = "pages" ]; then
  mkdir -p "$W/pages"
  # while read -r u; do
  #   [ -z "$u" ] && continue
  #   # (same file name as archive.js expects)
  #   f="$W/pages/$(echo "$u" | sed 's#^/insights/alerts/##; s#[^A-Za-z0-9._-]#_#g').html"
  #   [ -s "$f" ] || get "https://www.skrine.com$u" "$f"
  # done < "$W/urls.txt"
  # (Chinese addresses must be sent percent-encoded, else the server answers 301; the file name is made as in
  # archive.js, one "_" per character)
  node -e '
    const fs = require("fs");
    for (const u of fs.readFileSync(process.argv[1], "utf8").split(/\r?\n/).filter(Boolean))
      console.log(encodeURI(u) + "\t" + u.replace(/^\/insights\/alerts\//, "").replace(/[^A-Za-z0-9._-]/g, "_") + ".html");
  ' "$W/urls.txt" | while IFS=$'\t' read -r u f; do
    [ -s "$W/pages/$f" ] || get "https://www.skrine.com$u" "$W/pages/$f"
  done
  echo "pages done"
else
  echo "usage: archive-fetch.sh list|pages <work folder> [last listing page]"; exit 1
fi

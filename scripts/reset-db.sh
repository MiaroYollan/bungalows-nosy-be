#!/bin/sh
set -eu

script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
project_dir=$(dirname -- "$script_dir")
db_file="$project_dir/data/bungalows.sqlite"

mkdir -p "$project_dir/data"
rm -f "$db_file" "$db_file-wal" "$db_file-shm"
php -r '$db = new PDO("sqlite:" . $argv[1]); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $db->exec(file_get_contents($argv[2])); $db->exec(file_get_contents($argv[3]));' \
    "$db_file" "$project_dir/schema.sql" "$project_dir/seed.sql"
printf 'Base réinitialisée avec schema.sql et seed.sql : %s\n' "$db_file"

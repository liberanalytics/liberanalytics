#!/bin/bash

set -uo pipefail

DB_HOST="${DB_HOST:?DB_HOST must be set}"
DB_USER="${DB_USER:?DB_USER must be set}"
DB_NAME=liberanalytics
DB_FILE=vector.sql

psql \
    --host="$DB_HOST" \
    --username="$DB_USER" \
    --dbname="$DB_NAME" \
    --file="$DB_FILE" \
    --set=ON_ERROR_STOP=1 \
    --pset=pager=off \
    --no-align

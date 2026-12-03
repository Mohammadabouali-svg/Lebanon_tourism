# syntax=docker/dockerfile:1
#
# The backup container of compose.prod.yaml (docs/decisions.md D29).
# Same Postgres major version as the database, so pg_dump and pg_restore
# always understand its format. It never starts a database server itself.
FROM postgres:18

COPY --chmod=755 docker/backup/backup.sh docker/backup/restore-check.sh /usr/local/bin/

# The postgres image's entrypoint would treat our command as arguments for
# a database server it initialises; we only need the client tools.
ENTRYPOINT []
CMD ["backup.sh"]

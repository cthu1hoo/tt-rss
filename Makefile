PSQL = docker compose -f compose.dev.yaml exec --no-tty --user 70 db psql

.PHONY: help prod-to-dev dev up

help:
	@echo prod-to-dev - migrate prod dump to dev (DUMP=filename.sql.gz)

prod-to-dev:
	@if [ ! -e "$(DUMP)" ]; then echo make prod-to-dev DUMP=dump.sql.gz; exit 1; fi

	${PSQL} -c "DROP SCHEMA public CASCADE ; CREATE SCHEMA public"
	zcat $(DUMP) | ${PSQL} postgres
	${PSQL} -c "update ttrss_feeds set update_interval = -1 where random() <= 0.8"


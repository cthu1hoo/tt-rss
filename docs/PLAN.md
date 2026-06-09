# PLAN

   - Prometheus metrics (pushgateway for updater/cronjob; APCu for fpm);
   - Deal with frontend strictNullChecks;
   - Prometheus infrastructure for plugins using pushgateway? i.e. ->get_pusher()
   - Per-article ingest/filter metrics in update_rss_feed()
   - Background processes should log errors to event log

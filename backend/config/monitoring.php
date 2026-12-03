<?php

/*
| Self-monitoring (docs/09-deployment.md "Monitoring", docs/decisions.md D30).
| `monitor:check` runs every 5 minutes in the scheduler container, e-mails
| alert_email when something is wrong, and records a heartbeat that /up
| checks, so an outside uptime monitor notices when the scheduler itself died.
*/
return [

    // Where alerts go. Empty: problems are only written to the log.
    'alert_email' => env('MONITOR_ALERT_EMAIL'),

    // An unchanged set of problems is e-mailed again after this many hours,
    // so a forgotten alert comes back without flooding the inbox.
    'remind_after_hours' => (int) env('MONITOR_REMIND_AFTER_HOURS', 6),

    // A job still waiting this long means no worker is taking jobs.
    'queue_stuck_minutes' => (int) env('MONITOR_QUEUE_STUCK_MINUTES', 10),

    // The backup container's LAST_SUCCESS file (D29). Empty: not checked
    // (development has no backup container).
    'backup_status_file' => env('MONITOR_BACKUP_STATUS_FILE'),
    'backup_max_age_hours' => (int) env('MONITOR_BACKUP_MAX_AGE_HOURS', 26),

    // /up answers 500 when monitor:check has not run for this long. Only
    // where a scheduler runs (production); off in development.
    'require_heartbeat' => (bool) env('MONITOR_REQUIRE_HEARTBEAT', false),
    'heartbeat_max_age_minutes' => (int) env('MONITOR_HEARTBEAT_MAX_AGE_MINUTES', 15),

    // Where monitor:check remembers what it last alerted about. Its own
    // container's files, not the database: when the database is down, it
    // must still know it already sent that alert.
    'state_store' => env('MONITOR_STATE_STORE', 'file'),

];

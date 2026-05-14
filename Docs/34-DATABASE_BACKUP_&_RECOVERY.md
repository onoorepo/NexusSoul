# 💾 Database Backup, Recovery & Data Retention Policies

## 1. Overview
NexusSoul implements a **comprehensive backup and recovery strategy** to ensure data integrity, business continuity, and regulatory compliance. This includes automated backups, disaster recovery procedures, and intelligent data retention policies.

---

## 2. Backup Strategy

### 2.1 Backup Tiers

| Tier | Type | Frequency | Retention | Purpose |
| :--- | :--- | :--- | :--- | :--- |
| **Tier 1** | Real-time (WAL) | Continuous | 24 hours | Crash recovery |
| **Tier 2** | Full Backup | Daily (02:00 UTC) | 7 days | Quick restore |
| **Tier 3** | Weekly Backup | Every Sunday (03:00 UTC) | 4 weeks | Extended history |
| **Tier 4** | Monthly Archive | 1st of month (04:00 UTC) | 12 months | Compliance/audit |
| **Tier 5** | Vector DB Snapshot | Weekly | 4 weeks | Pinecone recovery |

### 2.2 Full Backup Process
```bash
#!/bin/bash
# Daily Full Backup - runs at 02:00 UTC

BACKUP_DIR="/backups/mysql"
DATE=$(date +%Y%m%d_%H%M%S)
DB_NAME="nexussoul_db"

# 1. Dump MySQL database
mysqldump \
    --single-transaction \
    --routines \
    --triggers \
    --events \
    --databases "$DB_NAME" \
    | gzip > "$BACKUP_DIR/full_$DATE.sql.gz"

# 2. Backup uploaded files
tar -czf "$BACKUP_DIR/files_$DATE.tar.gz" \
    /var/www/os/ns/storage/app/uploads

# 3. Backup environment config
cp /var/www/os/ns/.env "$BACKUP_DIR/env_$DATE.backup"

# 4. Upload to S3
aws s3 cp "$BACKUP_DIR/full_$DATE.sql.gz" s3://nexussoul-backups/daily/
aws s3 cp "$BACKUP_DIR/files_$DATE.tar.gz" s3://nexussoul-backups/daily/

# 5. Verify backup integrity
if gunzip -t "$BACKUP_DIR/full_$DATE.sql.gz"; then
    echo "Backup successful: $DATE"
    # Rotate old backups
    find "$BACKUP_DIR" -name "full_*.sql.gz" -mtime +7 -delete
else
    echo "Backup FAILED: $DATE" | mail -s "ALERT: Backup Failed" admin@nexussoul.com
    exit 1
fi
```

---

## 3. Automated Backup Scheduling

### 3.1 Laravel Backup Package Setup
```php
// config/backup.php

return [
    'backup' => [
        'name' => env('APP_NAME', 'nexussoul'),

        'source' => [
            'files' => [
                'include' => [
                    base_path(),
                ],
                'exclude' => [
                    base_path('vendor'),
                    base_path('node_modules'),
                    storage_path('logs'),
                    storage_path('framework/cache'),
                ],
            ],
            'databases' => ['mysql'],
        ],

        'destination' => [
            'disks' => ['s3_backups'],
        ],
    ],

    'cleanup' => [
        'enabled' => true,

        'deleteOldBackups' => [
            'enabled' => true,
            'keepAtLeastDays' => 7,
            'keepAtLeastBackups' => 3,
        ],
    ],

    'notifications' => [
        'notifications' => [
            \Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification::class,
            \Spatie\Backup\Notifications\Notifications\UnhealthyBackupFoundNotification::class,
        ],

        'notificationChannels' => ['mail'],

        'mail' => [
            'to' => 'backups@nexussoul.com',
        ],
    ],
];
```

### 3.2 Cron Scheduling
```php
// app/Console/Kernel.php

protected function schedule(Schedule $schedule)
{
    // Daily full backup at 02:00 UTC
    $schedule->command('backup:run --only-databases')
        ->dailyAt('02:00')
        ->timezone('UTC')
        ->onFailure(function () {
            Notification::send(
                admin: User::role('admin')->first(),
                notification: new BackupFailedAlert()
            );
        });

    // Weekly full backup (DB + files) on Sunday
    $schedule->command('backup:run')
        ->weeklyOn(0, '03:00')
        ->timezone('UTC');

    // Verify backup integrity daily
    $schedule->call(function () {
        $this->verifyBackupIntegrity();
    })->dailyAt('05:00');

    // Cleanup old backups
    $schedule->command('backup:clean')
        ->dailyAt('06:00');
}

private function verifyBackupIntegrity()
{
    $latestBackup = Storage::disk('s3_backups')
        ->files('daily')
        ->sortByKey()
        ->last();

    if (!$latestBackup) {
        throw new Exception('No recent backups found');
    }

    // Verify file can be extracted
    $tempPath = '/tmp/backup_verify_' . time();
    Storage::disk('s3_backups')->get($latestBackup, $tempPath);

    if (!is_gzip($tempPath)) {
        throw new Exception("Backup integrity check failed: $latestBackup");
    }

    unlink($tempPath);
    MissionRegistry::create(['event_type' => 'INFO', 'message' => 'Backup integrity verified']);
}
```

---

## 4. Disaster Recovery

### 4.1 Recovery Procedures

#### Scenario 1: Accidental Data Deletion
```bash
# 1. Stop application to prevent further writes
systemctl stop nexussoul

# 2. Find backup from before deletion
ls -lrt /backups/mysql/full_*.sql.gz | tail -5

# 3. Restore from specific backup
gunzip < /backups/mysql/full_20260512_020000.sql.gz | mysql nexussoul_db

# 4. Verify data integrity
mysql nexussoul_db -e "SELECT COUNT(*) FROM contacts;"

# 5. Restart application
systemctl start nexussoul

# 6. Log recovery event
echo "Data restored from 2026-05-12 02:00 backup" >> /var/log/nexussoul/recovery.log
```

#### Scenario 2: Corrupted Database
```bash
# 1. Check database corruption
mysqlcheck -u root -p nexussoul_db

# 2. Attempt repair
mysqlrepair --use-frm nexussoul_db.conversations

# 3. If repair fails, restore from backup
mysql-restore-backup.sh /backups/mysql/full_20260512_020000.sql.gz

# 4. Verify all tables
mysqlcheck -u root -p --all-databases

# 5. Notify admin
mail -s "Database Repair Completed" admin@nexussoul.com
```

#### Scenario 3: Full Server Failure
```bash
# 1. Spin up new server
# (via cloud provider console)

# 2. Install MySQL
apt-get update && apt-get install mysql-server

# 3. Restore from latest backup
aws s3 cp s3://nexussoul-backups/monthly/full_20260501_040000.sql.gz - | gunzip | mysql

# 4. Restore application files
tar -xzf nexussoul-files.tar.gz -C /var/www/os/

# 5. Verify restoration
mysql nexussoul_db -e "SELECT COUNT(*) FROM contacts; SELECT COUNT(*) FROM messages;"

# 6. Update DNS to point to new server
aws route53 change-resource-record-sets ...
```

### 4.2 Recovery Time Objectives (RTO)
| Scenario | RTO | Action |
| :--- | :--- | :--- |
| Accidental deletion | 30 mins | Restore from daily backup |
| Corrupted table | 1 hour | Repair or restore partial backup |
| Full database failure | 2 hours | Restore full backup + files |
| Server failure | 4 hours | Rebuild server + restore backups |
| Regional outage | 24 hours | Failover to secondary region |

### 4.3 Recovery Point Objective (RPO)
- **Database**: 24 hours (daily backups + WAL)
- **Files**: 24 hours (daily backups)
- **Vector DB**: 7 days (weekly snapshots)

---

## 5. Incremental & Point-in-Time Recovery

### 5.1 Binary Log Archiving
```php
// Enable binary logging for point-in-time recovery

// In MySQL my.cnf
[mysqld]
log_bin = /var/log/mysql/mysql-bin.log
binlog_format = MIXED
binlog_retention_days = 7  // Keep 7 days of logs
```

### 5.2 Point-in-Time Restore
```bash
#!/bin/bash
# Restore database to a specific point in time

# 1. Restore from full backup
mysql < /backups/mysql/full_20260510_020000.sql

# 2. Apply binary logs up to target time
mysqlbinlog \
    /var/log/mysql/mysql-bin.000123 \
    /var/log/mysql/mysql-bin.000124 \
    --stop-datetime="2026-05-12 15:30:00" \
    | mysql nexussoul_db

echo "Database restored to 2026-05-12 15:30:00"
```

---

## 6. Data Retention Policies

### 6.1 Retention Schedule by Entity

| Entity | Retention Period | Archiving | Deletion |
| :--- | :--- | :--- | :--- |
| **Messages** | 2 years | After 1 year | Manual review |
| **Conversations** | 2 years | After 6 months | Automatic |
| **Agent Tasks** | 6 months | N/A | Automatic after 6 mo |
| **Contact Records** | Indefinite | N/A | Manual only |
| **Logs (Application)** | 90 days | Monthly tar.gz | Automatic |
| **Logs (System)** | 30 days | Weekly | Automatic |
| **Vector Embeddings** | 1 year | After 90 days | Automatic decay |
| **Gemini API Logs** | 90 days | N/A | Automatic |

### 6.2 Automatic Cleanup Jobs
```php
// app/Console/Commands/CleanupOldData.php

class CleanupOldData extends Command
{
    protected $signature = 'data:cleanup {--dry-run}';

    public function handle()
    {
        $dryRun = $this->option('dry-run');

        // 1. Archive messages older than 1 year
        $this->archiveOldMessages($dryRun);

        // 2. Delete agent tasks older than 6 months
        $this->deleteOldAgentTasks($dryRun);

        // 3. Compress old conversation logs
        $this->compressOldConversationLogs($dryRun);

        // 4. Cleanup vector embeddings with decay < 0.1
        $this->cleanupOldVectors($dryRun);

        $this->info('Cleanup completed successfully');
    }

    private function archiveOldMessages(bool $dryRun)
    {
        $cutoff = now()->subYear();

        $query = Message::where('created_at', '<', $cutoff);

        if ($dryRun) {
            $this->info("Would archive {$query->count()} messages");
            return;
        }

        // Batch export to cold storage
        $messages = $query->chunk(10000, function ($chunk) {
            $json = $chunk->toJson();
            Storage::disk('s3_archive')
                ->put("messages/" . now()->format('YmdHis') . ".json.gz", gzip($json));
        });

        // Delete from hot storage
        Message::where('created_at', '<', $cutoff)->delete();

        $this->info("Archived and deleted old messages");
    }

    private function deleteOldAgentTasks(bool $dryRun)
    {
        $cutoff = now()->subMonths(6);

        $query = AgentTask::where('completed_at', '<', $cutoff);

        if ($dryRun) {
            $this->info("Would delete {$query->count()} completed tasks");
            return;
        }

        $query->delete();

        MissionRegistry::create([
            'event_type' => 'SYSTEM',
            'message' => 'Deleted old agent tasks from 6+ months ago',
        ]);
    }

    private function compressOldConversationLogs(bool $dryRun)
    {
        $cutoff = now()->subMonths(6);

        $query = ConversationLog::where('created_at', '<', $cutoff);

        if ($dryRun) {
            $this->info("Would compress {$query->count()} logs");
            return;
        }

        // Archive to S3
        $query->chunk(10000, function ($chunk) {
            $csv = $chunk->toCSV();
            Storage::disk('s3_archive')->put(
                "logs/" . now()->format('YmdHis') . ".csv.gz",
                gzip($csv)
            );
        });

        // Clear local logs
        $query->delete();
    }

    private function cleanupOldVectors(bool $dryRun)
    {
        // Handled by separate vector cleanup job
        $this->call('vector:cleanup', ['--days' => 90, '--dry-run' => $dryRun]);
    }
}

// Schedule cleanup
protected function schedule(Schedule $schedule)
{
    $schedule->command('data:cleanup')
        ->monthlyOn(1, '05:00')  // 1st of month at 05:00 UTC
        ->timezone('UTC');
}
```

### 6.3 GDPR Compliance: Right to Erasure
```php
// Handle GDPR data deletion requests

class DeleteContactData extends Action
{
    public function execute(Contact $contact, string $reason): void
    {
        DB::transaction(function () use ($contact, $reason) {
            // 1. Archive contact data before deletion
            $archiveData = [
                'contact' => $contact->toArray(),
                'conversations' => $contact->conversations()->get(),
                'messages' => $contact->messages()->get(),
                'reason_deleted' => $reason,
                'deleted_at' => now(),
            ];

            Storage::disk('s3_archive')->put(
                "gdpr/contact_{$contact->id}_" . now()->timestamp . ".json",
                json_encode($archiveData)
            );

            // 2. Delete all related data
            $contact->conversations()->delete();  // Cascades to messages
            $contact->rules()->delete();
            $contact->notes()->delete();
            $contact->tags()->delete();
            $contact->customFields()->delete();

            // 3. Remove from vector DB
            MemoryEmbeddingSync::where('entity_type', 'contact_fact')
                ->where('entity_id', $contact->id)
                ->each(function ($sync) {
                    app(PineconeService::class)->delete($sync->pinecone_vector_id);
                    $sync->delete();
                });

            // 4. Delete contact record
            $contact->delete();

            // 5. Log deletion
            MissionRegistry::create([
                'event_type' => 'SYSTEM',
                'message' => "Contact {$contact->id} deleted per GDPR request",
                'metadata' => ['reason' => $reason],
            ]);

            // 6. Notify compliance officer
            Notification::sendComplianceAlert(
                "Contact {$contact->phone_number} deleted per {$reason}"
            );
        });
    }
}
```

---

## 7. Backup Verification & Testing

### 7.1 Automated Backup Testing
```bash
#!/bin/bash
# Monthly restore test - verify backups are actually restorable

BACKUP_FILE=$(ls -t /backups/mysql/full_*.sql.gz | head -1)
TEST_DB="test_restore_$(date +%s)"

# 1. Create test database
mysql -e "CREATE DATABASE $TEST_DB;"

# 2. Restore backup
gunzip < "$BACKUP_FILE" | mysql "$TEST_DB"

# 3. Verify data integrity
CONTACT_COUNT=$(mysql "$TEST_DB" -e "SELECT COUNT(*) FROM contacts;" | tail -1)
MESSAGE_COUNT=$(mysql "$TEST_DB" -e "SELECT COUNT(*) FROM messages;" | tail -1)

# 4. Run integrity checks
mysqlcheck -u root "$TEST_DB" > /tmp/check_result.txt

# 5. Cleanup test database
mysql -e "DROP DATABASE $TEST_DB;"

# 6. Report results
if grep -q "error" /tmp/check_result.txt; then
    mail -s "ALERT: Backup Restore Test Failed" admin@nexussoul.com
    exit 1
else
    echo "Backup verification successful: $CONTACT_COUNT contacts, $MESSAGE_COUNT messages"
fi
```

### 7.2 Backup Checklist
```markdown
# Monthly Backup Verification Checklist

- [ ] Backup file size reasonable (> 100MB)
- [ ] Backup file integrity confirmed (gunzip test)
- [ ] Can restore to test database
- [ ] All tables present after restore
- [ ] Data counts match production
- [ ] No corruption detected
- [ ] S3 backup present
- [ ] Older backups deleted per retention policy
- [ ] Documentation updated
- [ ] Team notified of status
```

---

## 8. Configuration (.env)

```env
# Database Configuration
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nexussoul_db
DB_USERNAME=nexussoul_user

# Backup Configuration
BACKUP_DISK=s3_backups
BACKUP_ENABLED=true
BACKUP_SCHEDULE_HOUR=02
BACKUP_RETENTION_DAYS=7
BACKUP_COMPRESSION=gzip

# Archive Configuration
ARCHIVE_DISK=s3_archive
ARCHIVE_ENABLED=true
ARCHIVE_COLD_AFTER_DAYS=90

# Recovery Configuration
RECOVERY_EMAIL=backups@nexussoul.com
RECOVERY_SLACK_WEBHOOK=https://hooks.slack.com/...

# Data Retention
DATA_RETENTION_MESSAGES_DAYS=730  # 2 years
DATA_RETENTION_TASKS_DAYS=180     # 6 months
DATA_RETENTION_LOGS_DAYS=90       # 3 months
```

---

## 9. Monitoring & Alerting

### 9.1 Backup Health Dashboard
```bash
php artisan backup:status

Output:
═══════════════════════════════════════════════════════════
                  BACKUP STATUS REPORT
═══════════════════════════════════════════════════════════

Latest Backup:       2026-05-12 02:15 UTC
Backup Size:         4.2 GB (compressed: 1.8 GB)
Backup Status:       ✅ Successful
Verification:        ✅ Passed (Integrity OK)

Backup History:
  2026-05-12 02:15   4.2 GB  ✅
  2026-05-11 02:15   4.1 GB  ✅
  2026-05-10 02:15   4.0 GB  ✅

S3 Storage:
  Daily backups:     18 files (7 days)
  Weekly backups:    4 files
  Monthly backups:   5 files
  Total S3 usage:    52 GB

Next Scheduled Backup: 2026-05-13 02:00 UTC

⚠️  Warnings:
  None
```

### 9.2 Alert Conditions
```php
class BackupHealthMonitor
{
    public function checkAndAlert(): void
    {
        // Alert if no backup in last 25 hours
        $lastBackup = Backup::latest('created_at')->first();
        if ($lastBackup->created_at < now()->subHours(25)) {
            Notification::sendAlert('No backup in last 25 hours');
        }

        // Alert if backup size anomaly
        $avgSize = Backup::avg('size_bytes');
        $lastSize = $lastBackup->size_bytes;
        if (abs($lastSize - $avgSize) > $avgSize * 0.5) {
            Notification::sendAlert("Backup size anomaly: {$lastSize} vs avg {$avgSize}");
        }

        // Alert if verification failed
        if (!$lastBackup->verified) {
            Notification::sendCritical('Last backup failed verification!');
        }
    }
}
```

---

## 10. Best Practices

1. **Test Regularly**: Perform test restores monthly
2. **Geographic Distribution**: Store backups in multiple regions
3. **Encryption**: Encrypt all backups at rest and in transit
4. **Documentation**: Keep recovery procedures updated
5. **Access Control**: Limit backup access to authorized personnel
6. **Notification**: Alert on backup failures immediately
7. **Retention**: Follow legal requirements for data retention
8. **Monitoring**: Track backup metrics in Horizon dashboard

---

## 11. Troubleshooting

| Issue | Cause | Solution |
| :--- | :--- | :--- |
| Backup timeout | Large database | Increase timeout or use incremental backup |
| Restore fails | Corrupted backup | Try older backup or contact support |
| S3 sync fails | Permission denied | Verify IAM role permissions |
| Disk space low | Old backups not deleted | Check retention policy, manual cleanup |
| Restore incomplete | Interrupted process | Resume or start from scratch |

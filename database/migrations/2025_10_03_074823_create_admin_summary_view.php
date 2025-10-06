<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            // MySQL: create a normal VIEW (no materialized view support)
            DB::statement('DROP VIEW IF EXISTS admin_summary;');

            DB::statement(<<<'SQL'
CREATE VIEW admin_summary AS
SELECT
  1 AS id,
  (SELECT COUNT(*) FROM churches) AS total_churches,
  (SELECT COUNT(*) FROM members) AS total_members,
  (SELECT COUNT(*) FROM users) AS total_users,
  (SELECT COUNT(*) FROM users WHERE role = 'church_admin' AND (is_active = 0 OR is_active IS NULL)) AS pending_approvals,
  COALESCE((SELECT SUM(amount) FROM payments WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS donations_last_30_days,
  COALESCE((SELECT SUM(amount) FROM tithes WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)), 0) AS tithes_last_30_days,
  NOW() AS refreshed_at;
SQL
            );
        } else {
            // PostgreSQL (or others): create materialized view as before
            DB::statement('DROP MATERIALIZED VIEW IF EXISTS admin_summary;');

            DB::statement(<<<'SQL'
CREATE MATERIALIZED VIEW admin_summary AS
SELECT
  1 AS id,
  (SELECT COUNT(*) FROM churches) AS total_churches,
  (SELECT COUNT(*) FROM members) AS total_members,
  (SELECT COUNT(*) FROM users) AS total_users,
  (SELECT COUNT(*) FROM users WHERE role = 'church_admin' AND (is_active = false OR is_active IS NULL)) AS pending_approvals,
  COALESCE((SELECT SUM(amount) FROM payments WHERE created_at >= now() - interval '30 days'),0) AS donations_last_30_days,
  COALESCE((SELECT SUM(amount) FROM tithes WHERE created_at >= now() - interval '30 days'),0) AS tithes_last_30_days,
  now() AS refreshed_at;
SQL
            );

            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS admin_summary_singleton_idx ON admin_summary(id)');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement('DROP VIEW IF EXISTS admin_summary;');
        } else {
            DB::statement('DROP MATERIALIZED VIEW IF EXISTS admin_summary;');
        }
    }
};

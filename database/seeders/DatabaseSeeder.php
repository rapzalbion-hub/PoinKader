<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(InitialSetupSeeder::class);

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call([
            UserSeeder::class,
            MemberSeeder::class,
            ActivityCategorySeeder::class,
            PeriodSeeder::class,
            PointRuleSeeder::class,
            ActivitySeeder::class,
            QrAttendanceSessionSeeder::class,
            AttendanceSeeder::class,
            PointTransactionSeeder::class,
            BadgeSeeder::class,
            MemberBadgeSeeder::class,
            NotificationSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}

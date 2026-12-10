<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The demo database seeder may only run in local or testing environments.');
        }

        $this->call(TestAccountsSeeder::class);

        $this->command?->info('Database seeded successfully!');
        $this->command?->info('Login credentials:');
        if (User::query()->where('role', 'super_admin')->where('status', 'active')->exists()) {
            $this->command?->info('  Admin: sign in with the active Super Admin account.');
        } else {
            $this->command?->info('  Local test admin: admin@example.com / password');
        }
        $this->command?->info('  Rider: rider@example.com / password');
        $this->command?->info('  Customer: customer@example.com / password');
        $this->command?->info('  Jollibee Merchant: merchant@example.com / password');
    }
}

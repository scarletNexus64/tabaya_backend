<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Category;
use App\Models\Contribution;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🌱 Seeding database...');

        // Create Admin User
        $this->command->info('👤 Creating admin user...');
        $admin = User::create([
            'name' => 'Administrateur',
            'email' => 'admin@tabaya.com',
            'password' => bcrypt('password'),
            'phone' => '+221 77 123 45 67',
            'bio' => 'Administrateur principal de la plateforme TABAYA',
            'role' => 'admin',
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
        ]);

        // Create Project Owners
        $this->command->info('👥 Creating project owners...');
        $projectOwners = User::factory(5)->create([
            'role' => 'project_owner',
            'status' => 'active',
            'kyc_status' => 'approved',
            'email_verified_at' => now(),
        ]);

        // Create Regular Users
        $this->command->info('👥 Creating regular users...');
        $regularUsers = User::factory(15)->create([
            'role' => 'user',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        // Create Regions
        $this->command->info('📍 Creating regions...');
        $this->call(RegionSeeder::class);

        // Create Categories
        $this->command->info('📁 Creating categories...');
        $categories = Category::factory(8)->create();

        // Create Active Campaigns
        $this->command->info('🚀 Creating active campaigns...');
        $activeCampaigns = [];
        foreach ($projectOwners as $owner) {
            $count = rand(2, 4);
            for ($i = 0; $i < $count; $i++) {
                $activeCampaigns[] = Campaign::factory()
                    ->active()
                    ->create([
                        'user_id' => $owner->id,
                        'category_id' => $categories->random()->id,
                    ]);
            }
        }

        // Create Pending Campaigns
        $this->command->info('⏳ Creating pending campaigns...');
        foreach ($projectOwners->take(3) as $owner) {
            Campaign::factory()
                ->pending()
                ->create([
                    'user_id' => $owner->id,
                    'category_id' => $categories->random()->id,
                ]);
        }

        // Create Completed Campaigns
        $this->command->info('✅ Creating completed campaigns...');
        foreach ($projectOwners->take(2) as $owner) {
            Campaign::factory()
                ->completed()
                ->create([
                    'user_id' => $owner->id,
                    'category_id' => $categories->random()->id,
                ]);
        }

        // Create Contributions for Active Campaigns
        $this->command->info('💰 Creating contributions...');
        foreach ($activeCampaigns as $campaign) {
            $contributorsCount = rand(3, 15);

            for ($i = 0; $i < $contributorsCount; $i++) {
                Contribution::factory()
                    ->completed()
                    ->create([
                        'user_id' => $regularUsers->random()->id,
                        'campaign_id' => $campaign->id,
                        'created_at' => now()->subDays(rand(1, 30)),
                    ]);
            }

            // Update campaign amounts based on contributions
            $totalContributions = $campaign->contributions()->where('status', 'completed')->sum('amount');
            $campaign->update([
                'current_amount' => $totalContributions,
                'contributors_count' => $campaign->contributions()->where('status', 'completed')->count(),
            ]);
        }

        // Create some pending contributions
        $this->command->info('⏳ Creating pending contributions...');
        foreach (array_slice($activeCampaigns, 0, 5) as $campaign) {
            Contribution::factory()
                ->pending()
                ->count(rand(1, 3))
                ->create([
                    'user_id' => $regularUsers->random()->id,
                    'campaign_id' => $campaign->id,
                ]);
        }

        $this->command->newLine();
        $this->command->info('✅ Database seeded successfully!');
        $this->command->newLine();
        $this->command->info('📊 Summary:');
        $this->command->info('   - Users: ' . User::count());
        $this->command->info('   - Regions: ' . Region::count());
        $this->command->info('   - Categories: ' . Category::count());
        $this->command->info('   - Campaigns: ' . Campaign::count());
        $this->command->info('   - Contributions: ' . Contribution::count());
        $this->command->newLine();
        $this->command->info('🔑 Login credentials:');
        $this->command->info('   Admin: admin@tabaya.com | password');
        $this->command->info('   Project Owners: Check database for emails | password');
        $this->command->info('   Regular Users: Check database for emails | password');
    }
}

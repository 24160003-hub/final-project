<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class EvYemenTestSeeder extends Seeder
{
    public function run(): void
    {
        // These dashboard fixtures were temporary and have been removed from
        // the active database. Keep this seeder inert to prevent accidental
        // recreation of TEST_EV_2026 records.
        $this->command?->warn('EvYemenTestSeeder is disabled; demo data will not be recreated.');
        return;

        DB::transaction(function () {
            $prefix = 'TEST_EV_2026';

            $emails = [
                'customer' => 'customer@evyemen-test.local',
                'station'  => 'station@evyemen-test.local',
                'service'  => 'service@evyemen-test.local',
                'dealer'   => 'dealer@evyemen-test.local',
            ];

            // عند وجود مجموعة الاختبار مسبقاً، أضف تقييمات المنصة الناقصة فقط.
            $existingTestUsers = DB::table('users')
                ->whereIn('email', array_values($emails))
                ->pluck('email');

            if ($existingTestUsers->isNotEmpty()) {
                $customerId = DB::table('users')
                    ->where('email', $emails['customer'])
                    ->value('id');

                if ($existingTestUsers->count() !== count($emails)
                    || !$customerId
                    || !DB::table('customers')->where('user_id', $customerId)->exists()) {
                    throw new RuntimeException(
                        'Partial EV Yemen test data already exists. Review it before seeding again.'
                    );
                }

                $addedRatings = $this->ensurePlatformRatings(
                    (int) $customerId,
                    $this->platformRatingSamples((int) $customerId, $prefix)
                );

                $this->command->info($addedRatings > 0
                    ? "Added {$addedRatings} missing platform test ratings."
                    : 'Platform test ratings already exist; no duplicate records were added.');

                return;
            }

            $password = Hash::make('Test@EV2026');

            $createUser = function ($name, $email, $phone, $type) use ($password) {
                return DB::table('users')->insertGetId([
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'user_type' => $type,
                    'password' => $password,
                    'email_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            };

            // 1. إنشاء المستخدمين
            $customerId = $createUser(
                "{$prefix}_Customer",
                $emails['customer'],
                '770000001',
                'customer'
            );

            $stationOwnerId = $createUser(
                "{$prefix}_StationOwner",
                $emails['station'],
                '770000002',
                'station_owner'
            );

            $serviceProviderId = $createUser(
                "{$prefix}_ServiceProvider",
                $emails['service'],
                '770000003',
                'service_provider'
            );

            $dealerId = $createUser(
                "{$prefix}_CarDealer",
                $emails['dealer'],
                '770000004',
                'car_dealer'
            );

            // 2. بيانات العملاء والتحقق
            DB::table('customers')->insert([
                'user_id' => $customerId,
                'current_location' => 'Sana’a',
            ]);

            foreach ([$stationOwnerId, $serviceProviderId, $dealerId] as $id) {
                DB::table('verified_users')->insert([
                    'user_id' => $id,
                    'request_status' => 'pending',
                    'rejection_reason' => null,
                    'reviewed_at' => null,
                ]);

                DB::table('documents')->insert([
                    'document_type' => 'Test Identity Document',
                    'document_link' => 'test_ev_2026_document.pdf',
                    'submission_date' => now()->toDateString(),
                    'user_id' => $id,
                ]);
            }

            // 3. أنواع مقدمي الخدمات
            DB::table('station_owners')->insert([
                'user_id' => $stationOwnerId,
            ]);

            DB::table('service_providers')->insert([
                'user_id' => $serviceProviderId,
                'service_provider_status' => 'active',
                'service_type' => 'facility',
            ]);

            DB::table('car_dealers')->insert([
                'user_id' => $dealerId,
            ]);

            // 4. محطة اختبار
            $stationId = DB::table('stations')->insertGetId([
                'station_name' => "{$prefix}_Station",
                'address' => 'Sana’a - Test Area',
                'charger_count' => 1,
                'station_image' => 'test_ev_2026_station.jpg',
                'latitude' => 15.3694000,
                'longitude' => 44.1910000,
                'contact_number' => '770000002',
                'opening_time' => '08:00:00',
                'closing_time' => '22:00:00',
                'station_status' => 'active',
                'owner_id' => $stationOwnerId,
                'admin_id' => null,
                'review_status' => 'pending',
                'rejection_reason' => null,
                'reviewed_at' => null,
            ], 'station_id');

            DB::table('chargers')->insert([
                'station_id' => $stationId,
                'charger_id' => 1,
                'charger_capacity' => 60.00,
                'charger_type' => 'CCS',
                'charger_status' => 'available',
            ]);

            // 5. مرفق اختبار
            $facilityId = DB::table('facilities')->insertGetId([
                'facility_name' => "{$prefix}_Facility",
                'facility_address' => 'Sana’a - Test Area',
                'facility_location' => '15.3694000,44.1910000',
                'user_id' => $serviceProviderId,
                'review_status' => 'pending',
                'rejection_reason' => null,
                'reviewed_at' => null,
            ], 'facility_id');

            // 6. معرض وسيارة اختبار
            $showroomId = DB::table('showrooms')->insertGetId([
                'showroom_name' => "{$prefix}_Showroom",
                'showroom_location' => 'Sana’a',
                'commercial_registration_number' => 'TEST-EV-2026-001',
                'showroom_address' => 'Sana’a - Test Area',
                'user_id' => $dealerId,
                'review_status' => 'pending',
                'rejection_reason' => null,
                'reviewed_at' => null,
            ], 'showroom_id');

            $manufacturerId = DB::table('manufacturers')->insertGetId([
                'manufacturer_name' => "{$prefix}_Manufacturer",
            ], 'manufacturer_id');

            $modelId = DB::table('models')->insertGetId([
                'model_name' => "{$prefix}_Model",
                'manufacturer_id' => $manufacturerId,
                'manufacturing_year' => 2026,
                'battery_capacity' => 75.00,
                'charger_type' => 'CCS',
            ], 'model_id');

            $carId = DB::table('cars')->insertGetId([
                'model_id' => $modelId,
                'price' => 25000.00,
                'car_status' => 'available',
                'description' => "{$prefix} Test Electric Car",
                'dealer_id' => $dealerId,
                'review_status' => 'pending',
                'rejection_reason' => null,
                'reviewed_at' => null,
            ], 'car_id');

            // 7. حجز ودفعة للاختبار في لوحة المعلومات
            $bookingId = DB::table('bookings')->insertGetId([
                'booking_date' => now()->toDateString(),
                'booking_status' => 'pending',
                'receipt_date' => now()->toDateString(),
                'customer_id' => $customerId,
                'car_id' => $carId,
            ], 'booking_id');

            DB::table('payments')->insert([
                'paid_amount' => 25000.00,
                'payment_status' => 'pending',
                'payment_method' => 'test',
                'payment_date' => now()->toDateString(),
                'booking_id' => $bookingId,
            ]);

            // 8. تقييمات اختبارية للجهات ولمنصة EV Yemen
            DB::table('ratings')->insert([
                [
                    'rating_type' => 'station',
                    'number_of_stars' => 5,
                    'rating_date' => now()->toDateString(),
                    'comment' => "{$prefix} Station Rating",
                    'customer_id' => $customerId,
                    'car_id' => null,
                    'service_provider_id' => null,
                    'station_id' => $stationId,
                ],
                [
                    'rating_type' => 'car',
                    'number_of_stars' => 4,
                    'rating_date' => now()->toDateString(),
                    'comment' => "{$prefix} Car Rating",
                    'customer_id' => $customerId,
                    'car_id' => $carId,
                    'service_provider_id' => null,
                    'station_id' => null,
                ],
                [
                    'rating_type' => 'service_provider',
                    'number_of_stars' => 3,
                    'rating_date' => now()->toDateString(),
                    'comment' => "{$prefix} Service Rating",
                    'customer_id' => $customerId,
                    'car_id' => null,
                    'service_provider_id' => $serviceProviderId,
                    'station_id' => null,
                ],
                ...$this->platformRatingSamples($customerId, $prefix),
            ]);

            $this->command->info('EV Yemen test data created successfully.');
            $this->command->table(
                ['Record', 'ID'],
                [
                    ['Customer', $customerId],
                    ['Station Owner', $stationOwnerId],
                    ['Service Provider', $serviceProviderId],
                    ['Car Dealer', $dealerId],
                    ['Station', $stationId],
                    ['Facility', $facilityId],
                    ['Showroom', $showroomId],
                    ['Manufacturer', $manufacturerId],
                    ['Model', $modelId],
                    ['Car', $carId],
                    ['Booking', $bookingId],
                ]
            );
        });
    }

    private function platformRatingSamples(int $customerId, string $prefix): array
    {
        return [
            [
                'rating_type' => 'platform',
                'number_of_stars' => 5,
                'rating_date' => now()->toDateString(),
                'comment' => "{$prefix} — تجربة استخدام سهلة والتنقل في المنصة واضح.",
                'customer_id' => $customerId,
                'car_id' => null,
                'service_provider_id' => null,
                'station_id' => null,
            ],
            [
                'rating_type' => 'platform',
                'number_of_stars' => 4,
                'rating_date' => now()->toDateString(),
                'comment' => "{$prefix} — المنصة مفيدة وأتمنى إضافة خيارات وخدمات أكثر.",
                'customer_id' => $customerId,
                'car_id' => null,
                'service_provider_id' => null,
                'station_id' => null,
            ],
            [
                'rating_type' => 'platform',
                'number_of_stars' => 3,
                'rating_date' => now()->subMonthNoOverflow()->toDateString(),
                'comment' => "{$prefix} — واجهة جيدة والخدمة تساعد في العثور على المعلومات.",
                'customer_id' => $customerId,
                'car_id' => null,
                'service_provider_id' => null,
                'station_id' => null,
            ],
        ];
    }

    private function ensurePlatformRatings(int $customerId, array $ratings): int
    {
        $added = 0;

        foreach ($ratings as $rating) {
            $exists = DB::table('ratings')
                ->where('rating_type', 'platform')
                ->where('customer_id', $customerId)
                ->where('comment', $rating['comment'])
                ->exists();

            if (!$exists) {
                DB::table('ratings')->insert($rating);
                $added++;
            }
        }

        return $added;
    }
}

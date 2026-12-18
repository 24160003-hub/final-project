<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChargingStationSeeder extends Seeder
{
    /**
     * Add clearly labelled Sana'a demo stations for local development.
     * Existing station rows are not modified; rerunning this seeder is safe.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $ownerId = DB::table('station_owners')->value('user_id');

            if (! $ownerId) {
                $owner = [
                    'name' => 'EV Yemen Demo Station Owner',
                    'email' => 'demo-stations@evyemen.local',
                    'phone' => null,
                    'user_type' => 'station_owner',
                    'password' => Hash::make(Str::random(48)),
                    'email_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('users', 'status')) {
                    $owner['status'] = 'active';
                }
                $userId = DB::table('users')->insertGetId($owner);

                DB::table('verified_users')->insert([
                    'user_id' => $userId,
                    'request_status' => 'approved',
                ]);
                DB::table('station_owners')->insert(['user_id' => $userId]);
                $ownerId = $userId;
            }

            $stations = [
                [
                    'station_name' => 'محطة تجريبية - شارع الزبيري',
                    'address' => 'صنعاء، شارع الزبيري',
                    'latitude' => 15.3528000,
                    'longitude' => 44.2071000,
                    'contact_number' => '770000101',
                    'chargers' => [['type' => 'CCS2', 'kw' => 60, 'status' => 'available'], ['type' => 'Type 2', 'kw' => 22, 'status' => 'available']],
                ],
                [
                    'station_name' => 'محطة تجريبية - شارع حدة',
                    'address' => 'صنعاء، شارع حدة',
                    'latitude' => 15.3329000,
                    'longitude' => 44.2056000,
                    'contact_number' => '770000102',
                    'chargers' => [['type' => 'GB/T', 'kw' => 60, 'status' => 'available']],
                ],
                [
                    'station_name' => 'محطة تجريبية - شارع الستين',
                    'address' => 'صنعاء، شارع الستين الجنوبي',
                    'latitude' => 15.3682000,
                    'longitude' => 44.2248000,
                    'contact_number' => '770000103',
                    'chargers' => [['type' => 'CCS2', 'kw' => 120, 'status' => 'available']],
                ],
                [
                    'station_name' => 'محطة تجريبية - جولة عصر',
                    'address' => 'صنعاء، جولة عصر',
                    'latitude' => 15.3551000,
                    'longitude' => 44.1518000,
                    'contact_number' => '770000104',
                    'chargers' => [['type' => 'Type 2', 'kw' => 22, 'status' => 'busy']],
                ],
                [
                    'station_name' => 'محطة تجريبية - طريق المطار',
                    'address' => 'صنعاء، طريق المطار',
                    'latitude' => 15.4035000,
                    'longitude' => 44.2203000,
                    'contact_number' => '770000105',
                    'chargers' => [['type' => 'GB/T', 'kw' => 90, 'status' => 'available'], ['type' => 'CCS2', 'kw' => 60, 'status' => 'available']],
                ],
            ];

            foreach ($stations as $data) {
                $existingId = DB::table('stations')
                    ->where('station_name', $data['station_name'])
                    ->value('station_id');
                if ($existingId) {
                    continue;
                }

                $chargers = $data['chargers'];
                $stationId = DB::table('stations')->insertGetId([
                    'station_name' => $data['station_name'],
                    'address' => $data['address'],
                    'charger_count' => count($chargers),
                    'station_image' => 'demo-station.jpg',
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'contact_number' => $data['contact_number'],
                    'opening_time' => '08:00:00',
                    'closing_time' => '22:00:00',
                    'station_status' => 'active',
                    'owner_id' => $ownerId,
                    'admin_id' => null,
                    'review_status' => 'approved',
                    'rejection_reason' => null,
                    'reviewed_at' => now(),
                ], 'station_id');

                foreach ($chargers as $index => $charger) {
                    DB::table('chargers')->insert([
                        'station_id' => $stationId,
                        'charger_id' => $index + 1,
                        'charger_capacity' => $charger['kw'],
                        'charger_type' => $charger['type'],
                        'charger_status' => $charger['status'],
                    ]);
                }
            }
        });

        $this->command?->info('Sana’a demo charging stations are seeded (existing rows were preserved).');
    }
}

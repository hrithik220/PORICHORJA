<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo users and clinics.
 *
 * Every account uses the password "password" so the platform can be tried
 * out immediately. These are development accounts only.
 */
class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $dhaka = Clinic::updateOrCreate(
            ['code' => 'CLN-DHK-001'],
            [
                'name' => 'Porichorja Community Clinic — Dhaka',
                'address' => 'Mirpur, Dhaka',
                'district' => 'Dhaka',
                'contact_phone' => '+8801700000001',
                'is_active' => true,
            ],
        );

        $chattogram = Clinic::updateOrCreate(
            ['code' => 'CLN-CTG-001'],
            [
                'name' => 'Porichorja Community Clinic — Chattogram',
                'address' => 'Agrabad, Chattogram',
                'district' => 'Chattogram',
                'contact_phone' => '+8801700000002',
                'is_active' => true,
            ],
        );

        $users = [
            [
                'name' => 'System Admin',
                'email' => 'admin@porichorja.test',
                'role' => User::ROLE_ADMIN,
                'clinic_id' => null,
            ],
            [
                'name' => 'Dr. Ayesha Rahman',
                'email' => 'doctor@porichorja.test',
                'role' => User::ROLE_DOCTOR,
                'clinic_id' => $dhaka->id,
            ],
            [
                'name' => 'Dr. Rahim Uddin',
                'email' => 'doctor2@porichorja.test',
                'role' => User::ROLE_DOCTOR,
                'clinic_id' => $chattogram->id,
            ],
            [
                'name' => 'Nusrat Operator',
                'email' => 'operator@porichorja.test',
                'role' => User::ROLE_OPERATOR,
                'clinic_id' => $dhaka->id,
            ],
            [
                'name' => 'Karim Operator',
                'email' => 'operator2@porichorja.test',
                'role' => User::ROLE_OPERATOR,
                'clinic_id' => $chattogram->id,
            ],
            [
                'name' => 'Salma Patient',
                'email' => 'patient@porichorja.test',
                'role' => User::ROLE_PATIENT,
                'clinic_id' => $dhaka->id,
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'role' => $data['role'],
                    'clinic_id' => $data['clinic_id'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'is_active' => true,
                    'locale' => 'en',
                ],
            );
        }

        // A device per clinic. The API key is printed once so the simulator
        // and the admin UI can use it.
        $devices = [
            ['clinic' => $dhaka, 'name' => 'Sheba Device DHA-01', 'serial' => 'SHEBA-DHK-0001'],
            ['clinic' => $chattogram, 'name' => 'Sheba Device CTC-01', 'serial' => 'SHEBA-CTG-0001'],
        ];

        foreach ($devices as $d) {
            $device = Device::firstOrNew(['serial_number' => $d['serial']]);
            if (! $device->exists) {
                $device->fill([
                    'clinic_id' => $d['clinic']->id,
                    'name' => $d['name'],
                    'api_key' => Device::generateApiKey(),
                    'status' => 'active',
                    'firmware_version' => '1.0.0',
                ])->save();
            }
        }
    }
}

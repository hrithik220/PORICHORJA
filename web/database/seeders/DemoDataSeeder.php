<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Consent;
use App\Models\MeasurementSession;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo patients, measurement sessions and readings.
 *
 * The screening results stored here were produced by the rule-based engine
 * that runs in the FastAPI service. No trained model was involved.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $dhaka = Clinic::where('code', 'CLN-DHK-001')->firstOrFail();
        $chattogram = Clinic::where('code', 'CLN-CTG-001')->firstOrFail();

        $operator = User::where('email', 'operator@porichorja.test')->firstOrFail();
        $doctor = User::where('email', 'doctor@porichorja.test')->firstOrFail();
        $patientUser = User::where('email', 'patient@porichorja.test')->firstOrFail();

        $patients = [
            [
                'code' => 'PT-0001',
                'clinic' => $dhaka,
                'full_name' => 'Salma Begum',
                'age' => 42,
                'gender' => 'female',
                'blood_group' => 'B+',
                'phone' => '+8801700000101',
                'user_id' => $patientUser->id,
                'readings' => [
                    ['systolic_bp' => 128, 'diastolic_bp' => 82, 'pulse_rate' => 76, 'blood_glucose' => 95, 'spo2' => 97, 'body_temperature' => 36.8, 'respiration_rate' => 16],
                ],
            ],
            [
                'code' => 'PT-0002',
                'clinic' => $dhaka,
                'full_name' => 'Md. Rafiqul Islam',
                'age' => 55,
                'gender' => 'male',
                'blood_group' => 'O+',
                'phone' => '+8801700000102',
                'user_id' => null,
                'readings' => [
                    ['systolic_bp' => 152, 'diastolic_bp' => 96, 'pulse_rate' => 92, 'blood_glucose' => 168, 'spo2' => 94, 'body_temperature' => 37.2, 'respiration_rate' => 19],
                    ['systolic_bp' => 148, 'diastolic_bp' => 94, 'pulse_rate' => 88, 'blood_glucose' => 162, 'spo2' => 95, 'body_temperature' => 37.0, 'respiration_rate' => 18],
                ],
            ],
            [
                'code' => 'PT-0003',
                'clinic' => $dhaka,
                'full_name' => 'Rokeya Khatun',
                'age' => 33,
                'gender' => 'female',
                'blood_group' => 'A+',
                'phone' => '+8801700000103',
                'user_id' => null,
                'readings' => [
                    ['systolic_bp' => 110, 'diastolic_bp' => 70, 'pulse_rate' => 68, 'blood_glucose' => 88, 'spo2' => 99, 'body_temperature' => 36.6, 'respiration_rate' => 14],
                ],
            ],
            [
                'code' => 'PT-0004',
                'clinic' => $chattogram,
                'full_name' => 'Abdul Karim',
                'age' => 61,
                'gender' => 'male',
                'blood_group' => 'AB+',
                'phone' => '+8801700000104',
                'user_id' => null,
                'readings' => [
                    ['systolic_bp' => 165, 'diastolic_bp' => 102, 'pulse_rate' => 104, 'blood_glucose' => 245, 'spo2' => 91, 'body_temperature' => 38.7, 'respiration_rate' => 25],
                ],
            ],
            [
                'code' => 'PT-0005',
                'clinic' => $chattogram,
                'full_name' => 'Shahana Akter',
                'age' => 28,
                'gender' => 'female',
                'blood_group' => 'O-',
                'phone' => '+8801700000105',
                'user_id' => null,
                'readings' => [
                    ['systolic_bp' => 115, 'diastolic_bp' => 74, 'pulse_rate' => 72, 'blood_glucose' => 92, 'spo2' => 98, 'body_temperature' => 36.9, 'respiration_rate' => 15],
                ],
            ],
        ];

        foreach ($patients as $data) {
            $patient = Patient::updateOrCreate(
                ['patient_code' => $data['code']],
                [
                    'clinic_id' => $data['clinic']->id,
                    'user_id' => $data['user_id'],
                    'full_name' => $data['full_name'],
                    'phone' => $data['phone'],
                    'age' => $data['age'],
                    'gender' => $data['gender'],
                    'blood_group' => $data['blood_group'],
                    'address' => 'Community clinic catchment area',
                ],
            );

            $consent = Consent::updateOrCreate(
                ['patient_id' => $patient->id, 'consent_type' => 'data_processing'],
                [
                    'recorded_by' => $operator->id,
                    'locale' => 'en',
                    'statement' => 'The patient consents to the collection and processing of their health readings for risk screening purposes.',
                    'signature_type' => 'operator_witnessed',
                    'witnessed_by' => $operator->name,
                    'granted_at' => now()->subDays(30),
                    'revoked_at' => null,
                ],
            );

            foreach ($data['readings'] as $index => $readings) {
                $recordedAt = now()->subDays(10 - ($index * 3));

                $session = MeasurementSession::create([
                    'uuid' => (string) Str::uuid(),
                    'patient_id' => $patient->id,
                    'clinic_id' => $data['clinic']->id,
                    'device_id' => $data['clinic']->devices()->value('id'),
                    'operator_id' => $operator->id,
                    'consent_id' => $consent->id,
                    'status' => 'completed',
                    'started_at' => $recordedAt,
                    'completed_at' => $recordedAt->copy()->addMinutes(2),
                    'created_at' => $recordedAt,
                    'updated_at' => $recordedAt,
                ]);

                foreach ($readings as $parameter => $value) {
                    Reading::updateOrCreate(
                        ['measurement_session_id' => $session->id, 'parameter' => $parameter],
                        [
                            'value' => $value,
                            'recorded_at' => $recordedAt,
                        ],
                    );
                }

                $screening = $this->screen($readings);

                $session->forceFill([
                    'screening_outcome' => $screening['outcome'],
                    'flagged_count' => $screening['flagged_count'],
                    'screening_results' => $screening,
                    'screening_engine' => 'threshold-rules',
                    'screening_engine_version' => '1.0.0',
                    'screened_at' => $recordedAt->copy()->addSeconds(5),
                ])->save();

                Payment::updateOrCreate(
                    ['measurement_session_id' => $session->id],
                    [
                        'patient_id' => $patient->id,
                        'clinic_id' => $data['clinic']->id,
                        'amount' => Payment::PRICE_PER_SESSION,
                        'currency' => 'BDT',
                        'method' => 'cash',
                        'status' => 'paid',
                        'transaction_ref' => 'MOCK-'.Str::upper(Str::random(10)),
                        'recorded_by' => $operator->id,
                        'paid_at' => $recordedAt->copy()->addMinutes(3),
                    ],
                );
            }
        }
    }

    /**
     * Apply the same threshold rules as the FastAPI screening service.
     *
     * This mirrors ml/app/screening.py so seeded data carries realistic
     * screening results without requiring the service to be running.
     *
     * @param  array<string, float>  $readings
     * @return array<string, mixed>
     */
    private function screen(array $readings): array
    {
        $ranges = [
            'systolic_bp' => ['low' => 90, 'high' => 120, 'risk' => 140],
            'diastolic_bp' => ['low' => 60, 'high' => 80, 'risk' => 90],
            'pulse_rate' => ['low' => 60, 'high' => 100, 'risk' => 120],
            'blood_glucose' => ['low' => 70, 'high' => 140, 'risk' => 200],
            'spo2' => ['low' => 95, 'high' => 100, 'risk' => 90],
            'body_temperature' => ['low' => 36.1, 'high' => 37.5, 'risk' => 38.5],
            'respiration_rate' => ['low' => 12, 'high' => 20, 'risk' => 24],
        ];

        $results = [];
        $flagged = 0;
        $overall = 'normal';

        foreach ($readings as $parameter => $value) {
            $range = $ranges[$parameter];

            if ($parameter === 'spo2') {
                $status = $value < $range['risk'] ? 'high_risk' : ($value <= 94 ? 'borderline' : 'normal');
            } else {
                $status = $value >= $range['risk'] ? 'high_risk' : ($value > $range['high'] || $value < $range['low'] ? 'borderline' : 'normal');
            }

            if ($status !== 'normal') {
                $flagged++;
            }

            $rank = ['normal' => 0, 'borderline' => 1, 'high_risk' => 2];
            if ($rank[$status] > $rank[$overall]) {
                $overall = $status;
            }

            $results[] = [
                'parameter' => $parameter,
                'value' => $value,
                'normal_low' => $range['low'],
                'normal_high' => $range['high'],
                'status' => $status,
                'out_of_valid_range' => false,
            ];
        }

        return [
            'outcome' => $overall,
            'flagged_count' => $flagged,
            'results' => $results,
            'engine' => 'threshold-rules',
            'engine_version' => '1.0.0',
            'screening_type' => 'rule_based_threshold',
            'is_diagnosis' => false,
        ];
    }
}

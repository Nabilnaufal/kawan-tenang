<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Admin Kawan Tenang',
                'email' => 'admin@gmail.com',
                'role' => User::ROLE_ADMIN,
                'nim' => 'ADMIN-001',
                'prodi' => 'Administrasi',
                'is_active' => true,
            ],
            [
                'name' => 'Konselor Kawan Tenang',
                'email' => 'konselor@gmail.com',
                'role' => User::ROLE_KONSELOR,
                'nim' => 'KONSELOR-001',
                'prodi' => 'Bimbingan Konseling',
                'is_available' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Bu Rani Prameswari',
                'email' => 'rani@gmail.com',
                'role' => User::ROLE_KONSELOR,
                'nim' => 'KONSELOR-002',
                'prodi' => 'Psikologi Klinis',
                'is_available' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Pak Dimas Aryo',
                'email' => 'dimas@gmail.com',
                'role' => User::ROLE_KONSELOR,
                'nim' => 'KONSELOR-003',
                'prodi' => 'Bimbingan Konseling',
                'is_available' => true,
                'is_active' => true,
            ],
        ];

        $pengguna = [
            [
                'name' => 'Ayu Lestari',
                'email' => 'ayu@gmail.com',
                'nim' => 'PENGGUNA-001',
                'prodi' => 'Ilmu Komunikasi',
            ],
            [
                'name' => 'Bagas Pratama',
                'email' => 'bagas@gmail.com',
                'nim' => 'PENGGUNA-002',
                'prodi' => 'Teknik Informatika',
            ],
            [
                'name' => 'Citra Maharani',
                'email' => 'citra@gmail.com',
                'nim' => 'PENGGUNA-003',
                'prodi' => 'Manajemen',
            ],
            [
                'name' => 'Fajar Nugroho',
                'email' => 'fajar@gmail.com',
                'nim' => 'PENGGUNA-004',
                'prodi' => 'Akuntansi',
            ],
            [
                'name' => 'Sari Wulandari',
                'email' => 'sari@gmail.com',
                'nim' => 'PENGGUNA-005',
                'prodi' => 'Pendidikan Bahasa Indonesia',
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    ...$account,
                    'password' => 'password',
                ],
            );

            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $stories = [
            'ayu@gmail.com' => [
                ['tag' => 'Cerita harian', 'body' => 'Minggu ini aku mulai bisa tidur lebih awal. Kecil, tapi rasanya lega banget.'],
                ['tag' => 'Perlu dukungan', 'body' => 'Besok presentasi kelompok dan aku takut blank di depan kelas. Ada tips biar lebih tenang?'],
            ],
            'bagas@gmail.com' => [
                ['tag' => 'Tips & pengalaman', 'body' => 'Aku biasanya jalan kaki 10 menit sebelum belajar. Kepala jadi lebih enak buat mikir.'],
                ['tag' => 'Perlu dukungan', 'body' => 'Nilai uts turun dan aku merasa mengecewakan orang tua. Lagi berat banget.'],
            ],
            'citra@gmail.com' => [
                ['tag' => 'Cerita harian', 'body' => 'Hari ini akhirnya berani bilang "tidak" buat kerjaan yang di luar kapasitasku.'],
                ['tag' => 'Perayaan kecil', 'body' => 'Sudah seminggu rutin journaling sebelum tidur. Pikiran terasa lebih rapi.'],
            ],
            'fajar@gmail.com' => [
                ['tag' => 'Perlu dukungan', 'body' => 'Aku sulit fokus akhir-akhir ini, semua pekerjaan terasa menumpuk.'],
                ['tag' => 'Cerita harian', 'body' => 'Coba bikin to-do list cuma tiga hal sehari. Ternyata lebih realistis.'],
            ],
            'sari@gmail.com' => [
                ['tag' => 'Tips & pengalaman', 'body' => 'Kalau cemas mulai naik, aku tarik napas 4 detik, tahan 4, buang 6. Lumayan membantu.'],
                ['tag' => 'Perayaan kecil', 'body' => 'Hari ini bisa masuk kelas lagi setelah dua minggu izin. Bangga sama diri sendiri.'],
            ],
        ];

        foreach ($pengguna as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    ...$data,
                    'role' => User::ROLE_PENGGUNA,
                    'is_active' => true,
                    'password' => 'password',
                ],
            );

            $user->forceFill(['email_verified_at' => now()])->save();

            if ($user->posts()->doesntExist()) {
                foreach ($stories[$data['email']] as $story) {
                    $user->posts()->create($story);
                }
            }
        }
    }
}

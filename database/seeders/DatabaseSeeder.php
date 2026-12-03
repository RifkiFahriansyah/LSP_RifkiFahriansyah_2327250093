<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\MemberApplication;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@apexfit.test'],
            [
                'name' => 'Raka Pratama (Admin)',
                'phone' => '081234567890',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_ADMIN,
                'account_status' => User::ACCOUNT_APPROVED,
                'status_token' => Str::random(32),
                'verified_at' => now(),
            ]
        );

        // 1. Calon member yang baru daftar akun (menunggu persetujuan akun)
        User::updateOrCreate(
            ['email' => 'sinta.pending@apexfit.test'],
            [
                'name' => 'Sinta Maharani',
                'phone' => '081298765432',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_MEMBER,
                'account_status' => User::ACCOUNT_PENDING,
                'status_token' => 'demo-token-sinta-pending-01',
            ]
        );

        foreach (range(1, 5) as $index) {
            User::updateOrCreate(
                ['email' => sprintf('demo.pending.%02d@apexfit.test', $index)],
                [
                    'name' => sprintf('Calon Member Demo %02d', $index),
                    'phone' => sprintf('0813000%05d', $index),
                    'password' => Hash::make('password123'),
                    'role' => User::ROLE_MEMBER,
                    'account_status' => User::ACCOUNT_PENDING,
                    'status_token' => sprintf('demo-token-pending-%02d', $index),
                ]
            );
        }

        // 2. Calon member yang akunnya disetujui & siap mengajukan pendaftaran member
        User::updateOrCreate(
            ['email' => 'budi.member@apexfit.test'],
            [
                'name' => 'Budi Santoso',
                'phone' => '081345678901',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_MEMBER,
                'account_status' => User::ACCOUNT_APPROVED,
                'status_token' => 'demo-token-budi-approved-02',
                'verified_at' => now()->subDays(2),
                'verified_by' => $admin->id,
            ]
        );

        foreach (range(1, 6) as $index) {
            $demoUser = User::updateOrCreate(
                ['email' => sprintf('demo.pengajuan.%02d@apexfit.test', $index)],
                [
                    'name' => sprintf('Member Pengajuan Demo %02d', $index),
                    'phone' => sprintf('0814000%05d', $index),
                    'password' => Hash::make('password123'),
                    'role' => User::ROLE_MEMBER,
                    'account_status' => User::ACCOUNT_APPROVED,
                    'status_token' => sprintf('demo-token-pengajuan-%02d', $index),
                    'verified_at' => now()->subDays(10),
                    'verified_by' => $admin->id,
                ]
            );

            $packageName = array_keys(MemberApplication::PACKAGES)[($index - 1) % count(MemberApplication::PACKAGES)];
            $application = MemberApplication::updateOrCreate(
                ['user_id' => $demoUser->id],
                [
                    'package_name' => $packageName,
                    'package_price' => MemberApplication::PACKAGES[$packageName]['price'],
                    'phone' => $demoUser->phone,
                    'birth_date' => '1995-01-15',
                    'address' => sprintf('Jl. Demo Fitness No. %d, Palembang', $index),
                    'emergency_contact' => sprintf('Kontak Demo %02d - 081500000000', $index),
                    'fitness_goal' => 'Meningkatkan kebugaran dan konsistensi latihan.',
                    'status' => MemberApplication::STATUS_APPROVED,
                    'membership_status' => MemberApplication::MEMBERSHIP_INACTIVE,
                    'reviewed_at' => now()->subDays(8),
                    'reviewed_by' => $admin->id,
                ]
            );

            Payment::updateOrCreate(
                ['member_application_id' => $application->id],
                [
                    'user_id' => $demoUser->id,
                    'amount' => $application->package_price,
                    'payment_method' => Payment::METHODS[($index - 1) % count(Payment::METHODS)],
                    'payment_date' => now()->subDays(7)->toDateString(),
                    'sender_name' => $demoUser->name,
                    'proof_path' => 'demo/bukti-bayar-nadia.svg',
                    'notes' => 'Data demo untuk menguji antrean pagination pembayaran.',
                    'status' => Payment::STATUS_PENDING,
                ]
            );
        }

        // 3. Calon member yang keanggotaannya sudah aktif
        $activeUser = User::updateOrCreate(
            ['email' => 'nadia.aktif@apexfit.test'],
            [
                'name' => 'Nadia Kusuma',
                'phone' => '081567890123',
                'password' => Hash::make('password123'),
                'role' => User::ROLE_MEMBER,
                'account_status' => User::ACCOUNT_APPROVED,
                'status_token' => 'demo-token-nadia-active-03',
                'verified_at' => now()->subDays(5),
                'verified_by' => $admin->id,
            ]
        );

        $activeApplication = MemberApplication::updateOrCreate(
            ['user_id' => $activeUser->id],
            [
                'package_name' => 'Triwulan',
                'package_price' => 675000,
                'phone' => '081567890123',
                'birth_date' => '1999-05-14',
                'address' => 'Jl. Sudirman No. 45, Palembang',
                'emergency_contact' => 'Ibu Dewi - 081277788899',
                'fitness_goal' => 'Meningkatkan massa otot dan kebugaran kardiovaskular',
                'status' => MemberApplication::STATUS_APPROVED,
                'membership_status' => MemberApplication::MEMBERSHIP_ACTIVE,
                'membership_started_at' => now()->subDays(3),
                'membership_expires_at' => now()->addMonths(3)->subDays(3),
                'reviewed_at' => now()->subDays(4),
                'reviewed_by' => $admin->id,
            ]
        );

        Payment::updateOrCreate(
            ['member_application_id' => $activeApplication->id],
            [
                'user_id' => $activeUser->id,
                'amount' => 675000,
                'payment_method' => 'Transfer BCA',
                'payment_date' => now()->subDays(3)->toDateString(),
                'sender_name' => 'Nadia Kusuma',
                'proof_path' => 'demo/bukti-bayar-nadia.svg',
                'notes' => 'Transfer paket Triwulan atas nama Nadia Kusuma.',
                'status' => Payment::STATUS_APPROVED,
                'reviewed_at' => now()->subDays(3),
                'reviewed_by' => $admin->id,
            ]
        );

        $announcements = [
            [
                'title' => 'Jadwal Kelas HIIT & Mobility Minggu Ini',
                'category' => 'Jadwal Kelas',
                'content' => 'Kelas HIIT bersama Coach Dimas berlangsung setiap Selasa dan Kamis pukul 18.30 WIB di Functional Turf Zone. Harap membawa handuk pribadi dan botol minum.',
                'published_at' => now()->subDays(2),
            ],
            [
                'title' => 'Pemeliharaan Area Kardio Lantai 2',
                'category' => 'Pemeliharaan',
                'content' => 'Pada hari Minggu pukul 06.00–09.00 WIB dilakukan kalibrasi rutin treadmill baris A. Area beban bebas dan sepeda statis tetap beroperasi normal.',
                'published_at' => now()->subDay(),
            ],
            [
                'title' => 'Panduan Verifikasi Pembayaran Member Baru',
                'category' => 'Umum',
                'content' => 'Pastikan nominal transfer sesuai dengan paket yang dipilih dan unggah bukti transfer yang terbaca jelas agar tim admin dapat mengaktifkan keanggotaan dalam 1x24 jam.',
                'published_at' => now(),
            ],
            [
                'title' => 'Promo Paket Keanggotaan Bulan Ini',
                'category' => 'Promo',
                'content' => 'Nikmati harga spesial untuk pendaftaran paket bulanan hingga akhir bulan. Tanyakan detail promo kepada tim front desk sebelum melakukan pembayaran.',
                'published_at' => now()->subDays(3),
            ],
            [
                'title' => 'Kelas Strength Training untuk Pemula',
                'category' => 'Jadwal Kelas',
                'content' => 'Kelas pengenalan latihan kekuatan dibuka setiap Sabtu pukul 09.00 WIB bersama Coach Maya. Peserta dapat membawa catatan target latihan masing-masing.',
                'published_at' => now()->subDays(4),
            ],
            [
                'title' => 'Perubahan Jam Operasional Hari Libur',
                'category' => 'Umum',
                'content' => 'Pada hari libur nasional, gym buka pukul 08.00 sampai 18.00 WIB. Silakan atur jadwal latihan lebih awal dan tetap lakukan check-in di meja resepsionis.',
                'published_at' => now()->subDays(5),
            ],
            [
                'title' => 'Tips Pemulihan Setelah Latihan Intensif',
                'category' => 'Umum',
                'content' => 'Luangkan waktu untuk pendinginan, cukupi kebutuhan air, dan berikan waktu istirahat yang cukup bagi otot setelah sesi latihan intensif.',
                'published_at' => now()->subDays(6),
            ],
            [
                'title' => 'Area Functional Turf Siap Digunakan',
                'category' => 'Pemeliharaan',
                'content' => 'Perawatan rutin area Functional Turf telah selesai. Seluruh anggota dapat kembali menggunakan area tersebut sesuai jadwal kelas dan aturan keselamatan.',
                'published_at' => now()->subDays(7),
            ],
        ];

        foreach ($announcements as $announcement) {
            Announcement::updateOrCreate(
                ['title' => $announcement['title']],
                [
                    ...$announcement,
                    'user_id' => $admin->id,
                    'is_published' => true,
                ]
            );
        }
    }
}

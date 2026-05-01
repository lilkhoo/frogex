<?php

namespace Database\Seeders;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\ManualRequestStatus;
use App\Enums\ManualRequestType;
use App\Enums\ProjectRole;
use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\ManualRequest;
use App\Models\Project;
use App\Models\ProjectUser;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /* === 1) USERS === */

        $superAdmin = User::create([
            'name'           => 'Pak Admin Utama',
            'email'          => 'super@mknfroge.test',
            'password'       => Hash::make('password'),
            'phone'          => '081200000001',
            'nik'            => 'EMP-0001',
            'is_super_admin' => true,
            'is_active'      => true,
        ]);

        $adminA = User::create([
            'name'      => 'Bagas Pratama',
            'email'     => 'bagas@mknfroge.test',
            'password'  => Hash::make('password'),
            'phone'     => '081200000002',
            'nik'       => 'EMP-0002',
            'is_active' => true,
        ]);

        $supA = User::create([
            'name'      => 'Risma Putri',
            'email'     => 'risma@mknfroge.test',
            'password'  => Hash::make('password'),
            'phone'     => '081200000003',
            'nik'       => 'EMP-0003',
            'is_active' => true,
        ]);

        $supB = User::create([
            'name'      => 'Yohan Setiawan',
            'email'     => 'yohan@mknfroge.test',
            'password'  => Hash::make('password'),
            'phone'     => '081200000004',
            'nik'       => 'EMP-0004',
            'is_active' => true,
        ]);

        $karyawan = collect([
            ['name' => 'Amanda Tania',   'email' => 'amanda@mknfroge.test'],
            ['name' => 'Billy Ramadhan', 'email' => 'billy@mknfroge.test'],
            ['name' => 'Maya Wijaya',    'email' => 'maya@mknfroge.test'],
            ['name' => 'Fitri Lestari',  'email' => 'fitri@mknfroge.test'],
            ['name' => 'Ardiansyah',     'email' => 'ardi@mknfroge.test'],
            ['name' => 'Dewi Sartika',   'email' => 'dewi@mknfroge.test'],
            ['name' => 'Rizky Maulana',  'email' => 'rizky@mknfroge.test'],
            ['name' => 'Nadia Putri',    'email' => 'nadia@mknfroge.test'],
        ])->map(function ($u, $i) {
            return User::create([
                'name'      => $u['name'],
                'email'     => $u['email'],
                'password'  => Hash::make('password'),
                'phone'     => '0812000001' . str_pad($i + 5, 2, '0', STR_PAD_LEFT),
                'nik'       => 'EMP-' . str_pad($i + 5, 4, '0', STR_PAD_LEFT),
                'is_active' => true,
            ]);
        });

        /* === 2) PROJECTS === */

        $projA = Project::create([
            'name'        => 'Renovasi Kantor Pusat Jakarta',
            'description' => 'Proyek renovasi gedung kantor pusat dengan target selesai 6 bulan.',
            'address'     => 'Jl. Sudirman No. 45, Jakarta Pusat',
            'latitude'    => -6.2088,
            'longitude'   => 106.8456,
            'radius_m'    => 200,
            'work_start'  => '08:00',
            'work_end'    => '17:00',
            'start_date'  => today()->subMonths(2),
            'end_date'    => today()->addMonths(4),
            'status'      => 'active',
            'created_by'  => $superAdmin->id,
        ]);

        $projB = Project::create([
            'name'        => 'Pembangunan Gudang Bandung',
            'description' => 'Pembangunan gudang penyimpanan baru di area Bandung.',
            'address'     => 'Jl. Soekarno Hatta No. 200, Bandung',
            'latitude'    => -6.9175,
            'longitude'   => 107.6191,
            'radius_m'    => 150,
            'work_start'  => '07:30',
            'work_end'    => '16:30',
            'start_date'  => today()->subMonth(),
            'end_date'    => today()->addMonths(5),
            'status'      => 'active',
            'created_by'  => $superAdmin->id,
        ]);

        $projC = Project::create([
            'name'        => 'Maintenance Pabrik Surabaya',
            'description' => 'Maintenance rutin & upgrade fasilitas pabrik.',
            'address'     => 'Kawasan Industri Rungkut, Surabaya',
            'latitude'    => -7.3303,
            'longitude'   => 112.7694,
            'radius_m'    => 100,
            'work_start'  => '08:00',
            'work_end'    => '17:00',
            'start_date'  => today()->subWeeks(2),
            'end_date'    => today()->addMonths(2),
            'status'      => 'active',
            'created_by'  => $superAdmin->id,
        ]);

        /* === 3) MEMBERSHIPS === */

        $this->assign($projA, $adminA,  ProjectRole::AdminProyek);
        $this->assign($projA, $supA,    ProjectRole::Supervisor);
        $this->assign($projA, $supB,    ProjectRole::Karyawan); // multi-role: Yohan = Karyawan di A
        foreach ($karyawan->slice(0, 5) as $u) $this->assign($projA, $u, ProjectRole::Karyawan);

        $this->assign($projB, $adminA,  ProjectRole::Supervisor); // multi-role: Bagas = Supervisor di B
        $this->assign($projB, $supB,    ProjectRole::Supervisor);
        foreach ($karyawan->slice(2, 4) as $u) $this->assign($projB, $u, ProjectRole::Karyawan);

        $this->assign($projC, $supA,    ProjectRole::AdminProyek); // multi-role: Risma = Admin di C
        foreach ($karyawan->slice(5) as $u) $this->assign($projC, $u, ProjectRole::Karyawan);

        /* === 4) ATTENDANCE 30 hari terakhir === */

        foreach ([$projA, $projB, $projC] as $project) {
            $members = $project->users()->get();
            for ($d = 30; $d >= 1; $d--) {
                $date = today()->subDays($d);
                if ($date->isWeekend()) continue;

                foreach ($members as $u) {
                    $rand = rand(1, 100);
                    if ($rand <= 80) {
                        // Hadir
                        $checkIn  = $date->copy()->setTimeFromTimeString($project->work_start)->addMinutes(rand(-10, 25));
                        $checkOut = $date->copy()->setTimeFromTimeString($project->work_end)->addMinutes(rand(-15, 30));
                        Attendance::create([
                            'user_id'      => $u->id,
                            'project_id'   => $project->id,
                            'date'         => $date->toDateString(),
                            'status'       => AttendanceStatus::Present->value,
                            'check_in_at'  => $checkIn,
                            'check_in_lat' => $project->latitude + (rand(-5, 5) / 10000),
                            'check_in_lng' => $project->longitude + (rand(-5, 5) / 10000),
                            'check_in_distance_m' => rand(5, 80),
                            'check_out_at' => $checkOut,
                            'check_out_lat'=> $project->latitude,
                            'check_out_lng'=> $project->longitude,
                            'check_out_distance_m' => rand(5, 80),
                            'work_minutes' => $checkIn->diffInMinutes($checkOut),
                        ]);
                    } elseif ($rand <= 88) {
                        Attendance::create(['user_id' => $u->id, 'project_id' => $project->id, 'date' => $date->toDateString(), 'status' => AttendanceStatus::Sick->value]);
                    } elseif ($rand <= 94) {
                        Attendance::create(['user_id' => $u->id, 'project_id' => $project->id, 'date' => $date->toDateString(), 'status' => AttendanceStatus::Leave->value]);
                    } else {
                        Attendance::create(['user_id' => $u->id, 'project_id' => $project->id, 'date' => $date->toDateString(), 'status' => AttendanceStatus::Absent->value]);
                    }
                }
            }
        }

        /* === 5) ACTIVITIES === */

        $activityTitles = [
            'Menyiapkan laporan harian',
            'Rapat koordinasi tim mingguan',
            'Update database aset',
            'Survey lokasi & dokumentasi',
            'Persiapan material konstruksi',
            'Pengecekan alat berat',
            'Inspeksi keamanan area kerja',
            'Briefing dengan klien',
        ];

        foreach ([$projA, $projB, $projC] as $project) {
            $members = $project->users()->wherePivot('role', ProjectRole::Karyawan->value)->get();
            foreach (array_slice($activityTitles, 0, rand(4, 7)) as $i => $title) {
                $assignee = $members->random();
                $progress = rand(0, 100);
                $status = match (true) {
                    $progress === 0   => ActivityStatus::Planned->value,
                    $progress === 100 => ActivityStatus::Completed->value,
                    default           => ActivityStatus::InProgress->value,
                };

                $activity = Activity::create([
                    'project_id'   => $project->id,
                    'created_by'   => $project->users()->wherePivotIn('role', [ProjectRole::AdminProyek->value, ProjectRole::Supervisor->value])->first()?->id ?? $assignee->id,
                    'assigned_to'  => $assignee->id,
                    'title'        => "{$title} ({$project->name})",
                    'description'  => 'Detail pekerjaan untuk: ' . strtolower($title),
                    'target_date'  => today()->addDays(rand(-5, 14)),
                    'status'       => $status,
                    'progress'     => $progress,
                    'completed_at' => $status === ActivityStatus::Completed->value ? today()->subDays(rand(0, 5)) : null,
                ]);

                ActivityLog::create([
                    'activity_id' => $activity->id,
                    'user_id'     => $activity->created_by,
                    'action'      => 'created',
                    'note'        => 'Aktivitas dibuat (seeder)',
                ]);
            }
        }

        /* === 6) MANUAL REQUESTS sample === */

        ManualRequest::create([
            'user_id'     => $karyawan[0]->id,
            'project_id'  => $projA->id,
            'type'        => ManualRequestType::Sick->value,
            'target_date' => today()->subDays(2),
            'reason'      => 'Demam tinggi, ada surat dokter terlampir.',
            'status'      => ManualRequestStatus::Pending->value,
        ]);

        ManualRequest::create([
            'user_id'     => $karyawan[1]->id,
            'project_id'  => $projA->id,
            'type'        => ManualRequestType::Correction->value,
            'target_date' => today()->subDays(3),
            'reason'      => 'Lupa check-in pagi, mohon dikoreksi.',
            'correction_check_in'  => '08:05',
            'correction_check_out' => '17:10',
            'status'      => ManualRequestStatus::Pending->value,
        ]);

        ManualRequest::create([
            'user_id'     => $karyawan[3]->id,
            'project_id'  => $projB->id,
            'type'        => ManualRequestType::Leave->value,
            'target_date' => today()->addDays(2),
            'reason'      => 'Acara keluarga.',
            'status'      => ManualRequestStatus::Approved->value,
            'reviewed_by' => $supB->id,
            'reviewed_at' => now()->subHours(3),
            'reviewer_note' => 'Disetujui, hati-hati di jalan.',
        ]);

        $this->command->info('=================================');
        $this->command->info('Seeder selesai. Login credentials:');
        $this->command->info('  Super Admin : super@mknfroge.test / password');
        $this->command->info('  Admin Proyek: bagas@mknfroge.test / password');
        $this->command->info('  Supervisor  : risma@mknfroge.test / password');
        $this->command->info('  Multi-role  : yohan@mknfroge.test / password (Sup di B, Karyawan di A)');
        $this->command->info('  Karyawan    : amanda@mknfroge.test / password');
        $this->command->info('=================================');
    }

    private function assign(Project $project, User $user, ProjectRole $role): void
    {
        ProjectUser::create([
            'project_id'  => $project->id,
            'user_id'     => $user->id,
            'role'        => $role->value,
            'assigned_at' => now(),
        ]);
    }
}

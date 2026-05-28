<?php

namespace Database\Seeders;

use App\Enums\ActivityStatus;
use App\Enums\AttendanceStatus;
use App\Enums\ManualRequestStatus;
use App\Enums\ManualRequestType;
use App\Enums\ProjectRole;
use App\Enums\SalesTargetStatus;
use App\Models\Activity;
use App\Models\ActivityLog;
use App\Models\ActivityTask;
use App\Models\Attendance;
use App\Models\DailyKpiEntry;
use App\Models\DailySalesEntry;
use App\Models\DailyTask;
use App\Models\DailyTaskFile;
use App\Models\ManualRequest;
use App\Models\Project;
use App\Models\ProjectUser;
use App\Models\SalesTarget;
use App\Models\User;
use App\Services\SalesAchievementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /* === 1) USERS === */

        $superAdmin = User::create([
            'name'           => 'Pak Admin Utama',
            'email'          => 'super@movadone.test',
            'password'       => Hash::make('password'),
            'phone'          => '081200000001',
            'nik'            => 'EMP-0001',
            'is_super_admin' => true,
            'is_active'      => true,
        ]);

        $adminA = User::create([
            'name'      => 'Bagas Pratama',
            'email'     => 'bagas@movadone.test',
            'password'  => Hash::make('password'),
            'phone'     => '081200000002',
            'nik'       => 'EMP-0002',
            'is_active' => true,
        ]);

        $supA = User::create([
            'name'      => 'Risma Putri',
            'email'     => 'risma@movadone.test',
            'password'  => Hash::make('password'),
            'phone'     => '081200000003',
            'nik'       => 'EMP-0003',
            'is_active' => true,
        ]);

        $supB = User::create([
            'name'      => 'Yohan Setiawan',
            'email'     => 'yohan@movadone.test',
            'password'  => Hash::make('password'),
            'phone'     => '081200000004',
            'nik'       => 'EMP-0004',
            'is_active' => true,
        ]);

        $karyawan = collect([
            ['name' => 'Amanda Tania',   'email' => 'amanda@movadone.test'],
            ['name' => 'Billy Ramadhan', 'email' => 'billy@movadone.test'],
            ['name' => 'Maya Wijaya',    'email' => 'maya@movadone.test'],
            ['name' => 'Fitri Lestari',  'email' => 'fitri@movadone.test'],
            ['name' => 'Ardiansyah',     'email' => 'ardi@movadone.test'],
            ['name' => 'Dewi Sartika',   'email' => 'dewi@movadone.test'],
            ['name' => 'Rizky Maulana',  'email' => 'rizky@movadone.test'],
            ['name' => 'Nadia Putri',    'email' => 'nadia@movadone.test'],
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

        /* === 4) ATTENDANCE 30 hari terakhir + hari ini === */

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

        /* === 4b) ATTENDANCE HARI INI ===
         * Bypass skip-weekend supaya seeder tetap punya data hari ini
         * walaupun di-run pada Sabtu/Minggu. Amanda dipaksa state
         * "sedang bekerja" (sudah check-in, belum check-out) supaya
         * demo dashboard karyawan langsung bisa uji tombol Check-out. */
        $todayDate = today();
        foreach ([$projA, $projB, $projC] as $project) {
            $members = $project->users()->get();
            foreach ($members as $u) {
                $checkInTime = $todayDate->copy()
                    ->setTimeFromTimeString($project->work_start)
                    ->addMinutes(rand(-10, 25));

                /* Amanda Tania @ Project A → sedang bekerja (check-in only) */
                if ($u->email === 'amanda@movadone.test' && $project->id === $projA->id) {
                    Attendance::create([
                        'user_id'             => $u->id,
                        'project_id'          => $project->id,
                        'date'                => $todayDate->toDateString(),
                        'status'              => AttendanceStatus::Present->value,
                        'check_in_at'         => $checkInTime,
                        'check_in_lat'        => $project->latitude + (rand(-5, 5) / 10000),
                        'check_in_lng'        => $project->longitude + (rand(-5, 5) / 10000),
                        'check_in_distance_m' => rand(5, 80),
                    ]);
                    continue;
                }

                $rand = rand(1, 100);
                if ($rand <= 70) {
                    /* 70% sudah check-in & check-out */
                    $checkOutTime = $todayDate->copy()
                        ->setTimeFromTimeString($project->work_end)
                        ->addMinutes(rand(-15, 30));
                    Attendance::create([
                        'user_id'              => $u->id,
                        'project_id'           => $project->id,
                        'date'                 => $todayDate->toDateString(),
                        'status'               => AttendanceStatus::Present->value,
                        'check_in_at'          => $checkInTime,
                        'check_in_lat'         => $project->latitude + (rand(-5, 5) / 10000),
                        'check_in_lng'         => $project->longitude + (rand(-5, 5) / 10000),
                        'check_in_distance_m'  => rand(5, 80),
                        'check_out_at'         => $checkOutTime,
                        'check_out_lat'        => $project->latitude,
                        'check_out_lng'        => $project->longitude,
                        'check_out_distance_m' => rand(5, 80),
                        'work_minutes'         => $checkInTime->diffInMinutes($checkOutTime),
                    ]);
                } elseif ($rand <= 88) {
                    /* 18% baru check-in, masih bekerja */
                    Attendance::create([
                        'user_id'             => $u->id,
                        'project_id'          => $project->id,
                        'date'                => $todayDate->toDateString(),
                        'status'              => AttendanceStatus::Present->value,
                        'check_in_at'         => $checkInTime,
                        'check_in_lat'        => $project->latitude + (rand(-5, 5) / 10000),
                        'check_in_lng'        => $project->longitude + (rand(-5, 5) / 10000),
                        'check_in_distance_m' => rand(5, 80),
                    ]);
                } elseif ($rand <= 93) {
                    Attendance::create(['user_id' => $u->id, 'project_id' => $project->id, 'date' => $todayDate->toDateString(), 'status' => AttendanceStatus::Sick->value]);
                } elseif ($rand <= 97) {
                    Attendance::create(['user_id' => $u->id, 'project_id' => $project->id, 'date' => $todayDate->toDateString(), 'status' => AttendanceStatus::Leave->value]);
                } else {
                    Attendance::create(['user_id' => $u->id, 'project_id' => $project->id, 'date' => $todayDate->toDateString(), 'status' => AttendanceStatus::Absent->value]);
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

        $subtaskTemplates = [
            'Persiapan & briefing awal',
            'Survey lapangan',
            'Pengumpulan dokumen pendukung',
            'Eksekusi pekerjaan utama',
            'Review & quality check',
            'Finalisasi & dokumentasi',
        ];

        // Helper: bikin N subtask, tandai done sesuai % target, lalu recalculate progress
        $genSubtasks = function (Activity $activity, int $targetPercent, int $creatorId) use ($subtaskTemplates) {
            $total = rand(3, 5);
            $done  = (int) round($targetPercent / 100 * $total);

            $picked = collect($subtaskTemplates)->shuffle()->take($total)->values();
            foreach ($picked as $i => $title) {
                $isDone = $i < $done;
                ActivityTask::create([
                    'activity_id' => $activity->id,
                    'title'       => $title,
                    'is_done'     => $isDone,
                    'sort_order'  => $i + 1,
                    'created_by'  => $creatorId,
                    'done_by'     => $isDone ? $creatorId : null,
                    'done_at'     => $isDone ? now()->subHours(rand(1, 96)) : null,
                ]);
            }
            // Sync progress/status sesuai jumlah subtask actual
            $activity->refresh()->recalculateProgress();
        };

        foreach ([$projA, $projB, $projC] as $project) {
            $members = $project->users()->wherePivot('role', ProjectRole::Karyawan->value)->get();
            foreach (array_slice($activityTitles, 0, rand(4, 7)) as $i => $title) {
                $assignee = $members->random();
                $targetProgress = rand(0, 100);
                $status = match (true) {
                    $targetProgress === 0   => ActivityStatus::Planned->value,
                    $targetProgress === 100 => ActivityStatus::Completed->value,
                    default                 => ActivityStatus::InProgress->value,
                };
                $creatorId = $project->users()->wherePivotIn('role', [ProjectRole::AdminProyek->value, ProjectRole::Supervisor->value])->first()?->id ?? $assignee->id;

                $activity = Activity::create([
                    'project_id'   => $project->id,
                    'created_by'   => $creatorId,
                    'assigned_to'  => $assignee->id,
                    'title'        => "{$title} ({$project->name})",
                    'description'  => 'Detail pekerjaan untuk: ' . strtolower($title),
                    'target_date'  => today()->addDays(rand(-5, 14)),
                    'status'       => $status,
                    'progress'     => $targetProgress,
                    'completed_at' => $status === ActivityStatus::Completed->value ? today()->subDays(rand(0, 5)) : null,
                ]);

                ActivityLog::create([
                    'activity_id' => $activity->id,
                    'user_id'     => $activity->created_by,
                    'action'      => 'created',
                    'note'        => 'Aktivitas dibuat (seeder)',
                ]);

                $genSubtasks($activity, $targetProgress, $creatorId);
            }
        }

        /* === 5b) DETERMINISTIC ACTIVITIES untuk demo dashboard karyawan ===
         * Memastikan Amanda Tania selalu punya 3 task di Project A
         * (1 selesai + 2 dikerjakan) untuk testing UI dashboard. */
        $amanda = $karyawan->firstWhere('email', 'amanda@movadone.test');
        $creatorA = $supA->id;

        /* Subtask exact ratio supaya progres demo persis sesuai checklist */
        $demoTasks = [
            [
                'title'  => 'Cek dokumen kontrak vendor',
                'target' => -2,
                'completed_offset' => 1,
                'subtasks' => [
                    ['Review klausul utama',     true],
                    ['Konfirmasi tanggal mulai', true],
                    ['Tandatangan dokumen',      true],
                    ['Arsip ke sistem',          true],
                ], // 4/4 = 100%
            ],
            [
                'title'  => 'Review desain ruang meeting',
                'target' => 3,
                'completed_offset' => null,
                'subtasks' => [
                    ['Diskusi awal dgn arsitek',    true],
                    ['Pilih palet warna',           true],
                    ['Approve layout meja',         true],
                    ['Finalisasi spesifikasi AC',   false],
                    ['Order furniture & dekor',     false],
                ], // 3/5 = 60%
            ],
            [
                'title'  => 'Koordinasi instalasi listrik',
                'target' => 7,
                'completed_offset' => null,
                'subtasks' => [
                    ['Survey titik listrik',        true],
                    ['Hitung kebutuhan kabel',      false],
                    ['Booking vendor instalasi',    false],
                    ['Eksekusi pemasangan',         false],
                ], // 1/4 = 25%
            ],
        ];

        foreach ($demoTasks as $task) {
            $activity = Activity::create([
                'project_id'   => $projA->id,
                'created_by'   => $creatorA,
                'assigned_to'  => $amanda->id,
                'title'        => $task['title'],
                'description'  => 'Task demo: ' . strtolower($task['title']),
                'target_date'  => today()->addDays($task['target']),
                'status'       => ActivityStatus::Planned->value,
                'progress'     => 0,
                'completed_at' => $task['completed_offset'] !== null ? today()->subDays($task['completed_offset']) : null,
            ]);

            ActivityLog::create([
                'activity_id' => $activity->id,
                'user_id'     => $creatorA,
                'action'      => 'created',
                'note'        => 'Aktivitas demo (seeder)',
            ]);

            foreach ($task['subtasks'] as $idx => [$title, $done]) {
                ActivityTask::create([
                    'activity_id' => $activity->id,
                    'title'       => $title,
                    'is_done'     => $done,
                    'sort_order'  => $idx + 1,
                    'created_by'  => $creatorA,
                    'done_by'     => $done ? $amanda->id : null,
                    'done_at'     => $done ? now()->subHours(rand(2, 96)) : null,
                ]);
            }

            $activity->refresh()->recalculateProgress();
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

        /* === 7) SALES TARGET PER-INDIVIDU & KPI ACHIEVEMENT (multi-periode) ==
         * Periode:
         *   - 2 bulan lalu  (published, full month entries)
         *   - 1 bulan lalu  (published, full month entries)
         *   - Bulan ini     (published, entries dari awal bulan s/d hari ini)
         *   - Bulan depan   (draft, tanpa entry)
         *
         * Profile pencapaian per-karyawan deterministik (by user_id) supaya konsisten
         * antar periode — overachiever, achiever, on_target, underperform, inconsistent. */
        $svc = app(SalesAchievementService::class);
        $kpiDefs = [
            ['key' => 'kunjungan',  'name' => 'Jumlah Kunjungan',  'target_value' => 5, 'unit' => 'visit',  'weight' => 1.0],
            ['key' => 'follow_up',  'name' => 'Follow Up Lead',    'target_value' => 8, 'unit' => 'lead',   'weight' => 1.0],
            ['key' => 'closing',    'name' => 'Closing Deal',      'target_value' => 1, 'unit' => 'deal',   'weight' => 2.0],
        ];

        $perUserMonthlyTarget = function (Project $project, string $role) use ($projA, $projB): int {
            $base = match ($project->id) {
                $projA->id => 12_000_000,
                $projB->id =>  9_000_000,
                default    =>  6_000_000,
            };
            return match ($role) {
                ProjectRole::Supervisor->value, ProjectRole::AdminProyek->value => (int) ($base * 1.5),
                default                                                          => $base,
            };
        };

        $userProfile = function (User $u): array {
            return match ($u->id % 5) {
                0 => ['type' => 'overachiever', 'mean' => 1.15, 'spread' => 0.25],
                1 => ['type' => 'achiever',     'mean' => 1.02, 'spread' => 0.18],
                2 => ['type' => 'on_target',    'mean' => 0.92, 'spread' => 0.15],
                3 => ['type' => 'underperform', 'mean' => 0.70, 'spread' => 0.22],
                default => ['type' => 'inconsistent', 'mean' => 0.85, 'spread' => 0.45],
            };
        };

        /* Sampling helper: mean ± spread (uniform), clamped 0.20 .. 1.70. */
        $sample = function (array $profile): float {
            $s = $profile['mean'] + ($profile['spread'] * (mt_rand(-100, 100) / 100));
            return max(0.20, min(1.70, $s));
        };

        $periods = [
            ['offset' => -2, 'publish' => true],
            ['offset' => -1, 'publish' => true],
            ['offset' =>  0, 'publish' => true],
            ['offset' => +1, 'publish' => false],
        ];

        $salesEntryCount = 0;
        $kpiEntryCount   = 0;
        $targetCount     = 0;

        foreach ([$projA, $projB, $projC] as $project) {
            $admin = $project->users()
                ->wherePivotIn('role', [ProjectRole::AdminProyek->value, ProjectRole::Supervisor->value])
                ->first();
            if (! $admin) continue;

            $members = $project->users()->get();

            foreach ($periods as $period) {
                $monthDate = today()->copy()->addMonthsNoOverflow($period['offset'])->startOfMonth();
                $year  = (int) $monthDate->year;
                $month = (int) $monthDate->month;

                /* Buat target tiap member untuk periode ini */
                $targetsByUser = [];
                foreach ($members as $u) {
                    $role = $u->pivot->role ?? ProjectRole::Karyawan->value;
                    $t = SalesTarget::create([
                        'project_id'            => $project->id,
                        'user_id'               => $u->id,
                        'period_year'           => $year,
                        'period_month'          => $month,
                        'monthly_target_amount' => $perUserMonthlyTarget($project, $role),
                        'kpi_definitions'       => $kpiDefs,
                        'status'                => SalesTargetStatus::Draft->value,
                        'created_by'            => $admin->id,
                    ]);
                    $svc->regenerateBreakdown($t);

                    if ($period['publish']) {
                        $t->update([
                            'status'       => SalesTargetStatus::Published->value,
                            'published_at' => $monthDate->copy()->startOfMonth(),
                            'published_by' => $admin->id,
                        ]);
                    }
                    $targetsByUser[$u->id] = $t;
                    $targetCount++;
                }

                if (! $period['publish']) continue;

                /* Generate entry harian Mon-Fri untuk periode terpublikasi */
                $start = $monthDate->copy()->startOfMonth();
                $end   = $period['offset'] === 0
                    ? today()
                    : $monthDate->copy()->endOfMonth();

                $catatanSamples = [
                    null, null, null,
                    'Closing besar dari klien baru.',
                    'Banyak prospek follow-up.',
                    'Setengah hari karena event.',
                    'Target tercapai lebih cepat.',
                    'Beberapa lead masih pending.',
                ];

                for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                    if ($d->isWeekend()) continue;
                    if ($d->isFuture()) continue;

                    foreach ($members as $u) {
                        $target  = $targetsByUser[$u->id];
                        $profile = $userProfile($u);

                        $factor = $sample($profile);
                        $daily  = $target->dailyTargetAmount();
                        $amount = max(0, (int) round($daily * $factor));

                        $entry = DailySalesEntry::create([
                            'user_id'         => $u->id,
                            'project_id'      => $project->id,
                            'sales_target_id' => $target->id,
                            'date'            => $d->toDateString(),
                            'amount'          => $amount,
                            'notes'           => $catatanSamples[array_rand($catatanSamples)],
                        ]);
                        $salesEntryCount++;

                        foreach ($kpiDefs as $def) {
                            $kpiFactor = $sample($profile);
                            DailyKpiEntry::create([
                                'user_id'              => $u->id,
                                'project_id'           => $project->id,
                                'sales_target_id'      => $target->id,
                                'daily_sales_entry_id' => $entry->id,
                                'kpi_key'              => $def['key'],
                                'date'                 => $d->toDateString(),
                                'actual_value'         => round(((float) $def['target_value']) * $kpiFactor, 2),
                            ]);
                            $kpiEntryCount++;
                        }
                    }
                }
            }
        }

        $this->command->info("  Sales targets created: {$targetCount}");
        $this->command->info("  Sales daily entries:   {$salesEntryCount}");
        $this->command->info("  KPI daily entries:     {$kpiEntryCount}");

        /* === 7b) DAILY TASKS (renew daily, personal per user per project) ==
         * 15 hari kerja terakhir + hari ini. Done-ratio bervariasi mengikuti
         * profile pencapaian user supaya konsisten dgn sales achievement. */
        $taskTemplates = [
            'Cek email & pengingat harian',
            'Follow up customer prospek',
            'Update progress di sistem',
            'Briefing pagi dengan tim',
            'Site visit & dokumentasi',
            'Susun laporan harian',
            'Koordinasi dengan supervisor',
            'Review checklist keamanan',
            'Persiapan material besok',
            'Closing dokumen administrasi',
            'Approve invoice vendor',
            'Cek kondisi alat berat',
            'Audit stok material',
            'Rapat progress mingguan',
            'Demo produk ke calon klien',
            'Sortir lead inbound',
            'Update CRM & pipeline',
            'Quality check hasil pekerjaan',
        ];

        $dailyTaskCount = 0;
        $dailyTaskFileCount = 0;

        foreach ([$projA, $projB, $projC] as $project) {
            $members = $project->users()->get();
            $cursor = today()->copy();
            $workDaysCollected = 0;

            while ($workDaysCollected < 15 && $cursor->gte(today()->subDays(40))) {
                if ($cursor->isWeekend()) { $cursor->subDay(); continue; }
                $isToday = $cursor->isSameDay(today());

                foreach ($members as $u) {
                    $profile = $userProfile($u);

                    /* Jumlah task per hari mengikuti profile (overachiever buat lebih banyak) */
                    $count = match ($profile['type']) {
                        'overachiever' => rand(5, 7),
                        'achiever'     => rand(4, 6),
                        'on_target'    => rand(3, 5),
                        'underperform' => rand(2, 4),
                        default        => rand(3, 6),
                    };

                    $picks = collect($taskTemplates)->shuffle()->take($count)->values();

                    /* Done ratio: hari ini progress sebagian; hari lampau sesuai profile */
                    if ($isToday) {
                        $doneRatio = match ($profile['type']) {
                            'overachiever' => rand(60, 95) / 100,
                            'achiever'     => rand(50, 80) / 100,
                            'on_target'    => rand(40, 70) / 100,
                            'underperform' => rand(20, 50) / 100,
                            default        => rand(30, 80) / 100,
                        };
                    } else {
                        $doneRatio = match ($profile['type']) {
                            'overachiever' => rand(90, 100) / 100,
                            'achiever'     => rand(80, 100) / 100,
                            'on_target'    => rand(70, 95) / 100,
                            'underperform' => rand(50, 80) / 100,
                            default        => rand(60, 100) / 100,
                        };
                    }
                    $doneCount = (int) round($count * $doneRatio);

                    foreach ($picks as $i => $title) {
                        $done = $i < $doneCount;
                        $task = DailyTask::create([
                            'user_id'    => $u->id,
                            'project_id' => $project->id,
                            'date'       => $cursor->toDateString(),
                            'title'      => $title,
                            'is_done'    => $done,
                            'sort_order' => $i + 1,
                            'done_at'    => $done
                                ? $cursor->copy()->setTime(rand(9, 16), rand(0, 59))
                                : null,
                        ]);
                        $dailyTaskCount++;

                        /* Attachment demo: 50% task selesai punya 1-2 link bukti pengerjaan. */
                        if ($done && rand(1, 100) <= 50) {
                            $attachCount = rand(1, 2);
                            $sampleLinks = [
                                ['url' => 'https://docs.google.com/document/d/sample-laporan-' . $task->id, 'label' => 'Laporan Harian'],
                                ['url' => 'https://drive.google.com/file/d/sample-foto-' . $task->id . '/view', 'label' => 'Foto Dokumentasi'],
                                ['url' => 'https://drive.google.com/file/d/sample-video-' . $task->id . '/view', 'label' => 'Video Site Visit'],
                                ['url' => 'https://www.figma.com/file/sample-' . $task->id, 'label' => 'Desain Layout'],
                                ['url' => 'https://github.com/movadone/sample-' . $task->id, 'label' => 'Spesifikasi Teknis'],
                                ['url' => 'https://example.com/proof/' . $task->id, 'label' => 'Tautan Bukti'],
                                ['url' => 'https://drive.google.com/file/d/sample-invoice-' . $task->id . '/view', 'label' => 'Bukti Invoice'],
                            ];
                            $shuffled = collect($sampleLinks)->shuffle()->take($attachCount);
                            foreach ($shuffled as $pick) {
                                DailyTaskFile::create([
                                    'daily_task_id' => $task->id,
                                    'uploaded_by'   => $u->id,
                                    'type'          => 'link',
                                    'url'           => $pick['url'],
                                    'label'         => $pick['label'],
                                    'note'          => null,
                                ]);
                                $dailyTaskFileCount++;
                            }
                        }
                    }
                }
                $workDaysCollected++;
                $cursor->subDay();
            }
        }

        $this->command->info("  Daily tasks created:   {$dailyTaskCount}");
        $this->command->info("  Daily task files:      {$dailyTaskFileCount}");

        /* === 8) BRD FR-002: Manager hierarchy (manager_id) ===========
         * Bagas membawahi semua karyawan urutan ke-1..4
         * Risma membawahi karyawan urutan ke-5..end
         * Tidak menyentuh project_users; ini hierarki global, coexist
         * dengan role per-proyek yang sudah ada. */
        foreach ($karyawan as $i => $u) {
            $u->update(['manager_id' => $i < 4 ? $adminA->id : $supA->id]);
        }

        $this->command->info('=================================');
        $this->command->info('Seeder selesai. Login credentials:');
        $this->command->info('  Super Admin : super@movadone.test / password');
        $this->command->info('  Admin Proyek: bagas@movadone.test / password (manager utk 4 karyawan)');
        $this->command->info('  Supervisor  : risma@movadone.test / password (manager utk 4 karyawan)');
        $this->command->info('  Multi-role  : yohan@movadone.test / password (Sup di B, Karyawan di A)');
        $this->command->info('  Karyawan    : amanda@movadone.test / password (manager_id = Bagas)');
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

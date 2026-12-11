<?php

namespace Database\Seeders;

use App\Models\AuthLog;
use App\Models\ClassMaterial;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Reminder;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\TelegramLinkToken;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceTask;
use App\Services\RecurringScheduleService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'password';

    /**
     * Seed the application's database with a complete, anonymous 4-account scenario
     * covering all Academate schemas and academic flows.
     */
    public function run(): void
    {
        $recurringService = app(RecurringScheduleService::class);

        DB::transaction(function () use ($recurringService): void {
            $accounts = $this->seedUsers();
            $this->seedAuthLogsAndTelegramTokens($accounts);

            $classrooms = $this->seedClassrooms($accounts, $recurringService);
            $this->seedMaterials($accounts, $classrooms);
            $this->seedSupplementalSchedules($accounts, $classrooms);
            $this->seedTasksAndCompletions($accounts, $classrooms);
            $this->seedWorkspacesAndKanban($accounts, $classrooms);
            $this->seedNotesAndChecklists($accounts, $classrooms);
            $this->seedNotifications($accounts);
        });
    }

    /**
     * @return array{dosen: User, utama: User, rekan1: User, rekan2: User}
     */
    private function seedUsers(): array
    {
        $password = Hash::make(self::DEMO_PASSWORD);
        $now = now();

        $dosen = User::firstOrCreate(
            ['email' => 'dosen@demo.academate.my.id'],
            [
                'name' => 'Dosen Pengampu',
                'nim' => '19850101001',
                'study_program' => 'Informatika',
                'password' => $password,
                'timezone' => 'Asia/Jakarta',
                'email_verified_at' => $now,
                'password_changed_at' => $now->copy()->subDays(21),
            ]
        );

        $utama = User::firstOrCreate(
            ['email' => 'mahasiswa01@demo.academate.my.id'],
            [
                'name' => 'Mahasiswa 01',
                'nim' => '50424001',
                'study_program' => 'Informatika',
                'password' => $password,
                'timezone' => 'Asia/Jakarta',
                'email_verified_at' => $now,
                'password_changed_at' => $now->copy()->subDays(12),
            ]
        );

        $rekan1 = User::firstOrCreate(
            ['email' => 'mahasiswa02@demo.academate.my.id'],
            [
                'name' => 'Mahasiswa 02',
                'nim' => '50424002',
                'study_program' => 'Informatika',
                'password' => $password,
                'timezone' => 'Asia/Jakarta',
                'email_verified_at' => $now,
                'password_changed_at' => $now->copy()->subDays(8),
            ]
        );

        $rekan2 = User::firstOrCreate(
            ['email' => 'mahasiswa03@demo.academate.my.id'],
            [
                'name' => 'Mahasiswa 03',
                'nim' => '50424003',
                'study_program' => 'Sistem Informasi',
                'password' => $password,
                'timezone' => 'Asia/Jakarta',
                'email_verified_at' => $now,
            ]
        );

        return compact('dosen', 'utama', 'rekan1', 'rekan2');
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     */
    private function seedAuthLogsAndTelegramTokens(array $accounts): void
    {
        if (AuthLog::count() === 0) {
            AuthLog::insert([
                [
                    'user_id' => $accounts['dosen']->id,
                    'email' => $accounts['dosen']->email,
                    'event' => 'login',
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Academate Demo Seeder',
                    'created_at' => now()->subDays(2),
                ],
                [
                    'user_id' => $accounts['utama']->id,
                    'email' => $accounts['utama']->email,
                    'event' => 'login',
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Academate Demo Seeder',
                    'created_at' => now()->subHours(5),
                ],
                [
                    'user_id' => null,
                    'email' => $accounts['rekan1']->email,
                    'event' => 'failed_login',
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Academate Demo Seeder',
                    'created_at' => now()->subHours(4),
                ],
                [
                    'user_id' => $accounts['rekan2']->id,
                    'email' => $accounts['rekan2']->email,
                    'event' => 'logout',
                    'ip_address' => '127.0.0.1',
                    'user_agent' => 'Academate Demo Seeder',
                    'created_at' => now()->subHours(2),
                ],
            ]);
        }

        if (TelegramLinkToken::count() === 0) {
            TelegramLinkToken::create([
                'user_id' => $accounts['utama']->id,
                'token' => Str::random(40),
                'expires_at' => now()->addMinutes(15),
                'used_at' => null,
                'created_at' => now(),
            ]);
        }
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @return array{sbd: Classroom, rpl: Classroom, prakOffline: Classroom, prakOnline: Classroom, arsip: Classroom}
     */
    private function seedClassrooms(array $accounts, RecurringScheduleService $recurringService): array
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $startDayAnchor = $nowWib->copy()->subWeeks(4);
        $nextDayAnchor = $nowWib->copy()->addDay();
        $thirdDayAnchor = $nowWib->copy()->addDays(2);
        $fourthDayAnchor = $nowWib->copy()->addDays(3);

        // 1. Kuliah Teori (Owner: Dosen, Anggota: Mahasiswa 01, 02, 03)
        $sbd = Classroom::firstOrCreate(
            ['class_code' => 'SBD-01'],
            [
                'name' => 'Sistem Basis Data (Kelas A)',
                'class_type' => 'kuliah',
                'lecturer_name' => 'Dosen Pengampu Basis Data',
                'default_location' => 'Ruang E422',
                'virtual_class_url' => 'https://vclass.demo.academate.my.id/course/sbd-01',
                'semester' => 'Ganjil 2026/2027',
                'schedule_summary' => $recurringService->formatScheduleSummary($startDayAnchor->dayOfWeekIso, '07:30', '09:30', '1/2'),
                'schedule_day_of_week' => $startDayAnchor->dayOfWeekIso,
                'schedule_start_clock' => '07:30',
                'schedule_end_clock' => '09:30',
                'schedule_time_slot' => '1/2',
                'semester_start_date' => $startDayAnchor->toDateString(),
                'total_meetings' => 14,
                'initial_mode' => 'offline',
                'initial_mode_weeks' => 5,
                'slot_config_start' => '07:30',
                'slot_config_minutes' => 60,
                'description' => 'Perancangan ERD, normalisasi 1NF–BCNF, SQL lanjutan, view, trigger, dan optimasi query.',
                'owner_id' => $accounts['dosen']->id,
                'is_archived' => false,
            ]
        );

        // 2. Kuliah Teori (Owner: Mahasiswa 01 sebagai Ketua Kelas, Anggota: Dosen, Mahasiswa 02, 03)
        $rpl = Classroom::firstOrCreate(
            ['class_code' => 'RPL-01'],
            [
                'name' => 'Rekayasa Perangkat Lunak (Kelas A)',
                'class_type' => 'kuliah',
                'lecturer_name' => 'Dosen Pengampu RPL',
                'default_location' => 'Ruang G214',
                'virtual_class_url' => 'https://vclass.demo.academate.my.id/course/rpl-01',
                'semester' => 'Ganjil 2026/2027',
                'schedule_summary' => $recurringService->formatScheduleSummary($nextDayAnchor->dayOfWeekIso, '09:30', '12:00', '3/4/5'),
                'schedule_day_of_week' => $nextDayAnchor->dayOfWeekIso,
                'schedule_start_clock' => '09:30',
                'schedule_end_clock' => '12:00',
                'schedule_time_slot' => '3/4/5',
                'semester_start_date' => $nextDayAnchor->copy()->subWeeks(3)->toDateString(),
                'total_meetings' => 14,
                'initial_mode' => 'offline',
                'initial_mode_weeks' => 5,
                'slot_config_start' => '07:30',
                'slot_config_minutes' => 50,
                'description' => 'Analisis kebutuhan sistem, pemodelan UML, arsitektur aplikasi, dan pengujian otomatis.',
                'owner_id' => $accounts['utama']->id,
                'is_archived' => false,
            ]
        );

        // 3. Praktikum Offline (Owner: Mahasiswa 01, Tanpa Dosen Pengampu & Hanya Ruangan)
        $prakOffline = Classroom::firstOrCreate(
            ['class_code' => 'PW-LAB1'],
            [
                'name' => 'Praktikum Pemrograman Web',
                'class_type' => 'praktikum',
                'lecturer_name' => null,
                'default_location' => 'Lab Komputer D301',
                'virtual_class_url' => null,
                'semester' => 'Ganjil 2026/2027',
                'schedule_summary' => $recurringService->formatScheduleSummary($thirdDayAnchor->dayOfWeekIso, '13:30', '15:10', '7/8'),
                'schedule_day_of_week' => $thirdDayAnchor->dayOfWeekIso,
                'schedule_start_clock' => '13:30',
                'schedule_end_clock' => '15:10',
                'schedule_time_slot' => '7/8',
                'semester_start_date' => $thirdDayAnchor->copy()->subWeeks(2)->toDateString(),
                'total_meetings' => 10,
                'initial_mode' => 'offline',
                'initial_mode_weeks' => null,
                'slot_config_start' => '07:30',
                'slot_config_minutes' => 50,
                'description' => 'Praktikum pengembangan aplikasi web full-stack berbasis REST API dan SPA.',
                'owner_id' => $accounts['utama']->id,
                'is_archived' => false,
            ]
        );

        // 4. Praktikum Online (Owner: Dosen, Tanpa Dosen Pengampu & Hanya Link Virtual)
        $prakOnline = Classroom::firstOrCreate(
            ['class_code' => 'KA-LAB2'],
            [
                'name' => 'Praktikum Komputasi Awan',
                'class_type' => 'praktikum',
                'lecturer_name' => null,
                'default_location' => null,
                'virtual_class_url' => 'https://meet.demo.academate.my.id/cloud-lab',
                'semester' => 'Ganjil 2026/2027',
                'schedule_summary' => $recurringService->formatScheduleSummary($fourthDayAnchor->dayOfWeekIso, '15:30', '17:30', '9/10'),
                'schedule_day_of_week' => $fourthDayAnchor->dayOfWeekIso,
                'schedule_start_clock' => '15:30',
                'schedule_end_clock' => '17:30',
                'schedule_time_slot' => '9/10',
                'semester_start_date' => $fourthDayAnchor->copy()->subWeek()->toDateString(),
                'total_meetings' => 8,
                'initial_mode' => 'online',
                'initial_mode_weeks' => null,
                'slot_config_start' => '07:30',
                'slot_config_minutes' => 60,
                'description' => 'Praktikum containerization Docker, reverse proxy, dan CI/CD deployment.',
                'owner_id' => $accounts['dosen']->id,
                'is_archived' => false,
            ]
        );

        // 5. Kelas Diarsipkan (untuk menguji tab filter Arsip)
        $arsip = Classroom::firstOrCreate(
            ['class_code' => 'ALPRO-00'],
            [
                'name' => 'Algoritma & Pemrograman (Arsip)',
                'class_type' => 'kuliah',
                'lecturer_name' => 'Dosen Pengampu Algoritma',
                'default_location' => 'Ruang B201',
                'virtual_class_url' => null,
                'semester' => 'Genap 2025/2026',
                'schedule_summary' => 'Jumat, 08:00 – 10:00 WIB',
                'description' => 'Arsip mata kuliah semester sebelumnya untuk referensi materi.',
                'owner_id' => $accounts['dosen']->id,
                'is_archived' => true,
            ]
        );

        // Daftarkan keanggotaan ke seluruh kelas
        $allAccounts = array_values($accounts);
        foreach ([$sbd, $rpl, $prakOffline, $prakOnline, $arsip] as $classroom) {
            foreach ($allAccounts as $member) {
                $isOwner = $member->id === $classroom->owner_id;
                ClassMember::firstOrCreate(
                    ['class_id' => $classroom->id, 'user_id' => $member->id],
                    [
                        'role' => $isOwner ? 'owner' : 'member',
                        'is_archived' => $classroom->is_archived,
                        'joined_at' => now()->subDays(20),
                    ]
                );
            }
        }

        // Generate jadwal rutin mingguan untuk 4 kelas aktif bila belum ada
        $activeMeta = [
            [$sbd, $accounts['dosen'], 60],
            [$rpl, $accounts['utama'], 60],
            [$prakOffline, $accounts['utama'], 60],
            [$prakOnline, $accounts['dosen'], 30],
        ];

        foreach ($activeMeta as [$classroom, $actor, $remindMins]) {
            if ($classroom->schedules()->count() === 0) {
                $recurringService->generateForClassroom($classroom, $actor, false, $remindMins);
            }
        }

        // Tandai beberapa pertemuan mendatang di SBD menjadi Online agar variasi mode Offline/Online/TBD terlihat jelas
        $sbd->schedules()
            ->where('is_recurring', true)
            ->where('meeting_number', 6)
            ->update([
                'delivery_mode' => 'online',
                'location' => 'https://meet.demo.academate.my.id/sbd-pertemuan-6',
                'description' => 'Perkuliahan sinkronus membahas query analitik & indexing.',
                'remind_before_minutes' => 30,
            ]);

        return compact('sbd', 'rpl', 'prakOffline', 'prakOnline', 'arsip');
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array{sbd: Classroom, rpl: Classroom, prakOffline: Classroom, prakOnline: Classroom, arsip: Classroom}  $classrooms
     */
    private function seedMaterials(array $accounts, array $classrooms): void
    {
        if ($classrooms['sbd']->materials()->count() === 0) {
            $pdfPath = 'materials/demo/modul-normalisasi-basis-data.pdf';
            $pdfBytes = $this->createSamplePdf('Modul Normalisasi 1NF - BCNF (Demo)');
            Storage::disk('public')->put($pdfPath, $pdfBytes);

            ClassMaterial::create([
                'class_id' => $classrooms['sbd']->id,
                'uploaded_by' => $accounts['dosen']->id,
                'title' => 'Modul Normalisasi 1NF, 2NF, 3NF & BCNF',
                'topic' => 'Pertemuan 5 — Normalisasi',
                'description' => 'Handout PDF ringkasan dekomposisi relasional dan ketergantungan fungsional.',
                'material_type' => 'pdf',
                'file_format' => 'PDF',
                'file_name' => 'modul-normalisasi-basis-data.pdf',
                'file_path' => $pdfPath,
                'file_size_bytes' => strlen($pdfBytes),
            ]);

            ClassMaterial::create([
                'class_id' => $classrooms['sbd']->id,
                'uploaded_by' => $accounts['utama']->id,
                'title' => 'Rekaman Kuliah & Dataset Latihan SQL',
                'topic' => 'Pertemuan 6 — Query Lanjutan',
                'description' => 'Tautan folder materi dan skrip SQL latihan mandiri.',
                'material_type' => 'link',
                'file_format' => 'LINK',
                'external_url' => 'https://vclass.demo.academate.my.id/resources/sbd-dataset',
            ]);
        }

        if ($classrooms['rpl']->materials()->count() === 0) {
            ClassMaterial::create([
                'class_id' => $classrooms['rpl']->id,
                'uploaded_by' => $accounts['utama']->id,
                'title' => 'Template Dokumen SRS & Diagram UML',
                'topic' => 'Minggu 4 — Analisis Kebutuhan',
                'description' => 'Panduan penyusunan Software Requirements Specification standar proyek.',
                'material_type' => 'link',
                'file_format' => 'LINK',
                'external_url' => 'https://vclass.demo.academate.my.id/resources/rpl-srs-template',
            ]);
        }

        if ($classrooms['prakOffline']->materials()->count() === 0) {
            ClassMaterial::create([
                'class_id' => $classrooms['prakOffline']->id,
                'uploaded_by' => $accounts['utama']->id,
                'title' => 'Panduan Praktikum REST API & Autentikasi Token',
                'topic' => 'Modul 3',
                'description' => 'Repositori starter praktikum beserta koleksi endpoint uji.',
                'material_type' => 'link',
                'file_format' => 'LINK',
                'external_url' => 'https://vclass.demo.academate.my.id/resources/web-lab-modul3',
            ]);
        }
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array{sbd: Classroom, rpl: Classroom, prakOffline: Classroom, prakOnline: Classroom, arsip: Classroom}  $classrooms
     */
    private function seedSupplementalSchedules(array $accounts, array $classrooms): void
    {
        if (Schedule::where('is_recurring', false)->exists()) {
            return;
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        $memberIds = collect($accounts)->pluck('id');

        // Kuliah Pengganti (dengan attachment link)
        $penggantiStart = $nowWib->copy()->addDays(2)->setTime(19, 0)->utc();
        $pengganti = Schedule::create([
            'class_id' => $classrooms['sbd']->id,
            'created_by' => $accounts['dosen']->id,
            'title' => 'Kuliah Pengganti: Review Studi Kasus SQL',
            'category' => 'pengganti',
            'delivery_mode' => 'online',
            'location' => 'https://meet.demo.academate.my.id/sbd-pengganti',
            'description' => 'Sesi tambahan membahas persiapan kuis dan review studi kasus.',
            'start_time' => $penggantiStart,
            'end_time' => $penggantiStart->copy()->addMinutes(100),
            'time_slot_label' => null,
            'is_recurring' => false,
            'remind_before_minutes' => 30,
        ]);
        $pengganti->attachments()->create([
            'uploaded_by' => $accounts['dosen']->id,
            'title' => 'Slide Pembahasan Studi Kasus',
            'attachment_type' => 'link',
            'file_format' => 'LINK',
            'external_url' => 'https://vclass.demo.academate.my.id/resources/sbd-review',
            'created_at' => now(),
        ]);

        // Jadwal Ujian
        $ujianStart = $nowWib->copy()->addDays(10)->setTime(8, 30)->utc();
        $ujian = Schedule::create([
            'class_id' => $classrooms['rpl']->id,
            'created_by' => $accounts['utama']->id,
            'title' => 'Ujian Tengah Semester (UTS)',
            'category' => 'ujian',
            'delivery_mode' => 'offline',
            'location' => 'Ruang Ujian G214',
            'description' => 'Evaluasi materi analisis kebutuhan, use case, dan arsitektur.',
            'start_time' => $ujianStart,
            'end_time' => $ujianStart->copy()->addMinutes(120),
            'is_recurring' => false,
            'remind_before_minutes' => 120,
        ]);

        // Jadwal Diskusi Kelompok
        $diskusiStart = $nowWib->copy()->addDays(4)->setTime(16, 0)->utc();
        $diskusi = Schedule::create([
            'class_id' => $classrooms['rpl']->id,
            'created_by' => $accounts['rekan1']->id,
            'title' => 'Diskusi Progres Proyek Kelompok',
            'category' => 'diskusi',
            'delivery_mode' => 'online',
            'location' => 'https://meet.demo.academate.my.id/rpl-diskusi',
            'description' => 'Sinkronisasi pembagian modul dan review backlog Kanban.',
            'start_time' => $diskusiStart,
            'end_time' => $diskusiStart->copy()->addMinutes(60),
            'is_recurring' => false,
            'remind_before_minutes' => 15,
        ]);

        // Jadwal Kategori Lainnya
        $lainnyaStart = $nowWib->copy()->addDays(6)->setTime(10, 0)->utc();
        $lainnya = Schedule::create([
            'class_id' => $classrooms['prakOnline']->id,
            'created_by' => $accounts['dosen']->id,
            'title' => 'Klinik Troubleshooting Deployment',
            'category' => 'lainnya',
            'delivery_mode' => 'tbd',
            'location' => null,
            'description' => 'Sesi tanya jawab opsional sebelum pengumpulan proyek akhir praktikum.',
            'start_time' => $lainnyaStart,
            'end_time' => $lainnyaStart->copy()->addMinutes(90),
            'is_recurring' => false,
            'remind_before_minutes' => 30,
        ]);

        $reminders = [];
        foreach ([$pengganti, $ujian, $diskusi, $lainnya] as $sched) {
            $remindAt = $sched->start_time->copy()->subMinutes($sched->remind_before_minutes);
            if ($remindAt->isFuture()) {
                foreach ($memberIds as $userId) {
                    $reminders[] = [
                        'user_id' => $userId,
                        'remindable_type' => 'Schedule',
                        'remindable_id' => $sched->id,
                        'reminder_label' => Schedule::formatReminderLabel($sched->remind_before_minutes),
                        'remind_at' => $remindAt,
                        'is_sent' => false,
                        'attempts' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        if ($reminders !== []) {
            Reminder::insert($reminders);
        }
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array{sbd: Classroom, rpl: Classroom, prakOffline: Classroom, prakOnline: Classroom, arsip: Classroom}  $classrooms
     */
    private function seedTasksAndCompletions(array $accounts, array $classrooms): void
    {
        if (Task::count() > 0) {
            return;
        }

        $nowWib = Carbon::now('Asia/Jakarta');

        // Tugas 1: Tenggat dekat (besok malam) + file PDF soal & link pengumpulan
        $task1 = Task::create([
            'class_id' => $classrooms['sbd']->id,
            'created_by' => $accounts['dosen']->id,
            'title' => 'Perancangan ERD & Normalisasi Sistem Akademik',
            'description' => 'Kumpulkan diagram ERD beserta tabel hasil normalisasi hingga 3NF dalam format PDF.',
            'due_date' => $nowWib->copy()->addDay()->setTime(23, 59)->utc(),
            'remind_h24' => true,
            'remind_h3' => true,
        ]);

        $soalPdfPath = 'attachments/tasks/' . $task1->id . '/soal-erd-basis-data.pdf';
        $soalBytes = $this->createSamplePdf('Lembar Soal Tugas ERD & Normalisasi');
        Storage::disk('public')->put($soalPdfPath, $soalBytes);

        $task1->attachments()->createMany([
            [
                'uploaded_by' => $accounts['dosen']->id,
                'title' => 'soal-erd-basis-data.pdf',
                'attachment_type' => 'file',
                'file_format' => 'PDF',
                'file_name' => 'soal-erd-basis-data.pdf',
                'file_path' => $soalPdfPath,
                'file_size_bytes' => strlen($soalBytes),
                'created_at' => now(),
            ],
            [
                'uploaded_by' => $accounts['dosen']->id,
                'title' => 'Tautan Pengumpulan Virtual Class',
                'attachment_type' => 'link',
                'file_format' => 'LINK',
                'external_url' => 'https://vclass.demo.academate.my.id/mod/assign/sbd-erd',
                'created_at' => now(),
            ],
        ]);

        // Tugas 2: Tenggat 3 hari lagi
        $task2 = Task::create([
            'class_id' => $classrooms['rpl']->id,
            'created_by' => $accounts['utama']->id,
            'title' => 'Dokumen SRS Bab 1–3 & Use Case Diagram',
            'description' => 'Lengkapi spesifikasi kebutuhan fungsional, non-fungsional, dan skenario use case utama.',
            'due_date' => $nowWib->copy()->addDays(3)->setTime(23, 59)->utc(),
            'remind_h24' => true,
            'remind_h3' => true,
        ]);

        // Tugas 3: Praktikum Offline tenggat 5 hari lagi
        $task3 = Task::create([
            'class_id' => $classrooms['prakOffline']->id,
            'created_by' => $accounts['utama']->id,
            'title' => 'Laporan Praktikum Modul 3: CRUD & Validasi API',
            'description' => 'Sertakan tangkapan layar hasil pengujian endpoint beserta dokumentasi singkat.',
            'due_date' => $nowWib->copy()->addDays(5)->setTime(21, 0)->utc(),
            'remind_h24' => true,
            'remind_h3' => false,
        ]);

        // Tugas 4: Praktikum Online tenggat sudah lewat (menguji status overdue/riwayat)
        $task4 = Task::create([
            'class_id' => $classrooms['prakOnline']->id,
            'created_by' => $accounts['dosen']->id,
            'title' => 'Setup Container Docker & Reverse Proxy Awal',
            'description' => 'Konfigurasikan Dockerfile multi-stage dan pastikan service dapat diakses lokal.',
            'due_date' => $nowWib->copy()->subDays(2)->setTime(23, 59)->utc(),
            'remind_h24' => false,
            'remind_h3' => false,
        ]);

        // Status pengerjaan personal per mahasiswa (variasi todo, in_progress, done)
        $completions = [
            ['task_id' => $task1->id, 'user_id' => $accounts['utama']->id, 'status' => 'in_progress', 'personal_note' => 'Tinggal merapikan relasi many-to-many dan eksport PDF.'],
            ['task_id' => $task1->id, 'user_id' => $accounts['rekan1']->id, 'status' => 'done', 'personal_note' => 'Sudah unggah ke virtual class sebelum batas waktu.'],
            ['task_id' => $task1->id, 'user_id' => $accounts['rekan2']->id, 'status' => 'todo', 'personal_note' => null],

            ['task_id' => $task2->id, 'user_id' => $accounts['utama']->id, 'status' => 'done', 'personal_note' => 'Bab 1 sampai 3 selesai direview bersama kelompok.'],
            ['task_id' => $task2->id, 'user_id' => $accounts['rekan1']->id, 'status' => 'in_progress', 'personal_note' => 'Melengkapi deskripsi aktor dan skenario alternatif.'],

            ['task_id' => $task3->id, 'user_id' => $accounts['rekan2']->id, 'status' => 'in_progress', 'personal_note' => 'Menunggu hasil tes endpoint PUT dan DELETE.'],

            ['task_id' => $task4->id, 'user_id' => $accounts['utama']->id, 'status' => 'done', 'personal_note' => 'Selesai dan terverifikasi lewat compose up.'],
            ['task_id' => $task4->id, 'user_id' => $accounts['rekan1']->id, 'status' => 'done', 'personal_note' => 'Sudah selesai.'],
        ];

        foreach ($completions as $row) {
            DB::table('task_completions')->updateOrInsert(
                ['task_id' => $row['task_id'], 'user_id' => $row['user_id']],
                [
                    'status' => $row['status'],
                    'personal_note' => $row['personal_note'],
                    'started_at' => $row['status'] !== 'todo' ? now()->subHours(6) : null,
                    'completed_at' => $row['status'] === 'done' ? now()->subHours(1) : null,
                    'updated_at' => now(),
                ]
            );
        }

        // Buat reminder masa depan untuk tugas aktif bagi setiap mahasiswa
        $reminderRows = [];
        $studentIds = [$accounts['utama']->id, $accounts['rekan1']->id, $accounts['rekan2']->id];
        foreach ([$task1, $task2, $task3] as $task) {
            $offsets = array_filter([
                $task->remind_h24 ? ['label' => 'H-24j', 'hours' => 24] : null,
                $task->remind_h3 ? ['label' => 'H-3j', 'hours' => 3] : null,
            ]);
            foreach ($offsets as $offset) {
                $remindAt = $task->due_date->copy()->subHours($offset['hours']);
                if ($remindAt->isFuture()) {
                    foreach ($studentIds as $uid) {
                        // Jangan buat pengingat kalau mahasiswa sudah menandai selesai
                        $isDone = DB::table('task_completions')
                            ->where('task_id', $task->id)
                            ->where('user_id', $uid)
                            ->where('status', 'done')
                            ->exists();
                        if ($isDone) {
                            continue;
                        }
                        $reminderRows[] = [
                            'user_id' => $uid,
                            'remindable_type' => 'Task',
                            'remindable_id' => $task->id,
                            'reminder_label' => $offset['label'],
                            'remind_at' => $remindAt,
                            'is_sent' => false,
                            'attempts' => 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
            }
        }

        if ($reminderRows !== []) {
            Reminder::insert($reminderRows);
        }
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array{sbd: Classroom, rpl: Classroom, prakOffline: Classroom, prakOnline: Classroom, arsip: Classroom}  $classrooms
     */
    private function seedWorkspacesAndKanban(array $accounts, array $classrooms): void
    {
        // Workspace 1: Privat (Leader: Mahasiswa 01, Anggota: Mahasiswa 02 & Mahasiswa 03)
        $ws1 = Workspace::firstOrCreate(
            ['class_id' => $classrooms['sbd']->id, 'name' => 'Kelompok A — Proyek Basis Data'],
            [
                'created_by' => $accounts['utama']->id,
                'description' => 'Perancangan skema relasional, view pelaporan, trigger, dan optimasi indeks.',
                'due_date' => now('Asia/Jakarta')->addDays(12)->setTime(23, 59)->utc(),
                'is_private' => true,
            ]
        );

        WorkspaceMember::firstOrCreate(['workspace_id' => $ws1->id, 'user_id' => $accounts['utama']->id], ['role' => 'leader', 'joined_at' => now()]);
        WorkspaceMember::firstOrCreate(['workspace_id' => $ws1->id, 'user_id' => $accounts['rekan1']->id], ['role' => 'member', 'joined_at' => now()]);
        WorkspaceMember::firstOrCreate(['workspace_id' => $ws1->id, 'user_id' => $accounts['rekan2']->id], ['role' => 'member', 'joined_at' => now()]);

        if ($ws1->tasks()->count() === 0) {
            WorkspaceTask::create([
                'workspace_id' => $ws1->id,
                'assignee_id' => $accounts['utama']->id,
                'created_by' => $accounts['utama']->id,
                'title' => 'Desain Skema Tabel & Foreign Key',
                'description' => 'Menyusun DDL lengkap beserta constraint integritas referensial.',
                'due_date' => now()->addDays(3),
                'weight' => 5,
                'status' => 'Done',
                'completed_at' => now()->subDay(),
            ]);

            WorkspaceTask::create([
                'workspace_id' => $ws1->id,
                'assignee_id' => $accounts['rekan1']->id,
                'created_by' => $accounts['utama']->id,
                'title' => 'Implementasi View & Stored Procedure',
                'description' => 'Membuat query agregasi kontribusi dan ringkasan progres kelas.',
                'due_date' => now()->addDays(5),
                'weight' => 4,
                'status' => 'Done',
                'completed_at' => now()->subHours(6),
            ]);

            $wtInProgress = WorkspaceTask::create([
                'workspace_id' => $ws1->id,
                'assignee_id' => $accounts['rekan2']->id,
                'created_by' => $accounts['utama']->id,
                'title' => 'Pengujian Trigger & Uji Performa Query',
                'description' => 'Menguji EXPLAIN ANALYZE pada seluruh query pencarian utama.',
                'due_date' => now()->addDays(7),
                'weight' => 4,
                'status' => 'In Progress',
            ]);
            $wtInProgress->attachments()->create([
                'uploaded_by' => $accounts['rekan2']->id,
                'title' => 'Catatan Benchmark Query',
                'attachment_type' => 'link',
                'file_format' => 'LINK',
                'external_url' => 'https://vclass.demo.academate.my.id/resources/sbd-benchmark',
                'created_at' => now(),
            ]);

            WorkspaceTask::create([
                'workspace_id' => $ws1->id,
                'assignee_id' => $accounts['utama']->id,
                'created_by' => $accounts['utama']->id,
                'title' => 'Finalisasi Laporan & Slide Presentasi',
                'description' => 'Menggabungkan dokumentasi ERD, DDL, dan hasil uji ke dalam laporan akhir.',
                'due_date' => now()->addDays(10),
                'weight' => 3,
                'status' => 'To Do',
            ]);
        }

        // Workspace 2: Terbuka di Kelas (Leader: Mahasiswa 02, Anggota: Mahasiswa 01 & Mahasiswa 03)
        $ws2 = Workspace::firstOrCreate(
            ['class_id' => $classrooms['rpl']->id, 'name' => 'Tim B — Aplikasi Manajemen Akademik'],
            [
                'created_by' => $accounts['rekan1']->id,
                'description' => 'Kolaborasi pengembangan modul antarmuka pengguna dan pengujian integrasi.',
                'due_date' => now('Asia/Jakarta')->addDays(16)->setTime(23, 59)->utc(),
                'is_private' => false,
            ]
        );

        WorkspaceMember::firstOrCreate(['workspace_id' => $ws2->id, 'user_id' => $accounts['rekan1']->id], ['role' => 'leader', 'joined_at' => now()]);
        WorkspaceMember::firstOrCreate(['workspace_id' => $ws2->id, 'user_id' => $accounts['utama']->id], ['role' => 'member', 'joined_at' => now()]);
        WorkspaceMember::firstOrCreate(['workspace_id' => $ws2->id, 'user_id' => $accounts['rekan2']->id], ['role' => 'member', 'joined_at' => now()]);

        if ($ws2->tasks()->count() === 0) {
            WorkspaceTask::create([
                'workspace_id' => $ws2->id,
                'assignee_id' => $accounts['rekan1']->id,
                'created_by' => $accounts['rekan1']->id,
                'title' => 'Penyusunan User Flow & Wireframe',
                'description' => 'Alur onboarding, ruang kelas, kalender, dan papan kelompok.',
                'due_date' => now()->addDays(4),
                'weight' => 4,
                'status' => 'Done',
                'completed_at' => now()->subHours(10),
            ]);

            WorkspaceTask::create([
                'workspace_id' => $ws2->id,
                'assignee_id' => $accounts['utama']->id,
                'created_by' => $accounts['rekan1']->id,
                'title' => 'Integrasi API Autentikasi & Profil',
                'description' => 'Penanganan token Sanctum dan pembaruan kata sandi pengguna.',
                'due_date' => now()->addDays(8),
                'weight' => 5,
                'status' => 'In Progress',
            ]);

            WorkspaceTask::create([
                'workspace_id' => $ws2->id,
                'assignee_id' => $accounts['rekan2']->id,
                'created_by' => $accounts['rekan1']->id,
                'title' => 'Pembuatan Skenario Uji End-to-End',
                'description' => 'Verifikasi seluruh skenario pengguna pada environment staging.',
                'due_date' => now()->addDays(13),
                'weight' => 3,
                'status' => 'To Do',
            ]);
        }
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array{sbd: Classroom, rpl: Classroom, prakOffline: Classroom, prakOnline: Classroom, arsip: Classroom}  $classrooms
     */
    private function seedNotesAndChecklists(array $accounts, array $classrooms): void
    {
        if (Note::count() > 0) {
            return;
        }

        // Catatan Bersama Kelas (dibuat Mahasiswa 01, terlihat seluruh anggota kelas)
        $sharedNote = Note::create([
            'user_id' => $accounts['utama']->id,
            'class_id' => $classrooms['sbd']->id,
            'category_label' => 'Pertemuan 5',
            'title' => 'Rangkuman Normalisasi 1NF, 2NF, 3NF & BCNF',
            'content' => "# Ringkasan Normalisasi\n\n- **1NF**: Setiap kolom bernilai atomik tanpa atribut berulang.\n- **2NF**: Tidak ada ketergantungan parsial pada sebagian primary key komposit.\n- **3NF**: Tidak ada ketergantungan transitif antar kolom non-kunci.\n- **BCNF**: Setiap determinan adalah candidate key.",
            'is_shared' => true,
        ]);
        $sharedNote->checklists()->createMany([
            ['content' => 'Review contoh dekomposisi tabel KRS', 'is_checked' => true, 'sort_order' => 0],
            ['content' => 'Verifikasi dependensi transitif sebelum kuis', 'is_checked' => false, 'sort_order' => 1],
        ]);
        $sharedNote->attachments()->create([
            'uploaded_by' => $accounts['utama']->id,
            'title' => 'Referensi Latihan Normalisasi',
            'attachment_type' => 'link',
            'file_format' => 'LINK',
            'external_url' => 'https://vclass.demo.academate.my.id/resources/normalisasi-cheat-sheet',
            'created_at' => now(),
        ]);

        // Catatan Bersama dari Dosen
        Note::create([
            'user_id' => $accounts['dosen']->id,
            'class_id' => $classrooms['sbd']->id,
            'category_label' => 'Pengumuman',
            'title' => 'Kisi-Kisi Evaluasi Tengah Semester',
            'content' => "Fokus evaluasi mencakup pemodelan ERD, normalisasi hingga BCNF, join multi-tabel, serta penggunaan view dan trigger.",
            'is_shared' => true,
        ]);

        // Catatan Pribadi Mahasiswa 01
        $personalNote = Note::create([
            'user_id' => $accounts['utama']->id,
            'class_id' => $classrooms['rpl']->id,
            'category_label' => 'Pribadi',
            'title' => 'Catatan Persiapan Presentasi Proyek',
            'content' => "Pastikan demo alur pembuatan kelas kuliah vs praktikum, pemisahan modal tugas/jadwal, dan papan Kanban kelompok berjalan mulus.",
            'is_shared' => false,
        ]);
        $personalNote->checklists()->createMany([
            ['content' => 'Uji login keempat akun demo', 'is_checked' => true, 'sort_order' => 0],
            ['content' => 'Cek koneksi webhook bot Telegram', 'is_checked' => false, 'sort_order' => 1],
        ]);

        // Catatan Pribadi Mahasiswa 02 (tanpa kelas terikat)
        Note::create([
            'user_id' => $accounts['rekan1']->id,
            'class_id' => null,
            'category_label' => 'Umum',
            'title' => 'Daftar Bacaan Minggu Ini',
            'content' => "1. Dokumentasi arsitektur REST API\n2. Pola deployment container Docker multi-stage",
            'is_shared' => false,
        ]);
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     */
    private function seedNotifications(array $accounts): void
    {
        if (Notification::count() > 0) {
            return;
        }

        $now = now();
        Notification::insert([
            [
                'user_id' => $accounts['utama']->id,
                'category' => 'tenggat',
                'title' => 'Pengingat Tenggat: Perancangan ERD & Normalisasi',
                'message' => 'Sistem Basis Data (Kelas A) • Tenggat besok pukul 23:59 WIB',
                'notifiable_type' => 'Task',
                'notifiable_id' => 1,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now->copy()->subMinutes(15),
            ],
            [
                'user_id' => $accounts['utama']->id,
                'category' => 'kelompok',
                'title' => 'Mahasiswa 02 menyelesaikan tugas di Kelompok A',
                'message' => 'Implementasi View & Stored Procedure dipindahkan ke Selesai',
                'notifiable_type' => 'WorkspaceTask',
                'notifiable_id' => 2,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now->copy()->subMinutes(40),
            ],
            [
                'user_id' => $accounts['utama']->id,
                'category' => 'kelas',
                'title' => 'Kuliah Pengganti Dijadwalkan',
                'message' => 'Sistem Basis Data (Kelas A) • Kuliah Pengganti: Review Studi Kasus SQL',
                'notifiable_type' => 'Schedule',
                'notifiable_id' => 1,
                'is_read' => true,
                'read_at' => $now->copy()->subHour(),
                'created_at' => $now->copy()->subHours(3),
            ],
            [
                'user_id' => $accounts['utama']->id,
                'category' => 'sistem',
                'title' => 'Selamat Datang di Academate',
                'message' => 'Hubungkan akun Telegram di halaman Pengaturan untuk menerima pengingat otomatis.',
                'notifiable_type' => null,
                'notifiable_id' => null,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now->copy()->subHours(6),
            ],
            [
                'user_id' => $accounts['dosen']->id,
                'category' => 'sistem',
                'title' => 'Kelas Siap Digunakan',
                'message' => 'Seluruh ruang kelas demo beserta jadwal rutin semester telah dibuat.',
                'notifiable_type' => null,
                'notifiable_id' => null,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now->copy()->subMinutes(30),
            ],
            [
                'user_id' => $accounts['rekan1']->id,
                'category' => 'tenggat',
                'title' => 'Pengingat Tenggat: Dokumen SRS Bab 1–3',
                'message' => 'Rekayasa Perangkat Lunak (Kelas A) • Tenggat 3 hari lagi',
                'notifiable_type' => 'Task',
                'notifiable_id' => 2,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now->copy()->subMinutes(25),
            ],
            [
                'user_id' => $accounts['rekan2']->id,
                'category' => 'kelompok',
                'title' => 'Tugas Baru Ditetapkan ke Anda',
                'message' => 'Pengujian Trigger & Uji Performa Query di Kelompok A — Proyek Basis Data',
                'notifiable_type' => 'WorkspaceTask',
                'notifiable_id' => 3,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now->copy()->subMinutes(20),
            ],
        ]);
    }

    private function createSamplePdf(string $title): string
    {
        $safeTitle = preg_replace('/[^A-Za-z0-9 \-_.,:()]/', '', $title) ?: 'Academate Demo PDF';
        $stream = "BT /F1 14 Tf 72 720 Td ({$safeTitle}) Tj ET";

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>",
            4 => "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        foreach ($offsets as $num => $offset) {
            if ($num === 0) {
                continue;
            }
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}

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
use ZipArchive;

class DatabaseSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'password';

    /**
     * Seed the application's database with a complete, anonymous 4-account dataset
     * covering every Academate schema and flow for all accounts.
     */
    public function run(): void
    {
        $recurringService = app(RecurringScheduleService::class);

        DB::transaction(function () use ($recurringService): void {
            $accounts = $this->seedUsers();
            $this->seedAuthLogsAndTelegramTokens($accounts);

            $classrooms = $this->seedClassrooms($accounts, $recurringService);
            $this->seedMaterials($accounts, $classrooms);
            $schedules = $this->seedSupplementalSchedules($accounts, $classrooms);
            $tasks = $this->seedTasksAndCompletions($accounts, $classrooms);
            $workspaceTasks = $this->seedWorkspacesAndKanban($accounts, $classrooms);
            $this->seedNotesAndChecklists($accounts, $classrooms);
            $this->seedNotifications($accounts, $tasks, $schedules, $workspaceTasks);
        });
    }

    /**
     * @return array{dosen: User, utama: User, rekan1: User, rekan2: User}
     */
    private function seedUsers(): array
    {
        $password = Hash::make(self::DEMO_PASSWORD);
        $now = now();

        $specs = [
            'dosen' => [
                'email' => 'dosen@demo.academate.my.id',
                'name' => 'Dosen Pengampu',
                'nim' => '19850101001',
                'study_program' => 'Informatika',
                'password_changed_at' => $now->copy()->subDays(21),
            ],
            'utama' => [
                'email' => 'mahasiswa01@demo.academate.my.id',
                'name' => 'Mahasiswa 01',
                'nim' => '50424001',
                'study_program' => 'Informatika',
                'password_changed_at' => $now->copy()->subDays(12),
            ],
            'rekan1' => [
                'email' => 'mahasiswa02@demo.academate.my.id',
                'name' => 'Mahasiswa 02',
                'nim' => '50424002',
                'study_program' => 'Informatika',
                'password_changed_at' => $now->copy()->subDays(8),
            ],
            'rekan2' => [
                'email' => 'mahasiswa03@demo.academate.my.id',
                'name' => 'Mahasiswa 03',
                'nim' => '50424003',
                'study_program' => 'Sistem Informasi',
                'password_changed_at' => $now->copy()->subDays(4),
            ],
        ];

        $accounts = [];
        foreach ($specs as $key => $spec) {
            $accounts[$key] = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'nim' => $spec['nim'],
                    'study_program' => $spec['study_program'],
                    'password' => $password,
                    'timezone' => 'Asia/Jakarta',
                    'email_verified_at' => $now,
                    'password_changed_at' => $spec['password_changed_at'],
                ]
            );
        }

        return $accounts;
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     */
    private function seedAuthLogsAndTelegramTokens(array $accounts): void
    {
        if (AuthLog::count() === 0) {
            $now = now();
            AuthLog::insert([
                ['user_id' => $accounts['dosen']->id, 'email' => $accounts['dosen']->email, 'event' => 'login', 'ip_address' => '127.0.0.1', 'user_agent' => 'Academate Demo Seeder', 'created_at' => $now->copy()->subDays(2)],
                ['user_id' => $accounts['dosen']->id, 'email' => $accounts['dosen']->email, 'event' => 'password_reset', 'ip_address' => '127.0.0.1', 'user_agent' => 'Academate Demo Seeder', 'created_at' => $now->copy()->subDays(21)],
                ['user_id' => $accounts['utama']->id, 'email' => $accounts['utama']->email, 'event' => 'login', 'ip_address' => '127.0.0.1', 'user_agent' => 'Academate Demo Seeder', 'created_at' => $now->copy()->subHours(5)],
                ['user_id' => null, 'email' => $accounts['rekan1']->email, 'event' => 'failed_login', 'ip_address' => '127.0.0.1', 'user_agent' => 'Academate Demo Seeder', 'created_at' => $now->copy()->subHours(4)],
                ['user_id' => $accounts['rekan1']->id, 'email' => $accounts['rekan1']->email, 'event' => 'login', 'ip_address' => '127.0.0.1', 'user_agent' => 'Academate Demo Seeder', 'created_at' => $now->copy()->subHours(3)],
                ['user_id' => $accounts['rekan2']->id, 'email' => $accounts['rekan2']->email, 'event' => 'login', 'ip_address' => '127.0.0.1', 'user_agent' => 'Academate Demo Seeder', 'created_at' => $now->copy()->subHours(3)],
                ['user_id' => $accounts['rekan2']->id, 'email' => $accounts['rekan2']->email, 'event' => 'logout', 'ip_address' => '127.0.0.1', 'user_agent' => 'Academate Demo Seeder', 'created_at' => $now->copy()->subHours(2)],
            ]);
        }

        if (TelegramLinkToken::count() === 0) {
            $now = now();
            TelegramLinkToken::insert([
                [
                    'user_id' => $accounts['utama']->id,
                    'token' => Str::random(40),
                    'expires_at' => $now->copy()->addMinutes(15),
                    'used_at' => null,
                    'created_at' => $now,
                ],
                [
                    'user_id' => $accounts['dosen']->id,
                    'token' => Str::random(40),
                    'expires_at' => $now->copy()->subMinutes(10),
                    'used_at' => null,
                    'created_at' => $now->copy()->subMinutes(25),
                ],
            ]);
        }
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @return array<string, Classroom>
     */
    private function seedClassrooms(array $accounts, RecurringScheduleService $recurringService): array
    {
        $nowWib = Carbon::now('Asia/Jakarta');

        $classSpecs = [
            'sbd' => [
                'class_code' => 'SBD-01',
                'name' => 'Sistem Basis Data (Kelas A)',
                'class_type' => 'kuliah',
                'lecturer_name' => 'Dosen Pengampu Basis Data',
                'default_location' => 'Ruang E422',
                'virtual_class_url' => 'https://vclass.demo.academate.my.id/course/sbd-01',
                'semester' => 'Ganjil 2026/2027',
                'anchor' => $nowWib->copy()->subWeeks(4),
                'start_clock' => '07:30',
                'end_clock' => '09:30',
                'slot' => '1/2',
                'total_meetings' => 14,
                'initial_mode' => 'offline',
                'initial_mode_weeks' => 5,
                'slot_minutes' => 60,
                'remind_minutes' => 60,
                'description' => 'Perancangan ERD, normalisasi 1NF–BCNF, SQL lanjutan, view, trigger, dan optimasi query.',
                'owner' => $accounts['dosen'],
                'is_archived' => false,
            ],
            'rpl' => [
                'class_code' => 'RPL-01',
                'name' => 'Rekayasa Perangkat Lunak (Kelas A)',
                'class_type' => 'kuliah',
                'lecturer_name' => 'Dosen Pengampu RPL',
                'default_location' => 'Ruang G214',
                'virtual_class_url' => 'https://vclass.demo.academate.my.id/course/rpl-01',
                'semester' => 'Ganjil 2026/2027',
                'anchor' => $nowWib->copy()->addDay()->subWeeks(3),
                'start_clock' => '09:30',
                'end_clock' => '12:00',
                'slot' => '3/4/5',
                'total_meetings' => 14,
                'initial_mode' => 'offline',
                'initial_mode_weeks' => 5,
                'slot_minutes' => 50,
                'remind_minutes' => 60,
                'description' => 'Analisis kebutuhan sistem, pemodelan UML, arsitektur aplikasi, dan pengujian otomatis.',
                'owner' => $accounts['utama'],
                'is_archived' => false,
            ],
            'prakOffline' => [
                'class_code' => 'PW-LAB1',
                'name' => 'Praktikum Pemrograman Web',
                'class_type' => 'praktikum',
                'lecturer_name' => null,
                'default_location' => 'Lab Komputer D301',
                'virtual_class_url' => null,
                'semester' => 'Ganjil 2026/2027',
                'anchor' => $nowWib->copy()->addDays(2)->subWeeks(2),
                'start_clock' => '13:30',
                'end_clock' => '15:10',
                'slot' => '7/8',
                'total_meetings' => 10,
                'initial_mode' => 'offline',
                'initial_mode_weeks' => null,
                'slot_minutes' => 50,
                'remind_minutes' => 60,
                'description' => 'Praktikum pengembangan aplikasi web full-stack berbasis REST API dan SPA.',
                'owner' => $accounts['utama'],
                'is_archived' => false,
            ],
            'prakOnline' => [
                'class_code' => 'KA-LAB2',
                'name' => 'Praktikum Komputasi Awan',
                'class_type' => 'praktikum',
                'lecturer_name' => null,
                'default_location' => null,
                'virtual_class_url' => 'https://meet.demo.academate.my.id/cloud-lab',
                'semester' => 'Ganjil 2026/2027',
                'anchor' => $nowWib->copy()->addDays(3)->subWeek(),
                'start_clock' => '15:30',
                'end_clock' => '17:30',
                'slot' => '9/10',
                'total_meetings' => 8,
                'initial_mode' => 'online',
                'initial_mode_weeks' => null,
                'slot_minutes' => 60,
                'remind_minutes' => 30,
                'description' => 'Praktikum containerization Docker, reverse proxy, dan CI/CD deployment.',
                'owner' => $accounts['dosen'],
                'is_archived' => false,
            ],
            'kcb' => [
                'class_code' => 'KCB-01',
                'name' => 'Kecerdasan Buatan (Kelas A)',
                'class_type' => 'kuliah',
                'lecturer_name' => 'Dosen Pengampu Kecerdasan Buatan',
                'default_location' => 'Ruang C105',
                'virtual_class_url' => 'https://vclass.demo.academate.my.id/course/kcb-01',
                'semester' => 'Ganjil 2026/2027',
                'anchor' => $nowWib->copy()->addDays(4)->subWeeks(2),
                'start_clock' => '08:30',
                'end_clock' => '10:30',
                'slot' => '2/3',
                'total_meetings' => 14,
                'initial_mode' => 'tbd',
                'initial_mode_weeks' => null,
                'slot_minutes' => 60,
                'remind_minutes' => 30,
                'description' => 'Pencarian heuristik, representasi pengetahuan, pembelajaran mesin, dan evaluasi model.',
                'owner' => $accounts['rekan1'],
                'is_archived' => false,
            ],
            'jarkom' => [
                'class_code' => 'JK-01',
                'name' => 'Jaringan Komputer (Kelas A)',
                'class_type' => 'kuliah',
                'lecturer_name' => 'Dosen Pengampu Jaringan',
                'default_location' => 'Ruang F302',
                'virtual_class_url' => 'https://vclass.demo.academate.my.id/course/jk-01',
                'semester' => 'Ganjil 2026/2027',
                'anchor' => $nowWib->copy()->addDays(5)->subWeek(),
                'start_clock' => '10:30',
                'end_clock' => '12:30',
                'slot' => '4/5',
                'total_meetings' => 14,
                'initial_mode' => 'online',
                'initial_mode_weeks' => 5,
                'slot_minutes' => 60,
                'remind_minutes' => 30,
                'description' => 'Arsitektur TCP/IP, subnetting, routing dinamis, DNS, TLS, dan keamanan jaringan.',
                'owner' => $accounts['rekan2'],
                'is_archived' => false,
            ],
            'arsip' => [
                'class_code' => 'ALPRO-00',
                'name' => 'Algoritma & Pemrograman (Arsip)',
                'class_type' => 'kuliah',
                'lecturer_name' => 'Dosen Pengampu Algoritma',
                'default_location' => 'Ruang B201',
                'virtual_class_url' => null,
                'semester' => 'Genap 2025/2026',
                'anchor' => null,
                'start_clock' => null,
                'end_clock' => null,
                'slot' => null,
                'total_meetings' => null,
                'initial_mode' => null,
                'initial_mode_weeks' => null,
                'slot_minutes' => null,
                'remind_minutes' => 60,
                'description' => 'Arsip mata kuliah semester sebelumnya untuk referensi materi.',
                'owner' => $accounts['dosen'],
                'is_archived' => true,
            ],
        ];

        $classrooms = [];
        $allAccounts = array_values($accounts);

        foreach ($classSpecs as $key => $spec) {
            /** @var Carbon|null $anchor */
            $anchor = $spec['anchor'];
            $summary = $anchor
                ? $recurringService->formatScheduleSummary($anchor->dayOfWeekIso, $spec['start_clock'], $spec['end_clock'], $spec['slot'])
                : 'Jumat, 08:00 – 10:00 WIB';

            $classroom = Classroom::firstOrCreate(
                ['class_code' => $spec['class_code']],
                [
                    'name' => $spec['name'],
                    'class_type' => $spec['class_type'],
                    'lecturer_name' => $spec['lecturer_name'],
                    'default_location' => $spec['default_location'],
                    'virtual_class_url' => $spec['virtual_class_url'],
                    'semester' => $spec['semester'],
                    'schedule_summary' => $summary,
                    'schedule_day_of_week' => $anchor?->dayOfWeekIso,
                    'schedule_start_clock' => $spec['start_clock'],
                    'schedule_end_clock' => $spec['end_clock'],
                    'schedule_time_slot' => $spec['slot'],
                    'semester_start_date' => $anchor?->toDateString(),
                    'total_meetings' => $spec['total_meetings'],
                    'initial_mode' => $spec['initial_mode'],
                    'initial_mode_weeks' => $spec['initial_mode_weeks'],
                    'slot_config_start' => $anchor ? '07:30' : null,
                    'slot_config_minutes' => $spec['slot_minutes'],
                    'description' => $spec['description'],
                    'owner_id' => $spec['owner']->id,
                    'is_archived' => $spec['is_archived'],
                ]
            );

            foreach ($allAccounts as $member) {
                $isOwner = $member->id === $classroom->owner_id;
                ClassMember::firstOrCreate(
                    ['class_id' => $classroom->id, 'user_id' => $member->id],
                    [
                        'role' => $isOwner ? 'owner' : 'member',
                        'is_archived' => $spec['is_archived'],
                        'joined_at' => now()->subDays(20),
                    ]
                );
            }

            if (! $spec['is_archived'] && $classroom->schedules()->count() === 0) {
                $recurringService->generateForClassroom($classroom, $spec['owner'], false, $spec['remind_minutes']);
            }

            $classrooms[$key] = $classroom;
        }

        // Variasikan mode pertemuan 6 di SBD agar terlihat transisi offline -> online -> TBD
        $classrooms['sbd']->schedules()
            ->where('is_recurring', true)
            ->where('meeting_number', 6)
            ->update([
                'delivery_mode' => 'online',
                'location' => 'https://meet.demo.academate.my.id/sbd-pertemuan-6',
                'description' => 'Perkuliahan sinkronus membahas query analitik & indexing.',
                'remind_before_minutes' => 30,
            ]);

        return $classrooms;
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array<string, Classroom>  $classrooms
     */
    private function seedMaterials(array $accounts, array $classrooms): void
    {
        if (ClassMaterial::count() > 0) {
            return;
        }

        $sbdPdfPath = 'materials/demo/modul-normalisasi-basis-data.pdf';
        $sbdPdfBytes = $this->createSamplePdf('Modul Normalisasi 1NF - BCNF (Demo)');
        Storage::disk('public')->put($sbdPdfPath, $sbdPdfBytes);

        $rplPptPath = 'materials/demo/slide-arsitektur-rpl.pptx';
        $rplPptBytes = $this->createSamplePptx('Slide Arsitektur Perangkat Lunak (Demo)');
        Storage::disk('public')->put($rplPptPath, $rplPptBytes);

        $pwPdfPath = 'materials/demo/modul-rest-api-web.pdf';
        $pwPdfBytes = $this->createSamplePdf('Panduan Praktikum REST API (Demo)');
        Storage::disk('public')->put($pwPdfPath, $pwPdfBytes);

        $kcbPptPath = 'materials/demo/slide-heuristik-ai.pptx';
        $kcbPptBytes = $this->createSamplePptx('Slide Pencarian Heuristik A* (Demo)');
        Storage::disk('public')->put($kcbPptPath, $kcbPptBytes);

        $jarkomPdfPath = 'materials/demo/ringkasan-subnetting-tcpip.pdf';
        $jarkomPdfBytes = $this->createSamplePdf('Ringkasan Subnetting dan Routing (Demo)');
        Storage::disk('public')->put($jarkomPdfPath, $jarkomPdfBytes);

        $rows = [
            [
                'class_id' => $classrooms['sbd']->id,
                'uploaded_by' => $accounts['dosen']->id,
                'title' => 'Modul Normalisasi 1NF, 2NF, 3NF & BCNF',
                'topic' => 'Pertemuan 5 — Normalisasi',
                'description' => 'Handout PDF ringkasan dekomposisi relasional dan ketergantungan fungsional.',
                'material_type' => 'pdf',
                'file_format' => 'PDF',
                'file_name' => 'modul-normalisasi-basis-data.pdf',
                'file_path' => $sbdPdfPath,
                'file_size_bytes' => strlen($sbdPdfBytes),
                'external_url' => null,
            ],
            [
                'class_id' => $classrooms['sbd']->id,
                'uploaded_by' => $accounts['utama']->id,
                'title' => 'Rekaman Kuliah & Dataset Latihan SQL',
                'topic' => 'Pertemuan 6 — Query Lanjutan',
                'description' => 'Tautan folder materi dan skrip SQL latihan mandiri.',
                'material_type' => 'link',
                'file_format' => 'LINK',
                'file_name' => null,
                'file_path' => null,
                'file_size_bytes' => null,
                'external_url' => 'https://vclass.demo.academate.my.id/resources/sbd-dataset',
            ],
            [
                'class_id' => $classrooms['rpl']->id,
                'uploaded_by' => $accounts['utama']->id,
                'title' => 'Slide Arsitektur Layered & REST Design',
                'topic' => 'Pertemuan 4 — Arsitektur',
                'description' => 'Presentasi pola arsitektur backend dan pemisahan service.',
                'material_type' => 'ppt',
                'file_format' => 'PPTX',
                'file_name' => 'slide-arsitektur-rpl.pptx',
                'file_path' => $rplPptPath,
                'file_size_bytes' => strlen($rplPptBytes),
                'external_url' => null,
            ],
            [
                'class_id' => $classrooms['rpl']->id,
                'uploaded_by' => $accounts['rekan1']->id,
                'title' => 'Template Dokumen SRS & Diagram UML',
                'topic' => 'Pertemuan 3 — Analisis Kebutuhan',
                'description' => 'Panduan penyusunan Software Requirements Specification standar proyek.',
                'material_type' => 'link',
                'file_format' => 'LINK',
                'file_name' => null,
                'file_path' => null,
                'file_size_bytes' => null,
                'external_url' => 'https://vclass.demo.academate.my.id/resources/rpl-srs-template',
            ],
            [
                'class_id' => $classrooms['prakOffline']->id,
                'uploaded_by' => $accounts['rekan2']->id,
                'title' => 'Modul Praktikum REST API & Autentikasi Token',
                'topic' => 'Modul 3',
                'description' => 'Panduan PDF pengujian endpoint API menggunakan Bearer token.',
                'material_type' => 'pdf',
                'file_format' => 'PDF',
                'file_name' => 'modul-rest-api-web.pdf',
                'file_path' => $pwPdfPath,
                'file_size_bytes' => strlen($pwPdfBytes),
                'external_url' => null,
            ],
            [
                'class_id' => $classrooms['prakOnline']->id,
                'uploaded_by' => $accounts['dosen']->id,
                'title' => 'Referensi Compose Multi-Container & Reverse Proxy',
                'topic' => 'Modul 2',
                'description' => 'Dokumentasi konfigurasi HTTPS otomatis dan jaringan internal Docker.',
                'material_type' => 'link',
                'file_format' => 'LINK',
                'file_name' => null,
                'file_path' => null,
                'file_size_bytes' => null,
                'external_url' => 'https://vclass.demo.academate.my.id/resources/cloud-docker-guide',
            ],
            [
                'class_id' => $classrooms['kcb']->id,
                'uploaded_by' => $accounts['rekan1']->id,
                'title' => 'Slide Pencarian Heuristik & Algoritma A*',
                'topic' => 'Pertemuan 3 — Informed Search',
                'description' => 'Materi presentasi fungsi evaluasi f(n) = g(n) + h(n).',
                'material_type' => 'ppt',
                'file_format' => 'PPTX',
                'file_name' => 'slide-heuristik-ai.pptx',
                'file_path' => $kcbPptPath,
                'file_size_bytes' => strlen($kcbPptBytes),
                'external_url' => null,
            ],
            [
                'class_id' => $classrooms['jarkom']->id,
                'uploaded_by' => $accounts['rekan2']->id,
                'title' => 'Ringkasan VLSM Subnetting & Routing Statis',
                'topic' => 'Pertemuan 2 — Network Layer',
                'description' => 'Contoh perhitungan blok IP dan tabel routing dasar.',
                'material_type' => 'pdf',
                'file_format' => 'PDF',
                'file_name' => 'ringkasan-subnetting-tcpip.pdf',
                'file_path' => $jarkomPdfPath,
                'file_size_bytes' => strlen($jarkomPdfBytes),
                'external_url' => null,
            ],
        ];

        foreach ($rows as $row) {
            ClassMaterial::create($row);
        }
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array<string, Classroom>  $classrooms
     * @return array<string, Schedule>
     */
    private function seedSupplementalSchedules(array $accounts, array $classrooms): array
    {
        $existing = Schedule::where('is_recurring', false)->get();
        if ($existing->isNotEmpty()) {
            return [
                'pengganti' => $existing->firstWhere('category', 'pengganti') ?? $existing->first(),
                'ujian' => $existing->firstWhere('category', 'ujian') ?? $existing->first(),
                'diskusi' => $existing->firstWhere('category', 'diskusi') ?? $existing->first(),
                'lainnya' => $existing->firstWhere('category', 'lainnya') ?? $existing->first(),
            ];
        }

        $nowWib = Carbon::now('Asia/Jakarta');
        $memberIds = collect($accounts)->pluck('id');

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
            'is_recurring' => false,
            'remind_before_minutes' => 30,
        ]);

        $penggantiPdf = 'attachments/schedules/' . $pengganti->id . '/studi-kasus-sql.pdf';
        $penggantiBytes = $this->createSamplePdf('Studi Kasus Query SQL (Demo)');
        Storage::disk('public')->put($penggantiPdf, $penggantiBytes);
        $pengganti->attachments()->createMany([
            [
                'uploaded_by' => $accounts['dosen']->id,
                'title' => 'studi-kasus-sql.pdf',
                'attachment_type' => 'file',
                'file_format' => 'PDF',
                'file_name' => 'studi-kasus-sql.pdf',
                'file_path' => $penggantiPdf,
                'file_size_bytes' => strlen($penggantiBytes),
                'created_at' => now(),
            ],
            [
                'uploaded_by' => $accounts['dosen']->id,
                'title' => 'Slide Pembahasan Studi Kasus',
                'attachment_type' => 'link',
                'file_format' => 'LINK',
                'external_url' => 'https://vclass.demo.academate.my.id/resources/sbd-review',
                'created_at' => now(),
            ],
        ]);

        $ujianStart = $nowWib->copy()->addDays(9)->setTime(8, 30)->utc();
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

        $diskusiStart = $nowWib->copy()->addDays(4)->setTime(16, 0)->utc();
        $diskusi = Schedule::create([
            'class_id' => $classrooms['kcb']->id,
            'created_by' => $accounts['rekan1']->id,
            'title' => 'Diskusi Riset Heuristik & Dataset',
            'category' => 'diskusi',
            'delivery_mode' => 'online',
            'location' => 'https://meet.demo.academate.my.id/kcb-diskusi',
            'description' => 'Sinkronisasi pembagian eksperimen dan metrik evaluasi model.',
            'start_time' => $diskusiStart,
            'end_time' => $diskusiStart->copy()->addMinutes(60),
            'is_recurring' => false,
            'remind_before_minutes' => 15,
        ]);

        $lainnyaStart = $nowWib->copy()->addDays(6)->setTime(10, 0)->utc();
        $lainnya = Schedule::create([
            'class_id' => $classrooms['jarkom']->id,
            'created_by' => $accounts['rekan2']->id,
            'title' => 'Klinik Troubleshooting Subnetting & Routing',
            'category' => 'lainnya',
            'delivery_mode' => 'tbd',
            'location' => null,
            'description' => 'Sesi tanya jawab opsional sebelum pengumpulan proyek praktikum jaringan.',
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
                        'sent_at' => null,
                        'attempts' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        // Satu contoh reminder historis yang sudah terkirim
        $pastSchedule = Schedule::where('class_id', $classrooms['sbd']->id)
            ->where('is_recurring', true)
            ->where('meeting_number', 1)
            ->first();
        if ($pastSchedule) {
            $reminders[] = [
                'user_id' => $accounts['utama']->id,
                'remindable_type' => 'Schedule',
                'remindable_id' => $pastSchedule->id,
                'reminder_label' => 'H-60m',
                'remind_at' => now()->subWeeks(3),
                'is_sent' => true,
                'sent_at' => now()->subWeeks(3),
                'attempts' => 1,
                'created_at' => now()->subWeeks(3),
                'updated_at' => now()->subWeeks(3),
            ];
        }

        if ($reminders !== []) {
            Reminder::insert($reminders);
        }

        return compact('pengganti', 'ujian', 'diskusi', 'lainnya');
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array<string, Classroom>  $classrooms
     * @return array<string, Task>
     */
    private function seedTasksAndCompletions(array $accounts, array $classrooms): array
    {
        $existing = Task::all();
        if ($existing->isNotEmpty()) {
            return [
                'erd' => $existing->get(0),
                'srs' => $existing->get(1) ?? $existing->get(0),
                'api' => $existing->get(2) ?? $existing->get(0),
                'docker' => $existing->get(3) ?? $existing->get(0),
                'ai' => $existing->get(4) ?? $existing->get(0),
                'jarkom' => $existing->get(5) ?? $existing->get(0),
            ];
        }

        $nowWib = Carbon::now('Asia/Jakarta');

        $erd = Task::create([
            'class_id' => $classrooms['sbd']->id,
            'created_by' => $accounts['dosen']->id,
            'title' => 'Perancangan ERD & Normalisasi Sistem Akademik',
            'description' => 'Kumpulkan diagram ERD beserta tabel hasil normalisasi hingga 3NF dalam format PDF.',
            'due_date' => $nowWib->copy()->addDay()->setTime(23, 59)->utc(),
            'remind_h24' => true,
            'remind_h3' => true,
        ]);

        $soalPdfPath = 'attachments/tasks/' . $erd->id . '/soal-erd-basis-data.pdf';
        $soalBytes = $this->createSamplePdf('Lembar Soal Tugas ERD & Normalisasi');
        Storage::disk('public')->put($soalPdfPath, $soalBytes);
        $erd->attachments()->createMany([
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

        $srs = Task::create([
            'class_id' => $classrooms['rpl']->id,
            'created_by' => $accounts['utama']->id,
            'title' => 'Dokumen SRS Bab 1–3 & Use Case Diagram',
            'description' => 'Lengkapi spesifikasi kebutuhan fungsional, non-fungsional, dan skenario use case utama.',
            'due_date' => $nowWib->copy()->addDays(3)->setTime(23, 59)->utc(),
            'remind_h24' => true,
            'remind_h3' => true,
        ]);

        $api = Task::create([
            'class_id' => $classrooms['prakOffline']->id,
            'created_by' => $accounts['utama']->id,
            'title' => 'Laporan Praktikum Modul 3: CRUD & Validasi API',
            'description' => 'Sertakan tangkapan layar hasil pengujian endpoint beserta dokumentasi singkat.',
            'due_date' => $nowWib->copy()->addDays(5)->setTime(21, 0)->utc(),
            'remind_h24' => true,
            'remind_h3' => false,
        ]);

        $docker = Task::create([
            'class_id' => $classrooms['prakOnline']->id,
            'created_by' => $accounts['dosen']->id,
            'title' => 'Setup Container Docker & Reverse Proxy Awal',
            'description' => 'Konfigurasikan Dockerfile multi-stage dan pastikan service dapat diakses lokal.',
            'due_date' => $nowWib->copy()->subDays(2)->setTime(23, 59)->utc(),
            'remind_h24' => false,
            'remind_h3' => false,
        ]);

        $ai = Task::create([
            'class_id' => $classrooms['kcb']->id,
            'created_by' => $accounts['rekan1']->id,
            'title' => 'Implementasi Pencarian Heuristik A* pada Peta',
            'description' => 'Bandingkan waktu eksekusi BFS, Greedy Best-First, dan A* dalam laporan ringkas.',
            'due_date' => $nowWib->copy()->addDays(6)->setTime(23, 59)->utc(),
            'remind_h24' => true,
            'remind_h3' => true,
        ]);

        $jarkom = Task::create([
            'class_id' => $classrooms['jarkom']->id,
            'created_by' => $accounts['rekan2']->id,
            'title' => 'Desain Topologi VLAN & Subnetting Gedung Kampus',
            'description' => 'Hitung pembagian blok CIDR untuk 4 lantai dan simulasikan konektivitas.',
            'due_date' => $nowWib->copy()->addDays(8)->setTime(23, 59)->utc(),
            'remind_h24' => true,
            'remind_h3' => true,
        ]);

        $allTasks = [$erd, $srs, $api, $docker, $ai, $jarkom];
        // Matriks status: pastikan KEEMPAT akun punya variasi todo, in_progress, dan done
        $statusMatrix = [
            'dosen'  => ['done', 'in_progress', 'todo', 'done', 'in_progress', 'todo'],
            'utama'  => ['in_progress', 'done', 'todo', 'done', 'in_progress', 'todo'],
            'rekan1' => ['done', 'in_progress', 'done', 'done', 'todo', 'in_progress'],
            'rekan2' => ['todo', 'todo', 'in_progress', 'done', 'done', 'in_progress'],
        ];

        $notesByStatus = [
            'todo' => null,
            'in_progress' => 'Sedang meninjau detail pengerjaan dan melengkapi berkas lampiran.',
            'done' => 'Sudah diselesaikan dan diperiksa sesuai kriteria.',
        ];

        $reminderRows = [];
        foreach ($statusMatrix as $accountKey => $statuses) {
            $user = $accounts[$accountKey];
            foreach ($allTasks as $idx => $task) {
                $status = $statuses[$idx];
                DB::table('task_completions')->updateOrInsert(
                    ['task_id' => $task->id, 'user_id' => $user->id],
                    [
                        'status' => $status,
                        'personal_note' => $notesByStatus[$status],
                        'started_at' => $status !== 'todo' ? now()->subHours(6) : null,
                        'completed_at' => $status === 'done' ? now()->subHour() : null,
                        'updated_at' => now(),
                    ]
                );

                if ($status === 'done') {
                    continue;
                }

                $offsets = array_filter([
                    $task->remind_h24 ? ['label' => 'H-24j', 'hours' => 24] : null,
                    $task->remind_h3 ? ['label' => 'H-3j', 'hours' => 3] : null,
                ]);
                foreach ($offsets as $offset) {
                    $remindAt = $task->due_date->copy()->subHours($offset['hours']);
                    if ($remindAt->isFuture()) {
                        $reminderRows[] = [
                            'user_id' => $user->id,
                            'remindable_type' => 'Task',
                            'remindable_id' => $task->id,
                            'reminder_label' => $offset['label'],
                            'remind_at' => $remindAt,
                            'is_sent' => false,
                            'sent_at' => null,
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

        return compact('erd', 'srs', 'api', 'docker', 'ai', 'jarkom');
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array<string, Classroom>  $classrooms
     * @return array<int, WorkspaceTask>
     */
    private function seedWorkspacesAndKanban(array $accounts, array $classrooms): array
    {
        $wsSpecs = [
            // 1. Privat di SBD — Leader: Mahasiswa 01, Anggota: Dosen, Mahasiswa 02, Mahasiswa 03
            [
                'classroom' => $classrooms['sbd'],
                'name' => 'Kelompok A — Proyek Basis Data',
                'description' => 'Perancangan skema relasional, view pelaporan, trigger, dan optimasi indeks.',
                'due_days' => 12,
                'is_private' => true,
                'leader' => $accounts['utama'],
                'members' => [$accounts['dosen'], $accounts['rekan1'], $accounts['rekan2']],
                'tasks' => [
                    ['assignee' => 'utama',  'title' => 'Desain Skema Tabel & Foreign Key', 'desc' => 'Menyusun DDL lengkap beserta constraint integritas referensial.', 'due' => 3, 'weight' => 5, 'status' => 'Done'],
                    ['assignee' => 'dosen',  'title' => 'Review & Validasi Normalisasi 3NF/BCNF', 'desc' => 'Meninjau dekomposisi tabel dan aturan integritas trigger.', 'due' => 4, 'weight' => 4, 'status' => 'Done'],
                    ['assignee' => 'rekan1', 'title' => 'Implementasi View & Stored Procedure', 'desc' => 'Membuat query agregasi kontribusi dan ringkasan progres kelas.', 'due' => 5, 'weight' => 4, 'status' => 'In Progress'],
                    ['assignee' => 'rekan2', 'title' => 'Uji Performa Indeks & EXPLAIN Query', 'desc' => 'Mengukur waktu eksekusi pencarian full-text dan join utama.', 'due' => 7, 'weight' => 4, 'status' => 'In Progress', 'link' => 'https://vclass.demo.academate.my.id/resources/sbd-benchmark'],
                    ['assignee' => 'dosen',  'title' => 'Susun Rubrik Penilaian Demo Proyek', 'desc' => 'Menyiapkan kriteria evaluasi akhir proyek kelompok.', 'due' => 9, 'weight' => 3, 'status' => 'To Do'],
                    ['assignee' => 'utama',  'title' => 'Finalisasi Laporan & Slide Presentasi', 'desc' => 'Menggabungkan dokumentasi ERD, DDL, dan hasil uji.', 'due' => 10, 'weight' => 3, 'status' => 'To Do'],
                ],
            ],
            // 2. Terbuka di RPL — Leader: Mahasiswa 02, Anggota: Dosen, Mahasiswa 01, Mahasiswa 03
            [
                'classroom' => $classrooms['rpl'],
                'name' => 'Tim B — Aplikasi Manajemen Akademik',
                'description' => 'Kolaborasi pengembangan modul antarmuka pengguna, API, dan pengujian integrasi.',
                'due_days' => 16,
                'is_private' => false,
                'leader' => $accounts['rekan1'],
                'members' => [$accounts['dosen'], $accounts['utama'], $accounts['rekan2']],
                'tasks' => [
                    ['assignee' => 'rekan1', 'title' => 'Penyusunan User Flow & Wireframe', 'desc' => 'Alur onboarding, ruang kelas, kalender, dan papan kelompok.', 'due' => 4, 'weight' => 4, 'status' => 'Done'],
                    ['assignee' => 'rekan2', 'title' => 'Dokumentasi Kontrak Endpoint REST', 'desc' => 'Menstandarkan payload request/response seluruh resource.', 'due' => 5, 'weight' => 4, 'status' => 'Done'],
                    ['assignee' => 'utama',  'title' => 'Integrasi API Autentikasi & Profil', 'desc' => 'Penanganan token Sanctum dan pembaruan kata sandi pengguna.', 'due' => 8, 'weight' => 5, 'status' => 'In Progress'],
                    ['assignee' => 'dosen',  'title' => 'Audit Keamanan Kebijakan Akses Role', 'desc' => 'Memeriksa batas hak akses ketua kelas vs anggota.', 'due' => 10, 'weight' => 4, 'status' => 'In Progress'],
                    ['assignee' => 'rekan2', 'title' => 'Pembuatan Skenario Uji End-to-End', 'desc' => 'Verifikasi seluruh skenario pengguna pada environment staging.', 'due' => 13, 'weight' => 3, 'status' => 'To Do'],
                    ['assignee' => 'rekan1', 'title' => 'Review Demo Release Candidate', 'desc' => 'Checklist kesiapan presentasi aplikasi.', 'due' => 14, 'weight' => 3, 'status' => 'To Do'],
                ],
            ],
            // 3. Terbuka di Praktikum Komputasi Awan — Leader: Dosen, Anggota: Mahasiswa 01, 02, 03
            [
                'classroom' => $classrooms['prakOnline'],
                'name' => 'Lab Awan — Orkestrasi Docker & CI/CD',
                'description' => 'Pembangunan image produksi, konfigurasi reverse proxy HTTPS, dan monitoring scheduler.',
                'due_days' => 14,
                'is_private' => false,
                'leader' => $accounts['dosen'],
                'members' => [$accounts['utama'], $accounts['rekan1'], $accounts['rekan2']],
                'tasks' => [
                    ['assignee' => 'dosen',  'title' => 'Standarisasi Arsitektur Compose Produksi', 'desc' => 'Menetapkan isolasi jaringan database dan batas memori container.', 'due' => 2, 'weight' => 5, 'status' => 'Done'],
                    ['assignee' => 'utama',  'title' => 'Konfigurasi Multi-Stage Dockerfile', 'desc' => 'Memperkecil ukuran image PHP-FPM dan Nginx statis.', 'due' => 4, 'weight' => 5, 'status' => 'Done'],
                    ['assignee' => 'dosen',  'title' => 'Verifikasi Logging & Healthcheck Scheduler', 'desc' => 'Memastikan perintah schedule:work berjalan tiap menit.', 'due' => 6, 'weight' => 4, 'status' => 'In Progress'],
                    ['assignee' => 'rekan1', 'title' => 'Uji Pipeline Build & Push Registry', 'desc' => 'Menguji cache build GitHub Actions untuk backend dan frontend.', 'due' => 8, 'weight' => 4, 'status' => 'To Do'],
                    ['assignee' => 'rekan2', 'title' => 'Simulasi Backup & Restore Volume MySQL', 'desc' => 'Membuat panduan pemulihan data volume persisten.', 'due' => 11, 'weight' => 3, 'status' => 'To Do'],
                    ['assignee' => 'dosen',  'title' => 'Evaluasi Kesiapan Production Live', 'desc' => 'Audit final HTTPS, CORS, dan stabilitas layanan.', 'due' => 13, 'weight' => 4, 'status' => 'To Do'],
                ],
            ],
            // 4. Privat di Praktikum Web — Leader: Mahasiswa 03, Anggota: Mahasiswa 01 & Mahasiswa 02 (isolasi privat tanpa Dosen)
            [
                'classroom' => $classrooms['prakOffline'],
                'name' => 'Tim C — Proyek Portal Tugas Praktikum',
                'description' => 'Grup privat pengembangan modul unggah lampiran dan papan tugas.',
                'due_days' => 11,
                'is_private' => true,
                'leader' => $accounts['rekan2'],
                'members' => [$accounts['utama'], $accounts['rekan1']],
                'tasks' => [
                    ['assignee' => 'rekan2', 'title' => 'Setup Validasi Upload PDF & PPTX', 'desc' => 'Pembatasan ukuran 25 MB dan format berkas yang diizinkan.', 'due' => 3, 'weight' => 4, 'status' => 'Done'],
                    ['assignee' => 'rekan1', 'title' => 'Implementasi Komponen Dropzone Lampiran', 'desc' => 'Pratinjau ukuran berkas sebelum dikirim ke server.', 'due' => 6, 'weight' => 4, 'status' => 'Done'],
                    ['assignee' => 'rekan2', 'title' => 'Integrasi Unduh Lampiran Terproteksi', 'desc' => 'Menguji header Content-Disposition pada berbagai browser.', 'due' => 8, 'weight' => 4, 'status' => 'In Progress'],
                    ['assignee' => 'utama',  'title' => 'Pemolesan UI Responsif Halaman Tugas', 'desc' => 'Penyesuaian tata letak kartu pada layar desktop dan mobile.', 'due' => 10, 'weight' => 3, 'status' => 'To Do'],
                ],
            ],
        ];

        $allCreatedTasks = [];
        $reminderRows = [];

        foreach ($wsSpecs as $spec) {
            /** @var User $leader */
            $leader = $spec['leader'];
            $workspace = Workspace::firstOrCreate(
                ['class_id' => $spec['classroom']->id, 'name' => $spec['name']],
                [
                    'created_by' => $leader->id,
                    'description' => $spec['description'],
                    'due_date' => now('Asia/Jakarta')->addDays($spec['due_days'])->setTime(23, 59)->utc(),
                    'is_private' => $spec['is_private'],
                ]
            );

            WorkspaceMember::firstOrCreate(
                ['workspace_id' => $workspace->id, 'user_id' => $leader->id],
                ['role' => 'leader', 'joined_at' => now()->subDays(10)]
            );
            foreach ($spec['members'] as $member) {
                WorkspaceMember::firstOrCreate(
                    ['workspace_id' => $workspace->id, 'user_id' => $member->id],
                    ['role' => 'member', 'joined_at' => now()->subDays(10)]
                );
            }

            if ($workspace->tasks()->count() > 0) {
                foreach ($workspace->tasks()->get() as $existingTask) {
                    $allCreatedTasks[] = $existingTask;
                }
                continue;
            }

            foreach ($spec['tasks'] as $taskSpec) {
                $assignee = $accounts[$taskSpec['assignee']];
                $dueUtc = now('Asia/Jakarta')->addDays($taskSpec['due'])->setTime(23, 59)->utc();
                $isDone = $taskSpec['status'] === 'Done';

                $wt = WorkspaceTask::create([
                    'workspace_id' => $workspace->id,
                    'assignee_id' => $assignee->id,
                    'created_by' => $leader->id,
                    'title' => $taskSpec['title'],
                    'description' => $taskSpec['desc'],
                    'due_date' => $dueUtc,
                    'weight' => $taskSpec['weight'],
                    'status' => $taskSpec['status'],
                    'completed_at' => $isDone ? now()->subHours(6) : null,
                ]);

                if (! empty($taskSpec['link'])) {
                    $wt->attachments()->create([
                        'uploaded_by' => $assignee->id,
                        'title' => 'Tautan Referensi Tugas',
                        'attachment_type' => 'link',
                        'file_format' => 'LINK',
                        'external_url' => $taskSpec['link'],
                        'created_at' => now(),
                    ]);
                }

                if (! $isDone) {
                    foreach ([['label' => 'H-24j', 'hours' => 24], ['label' => 'H-3j', 'hours' => 3]] as $offset) {
                        $remindAt = $dueUtc->copy()->subHours($offset['hours']);
                        if ($remindAt->isFuture()) {
                            $reminderRows[] = [
                                'user_id' => $assignee->id,
                                'remindable_type' => 'WorkspaceTask',
                                'remindable_id' => $wt->id,
                                'reminder_label' => $offset['label'],
                                'remind_at' => $remindAt,
                                'is_sent' => false,
                                'sent_at' => null,
                                'attempts' => 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                }

                $allCreatedTasks[] = $wt;
            }
        }

        if ($reminderRows !== []) {
            Reminder::insert($reminderRows);
        }

        return $allCreatedTasks;
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array<string, Classroom>  $classrooms
     */
    private function seedNotesAndChecklists(array $accounts, array $classrooms): void
    {
        if (Note::count() > 0) {
            return;
        }

        $noteSpecs = [
            // Dosen: 1 shared + 1 personal terikat kelas + 1 personal umum
            [
                'owner' => $accounts['dosen'],
                'class_id' => $classrooms['sbd']->id,
                'category_label' => 'Pengumuman',
                'title' => 'Kisi-Kisi Evaluasi Tengah Semester Basis Data',
                'content' => "Fokus evaluasi mencakup pemodelan ERD, normalisasi hingga BCNF, join multi-tabel, serta penggunaan view dan trigger.",
                'is_shared' => true,
                'checklists' => [
                    ['content' => 'Unggah soal latihan ERD', 'is_checked' => true],
                    ['content' => 'Review jawaban studi kasus SQL', 'is_checked' => false],
                ],
                'link' => 'https://vclass.demo.academate.my.id/resources/sbd-kisi-kisi',
            ],
            [
                'owner' => $accounts['dosen'],
                'class_id' => $classrooms['prakOnline']->id,
                'category_label' => 'Persiapan Mengajar',
                'title' => 'Catatan Evaluasi Praktikum Komputasi Awan',
                'content' => "Pastikan seluruh kelompok memisahkan jaringan database internal dan mengaktifkan rotasi log container.",
                'is_shared' => false,
                'checklists' => [
                    ['content' => 'Cek kesiapan template compose produksi', 'is_checked' => true],
                    ['content' => 'Periksa hasil praktik deployment mingguan', 'is_checked' => false],
                ],
            ],
            [
                'owner' => $accounts['dosen'],
                'class_id' => null,
                'category_label' => 'Umum',
                'title' => 'Agenda Bimbingan & Evaluasi Semester',
                'content' => "- Tinjau progres proyek kelompok tiap dua minggu.\n- Pastikan jadwal pengganti diumumkan minimal H-2.",
                'is_shared' => false,
                'checklists' => [],
            ],
            // Mahasiswa 01 (Utama): 1 shared + 1 personal terikat kelas + 1 personal umum
            [
                'owner' => $accounts['utama'],
                'class_id' => $classrooms['sbd']->id,
                'category_label' => 'Pertemuan 5',
                'title' => 'Rangkuman Normalisasi 1NF, 2NF, 3NF & BCNF',
                'content' => "# Ringkasan Normalisasi\n\n- **1NF**: Setiap kolom bernilai atomik tanpa atribut berulang.\n- **2NF**: Tidak ada ketergantungan parsial pada sebagian primary key komposit.\n- **3NF**: Tidak ada ketergantungan transitif antar kolom non-kunci.\n- **BCNF**: Setiap determinan adalah candidate key.",
                'is_shared' => true,
                'checklists' => [
                    ['content' => 'Review contoh dekomposisi tabel KRS', 'is_checked' => true],
                    ['content' => 'Verifikasi dependensi transitif sebelum kuis', 'is_checked' => false],
                ],
                'link' => 'https://vclass.demo.academate.my.id/resources/normalisasi-cheat-sheet',
            ],
            [
                'owner' => $accounts['utama'],
                'class_id' => $classrooms['rpl']->id,
                'category_label' => 'Pribadi',
                'title' => 'Catatan Persiapan Presentasi Proyek RPL',
                'content' => "Pastikan demo alur pembuatan kelas kuliah vs praktikum, pemisahan modal tugas/jadwal, dan papan Kanban kelompok berjalan mulus.",
                'is_shared' => false,
                'checklists' => [
                    ['content' => 'Uji login keempat akun demo', 'is_checked' => true],
                    ['content' => 'Cek koneksi webhook bot Telegram', 'is_checked' => false],
                ],
            ],
            [
                'owner' => $accounts['utama'],
                'class_id' => null,
                'category_label' => 'Target Mingguan',
                'title' => 'Daftar Prioritas Belajar Minggu Ini',
                'content' => "1. Selesaikan diagram ERD\n2. Review dokumentasi REST API\n3. Latihan soal subnetting",
                'is_shared' => false,
                'checklists' => [],
            ],
            // Mahasiswa 02 (Rekan 1): 1 shared + 1 personal terikat kelas + 1 personal umum
            [
                'owner' => $accounts['rekan1'],
                'class_id' => $classrooms['kcb']->id,
                'category_label' => 'Ringkasan Materi',
                'title' => 'Ringkasan Algoritma Pencarian Heuristik A*',
                'content' => "Algoritma A* menggabungkan biaya langkah nyata `g(n)` dan estimasi heuristik `h(n)` untuk menemukan jalur terpendek secara optimal bila `h(n)` admissible.",
                'is_shared' => true,
                'checklists' => [
                    ['content' => 'Catat syarat admissibility heuristik', 'is_checked' => true],
                    ['content' => 'Bandingkan hasil uji pada grid 10x10', 'is_checked' => false],
                ],
                'link' => 'https://vclass.demo.academate.my.id/resources/kcb-heuristik-notes',
            ],
            [
                'owner' => $accounts['rekan1'],
                'class_id' => $classrooms['rpl']->id,
                'category_label' => 'Desain UI',
                'title' => 'Checklist Konsistensi Komponen Antarmuka',
                'content' => "Periksa keseragaman ukuran dropdown, modal khusus tambah tugas, dan indikator status pertemuan.",
                'is_shared' => false,
                'checklists' => [
                    ['content' => 'Verifikasi tampilan kalender mingguan', 'is_checked' => true],
                    ['content' => 'Uji drag/ubah status kartu Kanban', 'is_checked' => false],
                ],
            ],
            [
                'owner' => $accounts['rekan1'],
                'class_id' => null,
                'category_label' => 'Umum',
                'title' => 'Daftar Bacaan Teknis',
                'content' => "1. Dokumentasi arsitektur REST API\n2. Pola deployment container Docker multi-stage",
                'is_shared' => false,
                'checklists' => [],
            ],
            // Mahasiswa 03 (Rekan 2): 1 shared + 1 personal terikat kelas + 1 personal umum
            [
                'owner' => $accounts['rekan2'],
                'class_id' => $classrooms['jarkom']->id,
                'category_label' => 'Cheat Sheet',
                'title' => 'Tabel Referensi Prefix CIDR & Subnet Mask',
                'content' => "- `/24` → `255.255.255.0` (254 host usable)\n- `/25` → `255.255.255.128` (126 host usable)\n- `/26` → `255.255.255.192` (62 host usable)",
                'is_shared' => true,
                'checklists' => [
                    ['content' => 'Latihan pembagian blok IP 4 lantai', 'is_checked' => true],
                    ['content' => 'Verifikasi gateway tiap VLAN', 'is_checked' => false],
                ],
                'link' => 'https://vclass.demo.academate.my.id/resources/jarkom-cidr-table',
            ],
            [
                'owner' => $accounts['rekan2'],
                'class_id' => $classrooms['prakOffline']->id,
                'category_label' => 'Laporan Lab',
                'title' => 'Catatan Pengujian Upload Lampiran API',
                'content' => "Catat hasil status HTTP 201 saat mengunggah file PDF di bawah batas 25 MB dan status 422 bila format tidak diizinkan.",
                'is_shared' => false,
                'checklists' => [
                    ['content' => 'Simpan contoh respons JSON validasi', 'is_checked' => true],
                ],
            ],
            [
                'owner' => $accounts['rekan2'],
                'class_id' => null,
                'category_label' => 'Umum',
                'title' => 'Catatan Pengingat Jadwal Kuliah',
                'content' => "Aktifkan pengingat Telegram minimal H-60 menit untuk sesi offline agar tidak terlambat.",
                'is_shared' => false,
                'checklists' => [],
            ],
        ];

        foreach ($noteSpecs as $spec) {
            $note = Note::create([
                'user_id' => $spec['owner']->id,
                'class_id' => $spec['class_id'],
                'category_label' => $spec['category_label'],
                'title' => $spec['title'],
                'content' => $spec['content'],
                'is_shared' => $spec['is_shared'],
            ]);

            if ($spec['checklists'] !== []) {
                $note->checklists()->createMany(
                    array_map(
                        fn (array $item, int $idx) => [
                            'content' => $item['content'],
                            'is_checked' => $item['is_checked'],
                            'sort_order' => $idx,
                        ],
                        $spec['checklists'],
                        array_keys($spec['checklists'])
                    )
                );
            }

            if (! empty($spec['link'])) {
                $note->attachments()->create([
                    'uploaded_by' => $spec['owner']->id,
                    'title' => 'Tautan Referensi Catatan',
                    'attachment_type' => 'link',
                    'file_format' => 'LINK',
                    'external_url' => $spec['link'],
                    'created_at' => now(),
                ]);
            }
        }
    }

    /**
     * @param  array{dosen: User, utama: User, rekan1: User, rekan2: User}  $accounts
     * @param  array<string, Task>  $tasks
     * @param  array<string, Schedule>  $schedules
     * @param  array<int, WorkspaceTask>  $workspaceTasks
     */
    private function seedNotifications(array $accounts, array $tasks, array $schedules, array $workspaceTasks): void
    {
        if (Notification::count() > 0) {
            return;
        }

        $now = now();
        $firstWtId = $workspaceTasks[0]->id ?? 1;
        $rows = [];

        $perUserMessages = [
            'dosen' => [
                ['tenggat', 'Batas Pengumpulan: Perancangan ERD & Normalisasi', 'Sistem Basis Data (Kelas A) • Tenggat besok pukul 23:59 WIB', 'Task', $tasks['erd']->id, false, 12],
                ['kelas', 'Kuliah Pengganti Terjadwal', 'Sistem Basis Data (Kelas A) • Review Studi Kasus SQL siap dilaksanakan', 'Schedule', $schedules['pengganti']->id, true, 90],
                ['kelompok', 'Progres Lab Awan — Orkestrasi Docker', 'Mahasiswa 01 menyelesaikan konfigurasi multi-stage Dockerfile', 'WorkspaceTask', $firstWtId, false, 28],
                ['sistem', 'Seluruh Ruang Kelas Demo Siap', 'Akun dosen terhubung sebagai pengelola dan anggota lintas kelas & workspace.', null, null, false, 180],
            ],
            'utama' => [
                ['tenggat', 'Pengingat Tenggat: Perancangan ERD & Normalisasi', 'Sistem Basis Data (Kelas A) • Tenggat besok pukul 23:59 WIB', 'Task', $tasks['erd']->id, false, 15],
                ['kelas', 'Kuliah Pengganti Dijadwalkan', 'Sistem Basis Data (Kelas A) • Kuliah Pengganti: Review Studi Kasus SQL', 'Schedule', $schedules['pengganti']->id, true, 120],
                ['kelompok', 'Pembaruan Tugas di Kelompok A', 'Dosen Pengampu menyelesaikan Review & Validasi Normalisasi', 'WorkspaceTask', $firstWtId, false, 35],
                ['sistem', 'Selamat Datang di Academate', 'Hubungkan akun Telegram di halaman Pengaturan untuk menerima pengingat otomatis.', null, null, false, 240],
            ],
            'rekan1' => [
                ['tenggat', 'Pengingat Tenggat: Dokumen SRS Bab 1–3', 'Rekayasa Perangkat Lunak (Kelas A) • Tenggat 3 hari lagi', 'Task', $tasks['srs']->id, false, 20],
                ['kelas', 'Jadwal Diskusi Riset Heuristik', 'Kecerdasan Buatan (Kelas A) • Diskusi sinkronus 4 hari lagi', 'Schedule', $schedules['diskusi']->id, true, 110],
                ['kelompok', 'Pembaruan Papan Tim B — Manajemen Akademik', 'Mahasiswa 01 sedang mengerjakan Integrasi API Autentikasi', 'WorkspaceTask', $firstWtId, false, 40],
                ['sistem', 'Kelas Baru Ditambahkan', 'Anda terdaftar sebagai Ketua Kelas di Kecerdasan Buatan (Kelas A).', null, null, false, 200],
            ],
            'rekan2' => [
                ['tenggat', 'Pengingat Tenggat: Laporan Praktikum Modul 3', 'Praktikum Pemrograman Web • Tenggat 5 hari lagi', 'Task', $tasks['api']->id, false, 22],
                ['kelas', 'Jadwal UTS & Klinik Jaringan', 'Periksa jadwal UTS Rekayasa Perangkat Lunak di halaman Kalender.', 'Schedule', $schedules['ujian']->id, true, 95],
                ['kelompok', 'Tugas Baru Ditetapkan di Kelompok A', 'Uji Performa Indeks & EXPLAIN Query sedang dalam progres.', 'WorkspaceTask', $firstWtId, false, 18],
                ['sistem', 'Workspace Tim C Aktif', 'Anda menjadi Ketua Grup di Tim C — Proyek Portal Tugas Praktikum.', null, null, false, 210],
            ],
        ];

        foreach ($perUserMessages as $accountKey => $items) {
            $userId = $accounts[$accountKey]->id;
            foreach ($items as [$category, $title, $message, $notifiableType, $notifiableId, $isRead, $minsAgo]) {
                $createdAt = $now->copy()->subMinutes($minsAgo);
                $rows[] = [
                    'user_id' => $userId,
                    'category' => $category,
                    'title' => $title,
                    'message' => $message,
                    'notifiable_type' => $notifiableType,
                    'notifiable_id' => $notifiableId,
                    'is_read' => $isRead,
                    'read_at' => $isRead ? $createdAt->copy()->addMinutes(10) : null,
                    'created_at' => $createdAt,
                ];
            }
        }

        Notification::insert($rows);
    }

    private function createSamplePdf(string $title): string
    {
        $safeTitle = preg_replace('/[^A-Za-z0-9 \-_.,:()*\/]/', '', $title) ?: 'Academate Demo PDF';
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

    private function createSamplePptx(string $title): string
    {
        if (! class_exists(ZipArchive::class)) {
            return $title;
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'aca_pptx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            return $title;
        }

        $safeTitle = htmlspecialchars($title, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="xml" ContentType="application/xml"/><Override PartName="/ppt/presentation.xml" ContentType="application/vnd.openxmlformats-officedocument.presentationml.presentation.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="ppt/presentation.xml"/></Relationships>');
        $zip->addFromString('ppt/presentation.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?><p:presentation xmlns:p=\"http://schemas.openxmlformats.org/presentationml/2006/main\"><p:sldIdLst/><!-- {$safeTitle} --></p:presentation>");
        $zip->close();

        $bytes = file_get_contents($tmpPath) ?: $title;
        @unlink($tmpPath);

        return $bytes;
    }
}

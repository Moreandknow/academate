<?php

namespace Database\Seeders;

use App\Models\ClassMaterial;
use App\Models\ClassMember;
use App\Models\Classroom;
use App\Models\Note;
use App\Models\Notification;
use App\Models\Schedule;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Models\WorkspaceTask;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with realistic Academate demo data.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $password = Hash::make('password');

            $jennifer = User::firstOrCreate(
                ['email' => 'jennifer.laurent@student.ac.id'],
                [
                    'name' => 'Jennifer Laurent',
                    'nim' => '50423612',
                    'study_program' => 'Sistem Informasi',
                    'password' => $password,
                    'timezone' => 'Asia/Jakarta',
                    'email_verified_at' => now(),
                    'password_changed_at' => now()->subDays(14),
                ]
            );

            $rizky = User::firstOrCreate(
                ['email' => 'rizky.pratama@student.ac.id'],
                [
                    'name' => 'Rizky Pratama',
                    'nim' => '50423819',
                    'study_program' => 'Sistem Informasi',
                    'password' => $password,
                    'timezone' => 'Asia/Jakarta',
                    'email_verified_at' => now(),
                    'password_changed_at' => now()->subDays(10),
                ]
            );

            $aulia = User::firstOrCreate(
                ['email' => 'aulia.nisa@student.ac.id'],
                [
                    'name' => 'Aulia Nisa',
                    'nim' => '50423705',
                    'study_program' => 'Sistem Informasi',
                    'password' => $password,
                    'timezone' => 'Asia/Jakarta',
                    'email_verified_at' => now(),
                ]
            );

            $dimas = User::firstOrCreate(
                ['email' => 'dimas.wahyu@student.ac.id'],
                [
                    'name' => 'Dimas Wahyu',
                    'nim' => '50423911',
                    'study_program' => 'Teknik Informatika',
                    'password' => $password,
                    'timezone' => 'Asia/Jakarta',
                    'email_verified_at' => now(),
                ]
            );

            $sbd = Classroom::firstOrCreate(
                ['class_code' => 'BD-3KA04'],
                [
                    'name' => 'Sistem Basis Data (3KA04)',
                    'lecturer_name' => 'Dr. Hendra Wijaya, M.T.',
                    'default_location' => 'Ruang E422',
                    'semester' => 'Ganjil 2026/2027',
                    'schedule_summary' => 'Senin, 08:00 – 10:00 WIB (Sesi 1/2)',
                    'schedule_day_of_week' => now('Asia/Jakarta')->dayOfWeekIso,
                    'schedule_start_clock' => '08:00',
                    'schedule_end_clock' => '10:00',
                    'schedule_time_slot' => '1/2',
                    'semester_start_date' => now('Asia/Jakarta')->subWeeks(7)->toDateString(),
                    'total_meetings' => 14,
                    'initial_mode' => 'offline',
                    'initial_mode_weeks' => 5,
                    'slot_config_start' => '07:30',
                    'slot_config_minutes' => 60,
                    'description' => 'Perancangan ERD, normalisasi 1NF–BCNF, SQL lanjutan, view, trigger, dan optimasi query.',
                    'owner_id' => $jennifer->id,
                    'is_archived' => false,
                ]
            );

            $sainsData = Classroom::firstOrCreate(
                ['class_code' => 'PSD-3KA8'],
                [
                    'name' => 'Pengantar Sains Data (3KA08)',
                    'lecturer_name' => 'Dr. Rina Kartika',
                    'default_location' => 'Lab Terpadu Lt.3',
                    'semester' => 'Ganjil 2026/2027',
                    'schedule_summary' => 'Senin 13:00 – 15:30 WIB',
                    'description' => 'Eksplorasi data, visualisasi, preprocessing, dan pemodelan klasifikasi.',
                    'owner_id' => $rizky->id,
                    'is_archived' => false,
                ]
            );

            $rpl = Classroom::firstOrCreate(
                ['class_code' => 'RPL-3KA4'],
                [
                    'name' => 'Rekayasa Perangkat Lunak (3KA04)',
                    'lecturer_name' => 'Ir. Budi Santoso, M.Kom.',
                    'default_location' => 'Lab Internet G2',
                    'semester' => 'Ganjil 2026/2027',
                    'schedule_summary' => 'Selasa 10:00 – 12:30 WIB',
                    'description' => 'Analisis kebutuhan perangkat lunak, pemodelan UML, arsitektur, dan pengujian.',
                    'owner_id' => $jennifer->id,
                    'is_archived' => false,
                ]
            );

            foreach ([$sbd, $sainsData, $rpl] as $class) {
                ClassMember::firstOrCreate(
                    ['class_id' => $class->id, 'user_id' => $class->owner_id],
                    ['role' => 'owner', 'is_archived' => false, 'joined_at' => now()]
                );

                foreach ([$jennifer, $rizky, $aulia, $dimas] as $student) {
                    ClassMember::firstOrCreate(
                        ['class_id' => $class->id, 'user_id' => $student->id],
                        ['role' => $student->id === $class->owner_id ? 'owner' : 'member', 'is_archived' => false, 'joined_at' => now()]
                    );
                }
            }

            if ($sbd->materials()->count() === 0) {
                ClassMaterial::create([
                    'class_id' => $sbd->id,
                    'uploaded_by' => $jennifer->id,
                    'title' => 'Rekaman Kelas & Dataset Latihan Minggu 8',
                    'topic' => 'Pertemuan 8 — Normalisasi',
                    'description' => 'Rekaman penjelasan dosen serta skrip SQL awal untuk latihan praktikum mandiri.',
                    'material_type' => 'link',
                    'file_format' => 'LINK',
                    'external_url' => 'https://drive.google.com/drive/folders/19xBasisData8',
                ]);
            }

            if ($sbd->schedules()->count() === 0) {
                $todayStart = now('Asia/Jakarta')->setTime(8, 0)->utc();
                $schedule1 = Schedule::create([
                    'class_id' => $sbd->id,
                    'created_by' => $jennifer->id,
                    'title' => 'Pertemuan 8: Normalisasi 1NF, 2NF, 3NF & BCNF',
                    'category' => 'kuliah',
                    'delivery_mode' => 'offline',
                    'location' => 'Ruang E422',
                    'description' => 'Membahas dekomposisi tabel dan ketergantungan fungsional.',
                    'start_time' => $todayStart,
                    'end_time' => $todayStart->copy()->addHours(2),
                    'time_slot_label' => '1/2',
                    'is_recurring' => true,
                    'meeting_number' => 8,
                    'remind_before_minutes' => 30,
                ]);
                $schedule1->attachments()->create([
                    'uploaded_by' => $jennifer->id,
                    'title' => 'Folder Materi Pertemuan 8',
                    'attachment_type' => 'link',
                    'file_format' => 'LINK',
                    'external_url' => 'https://drive.google.com/drive/folders/19xBasisData8',
                    'created_at' => now(),
                ]);

                $nextWeekStart = $todayStart->copy()->addWeek();
                Schedule::create([
                    'class_id' => $sbd->id,
                    'created_by' => $jennifer->id,
                    'title' => 'Pertemuan 9: Optimasi Query & Indexing',
                    'category' => 'kuliah',
                    'delivery_mode' => 'online',
                    'location' => 'https://meet.google.com/abc-defg-hij',
                    'description' => 'Kuliah sinkronus via Google Meet membahas B-Tree indexing dan explain query.',
                    'start_time' => $nextWeekStart,
                    'end_time' => $nextWeekStart->copy()->addHours(2),
                    'time_slot_label' => '1/2',
                    'is_recurring' => true,
                    'meeting_number' => 9,
                    'remind_before_minutes' => 30,
                ]);

                $twoWeeksStart = $todayStart->copy()->addWeeks(2);
                Schedule::create([
                    'class_id' => $sbd->id,
                    'created_by' => $jennifer->id,
                    'title' => 'Pertemuan 10: Manajemen Transaksi & Concurrency',
                    'category' => 'kuliah',
                    'delivery_mode' => 'tbd',
                    'location' => null,
                    'description' => null,
                    'start_time' => $twoWeeksStart,
                    'end_time' => $twoWeeksStart->copy()->addHours(2),
                    'time_slot_label' => '1/2',
                    'is_recurring' => true,
                    'meeting_number' => 10,
                    'remind_before_minutes' => 30,
                ]);

                $todayAfternoon = now('Asia/Jakarta')->setTime(13, 0)->utc();
                Schedule::create([
                    'class_id' => $sainsData->id,
                    'created_by' => $rizky->id,
                    'title' => 'Praktikum Eksplorasi Data (EDA)',
                    'category' => 'praktikum',
                    'delivery_mode' => 'offline',
                    'location' => 'Lab Terpadu Lt.3',
                    'description' => 'Visualisasi distribusi fitur dan korelasi menggunakan Python.',
                    'start_time' => $todayAfternoon,
                    'end_time' => $todayAfternoon->copy()->addMinutes(150),
                    'time_slot_label' => '6/7/8',
                    'is_recurring' => true,
                    'meeting_number' => 8,
                    'remind_before_minutes' => 30,
                ]);
            }

            if ($sbd->tasks()->count() === 0) {
                $erdTask = Task::create([
                    'class_id' => $sbd->id,
                    'created_by' => $jennifer->id,
                    'title' => 'Analisis ERD Sistem Perpustakaan Kampus',
                    'description' => 'Buat diagram ERD lengkap beserta kardinalitas dan pemetaan skema relasional.',
                    'due_date' => now('Asia/Jakarta')->addDays(2)->setTime(23, 59)->utc(),
                    'remind_h24' => true,
                    'remind_h3' => true,
                ]);
                $erdTask->attachments()->create([
                    'uploaded_by' => $jennifer->id,
                    'title' => 'Folder Pengumpulan Tugas',
                    'attachment_type' => 'link',
                    'file_format' => 'LINK',
                    'external_url' => 'https://drive.google.com/drive/folders/erd-perpustakaan',
                    'created_at' => now(),
                ]);

                DB::table('task_completions')->updateOrInsert(
                    ['task_id' => $erdTask->id, 'user_id' => $rizky->id],
                    [
                        'status' => 'done',
                        'personal_note' => 'Sudah dikumpulkan ke folder kelas.',
                        'started_at' => now()->subDay(),
                        'completed_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                DB::table('task_completions')->updateOrInsert(
                    ['task_id' => $erdTask->id, 'user_id' => $jennifer->id],
                    [
                        'status' => 'in_progress',
                        'personal_note' => 'Sedang memvalidasi relasi peminjaman buku.',
                        'started_at' => now()->subHours(3),
                        'completed_at' => null,
                        'updated_at' => now(),
                    ]
                );
            }

            $workspace = Workspace::firstOrCreate(
                ['class_id' => $sainsData->id, 'name' => 'Kelompok 6 — Proyek Prediksi Kelulusan'],
                [
                    'created_by' => $jennifer->id,
                    'description' => 'Pemodelan klasifikasi kelulusan mahasiswa menggunakan dataset akademik.',
                    'due_date' => now('Asia/Jakarta')->addDays(14)->setTime(23, 59)->utc(),
                    'is_private' => true,
                ]
            );

            WorkspaceMember::firstOrCreate(
                ['workspace_id' => $workspace->id, 'user_id' => $jennifer->id],
                ['role' => 'leader', 'joined_at' => now()]
            );

            foreach ([$rizky, $aulia, $dimas] as $member) {
                WorkspaceMember::firstOrCreate(
                    ['workspace_id' => $workspace->id, 'user_id' => $member->id],
                    ['role' => 'member', 'joined_at' => now()]
                );
            }

            if ($workspace->tasks()->count() === 0) {
                WorkspaceTask::create([
                    'workspace_id' => $workspace->id,
                    'assignee_id' => $jennifer->id,
                    'created_by' => $jennifer->id,
                    'title' => 'Perancangan Pipeline Preprocessing',
                    'description' => 'Menyiapkan skrip pembersihan data nilai dan kehadiran.',
                    'due_date' => now()->addDays(5),
                    'weight' => 5,
                    'status' => 'Done',
                    'completed_at' => now()->subDay(),
                ]);

                WorkspaceTask::create([
                    'workspace_id' => $workspace->id,
                    'assignee_id' => $rizky->id,
                    'created_by' => $jennifer->id,
                    'title' => 'Eksplorasi & Pelabelan Data',
                    'description' => 'Visualisasi korelasi fitur dan handling missing values.',
                    'due_date' => now()->addDays(6),
                    'weight' => 4,
                    'status' => 'Done',
                    'completed_at' => now()->subHours(5),
                ]);

                $colabTask = WorkspaceTask::create([
                    'workspace_id' => $workspace->id,
                    'assignee_id' => $dimas->id,
                    'created_by' => $jennifer->id,
                    'title' => 'Training Model Random Forest & Evaluasi',
                    'description' => 'Bandingkan akurasi Random Forest dan Decision Tree.',
                    'due_date' => now()->addDays(8),
                    'weight' => 4,
                    'status' => 'In Progress',
                ]);
                $colabTask->attachments()->create([
                    'uploaded_by' => $jennifer->id,
                    'title' => 'Notebook Colab',
                    'attachment_type' => 'link',
                    'file_format' => 'LINK',
                    'external_url' => 'https://colab.research.google.com/drive/academate-demo',
                    'created_at' => now(),
                ]);

                WorkspaceTask::create([
                    'workspace_id' => $workspace->id,
                    'assignee_id' => $aulia->id,
                    'created_by' => $jennifer->id,
                    'title' => 'Penyusunan Laporan Akhir Kelompok',
                    'description' => 'Merangkum hasil evaluasi dan kesimpulan.',
                    'due_date' => now()->addDays(11),
                    'weight' => 3,
                    'status' => 'To Do',
                ]);
            }

            if (Note::count() === 0) {
                $sharedNote = Note::create([
                    'user_id' => $jennifer->id,
                    'class_id' => $sbd->id,
                    'category_label' => 'Pertemuan 8',
                    'title' => 'Rangkuman Normalisasi 1NF, 2NF, 3NF & BCNF',
                    'content' => "# Normalisasi Basis Data\n\n- **1NF**: Atribut atomik, tidak ada grup berulang.\n- **2NF**: Bebas dependensi parsial terhadap primary key komposit.\n- **3NF**: Bebas dependensi transitif.",
                    'is_shared' => true,
                ]);
                $sharedNote->checklists()->createMany([
                    ['content' => 'Pahami perbedaan 2NF dan 3NF', 'is_checked' => true, 'sort_order' => 0],
                    ['content' => 'Kerjakan latihan soal halaman 14', 'is_checked' => false, 'sort_order' => 1],
                ]);

                Note::create([
                    'user_id' => $jennifer->id,
                    'class_id' => $sainsData->id,
                    'category_label' => 'Semester Ganjil',
                    'title' => 'Catatan Eksperimen Klasifikasi Kelulusan',
                    'content' => "Gunakan stratified k-fold cross validation agar distribusi kelas tetap seimbang.",
                    'is_shared' => false,
                ]);
            }

            if (Notification::count() === 0) {
                Notification::insert([
                    [
                        'user_id' => $jennifer->id,
                        'category' => 'tenggat',
                        'title' => 'Pengingat Tenggat: Analisis ERD Sistem Perpustakaan Kampus',
                        'message' => 'Sistem Basis Data (3KA04) • Tenggat 2 hari lagi pukul 23:59 WIB',
                        'notifiable_type' => 'Task',
                        'notifiable_id' => 1,
                        'is_read' => false,
                        'created_at' => now()->subMinutes(15),
                    ],
                    [
                        'user_id' => $jennifer->id,
                        'category' => 'kelompok',
                        'title' => 'Rizky Pratama menyelesaikan tugas di Kelompok 6',
                        'message' => 'Eksplorasi & Pelabelan Data dipindahkan ke Selesai',
                        'notifiable_type' => 'WorkspaceTask',
                        'notifiable_id' => 2,
                        'is_read' => false,
                        'created_at' => now()->subMinutes(45),
                    ],
                ]);
            }
        });
    }
}

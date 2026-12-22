<?php

namespace Tests\Feature;

use App\Filament\Pages\TrashCenter;
use App\Models\Departemen;
use App\Models\IntegrationLog;
use App\Models\Interview;
use App\Models\Karyawan;
use App\Models\Lamaran;
use App\Models\NewsPost;
use App\Models\Offering;
use App\Models\Onboarding;
use App\Models\RecruitmentNeed;
use App\Models\RecruitmentSource;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\CandidateImportService;
use App\Services\DataRetentionService;
use App\Services\GeminiAnalysisService;
use App\Services\KandidatAccountImportExportService;
use App\Services\RecruitmentNeedImportExportService;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RecruitmentExpansionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'HR Admin',
            'email' => 'hr-expansion@donlim.test',
        ]);
        $this->admin->assignRole('Super Admin');
    }

    public function test_all_new_admin_resources_and_pages_render_ok(): void
    {
        $routes = [
            '/admin/kebutuhan-rekrutmen',
            '/admin/sumber-rekrutmen',
            '/admin/interviews',
            '/admin/offerings',
            '/admin/onboardings',
            '/admin/berita',
            '/admin/recruitment-pipeline',
            '/admin/analisis-operasional',
            '/admin/pengaturan-sistem',
            '/admin/trash',
            '/admin/panduan-hr',
            '/admin/lamarans',
            '/admin/lowongans',
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertOk();
        }
    }

    public function test_candidate_import_service_imports_excel_and_skips_duplicates(): void
    {
        $service = app(CandidateImportService::class);
        $spreadsheet = $service->buildTemplate();
        $tmpPath = storage_path('app/test-candidate-import.xlsx');
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            $first = $service->import($tmpPath, $this->admin->id);
            $this->assertSame(1, $first['inserted']);
            $this->assertSame(0, $first['duplicates']);
            $this->assertEmpty($first['errors']);

            $lamaran = Lamaran::where('nik', '3321010101990001')->first();
            $this->assertNotNull($lamaran);
            $this->assertSame('Andi Saputra', $lamaran->nama_lengkap);
            $this->assertSame($this->admin->id, $lamaran->pic_user_id);

            $second = $service->import($tmpPath, $this->admin->id);
            $this->assertSame(0, $second['inserted']);
            $this->assertSame(1, $second['duplicates']);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_interview_auto_averages_scores_and_offering_generates_pdf(): void
    {
        $dept = Departemen::firstOrCreate(['nama' => 'Produksi']);
        $source = RecruitmentSource::first();

        $lamaran = Lamaran::create([
            'posisi' => 'Operator Produksi',
            'nama_lengkap' => 'Budi Santoso',
            'nik' => '3321010202990002',
            'no_hp' => '081234560001',
            'email' => 'budi.santoso@example.com',
            'domisili' => 'Demak',
            'pendidikan' => 'SMK',
            'status' => 'interview',
            'recruitment_source_id' => $source?->id,
            'sumber_rekrutmen' => $source?->name,
            'pic_user_id' => $this->admin->id,
        ]);

        $interview = Interview::create([
            'lamaran_id' => $lamaran->id,
            'interviewer_user_id' => $this->admin->id,
            'tahap' => 'Interview HR',
            'mode' => 'onsite',
            'scheduled_at' => now()->addDay(),
            'status' => 'completed',
            'skor_teknis' => 80,
            'skor_komunikasi' => 90,
            'skor_sikap' => 85,
            'rekomendasi' => 'disarankan',
        ]);

        $this->assertEquals(85.0, (float) $interview->skor_total);

        $offering = Offering::create([
            'lamaran_id' => $lamaran->id,
            'departemen_id' => $dept->id,
            'posisi' => 'Operator Produksi',
            'tipe_kontrak' => 'PKWT 1 Tahun',
            'gaji_pokok' => 4500000,
            'tunjangan' => 500000,
            'tanggal_offering' => now()->toDateString(),
            'tanggal_mulai_kerja' => now()->addDays(14)->toDateString(),
            'batas_konfirmasi' => now()->addDays(5)->toDateString(),
            'status' => 'sent',
        ]);

        $this->assertNotEmpty($offering->kode_offering);
        $this->assertEquals(5000000.0, (float) $offering->total_kompensasi);

        $pdfRes = $this->actingAs($this->admin)->get(route('admin.offerings.pdf', $offering));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('content-type', 'application/pdf');

        $listPdfRes = $this->actingAs($this->admin)->get(route('admin.offerings.export-pdf'));
        $listPdfRes->assertOk();
        $listPdfRes->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->admin)->get('/admin/interviews')->assertOk()->assertSee('SCHEDULED');
        $this->actingAs($this->admin)->get('/admin/interviews/create')->assertOk();
        $this->actingAs($this->admin)->get("/admin/interviews/{$interview->id}/edit")->assertOk();
        $this->actingAs($this->admin)->get('/admin/offerings')->assertOk()->assertSee('SENT');
        $this->actingAs($this->admin)->get('/admin/offerings/create')->assertOk();
        $this->actingAs($this->admin)->get("/admin/offerings/{$offering->id}/edit")->assertOk();
    }

    public function test_accepting_lamaran_creates_karyawan_and_onboarding_checklist(): void
    {
        $lamaran = Lamaran::create([
            'posisi' => 'QC Inspector',
            'nama_lengkap' => 'Siti Rahma',
            'nik' => '3321010303990003',
            'no_hp' => '081234560002',
            'email' => 'siti.rahma@example.com',
            'domisili' => 'Semarang',
            'pendidikan' => 'D3',
            'status' => 'offering',
            'pic_user_id' => $this->admin->id,
        ]);

        $lamaran->update(['status' => 'accepted']);

        $this->assertTrue(Karyawan::where('nik', 'like', '%')->whereHas('user', fn ($q) => $q->where('email', 'siti.rahma@example.com'))->exists());

        $onboarding = Onboarding::where('lamaran_id', $lamaran->id)->first();
        $this->assertNotNull($onboarding);
        $this->assertSame(0, (int) $onboarding->progress_percent);
        $this->assertSame('belum_mulai', $onboarding->status);

        $onboarding->update(['status' => 'selesai']);
        $onboarding->refresh();

        $this->assertSame(100, (int) $onboarding->progress_percent);
        $this->assertSame('selesai', $onboarding->status);
    }

    public function test_system_settings_encryption_gemini_analysis_retention_and_trash_restore(): void
    {
        SystemSetting::setValue('gemini_api_key', 'AIzaSyTestSecretKey12345', 'integrations', 'Secret Gemini API Key', true);

        $rawValue = DB::table('system_settings')->where('key', 'gemini_api_key')->value('value');
        $this->assertNotSame('AIzaSyTestSecretKey12345', $rawValue);
        $this->assertSame('AIzaSyTestSecretKey12345', SystemSetting::getValue('gemini_api_key'));
        $this->assertTrue(SystemSetting::hasSecret('gemini_api_key'));

        // Clear key to verify local deterministic analysis + IntegrationLog creation
        SystemSetting::setValue('gemini_api_key', '', 'integrations', 'Secret Gemini API Key', true);
        $analysis = app(GeminiAnalysisService::class)->generateOperationalInsight('Ringkas funnel');
        $this->assertSame('local', $analysis['mode']);
        $this->assertStringContainsString('Ringkasan Operasional HR', $analysis['summary']);
        $this->assertTrue(IntegrationLog::where('channel', 'gemini')->exists());

        // Create an old rejected Lamaran, run DataRetentionService, then restore via TrashCenter
        $oldLamaran = Lamaran::create([
            'posisi' => 'Admin Gudang',
            'nama_lengkap' => 'Pelamar Lama',
            'nik' => '3321010404990004',
            'no_hp' => '081234560003',
            'email' => 'pelamar.lama@example.com',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA',
            'status' => 'rejected',
        ]);
        DB::table('lamarans')->where('id', $oldLamaran->id)->update(['updated_at' => now()->subDays(400)]);

        $retention = app(DataRetentionService::class)->runCleanup(365);
        $this->assertSame(1, $retention['archived_lamarans']);
        $this->assertSoftDeleted('lamarans', ['id' => $oldLamaran->id]);

        Livewire::actingAs($this->admin)
            ->test(TrashCenter::class)
            ->set('module', 'lamarans')
            ->call('restoreItem', 'lamarans', $oldLamaran->id);

        $this->assertNotSoftDeleted('lamarans', ['id' => $oldLamaran->id]);
    }

    public function test_news_post_slug_and_recruitment_need_code_generation(): void
    {
        $need = RecruitmentNeed::create([
            'posisi' => 'Teknisi Moulding',
            'jumlah_kebutuhan' => 3,
            'prioritas' => 'high',
            'status' => 'open',
        ]);
        $this->assertStringStartsWith('MRF-', $need->kode_kebutuhan);

        $post1 = NewsPost::create([
            'title' => 'Rekrutmen Akbar Donlim Demak',
            'category' => 'Rekrutmen',
            'content' => 'PT Donlim membuka lowongan produksi.',
            'is_published' => true,
        ]);
        $post2 = NewsPost::create([
            'title' => 'Rekrutmen Akbar Donlim Demak',
            'category' => 'Rekrutmen',
            'content' => 'Batch kedua.',
            'is_published' => true,
        ]);

        $this->assertSame('rekrutmen-akbar-donlim-demak', $post1->slug);
        $this->assertSame('rekrutmen-akbar-donlim-demak-1', $post2->slug);
    }

    public function test_candidate_extended_profile_fields_persist_via_api(): void
    {
        Storage::fake('public');

        $candidateUser = User::factory()->create([
            'name' => 'Rina Kartika',
            'email' => 'rina.kartika@example.com',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->post("/api/v1/recruitment/kandidat/{$candidateUser->id}", [
            'name' => 'Rina Kartika',
            'nik' => '3321010505990005',
            'no_hp' => '081234567899',
            'sumber_rekrutmen' => 'JobStreet',
            'jenis_kelamin' => 'Perempuan',
            'tempat_lahir' => 'Demak',
            'tanggal_lahir' => '1999-05-05',
            'status_pernikahan' => 'Belum Menikah',
            'kontak_darurat' => 'Ibu Sari - 081299998888',
            'ketersediaan_mulai_bekerja' => 'Segera',
            'kesediaan_kerja_shift' => 'Bersedia',
            'ketersediaan_relokasi' => 'Bersedia jika diperlukan',
            'sim' => 'SIM C',
            'organisasi' => 'BEM Teknik',
            'prestasi' => 'Juara 1 LKS',
            'pengalaman_proyek' => 'Otomasi lini perakitan',
            'domisili_sama_ktp' => '1',
            'alamat_ktp' => json_encode([
                'jalan' => 'Jl. Sultan Fatah No. 12',
                'kelurahan' => 'Bintoro',
                'kecamatan' => 'Demak',
                'kota' => 'Demak',
                'provinsi' => 'Jawa Tengah',
                'kode_pos' => '59511',
            ]),
            'riwayat_pendidikan' => json_encode([
                [
                    'tingkat' => 'S1',
                    'institusi' => 'UNDIP',
                    'jurusan' => 'Teknik Industri',
                    'tahun_mulai' => '2017',
                    'tahun_selesai' => '2021',
                    'nilai' => '3.72',
                    'keterangan' => 'Cum Laude',
                ],
            ]),
            'riwayat_pekerjaan' => json_encode([
                [
                    'perusahaan' => 'PT Maju Jaya',
                    'posisi' => 'QC Staff',
                    'tahun_mulai' => '2021',
                    'tahun_selesai' => '2024',
                    'deskripsi' => 'Inspeksi kualitas produk',
                ],
            ]),
            'keahlian' => json_encode([['nama' => 'Excel', 'tingkat' => 'Mahir', 'keterangan' => 'Pivot & Macro']]),
            'keahlian_files' => [0 => UploadedFile::fake()->create('excel-bukti.pdf', 120, 'application/pdf')],
            'bahasa' => json_encode([['bahasa' => 'Inggris', 'tingkat' => 'Fasih', 'keterangan' => 'TOEFL 550']]),
            'bahasa_files' => [0 => UploadedFile::fake()->create('toefl.pdf', 100, 'application/pdf')],
            'sertifikasi' => json_encode([['nama' => 'Ahli K3 Umum', 'penerbit' => 'Kemnaker', 'tahun' => '2023', 'keterangan' => 'Aktif']]),
            'sertifikasi_files' => [0 => UploadedFile::fake()->create('k3-umum.pdf', 150, 'application/pdf')],
            'pelatihan' => json_encode([['nama' => 'ISO 9001', 'penyelenggara' => 'SAI Global', 'tahun' => '2023', 'keterangan' => 'Selesai']]),
            'pelatihan_files' => [0 => UploadedFile::fake()->create('iso-9001.pdf', 130, 'application/pdf')],
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.sumber_rekrutmen', 'JobStreet');
        $response->assertJsonPath('data.jenis_kelamin', 'Perempuan');
        $response->assertJsonPath('data.alamat_ktp.kota', 'Demak');
        $response->assertJsonPath('data.alamat_domisili.kota', 'Demak');
        $response->assertJsonPath('data.riwayat_pendidikan.0.institusi', 'UNDIP');
        $response->assertJsonPath('data.keahlian.0.nama', 'Excel');
        $response->assertJsonPath('data.keahlian.0.file_name', 'excel-bukti.pdf');
        $response->assertJsonPath('data.bahasa.0.file_name', 'toefl.pdf');
        $response->assertJsonPath('data.sertifikasi.0.file_name', 'k3-umum.pdf');
        $response->assertJsonPath('data.pelatihan.0.file_name', 'iso-9001.pdf');

        Storage::disk('public')->assertExists($response->json('data.keahlian.0.file_path'));
        Storage::disk('public')->assertExists($response->json('data.bahasa.0.file_path'));
        Storage::disk('public')->assertExists($response->json('data.sertifikasi.0.file_path'));
        Storage::disk('public')->assertExists($response->json('data.pelatihan.0.file_path'));

        $overview = $this->actingAs($this->admin, 'sanctum')->get('/api/v1/recruitment/candidate-overview?nik=3321010505990005');
        $overview->assertOk();
        $overview->assertJsonPath('data.profile.tempat_lahir', 'Demak');
        $overview->assertJsonPath('data.profile.sertifikasi.0.nama', 'Ahli K3 Umum');
        $overview->assertJsonPath('data.profile.pelatihan.0.nama', 'ISO 9001');
        $this->assertNotEmpty($overview->json('data.profile.sertifikasi.0.file_url'));
    }

    public function test_recruitment_need_import_and_export_excel(): void
    {
        $service = app(RecruitmentNeedImportExportService::class);
        $template = $service->buildTemplate();
        $tmpPath = storage_path('app/test-recruitment-needs.xlsx');
        (new Xlsx($template))->save($tmpPath);

        try {
            $result = $service->import($tmpPath);
            $this->assertSame(1, $result['inserted']);
            $this->assertEmpty($result['errors']);

            $need = RecruitmentNeed::where('posisi', 'Operator Produksi')->first();
            $this->assertNotNull($need);
            $this->assertSame('Produksi', $need->departemen_nama);
            $this->assertSame(5, $need->jumlah_dibutuhkan);
            $this->assertSame(5, $need->kekurangan);
            $this->assertSame('Budi Santoso', $need->manager_perekrutan);
            $this->assertSame('Setuju', $need->persetujuan_kepala_unit);

            $exportSheet = $service->buildExport()->getActiveSheet();
            $this->assertSame('Status', $exportSheet->getCell('A1')->getValue());
            $this->assertSame('Operator Produksi', $exportSheet->getCell('D2')->getValue());
            $this->assertSame('Operasional produksi harian lini A', $exportSheet->getCell('AH2')->getValue());

            $this->actingAs($this->admin)->get('/admin/kebutuhan-rekrutmen/create')->assertOk();
            $this->actingAs($this->admin)->get("/admin/kebutuhan-rekrutmen/{$need->id}/edit")->assertOk();
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_kandidat_account_import_and_export_excel(): void
    {
        $this->actingAs($this->admin)->get('/admin/kandidats')->assertOk();

        $service = app(KandidatAccountImportExportService::class);
        $template = $service->buildTemplate();
        $tmpPath = storage_path('app/test-kandidat-accounts.xlsx');
        (new Xlsx($template))->save($tmpPath);

        try {
            $first = $service->import($tmpPath);
            $this->assertSame(1, $first['inserted']);
            $this->assertSame(0, $first['duplicates']);
            $this->assertEmpty($first['errors']);

            $kandidat = \App\Models\Kandidat::with('user')->where('nik', '3321010101990009')->first();
            $this->assertNotNull($kandidat);
            $this->assertSame('Dewi Lestari', $kandidat->user?->name);
            $this->assertSame('dewi.lestari@example.com', $kandidat->user?->email);
            $this->assertTrue($kandidat->user?->hasRole('Kandidat'));

            $second = $service->import($tmpPath);
            $this->assertSame(0, $second['inserted']);
            $this->assertSame(1, $second['duplicates']);

            $exportSheet = $service->buildExport()->getActiveSheet();
            $this->assertSame('Nama Lengkap', $exportSheet->getCell('B1')->getValue());
            $this->assertSame('Dewi Lestari', $exportSheet->getCell('B2')->getValue());
            $this->assertSame('3321010101990009', $exportSheet->getCell('D2')->getValue());
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_admin_chat_page_and_api_work_properly(): void
    {
        Storage::fake('public');

        // 1. Halaman Filament /admin/chat & floating widget di /admin dapat diakses admin
        $this->actingAs($this->admin)->get('/admin/chat')->assertOk();
        $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('admin-chat-widget-root');
        $this->actingAs($this->admin)->getJson('/admin/chat-api/unread-count')
            ->assertOk()
            ->assertJsonStructure(['unread_count']);

        // 2. Bootstrap awal kosong tanpa channel bawaan
        $bootstrap = $this->actingAs($this->admin)->getJson('/admin/chat-api/bootstrap');
        $bootstrap->assertOk()
            ->assertJsonPath('canCreateChannel', true)
            ->assertJsonCount(0, 'rooms');

        // 3. Membuat channel baru
        $channelResponse = $this->actingAs($this->admin)->postJson('/admin/chat-api/channels', [
            'name' => 'Koordinasi Onboarding',
            'description' => 'Diskusi onboarding karyawan baru',
        ]);
        $channelResponse->assertCreated();
        $newRoomId = $channelResponse->json('roomId');
        $this->assertNotNull($newRoomId);

        // 4. Mengirim pesan teks + lampiran file PDF & XLSX lalu mengunduhnya via route attachment
        $file = \Illuminate\Http\UploadedFile::fake()->create('memo-hr.pdf', 120, 'application/pdf');
        $sendResponse = $this->actingAs($this->admin)->post('/admin/chat-api/rooms/' . $newRoomId . '/messages', [
            'body' => 'Halo tim HR, mohon cek dokumen ini.',
            'attachment' => $file,
        ]);
        $sendResponse->assertCreated()
            ->assertJsonPath('message.body', 'Halo tim HR, mohon cek dokumen ini.')
            ->assertJsonPath('message.attachment_name', 'memo-hr.pdf');

        $xlsxFile = \Illuminate\Http\UploadedFile::fake()->create(
            'rekap-kandidat.xlsx',
            100,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $xlsxResponse = $this->actingAs($this->admin)->post('/admin/chat-api/rooms/' . $newRoomId . '/messages', [
            'attachment' => $xlsxFile,
        ]);
        $xlsxResponse->assertCreated()
            ->assertJsonPath('message.attachment_name', 'rekap-kandidat.xlsx');

        $attachmentUrl = $xlsxResponse->json('message.attachment_url');
        $this->assertStringContainsString('/admin/chat-api/messages/', $attachmentUrl);
        $download = $this->actingAs($this->admin)->get($attachmentUrl);
        $download->assertOk();
        $this->assertStringContainsString('rekap-kandidat.xlsx', (string) $download->headers->get('content-disposition'));

        // Uji endpoint pratinjau Excel (.xlsx asli)
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'Nama')->setCellValue('B1', 'Posisi');
        $spreadsheet->getActiveSheet()->setCellValue('A2', 'Budi')->setCellValue('B2', 'Operator');
        $tmpXlsx = storage_path('app/test-chat-preview.xlsx');
        (new Xlsx($spreadsheet))->save($tmpXlsx);
        try {
            $realXlsx = new \Illuminate\Http\UploadedFile(
                $tmpXlsx,
                'data-kandidat.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );
            $realRes = $this->actingAs($this->admin)->post('/admin/chat-api/rooms/' . $newRoomId . '/messages', [
                'attachment' => $realXlsx,
            ])->assertCreated();

            $previewUrl = $realRes->json('message.preview_url');
            $this->actingAs($this->admin)->getJson($previewUrl)
                ->assertOk()
                ->assertJsonPath('type', 'spreadsheet')
                ->assertJsonPath('rows.0.0', 'Nama')
                ->assertJsonPath('rows.1.1', 'Operator');
        } finally {
            @unlink($tmpXlsx);
        }

        // 5. Membuat DM harus mengetahui nomor karyawan (NIK) lalu tersimpan di daftar room
        $this->actingAs($this->admin)->postJson('/admin/chat-api/dm', [
            'nik' => 'NIK-TIDAK-ADA',
        ])->assertStatus(422);

        $peer = User::factory()->create(['name' => 'HR Officer', 'email' => 'hrofficer@example.com']);
        \App\Models\Karyawan::create([
            'user_id' => $peer->id,
            'nik' => 'KRY-CHAT-01',
            'posisi' => 'HR Officer',
        ]);

        $dmResponse = $this->actingAs($this->admin)->postJson('/admin/chat-api/dm', [
            'nik' => 'KRY-CHAT-01',
        ]);
        $dmResponse->assertOk();
        $dmRoomId = $dmResponse->json('roomId');
        $this->assertNotNull($dmRoomId);

        // Pastikan DM tersimpan saat bootstrap berikutnya
        $afterBootstrap = $this->actingAs($this->admin)->getJson('/admin/chat-api/bootstrap')->assertOk();
        $savedDm = collect($afterBootstrap->json('rooms'))->firstWhere('id', $dmRoomId);
        $this->assertNotNull($savedDm);
        $this->assertSame('HR Officer', $savedDm['name']);
        $this->assertStringContainsString('KRY-CHAT-01', $savedDm['description']);

        // 6. Fitur WA pada pesan: Balas, Reaksi, Bintang, Sematkan, Teruskan, Balas Pribadi, Hapus
        $msgId = $sendResponse->json('message.id');

        // Balas (Reply)
        $replyRes = $this->actingAs($this->admin)->postJson('/admin/chat-api/rooms/' . $newRoomId . '/messages', [
            'body' => 'Siap, sudah dicek.',
            'reply_to_id' => $msgId,
        ])->assertCreated();
        $this->assertSame($msgId, $replyRes->json('message.reply_to.id'));

        // Reaksi emoji
        $reactRes = $this->actingAs($this->admin)->postJson("/admin/chat-api/messages/{$msgId}/react", [
            'emoji' => '👍',
        ])->assertOk();
        $this->assertSame('👍', $reactRes->json('message.reactions.0.emoji'));
        $this->assertSame(1, $reactRes->json('message.reactions.0.count'));

        // Beri bintang & Sematkan
        $this->actingAs($this->admin)->postJson("/admin/chat-api/messages/{$msgId}/star")
            ->assertOk()->assertJsonPath('message.is_starred', true);
        $this->actingAs($this->admin)->postJson("/admin/chat-api/messages/{$msgId}/pin")
            ->assertOk()->assertJsonPath('message.is_pinned', true);

        // Teruskan ke DM room
        $this->actingAs($this->admin)->postJson("/admin/chat-api/messages/{$msgId}/forward", [
            'target_room_ids' => [$dmRoomId],
        ])->assertOk()->assertJsonPath('forwarded', 1);

        // Balas Secara Pribadi dari pesan peer
        $peer->givePermissionTo('view_admin_chat');
        $peerMsg = $this->actingAs($peer)->postJson('/admin/chat-api/rooms/' . $newRoomId . '/messages', [
            'body' => 'Tolong review kandidat ini.',
        ])->assertCreated();

        // Lawan chat melakukan polling dengan after_id -> tetap mendapat sinkronisasi reaksi & sematan pada pesan lama
        $peerPoll = $this->actingAs($peer)->getJson("/admin/chat-api/rooms/{$newRoomId}/messages?after_id=" . $peerMsg->json('message.id'))
            ->assertOk();
        $this->assertSame('👍', $peerPoll->json("sync.items.{$msgId}.reactions.0.emoji"));
        $this->assertFalse($peerPoll->json("sync.items.{$msgId}.reactions.0.mine"));
        $this->assertTrue($peerPoll->json("sync.items.{$msgId}.is_pinned"));
        $this->actingAs($this->admin)->postJson('/admin/chat-api/messages/' . $peerMsg->json('message.id') . '/reply-privately')
            ->assertOk()
            ->assertJsonPath('replyTo.body', 'Tolong review kandidat ini.');

        // Hapus pesan sendiri
        $this->actingAs($this->admin)->deleteJson("/admin/chat-api/messages/{$msgId}")
            ->assertOk()->assertJsonPath('deleted', true);

        // 6b. Mengirim 3 file sekaligus (attachments[]) tidak saling menimpa
        $multiFiles = [
            \Illuminate\Http\UploadedFile::fake()->create('dokumen-1.pdf', 50, 'application/pdf'),
            \Illuminate\Http\UploadedFile::fake()->create('dokumen-2.pdf', 60, 'application/pdf'),
            \Illuminate\Http\UploadedFile::fake()->create('dokumen-3.xlsx', 70, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ];
        $multiRes = $this->actingAs($this->admin)->post('/admin/chat-api/rooms/' . $newRoomId . '/messages', [
            'body' => 'Ini 3 dokumen sekaligus',
            'attachments' => $multiFiles,
        ])->assertCreated();
        $multiRes->assertJsonCount(3, 'messages')
            ->assertJsonPath('messages.0.attachment_name', 'dokumen-1.pdf')
            ->assertJsonPath('messages.1.attachment_name', 'dokumen-2.pdf')
            ->assertJsonPath('messages.2.attachment_name', 'dokumen-3.xlsx');

        // 7. User tanpa permission view_admin_chat ditolak (403)
        $unauthorized = User::factory()->create();
        $this->actingAs($unauthorized)->getJson('/admin/chat-api/bootstrap')->assertForbidden();
    }

    public function test_candidate_otp_registration_and_google_auth_endpoints(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        // 1. Request OTP registrasi kandidat
        $otpRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/recruitment/kandidat/register/request-otp', [
            'name' => 'Siti Aminah',
            'nik' => '3321010101990077',
            'email' => 'siti.aminah@example.com',
            'no_hp' => '081234567890',
            'password' => 'password123',
        ])->assertOk();

        $otpRes->assertJsonPath('email', 'siti.aminah@example.com');

        $sentCode = null;
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\CandidateOtpMail::class, function ($mail) use (&$sentCode) {
            $sentCode = $mail->code;
            return $mail->hasTo('siti.aminah@example.com');
        });
        $this->assertNotNull($sentCode);
        $this->assertSame(6, strlen($sentCode));

        // 2. OTP salah ditolak
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/recruitment/kandidat/register/verify-otp', [
            'email' => 'siti.aminah@example.com',
            'code' => '000000',
        ])->assertStatus(422);

        // 3. OTP benar -> akun dibuat & email_verified_at terisi
        $verifyRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/recruitment/kandidat/register/verify-otp', [
            'email' => 'siti.aminah@example.com',
            'code' => $sentCode,
        ])->assertCreated();
        $verifyRes->assertJsonPath('data.email', 'siti.aminah@example.com');

        $user = User::where('email', 'siti.aminah@example.com')->first();
        $this->assertNotNull($user?->email_verified_at);

        // 4. Google Auth pertama kali tanpa NIK -> minta verifikasi OTP dulu sebelum isi NIK & No. HP
        $googleFirst = $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/recruitment/kandidat/google-auth', [
            'google_id' => 'google-uid-999',
            'email' => 'andi.google@example.com',
            'name' => 'Andi Google',
        ])->assertOk();
        $googleFirst->assertJsonPath('needs_otp_verification', true)
            ->assertJsonPath('needs_registration_details', true);

        $googleOtp = null;
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\CandidateOtpMail::class, function ($mail) use (&$googleOtp) {
            if ($mail->hasTo('andi.google@example.com')) {
                $googleOtp = $mail->code;
                return true;
            }
            return false;
        });
        $this->assertNotNull($googleOtp);

        // Verifikasi OTP Google dulu
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/recruitment/kandidat/google-auth/verify-otp', [
            'email' => 'andi.google@example.com',
            'code' => $googleOtp,
        ])->assertOk()->assertJsonPath('verified', true);

        // 5. Lengkapi NIK & No. HP -> akun dibuat & login berikutnya langsung masuk
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/recruitment/kandidat/google-auth', [
            'google_id' => 'google-uid-999',
            'email' => 'andi.google@example.com',
            'name' => 'Andi Google',
            'nik' => '3321010101990088',
            'no_hp' => '081299998888',
        ])->assertCreated()->assertJsonPath('data.email', 'andi.google@example.com');

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/v1/recruitment/kandidat/google-auth', [
            'google_id' => 'google-uid-999',
            'email' => 'andi.google@example.com',
            'name' => 'Andi Google',
        ])->assertOk()->assertJsonPath('data.nik', '3321010101990088');

        // 6. Session-check mengembalikan 200 saat aktif, dan 404 setelah akun kandidat dihapus dari admin
        $andiUser = User::with('kandidat')->where('email', 'andi.google@example.com')->first();
        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/recruitment/kandidat/session-check/{$andiUser->id}")
            ->assertOk()
            ->assertJsonPath('active', true);

        $andiUser->kandidat->delete(); // soft-delete dari portal admin
        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/v1/recruitment/kandidat/session-check/{$andiUser->id}")
            ->assertNotFound()
            ->assertJsonPath('active', false);
    }

    public function test_lamaran_and_interview_email_and_broadcast_service(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        // Halaman admin Lamaran & Interview tampil normal tanpa tombol WA lama
        $this->actingAs($this->admin)->get('/admin/lamarans')
            ->assertOk()
            ->assertDontSee('Kirim Token WA')
            ->assertDontSee('Kirim Interview WA')
            ->assertDontSee('Kirim MCU WA');

        $this->actingAs($this->admin)->get('/admin/interviews')->assertOk();

        $lamaran1 = Lamaran::create([
            'kode_registrasi' => 'DLM-BRC-001',
            'nama_lengkap' => 'Rina Kartika',
            'nik' => '3321010101990101',
            'email' => 'rina@example.com',
            'no_hp' => '081211112222',
            'domisili' => 'Semarang',
            'pendidikan' => 'S1',
            'pengalaman' => '2 tahun QC',
            'posisi' => 'QC Staff',
            'status' => 'interview',
        ]);

        $lamaran2 = Lamaran::create([
            'kode_registrasi' => 'DLM-BRC-002',
            'nama_lengkap' => 'Tanpa Email',
            'nik' => '3321010101990102',
            'email' => '',
            'no_hp' => '081233334444',
            'domisili' => 'Demak',
            'pendidikan' => 'SMA',
            'pengalaman' => 'Fresh Graduate',
            'posisi' => 'Operator',
            'status' => 'interview',
        ]);

        $interview = \App\Models\Interview::create([
            'lamaran_id' => $lamaran1->id,
            'interviewer_id' => $this->admin->id,
            'tahap' => 'HR Interview',
            'scheduled_at' => now()->addDays(2),
            'location_or_link' => 'https://meet.google.com/donlim-test',
            'status' => 'SCHEDULED',
        ]);

        $service = app(\App\Services\CandidateEmailService::class);

        // Broadcast pada koleksi lamaran (1 terkirim, 1 dilewati karena tanpa email)
        $summary = $service->sendBroadcast(
            records: [$lamaran1, $lamaran2],
            resolver: fn (Lamaran $r): array => [
                'email' => $r->email,
                'name' => $r->nama_lengkap,
                'vars' => \App\Services\CandidateEmailService::lamaranPlaceholders($r),
            ],
            subjectTemplate: 'Undangan Seleksi — {posisi}',
            bodyTemplate: 'Halo {nama}, kode {kode_registrasi} lolos tahap berikutnya.',
        );

        $this->assertSame(1, $summary['sent']);
        $this->assertSame(1, $summary['skipped']);
        $this->assertSame(0, $summary['failed']);

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\HrCandidateBroadcastMail::class, function ($mail) {
            return $mail->hasTo('rina@example.com')
                && $mail->subjectLine === 'Undangan Seleksi — QC Staff'
                && str_contains($mail->bodyText, 'Halo Rina Kartika, kode DLM-BRC-001');
        });

        // Kirim email single untuk jadwal interview
        $defaults = \App\Services\CandidateEmailService::defaultForInterview($interview);
        $single = $service->sendSingle(
            email: $lamaran1->email,
            name: $lamaran1->nama_lengkap,
            subject: $defaults['subject'],
            body: $defaults['body'],
            event: 'interview_email',
            actionUrl: $interview->location_or_link,
            actionLabel: 'Buka Link Meeting',
        );
        $this->assertTrue($single['ok']);
    }

    public function test_psikotes_template_seeder_imports_into_psikotes_without_touching_bank_soal(): void
    {
        $beforeSoalCount = \App\Models\Soal::count();

        $this->seed(\Database\Seeders\PsikotesTemplateSeeder::class);

        $this->assertSame($beforeSoalCount, \App\Models\Soal::count());

        $templates = \App\Models\Psikotes::where('nama_ujian', 'like', 'Psikotes %')->get();
        $this->assertCount(11, $templates);

        $managerial = $templates->firstWhere('nama_ujian', 'Psikotes Level Managerial');
        $this->assertNotNull($managerial);
        $this->assertSame(['standar'], $managerial->activeModules());
        $this->assertSame('Managerial', $managerial->posisi);
        $this->assertCount(50, $managerial->butir_soal);
        $this->assertSame(25, $managerial->durasi_menit);
        $this->assertIsInt($managerial->butir_soal[0]['jawaban_index']);
    }

    public function test_paket_psikotes_gabungan_stores_and_evaluates_all_four_modules(): void
    {
        $psikotes = \App\Models\Psikotes::create([
            'nama_ujian' => 'Paket Gabungan Operator Produksi',
            'tipe_ujian' => 'paket',
            'modules' => ['standar', 'disc', 'grafis', 'kraepelin'],
            'paket_config' => [
                'disc' => ['mode' => 'most_least', 'durasi_menit' => 10],
                'grafis' => ['durasi_menit' => 10, 'instruksi' => 'Gambar manusia utuh'],
            ],
            'kraepelin_config' => [
                'jumlah_kolom' => 10,
                'angka_per_kolom' => 15,
                'detik_per_kolom' => 15,
                'arah' => 'bawah_ke_atas',
            ],
            'jenis' => 'karyawan_baru',
            'durasi_menit' => 45,
            'butir_soal' => [
                [
                    'soal_id' => 1,
                    'tipe' => 'pg',
                    'bobot' => 10,
                    'pertanyaan' => '2 + 2 = ?',
                    'opsi' => ['3', '4', '5', '6'],
                    'jawaban_index' => 1,
                ],
            ],
        ]);

        $token = \App\Models\UjianToken::create([
            'psikotes_id' => $psikotes->id,
            'token' => 'PKT4MOD',
            'is_active' => true,
        ]);

        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);
        $admin = \App\Models\User::factory()->create();
        $admin->assignRole('Super Admin');
        \Laravel\Sanctum\Sanctum::actingAs($admin);

        $response = $this->postJson('/api/recruitment/psikotes/submit', [
            'psikotes_id' => $psikotes->id,
            'source_type' => 'psikotes',
            'token' => $token->token,
            'nama_ujian' => $psikotes->nama_ujian,
            'nama_peserta' => 'Budi Santoso',
            'nik' => '3201010101010009',
            'jawaban' => [1 => 1],
            'kraepelin_result' => [
                'total_dijawab' => 20,
                'total_benar' => 16,
                'total_salah' => 4,
                'akurasi' => 80,
                'rata_rata_per_kolom' => 2,
                'per_kolom' => [],
            ],
            'disc_result' => [
                'mode' => 'most_least',
                'scores' => ['D' => 8, 'I' => 4, 'S' => 2, 'C' => 6],
                'dominant' => 'D',
                'answers' => [],
            ],
            'grafis_result' => [
                'image_data' => 'data:image/png;base64,iVBORw0KGgo=',
                'profile' => ['nama_tokoh' => 'Andi', 'usia' => '25'],
            ],
        ]);

        $response->assertCreated();

        $hasil = \App\Models\HasilPsikotes::where('psikotes_id', $psikotes->id)->firstOrFail();
        $this->assertSame(90.0, (float) $hasil->nilai_otomatis);
        $this->assertSame('Menunggu Penilaian', $hasil->status);
        $this->assertSame('D', $hasil->hasil_disc['dominant']);
        $this->assertSame('Andi', $hasil->hasil_grafis['profile']['nama_tokoh']);
    }

    public function test_user_accounts_and_roles_are_scoped_by_role_for_non_super_admin(): void
    {
        $this->seed(\Database\Seeders\RoleAndPermissionSeeder::class);

        $hrRekrutmenRole = \App\Models\Role::firstOrCreate(['name' => 'hr_rekrutmen', 'guard_name' => 'web']);
        $hrRekrutmenRole->syncPermissions(['view_users', 'create_users', 'edit_users', 'delete_users', 'view_roles']);

        $hrKaryawanRole = \App\Models\Role::firstOrCreate(['name' => 'hr_karyawan', 'guard_name' => 'web']);
        $hrKaryawanRole->syncPermissions(['view_users']);

        $superAdminUser = \App\Models\User::factory()->create();
        $superAdminUser->assignRole('Super Admin');

        $hrRekrutmenActor = \App\Models\User::factory()->create();
        $hrRekrutmenActor->assignRole($hrRekrutmenRole);

        $hrRekrutmenPeer = \App\Models\User::factory()->create();
        $hrRekrutmenPeer->assignRole($hrRekrutmenRole);

        $hrKaryawanPeer = \App\Models\User::factory()->create();
        $hrKaryawanPeer->assignRole($hrKaryawanRole);

        // Super Admin melihat semua user dan semua role
        $this->actingAs($superAdminUser);
        $superAdminVisibleIds = \App\Filament\Resources\Users\UserResource::getEloquentQuery()->pluck('id')->all();
        $this->assertContains($hrRekrutmenActor->id, $superAdminVisibleIds);
        $this->assertContains($hrKaryawanPeer->id, $superAdminVisibleIds);
        $this->assertContains($superAdminUser->id, $superAdminVisibleIds);

        // hr_rekrutmen hanya melihat user dengan role hr_rekrutmen
        $this->actingAs($hrRekrutmenActor);
        $scopedVisibleIds = \App\Filament\Resources\Users\UserResource::getEloquentQuery()->pluck('id')->all();
        $this->assertContains($hrRekrutmenActor->id, $scopedVisibleIds);
        $this->assertContains($hrRekrutmenPeer->id, $scopedVisibleIds);
        $this->assertNotContains($superAdminUser->id, $scopedVisibleIds);
        $this->assertNotContains($hrKaryawanPeer->id, $scopedVisibleIds);

        // hr_rekrutmen hanya bisa memilih role hr_rekrutmen di dropdown (Super Admin & hr_karyawan tersembunyi)
        $manageableRoleIds = \App\Filament\Resources\Users\UserResource::manageableRoleIds($hrRekrutmenActor);
        $this->assertSame([(int) $hrRekrutmenRole->id], $manageableRoleIds);

        // Policy memblokir akses langsung ke Super Admin / divisi lain
        $this->assertFalse($hrRekrutmenActor->can('view', $superAdminUser));
        $this->assertFalse($hrRekrutmenActor->can('update', $hrKaryawanPeer));
        $this->assertTrue($hrRekrutmenActor->can('update', $hrRekrutmenPeer));

        // Role Super Admin & role divisi lain disembunyikan di Manajemen Peran untuk non-Super Admin
        $visibleRoles = \App\Filament\Resources\Roles\RoleResource::getEloquentQuery()->pluck('name')->all();
        $this->assertSame(['hr_rekrutmen'], $visibleRoles);
        $this->assertFalse($hrRekrutmenActor->can('view', $hrKaryawanRole));
        $this->assertFalse($hrRekrutmenActor->can('update', $hrKaryawanRole));

        // Permission matrix hanya menampilkan izin milik user yang login
        $allowedPermsForHrRekrutmen = \App\Support\PermissionDefinition::permissionNamesForUser($hrRekrutmenActor);
        $this->assertContains('view_users', $allowedPermsForHrRekrutmen);
        $this->assertNotContains('manage_system_settings', $allowedPermsForHrRekrutmen);
        $this->assertNotContains('delete_karyawans', $allowedPermsForHrRekrutmen);

        // Sub-role yang dibuat oleh hr_rekrutmen terlihat oleh hr_rekrutmen, tapi tidak oleh hr_karyawan
        $subRole = \App\Models\Role::create([
            'name' => 'staf_rekrutmen',
            'guard_name' => 'web',
            'created_by_user_id' => $hrRekrutmenActor->id,
        ]);
        $this->assertContains('staf_rekrutmen', \App\Filament\Resources\Roles\RoleResource::getEloquentQuery()->pluck('name')->all());
        $this->actingAs($hrKaryawanPeer);
        $this->assertNotContains('staf_rekrutmen', \App\Filament\Resources\Roles\RoleResource::getEloquentQuery()->pluck('name')->all());
    }

    public function test_google_auth_for_user_without_kandidat_profile_requests_otp_and_details(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $user = \App\Models\User::factory()->create([
            'email' => 'orphan-google@example.com',
        ]);

        \Laravel\Sanctum\Sanctum::actingAs($this->admin);

        $res = $this->postJson('/api/recruitment/kandidat/google-auth', [
            'google_id' => 'google-123456',
            'email' => 'orphan-google@example.com',
            'name' => 'Orphan Google',
        ]);

        $res->assertOk()
            ->assertJsonPath('needs_otp_verification', true)
            ->assertJsonPath('needs_registration_details', true);
    }
}

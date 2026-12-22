<?php

namespace App\Support;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;

class PermissionDefinition
{
    /**
     * Definisi seluruh permission dalam sistem dikelompokkan berdasarkan modul.
     */
    public static function modules(): array
    {
        return [
            'users' => [
                'label' => 'Akun Pengguna',
                'description' => 'Akses pengelolaan akun login pengguna sistem',
                'permissions' => [
                    'view_users' => 'Lihat Daftar Pengguna',
                    'create_users' => 'Tambah Pengguna Baru',
                    'edit_users' => 'Ubah Data Pengguna',
                    'delete_users' => 'Hapus Pengguna',
                ],
            ],
            'roles' => [
                'label' => 'Manajemen Peran & Akses',
                'description' => 'Akses konfigurasi peran (role) dan izin (permission)',
                'permissions' => [
                    'view_roles' => 'Lihat Daftar Peran',
                    'create_roles' => 'Tambah Peran Baru',
                    'edit_roles' => 'Ubah Peran & Hak Akses',
                    'delete_roles' => 'Hapus Peran',
                ],
            ],
            'karyawans' => [
                'label' => 'Master Data Karyawan',
                'description' => 'Akses biodata karyawan dan import Excel',
                'permissions' => [
                    'view_karyawans' => 'Lihat Data Karyawan',
                    'create_karyawans' => 'Tambah Karyawan Baru',
                    'edit_karyawans' => 'Ubah Data Karyawan',
                    'delete_karyawans' => 'Hapus Karyawan',
                ],
            ],
            'departemens' => [
                'label' => 'Master Departemen',
                'description' => 'Akses struktur departemen perusahaan',
                'permissions' => [
                    'view_departemens' => 'Lihat Departemen',
                    'create_departemens' => 'Tambah Departemen',
                    'edit_departemens' => 'Ubah Departemen',
                    'delete_departemens' => 'Hapus Departemen',
                ],
            ],
            'soals' => [
                'label' => 'Bank Soal Ujian',
                'description' => 'Akses bank soal pilihan ganda, benar/salah, dan uraian',
                'permissions' => [
                    'view_soals' => 'Lihat Bank Soal',
                    'create_soals' => 'Tambah Butir Soal',
                    'edit_soals' => 'Ubah Butir Soal',
                    'delete_soals' => 'Hapus Butir Soal',
                ],
            ],
            'ujians' => [
                'label' => 'Manajemen Ujian',
                'description' => 'Akses pembuatan paket ujian dan penentuan bobot',
                'permissions' => [
                    'view_ujians' => 'Lihat Daftar Ujian',
                    'create_ujians' => 'Buat Paket Ujian',
                    'create_kraepelin_ujians' => 'Tampilkan / Buat Psikotes Kraepelin',
                    'edit_ujians' => 'Ubah Paket Ujian',
                    'delete_ujians' => 'Hapus Paket Ujian',
                ],
            ],
            'ujian_tokens' => [
                'label' => 'Token Daftar Ujian',
                'description' => 'Akses pembuatan dan pengelolaan kode token khusus Daftar Ujian',
                'permissions' => [
                    'view_ujian_tokens' => 'Lihat Token Daftar Ujian',
                    'create_ujian_tokens' => 'Generate Token Daftar Ujian',
                    'edit_ujian_tokens' => 'Ubah Kuota & Masa Berlaku Token Ujian',
                    'delete_ujian_tokens' => 'Hapus Token Daftar Ujian',
                ],
            ],
            'hasil_ujians' => [
                'label' => 'Hasil Ujian & Penilaian Manual',
                'description' => 'Akses peninjauan skor peserta dan koreksi jawaban uraian',
                'permissions' => [
                    'view_hasil_ujians' => 'Lihat Hasil Ujian',
                    'edit_hasil_ujians' => 'Koreksi & Beri Nilai Uraian',
                    'delete_hasil_ujians' => 'Hapus Riwayat Hasil Ujian',
                ],
            ],
            'psikotes' => [
                'label' => 'Psikotes',
                'description' => 'Akses pembuatan dan pengelolaan paket psikotes (standar & Kraepelin)',
                'permissions' => [
                    'view_psikotes' => 'Lihat Daftar Psikotes',
                    'create_psikotes' => 'Buat Paket Psikotes',
                    'create_kraepelin_psikotes' => 'Tampilkan / Buat Psikotes Kraepelin',
                    'edit_psikotes' => 'Ubah Paket Psikotes',
                    'delete_psikotes' => 'Hapus Paket Psikotes',
                ],
            ],
            'psikotes_tokens' => [
                'label' => 'Token Psikotes',
                'description' => 'Akses pembuatan dan pengelolaan kode token khusus Psikotes kandidat',
                'permissions' => [
                    'view_psikotes_tokens' => 'Lihat Token Psikotes',
                    'create_psikotes_tokens' => 'Generate Token Psikotes',
                    'edit_psikotes_tokens' => 'Ubah Kuota & Masa Berlaku Token Psikotes',
                    'delete_psikotes_tokens' => 'Hapus Token Psikotes',
                ],
            ],
            'hasil_psikotes' => [
                'label' => 'Penilaian Psikotes',
                'description' => 'Akses peninjauan hasil, perhitungan nilai otomatis, dan status kelulusan psikotes',
                'permissions' => [
                    'view_hasil_psikotes' => 'Lihat Penilaian Psikotes',
                    'create_hasil_psikotes' => 'Tambah Penilaian Psikotes',
                    'edit_hasil_psikotes' => 'Beri Nilai & Hitung Ulang Psikotes',
                    'delete_hasil_psikotes' => 'Hapus Penilaian Psikotes',
                ],
            ],
            'rooms' => [
                'label' => 'Ruang Pelatihan / Training',
                'description' => 'Akses master fasilitas ruang training perusahaan',
                'permissions' => [
                    'view_rooms' => 'Lihat Ruang Training',
                    'create_rooms' => 'Tambah Ruang Training',
                    'edit_rooms' => 'Ubah Data Ruang Training',
                    'delete_rooms' => 'Hapus Ruang Training',
                ],
            ],
            'training_requests' => [
                'label' => 'Permintaan Pelatihan (Training Request)',
                'description' => 'Akses pengajuan dan persetujuan jadwal pelatihan',
                'permissions' => [
                    'view_training_requests' => 'Lihat Request Pelatihan',
                    'create_training_requests' => 'Ajukan Request Pelatihan',
                    'edit_training_requests' => 'Ubah / Konfirmasi Request',
                    'delete_training_requests' => 'Hapus Request Pelatihan',
                ],
            ],
            'posisis' => [
                'label' => 'Master Posisi',
                'description' => 'Akses struktur posisi perusahaan',
                'permissions' => [
                    'view_posisis' => 'Lihat Posisi',
                    'create_posisis' => 'Tambah Posisi',
                    'edit_posisis' => 'Ubah Posisi',
                    'delete_posisis' => 'Hapus Posisi',
                ],
            ],
            'lowongans' => [
                'label' => 'Lowongan Pekerjaan',
                'description' => 'Akses pengelolaan lowongan kerja dan magang',
                'permissions' => [
                    'view_lowongans' => 'Lihat Lowongan',
                    'create_lowongans' => 'Tambah Lowongan',
                    'edit_lowongans' => 'Ubah Lowongan',
                    'delete_lowongans' => 'Hapus Lowongan',
                ],
            ],
            'lamarans' => [
                'label' => 'Lamaran Pelamar',
                'description' => 'Akses pengelolaan lamaran kerja masuk dan status seleksi',
                'permissions' => [
                    'view_lamarans' => 'Lihat Lamaran',
                    'create_lamarans' => 'Tambah Lamaran',
                    'edit_lamarans' => 'Ubah Status & Catatan Lamaran',
                    'delete_lamarans' => 'Hapus Lamaran',
                ],
            ],
            'recruitment_needs' => [
                'label' => 'Kebutuhan Rekrutmen (MRF)',
                'description' => 'Akses pengajuan, persetujuan, dan pemantauan kebutuhan tenaga kerja',
                'permissions' => [
                    'view_recruitment_needs' => 'Lihat Kebutuhan Rekrutmen',
                    'create_recruitment_needs' => 'Buat Kebutuhan Rekrutmen',
                    'edit_recruitment_needs' => 'Ubah & Setujui Kebutuhan Rekrutmen',
                    'delete_recruitment_needs' => 'Hapus Kebutuhan Rekrutmen',
                ],
            ],
            'recruitment_sources' => [
                'label' => 'Sumber Rekrutmen',
                'description' => 'Akses master kanal / sumber pelamar (LinkedIn, JobStreet, Referral, dll.)',
                'permissions' => [
                    'view_recruitment_sources' => 'Lihat Sumber Rekrutmen',
                    'create_recruitment_sources' => 'Tambah Sumber Rekrutmen',
                    'edit_recruitment_sources' => 'Ubah Sumber Rekrutmen',
                    'delete_recruitment_sources' => 'Hapus Sumber Rekrutmen',
                ],
            ],
            'interviews' => [
                'label' => 'Jadwal & Penilaian Interview',
                'description' => 'Akses penjadwalan interview dan input penilaian kandidat',
                'permissions' => [
                    'view_interviews' => 'Lihat Jadwal & Penilaian Interview',
                    'create_interviews' => 'Buat Jadwal Interview',
                    'edit_interviews' => 'Ubah & Nilai Interview',
                    'delete_interviews' => 'Hapus Jadwal Interview',
                ],
            ],
            'offerings' => [
                'label' => 'Offering & Offering Letter PDF',
                'description' => 'Akses pembuatan surat penawaran kerja (Offering Letter PDF) dan persetujuan offering',
                'permissions' => [
                    'view_offerings' => 'Lihat Data Offering',
                    'create_offerings' => 'Buat Offering Baru',
                    'edit_offerings' => 'Ubah & Finalisasi Offering',
                    'delete_offerings' => 'Hapus Data Offering',
                ],
            ],
            'onboardings' => [
                'label' => 'Onboarding Karyawan Baru',
                'description' => 'Akses checklist dan progres onboarding karyawan baru',
                'permissions' => [
                    'view_onboardings' => 'Lihat Onboarding',
                    'create_onboardings' => 'Buat Checklist Onboarding',
                    'edit_onboardings' => 'Perbarui Progres Onboarding',
                    'delete_onboardings' => 'Hapus Data Onboarding',
                ],
            ],
            'recruitment_pipeline' => [
                'label' => 'Recruitment Pipeline (Kanban)',
                'description' => 'Akses papan visual funnel & perpindahan tahap seleksi kandidat',
                'permissions' => [
                    'view_recruitment_pipeline' => 'Lihat Recruitment Pipeline',
                ],
            ],
            'news_posts' => [
                'label' => 'Berita Website (CMS)',
                'description' => 'Akses pengelolaan artikel berita yang tampil di website publik Donlim HR',
                'permissions' => [
                    'view_news_posts' => 'Lihat Daftar Berita',
                    'create_news_posts' => 'Buat Berita Baru',
                    'edit_news_posts' => 'Ubah & Terbitkan Berita',
                    'delete_news_posts' => 'Hapus Berita',
                ],
            ],
            'operational_analytics' => [
                'label' => 'Analisis Operasional & Gemini AI',
                'description' => 'Akses analisis funnel rekrutmen, sumber efektif, dan ringkasan Gemini AI',
                'permissions' => [
                    'view_operational_analytics' => 'Lihat Analisis Operasional & AI',
                ],
            ],
            'system_settings' => [
                'label' => 'Pengaturan Sistem & Integrasi',
                'description' => 'Akses konfigurasi umum, Secret Gemini API Key, Feishu Webhook, dan retensi data',
                'permissions' => [
                    'manage_system_settings' => 'Kelola Pengaturan Sistem & Integrasi',
                ],
            ],
            'trash_center' => [
                'label' => 'Trash (Pemulihan Data)',
                'description' => 'Akses pemulihan dan penghapusan permanen data terhapus (soft delete)',
                'permissions' => [
                    'manage_trash' => 'Kelola Trash & Pulihkan Data',
                ],
            ],
            'hr_guide' => [
                'label' => 'Panduan HR',
                'description' => 'Akses halaman dokumentasi & SOP operasional portal admin HR',
                'permissions' => [
                    'view_hr_guide' => 'Lihat Panduan HR',
                ],
            ],
            'admin_chat' => [
                'label' => 'Chat',
                'description' => 'Akses ruang obrolan internal tim HR, DM, dan channel koordinasi',
                'permissions' => [
                    'view_admin_chat' => 'Akses Chat',
                    'create_admin_chat_channels' => 'Buat Channel Chat Baru',
                ],
            ],
            'pemberkasan_mcus' => [
                'label' => 'Pemberkasan & MCU',
                'description' => 'Akses pemantauan dan verifikasi data pemberkasan serta jadwal MCU kandidat',
                'permissions' => [
                    'view_pemberkasan_mcus' => 'Lihat Data Pemberkasan & MCU',
                    'create_pemberkasan_mcus' => 'Tambah Data Pemberkasan & MCU',
                    'verify_pemberkasan_mcus' => 'Verifikasi & Upload Hasil MCU',
                    'edit_pemberkasan_mcus' => 'Ubah Data Pemberkasan & MCU',
                    'delete_pemberkasan_mcus' => 'Hapus Data Pemberkasan & MCU',
                ],
            ],
            'kandidats' => [
                'label' => 'Akun Kandidat',
                'description' => 'Akses pengelolaan profil akun kandidat pelamar kerja',
                'permissions' => [
                    'view_kandidats' => 'Lihat Akun Kandidat',
                    'create_kandidats' => 'Tambah Akun Kandidat',
                    'edit_kandidats' => 'Ubah Profil Kandidat',
                    'delete_kandidats' => 'Hapus Profil Kandidat',
                ],
            ],
            'pesan_kontaks' => [
                'label' => 'Pesan Kontak Publik',
                'description' => 'Akses pengelolaan pesan masuk dari formulir kontak website perusahaan',
                'permissions' => [
                    'view_pesan_kontaks' => 'Lihat Pesan Kontak',
                    'create_pesan_kontaks' => 'Tambah Pesan Kontak',
                    'edit_pesan_kontaks' => 'Tindak Lanjut & Ubah Status Pesan',
                    'delete_pesan_kontaks' => 'Hapus Pesan Kontak',
                ],
            ],
            'proposal_kemitraans' => [
                'label' => 'Proposal Kemitraan Kampus',
                'description' => 'Akses peninjauan dan persetujuan pengajuan proposal kerja sama kampus',
                'permissions' => [
                    'view_proposal_kemitraans' => 'Lihat Proposal Kemitraan',
                    'create_proposal_kemitraans' => 'Tambah Proposal Kemitraan',
                    'edit_proposal_kemitraans' => 'Review & Ubah Status Proposal',
                    'delete_proposal_kemitraans' => 'Hapus Proposal Kemitraan',
                ],
            ],
            'tna_plans' => [
                'label' => 'Rencana TNA',
                'description' => 'Akses pengelolaan Training Needs Analysis (TNA)',
                'permissions' => [
                    'view_tna_plans' => 'Lihat Rencana TNA',
                    'create_tna_plans' => 'Tambah Rencana TNA',
                    'edit_tna_plans' => 'Ubah Rencana TNA',
                    'delete_tna_plans' => 'Hapus Rencana TNA',
                ],
            ],
            'training_agreements' => [
                'label' => 'Perjanjian Ikatan Dinas Training',
                'description' => 'Akses pengelolaan surat perjanjian pelatihan karyawan',
                'permissions' => [
                    'view_training_agreements' => 'Lihat Perjanjian Training',
                    'create_training_agreements' => 'Tambah Perjanjian Training',
                    'edit_training_agreements' => 'Ubah Perjanjian Training',
                    'delete_training_agreements' => 'Hapus Perjanjian Training',
                ],
            ],
            'compensation_rules' => [
                'label' => 'Aturan Kompensasi Training',
                'description' => 'Akses konfigurasi skema kompensasi pemutusan ikatan dinas',
                'permissions' => [
                    'view_compensation_rules' => 'Lihat Aturan Kompensasi',
                    'create_compensation_rules' => 'Tambah Aturan Kompensasi',
                    'edit_compensation_rules' => 'Ubah Aturan Kompensasi',
                    'delete_compensation_rules' => 'Hapus Aturan Kompensasi',
                ],
            ],
            'training_activities' => [
                'label' => 'Aktivitas Pelatihan',
                'description' => 'Akses pencatatan pelaksanaan kegiatan training',
                'permissions' => [
                    'view_training_activities' => 'Lihat Aktivitas Pelatihan',
                    'create_training_activities' => 'Tambah Aktivitas Pelatihan',
                    'edit_training_activities' => 'Ubah Aktivitas Pelatihan',
                    'delete_training_activities' => 'Hapus Aktivitas Pelatihan',
                ],
            ],
            'certificates' => [
                'label' => 'Sertifikat Karyawan',
                'description' => 'Akses pendataan dan perpanjangan sertifikat kompetensi',
                'permissions' => [
                    'view_certificates' => 'Lihat Sertifikat',
                    'create_certificates' => 'Tambah Sertifikat',
                    'edit_certificates' => 'Ubah Sertifikat',
                    'delete_certificates' => 'Hapus Sertifikat',
                ],
            ],
            'certificate_templates' => [
                'label' => 'Template Sertifikat',
                'description' => 'Akses upload tema dan pengaturan posisi layout sertifikat',
                'permissions' => [
                    'view_certificate_templates' => 'Lihat Template Sertifikat',
                    'create_certificate_templates' => 'Buat Template Sertifikat',
                    'edit_certificate_templates' => 'Ubah Template Sertifikat',
                    'delete_certificate_templates' => 'Hapus Template Sertifikat',
                ],
            ],
            'career_records' => [
                'label' => 'Riwayat Karier',
                'description' => 'Akses pencatatan mutasi, promosi, dan perubahan karier',
                'permissions' => [
                    'view_career_records' => 'Lihat Riwayat Karier',
                    'create_career_records' => 'Tambah Riwayat Karier',
                    'edit_career_records' => 'Ubah Riwayat Karier',
                    'delete_career_records' => 'Hapus Riwayat Karier',
                ],
            ],
            'internal_documents' => [
                'label' => 'Dokumen & Berita Internal',
                'description' => 'Akses pengelolaan dokumen SOP dan informasi internal',
                'permissions' => [
                    'view_internal_documents' => 'Lihat Dokumen Internal',
                    'create_internal_documents' => 'Unggah Dokumen Internal',
                    'edit_internal_documents' => 'Ubah Dokumen Internal',
                    'delete_internal_documents' => 'Hapus Dokumen Internal',
                ],
            ],
            'blacklists' => [
                'label' => 'Blacklist Kandidat & Karyawan',
                'description' => 'Akses pengelolaan daftar hitam kandidat dan eks-karyawan',
                'permissions' => [
                    'view_blacklists' => 'Lihat Daftar Blacklist',
                    'create_blacklists' => 'Tambah Data Blacklist',
                    'edit_blacklists' => 'Ubah / Cabut Blacklist',
                    'delete_blacklists' => 'Hapus Data Blacklist',
                ],
            ],
            'reports' => [
                'label' => 'Laporan & Analitik (Reports)',
                'description' => 'Akses halaman ringkasan statistik, grafik, dan ekspor laporan',
                'permissions' => [
                    'view_reports' => 'Lihat Halaman Reports',
                    'export_reports' => 'Ekspor Laporan (Excel & PDF)',
                ],
            ],
            'audit_logs' => [
                'label' => 'Log Audit Aktivitas',
                'description' => 'Akses riwayat perubahan data dan aktivitas pengguna sistem',
                'permissions' => [
                    'view_audit_logs' => 'Lihat Log Audit Aktivitas',
                ],
            ],
            'calendar_training' => [
                'label' => 'Kalender Pelatihan & Ruangan',
                'description' => 'Akses tampilan kalender jadwal pelatihan, ketersediaan ruangan, dan pengajuan dari kalender',
                'permissions' => [
                    'view_calendar_training' => 'Lihat Kalender Pelatihan & Ruangan',
                    'create_calendar_training' => 'Ajukan Jadwal dari Kalender',
                    'approve_calendar_training' => 'Setujui / Tolak Jadwal di Kalender',
                ],
            ],
            'dashboard_widgets' => [
                'label' => 'Widget Dashboard',
                'description' => 'Akses tampilan kartu statistik ringkasan pada halaman Dashboard',
                'permissions' => [
                    'view_dashboard_widget_karyawan' => 'Widget Total Karyawan',
                    'view_dashboard_widget_soal' => 'Widget Bank Soal',
                    'view_dashboard_widget_ujian' => 'Widget Daftar Ujian',
                    'view_dashboard_widget_training' => 'Widget Pending Training',
                    'view_dashboard_widget_grading' => 'Widget Perlu Dinilai',
                    'view_dashboard_widget_certificate' => 'Widget Pengingat Sertifikat',
                ],
            ],
        ];
    }

    /**
     * Ambil seluruh nama permission dalam bentuk array flat.
     */
    public static function allPermissionNames(): array
    {
        $names = [];
        foreach (self::modules() as $mod) {
            foreach (array_keys($mod['permissions']) as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * Filter modul & permission yang boleh dilihat/diberikan oleh user yang sedang login.
     */
    public static function modulesForUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        if (UserResource::isSuperAdmin($user)) {
            return self::modules();
        }

        $owned = $user->getAllPermissions()->pluck('name')->flip();
        $filtered = [];

        foreach (self::modules() as $moduleKey => $mod) {
            $perms = [];
            foreach (($mod['permissions'] ?? []) as $permName => $permLabel) {
                if ($owned->has($permName)) {
                    $perms[$permName] = $permLabel;
                }
            }
            if ($perms !== []) {
                $mod['permissions'] = $perms;
                $filtered[$moduleKey] = $mod;
            }
        }

        return $filtered;
    }

    /**
     * Ambil daftar flat nama permission yang boleh diberikan oleh user yang sedang login.
     *
     * @return list<string>
     */
    public static function permissionNamesForUser(?User $user): array
    {
        $names = [];
        foreach (self::modulesForUser($user) as $mod) {
            foreach (array_keys($mod['permissions']) as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }
}

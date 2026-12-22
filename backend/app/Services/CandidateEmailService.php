<?php

namespace App\Services;

use App\Mail\HrCandidateBroadcastMail;
use App\Models\IntegrationLog;
use App\Models\Interview;
use App\Models\Lamaran;
use App\Models\UjianToken;
use Illuminate\Support\Facades\Mail;

class CandidateEmailService
{
    /**
     * @return array<string, string>
     */
    public static function lamaranTemplateOptions(): array
    {
        return [
            'psikotes' => 'Undangan Psikotes Online',
            'interview' => 'Undangan Interview',
            'mcu' => 'Info Pemberkasan & MCU',
            'accepted' => 'Pengumuman Diterima',
            'rejected' => 'Pengumuman Belum Lolos',
            'custom' => 'Pesan Kustom (Tulis Manual)',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function interviewTemplateOptions(): array
    {
        return [
            'interview_invitation' => 'Undangan Interview',
            'interview_reminder' => 'Pengingat Jadwal Interview',
            'interview_reschedule' => 'Perubahan Jadwal Interview',
            'custom' => 'Pesan Kustom (Tulis Manual)',
        ];
    }

    /**
     * @return array{subject: string, body: string}
     */
    public static function templateContent(string $key, ?UjianToken $token = null): array
    {
        $tokenCode = $token?->token ?? '[TOKEN_PSIKOTES]';
        $ujianName = $token?->psikotes?->nama_ujian
            ?? $token?->ujian?->nama_ujian
            ?? 'Psikotes Online';

        return match ($key) {
            'psikotes' => [
                'subject' => 'Undangan Psikotes Online — {posisi} ({kode_registrasi})',
                'body' => "Halo {nama},\n\n"
                    . "Selamat! Lamaran Anda untuk posisi {posisi} ({kode_registrasi}) di PT Donlim Technology Indonesia telah lolos ke tahap Psikotes Online.\n\n"
                    . "Silakan masuk ke Portal Kandidat dan masukkan token berikut untuk memulai tes:\n"
                    . "Token Ujian: **{$tokenCode}**\n"
                    . "Materi Ujian: {$ujianName}\n\n"
                    . "Terima kasih.\nTim HR PT Donlim Technology Indonesia",
            ],
            'interview', 'interview_invitation' => [
                'subject' => 'Undangan Interview {jenis} — {posisi}',
                'body' => "Halo {nama},\n\n"
                    . "Selamat! Anda dijadwalkan mengikuti tahap {jenis} untuk posisi {posisi} di PT Donlim Technology Indonesia.\n\n"
                    . "Jadwal: {tanggal}\n"
                    . "Meeting Link / Lokasi: {meeting_link}\n"
                    . "{catatan}\n\n"
                    . "Mohon hadir tepat waktu dan lakukan konfirmasi kehadiran dengan membalas email ini.\n\n"
                    . "Terima kasih.\nTim HR PT Donlim Technology Indonesia",
            ],
            'interview_reminder' => [
                'subject' => 'Pengingat Jadwal {jenis} — {posisi}',
                'body' => "Halo {nama},\n\n"
                    . "Mengingatkan kembali jadwal {jenis} Anda untuk posisi {posisi} di PT Donlim Technology Indonesia:\n\n"
                    . "Jadwal: {tanggal}\n"
                    . "Meeting Link / Lokasi: {meeting_link}\n\n"
                    . "Sampai jumpa pada jadwal tersebut.\nTim HR PT Donlim Technology Indonesia",
            ],
            'interview_reschedule' => [
                'subject' => 'Pembaruan Jadwal {jenis} — {posisi}',
                'body' => "Halo {nama},\n\n"
                    . "Terdapat pembaruan jadwal {jenis} Anda untuk posisi {posisi} menjadi:\n\n"
                    . "Jadwal Baru: {tanggal}\n"
                    . "Meeting Link / Lokasi: {meeting_link}\n"
                    . "{catatan}\n\n"
                    . "Terima kasih atas pengertiannya.\nTim HR PT Donlim Technology Indonesia",
            ],
            'mcu' => [
                'subject' => 'Info Pemberkasan & Medical Check-Up (MCU) — {posisi}',
                'body' => "Halo {nama},\n\n"
                    . "Selamat! Lamaran Anda untuk posisi {posisi} ({kode_registrasi}) di PT Donlim Technology Indonesia telah lolos ke tahap Pemberkasan & MCU.\n\n"
                    . "{catatan}\n\n"
                    . "Mohon segera melengkapi dokumen pemberkasan melalui Portal Kandidat dan hadir sesuai jadwal MCU.\n\n"
                    . "Terima kasih.\nTim HR PT Donlim Technology Indonesia",
            ],
            'accepted' => [
                'subject' => 'Selamat! Hasil Seleksi Diterima — {posisi}',
                'body' => "Halo {nama},\n\n"
                    . "Selamat! Anda dinyatakan DITERIMA untuk posisi {posisi} ({kode_registrasi}) di PT Donlim Technology Indonesia.\n\n"
                    . "{catatan}\n\n"
                    . "Tim HR kami akan segera menghubungi Anda terkait proses offering & onboarding.\n\n"
                    . "Terima kasih.\nTim HR PT Donlim Technology Indonesia",
            ],
            'rejected' => [
                'subject' => 'Informasi Hasil Seleksi Rekrutmen — {posisi}',
                'body' => "Halo {nama},\n\n"
                    . "Terima kasih telah mengikuti proses rekrutmen untuk posisi {posisi} ({kode_registrasi}) di PT Donlim Technology Indonesia.\n\n"
                    . "Setelah melalui tahap evaluasi, saat ini kami belum dapat melanjutkan lamaran Anda ke tahap berikutnya.\n"
                    . "{catatan}\n\n"
                    . "Semoga sukses di kesempatan berikutnya.\nTim HR PT Donlim Technology Indonesia",
            ],
            default => [
                'subject' => 'Informasi Rekrutmen PT Donlim Technology Indonesia — {posisi}',
                'body' => "Halo {nama},\n\n"
                    . "Terkait lamaran Anda untuk posisi {posisi} di PT Donlim Technology Indonesia, berikut informasi dari Tim HR:\n\n"
                    . "[Tulis pesan Anda di sini]\n\n"
                    . "Terima kasih.\nTim HR PT Donlim Technology Indonesia",
            ],
        };
    }

    /**
     * @return array{subject: string, body: string}
     */
    public static function defaultForLamaran(Lamaran $record, ?UjianToken $token = null): array
    {
        $status = strtolower((string) ($record->status ?? ''));
        $key = in_array($status, ['psikotes', 'interview', 'mcu', 'accepted', 'rejected'], true) ? $status : 'custom';
        $tpl = self::templateContent($key, $token);
        $vars = self::lamaranPlaceholders($record);

        return [
            'subject' => self::renderPlaceholders($tpl['subject'], $vars),
            'body' => self::renderPlaceholders($tpl['body'], $vars),
        ];
    }

    /**
     * @return array{subject: string, body: string}
     */
    public static function defaultForInterview(Interview $record): array
    {
        $tpl = self::templateContent('interview_invitation');
        $vars = self::interviewPlaceholders($record);

        return [
            'subject' => self::renderPlaceholders($tpl['subject'], $vars),
            'body' => self::renderPlaceholders($tpl['body'], $vars),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function lamaranPlaceholders(Lamaran $record): array
    {
        $posisi = $record->posisi ?: ($record->lowongan?->judul ?? '-');

        return [
            '{nama}' => (string) ($record->nama_lengkap ?: 'Kandidat'),
            '{posisi}' => (string) $posisi,
            '{kode_registrasi}' => (string) ($record->kode_registrasi ?: '-'),
            '{tanggal}' => '[ISI_TANGGAL_DAN_JAM]',
            '{jenis}' => 'Interview',
            '{meeting_link}' => 'PT Donlim Technology Indonesia',
            '{catatan}' => filled($record->catatan_hr) ? "Catatan HR: {$record->catatan_hr}" : '',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function interviewPlaceholders(Interview $record): array
    {
        $lamaran = $record->lamaran;
        $posisi = $lamaran?->posisi ?: ($lamaran?->lowongan?->judul ?? '-');
        $tanggal = $record->scheduled_at
            ? $record->scheduled_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
            : '-';

        return [
            '{nama}' => (string) ($lamaran?->nama_lengkap ?: 'Kandidat'),
            '{posisi}' => (string) $posisi,
            '{kode_registrasi}' => (string) ($lamaran?->kode_registrasi ?: '-'),
            '{tanggal}' => $tanggal,
            '{jenis}' => (string) ($record->tahap ?: 'Interview'),
            '{meeting_link}' => (string) ($record->location_or_link ?: 'PT Donlim Technology Indonesia'),
            '{catatan}' => filled($record->catatan) ? "Catatan: {$record->catatan}" : '',
        ];
    }

    /**
     * @param  array<string, string>  $vars
     */
    public static function renderPlaceholders(string $text, array $vars): string
    {
        $rendered = strtr($text, $vars);

        return preg_replace("/\n{3,}/", "\n\n", trim($rendered)) ?? trim($rendered);
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function sendSingle(
        string $email,
        string $name,
        string $subject,
        string $body,
        string $event = 'hr_email',
        ?string $actionUrl = null,
        ?string $actionLabel = null,
    ): array {
        $cleanEmail = strtolower(trim($email));
        if ($cleanEmail === '' || filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'error' => 'Alamat email tidak valid.'];
        }

        try {
            Mail::to($cleanEmail)->send(new HrCandidateBroadcastMail(
                subjectLine: $subject,
                bodyText: $body,
                recipientName: $name ?: 'Kandidat',
                actionUrl: $actionUrl,
                actionLabel: $actionLabel,
            ));

            IntegrationLog::create([
                'channel' => 'email',
                'event' => $event,
                'recipient' => $cleanEmail,
                'status' => 'sent',
                'payload' => ['subject' => $subject, 'name' => $name],
                'created_by' => auth()->id(),
            ]);

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            IntegrationLog::create([
                'channel' => 'email',
                'event' => $event,
                'recipient' => $cleanEmail,
                'status' => 'failed',
                'payload' => ['subject' => $subject, 'name' => $name],
                'error_message' => $e->getMessage(),
                'created_by' => auth()->id(),
            ]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @param  iterable<int, mixed>  $records
     * @param  callable(mixed): array{email: ?string, name: string, vars: array<string, string>, actionUrl?: ?string, actionLabel?: ?string}  $resolver
     * @return array{sent: int, skipped: int, failed: int, errors: list<string>}
     */
    public function sendBroadcast(
        iterable $records,
        callable $resolver,
        string $subjectTemplate,
        string $bodyTemplate,
        string $event = 'hr_email_broadcast',
    ): array {
        $sent = 0;
        $skipped = 0;
        $failed = 0;
        $errors = [];

        foreach ($records as $record) {
            $info = $resolver($record);
            $email = strtolower(trim((string) ($info['email'] ?? '')));
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $skipped++;
                continue;
            }

            $subject = self::renderPlaceholders($subjectTemplate, $info['vars']);
            $body = self::renderPlaceholders($bodyTemplate, $info['vars']);
            $res = $this->sendSingle(
                email: $email,
                name: $info['name'],
                subject: $subject,
                body: $body,
                event: $event,
                actionUrl: $info['actionUrl'] ?? null,
                actionLabel: $info['actionLabel'] ?? null,
            );

            if ($res['ok']) {
                $sent++;
            } else {
                $failed++;
                $errors[] = "{$email}: {$res['error']}";
            }
        }

        return compact('sent', 'skipped', 'failed', 'errors');
    }
}

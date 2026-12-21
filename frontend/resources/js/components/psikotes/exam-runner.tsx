import { router } from '@inertiajs/react';
import {
    ChevronLeft,
    ChevronRight,
    Clock,
    FileText,
    Loader2,
    Send,
} from 'lucide-react';
import * as React from 'react';
import { useLanguage } from '@/components/language-provider';
import { type KraepelinConfig } from '@/components/psikotes/kraepelin-runner';
import { TestIntroCard } from '@/components/psikotes/test-intro-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';

export interface SoalItem {
    id: number;
    tipe: string;
    kategori?: string | null;
    pertanyaan: string;
    opsi?: string[];
}

export interface PaketConfig {
    disc?: {
        mode?: 'most_least' | 'likert' | string;
        durasi_menit?: number;
    };
    grafis?: {
        durasi_menit?: number;
        instruksi?: string;
    };
}

export interface UjianData {
    id: number;
    ujian_id?: number | null;
    psikotes_id?: number | null;
    source_type?: 'ujian' | 'psikotes';
    nama_ujian: string;
    tipe_ujian?: string | null;
    modules?: string[];
    paket_config?: PaketConfig | null;
    kraepelin_config?: KraepelinConfig | null;
    jenis?: string | null;
    durasi_menit: number;
    departemen?: string | null;
    soal: SoalItem[];
}

export interface PsikotesSuccess {
    nama_ujian: string;
    token: string;
    total_soal: number;
    terjawab: number;
    waktu_selesai: string;
    synced?: boolean;
    sync_note?: string | null;
}

function formatTimer(seconds: number): string {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}

export function ExamRunner({
    ujian,
    token,
    inPortal = false,
    onComplete,
}: {
    ujian: UjianData;
    token: string;
    inPortal?: boolean;
    onComplete?: (answers: Record<number, string | number | number[]>) => void;
}) {
    const { locale } = useLanguage();
    const draftKey = `donlim_psikotes_draft_${ujian.source_type ?? 'ujian'}_${ujian.id}_${token}`;

    const [currentIdx, setCurrentIdx] = React.useState(0);
    const [answers, setAnswers] = React.useState<
        Record<number, string | number | number[]>
    >(() => {
        if (typeof window === 'undefined') return {};
        try {
            const saved = window.localStorage.getItem(draftKey);
            if (saved) {
                const parsed = JSON.parse(saved) as {
                    answers?: Record<number, string | number | number[]>;
                };
                if (parsed.answers && typeof parsed.answers === 'object') {
                    return parsed.answers;
                }
            }
        } catch {
            // Abaikan jika storage tidak tersedia
        }
        return {};
    });

    const [started, setStarted] = React.useState<boolean>(() => {
        if (typeof window === 'undefined') return false;
        try {
            const saved = window.localStorage.getItem(draftKey);
            if (saved) {
                const parsed = JSON.parse(saved) as { endTime?: number };
                return (
                    typeof parsed.endTime === 'number' &&
                    parsed.endTime > Date.now()
                );
            }
        } catch {
            // Abaikan jika storage tidak tersedia
        }
        return false;
    });

    const [endTime, setEndTime] = React.useState<number>(() => {
        const defaultDurationMs =
            Math.max(60, (ujian.durasi_menit || 30) * 60) * 1000;
        if (typeof window === 'undefined')
            return Date.now() + defaultDurationMs;
        try {
            const saved = window.localStorage.getItem(draftKey);
            if (saved) {
                const parsed = JSON.parse(saved) as { endTime?: number };
                if (
                    typeof parsed.endTime === 'number' &&
                    parsed.endTime > Date.now()
                ) {
                    return parsed.endTime;
                }
            }
        } catch {
            // Abaikan jika storage tidak tersedia
        }
        return Date.now() + defaultDurationMs;
    });

    const handleStartExam = React.useCallback(() => {
        const defaultDurationMs =
            Math.max(60, (ujian.durasi_menit || 30) * 60) * 1000;
        setEndTime(Date.now() + defaultDurationMs);
        setSecondsLeft(Math.max(60, (ujian.durasi_menit || 30) * 60));
        setStarted(true);
    }, [ujian.durasi_menit]);

    const [secondsLeft, setSecondsLeft] = React.useState(() =>
        Math.max(0, Math.ceil((endTime - Date.now()) / 1000)),
    );
    const [submitting, setSubmitting] = React.useState(false);
    const [confirmOpen, setConfirmOpen] = React.useState(false);

    React.useEffect(() => {
        try {
            window.localStorage.setItem(
                draftKey,
                JSON.stringify({ answers, endTime }),
            );
        } catch {
            // Abaikan jika quota penuh
        }
    }, [answers, draftKey, endTime]);

    const submitExam = React.useCallback(() => {
        if (submitting) return;
        setConfirmOpen(false);
        setSubmitting(true);
        try {
            window.localStorage.removeItem(draftKey);
        } catch {
            // Abaikan
        }
        if (onComplete) {
            setSubmitting(false);
            onComplete(answers);
            return;
        }
        router.post(
            '/psikotes/submit',
            {
                ujian_id:
                    ujian.source_type === 'psikotes'
                        ? null
                        : (ujian.ujian_id ?? ujian.id),
                psikotes_id:
                    ujian.source_type === 'psikotes'
                        ? (ujian.psikotes_id ?? ujian.id)
                        : null,
                source_type: ujian.source_type ?? 'ujian',
                token,
                nama_ujian: ujian.nama_ujian,
                total_soal: ujian.soal.length,
                jawaban: answers,
            },
            {
                onFinish: () => setSubmitting(false),
            },
        );
    }, [
        answers,
        draftKey,
        onComplete,
        submitting,
        token,
        ujian.id,
        ujian.nama_ujian,
        ujian.psikotes_id,
        ujian.soal.length,
        ujian.source_type,
        ujian.ujian_id,
    ]);

    React.useEffect(() => {
        if (!started) return;
        if (secondsLeft <= 0) {
            submitExam();
            return;
        }
        const timer = window.setInterval(() => {
            const remaining = Math.max(
                0,
                Math.ceil((endTime - Date.now()) / 1000),
            );
            setSecondsLeft(remaining);
        }, 1000);
        return () => window.clearInterval(timer);
    }, [endTime, secondsLeft, started, submitExam]);

    const currentSoal = ujian.soal[currentIdx];
    const isAnswerFilled = (v: string | number | number[] | undefined) =>
        Array.isArray(v) ? v.length > 0 : v !== undefined && v !== '';
    const answeredCount = Object.values(answers).filter(isAnswerFilled).length;
    const isLowTime = secondsLeft < 300;

    if (!started && ujian.soal.length > 0) {
        return (
            <TestIntroCard
                icon={<FileText className="size-5" />}
                category="Psikotes Soal Standar / Logika"
                title={ujian.nama_ujian}
                inPortal={inPortal}
                readSeconds={30}
                startLabel="Mulai Tes Logika"
                onStart={handleStartExam}
                stats={[
                    { label: 'Jumlah Soal', value: ujian.soal.length },
                    {
                        label: 'Durasi',
                        value: `${ujian.durasi_menit || 30} mnt`,
                        highlight: true,
                    },
                    { label: 'Format', value: 'Pilihan / Isian' },
                    { label: 'Simpan Otomatis', value: 'Aktif' },
                ]}
                instructions={[
                    'Baca setiap pertanyaan dengan teliti sebelum memilih atau mengetik jawaban.',
                    'Anda dapat berpindah antar nomor soal menggunakan tombol Sebelumnya / Berikutnya atau panel nomor soal.',
                    'Jawaban akan tersimpan otomatis sementara di perangkat hingga Anda menekan tombol Kirim Jawaban.',
                ]}
            />
        );
    }

    if (!currentSoal) {
        return (
            <div
                className={
                    inPortal
                        ? 'space-y-4'
                        : 'mx-auto max-w-2xl px-4 py-14 text-center'
                }
            >
                <div className="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center text-sm text-amber-900">
                    {locale === 'zh'
                        ? '该测评暂无可用题目，请联系 HR。'
                        : 'Ujian ini belum memiliki daftar soal. Silakan hubungi tim HR.'}
                </div>
                <div className="flex justify-center">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => router.post('/psikotes/cancel')}
                    >
                        {locale === 'zh' ? '返回' : 'Kembali'}
                    </Button>
                </div>
            </div>
        );
    }

    return (
        <section
            className={
                inPortal ? 'space-y-5' : 'mx-auto max-w-6xl px-4 py-10 sm:px-6'
            }
        >
            {/* Top Exam Bar */}
            <div className="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div>
                    <div className="flex items-center gap-2">
                        <Badge variant="brand">{token}</Badge>
                        {ujian.departemen && (
                            <Badge variant="secondary">
                                {ujian.departemen}
                            </Badge>
                        )}
                    </div>
                    <h1 className="mt-1.5 font-heading text-xl font-bold text-slate-900">
                        {ujian.nama_ujian}
                    </h1>
                </div>

                <div className="flex items-center gap-4">
                    <div className="text-right">
                        <span className="block text-xs text-slate-500">
                            {locale === 'zh' ? '已作答' : 'Terjawab'}
                        </span>
                        <span className="font-mono text-sm font-bold text-slate-900">
                            {answeredCount} / {ujian.soal.length}
                        </span>
                    </div>

                    <div
                        className={`flex items-center gap-2 rounded-xl border px-4 py-2 font-mono text-base font-bold ${
                            isLowTime
                                ? 'border-red-200 bg-red-50 text-red-700'
                                : 'border-blue-200 bg-blue-50 text-[#0547D4]'
                        }`}
                    >
                        <Clock className="size-4" />
                        {formatTimer(secondsLeft)}
                    </div>
                </div>
            </div>

            <div className="grid gap-6 lg:grid-cols-12 lg:items-start">
                {/* Question Card */}
                <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 lg:col-span-8">
                    <div className="mb-4 flex items-center justify-between">
                        <span className="font-mono text-xs font-semibold text-[#0547D4]">
                            {locale === 'zh' ? '第' : 'Soal'} {currentIdx + 1} /{' '}
                            {ujian.soal.length}
                        </span>
                        {currentSoal.kategori && (
                            <Badge variant="secondary">
                                {currentSoal.kategori}
                            </Badge>
                        )}
                    </div>

                    <p className="text-base leading-relaxed font-medium text-slate-900 sm:text-lg">
                        {currentSoal.pertanyaan}
                    </p>

                    <div className="mt-6">
                        {currentSoal.tipe === 'pg' &&
                        Array.isArray(currentSoal.opsi) ? (
                            <div className="space-y-3">
                                {currentSoal.opsi.map((opsiText, optIdx) => {
                                    const isSelected =
                                        answers[currentSoal.id] === optIdx;
                                    const letter = String.fromCharCode(
                                        65 + optIdx,
                                    );
                                    return (
                                        <button
                                            key={optIdx}
                                            type="button"
                                            onClick={() =>
                                                setAnswers((prev) => ({
                                                    ...prev,
                                                    [currentSoal.id]: optIdx,
                                                }))
                                            }
                                            className={`flex w-full cursor-pointer items-center gap-3 rounded-xl border p-4 text-left text-sm transition-all ${
                                                isSelected
                                                    ? 'border-[#0547D4] bg-blue-50/70 font-medium text-slate-900 shadow-xs'
                                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'
                                            }`}
                                        >
                                            <span
                                                className={`flex size-7 shrink-0 items-center justify-center rounded-lg font-mono text-xs font-bold ${
                                                    isSelected
                                                        ? 'bg-[#0547D4] text-white'
                                                        : 'bg-slate-100 text-slate-600'
                                                }`}
                                            >
                                                {letter}
                                            </span>
                                            <span>{opsiText}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        ) : currentSoal.tipe === 'pg_kompleks' &&
                          Array.isArray(currentSoal.opsi) ? (
                            <div className="space-y-3">
                                <p className="text-xs font-medium text-slate-500">
                                    {locale === 'zh'
                                        ? '可选择多个正确答案'
                                        : 'Pilih satu atau lebih jawaban yang benar'}
                                </p>
                                {currentSoal.opsi.map((opsiText, optIdx) => {
                                    const selectedArr = Array.isArray(
                                        answers[currentSoal.id],
                                    )
                                        ? (answers[currentSoal.id] as number[])
                                        : [];
                                    const isSelected =
                                        selectedArr.includes(optIdx);
                                    const letter = String.fromCharCode(
                                        65 + optIdx,
                                    );
                                    return (
                                        <button
                                            key={optIdx}
                                            type="button"
                                            onClick={() =>
                                                setAnswers((prev) => {
                                                    const curr = Array.isArray(
                                                        prev[currentSoal.id],
                                                    )
                                                        ? (prev[
                                                              currentSoal.id
                                                          ] as number[])
                                                        : [];
                                                    const next = curr.includes(
                                                        optIdx,
                                                    )
                                                        ? curr.filter(
                                                              (x) =>
                                                                  x !== optIdx,
                                                          )
                                                        : [...curr, optIdx];
                                                    return {
                                                        ...prev,
                                                        [currentSoal.id]: next,
                                                    };
                                                })
                                            }
                                            className={`flex w-full cursor-pointer items-center gap-3 rounded-xl border p-4 text-left text-sm transition-all ${
                                                isSelected
                                                    ? 'border-[#0547D4] bg-blue-50/70 font-medium text-slate-900 shadow-xs'
                                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'
                                            }`}
                                        >
                                            <span
                                                className={`flex size-7 shrink-0 items-center justify-center rounded-lg font-mono text-xs font-bold ${
                                                    isSelected
                                                        ? 'bg-[#0547D4] text-white'
                                                        : 'bg-slate-100 text-slate-600'
                                                }`}
                                            >
                                                {letter}
                                            </span>
                                            <span>{opsiText}</span>
                                        </button>
                                    );
                                })}
                            </div>
                        ) : currentSoal.tipe === 'bs' ? (
                            <div className="grid grid-cols-2 gap-3">
                                {[
                                    {
                                        value: 'benar',
                                        label:
                                            locale === 'zh' ? '正确' : 'Benar',
                                    },
                                    {
                                        value: 'salah',
                                        label:
                                            locale === 'zh' ? '错误' : 'Salah',
                                    },
                                ].map((opt) => {
                                    const isSelected =
                                        String(
                                            answers[currentSoal.id] ?? '',
                                        ).toLowerCase() === opt.value;
                                    return (
                                        <button
                                            key={opt.value}
                                            type="button"
                                            onClick={() =>
                                                setAnswers((prev) => ({
                                                    ...prev,
                                                    [currentSoal.id]: opt.value,
                                                }))
                                            }
                                            className={`flex cursor-pointer items-center justify-center rounded-xl border p-4 text-sm font-semibold transition-all ${
                                                isSelected
                                                    ? 'border-[#0547D4] bg-blue-50/70 text-[#0547D4] shadow-xs'
                                                    : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'
                                            }`}
                                        >
                                            {opt.label}
                                        </button>
                                    );
                                })}
                            </div>
                        ) : (
                            <Textarea
                                value={String(answers[currentSoal.id] ?? '')}
                                onChange={(e) =>
                                    setAnswers((prev) => ({
                                        ...prev,
                                        [currentSoal.id]: e.target.value,
                                    }))
                                }
                                rows={4}
                                placeholder={
                                    locale === 'zh'
                                        ? '在此输入您的答案...'
                                        : 'Tulis jawaban Anda di sini...'
                                }
                            />
                        )}
                    </div>

                    <div className="mt-8 flex items-center justify-between border-t border-slate-100 pt-5">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={currentIdx === 0}
                            onClick={() =>
                                setCurrentIdx((i) => Math.max(0, i - 1))
                            }
                        >
                            <ChevronLeft className="mr-1 size-4" />
                            {locale === 'zh' ? '上一题' : 'Sebelumnya'}
                        </Button>

                        {currentIdx < ujian.soal.length - 1 ? (
                            <Button
                                type="button"
                                onClick={() =>
                                    setCurrentIdx((i) =>
                                        Math.min(ujian.soal.length - 1, i + 1),
                                    )
                                }
                            >
                                {locale === 'zh' ? '下一题' : 'Selanjutnya'}
                                <ChevronRight className="ml-1 size-4" />
                            </Button>
                        ) : (
                            <Button
                                type="button"
                                onClick={() => setConfirmOpen(true)}
                                disabled={submitting}
                                className="bg-emerald-600 hover:bg-emerald-700"
                            >
                                {submitting ? (
                                    <Loader2 className="mr-2 size-4 animate-spin" />
                                ) : (
                                    <Send className="mr-2 size-4" />
                                )}
                                {locale === 'zh'
                                    ? '提交测评'
                                    : 'Selesai & Kirim Jawaban'}
                            </Button>
                        )}
                    </div>
                </div>

                {/* Question Navigator Sidebar */}
                <aside className="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs lg:col-span-4">
                    <h2 className="font-heading text-sm font-semibold text-slate-900">
                        {locale === 'zh' ? '题目导航' : 'Navigasi Soal'}
                    </h2>
                    <div className="grid grid-cols-5 gap-2">
                        {ujian.soal.map((s, idx) => {
                            const isAnswered = isAnswerFilled(answers[s.id]);
                            const isActive = idx === currentIdx;
                            return (
                                <button
                                    key={s.id}
                                    type="button"
                                    onClick={() => setCurrentIdx(idx)}
                                    className={`h-9 cursor-pointer rounded-lg font-mono text-xs font-semibold transition-colors ${
                                        isActive
                                            ? 'bg-[#0547D4] text-white'
                                            : isAnswered
                                              ? 'border border-emerald-300 bg-emerald-50 text-emerald-800'
                                              : 'border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'
                                    }`}
                                >
                                    {idx + 1}
                                </button>
                            );
                        })}
                    </div>

                    <Button
                        type="button"
                        variant="secondary"
                        className="mt-4 w-full"
                        disabled={submitting}
                        onClick={() => setConfirmOpen(true)}
                    >
                        {submitting ? (
                            <Loader2 className="mr-2 size-4 animate-spin" />
                        ) : (
                            <Send className="mr-2 size-4" />
                        )}
                        {locale === 'zh'
                            ? '提交所有答案'
                            : 'Kirim Semua Jawaban'}
                    </Button>
                </aside>
            </div>

            {/* Confirmation Modal before final submit */}
            {confirmOpen && (
                <div
                    role="dialog"
                    aria-modal="true"
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
                    onClick={() => setConfirmOpen(false)}
                >
                    <div
                        className="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <h2 className="font-heading text-lg font-bold text-slate-900">
                            {locale === 'zh'
                                ? '确认提交测评？'
                                : 'Konfirmasi Kirim Jawaban'}
                        </h2>
                        <p className="mt-2 text-sm text-slate-600">
                            {locale === 'zh'
                                ? `您已作答 ${answeredCount} / ${ujian.soal.length} 题。提交后将无法修改答案。`
                                : `Anda telah menjawab ${answeredCount} dari ${ujian.soal.length} soal. Setelah dikirim, jawaban tidak dapat diubah kembali.`}
                        </p>
                        {answeredCount < ujian.soal.length && (
                            <p className="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-medium text-amber-900">
                                {locale === 'zh'
                                    ? `还有 ${ujian.soal.length - answeredCount} 道题尚未作答。`
                                    : `Masih ada ${ujian.soal.length - answeredCount} soal yang belum dijawab.`}
                            </p>
                        )}
                        <div className="mt-6 flex items-center justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setConfirmOpen(false)}
                                disabled={submitting}
                            >
                                {locale === 'zh' ? '继续检查' : 'Periksa Lagi'}
                            </Button>
                            <Button
                                type="button"
                                onClick={submitExam}
                                disabled={submitting}
                            >
                                {submitting && (
                                    <Loader2 className="mr-1.5 size-4 animate-spin" />
                                )}
                                {locale === 'zh'
                                    ? '确认提交'
                                    : 'Ya, Kirim Jawaban'}
                            </Button>
                        </div>
                    </div>
                </div>
            )}
        </section>
    );
}

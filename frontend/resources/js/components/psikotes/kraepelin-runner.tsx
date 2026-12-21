import { router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Calculator,
    CheckCircle2,
    Clock,
    Delete,
    Grid3X3,
    Loader2,
    Play,
    Send,
} from 'lucide-react';
import * as React from 'react';
import { Button } from '@/components/ui/button';

export interface KraepelinConfig {
    jumlah_kolom: number;
    angka_per_kolom: number;
    detik_per_kolom: number;
    arah: string;
}

export interface KraepelinUjianProps {
    id: number;
    ujian_id?: number | null;
    psikotes_id?: number | null;
    source_type?: 'ujian' | 'psikotes';
    nama_ujian: string;
    durasi_menit: number;
    kraepelin_config?: KraepelinConfig | null;
}

function generateGrid(cols: number, rows: number): number[][] {
    return Array.from({ length: cols }, () =>
        Array.from({ length: rows }, () => Math.floor(Math.random() * 9) + 1),
    );
}

export interface KraepelinResultPayload {
    total_dijawab: number;
    total_benar: number;
    total_salah: number;
    akurasi: number;
    rata_rata_per_kolom: number;
    per_kolom: Array<{
        kolom: number;
        dijawab: number;
        benar: number;
        salah: number;
    }>;
}

export function KraepelinRunner({
    ujian,
    token,
    inPortal = false,
    onComplete,
}: {
    ujian: KraepelinUjianProps;
    token: string;
    inPortal?: boolean;
    onComplete?: (result: KraepelinResultPayload) => void;
}) {
    const cfg: KraepelinConfig = {
        jumlah_kolom: ujian.kraepelin_config?.jumlah_kolom ?? 40,
        angka_per_kolom: ujian.kraepelin_config?.angka_per_kolom ?? 25,
        detik_per_kolom: ujian.kraepelin_config?.detik_per_kolom ?? 15,
        arah: ujian.kraepelin_config?.arah ?? 'bawah_ke_atas',
    };

    const totalCols = Math.max(5, cfg.jumlah_kolom);
    const rowsPerCol = Math.max(10, cfg.angka_per_kolom);
    const pairsPerCol = rowsPerCol - 1;
    const secondsPerCol = Math.max(10, cfg.detik_per_kolom);
    const isBottomUp = cfg.arah !== 'atas_ke_bawah';

    const [started, setStarted] = React.useState(false);
    const [grid] = React.useState<number[][]>(() =>
        generateGrid(totalCols, rowsPerCol),
    );
    const [colIdx, setColIdx] = React.useState(0);
    // pairStep: 0 .. pairsPerCol-1 (order of answering in current column)
    const [pairStep, setPairStep] = React.useState(0);
    const [colSecondsLeft, setColSecondsLeft] = React.useState(secondsPerCol);
    const [answers, setAnswers] = React.useState<Record<string, number>>({});
    const [submitting, setSubmitting] = React.useState(false);

    const answersRef = React.useRef(answers);
    answersRef.current = answers;
    const submittedRef = React.useRef(false);

    const submitKraepelin = React.useCallback(() => {
        if (submittedRef.current) return;
        submittedRef.current = true;
        setSubmitting(true);

        const currentAnswers = answersRef.current;
        let totalDijawab = 0;
        let totalBenar = 0;
        let totalSalah = 0;
        const perKolom: {
            kolom: number;
            dijawab: number;
            benar: number;
            salah: number;
        }[] = [];

        for (let c = 0; c < totalCols; c++) {
            let colDijawab = 0;
            let colBenar = 0;
            let colSalah = 0;
            const colNums = grid[c];

            for (let p = 0; p < pairsPerCol; p++) {
                const key = `${c}-${p}`;
                if (typeof currentAnswers[key] === 'number') {
                    colDijawab += 1;
                    const expected = (colNums[p] + colNums[p + 1]) % 10;
                    if (currentAnswers[key] === expected) {
                        colBenar += 1;
                    } else {
                        colSalah += 1;
                    }
                }
            }

            totalDijawab += colDijawab;
            totalBenar += colBenar;
            totalSalah += colSalah;
            perKolom.push({
                kolom: c + 1,
                dijawab: colDijawab,
                benar: colBenar,
                salah: colSalah,
            });
        }

        const akurasi =
            totalDijawab > 0
                ? Math.round((totalBenar / totalDijawab) * 10000) / 100
                : 0;

        const resultPayload: KraepelinResultPayload = {
            total_dijawab: totalDijawab,
            total_benar: totalBenar,
            total_salah: totalSalah,
            akurasi,
            rata_rata_per_kolom:
                Math.round((totalDijawab / totalCols) * 100) / 100,
            per_kolom: perKolom,
        };

        if (onComplete) {
            setSubmitting(false);
            onComplete(resultPayload);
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
                total_soal: totalCols * pairsPerCol,
                jawaban: {},
                kraepelin_result: resultPayload,
            },
            {
                onFinish: () => setSubmitting(false),
            },
        );
    }, [
        grid,
        onComplete,
        pairsPerCol,
        token,
        totalCols,
        ujian.id,
        ujian.nama_ujian,
        ujian.psikotes_id,
        ujian.source_type,
        ujian.ujian_id,
    ]);

    // Column countdown timer — auto-advances column, auto-submits at last column
    React.useEffect(() => {
        if (!started || submitting) return;

        const timer = window.setInterval(() => {
            setColSecondsLeft((prev) => {
                if (prev <= 1) {
                    if (colIdx + 1 >= totalCols) {
                        window.clearInterval(timer);
                        submitKraepelin();
                        return 0;
                    }
                    setColIdx((c) => c + 1);
                    setPairStep(0);
                    return secondsPerCol;
                }
                return prev - 1;
            });
        }, 1000);

        return () => window.clearInterval(timer);
    }, [
        started,
        submitting,
        colIdx,
        totalCols,
        secondsPerCol,
        submitKraepelin,
    ]);

    // Resolve actual pair index (row p & p+1) for current step
    const activePairIdx = isBottomUp ? pairsPerCol - 1 - pairStep : pairStep;
    const isColumnDone = pairStep >= pairsPerCol;

    const recordDigit = React.useCallback(
        (digit: number) => {
            if (!started || submitting || isColumnDone) return;
            const key = `${colIdx}-${activePairIdx}`;
            setAnswers((prev) => ({ ...prev, [key]: digit }));
            setPairStep((s) => Math.min(pairsPerCol, s + 1));
        },
        [started, submitting, isColumnDone, colIdx, activePairIdx, pairsPerCol],
    );

    const handleBackspace = React.useCallback(() => {
        if (!started || submitting || pairStep <= 0) return;
        const prevStep = pairStep - 1;
        const prevPairIdx = isBottomUp ? pairsPerCol - 1 - prevStep : prevStep;
        const key = `${colIdx}-${prevPairIdx}`;
        setAnswers((prev) => {
            const next = { ...prev };
            delete next[key];
            return next;
        });
        setPairStep(prevStep);
    }, [started, submitting, pairStep, isBottomUp, pairsPerCol, colIdx]);

    // Global keyboard support (0-9 + Backspace)
    React.useEffect(() => {
        if (!started || submitting) return;
        const onKeyDown = (e: KeyboardEvent) => {
            if (e.key >= '0' && e.key <= '9') {
                e.preventDefault();
                recordDigit(Number(e.key));
            } else if (e.key === 'Backspace') {
                e.preventDefault();
                handleBackspace();
            }
        };
        window.addEventListener('keydown', onKeyDown);
        return () => window.removeEventListener('keydown', onKeyDown);
    }, [started, submitting, recordDigit, handleBackspace]);

    if (!started) {
        return (
            <section
                className={
                    inPortal
                        ? 'mx-auto max-w-2xl'
                        : 'mx-auto max-w-2xl px-4 py-12 sm:px-6'
                }
            >
                <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <div className="flex items-center gap-3">
                        <div className="flex size-11 items-center justify-center rounded-2xl bg-blue-50 text-[#0547D4]">
                            <Grid3X3 className="size-5" />
                        </div>
                        <div>
                            <p className="text-[11px] font-bold tracking-wider text-[#0547D4] uppercase">
                                Psikotes Kraepelin
                            </p>
                            <h1 className="font-heading text-xl font-bold text-[#0B2545] sm:text-2xl">
                                {ujian.nama_ujian}
                            </h1>
                        </div>
                    </div>

                    <div className="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div className="rounded-2xl border border-slate-100 bg-slate-50 p-3.5 text-center">
                            <p className="text-[11px] font-medium text-slate-500">
                                Jumlah Kolom
                            </p>
                            <p className="mt-1 font-mono text-lg font-bold text-[#0B2545]">
                                {totalCols}
                            </p>
                        </div>
                        <div className="rounded-2xl border border-slate-100 bg-slate-50 p-3.5 text-center">
                            <p className="text-[11px] font-medium text-slate-500">
                                Angka / Kolom
                            </p>
                            <p className="mt-1 font-mono text-lg font-bold text-[#0B2545]">
                                {rowsPerCol}
                            </p>
                        </div>
                        <div className="rounded-2xl border border-slate-100 bg-slate-50 p-3.5 text-center">
                            <p className="text-[11px] font-medium text-slate-500">
                                Waktu / Kolom
                            </p>
                            <p className="mt-1 font-mono text-lg font-bold text-[#0547D4]">
                                {secondsPerCol} dtk
                            </p>
                        </div>
                        <div className="rounded-2xl border border-slate-100 bg-slate-50 p-3.5 text-center">
                            <p className="text-[11px] font-medium text-slate-500">
                                Arah
                            </p>
                            <p className="mt-1 inline-flex items-center gap-1 text-xs font-bold text-[#0B2545]">
                                {isBottomUp ? (
                                    <>
                                        <ArrowUp className="size-3.5 text-[#0547D4]" />
                                        Bawah → Atas
                                    </>
                                ) : (
                                    <>
                                        <ArrowDown className="size-3.5 text-[#0547D4]" />
                                        Atas → Bawah
                                    </>
                                )}
                            </p>
                        </div>
                    </div>

                    <div className="mt-6 rounded-2xl border border-blue-100 bg-blue-50/60 p-4 text-xs leading-relaxed text-slate-700">
                        <p className="flex items-center gap-1.5 font-bold text-[#0B2545]">
                            <Calculator className="size-4 text-[#0547D4]" />
                            Petunjuk Pengerjaan
                        </p>
                        <ul className="mt-2 list-disc space-y-1 pl-5">
                            <li>
                                Jumlahkan <strong>2 angka yang disorot</strong>,
                                lalu ketik <strong>digit satuannya saja</strong>{' '}
                                (contoh: <code>7 + 8 = 15</code> → ketik{' '}
                                <strong>5</strong>).
                            </li>
                            <li>
                                Gunakan tombol angka di keyboard (0–9) atau
                                numpad layar untuk menjawab cepat.
                            </li>
                            <li>
                                Setiap <strong>{secondsPerCol} detik</strong>,
                                kolom akan berpindah otomatis ke kolom
                                berikutnya hingga seluruh {totalCols} kolom
                                selesai.
                            </li>
                        </ul>
                    </div>

                    <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => router.post('/psikotes/cancel')}
                            className="w-full rounded-xl sm:w-auto"
                        >
                            Kembali
                        </Button>
                        <Button
                            type="button"
                            size="lg"
                            onClick={() => setStarted(true)}
                            className="w-full rounded-xl bg-[#0547D4] font-semibold hover:bg-[#043bb2] sm:w-auto sm:px-8"
                        >
                            <Play className="mr-2 size-4" />
                            Mulai Tes Kraepelin
                        </Button>
                    </div>
                </div>
            </section>
        );
    }

    const currentColNums = grid[colIdx];
    const numA = !isColumnDone ? currentColNums[activePairIdx] : null;
    const numB = !isColumnDone ? currentColNums[activePairIdx + 1] : null;
    const totalAnswered = Object.keys(answers).length;
    const colProgressPct = Math.round(((colIdx + 1) / totalCols) * 100);

    return (
        <section
            className={
                inPortal
                    ? 'mx-auto max-w-xl'
                    : 'mx-auto max-w-xl px-4 py-6 sm:px-6 sm:py-8'
            }
        >
            {/* Sticky Status Bar */}
            <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <p className="text-[11px] font-bold tracking-wider text-[#0547D4] uppercase">
                            {ujian.nama_ujian}
                        </p>
                        <p className="mt-0.5 text-sm font-bold text-[#0B2545]">
                            Kolom {colIdx + 1} dari {totalCols}{' '}
                            <span className="font-normal text-slate-500">
                                · {totalAnswered} terjawab
                            </span>
                        </p>
                    </div>
                    <div
                        className={`inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 font-mono text-base font-bold ${
                            colSecondsLeft <= 3
                                ? 'animate-pulse bg-rose-100 text-rose-700'
                                : colSecondsLeft <= 5
                                  ? 'bg-amber-100 text-amber-800'
                                  : 'bg-blue-50 text-[#0547D4]'
                        }`}
                    >
                        <Clock className="size-4" />
                        00:{String(colSecondsLeft).padStart(2, '0')}
                    </div>
                </div>
                <div className="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                    <div
                        className="h-full rounded-full bg-[#0547D4] transition-all duration-300"
                        style={{ width: `${colProgressPct}%` }}
                    />
                </div>
            </div>

            {/* Focused Active Pair Card */}
            <div className="mt-5 rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-8">
                {isColumnDone ? (
                    <div className="py-8">
                        <CheckCircle2 className="mx-auto size-10 text-emerald-600" />
                        <p className="mt-3 text-base font-bold text-[#0B2545]">
                            Kolom {colIdx + 1} selesai!
                        </p>
                        <p className="mt-1 text-xs text-slate-500">
                            {colIdx + 1 < totalCols
                                ? `Menunggu ${colSecondsLeft} detik untuk pindah otomatis ke Kolom ${colIdx + 2}...`
                                : 'Menyimpan hasil tes Kraepelin Anda...'}
                        </p>
                    </div>
                ) : (
                    <>
                        <div className="mb-4 flex items-center justify-between text-xs text-slate-500">
                            <span>
                                Pasangan {pairStep + 1} / {pairsPerCol}
                            </span>
                            <span className="inline-flex items-center gap-1 font-medium">
                                {isBottomUp ? (
                                    <>
                                        <ArrowUp className="size-3.5 text-[#0547D4]" />
                                        Bawah ke Atas
                                    </>
                                ) : (
                                    <>
                                        <ArrowDown className="size-3.5 text-[#0547D4]" />
                                        Atas ke Bawah
                                    </>
                                )}
                            </span>
                        </div>

                        <div className="mx-auto flex max-w-xs items-center justify-center gap-5 rounded-2xl border-2 border-blue-200 bg-blue-50/50 py-6">
                            <div className="flex flex-col items-center gap-2">
                                <span className="flex size-14 items-center justify-center rounded-2xl bg-white font-mono text-3xl font-bold text-[#0B2545] shadow-xs ring-1 ring-slate-200">
                                    {numA}
                                </span>
                                <span className="text-xs font-bold text-[#0547D4]">
                                    +
                                </span>
                                <span className="flex size-14 items-center justify-center rounded-2xl bg-white font-mono text-3xl font-bold text-[#0B2545] shadow-xs ring-1 ring-slate-200">
                                    {numB}
                                </span>
                            </div>
                            <span className="font-mono text-2xl font-bold text-slate-400">
                                =
                            </span>
                            <div className="flex size-16 items-center justify-center rounded-2xl border-2 border-dashed border-[#0547D4] bg-white font-mono text-3xl font-bold text-[#0547D4]">
                                ?
                            </div>
                        </div>

                        <p className="mt-3 text-[11px] text-slate-500">
                            Ketik angka <strong>0–9</strong> di keyboard atau
                            tekan tombol di bawah
                        </p>

                        {/* Touch-friendly Numpad */}
                        <div className="mx-auto mt-5 grid max-w-xs grid-cols-3 gap-2">
                            {[1, 2, 3, 4, 5, 6, 7, 8, 9].map((n) => (
                                <button
                                    key={n}
                                    type="button"
                                    onClick={() => recordDigit(n)}
                                    className="flex h-12 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-slate-50 font-mono text-lg font-bold text-slate-900 transition-colors hover:border-[#0547D4] hover:bg-blue-50 active:scale-95"
                                >
                                    {n}
                                </button>
                            ))}
                            <button
                                type="button"
                                onClick={handleBackspace}
                                disabled={pairStep === 0}
                                aria-label="Hapus jawaban sebelumnya"
                                className="flex h-12 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 disabled:opacity-40"
                            >
                                <Delete className="size-5" />
                            </button>
                            <button
                                type="button"
                                onClick={() => recordDigit(0)}
                                className="flex h-12 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-slate-50 font-mono text-lg font-bold text-slate-900 transition-colors hover:border-[#0547D4] hover:bg-blue-50 active:scale-95"
                            >
                                0
                            </button>
                            <button
                                type="button"
                                onClick={submitKraepelin}
                                disabled={submitting}
                                title="Selesaikan & kirim sekarang"
                                className="flex h-12 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                            >
                                {submitting ? (
                                    <Loader2 className="size-4 animate-spin" />
                                ) : (
                                    <Send className="size-4" />
                                )}
                            </button>
                        </div>
                    </>
                )}
            </div>
        </section>
    );
}

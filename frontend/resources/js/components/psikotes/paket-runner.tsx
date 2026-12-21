import { router } from '@inertiajs/react';
import { CheckCircle2, Layers } from 'lucide-react';
import * as React from 'react';
import { DiscRunner, type DiscResultPayload } from '@/components/psikotes/disc-runner';
import { ExamRunner, type UjianData } from '@/components/psikotes/exam-runner';
import { GrafisRunner, type GrafisResultPayload } from '@/components/psikotes/grafis-runner';
import {
    KraepelinRunner,
    type KraepelinResultPayload,
} from '@/components/psikotes/kraepelin-runner';

const MODULE_LABELS: Record<string, string> = {
    standar: 'Soal Standar / Logika',
    disc: 'Tes Kepribadian (DISC)',
    grafis: 'Tes Grafis (DAP)',
    kraepelin: 'Psikotes Kraepelin',
};

export function PaketRunner({
    ujian,
    token,
    inPortal = false,
}: {
    ujian: UjianData;
    token: string;
    inPortal?: boolean;
}) {
    const modules = React.useMemo(() => {
        if (Array.isArray(ujian.modules) && ujian.modules.length > 0) {
            return ujian.modules;
        }
        return [ujian.tipe_ujian && ujian.tipe_ujian !== 'paket' ? ujian.tipe_ujian : 'standar'];
    }, [ujian.modules, ujian.tipe_ujian]);

    const [stepIdx, setStepIdx] = React.useState(0);
    const [jawaban, setJawaban] = React.useState<Record<number, string | number | number[]>>({});
    const [discResult, setDiscResult] = React.useState<DiscResultPayload | null>(null);
    const [grafisResult, setGrafisResult] = React.useState<GrafisResultPayload | null>(null);

    const activeModule = modules[stepIdx] ?? modules[0];
    const isLast = stepIdx + 1 >= modules.length;

    const finalizePaket = React.useCallback(
        (overrides?: {
            jawaban?: Record<number, string | number | number[]>;
            disc_result?: DiscResultPayload | null;
            grafis_result?: GrafisResultPayload | null;
            kraepelin_result?: KraepelinResultPayload | null;
        }) => {
            router.post('/psikotes/submit', {
                ujian_id:
                    ujian.source_type === 'psikotes'
                        ? null
                        : (ujian.ujian_id ?? ujian.id),
                psikotes_id:
                    ujian.source_type === 'psikotes'
                        ? (ujian.psikotes_id ?? ujian.id)
                        : null,
                source_type: ujian.source_type ?? 'psikotes',
                token,
                nama_ujian: ujian.nama_ujian,
                total_soal: ujian.soal?.length ?? 0,
                jawaban: overrides?.jawaban ?? jawaban,
                disc_result: overrides?.disc_result ?? discResult,
                grafis_result: overrides?.grafis_result ?? grafisResult,
                kraepelin_result: overrides?.kraepelin_result ?? null,
            });
        },
        [discResult, grafisResult, jawaban, token, ujian],
    );

    return (
        <div className={inPortal ? 'space-y-4' : 'mx-auto max-w-5xl space-y-4 px-4 py-8'}>
            {modules.length > 1 && (
                <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <div className="mb-2 flex items-center justify-between text-xs font-bold text-slate-700">
                        <span className="inline-flex items-center gap-1.5">
                            <Layers className="size-4 text-indigo-600" />
                            {ujian.nama_ujian}
                        </span>
                        <span className="text-indigo-600">
                            Tahap {stepIdx + 1} dari {modules.length}
                        </span>
                    </div>
                    <div className="grid gap-2 sm:grid-cols-4">
                        {modules.map((mod, idx) => {
                            const done = idx < stepIdx;
                            const current = idx === stepIdx;
                            return (
                                <div
                                    key={mod}
                                    className={`flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold ${
                                        done
                                            ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                            : current
                                              ? 'border-indigo-500 bg-indigo-50 text-indigo-700'
                                              : 'border-slate-200 bg-slate-50 text-slate-500'
                                    }`}
                                >
                                    {done ? (
                                        <CheckCircle2 className="size-3.5 shrink-0 text-emerald-600" />
                                    ) : (
                                        <span className="font-mono">{idx + 1}.</span>
                                    )}
                                    <span className="truncate">
                                        {MODULE_LABELS[mod] ?? mod}
                                    </span>
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            {activeModule === 'standar' && (
                <ExamRunner
                    ujian={ujian}
                    token={token}
                    inPortal={inPortal}
                    onComplete={(ans) => {
                        setJawaban(ans);
                        if (isLast) {
                            finalizePaket({ jawaban: ans });
                        } else {
                            setStepIdx((s) => s + 1);
                        }
                    }}
                />
            )}

            {activeModule === 'disc' && (
                <DiscRunner
                    title={ujian.nama_ujian}
                    inPortal={inPortal}
                    mode={ujian.paket_config?.disc?.mode ?? 'most_least'}
                    durasiMenit={ujian.paket_config?.disc?.durasi_menit ?? 10}
                    submitLabel={isLast ? 'Kirim Semua Jawaban' : 'Lanjut ke Tahap Berikutnya'}
                    onComplete={(res) => {
                        setDiscResult(res);
                        if (isLast) {
                            finalizePaket({ disc_result: res });
                        } else {
                            setStepIdx((s) => s + 1);
                        }
                    }}
                />
            )}

            {activeModule === 'grafis' && (
                <GrafisRunner
                    title={ujian.nama_ujian}
                    inPortal={inPortal}
                    durasiMenit={ujian.paket_config?.grafis?.durasi_menit ?? 10}
                    instruksi={ujian.paket_config?.grafis?.instruksi}
                    submitLabel={isLast ? 'Kirim Semua Jawaban' : 'Lanjut ke Tahap Berikutnya'}
                    onComplete={(res) => {
                        setGrafisResult(res);
                        if (isLast) {
                            finalizePaket({ grafis_result: res });
                        } else {
                            setStepIdx((s) => s + 1);
                        }
                    }}
                />
            )}

            {activeModule === 'kraepelin' && (
                <KraepelinRunner
                    ujian={ujian}
                    token={token}
                    inPortal={inPortal}
                    onComplete={(res) => {
                        finalizePaket({ kraepelin_result: res });
                    }}
                />
            )}
        </div>
    );
}

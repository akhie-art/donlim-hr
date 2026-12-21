import { useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    CheckCircle2,
    KeyRound,
    Loader2,
} from 'lucide-react';
import * as React from 'react';
import { toast } from 'sonner';
import { useLanguage } from '@/components/language-provider';
import {
    ExamRunner,
    type UjianData,
} from '@/components/psikotes/exam-runner';
import { KraepelinRunner } from '@/components/psikotes/kraepelin-runner';
import { PaketRunner } from '@/components/psikotes/paket-runner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CandidatePortalLayout } from '@/layouts/candidate-portal-layout';
import {
    GLASS_CARD,
    GLASS_INPUT,
    type CandidatePortalPageProps,
} from '@/types/candidate-portal';

interface CandidatePsikotesPageProps extends CandidatePortalPageProps {
    activeToken?: string;
    activeUjian?: UjianData | null;
    psikotesError?: string | null;
}

function getStatusBadge(status: string, isZh: boolean) {
    if (status === 'Lulus') {
        return {
            label: isZh ? '通过' : 'Lulus',
            className:
                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        };
    }
    if (status === 'Tidak Lulus') {
        return {
            label: isZh ? '未通过' : 'Tidak Lulus',
            className: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200/70',
        };
    }
    if (status === 'selesai_dinilai') {
        return {
            label: isZh ? '已完成评分（不可重测）' : 'Selesai Dinilai',
            className:
                'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70',
        };
    }
    return {
        label: isZh ? 'HR 审核中（已提交）' : 'Direview HR',
        className: 'bg-amber-50 text-amber-800 ring-1 ring-amber-200/70',
    };
}

function PsikotesContent({
    candidate,
    riwayatPsikotes = [],
    activeToken = '',
    activeUjian = null,
    psikotesError = null,
}: CandidatePsikotesPageProps) {
    const { locale } = useLanguage();
    const isZh = locale === 'zh';
    const page = usePage<{
        errors?: { token?: string; api?: string };
    }>();

    const [completedAlert, setCompletedAlert] = React.useState<string | null>(
        null,
    );

    const psikotesForm = useForm({
        token: '',
        nik: candidate.nik,
    });

    if (activeUjian) {
        const mods = activeUjian.modules ?? [];
        const usePaketRunner =
            activeUjian.tipe_ujian === 'paket' ||
            mods.length > 1 ||
            mods.includes('disc') ||
            mods.includes('grafis');

        if (usePaketRunner) {
            return (
                <PaketRunner
                    ujian={activeUjian}
                    token={activeToken}
                    inPortal
                />
            );
        }
        if (activeUjian.tipe_ujian === 'kraepelin') {
            return (
                <KraepelinRunner
                    ujian={activeUjian}
                    token={activeToken}
                    inPortal
                />
            );
        }
        return (
            <ExamRunner ujian={activeUjian} token={activeToken} inPortal />
        );
    }

    const handleStartPsikotes = (e: React.FormEvent) => {
        e.preventDefault();
        setCompletedAlert(null);

        const normalizedToken = psikotesForm.data.token.trim().toUpperCase();
        const alreadyCompleted = riwayatPsikotes.some(
            (item) =>
                item.token_ujian &&
                item.token_ujian.trim().toUpperCase() === normalizedToken,
        );

        if (alreadyCompleted) {
            const msg = isZh
                ? '您已完成该口令的在线测评，无法重复参加测试。'
                : 'Anda sudah menyelesaikan psikotes untuk token ini dan tidak dapat mengikuti tes ulang.';
            setCompletedAlert(msg);
            toast.error(msg);
            return;
        }

        psikotesForm.post('/psikotes/start', {
            onError: (errors) => {
                const msg =
                    errors.token ||
                    (isZh
                        ? '无法开始测评，请检查您的口令。'
                        : 'Tidak dapat memulai psikotes. Periksa kembali token Anda.');
                toast.error(msg);
            },
        });
    };

    const tokenError =
        completedAlert ||
        psikotesForm.errors.token ||
        page.props.errors?.token ||
        psikotesError;

    return (
        <section className="space-y-5">
            <div>
                <h1 className="font-heading text-xl font-bold tracking-tight text-[#0B2545]">
                    {isZh ? '在线测评' : 'Psikotes Online'}
                </h1>
            </div>

            <form
                onSubmit={handleStartPsikotes}
                className={`${GLASS_CARD} p-5`}
            >
                <div className="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div className="flex-1">
                        <Label
                            htmlFor="portal-token"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '测评口令 (Token)' : 'Kode Token Ujian'}
                        </Label>
                        <div className="relative mt-1.5">
                            <KeyRound className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-[#0547D4]" />
                            <Input
                                id="portal-token"
                                value={psikotesForm.data.token}
                                onChange={(e) => {
                                    setCompletedAlert(null);
                                    psikotesForm.setData(
                                        'token',
                                        e.target.value.toUpperCase(),
                                    );
                                }}
                                placeholder="PSI-XXXXXX"
                                className={`h-11 rounded-xl pl-10 font-mono text-sm font-semibold tracking-widest uppercase placeholder:font-normal placeholder:tracking-wider ${GLASS_INPUT}`}
                                required
                            />
                        </div>
                    </div>
                    <Button
                        type="submit"
                        disabled={psikotesForm.processing}
                        className="h-11 w-full rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] px-6 text-sm font-semibold text-white shadow-md shadow-blue-600/20 hover:from-[#043bb2] hover:to-[#0547D4] sm:w-auto"
                    >
                        {psikotesForm.processing ? (
                            <Loader2 className="mr-1.5 size-4 animate-spin" />
                        ) : (
                            <ArrowUpRight className="mr-1.5 size-4" />
                        )}
                        {isZh ? '开始测评' : 'Mulai Tes'}
                    </Button>
                </div>
                {tokenError && (
                    <div
                        role="alert"
                        className="mt-3 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50/90 px-3.5 py-2.5 text-xs font-medium text-rose-800"
                    >
                        <AlertCircle className="mt-0.5 size-4 shrink-0 text-rose-600" />
                        <span>{tokenError}</span>
                    </div>
                )}
            </form>

            <div className={`${GLASS_CARD} p-5`}>
                <h2 className="mb-3 text-sm font-semibold text-slate-900">
                    {isZh ? '测评记录' : 'Riwayat Sesi'}
                </h2>
                {riwayatPsikotes.length === 0 ? (
                    <p className="py-6 text-center text-xs text-slate-500">
                        {isZh
                            ? '暂无在线测评记录。'
                            : 'Belum ada riwayat psikotes.'}
                    </p>
                ) : (
                    <div className="divide-y divide-white/80">
                        {riwayatPsikotes.map((item) => {
                            const badge = getStatusBadge(item.status, isZh);
                            return (
                                <div
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm"
                                >
                                    <div>
                                        <p className="font-semibold text-slate-900">
                                            {item.nama_ujian}
                                        </p>
                                        <p className="text-xs text-slate-500">
                                            {item.token_ujian && (
                                                <span className="font-mono">
                                                    {item.token_ujian} ·{' '}
                                                </span>
                                            )}
                                            {item.waktu_selesai ?? '-'}
                                        </p>
                                    </div>
                                    <span
                                        className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ${badge.className}`}
                                    >
                                        <CheckCircle2 className="size-3.5" />
                                        {badge.label}
                                    </span>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>
        </section>
    );
}

export default function CandidatePsikotesPage(
    props: CandidatePsikotesPageProps,
) {
    return (
        <CandidatePortalLayout
            activeTab="psikotes"
            title={{ id: 'Psikotes Online', zh: '在线测评' }}
            candidate={props.candidate}
            lamarans={props.lamarans}
            pemberkasanMcu={props.pemberkasanMcu}
            riwayatPsikotes={props.riwayatPsikotes}
            lowongans={props.lowongans}
            apiError={props.apiError}
        >
            <PsikotesContent {...props} />
        </CandidatePortalLayout>
    );
}

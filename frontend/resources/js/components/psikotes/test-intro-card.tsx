import { router } from '@inertiajs/react';
import { BookOpen, Clock, Play } from 'lucide-react';
import * as React from 'react';
import { Button } from '@/components/ui/button';

export interface IntroStatItem {
    label: string;
    value: React.ReactNode;
    highlight?: boolean;
}

export function TestIntroCard({
    icon,
    category,
    title,
    stats,
    instructions,
    startLabel,
    readSeconds = 30,
    onStart,
    onCancel,
    inPortal = false,
}: {
    icon: React.ReactNode;
    category: string;
    title: string;
    stats: IntroStatItem[];
    instructions: React.ReactNode[];
    startLabel: string;
    readSeconds?: number;
    onStart: () => void;
    onCancel?: () => void;
    inPortal?: boolean;
}) {
    const [secondsLeft, setSecondsLeft] = React.useState(readSeconds);

    React.useEffect(() => {
        if (secondsLeft <= 0) {
            onStart();
            return;
        }
        const t = window.setInterval(() => {
            setSecondsLeft((prev) => Math.max(0, prev - 1));
        }, 1000);
        return () => window.clearInterval(t);
    }, [secondsLeft, onStart]);

    return (
        <section
            className={
                inPortal
                    ? 'mx-auto max-w-2xl'
                    : 'mx-auto max-w-2xl px-4 py-12 sm:px-6'
            }
        >
            <div className="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <div className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-[#0547D4]">
                            {icon}
                        </div>
                        <div>
                            <p className="text-[11px] font-bold tracking-wider text-[#0547D4] uppercase">
                                {category}
                            </p>
                            <h1 className="font-heading text-xl font-bold text-[#0B2545] sm:text-2xl">
                                {title}
                            </h1>
                        </div>
                    </div>

                    <div className="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-3 py-1.5 font-mono text-xs font-bold text-[#0547D4]">
                        <Clock className="size-3.5" />
                        <span>Waktu Baca: {secondsLeft} dtk</span>
                    </div>
                </div>

                {stats.length > 0 && (
                    <div className="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {stats.map((s, idx) => (
                            <div
                                key={idx}
                                className="rounded-2xl border border-slate-100 bg-slate-50 p-3.5 text-center"
                            >
                                <p className="text-[11px] font-medium text-slate-500">
                                    {s.label}
                                </p>
                                <div
                                    className={`mt-1 font-mono text-lg font-bold ${
                                        s.highlight
                                            ? 'text-[#0547D4]'
                                            : 'text-[#0B2545]'
                                    }`}
                                >
                                    {s.value}
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                <div className="mt-6 rounded-2xl border border-blue-100 bg-blue-50/60 p-4 text-xs leading-relaxed text-slate-700">
                    <p className="flex items-center gap-1.5 font-bold text-[#0B2545]">
                        <BookOpen className="size-4 text-[#0547D4]" />
                        Petunjuk Pengerjaan
                    </p>
                    <ul className="mt-2 list-disc space-y-1.5 pl-5">
                        {instructions.map((item, i) => (
                            <li key={i}>{item}</li>
                        ))}
                        <li>
                            Waktu membaca petunjuk{' '}
                            <strong>{readSeconds} detik</strong>. Tes akan
                            dimulai otomatis saat waktu baca habis atau klik{' '}
                            <strong>{startLabel}</strong>.
                        </li>
                    </ul>
                </div>

                <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={
                            onCancel ?? (() => router.post('/psikotes/cancel'))
                        }
                        className="w-full rounded-xl sm:w-auto"
                    >
                        Kembali
                    </Button>
                    <Button
                        type="button"
                        size="lg"
                        onClick={onStart}
                        className="w-full rounded-xl bg-[#0547D4] font-semibold hover:bg-[#043bb2] sm:w-auto sm:px-8"
                    >
                        <Play className="mr-2 size-4" />
                        {startLabel} ({secondsLeft} dtk)
                    </Button>
                </div>
            </div>
        </section>
    );
}

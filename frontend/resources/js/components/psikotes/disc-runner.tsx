import { CheckCircle2, Clock, Send, UserCheck } from 'lucide-react';
import * as React from 'react';
import { TestIntroCard } from '@/components/psikotes/test-intro-card';
import { Button } from '@/components/ui/button';

export interface DiscResultPayload {
    mode: 'most_least' | 'likert';
    scores: { D: number; I: number; S: number; C: number };
    dominant: string;
    answers: Record<string, unknown>;
}

interface MostLeastItem {
    text: string;
    dim: 'D' | 'I' | 'S' | 'C';
}

const DISC_ROWS: MostLeastItem[][] = [
    [
        { text: 'Tegas dan berani mengambil risiko', dim: 'D' },
        { text: 'Mudah bergaul dan antusias', dim: 'I' },
        { text: 'Sabar dan penuh pertimbangan', dim: 'S' },
        { text: 'Teliti dan mengikuti aturan', dim: 'C' },
    ],
    [
        { text: 'Berorientasi pada hasil & target', dim: 'D' },
        { text: 'Suka meyakinkan dan memotivasi orang', dim: 'I' },
        { text: 'Tenang, stabil, dan dapat diandalkan', dim: 'S' },
        { text: 'Cermat memeriksa detail & fakta', dim: 'C' },
    ],
    [
        { text: 'Cepat mengambil keputusan', dim: 'D' },
        { text: 'Optimis dan ekspresif', dim: 'I' },
        { text: 'Pendengar yang baik dan suportif', dim: 'S' },
        { text: 'Sistematis dan terstruktur', dim: 'C' },
    ],
    [
        { text: 'Kompetitif dan suka tantangan', dim: 'D' },
        { text: 'Populer dan ramah kepada siapa saja', dim: 'I' },
        { text: 'Setia dan menghindari konflik', dim: 'S' },
        { text: 'Hati-hati dan analitis', dim: 'C' },
    ],
    [
        { text: 'Mandiri dan percaya diri', dim: 'D' },
        { text: 'Inspiratif dan penuh semangat', dim: 'I' },
        { text: 'Kooperatif dalam tim', dim: 'S' },
        { text: 'Akurat dan menjaga kualitas kerja', dim: 'C' },
    ],
    [
        { text: 'Langsung pada inti persoalan', dim: 'D' },
        { text: 'Menyenangkan dan humoris', dim: 'I' },
        { text: 'Konsisten dan tidak tergesa-gesa', dim: 'S' },
        { text: 'Disiplin dan teratur', dim: 'C' },
    ],
    [
        { text: 'Berani memimpin dan mengarahkan', dim: 'D' },
        { text: 'Terbuka dan mudah beradaptasi', dim: 'I' },
        { text: 'Toleran dan penuh empati', dim: 'S' },
        { text: 'Objektif dan mengutamakan logika', dim: 'C' },
    ],
    [
        { text: 'Gigih menghadapi hambatan', dim: 'D' },
        { text: 'Suka berbicara di depan banyak orang', dim: 'I' },
        { text: 'Menjaga keharmonisan lingkungan kerja', dim: 'S' },
        { text: 'Menghindari kesalahan sebisa mungkin', dim: 'C' },
    ],
    [
        { text: 'Berinisiatif tinggi tanpa menunggu perintah', dim: 'D' },
        { text: 'Spontan dan kreatif mencari ide', dim: 'I' },
        { text: 'Tekun menyelesaikan tugas rutin', dim: 'S' },
        { text: 'Terencana sebelum bertindak', dim: 'C' },
    ],
    [
        { text: 'Fokus mencapai sasaran secepatnya', dim: 'D' },
        { text: 'Menjalin relasi luas dengan cepat', dim: 'I' },
        { text: 'Menjaga kestabilan proses kerja', dim: 'S' },
        { text: 'Memastikan standar & SOP terpenuhi', dim: 'C' },
    ],
];

const DISC_LIKERT: Array<{ text: string; dim: 'D' | 'I' | 'S' | 'C' }> = [
    { text: 'Saya cepat mengambil keputusan saat situasi mendesak.', dim: 'D' },
    { text: 'Saya senang berinteraksi dan membangun relasi baru.', dim: 'I' },
    { text: 'Saya lebih nyaman dengan ritme kerja yang stabil dan terprediksi.', dim: 'S' },
    { text: 'Saya selalu memeriksa ulang detail pekerjaan sebelum diserahkan.', dim: 'C' },
    { text: 'Saya tertantang oleh target yang tinggi dan kompetitif.', dim: 'D' },
    { text: 'Saya mudah memengaruhi dan menyemangati rekan kerja.', dim: 'I' },
    { text: 'Saya sabar mendengarkan masalah orang lain hingga selesai.', dim: 'S' },
    { text: 'Saya bekerja paling baik jika ada prosedur dan aturan yang jelas.', dim: 'C' },
    { text: 'Saya berani menyampaikan pendapat secara langsung dan tegas.', dim: 'D' },
    { text: 'Saya cenderung optimis dan ceria dalam berbagai situasi.', dim: 'I' },
    { text: 'Saya berusaha menjaga keharmonisan dan menghindari konflik terbuka.', dim: 'S' },
    { text: 'Saya menganalisis data dan fakta sebelum menarik kesimpulan.', dim: 'C' },
    { text: 'Saya siap mengambil alih kendali ketika tim belum memiliki arah.', dim: 'D' },
    { text: 'Saya suka suasana kerja yang kolaboratif dan penuh komunikasi.', dim: 'I' },
    { text: 'Saya konsisten dan setia pada komitmen jangka panjang.', dim: 'S' },
    { text: 'Saya sangat memperhatikan ketepatan angka dan standar kualitas.', dim: 'C' },
    { text: 'Saya tidak ragu mengambil risiko yang terukur demi hasil besar.', dim: 'D' },
    { text: 'Saya sering menjadi pencair suasana dalam kelompok.', dim: 'I' },
    { text: 'Saya tetap tenang meski menghadapi tekanan atau keluhan.', dim: 'S' },
    { text: 'Saya membuat daftar rencana terstruktur sebelum memulai proyek.', dim: 'C' },
    { text: 'Saya fokus pada pencapaian hasil akhir dibanding proses yang bertele-tele.', dim: 'D' },
    { text: 'Saya senang memperoleh pengakuan dan apresiasi dari tim.', dim: 'I' },
    { text: 'Saya lebih suka menyelesaikan satu pekerjaan hingga tuntas sebelum berpindah.', dim: 'S' },
    { text: 'Saya kritis terhadap ketidaksesuaian dengan SOP yang berlaku.', dim: 'C' },
];

export function DiscRunner({
    title = 'Tes Kepribadian (DISC)',
    mode = 'most_least',
    durasiMenit = 10,
    onComplete,
    submitLabel = 'Lanjut ke Tahap Berikutnya',
    inPortal = true,
}: {
    title?: string;
    mode?: 'most_least' | 'likert' | string;
    durasiMenit?: number;
    onComplete: (result: DiscResultPayload) => void;
    submitLabel?: string;
    inPortal?: boolean;
}) {
    const normalizedMode: 'most_least' | 'likert' =
        mode === 'likert' ? 'likert' : 'most_least';

    const [started, setStarted] = React.useState(false);
    const [mostChoices, setMostChoices] = React.useState<Record<number, number>>({});
    const [leastChoices, setLeastChoices] = React.useState<Record<number, number>>({});
    const [likertAnswers, setLikertAnswers] = React.useState<Record<number, number>>({});
    const [secondsLeft, setSecondsLeft] = React.useState(durasiMenit * 60);
    const [errorMsg, setErrorMsg] = React.useState('');

    const computeAndSubmit = React.useCallback(
        (force = false) => {
            if (!force) {
                if (normalizedMode === 'most_least') {
                    for (let i = 0; i < DISC_ROWS.length; i++) {
                        if (mostChoices[i] === undefined || leastChoices[i] === undefined) {
                            setErrorMsg(`Baris #${i + 1} wajib memilih 1 Paling Sesuai (P) dan 1 Kurang Sesuai (K).`);
                            return;
                        }
                    }
                } else {
                    for (let i = 0; i < DISC_LIKERT.length; i++) {
                        if (!likertAnswers[i]) {
                            setErrorMsg(`Pernyataan #${i + 1} wajib diisi.`);
                            return;
                        }
                    }
                }
            }

            const scores = { D: 0, I: 0, S: 0, C: 0 };
            if (normalizedMode === 'most_least') {
                DISC_ROWS.forEach((row, idx) => {
                    const m = mostChoices[idx];
                    const l = leastChoices[idx];
                    if (m !== undefined && row[m]) scores[row[m].dim] += 2;
                    if (l !== undefined && row[l]) scores[row[l].dim] -= 1;
                });
            } else {
                DISC_LIKERT.forEach((item, idx) => {
                    scores[item.dim] += likertAnswers[idx] ?? 0;
                });
            }

            const maxVal = Math.max(scores.D, scores.I, scores.S, scores.C);
            const dominant = (['D', 'I', 'S', 'C'] as const)
                .filter((k) => scores[k] === maxVal)
                .join('/');

            onComplete({
                mode: normalizedMode,
                scores,
                dominant: dominant || '-',
                answers:
                    normalizedMode === 'most_least'
                        ? { most: mostChoices, least: leastChoices }
                        : likertAnswers,
            });
        },
        [leastChoices, likertAnswers, mostChoices, normalizedMode, onComplete],
    );

    React.useEffect(() => {
        if (!started) return;
        if (secondsLeft <= 0) {
            computeAndSubmit(true);
            return;
        }
        const t = window.setInterval(() => setSecondsLeft((s) => Math.max(0, s - 1)), 1000);
        return () => window.clearInterval(t);
    }, [secondsLeft, started, computeAndSubmit]);

    if (!started) {
        return (
            <TestIntroCard
                icon={<UserCheck className="size-5" />}
                category="Tes Kepribadian (DISC)"
                title={title}
                inPortal={inPortal}
                readSeconds={30}
                startLabel="Mulai Tes DISC"
                onStart={() => setStarted(true)}
                stats={[
                    {
                        label: 'Jumlah Item',
                        value:
                            normalizedMode === 'most_least'
                                ? `${DISC_ROWS.length} Kelompok`
                                : `${DISC_LIKERT.length} Butir`,
                    },
                    {
                        label: 'Durasi',
                        value: `${durasiMenit} mnt`,
                        highlight: true,
                    },
                    {
                        label: 'Format',
                        value:
                            normalizedMode === 'most_least'
                                ? 'Most / Least'
                                : 'Skala 1–5',
                    },
                    { label: 'Jawaban Benar', value: 'Tidak Ada' },
                ]}
                instructions={
                    normalizedMode === 'most_least'
                        ? [
                              <>
                                  Pada setiap kelompok pernyataan, pilih{' '}
                                  <strong>1 yang Paling Sesuai (P)</strong> dan{' '}
                                  <strong>1 yang Kurang Sesuai (K)</strong>{' '}
                                  dengan diri Anda.
                              </>,
                              'Tidak ada jawaban benar atau salah — jawablah secara jujur dan spontan.',
                          ]
                        : [
                              'Beri penilaian skala 1 (Sangat Tidak Setuju) sampai 5 (Sangat Setuju) pada setiap pernyataan.',
                              'Tidak ada jawaban benar atau salah — jawablah sesuai kondisi diri Anda.',
                          ]
                }
            />
        );
    }

    const mins = Math.floor(secondsLeft / 60);
    const secs = secondsLeft % 60;

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50/70 px-5 py-3.5">
                <div className="flex items-center gap-2.5">
                    <div className="flex size-9 items-center justify-center rounded-xl bg-amber-500 text-white">
                        <UserCheck className="size-5" />
                    </div>
                    <div>
                        <h3 className="text-sm font-bold text-slate-900">
                            Tes Kepribadian (DISC)
                        </h3>
                        <p className="text-xs text-slate-600">
                            {normalizedMode === 'most_least'
                                ? 'Pada setiap kelompok, pilih 1 yang Paling Sesuai (P) dan 1 yang Kurang Sesuai (K).'
                                : 'Beri penilaian 1 (Sangat Tidak Setuju) sampai 5 (Sangat Setuju).'}
                        </p>
                    </div>
                </div>
                <div className="inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 font-mono text-xs font-bold text-amber-700 ring-1 ring-amber-200">
                    <Clock className="size-3.5" />
                    {String(mins).padStart(2, '0')}:{String(secs).padStart(2, '0')}
                </div>
            </div>

            {errorMsg && (
                <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {errorMsg}
                </div>
            )}

            {normalizedMode === 'most_least' ? (
                <div className="grid gap-3 md:grid-cols-2">
                    {DISC_ROWS.map((row, rIdx) => (
                        <div
                            key={rIdx}
                            className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs"
                        >
                            <div className="mb-2.5 flex items-center justify-between">
                                <span className="inline-flex size-6 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-700">
                                    {rIdx + 1}
                                </span>
                                {mostChoices[rIdx] !== undefined &&
                                    leastChoices[rIdx] !== undefined && (
                                        <CheckCircle2 className="size-4 text-emerald-600" />
                                    )}
                            </div>
                            <div className="space-y-2">
                                {row.map((item, cIdx) => {
                                    const isMost = mostChoices[rIdx] === cIdx;
                                    const isLeast = leastChoices[rIdx] === cIdx;
                                    return (
                                        <div
                                            key={cIdx}
                                            className="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2 text-xs"
                                        >
                                            <span className="text-slate-800">{item.text}</span>
                                            <div className="flex shrink-0 items-center gap-1.5">
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        setErrorMsg('');
                                                        setMostChoices((p) => ({ ...p, [rIdx]: cIdx }));
                                                        if (leastChoices[rIdx] === cIdx) {
                                                            setLeastChoices((p) => {
                                                                const n = { ...p };
                                                                delete n[rIdx];
                                                                return n;
                                                            });
                                                        }
                                                    }}
                                                    className={`cursor-pointer rounded-lg px-2 py-1 text-[11px] font-bold transition ${
                                                        isMost
                                                            ? 'bg-emerald-600 text-white'
                                                            : 'border border-slate-200 bg-white text-slate-600 hover:bg-emerald-50'
                                                    }`}
                                                >
                                                    P
                                                </button>
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        setErrorMsg('');
                                                        setLeastChoices((p) => ({ ...p, [rIdx]: cIdx }));
                                                        if (mostChoices[rIdx] === cIdx) {
                                                            setMostChoices((p) => {
                                                                const n = { ...p };
                                                                delete n[rIdx];
                                                                return n;
                                                            });
                                                        }
                                                    }}
                                                    className={`cursor-pointer rounded-lg px-2 py-1 text-[11px] font-bold transition ${
                                                        isLeast
                                                            ? 'bg-rose-600 text-white'
                                                            : 'border border-slate-200 bg-white text-slate-600 hover:bg-rose-50'
                                                    }`}
                                                >
                                                    K
                                                </button>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                </div>
            ) : (
                <div className="space-y-3">
                    {DISC_LIKERT.map((item, idx) => (
                        <div
                            key={idx}
                            className="flex flex-col justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center"
                        >
                            <p className="text-sm font-medium text-slate-800">
                                <span className="mr-2 font-mono text-xs font-bold text-amber-600">
                                    #{idx + 1}
                                </span>
                                {item.text}
                            </p>
                            <div className="flex shrink-0 items-center gap-1.5">
                                {[1, 2, 3, 4, 5].map((val) => (
                                    <button
                                        key={val}
                                        type="button"
                                        onClick={() => {
                                            setErrorMsg('');
                                            setLikertAnswers((p) => ({ ...p, [idx]: val }));
                                        }}
                                        className={`size-9 cursor-pointer rounded-xl text-xs font-bold transition ${
                                            likertAnswers[idx] === val
                                                ? 'bg-amber-500 text-white shadow-sm'
                                                : 'border border-slate-200 bg-slate-50 text-slate-700 hover:bg-amber-50'
                                        }`}
                                    >
                                        {val}
                                    </button>
                                ))}
                            </div>
                        </div>
                    ))}
                </div>
            )}

            <div className="flex justify-end pt-2">
                <Button
                    type="button"
                    onClick={() => computeAndSubmit(false)}
                    className="gap-2 bg-amber-600 text-white hover:bg-amber-700"
                >
                    <Send className="size-4" />
                    {submitLabel}
                </Button>
            </div>
        </div>
    );
}

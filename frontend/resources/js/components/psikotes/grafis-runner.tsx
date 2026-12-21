import { Clock, Eraser, PenLine, RotateCcw, Send, Trash2 } from 'lucide-react';
import * as React from 'react';
import { TestIntroCard } from '@/components/psikotes/test-intro-card';
import { Button } from '@/components/ui/button';

export interface GrafisResultPayload {
    image_data: string;
    profile: {
        nama_tokoh: string;
        jenis_kelamin: string;
        usia: string;
        pekerjaan: string;
        hobi: string;
        cita_cita: string;
        kelebihan: string;
        kekurangan: string;
    };
}

export function GrafisRunner({
    title = 'Tes Grafis (Draw A Person / DAP)',
    durasiMenit = 10,
    instruksi = 'Gambarlah sosok manusia secara utuh (Draw A Person / DAP), lalu lengkapi profil karakter tokoh tersebut.',
    onComplete,
    submitLabel = 'Lanjut ke Tahap Berikutnya',
    inPortal = true,
}: {
    title?: string;
    durasiMenit?: number;
    instruksi?: string;
    onComplete: (result: GrafisResultPayload) => void;
    submitLabel?: string;
    inPortal?: boolean;
}) {
    const [started, setStarted] = React.useState(false);
    const canvasRef = React.useRef<HTMLCanvasElement | null>(null);
    const historyRef = React.useRef<string[]>([]);
    const drawingRef = React.useRef(false);

    const [color, setColor] = React.useState('#0f172a');
    const [brushSize, setBrushSize] = React.useState(3);
    const [eraser, setEraser] = React.useState(false);
    const [hasDrawn, setHasDrawn] = React.useState(false);
    const [secondsLeft, setSecondsLeft] = React.useState(durasiMenit * 60);
    const [errorMsg, setErrorMsg] = React.useState('');

    const [profile, setProfile] = React.useState({
        nama_tokoh: '',
        jenis_kelamin: '',
        usia: '',
        pekerjaan: '',
        hobi: '',
        cita_cita: '',
        kelebihan: '',
        kekurangan: '',
    });

    React.useEffect(() => {
        if (!started) return;
        const canvas = canvasRef.current;
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        historyRef.current = [canvas.toDataURL('image/png')];
    }, [started]);

    const getPos = (e: React.PointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current!;
        const rect = canvas.getBoundingClientRect();
        return {
            x: ((e.clientX - rect.left) / rect.width) * canvas.width,
            y: ((e.clientY - rect.top) / rect.height) * canvas.height,
        };
    };

    const startDraw = (e: React.PointerEvent<HTMLCanvasElement>) => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx) return;
        e.currentTarget.setPointerCapture(e.pointerId);
        drawingRef.current = true;
        const { x, y } = getPos(e);
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        ctx.strokeStyle = eraser ? '#ffffff' : color;
        ctx.lineWidth = eraser ? brushSize * 3 : brushSize;
    };

    const moveDraw = (e: React.PointerEvent<HTMLCanvasElement>) => {
        if (!drawingRef.current) return;
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx) return;
        const { x, y } = getPos(e);
        ctx.lineTo(x, y);
        ctx.stroke();
        setHasDrawn(true);
    };

    const endDraw = () => {
        if (!drawingRef.current) return;
        drawingRef.current = false;
        const canvas = canvasRef.current;
        if (!canvas) return;
        historyRef.current = [
            ...historyRef.current.slice(-19),
            canvas.toDataURL('image/png'),
        ];
    };

    const handleUndo = () => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx || historyRef.current.length <= 1) return;
        historyRef.current.pop();
        const prev = historyRef.current[historyRef.current.length - 1];
        const img = new Image();
        img.onload = () => {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0);
        };
        img.src = prev;
    };

    const handleClear = () => {
        const canvas = canvasRef.current;
        const ctx = canvas?.getContext('2d');
        if (!canvas || !ctx) return;
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        historyRef.current = [canvas.toDataURL('image/png')];
        setHasDrawn(false);
    };

    const submitGrafis = React.useCallback(
        (force = false) => {
            if (!force && !hasDrawn) {
                setErrorMsg('Silakan gambar sosok manusia terlebih dahulu pada kanvas.');
                return;
            }
            const image_data =
                canvasRef.current?.toDataURL('image/png') ?? '';
            onComplete({ image_data, profile });
        },
        [hasDrawn, onComplete, profile],
    );

    React.useEffect(() => {
        if (!started) return;
        if (secondsLeft <= 0) {
            submitGrafis(true);
            return;
        }
        const t = window.setInterval(
            () => setSecondsLeft((s) => Math.max(0, s - 1)),
            1000,
        );
        return () => window.clearInterval(t);
    }, [secondsLeft, started, submitGrafis]);

    if (!started) {
        return (
            <TestIntroCard
                icon={<PenLine className="size-5" />}
                category="Tes Grafis (DAP)"
                title={title}
                inPortal={inPortal}
                readSeconds={30}
                startLabel="Mulai Tes Grafis"
                onStart={() => setStarted(true)}
                stats={[
                    { label: 'Media', value: 'Kanvas Digital' },
                    {
                        label: 'Durasi',
                        value: `${durasiMenit} mnt`,
                        highlight: true,
                    },
                    { label: 'Profil Tokoh', value: '8 Isian' },
                    { label: 'Alat Bantu', value: 'Undo / Warna' },
                ]}
                instructions={[
                    instruksi,
                    'Gunakan mouse, trackpad, atau layar sentuh untuk menggambar langsung di kanvas.',
                    'Setelah selesai menggambar, lengkapi 8 kolom profil karakter tokoh di sebelah kanan.',
                ]}
            />
        );
    }

    const mins = Math.floor(secondsLeft / 60);
    const secs = secondsLeft % 60;

    return (
        <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50/70 px-5 py-3.5">
                <div className="flex items-center gap-2.5">
                    <div className="flex size-9 items-center justify-center rounded-xl bg-emerald-600 text-white">
                        <PenLine className="size-5" />
                    </div>
                    <div>
                        <h3 className="text-sm font-bold text-slate-900">
                            Tes Grafis (Draw A Person / DAP)
                        </h3>
                        <p className="text-xs text-slate-600">{instruksi}</p>
                    </div>
                </div>
                <div className="inline-flex items-center gap-1.5 rounded-xl bg-white px-3 py-1.5 font-mono text-xs font-bold text-emerald-700 ring-1 ring-emerald-200">
                    <Clock className="size-3.5" />
                    {String(mins).padStart(2, '0')}:{String(secs).padStart(2, '0')}
                </div>
            </div>

            {errorMsg && (
                <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700">
                    {errorMsg}
                </div>
            )}

            <div className="grid gap-4 lg:grid-cols-12">
                <div className="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 lg:col-span-7">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div className="flex items-center gap-1.5">
                            {['#0f172a', '#2563eb', '#dc2626', '#16a34a'].map((c) => (
                                <button
                                    key={c}
                                    type="button"
                                    onClick={() => {
                                        setColor(c);
                                        setEraser(false);
                                    }}
                                    style={{ backgroundColor: c }}
                                    className={`size-6 cursor-pointer rounded-full border-2 ${
                                        !eraser && color === c
                                            ? 'border-amber-400 ring-2 ring-amber-200'
                                            : 'border-white'
                                    }`}
                                />
                            ))}
                            <button
                                type="button"
                                onClick={() => setEraser((e) => !e)}
                                className={`ml-2 inline-flex cursor-pointer items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold ${
                                    eraser
                                        ? 'bg-slate-900 text-white'
                                        : 'border border-slate-200 bg-slate-50 text-slate-700'
                                }`}
                            >
                                <Eraser className="size-3.5" />
                                Penghapus
                            </button>
                            <select
                                value={brushSize}
                                onChange={(e) => setBrushSize(Number(e.target.value))}
                                className="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs"
                            >
                                <option value={2}>Tipis</option>
                                <option value={3}>Sedang</option>
                                <option value={6}>Tebal</option>
                            </select>
                        </div>
                        <div className="flex items-center gap-1.5">
                            <button
                                type="button"
                                onClick={handleUndo}
                                className="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                <RotateCcw className="size-3.5" />
                                Undo
                            </button>
                            <button
                                type="button"
                                onClick={handleClear}
                                className="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50"
                            >
                                <Trash2 className="size-3.5" />
                                Bersihkan
                            </button>
                        </div>
                    </div>

                    <canvas
                        ref={canvasRef}
                        width={640}
                        height={460}
                        onPointerDown={startDraw}
                        onPointerMove={moveDraw}
                        onPointerUp={endDraw}
                        onPointerCancel={endDraw}
                        className="w-full touch-none rounded-xl border border-slate-200 bg-white shadow-inner"
                    />
                </div>

                <div className="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 lg:col-span-5">
                    <h4 className="text-xs font-bold tracking-wide text-slate-700 uppercase">
                        Profil Karakter Tokoh (8 Isian)
                    </h4>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                        {[
                            ['nama_tokoh', 'Nama Tokoh'],
                            ['jenis_kelamin', 'Jenis Kelamin'],
                            ['usia', 'Usia'],
                            ['pekerjaan', 'Pekerjaan'],
                            ['hobi', 'Hobi'],
                            ['cita_cita', 'Cita-cita'],
                            ['kelebihan', 'Kelebihan'],
                            ['kekurangan', 'Kekurangan'],
                        ].map(([key, label]) => (
                            <div key={key}>
                                <label className="block text-[11px] font-semibold text-slate-600">
                                    {label}
                                </label>
                                <input
                                    type="text"
                                    value={profile[key as keyof typeof profile]}
                                    onChange={(e) =>
                                        setProfile((p) => ({
                                            ...p,
                                            [key]: e.target.value,
                                        }))
                                    }
                                    className="mt-1 h-9 w-full rounded-lg border border-slate-200 px-3 text-xs text-slate-900 outline-none focus:border-emerald-500"
                                />
                            </div>
                        ))}
                    </div>
                </div>
            </div>

            <div className="flex justify-end pt-2">
                <Button
                    type="button"
                    onClick={() => submitGrafis(false)}
                    className="gap-2 bg-emerald-600 text-white hover:bg-emerald-700"
                >
                    <Send className="size-4" />
                    {submitLabel}
                </Button>
            </div>
        </div>
    );
}

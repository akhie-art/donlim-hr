import React, { useMemo, useState } from 'react';
import {
    AlertCircle,
    ArrowDown,
    ArrowLeft,
    ArrowUp,
    BookOpen,
    Check,
    CheckCircle2,
    Copy,
    Download,
    Eye,
    FileSpreadsheet,
    FileText,
    Grid3X3,
    Layers,
    Loader2,
    PenLine,
    Plus,
    Save,
    Scale,
    Trash2,
    Upload,
    UserCheck,
    X,
} from 'lucide-react';
import BankSoalModal from './BankSoalModal';
import KraepelinPanel from './KraepelinPanel';

const QUESTION_TYPES = [
    { value: 'pg', label: 'Pilihan Ganda' },
    { value: 'pg_kompleks', label: 'PG Kompleks' },
    { value: 'bs', label: 'Benar / Salah' },
    { value: 'ur', label: 'Uraian' },
];

const DEFAULT_KRAEPELIN = {
    jumlah_kolom: 40,
    angka_per_kolom: 25,
    detik_per_kolom: 15,
    arah: 'bawah_ke_atas',
};

const DEFAULT_PAKET_CONFIG = {
    disc: {
        mode: 'most_least',
        durasi_menit: 10,
    },
    grafis: {
        durasi_menit: 10,
        instruksi:
            'Gambarlah sosok manusia secara utuh (Draw A Person / DAP), lalu lengkapi profil karakter tokoh tersebut.',
    },
};

const PSIKOTES_MODULE_CARDS = [
    {
        id: 'standar',
        title: 'Soal Standar / Logika',
        desc: 'Pilihan Ganda, PG Kompleks, Benar/Salah, dan Uraian — mendukung impor dari Bank Soal.',
        color: 'blue',
        Icon: FileText,
    },
    {
        id: 'disc',
        title: 'Tes Kepribadian (DISC)',
        desc: 'Pemetaan profil D/I/S/C (10 baris Most/Least atau 24 pernyataan Likert).',
        color: 'amber',
        Icon: UserCheck,
    },
    {
        id: 'grafis',
        title: 'Tes Grafis (DAP)',
        desc: 'Kanvas gambar manusia (Draw A Person) + 8 isian profil karakter tokoh.',
        color: 'emerald',
        Icon: PenLine,
    },
    {
        id: 'kraepelin',
        title: 'Psikotes Kraepelin',
        desc: 'Tes kecepatan, ketelitian, konsistensi & ketahanan dengan deret kolom angka berwaktu.',
        color: 'purple',
        Icon: Grid3X3,
    },
];

function createBlankQuestion(defaultBobot = 10) {
    return {
        _uid: `q-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
        soal_id: null,
        tipe: 'pg',
        bobot: defaultBobot,
        kategori: '',
        pertanyaan: '',
        opsi: ['', '', '', ''],
        jawaban_index: 0,
        kunci_ganda: [0],
        jawaban_singkat: 'benar',
        kunci: '',
    };
}

function normalizeInitialQuestions(list) {
    if (!Array.isArray(list)) return [];
    return list.map((item, idx) => ({
        _uid: `q-init-${idx}-${item.soal_id ?? idx}`,
        soal_id: item.soal_id ?? null,
        tipe: item.tipe ?? 'pg',
        bobot: Number(item.bobot ?? 10),
        kategori: item.kategori ?? '',
        pertanyaan: item.pertanyaan ?? '',
        opsi:
            Array.isArray(item.opsi) && item.opsi.length >= 2
                ? item.opsi.map((o) =>
                      typeof o === 'object' && o !== null
                          ? String(o.item ?? '')
                          : String(o ?? ''),
                  )
                : ['', '', '', ''],
        jawaban_index: Number(item.jawaban_index ?? 0),
        kunci_ganda: Array.isArray(item.kunci_ganda)
            ? item.kunci_ganda.map(Number)
            : [0],
        jawaban_singkat: item.jawaban_singkat ?? 'benar',
        kunci: item.kunci ?? '',
    }));
}

export default function UjianBuilderApp({
    mode = 'create',
    builderKind = 'ujian',
    canCreateKraepelin = true,
    initialUjian = null,
    departemens = [],
    posisis = [],
    karyawans = [],
    endpoints = {},
    csrfToken = '',
}) {
    const isPsikotes = builderKind === 'psikotes';
    const initialModules = useMemo(() => {
        if (
            Array.isArray(initialUjian?.modules) &&
            initialUjian.modules.length > 0
        ) {
            return initialUjian.modules;
        }
        const t = initialUjian?.tipe_ujian ?? 'standar';
        return t === 'paket' ? ['standar'] : [t];
    }, [initialUjian]);

    const [namaUjian, setNamaUjian] = useState(initialUjian?.nama_ujian ?? '');
    const [tipeUjian, setTipeUjian] = useState(
        initialUjian?.tipe_ujian ?? 'standar',
    );
    const [selectedModules, setSelectedModules] = useState(initialModules);
    const [paketConfig, setPaketConfig] = useState(() => ({
        disc: {
            ...DEFAULT_PAKET_CONFIG.disc,
            ...(initialUjian?.paket_config?.disc ?? {}),
        },
        grafis: {
            ...DEFAULT_PAKET_CONFIG.grafis,
            ...(initialUjian?.paket_config?.grafis ?? {}),
        },
    }));
    const [durasiMenit, setDurasiMenit] = useState(
        Number(initialUjian?.durasi_menit ?? 60),
    );
    const [jenis, setJenis] = useState(initialUjian?.jenis ?? 'karyawan_baru');
    const [departemenId, setDepartemenId] = useState(
        initialUjian?.departemen_id ? String(initialUjian.departemen_id) : '',
    );
    const [posisi, setPosisi] = useState(initialUjian?.posisi ?? '');
    const [karyawanId, setKaryawanId] = useState(
        initialUjian?.karyawan_id ? String(initialUjian.karyawan_id) : '',
    );
    const [kraepelinConfig, setKraepelinConfig] = useState({
        ...DEFAULT_KRAEPELIN,
        ...(initialUjian?.kraepelin_config ?? {}),
    });
    const [questions, setQuestions] = useState(() =>
        normalizeInitialQuestions(initialUjian?.butir_soal ?? []),
    );
    const isMultiModule = isPsikotes && selectedModules.length > 1;
    const getTesLabel = (modId) => {
        const idx = selectedModules.indexOf(modId);
        return idx >= 0 ? `Tes ${idx + 1}` : '';
    };
    const tesNumberLabel = (modId, title) =>
        isMultiModule ? `${getTesLabel(modId)} — ${title}` : title;

    const [previewMode, setPreviewMode] = useState(false);
    const [bankModalOpen, setBankModalOpen] = useState(false);
    const [templateModalOpen, setTemplateModalOpen] = useState(false);
    const [psikotesTemplates, setPsikotesTemplates] = useState([]);
    const [loadingTemplates, setLoadingTemplates] = useState(false);
    const [importModalOpen, setImportModalOpen] = useState(false);
    const [importFile, setImportFile] = useState(null);
    const [importingExcel, setImportingExcel] = useState(false);
    const [importError, setImportError] = useState('');
    const [saving, setSaving] = useState(false);
    const [errorMessage, setErrorMessage] = useState('');
    const [savedToast, setSavedToast] = useState('');

    const totalBobot = useMemo(
        () => questions.reduce((sum, q) => sum + (Number(q.bobot) || 0), 0),
        [questions],
    );

    const existingSoalIds = useMemo(
        () => questions.map((q) => q.soal_id).filter(Boolean),
        [questions],
    );

    const kraepelinEstimatedMinutes = Math.max(
        1,
        Math.ceil(
            (kraepelinConfig.jumlah_kolom * kraepelinConfig.detik_per_kolom) /
                60,
        ),
    );

    const addQuestion = () => {
        setQuestions((prev) => [...prev, createBlankQuestion(10)]);
        setPreviewMode(false);
    };

    const updateQuestion = (uid, patch) => {
        setQuestions((prev) =>
            prev.map((q) => (q._uid === uid ? { ...q, ...patch } : q)),
        );
    };

    const removeQuestion = (uid) => {
        setQuestions((prev) => prev.filter((q) => q._uid !== uid));
    };

    const duplicateQuestion = (uid) => {
        setQuestions((prev) => {
            const idx = prev.findIndex((q) => q._uid === uid);
            if (idx === -1) return prev;
            const copy = {
                ...prev[idx],
                _uid: `q-dup-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
                soal_id: null,
                opsi: [...prev[idx].opsi],
                kunci_ganda: [...prev[idx].kunci_ganda],
            };
            const next = [...prev];
            next.splice(idx + 1, 0, copy);
            return next;
        });
    };

    const moveQuestion = (idx, dir) => {
        const target = idx + dir;
        if (target < 0 || target >= questions.length) return;
        setQuestions((prev) => {
            const next = [...prev];
            const [item] = next.splice(idx, 1);
            next.splice(target, 0, item);
            return next;
        });
    };

    const distributeWeightsEvenly = () => {
        if (questions.length === 0) return;
        const base = Math.floor(100 / questions.length);
        let remainder = 100 - base * questions.length;
        setQuestions((prev) =>
            prev.map((q) => {
                const extra = remainder > 0 ? 1 : 0;
                if (remainder > 0) remainder -= 1;
                return { ...q, bobot: Math.max(1, base + extra) };
            }),
        );
    };

    const handleImportFromBank = (selectedItems) => {
        const imported = normalizeInitialQuestions(selectedItems);
        setQuestions((prev) => [...prev, ...imported]);
    };

    const openTemplateModal = async () => {
        setTemplateModalOpen(true);
        if (psikotesTemplates.length > 0 || !endpoints.templatesUrl) return;
        setLoadingTemplates(true);
        try {
            const res = await fetch(endpoints.templatesUrl, {
                headers: { Accept: 'application/json' },
            });
            const json = await res.json();
            setPsikotesTemplates(Array.isArray(json.data) ? json.data : []);
        } catch {
            setPsikotesTemplates([]);
        } finally {
            setLoadingTemplates(false);
        }
    };

    const handleApplyPsikotesTemplate = (tpl) => {
        const imported = normalizeInitialQuestions(tpl.butir_soal ?? []);
        setQuestions((prev) => [...prev, ...imported]);
        if (!namaUjian.trim()) {
            setNamaUjian(tpl.nama);
        }
        setTemplateModalOpen(false);
    };

    const handleImportExcelSubmit = async (e) => {
        e.preventDefault();
        if (!importFile || !endpoints.importExcelUrl) return;
        setImportError('');
        setImportingExcel(true);
        try {
            const fd = new FormData();
            fd.append('file', importFile);
            const res = await fetch(endpoints.importExcelUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: fd,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(
                    data.message || 'Gagal mengimpor file Excel soal.',
                );
            }
            const imported = normalizeInitialQuestions(data.items ?? []);
            if (imported.length === 0) {
                setImportError(
                    data.errors?.[0] ||
                        'Tidak ada butir soal valid yang ditemukan pada file.',
                );
                return;
            }
            setQuestions((prev) => [...prev, ...imported]);
            setSavedToast(
                `Berhasil mengimpor ${imported.length} soal dari Excel.` +
                    (data.skipped ? ` (${data.skipped} baris dilewati)` : ''),
            );
            setImportModalOpen(false);
            setImportFile(null);
        } catch (err) {
            setImportError(err.message || 'Terjadi kesalahan saat import.');
        } finally {
            setImportingExcel(false);
        }
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setErrorMessage('');
        setSavedToast('');

        if (!namaUjian.trim()) {
            setErrorMessage('Nama ujian wajib diisi.');
            return;
        }
        if (!isPsikotes && jenis === 'departemen' && !departemenId) {
            setErrorMessage(
                'Pilih departemen terlebih dahulu untuk target Per Departemen.',
            );
            return;
        }
        if (!isPsikotes && jenis === 'perorangan' && !karyawanId) {
            setErrorMessage(
                'Pilih karyawan terlebih dahulu untuk target Perorangan.',
            );
            return;
        }

        const hasStandar = isPsikotes
            ? selectedModules.includes('standar')
            : tipeUjian === 'standar';
        const hasKraepelin = isPsikotes
            ? selectedModules.includes('kraepelin')
            : tipeUjian === 'kraepelin';

        if (hasStandar) {
            if (isPsikotes && questions.length === 0) {
                setErrorMessage(
                    'Tambahkan minimal 1 butir soal untuk modul Soal Standar / Logika.',
                );
                return;
            }
            for (let i = 0; i < questions.length; i++) {
                const q = questions[i];
                if (!q.pertanyaan.trim()) {
                    setErrorMessage(`Pertanyaan pada Soal #${i + 1} masih kosong.`);
                    return;
                }
                if (q.tipe === 'pg' || q.tipe === 'pg_kompleks') {
                    const filledOpsi = q.opsi.filter((o) => o.trim() !== '');
                    if (filledOpsi.length < 2) {
                        setErrorMessage(
                            `Soal #${i + 1} minimal harus memiliki 2 opsi jawaban yang terisi.`,
                        );
                        return;
                    }
                    if (q.tipe === 'pg_kompleks' && q.kunci_ganda.length === 0) {
                        setErrorMessage(
                            `Soal #${i + 1} (PG Kompleks) wajib memiliki minimal 1 kunci jawaban benar.`,
                        );
                        return;
                    }
                }
            }
        }

        const effectiveTipe = isPsikotes
            ? selectedModules.length > 1
                ? 'paket'
                : (selectedModules[0] ?? 'standar')
            : tipeUjian;

        const computedPsikotesDuration =
            (selectedModules.includes('standar') ? Number(durasiMenit) || 30 : 0) +
            (selectedModules.includes('disc')
                ? Number(paketConfig.disc?.durasi_menit) || 10
                : 0) +
            (selectedModules.includes('grafis')
                ? Number(paketConfig.grafis?.durasi_menit) || 10
                : 0) +
            (selectedModules.includes('kraepelin')
                ? kraepelinEstimatedMinutes
                : 0);

        const payload = {
            nama_ujian: namaUjian.trim(),
            tipe_ujian: effectiveTipe,
            durasi_menit: isPsikotes
                ? Math.max(1, computedPsikotesDuration)
                : tipeUjian === 'kraepelin'
                  ? kraepelinEstimatedMinutes
                  : Number(durasiMenit) || 60,
            jenis: isPsikotes ? 'rekrutmen' : jenis,
            departemen_id: isPsikotes
                ? departemenId
                    ? Number(departemenId)
                    : null
                : jenis === 'departemen'
                  ? Number(departemenId)
                  : null,
            karyawan_id: isPsikotes
                ? null
                : jenis === 'perorangan'
                  ? Number(karyawanId)
                  : null,
            ...(isPsikotes
                ? {
                      posisi: posisi.trim() || null,
                      modules: selectedModules,
                      paket_config: paketConfig,
                  }
                : {}),
            kraepelin_config: hasKraepelin ? kraepelinConfig : null,
            butir_soal: hasStandar
                ? questions.map((q) => ({
                      soal_id: q.soal_id,
                      tipe: q.tipe,
                      bobot: Number(q.bobot) || 10,
                      kategori: q.kategori.trim() || null,
                      pertanyaan: q.pertanyaan.trim(),
                      opsi:
                          q.tipe === 'pg' || q.tipe === 'pg_kompleks'
                              ? q.opsi.map((text) => text.trim())
                              : [],
                      jawaban_index:
                          q.tipe === 'pg' ? Number(q.jawaban_index) : null,
                      kunci_ganda:
                          q.tipe === 'pg_kompleks' ? q.kunci_ganda : [],
                      jawaban_singkat:
                          q.tipe === 'bs' ? q.jawaban_singkat : null,
                      kunci: q.tipe === 'ur' ? q.kunci.trim() : null,
                  }))
                : [],
        };

        setSaving(true);
        try {
            const url =
                mode === 'edit' ? endpoints.updateUrl : endpoints.storeUrl;
            const method = mode === 'edit' ? 'PUT' : 'POST';

            const res = await fetch(url, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const json = await res.json();
            if (!res.ok) {
                const firstErr = json.errors
                    ? Object.values(json.errors).flat()[0]
                    : null;
                setErrorMessage(
                    firstErr || json.message || 'Gagal menyimpan ujian.',
                );
                return;
            }

            setSavedToast(json.message || 'Ujian berhasil disimpan!');
            if (mode === 'create' && json.edit_url) {
                window.location.href = json.edit_url;
            } else if (json.redirect_url && mode !== 'edit') {
                window.location.href = json.redirect_url;
            }
        } catch {
            setErrorMessage(
                'Terjadi kesalahan jaringan saat menyimpan ujian.',
            );
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            {/* Sticky Header Action Bar */}
            <div className="sticky top-16 z-20 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white/95 px-5 py-3.5 shadow-sm backdrop-blur-md dark:border-white/10 dark:bg-gray-900/95">
                <div className="flex items-center gap-3">
                    <a
                        href={endpoints.indexUrl || '/admin/ujians'}
                        className="inline-flex size-9 items-center justify-center rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/10"
                        title="Kembali ke Daftar Ujian"
                    >
                        <ArrowLeft className="size-4" />
                    </a>
                    <div>
                        <div className="flex items-center gap-2">
                            <h2 className="text-base font-bold text-slate-900 dark:text-white">
                                {mode === 'edit'
                                    ? 'Edit Ujian'
                                    : 'Buat Ujian Baru'}
                            </h2>
                            <span
                                className={`rounded-full px-2.5 py-0.5 text-[11px] font-bold ${
                                    tipeUjian === 'kraepelin'
                                        ? 'bg-purple-100 text-purple-700 dark:bg-purple-500/20 dark:text-purple-300'
                                        : 'bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300'
                                }`}
                            >
                                {tipeUjian === 'kraepelin'
                                    ? 'Psikotes Kraepelin'
                                    : 'Ujian Standar'}
                            </span>
                        </div>
                        <p className="text-xs text-slate-500 dark:text-slate-400">
                            {tipeUjian === 'kraepelin'
                                ? `${kraepelinConfig.jumlah_kolom} kolom × ${kraepelinConfig.angka_per_kolom} angka · ~${kraepelinEstimatedMinutes} menit`
                                : `${questions.length} butir soal · Total bobot ${totalBobot} poin`}
                        </p>
                    </div>
                </div>

                <div className="flex items-center gap-2.5">
                    {tipeUjian === 'standar' && (
                        <span
                            className={`hidden items-center gap-1.5 rounded-xl px-3 py-1.5 font-mono text-xs font-bold sm:inline-flex ${
                                totalBobot === 100
                                    ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300'
                                    : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200 dark:bg-amber-500/15 dark:text-amber-300'
                            }`}
                        >
                            {totalBobot === 100 && (
                                <CheckCircle2 className="size-3.5" />
                            )}
                            {totalBobot} / 100 Poin
                        </span>
                    )}
                    <button
                        type="submit"
                        disabled={saving}
                        className="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-xs font-bold text-white shadow-sm transition-colors hover:bg-blue-700 disabled:opacity-60"
                    >
                        {saving ? (
                            <Loader2 className="size-4 animate-spin" />
                        ) : (
                            <Save className="size-4" />
                        )}
                        {mode === 'edit' ? 'Simpan Perubahan' : 'Simpan Ujian'}
                    </button>
                </div>
            </div>

            {/* Alerts */}
            {errorMessage && (
                <div
                    role="alert"
                    className="flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"
                >
                    <span className="flex items-center gap-2">
                        <AlertCircle className="size-4 shrink-0" />
                        {errorMessage}
                    </span>
                    <button
                        type="button"
                        onClick={() => setErrorMessage('')}
                        className="cursor-pointer rounded p-0.5 hover:bg-rose-100"
                    >
                        <X className="size-3.5" />
                    </button>
                </div>
            )}

            {savedToast && (
                <div
                    role="status"
                    className="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"
                >
                    <span className="flex items-center gap-2">
                        <CheckCircle2 className="size-4 shrink-0" />
                        {savedToast}
                    </span>
                    <button
                        type="button"
                        onClick={() => setSavedToast('')}
                        className="cursor-pointer rounded p-0.5 hover:bg-emerald-100"
                    >
                        <X className="size-3.5" />
                    </button>
                </div>
            )}

            {/* Section 1: Informasi & Mode Ujian */}
            <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                        1. Informasi & Format Ujian
                    </h3>
                    {isPsikotes && (
                        <span
                            className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[11px] font-bold ${
                                selectedModules.length > 1
                                    ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300'
                                    : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'
                            }`}
                        >
                            <Layers className="size-3.5" />
                            {selectedModules.length > 1
                                ? `Mode Paket Gabungan (${selectedModules.length} Modul · 1 Token)`
                                : 'Klik lebih dari 1 modul untuk membuat Paket Gabungan'}
                        </span>
                    )}
                </div>

                {/* Format Switcher */}
                {isPsikotes ? (
                    <div className="mt-4 grid gap-3 sm:grid-cols-2">
                        {PSIKOTES_MODULE_CARDS.map((card) => {
                            if (card.id === 'kraepelin' && !canCreateKraepelin) {
                                return null;
                            }
                            const active = selectedModules.includes(card.id);
                            const Icon = card.Icon;
                            const colorClasses = {
                                blue: {
                                    border: 'border-blue-500 bg-blue-50/70 ring-2 ring-blue-500/15 dark:border-blue-400 dark:bg-blue-500/15',
                                    icon: 'bg-blue-600',
                                    badge: 'bg-blue-600 text-white',
                                },
                                amber: {
                                    border: 'border-amber-500 bg-amber-50/70 ring-2 ring-amber-500/15 dark:border-amber-400 dark:bg-amber-500/15',
                                    icon: 'bg-amber-500',
                                    badge: 'bg-amber-500 text-white',
                                },
                                emerald: {
                                    border: 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/15 dark:border-emerald-400 dark:bg-emerald-500/15',
                                    icon: 'bg-emerald-600',
                                    badge: 'bg-emerald-600 text-white',
                                },
                                purple: {
                                    border: 'border-purple-500 bg-purple-50/70 ring-2 ring-purple-500/15 dark:border-purple-400 dark:bg-purple-500/15',
                                    icon: 'bg-purple-600',
                                    badge: 'bg-purple-600 text-white',
                                },
                            }[card.color];

                            return (
                                <button
                                    key={card.id}
                                    type="button"
                                    onClick={() => {
                                        setSelectedModules((prev) => {
                                            const exists = prev.includes(card.id);
                                            if (exists) {
                                                if (prev.length === 1) {
                                                    return prev;
                                                }
                                                const next = prev.filter(
                                                    (m) => m !== card.id,
                                                );
                                                setTipeUjian(
                                                    next.length > 1
                                                        ? 'paket'
                                                        : next[0],
                                                );
                                                return next;
                                            }
                                            const order = [
                                                'standar',
                                                'disc',
                                                'grafis',
                                                'kraepelin',
                                            ];
                                            const next = [
                                                ...prev,
                                                card.id,
                                            ].sort(
                                                (a, b) =>
                                                    order.indexOf(a) -
                                                    order.indexOf(b),
                                            );
                                            setTipeUjian(
                                                next.length > 1
                                                    ? 'paket'
                                                    : next[0],
                                            );
                                            return next;
                                        });
                                    }}
                                    className={`relative flex cursor-pointer items-start gap-3.5 rounded-xl border p-4 text-left transition-all ${
                                        active
                                            ? colorClasses.border
                                            : 'border-slate-200 hover:border-slate-300 dark:border-white/10 dark:hover:bg-white/5'
                                    }`}
                                >
                                    <div
                                        className={`flex size-10 shrink-0 items-center justify-center rounded-xl text-white ${colorClasses.icon}`}
                                    >
                                        <Icon className="size-5" />
                                    </div>
                                    <div className="min-w-0 flex-1 pr-6">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="text-sm font-bold text-slate-900 dark:text-white">
                                                {card.title}
                                            </p>
                                            {isMultiModule && active && (
                                                <span
                                                    className={`rounded-md px-2 py-0.5 text-[10px] font-bold ${colorClasses.badge}`}
                                                >
                                                    {getTesLabel(card.id)}
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                            {card.desc}
                                        </p>
                                    </div>
                                    <span
                                        className={`absolute top-3.5 right-3.5 flex size-5 items-center justify-center rounded-full text-[11px] font-bold ${
                                            active
                                                ? colorClasses.badge
                                                : 'border border-slate-300 bg-white text-transparent dark:border-white/20 dark:bg-gray-800'
                                        }`}
                                    >
                                        <Check className="size-3" />
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                ) : (
                    <div className="mt-4 grid gap-3 sm:grid-cols-2">
                        <button
                            type="button"
                            onClick={() => setTipeUjian('standar')}
                            className={`flex cursor-pointer items-start gap-3.5 rounded-xl border p-4 text-left transition-all ${
                                tipeUjian === 'standar'
                                    ? 'border-blue-500 bg-blue-50/70 ring-2 ring-blue-500/15 dark:border-blue-400 dark:bg-blue-500/15'
                                    : 'border-slate-200 hover:border-slate-300 dark:border-white/10 dark:hover:bg-white/5'
                            }`}
                        >
                            <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white">
                                <FileText className="size-5" />
                            </div>
                            <div>
                                <p className="text-sm font-bold text-slate-900 dark:text-white">
                                    Ujian Soal Standar
                                </p>
                                <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                    Pilihan Ganda, PG Kompleks, Benar/Salah, dan
                                    Uraian — mendukung impor dari Bank Soal.
                                </p>
                            </div>
                        </button>

                        {canCreateKraepelin && (
                            <button
                                type="button"
                                onClick={() => setTipeUjian('kraepelin')}
                                className={`flex cursor-pointer items-start gap-3.5 rounded-xl border p-4 text-left transition-all ${
                                    tipeUjian === 'kraepelin'
                                        ? 'border-purple-500 bg-purple-50/70 ring-2 ring-purple-500/15 dark:border-purple-400 dark:bg-purple-500/15'
                                        : 'border-slate-200 hover:border-slate-300 dark:border-white/10 dark:hover:bg-white/5'
                                }`}
                            >
                                <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-purple-600 text-white">
                                    <Grid3X3 className="size-5" />
                                </div>
                                <div>
                                    <p className="text-sm font-bold text-slate-900 dark:text-white">
                                        Psikotes Kraepelin
                                    </p>
                                    <p className="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        Tes kecepatan, ketelitian, konsistensi &
                                        ketahanan dengan deret kolom angka berwaktu.
                                    </p>
                                </div>
                            </button>
                        )}
                    </div>
                )}

                {/* Metadata Grid */}
                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                            Nama Ujian <span className="text-rose-500">*</span>
                        </label>
                        <input
                            type="text"
                            value={namaUjian}
                            onChange={(e) => setNamaUjian(e.target.value)}
                            placeholder={
                                tipeUjian === 'kraepelin'
                                    ? 'Contoh: Psikotes Kraepelin Rekrutmen Operator'
                                    : 'Contoh: Tes Psikologi & Logika Dasar'
                            }
                            className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                            required
                        />
                    </div>

                    <div>
                        <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                            {isPsikotes && selectedModules.includes('standar') && selectedModules.length > 1
                                ? 'Durasi Soal Standar (Menit)'
                                : 'Durasi Pengerjaan (Menit)'}{' '}
                            <span className="text-rose-500">*</span>
                        </label>
                        <input
                            type="number"
                            min={1}
                            max={480}
                            disabled={
                                isPsikotes
                                    ? !selectedModules.includes('standar')
                                    : tipeUjian === 'kraepelin'
                            }
                            value={
                                isPsikotes
                                    ? selectedModules.includes('standar')
                                        ? durasiMenit
                                        : (selectedModules.includes('disc')
                                              ? Number(paketConfig.disc?.durasi_menit) || 10
                                              : 0) +
                                          (selectedModules.includes('grafis')
                                              ? Number(paketConfig.grafis?.durasi_menit) || 10
                                              : 0) +
                                          (selectedModules.includes('kraepelin')
                                              ? kraepelinEstimatedMinutes
                                              : 0)
                                    : tipeUjian === 'kraepelin'
                                      ? kraepelinEstimatedMinutes
                                      : durasiMenit
                            }
                            onChange={(e) =>
                                setDurasiMenit(Number(e.target.value))
                            }
                            className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 disabled:bg-slate-100 disabled:text-slate-500 dark:border-white/10 dark:bg-gray-800 dark:text-white dark:disabled:bg-white/5"
                            required
                        />
                        {((!isPsikotes && tipeUjian === 'kraepelin') ||
                            (isPsikotes && !selectedModules.includes('standar'))) && (
                            <p className="mt-1 text-[11px] text-slate-400">
                                Dihitung otomatis dari durasi modul yang dipilih.
                            </p>
                        )}
                    </div>

                    {isPsikotes ? (
                        <>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    Departemen
                                </label>
                                <select
                                    value={departemenId}
                                    onChange={(e) =>
                                        setDepartemenId(e.target.value)
                                    }
                                    className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                >
                                    <option value="">
                                        Semua / Pilih Departemen...
                                    </option>
                                    {departemens.map((d) => (
                                        <option key={d.id} value={d.id}>
                                            {d.nama}
                                        </option>
                                    ))}
                                </select>
                            </div>

                            <div>
                                <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    Posisi
                                </label>
                                <select
                                    value={posisi}
                                    onChange={(e) => setPosisi(e.target.value)}
                                    className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                >
                                    <option value="">
                                        Semua / Pilih Posisi...
                                    </option>
                                    {posisi &&
                                        !posisis.some((p) => p.nama === posisi) && (
                                            <option value={posisi}>
                                                {posisi}
                                            </option>
                                        )}
                                    {posisis.map((p) => (
                                        <option key={p.id} value={p.nama}>
                                            {p.nama}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </>
                    ) : (
                        <>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    Target Peserta{' '}
                                    <span className="text-rose-500">*</span>
                                </label>
                                <select
                                    value={jenis}
                                    onChange={(e) => setJenis(e.target.value)}
                                    className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                >
                                    <option value="karyawan_baru">
                                        Semua Karyawan Baru
                                    </option>
                                    <option value="departemen">
                                        Per Departemen
                                    </option>
                                    <option value="perorangan">
                                        Perorangan
                                    </option>
                                </select>
                            </div>

                            {jenis === 'departemen' && (
                                <div>
                                    <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        Departemen{' '}
                                        <span className="text-rose-500">*</span>
                                    </label>
                                    <select
                                        value={departemenId}
                                        onChange={(e) =>
                                            setDepartemenId(e.target.value)
                                        }
                                        className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                        required
                                    >
                                        <option value="">
                                            Pilih Departemen...
                                        </option>
                                        {departemens.map((d) => (
                                            <option key={d.id} value={d.id}>
                                                {d.nama}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}

                            {jenis === 'perorangan' && (
                                <div>
                                    <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        Karyawan{' '}
                                        <span className="text-rose-500">*</span>
                                    </label>
                                    <select
                                        value={karyawanId}
                                        onChange={(e) =>
                                            setKaryawanId(e.target.value)
                                        }
                                        className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                        required
                                    >
                                        <option value="">
                                            Pilih Karyawan...
                                        </option>
                                        {karyawans.map((k) => (
                                            <option key={k.id} value={k.id}>
                                                {k.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            )}
                        </>
                    )}
                </div>
            </div>

            {/* Section 2A: DISC Configuration (Psikotes) */}
            {isPsikotes && selectedModules.includes('disc') && (
                <div className="rounded-2xl border border-amber-200 bg-white p-5 shadow-2xs dark:border-amber-500/20 dark:bg-gray-900">
                    <div className="flex items-center gap-2.5">
                        <div className="flex size-8 items-center justify-center rounded-lg bg-amber-500 text-white">
                            <UserCheck className="size-4" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                {tesNumberLabel(
                                    'disc',
                                    'Konfigurasi Tes Kepribadian (DISC)',
                                )}
                            </h3>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Template DISC sudah tersedia otomatis. Pilih format pertanyaan dan durasi pengerjaan.
                            </p>
                        </div>
                    </div>
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                Format DISC
                            </label>
                            <select
                                value={paketConfig.disc?.mode ?? 'most_least'}
                                onChange={(e) =>
                                    setPaketConfig((prev) => ({
                                        ...prev,
                                        disc: {
                                            ...prev.disc,
                                            mode: e.target.value,
                                        },
                                    }))
                                }
                                className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-amber-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                            >
                                <option value="most_least">
                                    Most / Least — 10 Baris (Operator / Staf)
                                </option>
                                <option value="likert">
                                    Skala Likert 1–5 — 24 Pernyataan (Managerial)
                                </option>
                            </select>
                        </div>
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                Durasi DISC (Menit)
                            </label>
                            <input
                                type="number"
                                min={1}
                                max={120}
                                value={paketConfig.disc?.durasi_menit ?? 10}
                                onChange={(e) =>
                                    setPaketConfig((prev) => ({
                                        ...prev,
                                        disc: {
                                            ...prev.disc,
                                            durasi_menit: Number(e.target.value),
                                        },
                                    }))
                                }
                                className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-amber-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                    </div>
                </div>
            )}

            {/* Section 2B: Grafis DAP Configuration (Psikotes) */}
            {isPsikotes && selectedModules.includes('grafis') && (
                <div className="rounded-2xl border border-emerald-200 bg-white p-5 shadow-2xs dark:border-emerald-500/20 dark:bg-gray-900">
                    <div className="flex items-center gap-2.5">
                        <div className="flex size-8 items-center justify-center rounded-lg bg-emerald-600 text-white">
                            <PenLine className="size-4" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                {tesNumberLabel(
                                    'grafis',
                                    'Konfigurasi Tes Grafis (Draw A Person / DAP)',
                                )}
                            </h3>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Kandidat akan menggambar sosok manusia di kanvas digital lalu mengisi 8 profil karakter tokoh.
                            </p>
                        </div>
                    </div>
                    <div className="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                Durasi Grafis (Menit)
                            </label>
                            <input
                                type="number"
                                min={1}
                                max={120}
                                value={paketConfig.grafis?.durasi_menit ?? 10}
                                onChange={(e) =>
                                    setPaketConfig((prev) => ({
                                        ...prev,
                                        grafis: {
                                            ...prev.grafis,
                                            durasi_menit: Number(e.target.value),
                                        },
                                    }))
                                }
                                className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-emerald-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                        <div className="sm:col-span-2">
                            <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                Instruksi untuk Kandidat
                            </label>
                            <input
                                type="text"
                                value={paketConfig.grafis?.instruksi ?? ''}
                                onChange={(e) =>
                                    setPaketConfig((prev) => ({
                                        ...prev,
                                        grafis: {
                                            ...prev.grafis,
                                            instruksi: e.target.value,
                                        },
                                    }))
                                }
                                className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-emerald-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                    </div>
                </div>
            )}

            {/* Section 2C: Kraepelin */}
            {(isPsikotes ? selectedModules.includes('kraepelin') : tipeUjian === 'kraepelin') && (
                <div className="space-y-2">
                    {isMultiModule && (
                        <div className="flex items-center gap-2 px-1">
                            <span className="rounded-lg bg-purple-600 px-2.5 py-0.5 text-xs font-bold text-white">
                                {getTesLabel('kraepelin')}
                            </span>
                            <span className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                Psikotes Kraepelin
                            </span>
                        </div>
                    )}
                    <KraepelinPanel
                        config={kraepelinConfig}
                        onChange={setKraepelinConfig}
                    />
                </div>
            )}

            {/* Section 2D: Standard Question Builder */}
            {(isPsikotes ? selectedModules.includes('standar') : tipeUjian === 'standar') && (
                <div className="space-y-4">
                    {isMultiModule && (
                        <div className="flex items-center gap-2 px-1">
                            <span className="rounded-lg bg-blue-600 px-2.5 py-0.5 text-xs font-bold text-white">
                                {getTesLabel('standar')}
                            </span>
                            <span className="text-xs font-bold text-slate-700 dark:text-slate-200">
                                Soal Standar / Logika
                            </span>
                        </div>
                    )}
                    {/* Toolbar */}
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-5 py-3.5 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                        <div className="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                onClick={addQuestion}
                                className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-blue-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-blue-700"
                            >
                                <Plus className="size-3.5" />
                                Tambah Soal
                            </button>
                            <button
                                type="button"
                                onClick={() => setBankModalOpen(true)}
                                className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-white/5 dark:text-slate-200"
                            >
                                <BookOpen className="size-3.5 text-blue-600" />
                                Ambil dari Bank Soal
                            </button>
                            {isPsikotes && endpoints.templatesUrl && (
                                <button
                                    type="button"
                                    onClick={openTemplateModal}
                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-indigo-200 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300"
                                >
                                    <Layers className="size-3.5" />
                                    Ambil Soal Psikotes
                                </button>
                            )}
                            {isPsikotes && endpoints.importExcelUrl && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setImportError('');
                                        setImportFile(null);
                                        setImportModalOpen(true);
                                    }}
                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300"
                                >
                                    <Upload className="size-3.5" />
                                    Import Excel
                                </button>
                            )}
                            {questions.length > 0 && (
                                <button
                                    type="button"
                                    onClick={distributeWeightsEvenly}
                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-white/5 dark:text-slate-200"
                                >
                                    <Scale className="size-3.5 text-emerald-600" />
                                    Bagi Bobot Rata (100)
                                </button>
                            )}
                        </div>

                        <div className="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5 dark:border-white/10 dark:bg-white/5">
                            <button
                                type="button"
                                onClick={() => setPreviewMode(false)}
                                className={`inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold ${
                                    !previewMode
                                        ? 'bg-white text-blue-600 shadow-2xs dark:bg-gray-800 dark:text-blue-400'
                                        : 'text-slate-500'
                                }`}
                            >
                                <PenLine className="size-3.5" />
                                Editor
                            </button>
                            <button
                                type="button"
                                onClick={() => setPreviewMode(true)}
                                className={`inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold ${
                                    previewMode
                                        ? 'bg-white text-blue-600 shadow-2xs dark:bg-gray-800 dark:text-blue-400'
                                        : 'text-slate-500'
                                }`}
                            >
                                <Eye className="size-3.5" />
                                Pratinjau Peserta
                            </button>
                        </div>
                    </div>

                    {/* Empty State */}
                    {questions.length === 0 ? (
                        <div className="rounded-2xl border-2 border-dashed border-slate-200 bg-white px-6 py-12 text-center dark:border-white/10 dark:bg-gray-900">
                            <p className="text-sm font-bold text-slate-800 dark:text-white">
                                Belum ada butir soal
                            </p>
                            <p className="mt-1 text-xs text-slate-500 dark:text-slate-400">
                                Klik <strong>Tambah Soal</strong> untuk membuat
                                soal baru atau ambil soal yang sudah ada dari{' '}
                                <strong>Bank Soal</strong>.
                            </p>
                        </div>
                    ) : previewMode ? (
                        /* Live Participant Preview */
                        <div className="space-y-4">
                            {questions.map((q, idx) => (
                                <div
                                    key={q._uid}
                                    className="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-gray-900"
                                >
                                    <div className="mb-2 flex items-center justify-between text-xs">
                                        <span className="font-mono font-bold text-blue-600">
                                            SOAL #{idx + 1}
                                        </span>
                                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                            {q.bobot} Poin
                                        </span>
                                    </div>
                                    <p className="text-sm leading-relaxed font-semibold whitespace-pre-line text-slate-900 dark:text-white">
                                        {q.pertanyaan || '(Belum ada teks pertanyaan)'}
                                    </p>

                                    {(q.tipe === 'pg' ||
                                        q.tipe === 'pg_kompleks') && (
                                        <div className="mt-4 space-y-2">
                                            {q.opsi.map((opt, optIdx) => (
                                                <div
                                                    key={optIdx}
                                                    className="flex items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs text-slate-700 dark:border-white/10 dark:text-slate-200"
                                                >
                                                    <span className="flex size-6 shrink-0 items-center justify-center rounded-lg bg-slate-100 font-mono text-[11px] font-bold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                                        {String.fromCharCode(
                                                            65 + optIdx,
                                                        )}
                                                    </span>
                                                    <span>
                                                        {opt || '(Opsi kosong)'}
                                                    </span>
                                                </div>
                                            ))}
                                        </div>
                                    )}

                                    {q.tipe === 'bs' && (
                                        <div className="mt-4 grid grid-cols-2 gap-3">
                                            <div className="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-xs font-semibold text-slate-700 dark:border-white/10 dark:text-slate-200">
                                                Benar
                                            </div>
                                            <div className="rounded-xl border border-slate-200 px-4 py-2.5 text-center text-xs font-semibold text-slate-700 dark:border-white/10 dark:text-slate-200">
                                                Salah
                                            </div>
                                        </div>
                                    )}

                                    {q.tipe === 'ur' && (
                                        <div className="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-xs text-slate-400 dark:border-white/15 dark:bg-white/5">
                                            Area jawaban uraian peserta...
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    ) : (
                        /* Visual Question Editor Cards */
                        <div className="space-y-4">
                            {questions.map((q, idx) => (
                                <div
                                    key={q._uid}
                                    className="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-gray-900"
                                >
                                    {/* Card Header */}
                                    <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5 dark:border-white/10">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="flex size-7 items-center justify-center rounded-lg bg-blue-600 font-mono text-xs font-bold text-white">
                                                {idx + 1}
                                            </span>
                                            <div className="inline-flex flex-wrap gap-1 rounded-xl bg-slate-100 p-1 dark:bg-white/5">
                                                {QUESTION_TYPES.map((qt) => (
                                                    <button
                                                        key={qt.value}
                                                        type="button"
                                                        onClick={() =>
                                                            updateQuestion(
                                                                q._uid,
                                                                {
                                                                    tipe: qt.value,
                                                                },
                                                            )
                                                        }
                                                        className={`cursor-pointer rounded-lg px-2.5 py-1 text-[11px] font-semibold transition-all ${
                                                            q.tipe === qt.value
                                                                ? 'bg-white text-blue-600 shadow-2xs dark:bg-gray-800 dark:text-blue-400'
                                                                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400'
                                                        }`}
                                                    >
                                                        {qt.label}
                                                    </button>
                                                ))}
                                            </div>
                                        </div>

                                        <div className="flex items-center gap-1.5">
                                            <div className="flex items-center gap-1 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 dark:border-white/10 dark:bg-white/5">
                                                <input
                                                    type="number"
                                                    min={1}
                                                    value={q.bobot}
                                                    onChange={(e) =>
                                                        updateQuestion(q._uid, {
                                                            bobot:
                                                                Number(
                                                                    e.target
                                                                        .value,
                                                                ) || 1,
                                                        })
                                                    }
                                                    className="w-12 bg-transparent text-right font-mono text-xs font-bold text-slate-900 outline-none dark:text-white"
                                                />
                                                <span className="text-[11px] text-slate-500">
                                                    poin
                                                </span>
                                            </div>

                                            <button
                                                type="button"
                                                disabled={idx === 0}
                                                onClick={() =>
                                                    moveQuestion(idx, -1)
                                                }
                                                title="Pindah ke atas"
                                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 disabled:opacity-30 dark:border-white/10"
                                            >
                                                <ArrowUp className="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                disabled={
                                                    idx === questions.length - 1
                                                }
                                                onClick={() =>
                                                    moveQuestion(idx, 1)
                                                }
                                                title="Pindah ke bawah"
                                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 disabled:opacity-30 dark:border-white/10"
                                            >
                                                <ArrowDown className="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    duplicateQuestion(q._uid)
                                                }
                                                title="Duplikat soal"
                                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 dark:border-white/10"
                                            >
                                                <Copy className="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    removeQuestion(q._uid)
                                                }
                                                title="Hapus soal"
                                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-rose-500 hover:bg-rose-50 dark:border-white/10 dark:hover:bg-rose-500/10"
                                            >
                                                <Trash2 className="size-3.5" />
                                            </button>
                                        </div>
                                    </div>

                                    {/* Question Text & Kategori */}
                                    <div className="mt-4 grid gap-3 sm:grid-cols-4">
                                        <div className="sm:col-span-3">
                                            <textarea
                                                rows={2}
                                                value={q.pertanyaan}
                                                onChange={(e) =>
                                                    updateQuestion(q._uid, {
                                                        pertanyaan:
                                                            e.target.value,
                                                    })
                                                }
                                                placeholder="Tuliskan teks pertanyaan di sini..."
                                                className="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                                required
                                            />
                                        </div>
                                        <div>
                                            <input
                                                type="text"
                                                value={q.kategori}
                                                onChange={(e) =>
                                                    updateQuestion(q._uid, {
                                                        kategori:
                                                            e.target.value,
                                                    })
                                                }
                                                placeholder="Kategori (mis. K3, Logika)"
                                                className="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs text-slate-800 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                            />
                                        </div>
                                    </div>

                                    {/* Options for PG & PG Kompleks */}
                                    {(q.tipe === 'pg' ||
                                        q.tipe === 'pg_kompleks') && (
                                        <div className="mt-4 space-y-2">
                                            <p className="text-[11px] font-semibold text-slate-500">
                                                {q.tipe === 'pg'
                                                    ? 'Klik huruf opsi di sebelah kiri untuk menandai 1 kunci jawaban benar:'
                                                    : 'Klik satu atau lebih huruf opsi untuk menandai kunci jawaban benar:'}
                                            </p>
                                            {q.opsi.map((optText, optIdx) => {
                                                const isCorrect =
                                                    q.tipe === 'pg'
                                                        ? q.jawaban_index ===
                                                          optIdx
                                                        : q.kunci_ganda.includes(
                                                              optIdx,
                                                          );
                                                const letter =
                                                    String.fromCharCode(
                                                        65 + (optIdx % 26),
                                                    );
                                                return (
                                                    <div
                                                        key={optIdx}
                                                        className={`flex items-center gap-2 rounded-xl border p-1.5 transition-colors ${
                                                            isCorrect
                                                                ? 'border-emerald-300 bg-emerald-50/70 dark:border-emerald-500/40 dark:bg-emerald-500/10'
                                                                : 'border-slate-200 bg-white dark:border-white/10 dark:bg-gray-800/50'
                                                        }`}
                                                    >
                                                        <button
                                                            type="button"
                                                            onClick={() => {
                                                                if (
                                                                    q.tipe ===
                                                                    'pg'
                                                                ) {
                                                                    updateQuestion(
                                                                        q._uid,
                                                                        {
                                                                            jawaban_index:
                                                                                optIdx,
                                                                        },
                                                                    );
                                                                } else {
                                                                    const next =
                                                                        q.kunci_ganda.includes(
                                                                            optIdx,
                                                                        )
                                                                            ? q.kunci_ganda.filter(
                                                                                  (
                                                                                      x,
                                                                                  ) =>
                                                                                      x !==
                                                                                      optIdx,
                                                                              )
                                                                            : [
                                                                                  ...q.kunci_ganda,
                                                                                  optIdx,
                                                                              ];
                                                                    updateQuestion(
                                                                        q._uid,
                                                                        {
                                                                            kunci_ganda:
                                                                                next,
                                                                        },
                                                                    );
                                                                }
                                                            }}
                                                            title="Tandai sebagai kunci jawaban benar"
                                                            className={`flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg font-mono text-xs font-bold transition-colors ${
                                                                isCorrect
                                                                    ? 'bg-emerald-600 text-white'
                                                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300'
                                                            }`}
                                                        >
                                                            {isCorrect ? (
                                                                <Check className="size-4" />
                                                            ) : (
                                                                letter
                                                            )}
                                                        </button>

                                                        <input
                                                            type="text"
                                                            value={optText}
                                                            onChange={(e) => {
                                                                const nextOpsi =
                                                                    [...q.opsi];
                                                                nextOpsi[
                                                                    optIdx
                                                                ] =
                                                                    e.target.value;
                                                                updateQuestion(
                                                                    q._uid,
                                                                    {
                                                                        opsi: nextOpsi,
                                                                    },
                                                                );
                                                            }}
                                                            placeholder={`Isi Opsi ${letter}...`}
                                                            className="h-8 flex-1 bg-transparent px-1 text-xs text-slate-900 outline-none dark:text-white"
                                                        />

                                                        {q.opsi.length > 2 && (
                                                            <button
                                                                type="button"
                                                                onClick={() => {
                                                                    const nextOpsi =
                                                                        q.opsi.filter(
                                                                            (
                                                                                _,
                                                                                i,
                                                                            ) =>
                                                                                i !==
                                                                                optIdx,
                                                                        );
                                                                    updateQuestion(
                                                                        q._uid,
                                                                        {
                                                                            opsi: nextOpsi,
                                                                            jawaban_index:
                                                                                Math.min(
                                                                                    q.jawaban_index,
                                                                                    nextOpsi.length -
                                                                                        1,
                                                                                ),
                                                                            kunci_ganda:
                                                                                q.kunci_ganda.filter(
                                                                                    (
                                                                                        x,
                                                                                    ) =>
                                                                                        x <
                                                                                        nextOpsi.length,
                                                                                ),
                                                                        },
                                                                    );
                                                                }}
                                                                className="flex size-7 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600"
                                                            >
                                                                <X className="size-3.5" />
                                                            </button>
                                                        )}
                                                    </div>
                                                );
                                            })}

                                            <button
                                                type="button"
                                                onClick={() =>
                                                    updateQuestion(q._uid, {
                                                        opsi: [...q.opsi, ''],
                                                    })
                                                }
                                                className="inline-flex cursor-pointer items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-500/10"
                                            >
                                                <Plus className="size-3.5" />
                                                Tambah Opsi
                                            </button>
                                        </div>
                                    )}

                                    {/* Benar / Salah */}
                                    {q.tipe === 'bs' && (
                                        <div className="mt-4 grid grid-cols-2 gap-3">
                                            {[
                                                {
                                                    val: 'benar',
                                                    label: 'Pernyataan Benar',
                                                },
                                                {
                                                    val: 'salah',
                                                    label: 'Pernyataan Salah',
                                                },
                                            ].map((opt) => {
                                                const active =
                                                    q.jawaban_singkat ===
                                                    opt.val;
                                                return (
                                                    <button
                                                        key={opt.val}
                                                        type="button"
                                                        onClick={() =>
                                                            updateQuestion(
                                                                q._uid,
                                                                {
                                                                    jawaban_singkat:
                                                                        opt.val,
                                                                },
                                                            )
                                                        }
                                                        className={`flex cursor-pointer items-center justify-center gap-2 rounded-xl border py-2.5 text-xs font-bold transition-all ${
                                                            active
                                                                ? 'border-emerald-500 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                                                : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300'
                                                        }`}
                                                    >
                                                        {active && (
                                                            <Check className="size-3.5" />
                                                        )}
                                                        {opt.label}
                                                    </button>
                                                );
                                            })}
                                        </div>
                                    )}

                                    {/* Uraian */}
                                    {q.tipe === 'ur' && (
                                        <div className="mt-4">
                                            <label className="block text-[11px] font-semibold text-slate-500">
                                                Rubrik / Kata Kunci Penilaian
                                                (Opsional)
                                            </label>
                                            <textarea
                                                rows={2}
                                                value={q.kunci}
                                                onChange={(e) =>
                                                    updateQuestion(q._uid, {
                                                        kunci: e.target.value,
                                                    })
                                                }
                                                placeholder="Tuliskan poin kunci untuk panduan koreksi HR..."
                                                className="mt-1 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs text-slate-800 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                            />
                                        </div>
                                    )}
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            )}

            <BankSoalModal
                open={bankModalOpen}
                onClose={() => setBankModalOpen(false)}
                bankSoalUrl={endpoints.bankSoalUrl}
                existingSoalIds={existingSoalIds}
                onImport={handleImportFromBank}
            />

            {templateModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-white/10 dark:bg-gray-900">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
                            <div>
                                <h4 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Ambil Soal Logika per Posisi
                                </h4>
                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                    Pilih paket soal standar/logika dari folder Psikotes untuk dimasukkan ke daftar soal.
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setTemplateModalOpen(false)}
                                className="cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-slate-100"
                            >
                                <X className="size-4" />
                            </button>
                        </div>

                        <div className="mt-4 max-h-96 space-y-2 overflow-y-auto pr-1">
                            {loadingTemplates ? (
                                <div className="flex items-center justify-center py-8 text-xs text-slate-500">
                                    <Loader2 className="mr-2 size-4 animate-spin" />
                                    Memuat daftar soal...
                                </div>
                            ) : psikotesTemplates.length === 0 ? (
                                <p className="py-6 text-center text-xs text-slate-500">
                                    Belum ada data soal psikotes.
                                </p>
                            ) : (
                                psikotesTemplates.map((tpl) => (
                                    <button
                                        key={tpl.id}
                                        type="button"
                                        onClick={() =>
                                            handleApplyPsikotesTemplate(tpl)
                                        }
                                        className="flex w-full cursor-pointer items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-left transition hover:border-indigo-400 hover:bg-indigo-50/50 dark:border-white/10 dark:hover:bg-white/5"
                                    >
                                        <div>
                                            <p className="text-sm font-bold text-slate-900 dark:text-white">
                                                {tpl.nama}
                                            </p>
                                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                                {tpl.departemen
                                                    ? `Departemen ${tpl.departemen} · `
                                                    : ''}
                                                {tpl.durasi_menit} Menit
                                            </p>
                                        </div>
                                        <span className="rounded-full bg-indigo-100 px-3 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">
                                            {tpl.soal_count} Soal
                                        </span>
                                    </button>
                                ))
                            )}
                        </div>
                    </div>
                </div>
            )}

            {importModalOpen && (
                <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
                    <div className="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-5 shadow-xl dark:border-white/10 dark:bg-gray-900">
                        <div className="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
                            <div className="flex items-center gap-2">
                                <FileSpreadsheet className="size-4 text-emerald-600" />
                                <h4 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Import Soal Standar / Logika (Excel)
                                </h4>
                            </div>
                            <button
                                type="button"
                                onClick={() => setImportModalOpen(false)}
                                className="cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-slate-100"
                            >
                                <X className="size-4" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-4">
                            {endpoints.templateExcelUrl && (
                                <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3.5 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                                    <div>
                                        <p className="text-xs font-bold text-emerald-900 dark:text-emerald-200">
                                            Belum memiliki format template?
                                        </p>
                                        <p className="text-[11px] text-emerald-700 dark:text-emerald-300">
                                            Unduh template Excel resmi agar soal, opsi, dan kunci terbaca otomatis.
                                        </p>
                                    </div>
                                    <a
                                        href={endpoints.templateExcelUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-700"
                                    >
                                        <Download className="size-3.5" />
                                        Download Template (.xlsx)
                                    </a>
                                </div>
                            )}

                            {importError && (
                                <div className="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700">
                                    {importError}
                                </div>
                            )}

                            <div className="space-y-2">
                                <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    Pilih File Excel / CSV (.xlsx, .xls, .csv)
                                </label>
                                <input
                                    type="file"
                                    accept=".xlsx,.xls,.csv"
                                    onChange={(e) =>
                                        setImportFile(
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                    className="block w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-600 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-blue-700 dark:border-white/10 dark:bg-gray-800 dark:text-slate-200"
                                />
                            </div>

                            <div className="flex justify-end gap-2 pt-1">
                                <button
                                    type="button"
                                    onClick={() => setImportModalOpen(false)}
                                    className="cursor-pointer rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300"
                                >
                                    Batal
                                </button>
                                <button
                                    type="button"
                                    disabled={!importFile || importingExcel}
                                    onClick={handleImportExcelSubmit}
                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-50"
                                >
                                    {importingExcel ? (
                                        <Loader2 className="size-3.5 animate-spin" />
                                    ) : (
                                        <Upload className="size-3.5" />
                                    )}
                                    Import Soal
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </form>
    );
}

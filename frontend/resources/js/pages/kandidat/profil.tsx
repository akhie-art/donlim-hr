import { router, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    Check,
    CheckCircle2,
    Eye,
    FileText,
    FileUp,
    Loader2,
    Lock,
    Save,
    X,
} from 'lucide-react';
import * as React from 'react';
import { toast } from 'sonner';
import { useLanguage } from '@/components/language-provider';
import { PortalSelect } from '@/components/kandidat/portal-select';
import {
    EMPTY_ADDRESS,
    ProfileExtendedSections,
    type ExtendedProfileFormValues,
} from '@/components/kandidat/profile-extended-sections';
import { HrNoteCard } from '@/components/recruitment/hr-note-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CandidatePortalLayout } from '@/layouts/candidate-portal-layout';
import {
    formatFileSize,
    GLASS_CARD,
    GLASS_INNER,
    GLASS_INPUT,
    PEMBERKASAN_FILES,
    type CandidatePortalPageProps,
    type FileFieldKey,
} from '@/types/candidate-portal';

const PENDIDIKAN_OPTIONS = [
    'SD / Sederajat',
    'SMP / Sederajat',
    'SMA/SMK',
    'D1',
    'D2',
    'D3',
    'D4 / S1',
    'S2',
    'S3',
];

const MAX_FILE_BYTES = 2 * 1024 * 1024;
const TARGET_COMPRESSED_BYTES = 1.4 * 1024 * 1024;

async function compressImageIfNeeded(file: File): Promise<File> {
    if (!file.type.startsWith('image/') || file.size <= TARGET_COMPRESSED_BYTES) {
        return file;
    }

    try {
        const bitmap = await createImageBitmap(file);
        const maxDim = 1600;
        let { width, height } = bitmap;
        if (width > maxDim || height > maxDim) {
            const ratio = Math.min(maxDim / width, maxDim / height);
            width = Math.round(width * ratio);
            height = Math.round(height * ratio);
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) {
            bitmap.close();
            return file;
        }
        ctx.drawImage(bitmap, 0, 0, width, height);
        bitmap.close();

        const qualities = [0.82, 0.7, 0.55];
        for (const q of qualities) {
            const blob = await new Promise<Blob | null>((resolve) =>
                canvas.toBlob(resolve, 'image/jpeg', q),
            );
            if (blob && (blob.size <= TARGET_COMPRESSED_BYTES || q === qualities[qualities.length - 1])) {
                const baseName = file.name.replace(/\.[^.]+$/, '') || 'dokumen';
                return new File([blob], `${baseName}.jpg`, {
                    type: 'image/jpeg',
                    lastModified: Date.now(),
                });
            }
        }
    } catch {
        // Fallback ke file asli jika browser gagal decode gambar
    }

    return file;
}

function ProfilContent({
    candidate,
    pemberkasanMcu = null,
}: CandidatePortalPageProps) {
    const { locale } = useLanguage();
    const isZh = locale === 'zh';
    const existingFiles = pemberkasanMcu?.files ?? {};
    const existingFileUrls = pemberkasanMcu?.file_urls ?? {};

    const [previewDoc, setPreviewDoc] = React.useState<{
        label: string;
        url: string;
        isImage: boolean;
        isObjectUrl: boolean;
    } | null>(null);

    const closePreview = React.useCallback(() => {
        setPreviewDoc((prev) => {
            if (prev?.isObjectUrl) {
                URL.revokeObjectURL(prev.url);
            }
            return null;
        });
    }, []);

    React.useEffect(() => {
        if (!previewDoc) return;
        const onKeyDown = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                closePreview();
            }
        };
        document.addEventListener('keydown', onKeyDown);
        return () => document.removeEventListener('keydown', onKeyDown);
    }, [previewDoc, closePreview]);

    const openSavedPreview = (label: string, url: string) => {
        const cleanUrl = url.split('?')[0].toLowerCase();
        const isImage = /\.(png|jpe?g|webp|gif|bmp|svg)$/.test(cleanUrl);
        setPreviewDoc((prev) => {
            if (prev?.isObjectUrl) URL.revokeObjectURL(prev.url);
            return { label, url, isImage, isObjectUrl: false };
        });
    };

    const openLocalPreview = (label: string, file: File) => {
        const objectUrl = URL.createObjectURL(file);
        const isImage =
            file.type.startsWith('image/') ||
            /\.(png|jpe?g|webp|gif|bmp)$/i.test(file.name);
        setPreviewDoc((prev) => {
            if (prev?.isObjectUrl) URL.revokeObjectURL(prev.url);
            return { label, url: objectUrl, isImage, isObjectUrl: true };
        });
    };

    const requiredFiles = PEMBERKASAN_FILES.filter((f) => f.required);
    const optionalFiles = PEMBERKASAN_FILES.filter((f) => !f.required);

    const allRequiredAlreadySaved = requiredFiles.every((f) =>
        Boolean(existingFiles[f.key]),
    );

    const form = useForm<
        ExtendedProfileFormValues & {
            name: string;
            nik: string;
            no_hp: string;
            domisili: string;
            pendidikan: string;
            pengalaman: string;
            cv: File | null;
            surat_lamaran: File | null;
            ktp: File | null;
            kk: File | null;
            ijazah: File | null;
            pas_foto: File | null;
            skck: File | null;
            npwp_bpjs: File | null;
            keterangan_pemberkasan: string;
            persetujuan: boolean;
        }
    >({
        name: candidate.name,
        nik: candidate.nik,
        no_hp: candidate.no_hp,
        sumber_rekrutmen: candidate.sumber_rekrutmen ?? '',
        sumber_rekrutmen_lainnya: candidate.sumber_rekrutmen_lainnya ?? '',
        jenis_kelamin: candidate.jenis_kelamin ?? '',
        tempat_lahir: candidate.tempat_lahir ?? '',
        tanggal_lahir: candidate.tanggal_lahir ?? '',
        status_pernikahan: candidate.status_pernikahan ?? '',
        kontak_darurat: candidate.kontak_darurat ?? '',
        ketersediaan_mulai_bekerja: candidate.ketersediaan_mulai_bekerja ?? '',
        kesediaan_kerja_shift: candidate.kesediaan_kerja_shift ?? '',
        ketersediaan_relokasi: candidate.ketersediaan_relokasi ?? '',
        sim: candidate.sim ?? '',
        organisasi: candidate.organisasi ?? '',
        prestasi: candidate.prestasi ?? '',
        pengalaman_proyek: candidate.pengalaman_proyek ?? '',
        domisili: candidate.domisili,
        alamat_ktp: { ...EMPTY_ADDRESS, ...(candidate.alamat_ktp ?? {}) },
        domisili_sama_ktp: candidate.domisili_sama_ktp ?? true,
        alamat_domisili: {
            ...EMPTY_ADDRESS,
            ...(candidate.alamat_domisili ?? {}),
        },
        pendidikan: candidate.pendidikan || 'SMA/SMK',
        riwayat_pendidikan:
            candidate.riwayat_pendidikan &&
            candidate.riwayat_pendidikan.length > 0
                ? candidate.riwayat_pendidikan
                : [
                      {
                          tingkat: '',
                          institusi: '',
                          jurusan: '',
                          tahun_mulai: '',
                          tahun_selesai: '',
                          nilai: '',
                          keterangan: '',
                      },
                  ],
        pengalaman: candidate.pengalaman,
        riwayat_pekerjaan: candidate.riwayat_pekerjaan ?? [],
        keahlian: candidate.keahlian ?? [],
        bahasa: candidate.bahasa ?? [],
        sertifikasi: candidate.sertifikasi ?? [],
        pelatihan: candidate.pelatihan ?? [],
        cv: null,
        surat_lamaran: null,
        ktp: null,
        kk: null,
        ijazah: null,
        pas_foto: null,
        skck: null,
        npwp_bpjs: null,
        keterangan_pemberkasan: pemberkasanMcu?.keterangan_pemberkasan ?? '',
        persetujuan: allRequiredAlreadySaved,
    });

    React.useEffect(() => {
        const removeInvalid = router.on('invalid', (event) => {
            const status = event.detail.response?.status;
            if (status === 413) {
                event.preventDefault();
                toast.error(
                    locale === 'zh'
                        ? '上传文件总大小过大，请压缩后再试。'
                        : 'Total ukuran berkas terlalu besar untuk dikirim sekaligus. Coba unggah bertahap atau perkecil ukuran file.',
                );
            } else if (status === 419) {
                event.preventDefault();
                toast.error(
                    locale === 'zh'
                        ? '页面会话已过期，请刷新页面后重试。'
                        : 'Sesi halaman kedaluwarsa. Silakan muat ulang halaman lalu coba simpan lagi.',
                );
            }
        });

        const removeException = router.on('exception', () => {
            toast.error(
                locale === 'zh'
                    ? '网络连接失败，请检查网络后重试。'
                    : 'Koneksi gagal atau waktu unggah habis. Periksa jaringan Anda lalu coba lagi.',
            );
        });

        return () => {
            removeInvalid();
            removeException();
        };
    }, [locale]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        const scrollAndError = (elementId: string | null, message: string) => {
            if (elementId) {
                const el = document.getElementById(elementId);
                el?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                el?.focus?.();
            }
            toast.error(message);
        };

        if (!form.data.name.trim()) {
            scrollAndError(
                'prof-name',
                isZh ? '请输入您的真实姓名。' : 'Nama lengkap wajib diisi.',
            );
            return;
        }
        if (!/^\d{16}$/.test(form.data.nik.trim())) {
            scrollAndError(
                'prof-nik',
                isZh
                    ? '身份证号 (NIK) 必须为 16 位数字。'
                    : 'NIK KTP harus terdiri dari 16 digit angka.',
            );
            return;
        }
        if (form.data.no_hp.trim().length < 9) {
            scrollAndError(
                'prof-hp',
                isZh
                    ? '手机号 / WhatsApp 至少 9 位字符。'
                    : 'No. HP / WhatsApp minimal 9 karakter.',
            );
            return;
        }

        const sectionFileCheck = (
            [
                ['Keahlian', form.data.keahlian],
                ['Bahasa', form.data.bahasa],
                ['Sertifikasi', form.data.sertifikasi],
                ['Pelatihan', form.data.pelatihan],
            ] as const
        ).find(([, rows]) =>
            rows.some((r) => r._file && r._file.size > MAX_FILE_BYTES),
        );
        if (sectionFileCheck) {
            scrollAndError(
                null,
                isZh
                    ? `${sectionFileCheck[0]} 中的附件超过 2 MB，请压缩或更换文件。`
                    : `Lampiran pada bagian ${sectionFileCheck[0]} melebihi 2 MB. Silakan perkecil atau ganti file.`,
            );
            return;
        }

        const oversized = PEMBERKASAN_FILES.find((f) => {
            const selected = form.data[f.key];
            return selected !== null && selected.size > MAX_FILE_BYTES;
        });
        if (oversized) {
            const docName = isZh ? oversized.labelZh : oversized.label;
            scrollAndError(
                `berkas-${oversized.key}`,
                isZh
                    ? `文件 ${docName} 超过 2 MB，请压缩或更换文件。`
                    : `Ukuran ${docName} melebihi 2 MB. Silakan perkecil atau ganti file.`,
            );
            return;
        }

        const missingRequired = requiredFiles.find(
            (f) => !isFileReady(f.key),
        );
        if (missingRequired) {
            const docName = isZh
                ? missingRequired.labelZh
                : missingRequired.label;
            scrollAndError(
                'berkas-profil',
                isZh
                    ? `请先上传必填文件“${docName}”。`
                    : `Dokumen wajib "${docName}" belum diunggah.`,
            );
            return;
        }

        const hasNewFile = PEMBERKASAN_FILES.some(
            (f) => form.data[f.key] !== null,
        );
        if ((!allRequiredAlreadySaved || hasNewFile) && !form.data.persetujuan) {
            scrollAndError(
                'prof-persetujuan',
                isZh
                    ? '请先勾选文件真实性声明。'
                    : 'Centang pernyataan keaslian berkas terlebih dahulu.',
            );
            return;
        }

        form.transform((data) => {
            const packSection = <
                T extends {
                    _file?: File | null;
                    file_path?: string | null;
                    file_url?: string | null;
                    file_name?: string | null;
                    remove_file?: boolean;
                },
            >(
                rows: T[],
            ) => {
                const kept = rows.filter((r) => {
                    const hasText = Object.entries(r).some(
                        ([k, v]) =>
                            !k.startsWith('_') &&
                            !k.startsWith('file_') &&
                            k !== 'remove_file' &&
                            typeof v === 'string' &&
                            v.trim() !== '',
                    );
                    return (
                        hasText ||
                        Boolean(r._file) ||
                        Boolean(!r.remove_file && r.file_path)
                    );
                });

                const files: Record<number, File> = {};
                const cleanRows = kept.map((r, idx) => {
                    if (r._file instanceof File) {
                        files[idx] = r._file;
                    }
                    const { _file: _ignoredFile, file_url: _ignoredUrl, ...rest } = r;
                    return rest;
                });

                return { cleanRows, files };
            };

            const packedKeahlian = packSection(data.keahlian);
            const packedBahasa = packSection(data.bahasa);
            const packedSertifikasi = packSection(data.sertifikasi);
            const packedPelatihan = packSection(data.pelatihan);

            return {
                ...data,
                domisili_sama_ktp: data.domisili_sama_ktp ? '1' : '0',
                alamat_ktp: JSON.stringify(data.alamat_ktp),
                alamat_domisili: JSON.stringify(
                    data.domisili_sama_ktp
                        ? data.alamat_ktp
                        : data.alamat_domisili,
                ),
                riwayat_pendidikan: JSON.stringify(
                    data.riwayat_pendidikan.filter((r) =>
                        Object.values(r).some((v) => v.trim() !== ''),
                    ),
                ),
                riwayat_pekerjaan: JSON.stringify(
                    data.riwayat_pekerjaan.filter((r) =>
                        Object.values(r).some((v) => v.trim() !== ''),
                    ),
                ),
                keahlian: JSON.stringify(packedKeahlian.cleanRows),
                keahlian_files: packedKeahlian.files,
                bahasa: JSON.stringify(packedBahasa.cleanRows),
                bahasa_files: packedBahasa.files,
                sertifikasi: JSON.stringify(packedSertifikasi.cleanRows),
                sertifikasi_files: packedSertifikasi.files,
                pelatihan: JSON.stringify(packedPelatihan.cleanRows),
                pelatihan_files: packedPelatihan.files,
            };
        });

        form.post('/kandidat/profil', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: (page) => {
                const updatedCandidate = (
                    page.props as unknown as Partial<CandidatePortalPageProps>
                )?.candidate;
                form.setData((prev) => ({
                    ...prev,
                    keahlian: updatedCandidate?.keahlian ?? prev.keahlian.map(({ _file: _f, remove_file: _r, ...rest }) => rest),
                    bahasa: updatedCandidate?.bahasa ?? prev.bahasa.map(({ _file: _f, remove_file: _r, ...rest }) => rest),
                    sertifikasi: updatedCandidate?.sertifikasi ?? prev.sertifikasi.map(({ _file: _f, remove_file: _r, ...rest }) => rest),
                    pelatihan: updatedCandidate?.pelatihan ?? prev.pelatihan.map(({ _file: _f, remove_file: _r, ...rest }) => rest),
                    cv: null,
                    surat_lamaran: null,
                    ktp: null,
                    kk: null,
                    ijazah: null,
                    pas_foto: null,
                    skck: null,
                    npwp_bpjs: null,
                    persetujuan: true,
                }));
                toast.success(
                    locale === 'zh'
                        ? '个人资料与文件已成功保存。'
                        : 'Profil & berkas berhasil disimpan.',
                );
            },
            onError: (errors) => {
                const firstError = Object.values(errors).find(
                    (msg): msg is string =>
                        typeof msg === 'string' && msg.trim().length > 0,
                );
                toast.error(
                    firstError ||
                        (locale === 'zh'
                            ? '保存失败，请检查表单和必填文件。'
                            : 'Gagal menyimpan profil & berkas. Periksa kembali isian Anda.'),
                );
            },
        });
    };

    const isFileReady = (key: FileFieldKey) =>
        form.data[key] !== null || Boolean(existingFiles[key]);

    const readyRequiredCount = requiredFiles.filter((f) =>
        isFileReady(f.key),
    ).length;
    const readyTotalCount = PEMBERKASAN_FILES.filter((f) =>
        isFileReady(f.key),
    ).length;

    const renderFileCard = (field: (typeof PEMBERKASAN_FILES)[number]) => {
        const key: FileFieldKey = field.key;
        const fieldLabel = isZh ? field.labelZh : field.label;
        const fieldHint = isZh ? field.hintZh : field.hint;
        const selected = form.data[key];
        const alreadySaved = Boolean(existingFiles[key]);
        const savedUrl = existingFileUrls[key] ?? null;
        const err = form.errors[key];
        const inputId = `berkas-${key}`;
        const isTooLarge = selected !== null && selected.size > 2 * 1024 * 1024;
        const fileExt = selected
            ? (selected.name.split('.').pop()?.toUpperCase() ?? 'FILE')
            : null;

        return (
            <div
                key={key}
                className={`rounded-2xl border p-3.5 backdrop-blur-md transition-all ${
                    isTooLarge
                        ? 'border-red-300/90 bg-red-50/70'
                        : selected || alreadySaved
                          ? 'border-emerald-200/90 bg-emerald-50/45 shadow-2xs'
                          : 'border-white/85 bg-white/65 hover:border-blue-200/80'
                }`}
            >
                <div className="flex items-center justify-between gap-2">
                    <Label
                        htmlFor={inputId}
                        className="truncate text-xs font-bold text-slate-800"
                    >
                        {fieldLabel}
                    </Label>
                    {isTooLarge ? (
                        <span className="shrink-0 rounded-full bg-red-500/15 px-2 py-0.5 text-[10px] font-semibold text-red-700">
                            &gt; 2 MB
                        </span>
                    ) : selected ? (
                        <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                            <Check className="size-2.5" />
                            {isZh ? '已就绪' : 'Siap'}
                        </span>
                    ) : alreadySaved ? (
                        <span className="inline-flex shrink-0 items-center gap-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                            <CheckCircle2 className="size-2.5" />
                            {isZh ? '已保存' : 'Tersimpan'}
                        </span>
                    ) : field.required ? (
                        <span className="shrink-0 rounded-full bg-rose-500/10 px-2 py-0.5 text-[10px] font-semibold text-rose-600">
                            {isZh ? '必填' : 'Wajib'}
                        </span>
                    ) : (
                        <span className="shrink-0 rounded-full bg-slate-900/[0.06] px-2 py-0.5 text-[10px] font-medium text-slate-500">
                            {isZh ? '选填' : 'Opsional'}
                        </span>
                    )}
                </div>

                <input
                    id={inputId}
                    type="file"
                    accept={field.accept}
                    className="sr-only"
                    onChange={async (e) => {
                        const picked = e.target.files?.[0] ?? null;
                        e.target.value = '';
                        if (!picked) {
                            form.setData(key, null);
                            return;
                        }
                        const processed = await compressImageIfNeeded(picked);
                        if (processed.size < picked.size) {
                            toast.success(
                                isZh
                                    ? `已自动压缩 ${fieldLabel}（${formatFileSize(picked.size)} → ${formatFileSize(processed.size)}）。`
                                    : `Foto ${fieldLabel} dikompresi otomatis (${formatFileSize(picked.size)} → ${formatFileSize(processed.size)}).`,
                            );
                        }
                        form.setData(key, processed);
                    }}
                />

                <div className="mt-2.5">
                    {selected ? (
                        <div className="flex items-center justify-between gap-2 rounded-xl border border-white/90 bg-white/90 px-2.5 py-2 shadow-2xs">
                            <div className="flex min-w-0 items-center gap-2.5">
                                <div
                                    className={`flex size-8 shrink-0 items-center justify-center rounded-lg ${
                                        isTooLarge
                                            ? 'bg-red-100 text-red-600'
                                            : 'bg-emerald-500/12 text-emerald-700'
                                    }`}
                                >
                                    <FileText className="size-4" />
                                </div>
                                <div className="min-w-0">
                                    <p className="truncate text-xs font-semibold text-slate-900">
                                        {selected.name}
                                    </p>
                                    <p
                                        className={`text-[10px] ${
                                            isTooLarge
                                                ? 'font-semibold text-red-600'
                                                : 'text-slate-500'
                                        }`}
                                    >
                                        {fileExt} ·{' '}
                                        {formatFileSize(selected.size)}
                                    </p>
                                </div>
                            </div>
                            <div className="flex shrink-0 items-center gap-1">
                                <button
                                    type="button"
                                    title={`Preview ${fieldLabel}`}
                                    aria-label={`Preview ${fieldLabel}`}
                                    onClick={() =>
                                        openLocalPreview(fieldLabel, selected)
                                    }
                                    className="flex size-6 cursor-pointer items-center justify-center rounded-lg border border-slate-200/80 bg-slate-50 text-slate-600 transition-colors hover:border-[#0547D4] hover:bg-blue-50/50 hover:text-[#0547D4]"
                                >
                                    <Eye className="size-3.5" />
                                </button>
                                <label
                                    htmlFor={inputId}
                                    className="cursor-pointer rounded-lg border border-slate-200/80 bg-slate-50 px-2 py-1 text-[10px] font-semibold text-slate-600 transition-colors hover:border-[#0547D4] hover:bg-blue-50/50 hover:text-[#0547D4]"
                                >
                                    {isZh ? '更换' : 'Ganti'}
                                </label>
                                <button
                                    type="button"
                                    aria-label={`Hapus ${fieldLabel}`}
                                    onClick={() => form.setData(key, null)}
                                    className="flex size-6 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600"
                                >
                                    <X className="size-3.5" />
                                </button>
                            </div>
                        </div>
                    ) : alreadySaved ? (
                        <div className="flex items-center justify-between gap-2 rounded-xl border border-emerald-200/70 bg-white/85 px-2.5 py-2">
                            <div className="flex min-w-0 items-center gap-2">
                                <div className="flex size-7 shrink-0 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-700">
                                    <FileText className="size-3.5" />
                                </div>
                                <p className="truncate text-xs font-medium text-slate-700">
                                    {isZh
                                        ? '文件已上传'
                                        : 'Berkas sudah diunggah'}
                                </p>
                            </div>
                            <div className="flex shrink-0 items-center gap-1">
                                {savedUrl && (
                                    <button
                                        type="button"
                                        title={`Preview ${fieldLabel}`}
                                        aria-label={`Preview ${fieldLabel}`}
                                        onClick={() =>
                                            openSavedPreview(
                                                fieldLabel,
                                                savedUrl,
                                            )
                                        }
                                        className="flex size-7 cursor-pointer items-center justify-center rounded-lg border border-slate-200/80 bg-slate-50 text-slate-600 transition-colors hover:border-[#0547D4] hover:bg-blue-50/50 hover:text-[#0547D4]"
                                    >
                                        <Eye className="size-3.5" />
                                    </button>
                                )}
                                <label
                                    htmlFor={inputId}
                                    className="shrink-0 cursor-pointer rounded-lg border border-slate-200/80 bg-slate-50 px-2.5 py-1 text-[10px] font-semibold text-slate-600 transition-colors hover:border-[#0547D4] hover:bg-blue-50/50 hover:text-[#0547D4]"
                                >
                                    {isZh ? '更换' : 'Ganti'}
                                </label>
                            </div>
                        </div>
                    ) : (
                        <label
                            htmlFor={inputId}
                            className="group flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300/90 bg-white/70 px-3 py-2.5 text-xs font-medium text-slate-600 transition-all hover:border-[#0547D4] hover:bg-blue-50/40 hover:text-[#0547D4]"
                        >
                            <FileUp className="size-3.5 transition-transform group-hover:-translate-y-0.5" />
                            <span className="truncate">{fieldHint}</span>
                        </label>
                    )}
                </div>
                {err && (
                    <p className="mt-1.5 flex items-center gap-1 text-[11px] text-red-600">
                        <AlertCircle className="size-3 shrink-0" />
                        {err}
                    </p>
                )}
                <p className="mt-2 text-[10px] text-slate-400">
                    {key === 'pas_foto'
                        ? isZh
                            ? '支持格式：JPG / JPEG / PNG · 最大 2 MB'
                            : 'Format: JPG / JPEG / PNG · Maks. 2 MB'
                        : isZh
                          ? '支持格式：PDF / JPG / JPEG / PNG · 最大 2 MB'
                          : 'Format: PDF / JPG / JPEG / PNG · Maks. 2 MB'}
                </p>
            </div>
        );
    };

    return (
        <section className="space-y-5">
            <div>
                <h1 className="font-heading text-xl font-bold tracking-tight text-[#0B2545]">
                    {isZh ? '个人资料与文件' : 'Profil & Berkas Kandidat'}
                </h1>
                <p className="mt-0.5 text-xs text-slate-600">
                    {isZh
                        ? '在同一表单中完善您的个人基本信息与所需申请文件。'
                        : 'Lengkapi biodata pribadi dan dokumen persyaratan Anda dalam satu formulir.'}
                </p>
            </div>

            <form
                noValidate
                onSubmit={handleSubmit}
                className={`${GLASS_CARD} space-y-6 p-5 sm:p-6`}
            >
                {/* Bagian 1: Biodata Pribadi */}
                <div className="space-y-4">
                    <div>
                        <h2 className="text-sm font-bold text-[#0B2545]">
                            {isZh ? '个人基本信息' : 'Biodata Pribadi'}
                        </h2>
                        <p className="text-xs text-slate-500">
                            {isZh
                                ? '您在 PT Donlim 投递职位时将自动使用这些信息。'
                                : 'Data ini otomatis digunakan saat Anda mengajukan lamaran di PT Donlim.'}
                        </p>
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label
                                htmlFor="prof-name"
                                className="flex items-center gap-1.5 text-xs font-semibold text-slate-700"
                            >
                                {isZh ? '姓名' : 'Nama Lengkap'}
                                <Lock className="size-3 text-slate-400" />
                            </Label>
                            <Input
                                id="prof-name"
                                value={form.data.name}
                                readOnly={Boolean(candidate.name)}
                                disabled={Boolean(candidate.name)}
                                className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT} ${
                                    candidate.name
                                        ? 'cursor-not-allowed bg-slate-100/90 text-slate-600 opacity-90'
                                        : ''
                                }`}
                                required
                            />
                            <p className="mt-1 text-[11px] text-slate-400">
                                {isZh
                                    ? '身份信息已锁定，如需修改请联系 HR。'
                                    : 'Terkunci untuk mencegah penyalahgunaan identitas.'}
                            </p>
                            {form.errors.name && (
                                <p className="mt-1 text-xs text-red-600">
                                    {form.errors.name}
                                </p>
                            )}
                        </div>
                        <div>
                            <Label
                                htmlFor="prof-email"
                                className="flex items-center gap-1.5 text-xs font-semibold text-slate-700"
                            >
                                {isZh ? '电子邮箱' : 'Email'}
                                <Lock className="size-3 text-slate-400" />
                            </Label>
                            <Input
                                id="prof-email"
                                type="email"
                                value={candidate.email ?? ''}
                                readOnly
                                disabled
                                className={`mt-1.5 h-10 cursor-not-allowed rounded-xl bg-slate-100/90 text-slate-600 opacity-90 ${GLASS_INPUT}`}
                            />
                            <p className="mt-1 text-[11px] text-slate-400">
                                {isZh
                                    ? '已验证邮箱不可更改。'
                                    : 'Email akun terverifikasi tidak dapat diubah.'}
                            </p>
                        </div>
                        <div>
                            <Label
                                htmlFor="prof-nik"
                                className="flex items-center gap-1.5 text-xs font-semibold text-slate-700"
                            >
                                {isZh
                                    ? '身份证号 (NIK 16 位)'
                                    : 'NIK KTP (16 Digit)'}
                                <Lock className="size-3 text-slate-400" />
                            </Label>
                            <Input
                                id="prof-nik"
                                inputMode="numeric"
                                maxLength={16}
                                value={form.data.nik}
                                readOnly={/^\d{16}$/.test(candidate.nik ?? '')}
                                disabled={/^\d{16}$/.test(candidate.nik ?? '')}
                                onChange={(e) => {
                                    if (!/^\d{16}$/.test(candidate.nik ?? '')) {
                                        form.setData(
                                            'nik',
                                            e.target.value.replace(/\D/g, ''),
                                        );
                                    }
                                }}
                                className={`mt-1.5 h-10 rounded-xl font-mono ${GLASS_INPUT} ${
                                    /^\d{16}$/.test(candidate.nik ?? '')
                                        ? 'cursor-not-allowed bg-slate-100/90 text-slate-600 opacity-90'
                                        : ''
                                }`}
                                required
                            />
                            <p className="mt-1 text-[11px] text-slate-400">
                                {isZh
                                    ? 'NIK 已锁定，不可更改。'
                                    : 'NIK KTP terkunci dan tidak dapat diubah.'}
                            </p>
                            {form.errors.nik && (
                                <p className="mt-1 text-xs text-red-600">
                                    {form.errors.nik}
                                </p>
                            )}
                        </div>
                        <div>
                            <Label
                                htmlFor="prof-hp"
                                className="text-xs font-semibold text-slate-700"
                            >
                                {isZh ? '手机号 / WhatsApp' : 'No. HP / WhatsApp'}
                            </Label>
                            <Input
                                id="prof-hp"
                                value={form.data.no_hp}
                                onChange={(e) =>
                                    form.setData('no_hp', e.target.value)
                                }
                                className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                                required
                            />
                            {form.errors.no_hp && (
                                <p className="mt-1 text-xs text-red-600">
                                    {form.errors.no_hp}
                                </p>
                            )}
                        </div>
                        <div>
                            <Label
                                htmlFor="prof-domisili"
                                className="text-xs font-semibold text-slate-700"
                            >
                                {isZh ? '现居地' : 'Domisili'}
                            </Label>
                            <Input
                                id="prof-domisili"
                                value={form.data.domisili}
                                onChange={(e) =>
                                    form.setData('domisili', e.target.value)
                                }
                                placeholder="Demak / Semarang"
                                className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                            />
                        </div>
                        <div className="sm:col-span-2">
                            <Label
                                htmlFor="prof-edu"
                                className="text-xs font-semibold text-slate-700"
                            >
                                {isZh ? '最高学历' : 'Pendidikan Terakhir'}
                            </Label>
                            <PortalSelect
                                id="prof-edu"
                                value={form.data.pendidikan}
                                onValueChange={(val) =>
                                    form.setData('pendidikan', val)
                                }
                                options={PENDIDIKAN_OPTIONS}
                                allowEmpty={false}
                                placeholder={
                                    isZh ? '选择学历' : 'Pilih Pendidikan'
                                }
                            />
                        </div>
                        <div className="sm:col-span-2">
                            <Label
                                htmlFor="prof-exp"
                                className="text-xs font-semibold text-slate-700"
                            >
                                {isZh
                                    ? '工作经历简介'
                                    : 'Ringkasan Pengalaman Kerja'}
                            </Label>
                            <textarea
                                id="prof-exp"
                                value={form.data.pengalaman}
                                onChange={(e) =>
                                    form.setData('pengalaman', e.target.value)
                                }
                                className={`mt-1.5 min-h-[84px] w-full rounded-xl border px-3 py-2 text-sm focus:outline-none ${GLASS_INPUT}`}
                            />
                        </div>
                    </div>
                </div>

                {/* Bagian 1B: Sumber Rekrutmen, Data Pribadi Lengkap, Alamat KTP/Domisili & Riwayat */}
                <ProfileExtendedSections
                    data={form.data}
                    setField={(key, value) => form.setData(key, value)}
                    onSyncDomisiliSummary={(summary) =>
                        form.setData('domisili', summary)
                    }
                    onPreviewLocal={openLocalPreview}
                    onPreviewSaved={openSavedPreview}
                    compressImage={compressImageIfNeeded}
                    isZh={isZh}
                />

                {/* Bagian 2: Berkas & Dokumen Persyaratan */}
                <div
                    id="berkas-profil"
                    className="space-y-4 border-t border-slate-200/70 pt-6"
                >
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 className="text-sm font-bold text-[#0B2545]">
                                {isZh
                                    ? '申请文件与入职资料'
                                    : 'Berkas & Dokumen Persyaratan'}
                            </h2>
                            <p className="text-xs text-slate-500">
                                {allRequiredAlreadySaved
                                    ? isZh
                                        ? '必填文件已保存。如需更换文件，重新上传对应项目即可。'
                                        : 'Berkas wajib sudah tersimpan. Anda hanya perlu mengunggah ulang jika ingin mengganti dokumen.'
                                    : isZh
                                      ? '请上传 7 项必填文件（简历、求职信、KTP、KK、毕业证、证件照、SKCK）及税号/社保卡（选填）。'
                                      : 'Unggah 7 dokumen wajib (CV, Surat Lamaran, KTP, KK, Ijazah, Pas Foto, SKCK) serta NPWP/BPJS (opsional).'}
                            </p>
                            <p className="mt-1 text-[11px] font-medium text-slate-600">
                                {isZh
                                    ? '允许格式：PDF、JPG、JPEG 或 PNG（证件照仅限 JPG/PNG）· 单个文件最大 2 MB。'
                                    : 'Ketentuan file: format PDF, JPG, JPEG, atau PNG (Pas Foto khusus JPG/PNG) · Maksimal 2 MB per berkas.'}
                            </p>
                        </div>
                        {pemberkasanMcu && (
                            <span
                                className={`rounded-full px-3 py-1 text-xs font-semibold ${
                                    pemberkasanMcu.status_verifikasi_hr ===
                                    'verified'
                                        ? 'bg-emerald-500/15 text-emerald-700'
                                        : pemberkasanMcu.status_verifikasi_hr ===
                                            'revisi'
                                          ? 'bg-red-500/15 text-red-700'
                                          : pemberkasanMcu.status_verifikasi_hr ===
                                              'profile_saved'
                                            ? 'bg-blue-500/12 text-[#0547D4]'
                                            : 'bg-amber-500/15 text-amber-800'
                                }`}
                            >
                                {pemberkasanMcu.status_verifikasi_hr ===
                                'verified'
                                    ? isZh
                                        ? 'HR 已审核通过'
                                        : 'Terverifikasi HR'
                                    : pemberkasanMcu.status_verifikasi_hr ===
                                        'revisi'
                                      ? isZh
                                          ? '需要修改'
                                          : 'Perlu Revisi'
                                      : pemberkasanMcu.status_verifikasi_hr ===
                                          'profile_saved'
                                        ? isZh
                                            ? '已保存至个人资料'
                                            : 'Tersimpan di Profil'
                                        : isZh
                                          ? '等待审核'
                                          : 'Menunggu Verifikasi'}
                            </span>
                        )}
                    </div>

                    {pemberkasanMcu?.catatan_hr && (
                        <HrNoteCard
                            note={pemberkasanMcu.catatan_hr}
                            title={
                                isZh
                                    ? 'HR 文件审核备注'
                                    : 'Catatan Verifikasi Berkas HR'
                            }
                            tone={
                                pemberkasanMcu.status_verifikasi_hr === 'revisi'
                                    ? 'danger'
                                    : pemberkasanMcu.status_verifikasi_hr ===
                                        'verified'
                                      ? 'success'
                                      : 'info'
                            }
                        />
                    )}

                    {/* Progress Bar */}
                    <div
                        className={`${GLASS_INNER} flex flex-col gap-2 px-4 py-3`}
                    >
                        <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span className="font-semibold text-slate-700">
                                {isZh ? '必填文件：' : 'Dokumen Wajib: '}
                                <span
                                    className={
                                        readyRequiredCount ===
                                        requiredFiles.length
                                            ? 'text-emerald-700'
                                            : 'text-[#0547D4]'
                                    }
                                >
                                    {readyRequiredCount}/{requiredFiles.length}
                                </span>
                            </span>
                            <span className="font-mono text-[11px] text-slate-500">
                                {isZh ? '文件总数：' : 'Total berkas: '}
                                {readyTotalCount}/{PEMBERKASAN_FILES.length}
                                {pemberkasanMcu?.submitted_at
                                    ? ` · ${isZh ? '更新于' : 'Diperbarui'} ${pemberkasanMcu.submitted_at}`
                                    : ''}
                            </span>
                        </div>
                        <div className="h-1.5 w-full overflow-hidden rounded-full bg-slate-200/70">
                            <div
                                className={`h-full rounded-full transition-all duration-300 ${
                                    readyRequiredCount === requiredFiles.length
                                        ? 'bg-emerald-500'
                                        : 'bg-gradient-to-r from-[#0547D4] to-[#3B82F6]'
                                }`}
                                style={{
                                    width: `${Math.round((readyTotalCount / PEMBERKASAN_FILES.length) * 100)}%`,
                                }}
                            />
                        </div>
                    </div>

                    {/* Group 1: Dokumen Wajib (7 Berkas) */}
                    <div className="space-y-2.5">
                        <p className="text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                            {isZh
                                ? `必填文件（${requiredFiles.length} 项）`
                                : `Dokumen Wajib (${requiredFiles.length} Berkas)`}
                        </p>
                        <div className="grid gap-3 sm:grid-cols-2">
                            {requiredFiles.map(renderFileCard)}
                        </div>
                    </div>

                    {/* Group 2: Dokumen Opsional */}
                    {optionalFiles.length > 0 && (
                        <div className="space-y-2.5">
                            <p className="text-[11px] font-bold tracking-wider text-slate-500 uppercase">
                                {isZh
                                    ? `补充 / 选填文件（${optionalFiles.length} 项）`
                                    : `Dokumen Pendukung / Opsional (${optionalFiles.length} Berkas)`}
                            </p>
                            <div className="grid gap-3 sm:grid-cols-2">
                                {optionalFiles.map(renderFileCard)}
                            </div>
                        </div>
                    )}

                    <div>
                        <Label className="text-xs font-semibold text-slate-700">
                            {isZh
                                ? '给 HR 的备注（选填）'
                                : 'Catatan untuk HR (Opsional)'}
                        </Label>
                        <textarea
                            value={form.data.keterangan_pemberkasan}
                            onChange={(e) =>
                                form.setData(
                                    'keterangan_pemberkasan',
                                    e.target.value,
                                )
                            }
                            className={`mt-1.5 min-h-[70px] w-full rounded-xl border px-3 py-2 text-sm focus:outline-none ${GLASS_INPUT}`}
                            placeholder={
                                isZh
                                    ? '如有需要，可在此添加备注...'
                                    : 'Tambahkan catatan jika diperlukan...'
                            }
                        />
                    </div>

                    <label
                        htmlFor="prof-persetujuan"
                        className="flex cursor-pointer items-start gap-2 text-xs text-slate-600"
                    >
                        <input
                            id="prof-persetujuan"
                            type="checkbox"
                            checked={form.data.persetujuan}
                            onChange={(e) =>
                                form.setData('persetujuan', e.target.checked)
                            }
                            className="mt-0.5 size-4 rounded border-slate-300"
                        />
                        <span>
                            {isZh
                                ? '本人声明所填写的个人资料及上传的所有文件均真实有效。'
                                : 'Saya menyatakan seluruh biodata dan berkas yang diunggah adalah asli dan benar.'}
                        </span>
                    </label>
                    {form.errors.persetujuan && (
                        <p className="text-xs text-red-600">
                            {form.errors.persetujuan}
                        </p>
                    )}
                </div>

                {/* Single Unified Submit Button */}
                <div className="flex justify-center border-t border-white/80 pt-4 sm:justify-end">
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="h-10 w-full rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] shadow-md shadow-blue-600/20 hover:from-[#043bb2] hover:to-[#0547D4] sm:w-auto sm:px-6"
                    >
                        {form.processing ? (
                            <Loader2 className="mr-1.5 size-4 animate-spin" />
                        ) : (
                            <Save className="mr-1.5 size-4" />
                        )}
                        {isZh
                            ? '保存个人资料与文件'
                            : 'Simpan Profil & Berkas'}
                    </Button>
                </div>
            </form>

            {/* Modal Loading Saat Menyimpan Profil & Berkas */}
            {form.processing && (
                <div
                    role="status"
                    aria-live="assertive"
                    aria-busy="true"
                    className="fixed inset-0 z-[9999] flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
                >
                    <div className="w-full max-w-sm rounded-3xl border border-white/80 bg-white/95 p-6 text-center shadow-2xl backdrop-blur-2xl">
                        <div className="mx-auto flex size-14 items-center justify-center rounded-2xl bg-blue-50 text-[#0547D4] ring-1 ring-blue-100">
                            <Loader2 className="size-7 animate-spin" />
                        </div>
                        <h3 className="mt-4 text-base font-bold text-[#0B2545]">
                            {isZh
                                ? '正在保存资料与文件...'
                                : 'Menyimpan Profil & Berkas...'}
                        </h3>
                        <p className="mt-1.5 text-xs leading-relaxed text-slate-500">
                            {isZh
                                ? '请稍候，正在上传并验证您的数据，请勿关闭或刷新页面。'
                                : 'Mohon tunggu sebentar, data dan berkas Anda sedang dikirim. Jangan menutup atau memuat ulang halaman.'}
                        </p>
                    </div>
                </div>
            )}

            {/* Modal Preview Dokumen */}
            {previewDoc && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-label={`Preview ${previewDoc.label}`}
                    onClick={closePreview}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-sm"
                >
                    <div
                        onClick={(e) => e.stopPropagation()}
                        className="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-white/80 bg-white/95 shadow-2xl backdrop-blur-2xl"
                    >
                        <div className="flex items-center justify-between gap-3 border-b border-slate-200/70 px-5 py-3.5">
                            <div className="flex min-w-0 items-center gap-2.5">
                                <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#0547D4]/10 text-[#0547D4]">
                                    <Eye className="size-4" />
                                </span>
                                <div className="min-w-0">
                                    <h3 className="truncate text-sm font-bold text-slate-900">
                                        {previewDoc.label}
                                    </h3>
                                    <p className="text-[11px] text-slate-500">
                                        {isZh
                                            ? '候选人文件预览'
                                            : 'Pratinjau Dokumen Kandidat'}
                                    </p>
                                </div>
                            </div>

                            <div className="flex shrink-0 items-center gap-2">
                                <a
                                    href={previewDoc.url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-[#0547D4] hover:text-[#0547D4]"
                                >
                                    {isZh ? '新标签页打开' : 'Buka Tab Baru'}
                                    <ArrowUpRight className="size-3.5" />
                                </a>
                                <button
                                    type="button"
                                    aria-label="Tutup preview"
                                    onClick={closePreview}
                                    className="flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700"
                                >
                                    <X className="size-4" />
                                </button>
                            </div>
                        </div>

                        <div className="flex-1 overflow-auto bg-slate-100/80 p-4">
                            {previewDoc.isImage ? (
                                <div className="flex min-h-[300px] items-center justify-center">
                                    <img
                                        src={previewDoc.url}
                                        alt={previewDoc.label}
                                        className="max-h-[72vh] w-auto rounded-xl border border-slate-200/80 bg-white object-contain shadow-sm"
                                    />
                                </div>
                            ) : (
                                <iframe
                                    src={previewDoc.url}
                                    title={previewDoc.label}
                                    className="h-[72vh] w-full rounded-xl border border-slate-200/80 bg-white"
                                />
                            )}
                        </div>
                    </div>
                </div>
            )}
        </section>
    );
}

export default function CandidateProfilPage(props: CandidatePortalPageProps) {
    return (
        <CandidatePortalLayout
            activeTab="profil"
            title={{ id: 'Profil & Berkas', zh: '个人资料与文件' }}
            candidate={props.candidate}
            lamarans={props.lamarans}
            pemberkasanMcu={props.pemberkasanMcu}
            riwayatPsikotes={props.riwayatPsikotes}
            lowongans={props.lowongans}
            apiError={props.apiError}
        >
            <ProfilContent {...props} />
        </CandidatePortalLayout>
    );
}

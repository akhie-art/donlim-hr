import { Check, CheckCircle2, Eye, FileText, FileUp, Plus, Trash2, X } from 'lucide-react';
import * as React from 'react';
import { PortalSelect } from '@/components/kandidat/portal-select';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    formatFileSize,
    GLASS_INPUT,
    type AddressFields,
    type AttachmentMeta,
    type CertificationItem,
    type EducationHistoryItem,
    type LanguageItem,
    type SkillItem,
    type TrainingItem,
    type WorkHistoryItem,
} from '@/types/candidate-portal';

export const SUMBER_REKRUTMEN_OPTIONS = [
    'JobStreet',
    'Glints',
    'Bosshire',
    'Media Sosial (Sosmed)',
    'Lainnya/Isi Sendiri',
];

export const KETERSEDIAAN_MULAI_OPTIONS = [
    'Segera',
    'Dalam 1-2 minggu',
    'Dalam 1 bulan',
    'Lebih dari 1 bulan',
];

export const KESEDIAAN_SHIFT_OPTIONS = ['Bersedia', 'Tidak bersedia'];

export const KETERSEDIAAN_RELOKASI_OPTIONS = [
    'Bersedia',
    'Tidak bersedia',
    'Bersedia jika diperlukan',
];

export const HUBUNGAN_DARURAT_OPTIONS = [
    'Orang Tua (Ayah/Ibu)',
    'Suami / Istri',
    'Saudara Kandung',
    'Kerabat / Keluarga',
    'Teman / Rekan',
];

interface EmergencyContactRow {
    nama: string;
    hubungan: string;
    no_hp: string;
}

function parseEmergencyContacts(raw: string): EmergencyContactRow[] {
    const trimmed = (raw || '').trim();
    if (!trimmed) {
        return [{ nama: '', hubungan: '', no_hp: '' }];
    }
    const lines = trimmed
        .split(/\r?\n|;/)
        .map((l) => l.trim())
        .filter(Boolean);
    const parsed = lines.map((line) => {
        const parts = line.split(/\s*-\s*/);
        return {
            nama: parts[0] ?? '',
            hubungan: parts[1] ?? '',
            no_hp: parts.slice(2).join(' - ') ?? '',
        };
    });
    return parsed.length > 0 ? parsed : [{ nama: '', hubungan: '', no_hp: '' }];
}

function serializeEmergencyContacts(rows: EmergencyContactRow[]): string {
    return rows
        .map((r) => [r.nama.trim(), r.hubungan.trim(), r.no_hp.trim()].filter(Boolean).join(' - '))
        .filter(Boolean)
        .join('\n');
}

export const EMPTY_ADDRESS: AddressFields = {
    jalan: '',
    kelurahan: '',
    kecamatan: '',
    kota: '',
    provinsi: '',
    kode_pos: '',
};

export function formatAddressPreview(addr?: AddressFields | null): string {
    if (!addr) return '';
    return [
        addr.jalan,
        addr.kelurahan,
        addr.kecamatan,
        addr.kota,
        addr.provinsi,
        addr.kode_pos,
    ]
        .map((v) => (v ?? '').trim())
        .filter(Boolean)
        .join(', ');
}

export interface ExtendedProfileFormValues {
    sumber_rekrutmen: string;
    sumber_rekrutmen_lainnya: string;
    jenis_kelamin: string;
    tempat_lahir: string;
    tanggal_lahir: string;
    status_pernikahan: string;
    kontak_darurat: string;
    ketersediaan_mulai_bekerja: string;
    kesediaan_kerja_shift: string;
    ketersediaan_relokasi: string;
    sim: string;
    organisasi: string;
    prestasi: string;
    pengalaman_proyek: string;
    alamat_ktp: AddressFields;
    domisili_sama_ktp: boolean;
    alamat_domisili: AddressFields;
    riwayat_pendidikan: EducationHistoryItem[];
    riwayat_pekerjaan: WorkHistoryItem[];
    keahlian: SkillItem[];
    bahasa: LanguageItem[];
    sertifikasi: CertificationItem[];
    pelatihan: TrainingItem[];
}

interface AddressFieldsetProps {
    prefix: string;
    value: AddressFields;
    onChange: (next: AddressFields) => void;
    isZh: boolean;
}

function AddressFieldset({
    prefix,
    value,
    onChange,
    isZh,
}: AddressFieldsetProps) {
    const update = (key: keyof AddressFields, val: string) =>
        onChange({ ...value, [key]: val });

    return (
        <div className="grid gap-3.5 sm:grid-cols-2">
            <div className="sm:col-span-2">
                <Label
                    htmlFor={`${prefix}-jalan`}
                    className="text-xs font-semibold text-slate-700"
                >
                    {isZh
                        ? '街道 / 门牌号 / RT / RW（选填）'
                        : 'Jalan / Nomor rumah / RT / RW (opsional)'}
                </Label>
                <Input
                    id={`${prefix}-jalan`}
                    value={value.jalan}
                    onChange={(e) => update('jalan', e.target.value)}
                    placeholder={
                        isZh
                            ? '例如：Jl. Raya Demak No. 10 RT 01/RW 02'
                            : 'Contoh: Jl. Raya Demak No. 10 RT 01/RW 02'
                    }
                    className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                />
            </div>
            <div>
                <Label
                    htmlFor={`${prefix}-kelurahan`}
                    className="text-xs font-semibold text-slate-700"
                >
                    {isZh ? '村 / 街道办（选填）' : 'Kelurahan / Desa (opsional)'}
                </Label>
                <Input
                    id={`${prefix}-kelurahan`}
                    value={value.kelurahan}
                    onChange={(e) => update('kelurahan', e.target.value)}
                    className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                />
            </div>
            <div>
                <Label
                    htmlFor={`${prefix}-kecamatan`}
                    className="text-xs font-semibold text-slate-700"
                >
                    {isZh ? '区 / 镇（选填）' : 'Kecamatan (opsional)'}
                </Label>
                <Input
                    id={`${prefix}-kecamatan`}
                    value={value.kecamatan}
                    onChange={(e) => update('kecamatan', e.target.value)}
                    className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                />
            </div>
            <div>
                <Label
                    htmlFor={`${prefix}-kota`}
                    className="text-xs font-semibold text-slate-700"
                >
                    {isZh ? '市 / 县（选填）' : 'Kota / Kabupaten (opsional)'}
                </Label>
                <Input
                    id={`${prefix}-kota`}
                    value={value.kota}
                    onChange={(e) => update('kota', e.target.value)}
                    className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                />
            </div>
            <div>
                <Label
                    htmlFor={`${prefix}-provinsi`}
                    className="text-xs font-semibold text-slate-700"
                >
                    {isZh ? '省（选填）' : 'Provinsi (opsional)'}
                </Label>
                <Input
                    id={`${prefix}-provinsi`}
                    value={value.provinsi}
                    onChange={(e) => update('provinsi', e.target.value)}
                    className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                />
            </div>
            <div>
                <Label
                    htmlFor={`${prefix}-kode-pos`}
                    className="text-xs font-semibold text-slate-700"
                >
                    {isZh ? '邮政编码（选填）' : 'Kode pos (opsional)'}
                </Label>
                <Input
                    id={`${prefix}-kode-pos`}
                    inputMode="numeric"
                    maxLength={10}
                    value={value.kode_pos}
                    onChange={(e) =>
                        update('kode_pos', e.target.value.replace(/[^\d]/g, ''))
                    }
                    className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                />
            </div>
        </div>
    );
}

interface SectionAttachmentFieldProps {
    inputId: string;
    label: string;
    item: AttachmentMeta;
    isZh: boolean;
    onSelectFile: (file: File | null) => void;
    onRemoveSaved: () => void;
    onPreviewLocal: (label: string, file: File) => void;
    onPreviewSaved: (label: string, url: string) => void;
    compressImage: (file: File) => Promise<File>;
}

function SectionAttachmentField({
    inputId,
    label,
    item,
    isZh,
    onSelectFile,
    onRemoveSaved,
    onPreviewLocal,
    onPreviewSaved,
    compressImage,
}: SectionAttachmentFieldProps) {
    const selected = item._file ?? null;
    const savedUrl = !item.remove_file ? (item.file_url ?? null) : null;
    const savedName = !item.remove_file ? (item.file_name ?? null) : null;
    const hasSaved = Boolean(!item.remove_file && (item.file_path || savedUrl));
    const isTooLarge = selected !== null && selected.size > 2 * 1024 * 1024;

    return (
        <div className="sm:col-span-full">
            <div className="flex items-center justify-between gap-2">
                <Label
                    htmlFor={inputId}
                    className="text-xs font-semibold text-slate-700"
                >
                    {isZh
                        ? '附件 / 证明文件（选填）'
                        : 'Upload Bukti / Sertifikat (opsional)'}
                </Label>
                {isTooLarge ? (
                    <span className="rounded-full bg-red-500/15 px-2 py-0.5 text-[10px] font-semibold text-red-700">
                        &gt; 2 MB
                    </span>
                ) : selected ? (
                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                        <Check className="size-2.5" />
                        {isZh ? '已就绪' : 'Siap diunggah'}
                    </span>
                ) : hasSaved ? (
                    <span className="inline-flex items-center gap-1 rounded-full bg-emerald-500/15 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">
                        <CheckCircle2 className="size-2.5" />
                        {isZh ? '已保存' : 'Tersimpan'}
                    </span>
                ) : (
                    <span className="text-[10px] text-slate-400">
                        PDF / JPG / PNG · maks. 2 MB
                    </span>
                )}
            </div>

            <input
                id={inputId}
                type="file"
                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                className="sr-only"
                onChange={async (e) => {
                    const picked = e.target.files?.[0] ?? null;
                    e.target.value = '';
                    if (!picked) return;
                    const processed = await compressImage(picked);
                    onSelectFile(processed);
                }}
            />

            <div className="mt-1.5">
                {selected ? (
                    <div
                        className={`flex items-center justify-between gap-2 rounded-xl border px-3 py-2 ${
                            isTooLarge
                                ? 'border-red-300 bg-red-50/70'
                                : 'border-emerald-200/80 bg-emerald-50/40'
                        }`}
                    >
                        <div className="flex min-w-0 items-center gap-2">
                            <FileText
                                className={`size-4 shrink-0 ${
                                    isTooLarge
                                        ? 'text-red-600'
                                        : 'text-emerald-700'
                                }`}
                            />
                            <div className="min-w-0">
                                <p className="truncate text-xs font-semibold text-slate-800">
                                    {selected.name}
                                </p>
                                <p
                                    className={`text-[10px] ${
                                        isTooLarge
                                            ? 'font-semibold text-red-600'
                                            : 'text-slate-500'
                                    }`}
                                >
                                    {formatFileSize(selected.size)}
                                </p>
                            </div>
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            <button
                                type="button"
                                title={`Preview ${label}`}
                                onClick={() => onPreviewLocal(label, selected)}
                                className="flex size-7 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:border-[#0547D4] hover:text-[#0547D4]"
                            >
                                <Eye className="size-3.5" />
                            </button>
                            <label
                                htmlFor={inputId}
                                className="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-600 transition-colors hover:border-[#0547D4] hover:text-[#0547D4]"
                            >
                                {isZh ? '更换' : 'Ganti'}
                            </label>
                            <button
                                type="button"
                                title="Hapus file"
                                onClick={() => onSelectFile(null)}
                                className="flex size-7 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600"
                            >
                                <X className="size-3.5" />
                            </button>
                        </div>
                    </div>
                ) : hasSaved ? (
                    <div className="flex items-center justify-between gap-2 rounded-xl border border-emerald-200/80 bg-emerald-50/35 px-3 py-2">
                        <div className="flex min-w-0 items-center gap-2">
                            <FileText className="size-4 shrink-0 text-emerald-700" />
                            <p className="truncate text-xs font-medium text-slate-700">
                                {savedName ||
                                    (isZh
                                        ? '附件已上传'
                                        : 'Lampiran tersimpan')}
                            </p>
                        </div>
                        <div className="flex shrink-0 items-center gap-1">
                            {savedUrl && (
                                <button
                                    type="button"
                                    title={`Preview ${label}`}
                                    onClick={() =>
                                        onPreviewSaved(label, savedUrl)
                                    }
                                    className="flex size-7 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:border-[#0547D4] hover:text-[#0547D4]"
                                >
                                    <Eye className="size-3.5" />
                                </button>
                            )}
                            <label
                                htmlFor={inputId}
                                className="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-600 transition-colors hover:border-[#0547D4] hover:text-[#0547D4]"
                            >
                                {isZh ? '更换' : 'Ganti'}
                            </label>
                            <button
                                type="button"
                                title="Hapus lampiran tersimpan"
                                onClick={onRemoveSaved}
                                className="flex size-7 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600"
                            >
                                <X className="size-3.5" />
                            </button>
                        </div>
                    </div>
                ) : (
                    <label
                        htmlFor={inputId}
                        className="group flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-3 py-2 text-xs font-medium text-slate-600 transition-all hover:border-[#0547D4] hover:bg-blue-50/40 hover:text-[#0547D4]"
                    >
                        <FileUp className="size-3.5 transition-transform group-hover:-translate-y-0.5" />
                        <span>
                            {isZh
                                ? '点击上传文件 (PDF / JPG / PNG · 最大 2 MB)'
                                : 'Pilih file lampiran (PDF / JPG / PNG · maks. 2 MB)'}
                        </span>
                    </label>
                )}
            </div>
        </div>
    );
}

interface ProfileExtendedSectionsProps {
    data: ExtendedProfileFormValues;
    setField: <K extends keyof ExtendedProfileFormValues>(
        key: K,
        value: ExtendedProfileFormValues[K],
    ) => void;
    onSyncDomisiliSummary: (summary: string) => void;
    onPreviewLocal: (label: string, file: File) => void;
    onPreviewSaved: (label: string, url: string) => void;
    compressImage: (file: File) => Promise<File>;
    isZh: boolean;
}

export function ProfileExtendedSections({
    data,
    setField,
    onSyncDomisiliSummary,
    onPreviewLocal,
    onPreviewSaved,
    compressImage,
    isZh,
}: ProfileExtendedSectionsProps) {
    const ktpSummary = formatAddressPreview(data.alamat_ktp);

    const handleKtpChange = (nextKtp: AddressFields) => {
        setField('alamat_ktp', nextKtp);
        if (data.domisili_sama_ktp) {
            setField('alamat_domisili', nextKtp);
            const summary = formatAddressPreview(nextKtp);
            if (summary) {
                onSyncDomisiliSummary(summary);
            }
        }
    };

    const handleToggleSameAsKtp = (checked: boolean) => {
        setField('domisili_sama_ktp', checked);
        if (checked) {
            setField('alamat_domisili', data.alamat_ktp);
            const summary = formatAddressPreview(data.alamat_ktp);
            if (summary) {
                onSyncDomisiliSummary(summary);
            }
        }
    };

    const handleDomisiliChange = (nextDom: AddressFields) => {
        setField('alamat_domisili', nextDom);
        const summary = formatAddressPreview(nextDom);
        if (summary) {
            onSyncDomisiliSummary(summary);
        }
    };

    const sectionCardClass =
        'space-y-4 rounded-2xl border border-slate-200/80 bg-white/75 p-4 sm:p-5';

    const [emergencyRows, setEmergencyRows] = React.useState<
        EmergencyContactRow[]
    >(() => parseEmergencyContacts(data.kontak_darurat));

    React.useEffect(() => {
        if (
            serializeEmergencyContacts(emergencyRows) !==
            (data.kontak_darurat || '').trim()
        ) {
            setEmergencyRows(parseEmergencyContacts(data.kontak_darurat));
        }
    }, [data.kontak_darurat]);

    const updateEmergencyRows = (nextRows: EmergencyContactRow[]) => {
        setEmergencyRows(nextRows);
        setField('kontak_darurat', serializeEmergencyContacts(nextRows));
    };
    const addBtnClass =
        'inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-[#0B2545]/25 bg-white px-4 py-2 text-xs font-semibold text-[#0B2545] shadow-2xs transition-colors hover:border-[#0547D4] hover:bg-blue-50/50 hover:text-[#0547D4]';
    const removeBtnClass =
        'inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 transition-colors hover:border-red-300 hover:bg-red-50 hover:text-red-600';

    return (
        <div className="space-y-6">
            {/* Sumber Rekrutmen */}
            <div className={sectionCardClass}>
                <h2 className="text-sm font-bold text-[#0B2545]">
                    {isZh ? '招聘来源' : 'Sumber rekrutmen'}
                </h2>
                <div className="grid gap-4 sm:grid-cols-2">
                    <div>
                        <Label
                            htmlFor="prof-sumber"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh
                                ? '您是从哪里了解到本次招聘的？（选填）'
                                : 'Dari mana Anda mengetahui rekrutmen ini? (opsional)'}
                        </Label>
                        <PortalSelect
                            id="prof-sumber"
                            value={data.sumber_rekrutmen}
                            onValueChange={(val) =>
                                setField('sumber_rekrutmen', val)
                            }
                            options={SUMBER_REKRUTMEN_OPTIONS}
                            placeholder={
                                isZh
                                    ? '选择招聘来源'
                                    : 'Pilih sumber rekrutmen'
                            }
                        />
                    </div>
                    {data.sumber_rekrutmen === 'Lainnya/Isi Sendiri' && (
                        <div>
                            <Label
                                htmlFor="prof-sumber-lainnya"
                                className="text-xs font-semibold text-slate-700"
                            >
                                {isZh
                                    ? '请填写其他来源'
                                    : 'Sebutkan sumber lainnya'}
                            </Label>
                            <Input
                                id="prof-sumber-lainnya"
                                value={data.sumber_rekrutmen_lainnya}
                                onChange={(e) =>
                                    setField(
                                        'sumber_rekrutmen_lainnya',
                                        e.target.value,
                                    )
                                }
                                placeholder={
                                    isZh
                                        ? '例如：朋友推荐 / 校园招聘'
                                        : 'Contoh: Referral teman / Job Fair'
                                }
                                className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                            />
                        </div>
                    )}
                </div>
            </div>

            {/* Data Pribadi Tambahan & Ketersediaan */}
            <div className={sectionCardClass}>
                <div>
                    <h2 className="text-sm font-bold text-[#0B2545]">
                        {isZh
                            ? '详细个人信息与入职意向'
                            : 'Data Pribadi Lengkap & Ketersediaan'}
                    </h2>
                    <p className="text-xs text-slate-500">
                        {isZh
                            ? '完善您的个人详细信息、入职时间、倒班与调动意愿。'
                            : 'Lengkapi detail pribadi, kontak darurat, kesediaan kerja, dan aktivitas Anda.'}
                    </p>
                </div>

                <div className="grid gap-4 sm:grid-cols-2">
                    <div>
                        <Label
                            htmlFor="prof-gender"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '性别' : 'Jenis kelamin'}
                        </Label>
                        <PortalSelect
                            id="prof-gender"
                            value={data.jenis_kelamin}
                            onValueChange={(val) =>
                                setField('jenis_kelamin', val)
                            }
                            options={[
                                {
                                    value: 'Laki-laki',
                                    label: isZh
                                        ? '男 (Laki-laki)'
                                        : 'Laki-laki',
                                },
                                {
                                    value: 'Perempuan',
                                    label: isZh
                                        ? '女 (Perempuan)'
                                        : 'Perempuan',
                                },
                            ]}
                            placeholder={isZh ? '请选择' : 'Pilih'}
                        />
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-dob"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '出生日期' : 'Tanggal lahir'}
                        </Label>
                        <Input
                            id="prof-dob"
                            type="date"
                            value={data.tanggal_lahir}
                            onChange={(e) =>
                                setField('tanggal_lahir', e.target.value)
                            }
                            className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                        />
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-pob"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '出生地' : 'Tempat lahir'}
                        </Label>
                        <Input
                            id="prof-pob"
                            value={data.tempat_lahir}
                            onChange={(e) =>
                                setField('tempat_lahir', e.target.value)
                            }
                            placeholder={isZh ? '例如：Demak' : 'Contoh: Demak'}
                            className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                        />
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-marital"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '婚姻状况' : 'Status pernikahan'}
                        </Label>
                        <PortalSelect
                            id="prof-marital"
                            value={data.status_pernikahan}
                            onValueChange={(val) =>
                                setField('status_pernikahan', val)
                            }
                            options={[
                                'Belum Menikah',
                                'Menikah',
                                'Cerai Hidup',
                                'Cerai Mati',
                            ]}
                            placeholder={
                                isZh
                                    ? '选择婚姻状况'
                                    : 'Pilih status pernikahan'
                            }
                        />
                    </div>
                    <div className="sm:col-span-2">
                        <div className="space-y-2.5 rounded-2xl border border-white/80 bg-white/50 p-3.5">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh
                                            ? '紧急联系人（可添加多位）'
                                            : 'Kontak Darurat (Bisa Tambah Lebih Dari 1)'}
                                    </Label>
                                    <p className="text-[11px] text-slate-500">
                                        {isZh
                                            ? '填写紧急情况下可联系的家人或亲属。'
                                            : 'Isi nama, hubungan, dan nomor telepon keluarga/kerabat yang dapat dihubungi.'}
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() =>
                                        updateEmergencyRows([
                                            ...emergencyRows,
                                            {
                                                nama: '',
                                                hubungan: '',
                                                no_hp: '',
                                            },
                                        ])
                                    }
                                    className="inline-flex cursor-pointer items-center gap-1 rounded-xl border border-blue-200 bg-blue-50/80 px-3 py-1.5 text-xs font-semibold text-[#0547D4] transition hover:bg-blue-100"
                                >
                                    <Plus className="size-3.5" />
                                    {isZh
                                        ? '添加联系人'
                                        : 'Tambah Kontak Darurat'}
                                </button>
                            </div>

                            <div className="space-y-2.5">
                                {emergencyRows.map((contact, idx) => (
                                    <div
                                        key={idx}
                                        className="grid gap-2.5 rounded-xl border border-white/90 bg-white/75 p-3 shadow-2xs sm:grid-cols-12"
                                    >
                                        <div className="sm:col-span-4">
                                            <Label className="text-[11px] font-semibold text-slate-600">
                                                {isZh
                                                    ? '姓名'
                                                    : 'Nama Kontak'}
                                            </Label>
                                            <Input
                                                value={contact.nama}
                                                onChange={(e) => {
                                                    const next = [
                                                        ...emergencyRows,
                                                    ];
                                                    next[idx] = {
                                                        ...contact,
                                                        nama: e.target.value,
                                                    };
                                                    updateEmergencyRows(next);
                                                }}
                                                placeholder="Contoh: Budi Santoso"
                                                className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                            />
                                        </div>
                                        <div className="sm:col-span-4">
                                            <Label className="text-[11px] font-semibold text-slate-600">
                                                {isZh
                                                    ? '关系'
                                                    : 'Hubungan'}
                                            </Label>
                                            <PortalSelect
                                                value={contact.hubungan}
                                                onValueChange={(val) => {
                                                    const next = [
                                                        ...emergencyRows,
                                                    ];
                                                    next[idx] = {
                                                        ...contact,
                                                        hubungan: val,
                                                    };
                                                    updateEmergencyRows(next);
                                                }}
                                                options={
                                                    HUBUNGAN_DARURAT_OPTIONS
                                                }
                                                placeholder="Pilih hubungan"
                                                triggerClassName="mt-1 h-9"
                                            />
                                        </div>
                                        <div className="sm:col-span-3">
                                            <Label className="text-[11px] font-semibold text-slate-600">
                                                {isZh
                                                    ? '电话'
                                                    : 'No. HP / Telp'}
                                            </Label>
                                            <Input
                                                type="tel"
                                                inputMode="numeric"
                                                maxLength={13}
                                                value={contact.no_hp}
                                                onChange={(e) => {
                                                    const next = [
                                                        ...emergencyRows,
                                                    ];
                                                    next[idx] = {
                                                        ...contact,
                                                        no_hp: e.target.value
                                                            .replace(/\D/g, '')
                                                            .slice(0, 13),
                                                    };
                                                    updateEmergencyRows(next);
                                                }}
                                                placeholder="0812xxxxxxxx"
                                                className={`mt-1 h-9 rounded-xl font-mono ${GLASS_INPUT}`}
                                            />
                                        </div>
                                        <div className="flex items-end justify-end sm:col-span-1">
                                            {emergencyRows.length > 1 && (
                                                <button
                                                    type="button"
                                                    title="Hapus kontak"
                                                    onClick={() =>
                                                        updateEmergencyRows(
                                                            emergencyRows.filter(
                                                                (_, i) =>
                                                                    i !== idx,
                                                            ),
                                                        )
                                                    }
                                                    className="inline-flex size-9 cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-rose-50/80 text-rose-600 transition hover:bg-rose-100"
                                                >
                                                    <Trash2 className="size-4" />
                                                </button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-start-avail"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '可到岗时间' : 'Ketersediaan mulai bekerja'}
                        </Label>
                        <PortalSelect
                            id="prof-start-avail"
                            value={data.ketersediaan_mulai_bekerja}
                            onValueChange={(val) =>
                                setField('ketersediaan_mulai_bekerja', val)
                            }
                            options={KETERSEDIAAN_MULAI_OPTIONS}
                            placeholder={isZh ? '选择答案' : 'Pilih jawaban'}
                        />
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-shift"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '是否接受倒班' : 'Kesediaan kerja shift'}
                        </Label>
                        <PortalSelect
                            id="prof-shift"
                            value={data.kesediaan_kerja_shift}
                            onValueChange={(val) =>
                                setField('kesediaan_kerja_shift', val)
                            }
                            options={KESEDIAAN_SHIFT_OPTIONS}
                            placeholder={isZh ? '选择答案' : 'Pilih jawaban'}
                        />
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-relokasi"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '是否接受外派/调动' : 'Ketersediaan relokasi'}
                        </Label>
                        <PortalSelect
                            id="prof-relokasi"
                            value={data.ketersediaan_relokasi}
                            onValueChange={(val) =>
                                setField('ketersediaan_relokasi', val)
                            }
                            options={KETERSEDIAAN_RELOKASI_OPTIONS}
                            placeholder={isZh ? '选择答案' : 'Pilih jawaban'}
                        />
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-sim"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '驾驶证 SIM（选填）' : 'SIM (opsional)'}
                        </Label>
                        <Input
                            id="prof-sim"
                            value={data.sim}
                            onChange={(e) => setField('sim', e.target.value)}
                            placeholder="SIM A / SIM C / SIM B1"
                            className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                        />
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-org"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '组织经历' : 'Organisasi'}
                        </Label>
                        <Input
                            id="prof-org"
                            value={data.organisasi}
                            onChange={(e) =>
                                setField('organisasi', e.target.value)
                            }
                            placeholder={
                                isZh
                                    ? '曾参与的社团或组织'
                                    : 'Pengalaman organisasi (jika ada)'
                            }
                            className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                        />
                    </div>
                    <div>
                        <Label
                            htmlFor="prof-prestasi"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '获奖与荣誉' : 'Prestasi'}
                        </Label>
                        <Input
                            id="prof-prestasi"
                            value={data.prestasi}
                            onChange={(e) =>
                                setField('prestasi', e.target.value)
                            }
                            placeholder={
                                isZh
                                    ? '所获奖项或荣誉'
                                    : 'Penghargaan / prestasi (jika ada)'
                            }
                            className={`mt-1.5 h-10 rounded-xl ${GLASS_INPUT}`}
                        />
                    </div>
                    <div className="sm:col-span-2">
                        <Label
                            htmlFor="prof-proyek"
                            className="text-xs font-semibold text-slate-700"
                        >
                            {isZh ? '项目经验' : 'Pengalaman proyek'}
                        </Label>
                        <textarea
                            id="prof-proyek"
                            value={data.pengalaman_proyek}
                            onChange={(e) =>
                                setField('pengalaman_proyek', e.target.value)
                            }
                            placeholder={
                                isZh
                                    ? '简述您曾参与的重要项目...'
                                    : 'Uraikan pengalaman proyek yang pernah dikerjakan (jika ada)...'
                            }
                            className={`mt-1.5 min-h-[72px] w-full rounded-xl border px-3 py-2 text-sm focus:outline-none ${GLASS_INPUT}`}
                        />
                    </div>
                </div>
            </div>

            {/* Alamat sesuai KTP */}
            <div className={sectionCardClass}>
                <div>
                    <h2 className="text-sm font-bold text-[#0B2545]">
                        {isZh ? '身份证地址 (KTP)' : 'Alamat sesuai KTP'}
                    </h2>
                    <p className="text-xs text-slate-500">
                        {isZh
                            ? '如有，请填写您的身份证地址。'
                            : 'Isi alamat jika tersedia.'}
                    </p>
                </div>
                <AddressFieldset
                    prefix="ktp"
                    value={data.alamat_ktp}
                    onChange={handleKtpChange}
                    isZh={isZh}
                />
            </div>

            {/* Alamat domisili */}
            <div className={sectionCardClass}>
                <h2 className="text-sm font-bold text-[#0B2545]">
                    {isZh ? '现居住地址 (Domisili)' : 'Alamat domisili'}
                </h2>

                <label
                    htmlFor="prof-dom-same-ktp"
                    className="flex cursor-pointer items-start gap-2.5 text-sm font-medium text-slate-800"
                >
                    <input
                        id="prof-dom-same-ktp"
                        type="checkbox"
                        checked={data.domisili_sama_ktp}
                        onChange={(e) =>
                            handleToggleSameAsKtp(e.target.checked)
                        }
                        className="mt-0.5 size-4 rounded border-slate-300 text-[#0547D4] focus:ring-[#0547D4]"
                    />
                    <span>
                        <span className="block font-semibold text-slate-900">
                            {isZh
                                ? '与身份证地址相同'
                                : 'Sama dengan alamat KTP'}
                        </span>
                        <span className="block text-xs font-normal text-slate-500">
                            {isZh
                                ? '地址将自动同步身份证地址，并随身份证地址更新。'
                                : 'Alamat disalin dari KTP dan mengikuti perubahan alamat KTP.'}
                        </span>
                    </span>
                </label>

                {data.domisili_sama_ktp ? (
                    <div className="rounded-xl border border-slate-200/80 bg-slate-50/90 px-4 py-3 text-xs text-slate-600">
                        {ktpSummary ? (
                            <p className="font-medium text-slate-700">
                                {ktpSummary}
                            </p>
                        ) : (
                            <p>
                                {isZh
                                    ? '请先在上方填写身份证地址，现居地将自动同步。'
                                    : 'Lengkapi alamat KTP di atas. Domisili akan terisi otomatis.'}
                            </p>
                        )}
                    </div>
                ) : (
                    <AddressFieldset
                        prefix="domisili"
                        value={data.alamat_domisili}
                        onChange={handleDomisiliChange}
                        isZh={isZh}
                    />
                )}
            </div>

            {/* Riwayat Pendidikan */}
            <div className={sectionCardClass}>
                <h2 className="text-sm font-bold text-[#0B2545]">
                    {isZh ? '教育背景' : 'Riwayat pendidikan'}
                </h2>

                <div className="space-y-4">
                    {data.riwayat_pendidikan.map((item, idx) => (
                        <div
                            key={`edu-${idx}`}
                            className="space-y-3 rounded-xl border border-slate-200/90 bg-white/90 p-4"
                        >
                            <div className="flex items-center justify-between">
                                <span className="text-xs font-bold text-[#0B2545]">
                                    {isZh
                                        ? `教育经历 ${idx + 1}`
                                        : `Riwayat pendidikan ${idx + 1}`}
                                </span>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setField(
                                            'riwayat_pendidikan',
                                            data.riwayat_pendidikan.filter(
                                                (_, i) => i !== idx,
                                            ),
                                        )
                                    }
                                    className={removeBtnClass}
                                >
                                    <Trash2 className="size-3.5" />
                                    {isZh ? '删除此条' : 'Hapus entri'}
                                </button>
                            </div>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh ? '学历层次' : 'Tingkat'}
                                    </Label>
                                    <Input
                                        value={item.tingkat}
                                        onChange={(e) => {
                                            const next = [
                                                ...data.riwayat_pendidikan,
                                            ];
                                            next[idx] = {
                                                ...item,
                                                tingkat: e.target.value,
                                            };
                                            setField(
                                                'riwayat_pendidikan',
                                                next,
                                            );
                                        }}
                                        placeholder="SMA / SMK / D3 / S1"
                                        className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                    />
                                </div>
                                <div>
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh ? '学校 / 机构' : 'Institusi'}
                                    </Label>
                                    <Input
                                        value={item.institusi}
                                        onChange={(e) => {
                                            const next = [
                                                ...data.riwayat_pendidikan,
                                            ];
                                            next[idx] = {
                                                ...item,
                                                institusi: e.target.value,
                                            };
                                            setField(
                                                'riwayat_pendidikan',
                                                next,
                                            );
                                        }}
                                        placeholder="Nama sekolah / universitas"
                                        className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                    />
                                </div>
                                <div>
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh ? '专业' : 'Jurusan'}
                                    </Label>
                                    <Input
                                        value={item.jurusan}
                                        onChange={(e) => {
                                            const next = [
                                                ...data.riwayat_pendidikan,
                                            ];
                                            next[idx] = {
                                                ...item,
                                                jurusan: e.target.value,
                                            };
                                            setField(
                                                'riwayat_pendidikan',
                                                next,
                                            );
                                        }}
                                        placeholder="Teknik Mesin / Akuntansi / IPA"
                                        className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                    />
                                </div>
                                <div>
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh ? '成绩 / GPA' : 'Nilai'}
                                    </Label>
                                    <Input
                                        value={item.nilai}
                                        onChange={(e) => {
                                            const next = [
                                                ...data.riwayat_pendidikan,
                                            ];
                                            next[idx] = {
                                                ...item,
                                                nilai: e.target.value,
                                            };
                                            setField(
                                                'riwayat_pendidikan',
                                                next,
                                            );
                                        }}
                                        placeholder="Contoh: 3.55 / 88.5"
                                        className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                    />
                                </div>
                                <div>
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh ? '开始年份' : 'Tahun mulai'}
                                    </Label>
                                    <Input
                                        value={item.tahun_mulai}
                                        onChange={(e) => {
                                            const next = [
                                                ...data.riwayat_pendidikan,
                                            ];
                                            next[idx] = {
                                                ...item,
                                                tahun_mulai: e.target.value,
                                            };
                                            setField(
                                                'riwayat_pendidikan',
                                                next,
                                            );
                                        }}
                                        placeholder="2018"
                                        className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                    />
                                </div>
                                <div>
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh ? '毕业年份' : 'Tahun selesai'}
                                    </Label>
                                    <Input
                                        value={item.tahun_selesai}
                                        onChange={(e) => {
                                            const next = [
                                                ...data.riwayat_pendidikan,
                                            ];
                                            next[idx] = {
                                                ...item,
                                                tahun_selesai: e.target.value,
                                            };
                                            setField(
                                                'riwayat_pendidikan',
                                                next,
                                            );
                                        }}
                                        placeholder="2021"
                                        className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                    />
                                </div>
                                <div className="sm:col-span-2">
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh ? '备注' : 'Keterangan'}
                                    </Label>
                                    <Input
                                        value={item.keterangan}
                                        onChange={(e) => {
                                            const next = [
                                                ...data.riwayat_pendidikan,
                                            ];
                                            next[idx] = {
                                                ...item,
                                                keterangan: e.target.value,
                                            };
                                            setField(
                                                'riwayat_pendidikan',
                                                next,
                                            );
                                        }}
                                        placeholder="Lulus / Cum Laude / Masih kuliah"
                                        className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                    />
                                </div>
                            </div>
                        </div>
                    ))}
                </div>

                <button
                    type="button"
                    onClick={() =>
                        setField('riwayat_pendidikan', [
                            ...data.riwayat_pendidikan,
                            {
                                tingkat: '',
                                institusi: '',
                                jurusan: '',
                                tahun_mulai: '',
                                tahun_selesai: '',
                                nilai: '',
                                keterangan: '',
                            },
                        ])
                    }
                    className={addBtnClass}
                >
                    <Plus className="size-3.5" />
                    {isZh ? '添加教育经历' : 'Tambah riwayat pendidikan'}
                </button>
            </div>

            {/* Riwayat Pekerjaan */}
            <div className={sectionCardClass}>
                <h2 className="text-sm font-bold text-[#0B2545]">
                    {isZh ? '工作经历' : 'Riwayat pekerjaan'}
                </h2>

                {data.riwayat_pekerjaan.length > 0 && (
                    <div className="space-y-4">
                        {data.riwayat_pekerjaan.map((item, idx) => (
                            <div
                                key={`work-${idx}`}
                                className="space-y-3 rounded-xl border border-slate-200/90 bg-white/90 p-4"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-bold text-[#0B2545]">
                                        {isZh
                                            ? `工作经历 ${idx + 1}`
                                            : `Riwayat pekerjaan ${idx + 1}`}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setField(
                                                'riwayat_pekerjaan',
                                                data.riwayat_pekerjaan.filter(
                                                    (_, i) => i !== idx,
                                                ),
                                            )
                                        }
                                        className={removeBtnClass}
                                    >
                                        <Trash2 className="size-3.5" />
                                        {isZh ? '删除此条' : 'Hapus entri'}
                                    </button>
                                </div>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '公司名称' : 'Perusahaan'}
                                        </Label>
                                        <Input
                                            value={item.perusahaan}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.riwayat_pekerjaan,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    perusahaan: e.target.value,
                                                };
                                                setField(
                                                    'riwayat_pekerjaan',
                                                    next,
                                                );
                                            }}
                                            placeholder="Nama perusahaan"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '职位' : 'Posisi'}
                                        </Label>
                                        <Input
                                            value={item.posisi}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.riwayat_pekerjaan,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    posisi: e.target.value,
                                                };
                                                setField(
                                                    'riwayat_pekerjaan',
                                                    next,
                                                );
                                            }}
                                            placeholder="Operator Produksi / Staff QC"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '开始时间' : 'Tahun mulai'}
                                        </Label>
                                        <Input
                                            value={item.tahun_mulai}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.riwayat_pekerjaan,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    tahun_mulai: e.target.value,
                                                };
                                                setField(
                                                    'riwayat_pekerjaan',
                                                    next,
                                                );
                                            }}
                                            placeholder="2022"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '结束时间' : 'Tahun selesai'}
                                        </Label>
                                        <Input
                                            value={item.tahun_selesai}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.riwayat_pekerjaan,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    tahun_selesai:
                                                        e.target.value,
                                                };
                                                setField(
                                                    'riwayat_pekerjaan',
                                                    next,
                                                );
                                            }}
                                            placeholder="2024 / Sekarang"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh
                                                ? '工作职责描述'
                                                : 'Deskripsi pekerjaan'}
                                        </Label>
                                        <Input
                                            value={item.deskripsi}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.riwayat_pekerjaan,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    deskripsi: e.target.value,
                                                };
                                                setField(
                                                    'riwayat_pekerjaan',
                                                    next,
                                                );
                                            }}
                                            placeholder="Tugas & pencapaian utama"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                <button
                    type="button"
                    onClick={() =>
                        setField('riwayat_pekerjaan', [
                            ...data.riwayat_pekerjaan,
                            {
                                perusahaan: '',
                                posisi: '',
                                tahun_mulai: '',
                                tahun_selesai: '',
                                deskripsi: '',
                            },
                        ])
                    }
                    className={addBtnClass}
                >
                    <Plus className="size-3.5" />
                    {isZh ? '添加工作经历' : 'Tambah riwayat pekerjaan'}
                </button>
            </div>

            {/* Keahlian */}
            <div className={sectionCardClass}>
                <h2 className="text-sm font-bold text-[#0B2545]">
                    {isZh ? '专业技能' : 'Keahlian'}
                </h2>

                {data.keahlian.length > 0 && (
                    <div className="space-y-3">
                        {data.keahlian.map((item, idx) => (
                            <div
                                key={`skill-${idx}`}
                                className="space-y-3 rounded-xl border border-slate-200/90 bg-white/90 p-4"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-bold text-[#0B2545]">
                                        {isZh
                                            ? `技能 ${idx + 1}`
                                            : `Keahlian ${idx + 1}`}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setField(
                                                'keahlian',
                                                data.keahlian.filter(
                                                    (_, i) => i !== idx,
                                                ),
                                            )
                                        }
                                        className={removeBtnClass}
                                    >
                                        <Trash2 className="size-3.5" />
                                        {isZh ? '删除' : 'Hapus entri'}
                                    </button>
                                </div>
                                <div className="grid gap-3 sm:grid-cols-3">
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '技能名称' : 'Nama keahlian'}
                                        </Label>
                                        <Input
                                            value={item.nama}
                                            onChange={(e) => {
                                                const next = [...data.keahlian];
                                                next[idx] = {
                                                    ...item,
                                                    nama: e.target.value,
                                                };
                                                setField('keahlian', next);
                                            }}
                                            placeholder="Microsoft Excel / CNC / Quality Control"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '熟练程度' : 'Tingkat'}
                                        </Label>
                                        <PortalSelect
                                            value={item.tingkat}
                                            onValueChange={(val) => {
                                                const next = [...data.keahlian];
                                                next[idx] = {
                                                    ...item,
                                                    tingkat: val,
                                                };
                                                setField('keahlian', next);
                                            }}
                                            options={[
                                                'Dasar',
                                                'Menengah',
                                                'Mahir',
                                                'Ahli',
                                            ]}
                                            placeholder={
                                                isZh ? '选择等级' : 'Pilih'
                                            }
                                            triggerClassName="mt-1 h-9"
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '备注' : 'Keterangan'}
                                        </Label>
                                        <Input
                                            value={item.keterangan}
                                            onChange={(e) => {
                                                const next = [...data.keahlian];
                                                next[idx] = {
                                                    ...item,
                                                    keterangan: e.target.value,
                                                };
                                                setField('keahlian', next);
                                            }}
                                            placeholder="Opsional"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <SectionAttachmentField
                                        inputId={`skill-file-${idx}`}
                                        label={
                                            item.nama
                                                ? `Keahlian — ${item.nama}`
                                                : `Lampiran Keahlian ${idx + 1}`
                                        }
                                        item={item}
                                        isZh={isZh}
                                        compressImage={compressImage}
                                        onPreviewLocal={onPreviewLocal}
                                        onPreviewSaved={onPreviewSaved}
                                        onSelectFile={(file) => {
                                            const next = [...data.keahlian];
                                            next[idx] = {
                                                ...item,
                                                _file: file,
                                                remove_file: false,
                                            };
                                            setField('keahlian', next);
                                        }}
                                        onRemoveSaved={() => {
                                            const next = [...data.keahlian];
                                            next[idx] = {
                                                ...item,
                                                _file: null,
                                                remove_file: true,
                                            };
                                            setField('keahlian', next);
                                        }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                <button
                    type="button"
                    onClick={() =>
                        setField('keahlian', [
                            ...data.keahlian,
                            { nama: '', tingkat: '', keterangan: '' },
                        ])
                    }
                    className={addBtnClass}
                >
                    <Plus className="size-3.5" />
                    {isZh ? '添加技能' : 'Tambah keahlian'}
                </button>
            </div>

            {/* Bahasa */}
            <div className={sectionCardClass}>
                <h2 className="text-sm font-bold text-[#0B2545]">
                    {isZh ? '语言能力' : 'Bahasa'}
                </h2>

                {data.bahasa.length > 0 && (
                    <div className="space-y-3">
                        {data.bahasa.map((item, idx) => (
                            <div
                                key={`lang-${idx}`}
                                className="space-y-3 rounded-xl border border-slate-200/90 bg-white/90 p-4"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-bold text-[#0B2545]">
                                        {isZh
                                            ? `语言 ${idx + 1}`
                                            : `Bahasa ${idx + 1}`}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setField(
                                                'bahasa',
                                                data.bahasa.filter(
                                                    (_, i) => i !== idx,
                                                ),
                                            )
                                        }
                                        className={removeBtnClass}
                                    >
                                        <Trash2 className="size-3.5" />
                                        {isZh ? '删除' : 'Hapus entri'}
                                    </button>
                                </div>
                                <div className="grid gap-3 sm:grid-cols-3">
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '语种' : 'Bahasa'}
                                        </Label>
                                        <Input
                                            value={item.bahasa}
                                            onChange={(e) => {
                                                const next = [...data.bahasa];
                                                next[idx] = {
                                                    ...item,
                                                    bahasa: e.target.value,
                                                };
                                                setField('bahasa', next);
                                            }}
                                            placeholder="Indonesia / Inggris / Mandarin"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '掌握程度' : 'Tingkat'}
                                        </Label>
                                        <PortalSelect
                                            value={item.tingkat}
                                            onValueChange={(val) => {
                                                const next = [...data.bahasa];
                                                next[idx] = {
                                                    ...item,
                                                    tingkat: val,
                                                };
                                                setField('bahasa', next);
                                            }}
                                            options={[
                                                'Dasar',
                                                'Menengah / Percakapan',
                                                'Fasih',
                                                'Native',
                                            ]}
                                            placeholder={
                                                isZh ? '选择等级' : 'Pilih'
                                            }
                                            triggerClassName="mt-1 h-9"
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '备注 / 证书' : 'Keterangan'}
                                        </Label>
                                        <Input
                                            value={item.keterangan}
                                            onChange={(e) => {
                                                const next = [...data.bahasa];
                                                next[idx] = {
                                                    ...item,
                                                    keterangan: e.target.value,
                                                };
                                                setField('bahasa', next);
                                            }}
                                            placeholder="TOEFL / HSK (opsional)"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <SectionAttachmentField
                                        inputId={`lang-file-${idx}`}
                                        label={
                                            item.bahasa
                                                ? `Bahasa — ${item.bahasa}`
                                                : `Lampiran Bahasa ${idx + 1}`
                                        }
                                        item={item}
                                        isZh={isZh}
                                        compressImage={compressImage}
                                        onPreviewLocal={onPreviewLocal}
                                        onPreviewSaved={onPreviewSaved}
                                        onSelectFile={(file) => {
                                            const next = [...data.bahasa];
                                            next[idx] = {
                                                ...item,
                                                _file: file,
                                                remove_file: false,
                                            };
                                            setField('bahasa', next);
                                        }}
                                        onRemoveSaved={() => {
                                            const next = [...data.bahasa];
                                            next[idx] = {
                                                ...item,
                                                _file: null,
                                                remove_file: true,
                                            };
                                            setField('bahasa', next);
                                        }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                <button
                    type="button"
                    onClick={() =>
                        setField('bahasa', [
                            ...data.bahasa,
                            { bahasa: '', tingkat: '', keterangan: '' },
                        ])
                    }
                    className={addBtnClass}
                >
                    <Plus className="size-3.5" />
                    {isZh ? '添加语言' : 'Tambah bahasa'}
                </button>
            </div>

            {/* Sertifikasi */}
            <div className={sectionCardClass}>
                <h2 className="text-sm font-bold text-[#0B2545]">
                    {isZh ? '资格证书' : 'Sertifikasi'}
                </h2>

                {data.sertifikasi.length > 0 && (
                    <div className="space-y-3">
                        {data.sertifikasi.map((item, idx) => (
                            <div
                                key={`cert-${idx}`}
                                className="space-y-3 rounded-xl border border-slate-200/90 bg-white/90 p-4"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-bold text-[#0B2545]">
                                        {isZh
                                            ? `证书 ${idx + 1}`
                                            : `Sertifikasi ${idx + 1}`}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setField(
                                                'sertifikasi',
                                                data.sertifikasi.filter(
                                                    (_, i) => i !== idx,
                                                ),
                                            )
                                        }
                                        className={removeBtnClass}
                                    >
                                        <Trash2 className="size-3.5" />
                                        {isZh ? '删除' : 'Hapus entri'}
                                    </button>
                                </div>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh
                                                ? '证书名称'
                                                : 'Nama sertifikasi'}
                                        </Label>
                                        <Input
                                            value={item.nama}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.sertifikasi,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    nama: e.target.value,
                                                };
                                                setField('sertifikasi', next);
                                            }}
                                            placeholder="SIO Forklift / Ahli K3 Umum"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh
                                                ? '颁发机构'
                                                : 'Penerbit / Lembaga'}
                                        </Label>
                                        <Input
                                            value={item.penerbit}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.sertifikasi,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    penerbit: e.target.value,
                                                };
                                                setField('sertifikasi', next);
                                            }}
                                            placeholder="Kemnaker / BNSP"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '年份' : 'Tahun'}
                                        </Label>
                                        <Input
                                            value={item.tahun}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.sertifikasi,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    tahun: e.target.value,
                                                };
                                                setField('sertifikasi', next);
                                            }}
                                            placeholder="2024"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh
                                                ? '证书编号 / 备注'
                                                : 'Keterangan'}
                                        </Label>
                                        <Input
                                            value={item.keterangan}
                                            onChange={(e) => {
                                                const next = [
                                                    ...data.sertifikasi,
                                                ];
                                                next[idx] = {
                                                    ...item,
                                                    keterangan: e.target.value,
                                                };
                                                setField('sertifikasi', next);
                                            }}
                                            placeholder="No. sertifikat / masa berlaku"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <SectionAttachmentField
                                        inputId={`cert-file-${idx}`}
                                        label={
                                            item.nama
                                                ? `Sertifikasi — ${item.nama}`
                                                : `Lampiran Sertifikasi ${idx + 1}`
                                        }
                                        item={item}
                                        isZh={isZh}
                                        compressImage={compressImage}
                                        onPreviewLocal={onPreviewLocal}
                                        onPreviewSaved={onPreviewSaved}
                                        onSelectFile={(file) => {
                                            const next = [...data.sertifikasi];
                                            next[idx] = {
                                                ...item,
                                                _file: file,
                                                remove_file: false,
                                            };
                                            setField('sertifikasi', next);
                                        }}
                                        onRemoveSaved={() => {
                                            const next = [...data.sertifikasi];
                                            next[idx] = {
                                                ...item,
                                                _file: null,
                                                remove_file: true,
                                            };
                                            setField('sertifikasi', next);
                                        }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                <button
                    type="button"
                    onClick={() =>
                        setField('sertifikasi', [
                            ...data.sertifikasi,
                            { nama: '', penerbit: '', tahun: '', keterangan: '' },
                        ])
                    }
                    className={addBtnClass}
                >
                    <Plus className="size-3.5" />
                    {isZh ? '添加证书' : 'Tambah sertifikasi'}
                </button>
            </div>

            {/* Pelatihan */}
            <div className={sectionCardClass}>
                <h2 className="text-sm font-bold text-[#0B2545]">
                    {isZh ? '培训经历' : 'Pelatihan'}
                </h2>

                {data.pelatihan.length > 0 && (
                    <div className="space-y-3">
                        {data.pelatihan.map((item, idx) => (
                            <div
                                key={`train-${idx}`}
                                className="space-y-3 rounded-xl border border-slate-200/90 bg-white/90 p-4"
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-bold text-[#0B2545]">
                                        {isZh
                                            ? `培训 ${idx + 1}`
                                            : `Pelatihan ${idx + 1}`}
                                    </span>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setField(
                                                'pelatihan',
                                                data.pelatihan.filter(
                                                    (_, i) => i !== idx,
                                                ),
                                            )
                                        }
                                        className={removeBtnClass}
                                    >
                                        <Trash2 className="size-3.5" />
                                        {isZh ? '删除' : 'Hapus entri'}
                                    </button>
                                </div>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh
                                                ? '培训名称'
                                                : 'Nama pelatihan'}
                                        </Label>
                                        <Input
                                            value={item.nama}
                                            onChange={(e) => {
                                                const next = [...data.pelatihan];
                                                next[idx] = {
                                                    ...item,
                                                    nama: e.target.value,
                                                };
                                                setField('pelatihan', next);
                                            }}
                                            placeholder="Pelatihan 5S / ISO 9001 / K3"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh
                                                ? '主办机构'
                                                : 'Penyelenggara'}
                                        </Label>
                                        <Input
                                            value={item.penyelenggara}
                                            onChange={(e) => {
                                                const next = [...data.pelatihan];
                                                next[idx] = {
                                                    ...item,
                                                    penyelenggara:
                                                        e.target.value,
                                                };
                                                setField('pelatihan', next);
                                            }}
                                            placeholder="BLK / Lembaga pelatihan"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '年份 / 时长' : 'Tahun'}
                                        </Label>
                                        <Input
                                            value={item.tahun}
                                            onChange={(e) => {
                                                const next = [...data.pelatihan];
                                                next[idx] = {
                                                    ...item,
                                                    tahun: e.target.value,
                                                };
                                                setField('pelatihan', next);
                                            }}
                                            placeholder="2024"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <div>
                                        <Label className="text-xs font-semibold text-slate-700">
                                            {isZh ? '备注' : 'Keterangan'}
                                        </Label>
                                        <Input
                                            value={item.keterangan}
                                            onChange={(e) => {
                                                const next = [...data.pelatihan];
                                                next[idx] = {
                                                    ...item,
                                                    keterangan: e.target.value,
                                                };
                                                setField('pelatihan', next);
                                            }}
                                            placeholder="Opsional"
                                            className={`mt-1 h-9 rounded-xl ${GLASS_INPUT}`}
                                        />
                                    </div>
                                    <SectionAttachmentField
                                        inputId={`train-file-${idx}`}
                                        label={
                                            item.nama
                                                ? `Pelatihan — ${item.nama}`
                                                : `Lampiran Pelatihan ${idx + 1}`
                                        }
                                        item={item}
                                        isZh={isZh}
                                        compressImage={compressImage}
                                        onPreviewLocal={onPreviewLocal}
                                        onPreviewSaved={onPreviewSaved}
                                        onSelectFile={(file) => {
                                            const next = [...data.pelatihan];
                                            next[idx] = {
                                                ...item,
                                                _file: file,
                                                remove_file: false,
                                            };
                                            setField('pelatihan', next);
                                        }}
                                        onRemoveSaved={() => {
                                            const next = [...data.pelatihan];
                                            next[idx] = {
                                                ...item,
                                                _file: null,
                                                remove_file: true,
                                            };
                                            setField('pelatihan', next);
                                        }}
                                    />
                                </div>
                            </div>
                        ))}
                    </div>
                )}

                <button
                    type="button"
                    onClick={() =>
                        setField('pelatihan', [
                            ...data.pelatihan,
                            {
                                nama: '',
                                penyelenggara: '',
                                tahun: '',
                                keterangan: '',
                            },
                        ])
                    }
                    className={addBtnClass}
                >
                    <Plus className="size-3.5" />
                    {isZh ? '添加培训' : 'Tambah pelatihan'}
                </button>
            </div>
        </div>
    );
}

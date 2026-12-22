import React, { useEffect, useState } from 'react';
import {
    Briefcase,
    CheckCircle2,
    Clock,
    ExternalLink,
    Eye,
    FileText,
    GraduationCap,
    Mail,
    MapPin,
    MessageCircle,
    Phone,
    ShieldAlert,
    ShieldCheck,
    User,
} from 'lucide-react';
import DocPreviewModal from './DocPreviewModal';

const STATUS_COLORS = {
    submitted:
        'bg-gray-100 text-gray-700 ring-gray-200 dark:bg-white/10 dark:text-gray-300 dark:ring-white/15',
    screening:
        'bg-primary-50 text-primary-700 ring-primary-200 dark:bg-primary-500/15 dark:text-primary-300 dark:ring-primary-500/30',
    psikotes:
        'bg-amber-50 text-amber-800 ring-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/30',
    interview:
        'bg-indigo-50 text-indigo-700 ring-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-500/30',
    mcu: 'bg-cyan-50 text-cyan-800 ring-cyan-200 dark:bg-cyan-500/15 dark:text-cyan-300 dark:ring-cyan-500/30',
    accepted:
        'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/30',
    rejected:
        'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:ring-rose-500/30',
};

export default function KandidatViewModal({ data }) {
    const isZh = String(data?.locale || '').startsWith('zh');
    const [activeTab, setActiveTab] = useState(data?.default_tab || 'biodata');
    const [previewDoc, setPreviewDoc] = useState(null);
    const [photoError, setPhotoError] = useState(false);

    useEffect(() => {
        if (!previewDoc) return;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                e.stopPropagation();
                setPreviewDoc(null);
            }
        };
        document.addEventListener('keydown', onKeyDown, true);
        return () => document.removeEventListener('keydown', onKeyDown, true);
    }, [previewDoc]);

    const docs = Array.isArray(data?.documents) ? data.documents : [];
    const lamarans = Array.isArray(data?.lamarans) ? data.lamarans : [];
    const uploadedCount = docs.filter((d) => Boolean(d.url)).length;
    const isBlacklisted = Boolean(data?.blacklist);

    const initials = (data?.name || 'K')
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase() || '')
        .join('');

    const tabs = [
        {
            id: 'biodata',
            label: isZh ? '个人资料' : 'Biodata & Pengalaman',
            icon: User,
        },
        {
            id: 'documents',
            label: isZh
                ? `申请文件 (${uploadedCount}/${docs.length})`
                : `Berkas (${uploadedCount}/${docs.length})`,
            icon: FileText,
        },
        {
            id: 'lamarans',
            label: isZh
                ? `应聘记录 (${lamarans.length})`
                : `Riwayat Lamaran (${lamarans.length})`,
            icon: Briefcase,
        },
    ];

    return (
        <div className="space-y-4 text-gray-800 dark:text-gray-100">
            {/* Header Profile Card */}
            <div className="flex flex-col gap-4 rounded-2xl border border-gray-200/90 bg-gradient-to-br from-gray-50 to-white p-4 sm:flex-row sm:items-center sm:justify-between dark:border-white/10 dark:from-gray-800/70 dark:to-gray-900">
                <div className="flex min-w-0 items-center gap-3.5">
                    {data?.photo_url && !photoError ? (
                        <img
                            src={data.photo_url}
                            alt={data.name}
                            onError={() => setPhotoError(true)}
                            className="size-14 shrink-0 rounded-2xl border border-gray-200 object-cover shadow-xs dark:border-white/15"
                        />
                    ) : (
                        <div className="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-primary-600 to-indigo-600 text-base font-bold text-white shadow-xs">
                            {initials || 'K'}
                        </div>
                    )}
                    <div className="min-w-0">
                        <div className="flex flex-wrap items-center gap-2">
                            <h3 className="truncate text-base font-bold text-gray-900 dark:text-white">
                                {data?.name || '-'}
                            </h3>
                            <span
                                className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset ${
                                    isBlacklisted
                                        ? 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:ring-rose-500/30'
                                        : 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/30'
                                }`}
                            >
                                {isBlacklisted ? (
                                    <ShieldAlert className="size-3" />
                                ) : (
                                    <ShieldCheck className="size-3" />
                                )}
                                {isBlacklisted
                                    ? isZh
                                        ? '黑名单'
                                        : 'Blacklist'
                                    : isZh
                                      ? '正常'
                                      : 'Normal'}
                            </span>
                        </div>
                        <div className="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                            <span className="font-mono font-semibold text-gray-700 dark:text-gray-300">
                                NIK: {data?.nik || '-'}
                            </span>
                            {data?.email && (
                                <span className="inline-flex items-center gap-1 truncate">
                                    <Mail className="size-3" />
                                    {data.email}
                                </span>
                            )}
                        </div>
                    </div>
                </div>

                {data?.wa_url && (
                    <a
                        href={data.wa_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        className="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-2xs transition hover:bg-emerald-700"
                    >
                        <MessageCircle className="size-3.5" />
                        <span>{isZh ? '联系 WhatsApp' : 'Hubungi WA'}</span>
                    </a>
                )}
            </div>

            {isBlacklisted && (
                <div className="flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50/80 px-3.5 py-2.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">
                    <ShieldAlert className="mt-0.5 size-4 shrink-0 text-rose-600" />
                    <div>
                        <p className="font-bold">
                            {isZh ? '黑名单原因：' : 'Status Blacklist Aktif:'}{' '}
                            {data.blacklist.kategori} ({data.blacklist.tipe})
                        </p>
                        {data.blacklist.alasan && (
                            <p className="mt-0.5 opacity-90">
                                {data.blacklist.alasan}
                            </p>
                        )}
                    </div>
                </div>
            )}

            {data?.verifikasi && (
                <div
                    className={`flex flex-col gap-1.5 rounded-xl border px-3.5 py-2.5 text-xs ${
                        data.verifikasi.status === 'verified'
                            ? 'border-emerald-200 bg-emerald-50/80 text-emerald-900 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-200'
                            : data.verifikasi.status === 'revisi'
                              ? 'border-rose-200 bg-rose-50/80 text-rose-900 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200'
                              : 'border-amber-200 bg-amber-50/80 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200'
                    }`}
                >
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className="font-bold">
                            {isZh ? 'HR 审核状态：' : 'Status Verifikasi HR: '}
                            {data.verifikasi.status_label}
                        </span>
                        {data.verifikasi.submitted_at && (
                            <span className="font-mono text-[11px] opacity-80">
                                {isZh ? '提交时间：' : 'Dikirim: '}
                                {data.verifikasi.submitted_at}
                            </span>
                        )}
                    </div>
                    {data.verifikasi.catatan_hr && (
                        <p className="whitespace-pre-line opacity-90">
                            <strong>{isZh ? 'HR 备注：' : 'Catatan HR: '}</strong>
                            {data.verifikasi.catatan_hr}
                        </p>
                    )}
                </div>
            )}

            {/* Segmented Tab Switcher */}
            <div className="flex flex-wrap gap-1.5 rounded-xl bg-gray-100 p-1 dark:bg-gray-800">
                {tabs.map((tab) => {
                    const Icon = tab.icon;
                    const active = activeTab === tab.id;
                    return (
                        <button
                            key={tab.id}
                            type="button"
                            onClick={() => setActiveTab(tab.id)}
                            className={`inline-flex flex-1 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold transition ${
                                active
                                    ? 'bg-white text-primary-600 shadow-2xs dark:bg-gray-900 dark:text-primary-400'
                                    : 'text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white'
                            }`}
                        >
                            <Icon className="size-3.5 shrink-0" />
                            <span>{tab.label}</span>
                        </button>
                    );
                })}
            </div>

            {/* TAB 1: BIODATA */}
            {activeTab === 'biodata' && (
                <div className="space-y-3">
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <InfoTile
                            icon={Phone}
                            label={isZh ? '手机号 / WhatsApp' : 'No. HP / WhatsApp'}
                            value={data?.no_hp || '-'}
                        />
                        <InfoTile
                            icon={MapPin}
                            label={isZh ? '现居地' : 'Domisili'}
                            value={data?.domisili || '-'}
                        />
                        <InfoTile
                            icon={GraduationCap}
                            label={isZh ? '最高学历' : 'Pendidikan Terakhir'}
                            value={data?.pendidikan || '-'}
                        />
                        <InfoTile
                            icon={Clock}
                            label={isZh ? '注册时间' : 'Terdaftar Sejak'}
                            value={data?.created_at || '-'}
                        />
                    </div>

                    <div className="rounded-xl border border-gray-200/80 bg-white p-3.5 dark:border-white/10 dark:bg-gray-900">
                        <p className="text-[11px] font-bold tracking-wider text-gray-400 uppercase">
                            {isZh ? '工作经历' : 'Pengalaman Kerja'}
                        </p>
                        <p className="mt-1.5 text-xs leading-relaxed whitespace-pre-line text-gray-700 dark:text-gray-300">
                            {data?.pengalaman ||
                                (isZh ? '暂无填写工作经历。' : 'Belum diisi.')}
                        </p>
                    </div>

                    {data?.keterangan_berkas && (
                        <div className="rounded-xl border border-gray-200/80 bg-white p-3.5 dark:border-white/10 dark:bg-gray-900">
                            <p className="text-[11px] font-bold tracking-wider text-gray-400 uppercase">
                                {isZh
                                    ? '候选人备注'
                                    : 'Catatan Berkas Kandidat'}
                            </p>
                            <p className="mt-1.5 text-xs leading-relaxed whitespace-pre-line text-gray-700 dark:text-gray-300">
                                {data.keterangan_berkas}
                            </p>
                        </div>
                    )}
                </div>
            )}

            {/* TAB 2: DOCUMENTS */}
            {activeTab === 'documents' && (
                <div className="space-y-3">
                    <div className="rounded-xl border border-gray-200/80 bg-gray-50/70 p-3 dark:border-white/10 dark:bg-gray-800/50">
                        <div className="flex items-center justify-between text-xs">
                            <span className="font-semibold text-gray-700 dark:text-gray-200">
                                {isZh ? '文件完整度' : 'Kelengkapan Berkas'}
                            </span>
                            <span className="font-mono font-bold text-primary-600 dark:text-primary-400">
                                {uploadedCount}/{docs.length}
                            </span>
                        </div>
                        <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                            <div
                                className="h-full rounded-full bg-primary-600 transition-all"
                                style={{
                                    width: `${docs.length ? Math.round((uploadedCount / docs.length) * 100) : 0}%`,
                                }}
                            />
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        {docs.map((doc) => {
                            const hasFile = Boolean(doc.url);
                            const isMissing = hasFile && doc.exists === false;
                            return (
                                <div
                                    key={doc.key}
                                    className={`flex items-center justify-between gap-2 rounded-xl border p-3 ${
                                        isMissing
                                            ? 'border-dashed border-amber-300 bg-amber-50/50 dark:border-amber-500/35 dark:bg-amber-500/10'
                                            : hasFile
                                              ? 'border-emerald-200/80 bg-emerald-50/40 dark:border-emerald-500/20 dark:bg-emerald-500/5'
                                              : 'border-gray-200/80 bg-gray-50/50 dark:border-white/10 dark:bg-gray-800/30'
                                    }`}
                                >
                                    <div className="flex min-w-0 items-center gap-2.5">
                                        <span
                                            className={`flex size-8 shrink-0 items-center justify-center rounded-lg ${
                                                isMissing
                                                    ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300'
                                                    : hasFile
                                                      ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300'
                                                      : 'bg-gray-200/70 text-gray-400 dark:bg-gray-700'
                                            }`}
                                        >
                                            {isMissing ? (
                                                <ShieldAlert className="size-4" />
                                            ) : hasFile ? (
                                                <CheckCircle2 className="size-4" />
                                            ) : (
                                                <FileText className="size-4" />
                                            )}
                                        </span>
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-semibold text-gray-900 dark:text-white">
                                                {doc.label}
                                            </p>
                                            <p
                                                className={`text-[11px] ${
                                                    isMissing
                                                        ? 'font-medium text-amber-700 dark:text-amber-300'
                                                        : 'text-gray-500 dark:text-gray-400'
                                                }`}
                                            >
                                                {isMissing
                                                    ? isZh
                                                        ? '服务器中未找到文件'
                                                        : 'File hilang di server'
                                                    : hasFile
                                                      ? isZh
                                                          ? '已上传'
                                                          : 'Tersedia'
                                                      : isZh
                                                        ? '未上传'
                                                        : 'Belum diunggah'}
                                            </p>
                                        </div>
                                    </div>

                                    {hasFile && (
                                        <div className="flex shrink-0 items-center gap-1">
                                            <button
                                                type="button"
                                                onClick={() => setPreviewDoc(doc)}
                                                title={
                                                    isZh ? '预览' : 'Pratinjau'
                                                }
                                                className="flex size-7 cursor-pointer items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:border-primary-500 hover:text-primary-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300"
                                            >
                                                <Eye className="size-3.5" />
                                            </button>
                                            <a
                                                href={doc.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title={
                                                    isZh
                                                        ? '新标签页打开'
                                                        : 'Buka Tab Baru'
                                                }
                                                className="flex size-7 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:border-primary-500 hover:text-primary-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300"
                                            >
                                                <ExternalLink className="size-3.5" />
                                            </a>
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>

                    <DocPreviewModal
                        doc={previewDoc}
                        onClose={() => setPreviewDoc(null)}
                        isZh={isZh}
                    />
                </div>
            )}

            {/* TAB 3: LAMARANS */}
            {activeTab === 'lamarans' && (
                <div className="space-y-2.5">
                    {lamarans.length === 0 ? (
                        <p className="rounded-xl border border-dashed border-gray-200 py-8 text-center text-xs text-gray-400 dark:border-white/10">
                            {isZh
                                ? '暂无应聘记录。'
                                : 'Belum ada riwayat lamaran.'}
                        </p>
                    ) : (
                        lamarans.map((lam) => {
                            const badgeClass =
                                STATUS_COLORS[lam.status] ||
                                STATUS_COLORS.submitted;
                            return (
                                <div
                                    key={lam.id}
                                    className="flex flex-col gap-2 rounded-xl border border-gray-200/80 bg-white p-3.5 dark:border-white/10 dark:bg-gray-900"
                                >
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <span className="font-mono text-[11px] font-semibold text-primary-600 dark:text-primary-400">
                                                {lam.kode_registrasi}
                                            </span>
                                            <h4 className="text-sm font-bold text-gray-900 dark:text-white">
                                                {lam.posisi}
                                            </h4>
                                        </div>
                                        <span
                                            className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1 ring-inset ${badgeClass}`}
                                        >
                                            {lam.status_label}
                                        </span>
                                    </div>
                                    <p className="text-[11px] text-gray-500 dark:text-gray-400">
                                        {lam.created_at}
                                    </p>
                                    {lam.catatan_hr && (
                                        <p className="rounded-lg bg-gray-50 px-2.5 py-1.5 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                            <strong>HR:</strong> {lam.catatan_hr}
                                        </p>
                                    )}
                                </div>
                            );
                        })
                    )}
                </div>
            )}
        </div>
    );
}

function InfoTile({ icon: Icon, label, value }) {
    return (
        <div className="flex items-start gap-2.5 rounded-xl border border-gray-200/80 bg-white p-3 dark:border-white/10 dark:bg-gray-900">
            <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                <Icon className="size-4" />
            </span>
            <div className="min-w-0">
                <p className="text-[11px] font-medium text-gray-500 dark:text-gray-400">
                    {label}
                </p>
                <p className="mt-0.5 truncate text-xs font-semibold text-gray-900 dark:text-white">
                    {value}
                </p>
            </div>
        </div>
    );
}

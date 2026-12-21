import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import {
    BadgeCheck,
    Check,
    Copy,
    ExternalLink,
    Eye,
    FileText,
    GraduationCap,
    IdCard,
    Mail,
    MapPin,
    Phone,
    User,
    X,
} from 'lucide-react';

const STATUS_BADGE = {
    accepted: 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300',
    offering: 'bg-indigo-50 text-indigo-700 ring-indigo-200 dark:bg-indigo-500/15 dark:text-indigo-300',
    interview: 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-500/15 dark:text-amber-300',
    psikotes: 'bg-blue-50 text-blue-700 ring-blue-200 dark:bg-blue-500/15 dark:text-blue-300',
    rejected: 'bg-rose-50 text-rose-700 ring-rose-200 dark:bg-rose-500/15 dark:text-rose-300',
};

function InfoTile({ icon: Icon, label, value, href, copyable = false, mono = false }) {
    const [copied, setCopied] = useState(false);

    const handleCopy = () => {
        if (!value || value === '-') return;
        navigator.clipboard?.writeText(String(value));
        setCopied(true);
        setTimeout(() => setCopied(false), 1500);
    };

    return (
        <div className="group flex items-start justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 transition-colors hover:border-blue-200 hover:bg-white dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10">
            <div className="flex min-w-0 items-start gap-3">
                <div className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-blue-600 shadow-2xs ring-1 ring-slate-200/70 dark:bg-gray-800 dark:text-blue-400 dark:ring-white/10">
                    <Icon className="size-4" />
                </div>
                <div className="min-w-0">
                    <p className="text-[11px] font-semibold tracking-wide text-slate-500 uppercase dark:text-slate-400">
                        {label}
                    </p>
                    {href && value && value !== '-' ? (
                        <a
                            href={href}
                            className={`mt-0.5 block text-sm font-semibold break-all text-blue-600 hover:underline dark:text-blue-400 ${
                                mono ? 'font-mono' : ''
                            }`}
                        >
                            {value}
                        </a>
                    ) : (
                        <p
                            className={`mt-0.5 text-sm font-semibold break-words text-slate-900 dark:text-white ${
                                mono ? 'font-mono tracking-tight' : ''
                            }`}
                        >
                            {value || '-'}
                        </p>
                    )}
                </div>
            </div>
            {copyable && value && value !== '-' && (
                <button
                    type="button"
                    onClick={handleCopy}
                    title="Salin"
                    className="shrink-0 cursor-pointer rounded-lg p-1.5 text-slate-400 opacity-70 transition hover:bg-slate-200/60 hover:text-slate-700 group-hover:opacity-100 dark:hover:bg-white/10 dark:hover:text-white"
                >
                    {copied ? (
                        <Check className="size-3.5 text-emerald-600" />
                    ) : (
                        <Copy className="size-3.5" />
                    )}
                </button>
            )}
        </div>
    );
}

function OnboardingLamaranSyncCard({ hostEl }) {
    const readData = () => {
        try {
            return JSON.parse(hostEl.getAttribute('data-lamaran') || 'null');
        } catch {
            return null;
        }
    };

    const [data, setData] = useState(readData);
    const [previewDoc, setPreviewDoc] = useState(null);

    useEffect(() => {
        setData(readData());
        const observer = new MutationObserver(() => {
            setData(readData());
        });
        observer.observe(hostEl, {
            attributes: true,
            attributeFilter: ['data-lamaran'],
        });
        return () => observer.disconnect();
    }, [hostEl]);

    if (!data) {
        return null;
    }

    const statusKey = String(data.status || '').toLowerCase();
    const badgeClass =
        STATUS_BADGE[statusKey] ||
        'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-white/10 dark:text-slate-300';

    const initials = String(data.nama_lengkap || 'K')
        .split(/\s+/)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');

    return (
        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs dark:border-white/10 dark:bg-gray-900">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-blue-50/70 via-white to-white px-5 py-4 dark:border-white/10 dark:from-blue-500/10 dark:via-gray-900 dark:to-gray-900">
                <div className="flex items-center gap-3">
                    <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-sm font-bold text-white shadow-xs">
                        {initials || <User className="size-5" />}
                    </div>
                    <div>
                        <div className="flex flex-wrap items-center gap-2">
                            <h4 className="text-sm font-bold text-slate-900 dark:text-white">
                                {data.nama_lengkap || '-'}
                            </h4>
                            {data.kode_registrasi && (
                                <span className="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                    {data.kode_registrasi}
                                </span>
                            )}
                        </div>
                    </div>
                </div>

                <span
                    className={`inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold tracking-wide uppercase ring-1 ${badgeClass}`}
                >
                    <BadgeCheck className="size-3.5" />
                    {String(data.status || '-').toUpperCase()}
                </span>
            </div>

            <div className="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <InfoTile
                    icon={IdCard}
                    label="NIK KTP"
                    value={data.nik}
                    copyable
                    mono
                />
                <InfoTile
                    icon={Mail}
                    label="Email"
                    value={data.email}
                    href={data.email ? `mailto:${data.email}` : undefined}
                    copyable
                />
                <InfoTile
                    icon={Phone}
                    label="No. HP / WhatsApp"
                    value={data.no_hp}
                    href={data.no_hp ? `tel:${data.no_hp}` : undefined}
                    copyable
                    mono
                />
                <InfoTile
                    icon={GraduationCap}
                    label="Pendidikan"
                    value={data.pendidikan}
                />
                <InfoTile
                    icon={MapPin}
                    label="Domisili"
                    value={data.domisili}
                />
                <InfoTile
                    icon={BadgeCheck}
                    label="Status Lamaran"
                    value={String(data.status || '-').toUpperCase()}
                />
            </div>

            {Array.isArray(data.documents) && data.documents.length > 0 && (
                <div className="border-t border-slate-100 px-5 pt-4 pb-5 dark:border-white/10">
                    <div className="mb-3 flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <FileText className="size-4 text-blue-600 dark:text-blue-400" />
                            <h5 className="text-xs font-bold tracking-wide text-slate-700 uppercase dark:text-slate-200">
                                Berkas Kandidat
                            </h5>
                        </div>
                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                            {data.documents.filter((d) => Boolean(d.url)).length}{' '}
                            / {data.documents.length} Tersedia
                        </span>
                    </div>

                    <div className="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        {data.documents.map((doc) => {
                            const hasFile = Boolean(doc.url);
                            return (
                                <div
                                    key={doc.key}
                                    className={`flex items-center justify-between gap-2 rounded-xl border px-3.5 py-2.5 ${
                                        hasFile
                                            ? 'border-emerald-200/80 bg-emerald-50/40 dark:border-emerald-500/20 dark:bg-emerald-500/10'
                                            : 'border-slate-200/70 bg-slate-50/50 opacity-65 dark:border-white/10 dark:bg-white/5'
                                    }`}
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-xs font-bold text-slate-800 dark:text-white">
                                            {doc.label}
                                        </p>
                                        <p
                                            className={`mt-0.5 text-[11px] font-medium ${
                                                hasFile
                                                    ? 'text-emerald-700 dark:text-emerald-300'
                                                    : 'text-slate-400'
                                            }`}
                                        >
                                            {hasFile ? 'Tersedia' : 'Belum ada'}
                                        </p>
                                    </div>
                                    {hasFile && (
                                        <div className="flex shrink-0 items-center gap-1">
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    setPreviewDoc(doc)
                                                }
                                                title="Pratinjau"
                                                className="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-white px-2.5 py-1.5 text-[11px] font-bold text-blue-600 shadow-2xs ring-1 ring-slate-200 hover:bg-blue-50 dark:bg-gray-800 dark:text-blue-400 dark:ring-white/10"
                                            >
                                                <Eye className="size-3" />
                                                Lihat
                                            </button>
                                            <a
                                                href={doc.url}
                                                target="_blank"
                                                rel="noreferrer"
                                                title="Buka di tab baru"
                                                className="inline-flex items-center justify-center rounded-lg bg-white p-1.5 text-slate-500 shadow-2xs ring-1 ring-slate-200 hover:text-slate-800 dark:bg-gray-800 dark:text-slate-300 dark:ring-white/10"
                                            >
                                                <ExternalLink className="size-3" />
                                            </a>
                                        </div>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </div>
            )}

            {previewDoc && (
                <div
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 p-4 backdrop-blur-xs"
                    onClick={() => setPreviewDoc(null)}
                >
                    <div
                        className="w-full max-w-3xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-white/10 dark:bg-gray-900"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-center justify-between border-b border-slate-100 px-5 py-3.5 dark:border-white/10">
                            <h5 className="text-sm font-bold text-slate-900 dark:text-white">
                                {previewDoc.label}
                            </h5>
                            <div className="flex items-center gap-2">
                                <a
                                    href={previewDoc.url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:text-slate-200"
                                >
                                    <ExternalLink className="size-3.5" />
                                    Tab Baru
                                </a>
                                <button
                                    type="button"
                                    onClick={() => setPreviewDoc(null)}
                                    className="cursor-pointer rounded-lg p-1 text-slate-400 hover:bg-slate-100"
                                >
                                    <X className="size-4" />
                                </button>
                            </div>
                        </div>
                        <div className="max-h-[75vh] overflow-auto bg-slate-100 p-4 text-center dark:bg-gray-950">
                            {/\.(png|jpe?g|webp|gif|bmp|svg)(\?|$)/i.test(
                                previewDoc.url,
                            ) ? (
                                <img
                                    src={previewDoc.url}
                                    alt={previewDoc.label}
                                    className="mx-auto max-h-[68vh] rounded-xl object-contain"
                                />
                            ) : (
                                <iframe
                                    src={previewDoc.url}
                                    title={previewDoc.label}
                                    className="h-[68vh] w-full rounded-xl border-0 bg-white"
                                />
                            )}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}

function mountAll() {
    document
        .querySelectorAll('[data-onboarding-sync-host]')
        .forEach((hostEl) => {
            let rootEl = hostEl.querySelector('.onboarding-sync-mount');
            if (!rootEl) {
                rootEl = document.createElement('div');
                rootEl.className = 'onboarding-sync-mount';
                hostEl.appendChild(rootEl);
            }
            if (!rootEl.dataset.mounted) {
                rootEl.dataset.mounted = '1';
                createRoot(rootEl).render(
                    <OnboardingLamaranSyncCard hostEl={hostEl} />,
                );
            }
        });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountAll);
} else {
    mountAll();
}

document.addEventListener('livewire:navigated', mountAll);

const bodyObserver = new MutationObserver(() => {
    mountAll();
});
bodyObserver.observe(document.body, { childList: true, subtree: true });

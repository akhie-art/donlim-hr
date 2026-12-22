import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    Briefcase,
    CheckCircle2,
    ClipboardCheck,
    Home,
    KeyRound,
    LogOut,
    User,
    X,
} from 'lucide-react';
import { AnimatePresence, motion } from 'motion/react';
import * as React from 'react';
import { useLanguage } from '@/components/language-provider';
import { Image } from '@/components/ui/image';
import { PublicLayout } from '@/layouts/public-layout';
import {
    getInitials,
    PORTAL_ROUTES,
    type CandidateProfile,
    type LamaranItem,
    type LowonganItem,
    type PemberkasanSummary,
    type PortalTabKey,
    type PsikotesHistoryItem,
} from '@/types/candidate-portal';

interface CandidatePortalLayoutProps {
    activeTab: PortalTabKey;
    title: string | { id: string; zh: string };
    candidate: CandidateProfile;
    lamarans?: LamaranItem[];
    pemberkasanMcu?: PemberkasanSummary | null;
    riwayatPsikotes?: PsikotesHistoryItem[];
    lowongans?: LowonganItem[];
    apiError?: string | null;
    children: React.ReactNode;
}

function CandidatePortalShell({
    activeTab,
    title,
    candidate,
    lamarans = [],
    pemberkasanMcu = null,
    riwayatPsikotes = [],
    lowongans = [],
    apiError = null,
    children,
}: CandidatePortalLayoutProps) {
    const { locale, setLocale } = useLanguage();
    const page = usePage<{
        flash?: {
            kandidat_profile_saved?: boolean;
            lamaran_success?: {
                kode_registrasi: string;
                posisi: string;
            } | null;
            pemberkasan_mcu_success?: { submitted_at: string } | null;
            psikotes_success?: {
                nama_ujian: string;
                token: string;
                total_soal: number;
                terjawab: number;
                waktu_selesai: string;
                synced?: boolean;
                sync_note?: string | null;
            } | null;
        };
    }>();

    const [dismissedFlashKey, setDismissedFlashKey] = React.useState<
        string | null
    >(null);

    const flashKey = React.useMemo(() => {
        const f = page.props.flash;
        if (f?.psikotes_success) {
            return `psikotes:${f.psikotes_success.token}:${f.psikotes_success.waktu_selesai}`;
        }
        if (f?.lamaran_success) {
            return `lamaran:${f.lamaran_success.kode_registrasi}`;
        }
        if (f?.pemberkasan_mcu_success) {
            return `pemberkasan:${f.pemberkasan_mcu_success.submitted_at}`;
        }
        if (f?.kandidat_profile_saved) {
            return 'profil:saved';
        }
        return null;
    }, [page.props.flash]);

    React.useEffect(() => {
        if (!flashKey) return;
        const timer = window.setTimeout(() => {
            setDismissedFlashKey(flashKey);
        }, 5000);
        return () => window.clearTimeout(timer);
    }, [flashKey]);

    const showFlash = flashKey !== null && dismissedFlashKey !== flashKey;

    const canAccessPemberkasan = lamarans.some(
        (l) => l.status === 'mcu' || l.status === 'accepted',
    );
    const hasPsikotesStage = lamarans.some((l) => l.status === 'psikotes');

    const handleLogout = () => {
        router.post('/kandidat/keluar');
    };

    const navItems: {
        key: PortalTabKey;
        href: string;
        label: { id: string; zh: string };
        shortLabel: { id: string; zh: string };
        icon: React.ComponentType<{ className?: string }>;
        count?: number;
        dot?: boolean;
    }[] = [
        {
            key: 'dashboard',
            href: PORTAL_ROUTES.dashboard,
            label: { id: 'Dashboard', zh: '概览' },
            shortLabel: { id: 'Beranda', zh: '概览' },
            icon: Home,
        },
        {
            key: 'profil',
            href: PORTAL_ROUTES.profil,
            label: { id: 'Profil', zh: '个人资料' },
            shortLabel: { id: 'Profil', zh: '资料' },
            icon: User,
            dot: canAccessPemberkasan && !pemberkasanMcu,
        },
        {
            key: 'lamaran',
            href: PORTAL_ROUTES.lamaran,
            label: { id: 'Lamaran Saya', zh: '我的申请' },
            shortLabel: { id: 'Lamaran', zh: '申请' },
            icon: ClipboardCheck,
            count: lamarans.length,
        },
        {
            key: 'lowongan',
            href: PORTAL_ROUTES.lowongan,
            label: { id: 'Lowongan Kerja', zh: '招聘职位' },
            shortLabel: { id: 'Lowongan', zh: '职位' },
            icon: Briefcase,
            count: lowongans.length,
        },
        {
            key: 'psikotes',
            href: PORTAL_ROUTES.psikotes,
            label: { id: 'Psikotes', zh: '在线测评' },
            shortLabel: { id: 'Psikotes', zh: '测评' },
            icon: KeyRound,
            count: riwayatPsikotes.length,
            dot: hasPsikotesStage,
        },
    ];

    const mobileBottomKeys: PortalTabKey[] = [
        'lamaran',
        'lowongan',
        'dashboard',
        'psikotes',
        'profil',
    ];
    const mobileNavItems = mobileBottomKeys
        .map((key) => navItems.find((item) => item.key === key))
        .filter((item): item is (typeof navItems)[number] => Boolean(item));

    const initials = getInitials(candidate.name);
    const resolvedTitle = typeof title === 'string' ? title : title[locale];

    return (
        <>
            <Head
                title={`${resolvedTitle} — ${locale === 'zh' ? '候选人门户' : 'Portal Kandidat'} | PT Donlim`}
            />
            <div className="relative min-h-screen bg-gradient-to-br from-[#EAF2FF] via-[#F6F9FF] to-[#FFF5EB] text-slate-900 antialiased">
                {/* FIXED AMBIENT SOFT GLASS ORBS */}
                <div
                    aria-hidden="true"
                    className="pointer-events-none fixed inset-0 overflow-hidden"
                >
                    <div className="absolute -top-32 -left-24 size-[440px] rounded-full bg-blue-400/28 blur-3xl" />
                    <div className="absolute top-16 -right-24 size-[380px] rounded-full bg-amber-300/28 blur-3xl" />
                    <div className="absolute -bottom-36 left-1/3 size-[440px] rounded-full bg-indigo-300/24 blur-3xl" />
                </div>

                <div className="relative z-10 flex min-h-screen">
                    {/* DESKTOP FROSTED GLASS SIDEBAR */}
                    <aside className="sticky top-0 hidden h-screen w-64 shrink-0 flex-col justify-between border-r border-white/75 bg-white/60 px-3.5 py-5 shadow-[4px_0_24px_rgba(15,23,42,0.03)] backdrop-blur-2xl lg:flex">
                        <div>
                            <Link
                                href={PORTAL_ROUTES.dashboard}
                                className="mb-6 flex items-center gap-2.5 px-2.5"
                            >
                                <Image
                                    src="/image/donlim.svg"
                                    alt="PT Donlim Technology Indonesia"
                                    width={96}
                                    height={30}
                                    priority
                                    className="h-6 w-auto object-contain"
                                />
                                <span className="rounded-full border border-white/80 bg-white/70 px-2 py-0.5 text-[10px] font-semibold text-[#0547D4] shadow-2xs">
                                    Portal
                                </span>
                            </Link>

                            <nav
                                aria-label="Navigasi Portal Kandidat"
                                className="space-y-1"
                            >
                                {navItems.map((item) => {
                                    const Icon = item.icon;
                                    const isActive = activeTab === item.key;
                                    return (
                                        <Link
                                            key={item.key}
                                            href={item.href}
                                            aria-current={
                                                isActive ? 'page' : undefined
                                            }
                                            className={`relative flex w-full cursor-pointer items-center justify-between rounded-xl px-3 py-2.5 text-[13px] transition-all ${
                                                isActive
                                                    ? 'border border-white/90 bg-white/90 font-semibold text-[#0547D4] shadow-xs'
                                                    : 'border border-transparent font-medium text-slate-600 hover:bg-white/55 hover:text-slate-900'
                                            }`}
                                        >
                                            <span className="flex items-center gap-2.5">
                                                <Icon
                                                    className={`size-4 ${
                                                        isActive
                                                            ? 'text-[#0547D4]'
                                                            : 'text-slate-400'
                                                    }`}
                                                />
                                                <span>
                                                    {item.label[locale]}
                                                </span>
                                            </span>
                                            <span className="flex items-center gap-1.5">
                                                {item.dot && !isActive && (
                                                    <span className="size-2 rounded-full bg-amber-500 ring-2 ring-amber-200" />
                                                )}
                                                {typeof item.count ===
                                                    'number' &&
                                                    item.count > 0 && (
                                                        <span
                                                            className={`rounded-full px-1.5 py-0.5 font-mono text-[10px] font-semibold ${
                                                                isActive
                                                                    ? 'bg-blue-50 text-[#0547D4]'
                                                                    : 'bg-slate-200/60 text-slate-500'
                                                            }`}
                                                        >
                                                            {item.count}
                                                        </span>
                                                    )}
                                            </span>
                                        </Link>
                                    );
                                })}
                            </nav>
                        </div>

                        {/* Sidebar Glass Footer */}
                        <div className="space-y-2.5 border-t border-white/75 pt-4">
                            <Link
                                href={PORTAL_ROUTES.profil}
                                className="flex w-full cursor-pointer items-center gap-2.5 rounded-xl border border-white/80 bg-white/65 p-2 text-left transition-all hover:bg-white/90"
                            >
                                <div className="flex size-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#0547D4] to-[#2563EB] text-xs font-semibold text-white shadow-xs">
                                    {initials}
                                </div>
                                <div className="min-w-0 flex-1">
                                    <p className="truncate text-xs font-semibold text-slate-900">
                                        {candidate.name}
                                    </p>
                                    <p className="truncate font-mono text-[11px] text-slate-500">
                                        {candidate.nik || candidate.email}
                                    </p>
                                </div>
                            </Link>

                            <div className="flex items-center justify-between gap-2 px-0.5">
                                <div className="inline-flex rounded-lg border border-white/85 bg-white/70 p-0.5 text-[11px]">
                                    {(['id', 'zh'] as const).map((code) => (
                                        <button
                                            key={code}
                                            type="button"
                                            onClick={() => setLocale(code)}
                                            className={`cursor-pointer rounded-md px-2 py-0.5 font-medium transition-colors ${
                                                locale === code
                                                    ? 'bg-[#0547D4] text-white shadow-2xs'
                                                    : 'text-slate-600 hover:text-slate-900'
                                            }`}
                                        >
                                            {code === 'id' ? 'ID' : '中文'}
                                        </button>
                                    ))}
                                </div>
                                <button
                                    type="button"
                                    onClick={handleLogout}
                                    className="inline-flex cursor-pointer items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-slate-600 transition-colors hover:bg-red-50/80 hover:text-red-600"
                                >
                                    <LogOut className="size-3.5" />
                                    {locale === 'zh' ? '退出' : 'Keluar'}
                                </button>
                            </div>
                        </div>
                    </aside>

                    {/* MAIN WORKSPACE */}
                    <div className="flex min-w-0 flex-1 flex-col pb-28 lg:pb-10">
                        {/* MOBILE FROSTED TOP BAR */}
                        <header className="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-white/75 bg-white/70 px-4 backdrop-blur-2xl lg:hidden">
                            <Link
                                href={PORTAL_ROUTES.dashboard}
                                className="flex items-center gap-2"
                            >
                                <Image
                                    src="/image/donlim.svg"
                                    alt="PT Donlim Technology Indonesia"
                                    width={88}
                                    height={28}
                                    priority
                                    className="h-5 w-auto object-contain"
                                />
                                <span className="rounded-full border border-white/80 bg-white/70 px-2 py-0.5 text-[10px] font-semibold text-[#0547D4]">
                                    Portal
                                </span>
                            </Link>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    onClick={() =>
                                        setLocale(locale === 'id' ? 'zh' : 'id')
                                    }
                                    className="rounded-lg border border-white/80 bg-white/75 px-2 py-1 text-[11px] font-semibold text-slate-700 shadow-2xs"
                                >
                                    {locale === 'id' ? 'ID' : '中文'}
                                </button>
                                <Link
                                    href={PORTAL_ROUTES.profil}
                                    aria-label="Profil"
                                    className={`flex size-8 cursor-pointer items-center justify-center rounded-full text-[11px] font-semibold text-white shadow-xs transition-all ${
                                        activeTab === 'profil'
                                            ? 'bg-[#0547D4] ring-2 ring-blue-300'
                                            : 'bg-gradient-to-br from-[#0547D4] to-[#2563EB]'
                                    }`}
                                >
                                    {initials}
                                </Link>
                                <button
                                    type="button"
                                    aria-label={
                                        locale === 'zh' ? '退出' : 'Keluar'
                                    }
                                    onClick={handleLogout}
                                    className="flex size-8 cursor-pointer items-center justify-center rounded-lg border border-white/80 bg-white/70 text-slate-600 hover:bg-red-50 hover:text-red-600"
                                >
                                    <LogOut className="size-4" />
                                </button>
                            </div>
                        </header>

                        <main className="w-full flex-1 space-y-5 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                            {/* FLASH BANNERS (Auto-dismiss 5 detik) */}
                            <AnimatePresence>
                                {showFlash &&
                                    activeTab !== 'lowongan' &&
                                    page.props.flash?.lamaran_success && (
                                        <motion.div
                                            key="flash-lamaran"
                                            initial={{ opacity: 0, y: -8 }}
                                            animate={{ opacity: 1, y: 0 }}
                                            exit={{ opacity: 0, y: -8 }}
                                            transition={{ duration: 0.22 }}
                                            className="flex items-center justify-between gap-2.5 rounded-2xl border border-emerald-200/80 bg-emerald-50/80 px-4 py-3 text-xs font-medium text-emerald-900 backdrop-blur-md sm:text-sm"
                                        >
                                            <div className="flex items-center gap-2.5">
                                                <CheckCircle2 className="size-4 shrink-0 text-emerald-600" />
                                                <span>
                                                    {locale === 'zh'
                                                        ? `申请成功！职位：${page.props.flash.lamaran_success.posisi}（编号：${page.props.flash.lamaran_success.kode_registrasi}）`
                                                        : `Lamaran untuk posisi ${page.props.flash.lamaran_success.posisi} berhasil dikirim (${page.props.flash.lamaran_success.kode_registrasi}).`}
                                                </span>
                                            </div>
                                            <button
                                                type="button"
                                                aria-label="Tutup notifikasi"
                                                onClick={() =>
                                                    setDismissedFlashKey(
                                                        flashKey,
                                                    )
                                                }
                                                className="shrink-0 cursor-pointer rounded-lg p-1 text-emerald-700/70 hover:bg-emerald-100 hover:text-emerald-900"
                                            >
                                                <X className="size-3.5" />
                                            </button>
                                        </motion.div>
                                    )}

                                {showFlash &&
                                    page.props.flash
                                        ?.pemberkasan_mcu_success && (
                                        <motion.div
                                            key="flash-pemberkasan"
                                            initial={{ opacity: 0, y: -8 }}
                                            animate={{ opacity: 1, y: 0 }}
                                            exit={{ opacity: 0, y: -8 }}
                                            transition={{ duration: 0.22 }}
                                            className="flex items-center justify-between gap-2.5 rounded-2xl border border-emerald-200/80 bg-emerald-50/80 px-4 py-3 text-xs font-medium text-emerald-900 backdrop-blur-md sm:text-sm"
                                        >
                                            <div className="flex items-center gap-2.5">
                                                <CheckCircle2 className="size-4 shrink-0 text-emerald-600" />
                                                <span>
                                                    {locale === 'zh'
                                                        ? `入职资料已成功上传（${page.props.flash.pemberkasan_mcu_success.submitted_at}）。`
                                                        : `Berkas pemberkasan berhasil diunggah pada ${page.props.flash.pemberkasan_mcu_success.submitted_at}.`}
                                                </span>
                                            </div>
                                            <button
                                                type="button"
                                                aria-label="Tutup notifikasi"
                                                onClick={() =>
                                                    setDismissedFlashKey(
                                                        flashKey,
                                                    )
                                                }
                                                className="shrink-0 cursor-pointer rounded-lg p-1 text-emerald-700/70 hover:bg-emerald-100 hover:text-emerald-900"
                                            >
                                                <X className="size-3.5" />
                                            </button>
                                        </motion.div>
                                    )}

                                {showFlash &&
                                    page.props.flash?.psikotes_success && (
                                        <motion.div
                                            key="flash-psikotes"
                                            initial={{ opacity: 0, y: -8 }}
                                            animate={{ opacity: 1, y: 0 }}
                                            exit={{ opacity: 0, y: -8 }}
                                            transition={{ duration: 0.22 }}
                                            className="rounded-2xl border border-emerald-200/90 bg-emerald-50/80 p-4 shadow-2xs backdrop-blur-xl sm:p-5"
                                        >
                                            <div className="flex items-start gap-3">
                                                <div className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-700">
                                                    <CheckCircle2 className="size-5" />
                                                </div>
                                                <div className="min-w-0 flex-1">
                                                    <p className="text-sm font-bold text-emerald-950">
                                                        {locale === 'zh'
                                                            ? '测评已完成，您的答案已保存！'
                                                            : 'Psikotes selesai! Jawaban Anda telah direkam.'}
                                                    </p>
                                                    <p className="mt-1 text-xs text-emerald-900/85">
                                                        {
                                                            page.props.flash
                                                                .psikotes_success
                                                                .nama_ujian
                                                        }{' '}
                                                        · Token:{' '}
                                                        <span className="font-mono font-semibold">
                                                            {
                                                                page.props.flash
                                                                    .psikotes_success
                                                                    .token
                                                            }
                                                        </span>{' '}
                                                        ·{' '}
                                                        {locale === 'zh'
                                                            ? '已答'
                                                            : 'Terjawab'}
                                                        :{' '}
                                                        <strong className="font-mono">
                                                            {
                                                                page.props.flash
                                                                    .psikotes_success
                                                                    .terjawab
                                                            }
                                                            /
                                                            {
                                                                page.props.flash
                                                                    .psikotes_success
                                                                    .total_soal
                                                            }
                                                        </strong>{' '}
                                                        ·{' '}
                                                        {
                                                            page.props.flash
                                                                .psikotes_success
                                                                .waktu_selesai
                                                        }
                                                    </p>
                                                </div>
                                                <button
                                                    type="button"
                                                    aria-label="Tutup notifikasi"
                                                    onClick={() =>
                                                        setDismissedFlashKey(
                                                            flashKey,
                                                        )
                                                    }
                                                    className="shrink-0 cursor-pointer rounded-lg p-1 text-emerald-700/70 hover:bg-emerald-100 hover:text-emerald-900"
                                                >
                                                    <X className="size-4" />
                                                </button>
                                            </div>
                                        </motion.div>
                                    )}

                                {showFlash &&
                                    activeTab !== 'profil' &&
                                    page.props.flash
                                        ?.kandidat_profile_saved && (
                                        <motion.div
                                            key="flash-profil"
                                            initial={{ opacity: 0, y: -8 }}
                                            animate={{ opacity: 1, y: 0 }}
                                            exit={{ opacity: 0, y: -8 }}
                                            transition={{ duration: 0.22 }}
                                            className="flex items-center justify-between gap-2.5 rounded-2xl border border-emerald-200/80 bg-emerald-50/80 px-4 py-3 text-xs font-medium text-emerald-900 backdrop-blur-md sm:text-sm"
                                        >
                                            <div className="flex items-center gap-2.5">
                                                <CheckCircle2 className="size-4 shrink-0 text-emerald-600" />
                                                <span>
                                                    {locale === 'zh'
                                                        ? '个人资料已成功保存。'
                                                        : 'Perubahan profil kandidat berhasil disimpan.'}
                                                </span>
                                            </div>
                                            <button
                                                type="button"
                                                aria-label="Tutup notifikasi"
                                                onClick={() =>
                                                    setDismissedFlashKey(
                                                        flashKey,
                                                    )
                                                }
                                                className="shrink-0 cursor-pointer rounded-lg p-1 text-emerald-700/70 hover:bg-emerald-100 hover:text-emerald-900"
                                            >
                                                <X className="size-3.5" />
                                            </button>
                                        </motion.div>
                                    )}
                            </AnimatePresence>

                            {apiError && (
                                <div className="flex items-center gap-2.5 rounded-2xl border border-red-200/80 bg-red-50/80 px-4 py-3 text-xs font-medium text-red-800 backdrop-blur-md sm:text-sm">
                                    <AlertCircle className="size-4 shrink-0 text-red-600" />
                                    <span>{apiError}</span>
                                </div>
                            )}

                            <motion.div
                                key={activeTab}
                                initial={{ opacity: 0, y: 8 }}
                                animate={{ opacity: 1, y: 0 }}
                                transition={{ duration: 0.2 }}
                            >
                                {children}
                            </motion.div>
                        </main>
                    </div>
                </div>

                {/* CURVED-NOTCH SOFT LIGHT GLASSMORPHISM MOBILE BOTTOM NAVBAR */}
                <nav
                    aria-label="Navigasi Bawah Mobile"
                    className="pointer-events-none fixed inset-x-0 bottom-0 z-40 px-4 pt-6 pb-[calc(0.85rem+env(safe-area-inset-bottom))] lg:hidden"
                >
                    <svg
                        width="0"
                        height="0"
                        aria-hidden="true"
                        className="absolute"
                    >
                        <defs>
                            <clipPath
                                id="glass-dock-notch"
                                clipPathUnits="objectBoundingBox"
                            >
                                <path d="M 0.0667 0 L 0.3444 0 C 0.3889 0 0.4000 0.625 0.5000 0.625 C 0.6000 0.625 0.6111 0 0.6556 0 L 0.9333 0 Q 1 0 1 0.375 L 1 0.625 Q 1 1 0.9333 1 L 0.0667 1 Q 0 1 0 0.625 L 0 0.375 Q 0 0 0.0667 0 Z" />
                            </clipPath>
                        </defs>
                    </svg>

                    <div className="pointer-events-auto relative mx-auto h-16 w-full max-w-sm">
                        {/* Floating Center Circular Dashboard Button */}
                        <Link
                            href={PORTAL_ROUTES.dashboard}
                            aria-label={locale === 'zh' ? '概览' : 'Dashboard'}
                            aria-current={
                                activeTab === 'dashboard' ? 'page' : undefined
                            }
                            className={`absolute -top-6 left-1/2 z-20 flex size-14 -translate-x-1/2 cursor-pointer items-center justify-center rounded-full border border-white/65 bg-gradient-to-br from-[#0547D4]/95 via-[#1D5CF0]/95 to-[#3B82F6]/90 text-white shadow-[0_10px_26px_rgba(5,71,212,0.36)] backdrop-blur-md transition-transform hover:scale-105 active:scale-90 ${
                                activeTab === 'dashboard'
                                    ? 'ring-4 ring-blue-300/45'
                                    : 'opacity-95 hover:opacity-100'
                            }`}
                        >
                            <Home className="size-6" />
                        </Link>

                        {/* Layer 1: Soft Ambient Shadow Behind Glass */}
                        <svg
                            viewBox="0 0 360 64"
                            preserveAspectRatio="none"
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-0 size-full translate-y-1.5 blur-md"
                        >
                            <path
                                d="M 24 0.75 L 124 0.75 C 140 0.75 144 40 180 40 C 216 40 220 0.75 236 0.75 L 336 0.75 Q 359.25 0.75 359.25 24 L 359.25 40 Q 359.25 63.25 336 63.25 L 24 63.25 Q 0.75 63.25 0.75 40 L 0.75 24 Q 0.75 0.75 24 0.75 Z"
                                fill="rgba(15, 23, 42, 0.14)"
                            />
                        </svg>

                        {/* Layer 2: True Translucent Frosted Glass */}
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-0"
                            style={{
                                clipPath: 'url(#glass-dock-notch)',
                                backgroundColor: 'rgba(255, 255, 255, 0.52)',
                                backdropFilter: 'blur(18px) saturate(180%)',
                                WebkitBackdropFilter:
                                    'blur(18px) saturate(180%)',
                            }}
                        />

                        {/* Layer 3: Specular Frosted Glass Rim */}
                        <svg
                            viewBox="0 0 360 64"
                            preserveAspectRatio="none"
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-0 size-full"
                        >
                            <path
                                d="M 24 0.75 L 124 0.75 C 140 0.75 144 40 180 40 C 216 40 220 0.75 236 0.75 L 336 0.75 Q 359.25 0.75 359.25 24 L 359.25 40 Q 359.25 63.25 336 63.25 L 24 63.25 Q 0.75 63.25 0.75 40 L 0.75 24 Q 0.75 0.75 24 0.75 Z"
                                fill="none"
                                stroke="rgba(148, 163, 184, 0.22)"
                                strokeWidth="1.25"
                            />
                            <path
                                d="M 24 1.5 L 124 1.5 C 140 1.5 144 40.75 180 40.75 C 216 40.75 220 1.5 236 1.5 L 336 1.5 Q 358.5 1.5 358.5 24 L 358.5 40 Q 358.5 62.5 336 62.5 L 24 62.5 Q 1.5 62.5 1.5 40 L 1.5 24 Q 1.5 1.5 24 1.5 Z"
                                fill="none"
                                stroke="rgba(255, 255, 255, 0.92)"
                                strokeWidth="1.25"
                            />
                        </svg>

                        {/* 4 Side Navigation Items */}
                        <div className="relative z-10 grid h-full grid-cols-5 items-center px-2">
                            {mobileNavItems.map((item) => {
                                if (item.key === 'dashboard') {
                                    return (
                                        <div
                                            key="dashboard-spacer"
                                            aria-hidden="true"
                                        />
                                    );
                                }

                                const Icon = item.icon;
                                const isActive = activeTab === item.key;

                                return (
                                    <Link
                                        key={item.key}
                                        href={item.href}
                                        aria-current={
                                            isActive ? 'page' : undefined
                                        }
                                        className="group relative flex h-full cursor-pointer flex-col items-center justify-center gap-0.5 pt-1 transition-transform active:scale-90"
                                    >
                                        <span className="relative flex items-center justify-center">
                                            <Icon
                                                className={`size-[19px] transition-colors duration-200 ${
                                                    isActive
                                                        ? 'text-[#0547D4]'
                                                        : 'text-slate-400 group-hover:text-slate-700'
                                                }`}
                                            />
                                            {item.dot && !isActive && (
                                                <span className="absolute -top-0.5 -right-1 flex size-2">
                                                    <span className="absolute inline-flex size-full animate-ping rounded-full bg-amber-400 opacity-75" />
                                                    <span className="relative inline-flex size-2 rounded-full bg-amber-500 ring-2 ring-white" />
                                                </span>
                                            )}
                                        </span>

                                        <span
                                            className={`text-[9.5px] leading-none transition-colors duration-200 ${
                                                isActive
                                                    ? 'font-semibold text-[#0547D4]'
                                                    : 'font-medium text-slate-500 group-hover:text-slate-800'
                                            }`}
                                        >
                                            {item.shortLabel[locale]}
                                        </span>

                                        <span className="mt-0.5 flex h-1.5 items-center justify-center">
                                            {isActive && (
                                                <span className="size-1.5 rounded-full bg-[#0547D4]" />
                                            )}
                                        </span>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                </nav>
            </div>
        </>
    );
}

export function CandidatePortalLayout(props: CandidatePortalLayoutProps) {
    return (
        <PublicLayout examMode>
            <CandidatePortalShell {...props} />
        </PublicLayout>
    );
}

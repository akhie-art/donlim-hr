import React, { useState } from 'react';
import { createRoot } from 'react-dom/client';
import {
    AlertCircle,
    Briefcase,
    Calendar,
    CheckCircle2,
    Eye,
    EyeOff,
    IdCard,
    KeyRound,
    Loader2,
    Lock,
    Mail,
    Phone,
    Save,
    User,
} from 'lucide-react';

function AdminProfileApp({
    initialUser = {},
    karyawan = null,
    endpoints = {},
    csrfToken = '',
}) {
    const [user, setUser] = useState(initialUser);
    const [name, setName] = useState(initialUser?.name ?? '');
    const [email, setEmail] = useState(initialUser?.email ?? '');
    const [savingInfo, setSavingInfo] = useState(false);
    const [infoSuccess, setInfoSuccess] = useState('');
    const [infoError, setInfoError] = useState('');

    const [currentPassword, setCurrentPassword] = useState('');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [showPasswords, setShowPasswords] = useState(false);
    const [savingPassword, setSavingPassword] = useState(false);
    const [passwordSuccess, setPasswordSuccess] = useState('');
    const [passwordError, setPasswordError] = useState('');

    const handleSaveInfo = async (e) => {
        e.preventDefault();
        setInfoSuccess('');
        setInfoError('');
        setSavingInfo(true);

        try {
            const res = await fetch(endpoints.updateInfoUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ name, email }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const firstErr = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : null;
                throw new Error(
                    firstErr || data.message || 'Gagal memperbarui profil.',
                );
            }
            setUser((prev) => ({
                ...prev,
                name: data.user?.name ?? name,
                email: data.user?.email ?? email,
                updated_at: data.user?.updated_at ?? prev.updated_at,
            }));
            setInfoSuccess(data.message || 'Informasi profil diperbarui.');
        } catch (err) {
            setInfoError(err.message || 'Terjadi kesalahan.');
        } finally {
            setSavingInfo(false);
        }
    };

    const handleSavePassword = async (e) => {
        e.preventDefault();
        setPasswordSuccess('');
        setPasswordError('');
        setSavingPassword(true);

        try {
            const res = await fetch(endpoints.updatePasswordUrl, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    current_password: currentPassword,
                    password,
                    password_confirmation: passwordConfirmation,
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                const firstErr = data.errors
                    ? Object.values(data.errors).flat()[0]
                    : null;
                throw new Error(
                    firstErr || data.message || 'Gagal mengubah kata sandi.',
                );
            }
            setCurrentPassword('');
            setPassword('');
            setPasswordConfirmation('');
            setPasswordSuccess(data.message || 'Kata sandi berhasil diubah.');
        } catch (err) {
            setPasswordError(err.message || 'Terjadi kesalahan.');
        } finally {
            setSavingPassword(false);
        }
    };

    return (
        <div className="space-y-6">
            <div className="grid gap-6 lg:grid-cols-12">
                {/* Left Column: Account & Security Forms */}
                <div className="space-y-6 lg:col-span-7">
                    {/* Informasi Akun */}
                    <form
                        onSubmit={handleSaveInfo}
                        className="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs dark:border-white/10 dark:bg-gray-900"
                    >
                        <div className="flex items-center gap-2.5 border-b border-slate-100 pb-4 dark:border-white/10">
                            <div className="flex size-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                                <User className="size-4" />
                            </div>
                            <div>
                                <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Informasi Akun
                                </h3>
                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                    Perbarui nama tampilan dan email login Anda.
                                </p>
                            </div>
                        </div>

                        {infoError && (
                            <div className="mt-4 flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                <AlertCircle className="size-4 shrink-0" />
                                {infoError}
                            </div>
                        )}
                        {infoSuccess && (
                            <div className="mt-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <CheckCircle2 className="size-4 shrink-0" />
                                {infoSuccess}
                            </div>
                        )}

                        <div className="mt-4 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    Nama Lengkap
                                </label>
                                <div className="relative mt-1.5">
                                    <User className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                                    <input
                                        type="text"
                                        required
                                        value={name}
                                        onChange={(e) =>
                                            setName(e.target.value)
                                        }
                                        className="h-10 w-full rounded-xl border border-slate-200 bg-white pr-3.5 pl-9 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                            </div>
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    Email
                                </label>
                                <div className="relative mt-1.5">
                                    <Mail className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                                    <input
                                        type="email"
                                        required
                                        value={email}
                                        onChange={(e) =>
                                            setEmail(e.target.value)
                                        }
                                        className="h-10 w-full rounded-xl border border-slate-200 bg-white pr-3.5 pl-9 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="mt-5 flex justify-end">
                            <button
                                type="submit"
                                disabled={savingInfo}
                                className="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-blue-700 disabled:opacity-60"
                            >
                                {savingInfo ? (
                                    <Loader2 className="size-3.5 animate-spin" />
                                ) : (
                                    <Save className="size-3.5" />
                                )}
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>

                    {/* Keamanan & Kata Sandi */}
                    <form
                        onSubmit={handleSavePassword}
                        className="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs dark:border-white/10 dark:bg-gray-900"
                    >
                        <div className="flex items-center justify-between gap-2 border-b border-slate-100 pb-4 dark:border-white/10">
                            <div className="flex items-center gap-2.5">
                                <div className="flex size-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                                    <Lock className="size-4" />
                                </div>
                                <div>
                                    <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                        Keamanan & Kata Sandi
                                    </h3>
                                    <p className="text-xs text-slate-500 dark:text-slate-400">
                                        Gunakan kata sandi minimal 8 karakter.
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setShowPasswords((v) => !v)}
                                className="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300"
                            >
                                {showPasswords ? (
                                    <EyeOff className="size-3.5" />
                                ) : (
                                    <Eye className="size-3.5" />
                                )}
                                {showPasswords ? 'Sembunyikan' : 'Tampilkan'}
                            </button>
                        </div>

                        {passwordError && (
                            <div className="mt-4 flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                <AlertCircle className="size-4 shrink-0" />
                                {passwordError}
                            </div>
                        )}
                        {passwordSuccess && (
                            <div className="mt-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                                <CheckCircle2 className="size-4 shrink-0" />
                                {passwordSuccess}
                            </div>
                        )}

                        <div className="mt-4 space-y-3.5">
                            <div>
                                <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    Kata Sandi Saat Ini
                                </label>
                                <input
                                    type={showPasswords ? 'text' : 'password'}
                                    required
                                    value={currentPassword}
                                    onChange={(e) =>
                                        setCurrentPassword(e.target.value)
                                    }
                                    className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        Kata Sandi Baru
                                    </label>
                                    <input
                                        type={
                                            showPasswords ? 'text' : 'password'
                                        }
                                        required
                                        minLength={8}
                                        value={password}
                                        onChange={(e) =>
                                            setPassword(e.target.value)
                                        }
                                        className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        Konfirmasi Kata Sandi Baru
                                    </label>
                                    <input
                                        type={
                                            showPasswords ? 'text' : 'password'
                                        }
                                        required
                                        minLength={8}
                                        value={passwordConfirmation}
                                        onChange={(e) =>
                                            setPasswordConfirmation(
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1.5 h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="mt-5 flex justify-end">
                            <button
                                type="submit"
                                disabled={savingPassword}
                                className="inline-flex cursor-pointer items-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-xs font-bold text-white shadow-xs hover:bg-slate-800 disabled:opacity-60 dark:bg-white/15 dark:hover:bg-white/25"
                            >
                                {savingPassword ? (
                                    <Loader2 className="size-3.5 animate-spin" />
                                ) : (
                                    <KeyRound className="size-3.5" />
                                )}
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>
                </div>

                {/* Right Column: Kepegawaian Terkait */}
                <div className="lg:col-span-5">
                    <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                        <div className="flex items-center gap-2.5 border-b border-slate-100 pb-4 dark:border-white/10">
                            <div className="flex size-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                <Briefcase className="size-4" />
                            </div>
                            <div>
                                <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                    Data Kepegawaian Terkait
                                </h3>
                                <p className="text-xs text-slate-500 dark:text-slate-400">
                                    Informasi karyawan yang terhubung ke akun.
                                </p>
                            </div>
                        </div>

                        {karyawan ? (
                            <div className="mt-4 space-y-3">
                                {[
                                    ['NIK', karyawan.nik, IdCard],
                                    [
                                        'Departemen',
                                        karyawan.departemen,
                                        Briefcase,
                                    ],
                                    [
                                        'Posisi / Jabatan',
                                        karyawan.posisi,
                                        User,
                                    ],
                                    ['No. Telepon', karyawan.no_hp, Phone],
                                    [
                                        'Tanggal Bergabung',
                                        karyawan.tanggal_masuk,
                                        Calendar,
                                    ],
                                    [
                                        'Status',
                                        karyawan.status,
                                        CheckCircle2,
                                    ],
                                ].map(([lbl, val, Icon]) => (
                                    <div
                                        key={lbl}
                                        className="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50/70 px-3.5 py-2.5 dark:border-white/10 dark:bg-white/5"
                                    >
                                        <span className="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                                            <Icon className="size-3.5 text-slate-400" />
                                            {lbl}
                                        </span>
                                        <span className="text-xs font-bold text-slate-900 dark:text-white">
                                            {val || '-'}
                                        </span>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div className="mt-4 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 text-xs leading-relaxed text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
                                Akun ini bertipe{' '}
                                <strong>Administrator / Non-Karyawan</strong>{' '}
                                dan tidak tertaut ke tabel Data Karyawan.
                            </div>
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

const rootEl = document.getElementById('admin-profile-root');
const propsEl = document.getElementById('admin-profile-props');

if (rootEl && propsEl) {
    const props = JSON.parse(propsEl.textContent || '{}');
    createRoot(rootEl).render(
        <AdminProfileApp
            initialUser={props.user}
            karyawan={props.karyawan}
            endpoints={props.endpoints}
            csrfToken={props.csrfToken}
        />,
    );
}

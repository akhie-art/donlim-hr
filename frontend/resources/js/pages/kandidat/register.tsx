import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    Eye,
    EyeOff,
    KeyRound,
    Loader2,
    Mail,
    RefreshCw,
    UserPlus,
} from 'lucide-react';
import * as React from 'react';
import { GoogleAuthButton } from '@/components/kandidat/GoogleAuthButton';
import { NikBoxInput } from '@/components/kandidat/nik-box-input';
import { useLanguage } from '@/components/language-provider';
import { Button } from '@/components/ui/button';
import { Image } from '@/components/ui/image';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PublicLayout } from '@/layouts/public-layout';

const GLASS_INPUT =
    'mt-1.5 h-10 rounded-xl border-white/90 bg-white/85 shadow-2xs ring-1 ring-slate-200/70 focus:bg-white';

function normalizePhoneInput(raw: string): string {
    let digits = raw.replace(/\D/g, '');
    if (digits.startsWith('62')) {
        digits = '0' + digits.slice(2);
    }
    return digits.slice(0, 13);
}

function CandidateRegisterContent() {
    const { locale } = useLanguage();
    const page = usePage<{
        otpPendingEmail?: string | null;
        googlePending?: { google_id: string; email: string; name: string; otp_verified?: boolean } | null;
        flash?: { kandidat_notice?: string | null };
    }>();
    const otpPendingEmail = page.props.otpPendingEmail ?? null;
    const googlePending = page.props.googlePending ?? null;
    const isGoogleOtpStep = Boolean(googlePending && !googlePending.otp_verified);
    const activeOtpEmail = otpPendingEmail ?? (isGoogleOtpStep ? googlePending?.email : null);
    const notice = page.props.flash?.kandidat_notice ?? null;

    const [showPassword, setShowPassword] = React.useState(false);
    const [showPasswordConfirm, setShowPasswordConfirm] = React.useState(false);
    const [countdown, setCountdown] = React.useState(activeOtpEmail ? 60 : 0);

    React.useEffect(() => {
        if (activeOtpEmail) setCountdown(60);
    }, [activeOtpEmail]);

    React.useEffect(() => {
        if (countdown <= 0) return;
        const t = setTimeout(() => setCountdown((c) => Math.max(0, c - 1)), 1000);
        return () => clearTimeout(t);
    }, [countdown]);

    const form = useForm({
        name: '',
        nik: '',
        email: '',
        no_hp: '',
        password: '',
        password_confirmation: '',
    });

    const otpForm = useForm({
        code: '',
    });

    const googleForm = useForm({
        name: googlePending?.name ?? '',
        nik: '',
        no_hp: '',
        password: '',
        password_confirmation: '',
    });

    React.useEffect(() => {
        if (googlePending?.name && !googleForm.data.name) {
            googleForm.setData('name', googlePending.name);
        }
    }, [googlePending?.name]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/kandidat/daftar');
    };

    const handleVerifyOtp = (e: React.FormEvent) => {
        e.preventDefault();
        otpForm.post(isGoogleOtpStep ? '/kandidat/daftar/google-verify-otp' : '/kandidat/daftar/verify-otp');
    };

    const handleResendOtp = () => {
        if (countdown > 0) return;
        router.post(
            isGoogleOtpStep ? '/kandidat/daftar/google-resend-otp' : '/kandidat/daftar/resend-otp',
            {},
            {
                preserveScroll: true,
                onSuccess: () => setCountdown(60),
            },
        );
    };

    const handleCancelFlow = () => {
        router.post('/kandidat/daftar/batal-otp');
    };

    const handleCompleteGoogle = (e: React.FormEvent) => {
        e.preventDefault();
        googleForm.post('/kandidat/daftar/google-complete');
    };

    return (
        <section className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#EAF2FF] via-[#F6F9FF] to-[#FFF5EB] px-4 py-12 sm:px-6">
            {/* Ambient Soft Glass Orbs */}
            <div
                aria-hidden="true"
                className="pointer-events-none fixed inset-0 overflow-hidden"
            >
                <div className="absolute -top-28 -left-24 size-96 rounded-full bg-blue-400/20 blur-3xl" />
                <div className="absolute top-12 -right-24 size-80 rounded-full bg-amber-300/22 blur-3xl" />
                <div className="absolute -bottom-32 left-1/3 size-96 rounded-full bg-indigo-300/18 blur-3xl" />
            </div>

            <div className="relative z-10 w-full max-w-lg">
                <div className="mb-5 flex items-center justify-between px-1">
                    <Link href="/" className="inline-flex items-center">
                        <Image
                            src="/image/donlim.svg"
                            alt="PT Donlim Technology Indonesia"
                            width={112}
                            height={36}
                            className="h-7 w-auto object-contain"
                        />
                    </Link>
                    <Link
                        href="/kandidat/masuk"
                        className="inline-flex items-center gap-1 rounded-full border border-white/80 bg-white/70 px-3 py-1 text-xs font-medium text-slate-600 backdrop-blur-md transition-colors hover:bg-white hover:text-[#0547D4]"
                    >
                        <ArrowLeft className="size-3.5" />
                        {locale === 'zh' ? '返回登录' : 'Kembali ke Masuk'}
                    </Link>
                </div>

                <div className="rounded-3xl border border-white/85 bg-white/72 p-6 shadow-[0_12px_40px_rgba(15,23,42,0.07)] ring-1 ring-slate-900/[0.04] backdrop-blur-2xl sm:p-8">
                    <span className="inline-flex items-center gap-1.5 rounded-full border border-white/90 bg-white/80 px-2.5 py-0.5 text-[11px] font-semibold text-[#0547D4] shadow-2xs">
                        <span className="size-1.5 rounded-full bg-[#0547D4]" />
                        {locale === 'zh' ? '候选人门户' : 'Portal Kandidat'}
                    </span>
                    <h1 className="mt-3 font-heading text-2xl font-bold text-[#0B2545]">
                        {locale === 'zh'
                            ? '注册候选人账号'
                            : 'Daftar Akun Kandidat'}
                    </h1>
                    <p className="mt-1.5 text-sm text-slate-600">
                        {locale === 'zh'
                            ? '注册一次即可保存个人资料、随时查询多份应聘进度，并快速进入测评与入职资料上传。'
                            : 'Daftar sekali untuk menyimpan biodata, memantau semua lamaran Anda, serta mengakses psikotes dan pemberkasan dalam satu tempat.'}
                    </p>

                    {notice && (
                        <div className="mt-4 flex items-start gap-2 rounded-2xl border border-blue-200/80 bg-blue-50/80 px-3.5 py-2.5 text-xs font-medium text-[#0B2545]">
                            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-[#0547D4]" />
                            <span>{notice}</span>
                        </div>
                    )}

                    {activeOtpEmail ? (
                        <form onSubmit={handleVerifyOtp} className="mt-6 space-y-4">
                            <div className="rounded-2xl border border-blue-100 bg-blue-50/60 p-4 text-xs text-slate-700">
                                <div className="flex items-center gap-2 font-semibold text-[#0547D4]">
                                    <Mail className="size-4" />
                                    <span>
                                        {isGoogleOtpStep
                                            ? 'Verifikasi OTP Akun Google'
                                            : 'Verifikasi Email Diperlukan'}
                                    </span>
                                </div>
                                <p className="mt-1 leading-relaxed">
                                    Masukkan 6 digit kode verifikasi yang telah dikirim ke{' '}
                                    <strong className="text-slate-900">{activeOtpEmail}</strong>
                                    {isGoogleOtpStep
                                        ? ' sebelum melengkapi NIK & No. HP.'
                                        : '.'}
                                </p>
                            </div>

                            <div>
                                <Label htmlFor="otp-code" className="text-xs font-semibold text-slate-700">
                                    Kode Verifikasi (6 Digit) <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="otp-code"
                                    inputMode="numeric"
                                    maxLength={6}
                                    value={otpForm.data.code}
                                    onChange={(e) =>
                                        otpForm.setData('code', e.target.value.replace(/\D/g, '').slice(0, 6))
                                    }
                                    placeholder="000000"
                                    className={`${GLASS_INPUT} text-center font-mono text-lg tracking-[0.4em]`}
                                    required
                                />
                                {otpForm.errors.code && (
                                    <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                        <AlertCircle className="size-3.5 shrink-0" />
                                        {otpForm.errors.code}
                                    </p>
                                )}
                            </div>

                            <Button
                                type="submit"
                                disabled={otpForm.processing || otpForm.data.code.length !== 6}
                                className="h-10 w-full rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] font-semibold shadow-md shadow-blue-600/20"
                            >
                                {otpForm.processing ? (
                                    <Loader2 className="mr-2 size-4 animate-spin" />
                                ) : (
                                    <KeyRound className="mr-2 size-4" />
                                )}
                                Verifikasi & Aktivasi Akun
                            </Button>

                            <div className="flex items-center justify-between pt-1 text-xs">
                                <button
                                    type="button"
                                    disabled={countdown > 0}
                                    onClick={handleResendOtp}
                                    className="inline-flex cursor-pointer items-center gap-1 font-semibold text-[#0547D4] disabled:cursor-not-allowed disabled:text-slate-400"
                                >
                                    <RefreshCw className="size-3.5" />
                                    {countdown > 0 ? `Kirim Ulang (${countdown} dtk)` : 'Kirim Ulang Kode'}
                                </button>
                                <button
                                    type="button"
                                    onClick={handleCancelFlow}
                                    className="cursor-pointer font-medium text-slate-500 hover:text-slate-800"
                                >
                                    Ganti Email / Ulangi
                                </button>
                            </div>
                        </form>
                    ) : googlePending ? (
                        <form onSubmit={handleCompleteGoogle} className="mt-6 space-y-4">
                            <div className="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-xs text-emerald-900">
                                <p className="font-semibold">Email Google Terverifikasi</p>
                                <p className="mt-0.5 text-emerald-700">{googlePending.email}</p>
                            </div>

                            <div>
                                <Label htmlFor="google-name" className="text-xs font-semibold text-slate-700">
                                    Nama Lengkap (Sesuai KTP) <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="google-name"
                                    value={googleForm.data.name}
                                    onChange={(e) => googleForm.setData('name', e.target.value)}
                                    className={GLASS_INPUT}
                                    required
                                />
                                {googleForm.errors.name && (
                                    <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                        <AlertCircle className="size-3.5 shrink-0" />
                                        {googleForm.errors.name}
                                    </p>
                                )}
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="sm:col-span-2">
                                    <Label htmlFor="google-nik-0" className="mb-1.5 block text-xs font-semibold text-slate-700">
                                        NIK KTP (16 Digit) <span className="text-red-500">*</span>
                                    </Label>
                                    <NikBoxInput
                                        idPrefix="google-nik"
                                        value={googleForm.data.nik}
                                        onChange={(next) => googleForm.setData('nik', next)}
                                    />
                                    {googleForm.errors.nik && (
                                        <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                            <AlertCircle className="size-3.5 shrink-0" />
                                            {googleForm.errors.nik}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <div className="flex items-center justify-between gap-2">
                                        <Label htmlFor="google-hp" className="text-xs font-semibold text-slate-700">
                                            No. HP / WhatsApp <span className="text-red-500">*</span>
                                        </Label>
                                        <span className="font-mono text-[11px] font-medium text-slate-500">
                                            {googleForm.data.no_hp.length} / 13 digit
                                        </span>
                                    </div>
                                    <Input
                                        id="google-hp"
                                        type="tel"
                                        inputMode="numeric"
                                        maxLength={13}
                                        value={googleForm.data.no_hp}
                                        onChange={(e) =>
                                            googleForm.setData(
                                                'no_hp',
                                                normalizePhoneInput(e.target.value),
                                            )
                                        }
                                        placeholder="081234567890"
                                        className={`${GLASS_INPUT} font-mono`}
                                        required
                                    />
                                    {googleForm.errors.no_hp && (
                                        <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                            <AlertCircle className="size-3.5 shrink-0" />
                                            {googleForm.errors.no_hp}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div>
                                <Label htmlFor="google-email" className="text-xs font-semibold text-slate-700">
                                    Email <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="google-email"
                                    type="email"
                                    value={googlePending.email}
                                    readOnly
                                    className={`${GLASS_INPUT} bg-slate-100/80 text-slate-600`}
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="google-password" className="text-xs font-semibold text-slate-700">
                                        Kata Sandi (min. 8 karakter) <span className="text-red-500">*</span>
                                    </Label>
                                    <div className="relative mt-1.5">
                                        <Input
                                            id="google-password"
                                            type={showPassword ? 'text' : 'password'}
                                            value={googleForm.data.password}
                                            onChange={(e) => googleForm.setData('password', e.target.value)}
                                            className="h-10 rounded-xl border-white/90 bg-white/85 pr-10 shadow-2xs ring-1 ring-slate-200/70 focus:bg-white"
                                            required
                                        />
                                        <button
                                            type="button"
                                            onClick={() => setShowPassword((prev) => !prev)}
                                            className="absolute top-1/2 right-2.5 flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100/80 hover:text-slate-700"
                                        >
                                            {showPassword ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                                        </button>
                                    </div>
                                    {googleForm.errors.password && (
                                        <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                            <AlertCircle className="size-3.5 shrink-0" />
                                            {googleForm.errors.password}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <Label htmlFor="google-password-confirm" className="text-xs font-semibold text-slate-700">
                                        Ulangi Kata Sandi <span className="text-red-500">*</span>
                                    </Label>
                                    <div className="relative mt-1.5">
                                        <Input
                                            id="google-password-confirm"
                                            type={showPasswordConfirm ? 'text' : 'password'}
                                            value={googleForm.data.password_confirmation}
                                            onChange={(e) =>
                                                googleForm.setData('password_confirmation', e.target.value)
                                            }
                                            className="h-10 rounded-xl border-white/90 bg-white/85 pr-10 shadow-2xs ring-1 ring-slate-200/70 focus:bg-white"
                                            required
                                        />
                                        <button
                                            type="button"
                                            onClick={() => setShowPasswordConfirm((prev) => !prev)}
                                            className="absolute top-1/2 right-2.5 flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100/80 hover:text-slate-700"
                                        >
                                            {showPasswordConfirm ? (
                                                <EyeOff className="size-4" />
                                            ) : (
                                                <Eye className="size-4" />
                                            )}
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <Button
                                type="submit"
                                disabled={googleForm.processing}
                                className="h-10 w-full rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] font-semibold shadow-md shadow-blue-600/20"
                            >
                                {googleForm.processing ? (
                                    <Loader2 className="mr-2 size-4 animate-spin" />
                                ) : (
                                    <UserPlus className="mr-2 size-4" />
                                )}
                                Selesaikan Pendaftaran
                            </Button>

                            <button
                                type="button"
                                onClick={handleCancelFlow}
                                className="w-full cursor-pointer text-center text-xs font-medium text-slate-500 hover:text-slate-800"
                            >
                                Batal & kembali ke form pendaftaran
                            </button>
                        </form>
                    ) : (
                    <>
                    <form onSubmit={handleSubmit} className="mt-6 space-y-4">
                        <div>
                            <Label
                                htmlFor="reg-name"
                                className="text-xs font-semibold text-slate-700"
                            >
                                {locale === 'zh'
                                    ? '完整姓名（与身份证一致）'
                                    : 'Nama Lengkap (Sesuai KTP)'}{' '}
                                <span className="text-red-500">*</span>
                            </Label>
                            <Input
                                id="reg-name"
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                                className={GLASS_INPUT}
                                required
                            />
                            {form.errors.name && (
                                <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                    <AlertCircle className="size-3.5 shrink-0" />
                                    {form.errors.name}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="sm:col-span-2">
                                <Label
                                    htmlFor="reg-nik-0"
                                    className="mb-1.5 block text-xs font-semibold text-slate-700"
                                >
                                    NIK KTP (16 Digit){' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <NikBoxInput
                                    idPrefix="reg-nik"
                                    value={form.data.nik}
                                    onChange={(next) => form.setData('nik', next)}
                                />
                                {form.errors.nik && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {form.errors.nik}
                                    </p>
                                )}
                            </div>
                            <div>
                                <div className="flex items-center justify-between gap-2">
                                    <Label
                                        htmlFor="reg-hp"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? 'WhatsApp 手机号'
                                            : 'No. HP / WhatsApp'}{' '}
                                        <span className="text-red-500">*</span>
                                    </Label>
                                    <span className="font-mono text-[11px] font-medium text-slate-500">
                                        {form.data.no_hp.length} / 13 digit
                                    </span>
                                </div>
                                <Input
                                    id="reg-hp"
                                    type="tel"
                                    inputMode="numeric"
                                    maxLength={13}
                                    value={form.data.no_hp}
                                    onChange={(e) =>
                                        form.setData(
                                            'no_hp',
                                            normalizePhoneInput(e.target.value),
                                        )
                                    }
                                    placeholder="081234567890"
                                    className={`${GLASS_INPUT} font-mono`}
                                    required
                                />
                                {form.errors.no_hp && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {form.errors.no_hp}
                                    </p>
                                )}
                            </div>
                        </div>

                        <div>
                            <Label
                                htmlFor="reg-email"
                                className="text-xs font-semibold text-slate-700"
                            >
                                Email <span className="text-red-500">*</span>
                            </Label>
                            <Input
                                id="reg-email"
                                type="email"
                                value={form.data.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                                placeholder="nama@email.com"
                                className={GLASS_INPUT}
                                required
                            />
                            {form.errors.email && (
                                <p className="mt-1 text-xs text-red-600">
                                    {form.errors.email}
                                </p>
                            )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label
                                    htmlFor="reg-pass"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    {locale === 'zh'
                                        ? '密码（至少 8 位）'
                                        : 'Kata Sandi (min. 8 karakter)'}{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <div className="relative mt-1.5">
                                    <Input
                                        id="reg-pass"
                                        type={
                                            showPassword ? 'text' : 'password'
                                        }
                                        value={form.data.password}
                                        onChange={(e) =>
                                            form.setData(
                                                'password',
                                                e.target.value,
                                            )
                                        }
                                        className="h-10 rounded-xl border-white/90 bg-white/85 pr-10 shadow-2xs ring-1 ring-slate-200/70 focus:bg-white"
                                        required
                                    />
                                    <button
                                        type="button"
                                        aria-label={
                                            showPassword
                                                ? locale === 'zh'
                                                    ? '隐藏密码'
                                                    : 'Sembunyikan kata sandi'
                                                : locale === 'zh'
                                                  ? '显示密码'
                                                  : 'Tampilkan kata sandi'
                                        }
                                        onClick={() =>
                                            setShowPassword((prev) => !prev)
                                        }
                                        className="absolute top-1/2 right-2.5 flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100/80 hover:text-slate-700"
                                    >
                                        {showPassword ? (
                                            <EyeOff className="size-4" />
                                        ) : (
                                            <Eye className="size-4" />
                                        )}
                                    </button>
                                </div>
                                {form.errors.password && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {form.errors.password}
                                    </p>
                                )}
                            </div>
                            <div>
                                <Label
                                    htmlFor="reg-pass-confirm"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    {locale === 'zh'
                                        ? '确认密码'
                                        : 'Ulangi Kata Sandi'}{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <div className="relative mt-1.5">
                                    <Input
                                        id="reg-pass-confirm"
                                        type={
                                            showPasswordConfirm
                                                ? 'text'
                                                : 'password'
                                        }
                                        value={form.data.password_confirmation}
                                        onChange={(e) =>
                                            form.setData(
                                                'password_confirmation',
                                                e.target.value,
                                            )
                                        }
                                        className="h-10 rounded-xl border-white/90 bg-white/85 pr-10 shadow-2xs ring-1 ring-slate-200/70 focus:bg-white"
                                        required
                                    />
                                    <button
                                        type="button"
                                        aria-label={
                                            showPasswordConfirm
                                                ? locale === 'zh'
                                                    ? '隐藏确认密码'
                                                    : 'Sembunyikan ulangi kata sandi'
                                                : locale === 'zh'
                                                  ? '显示确认密码'
                                                  : 'Tampilkan ulangi kata sandi'
                                        }
                                        onClick={() =>
                                            setShowPasswordConfirm(
                                                (prev) => !prev,
                                            )
                                        }
                                        className="absolute top-1/2 right-2.5 flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100/80 hover:text-slate-700"
                                    >
                                        {showPasswordConfirm ? (
                                            <EyeOff className="size-4" />
                                        ) : (
                                            <Eye className="size-4" />
                                        )}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="h-10 w-full rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] font-semibold shadow-md shadow-blue-600/20 hover:from-[#043bb2] hover:to-[#0547D4]"
                        >
                            {form.processing ? (
                                <Loader2 className="mr-2 size-4 animate-spin" />
                            ) : (
                                <UserPlus className="mr-2 size-4" />
                            )}
                            {locale === 'zh'
                                ? '创建候选人账号'
                                : 'Daftar & Kirim Kode Verifikasi'}
                        </Button>
                    </form>

                    <div className="my-4 flex items-center gap-3">
                        <div className="h-px flex-1 bg-slate-200/80" />
                        <span className="text-[11px] font-medium text-slate-400">
                            {locale === 'zh' ? '或' : 'atau'}
                        </span>
                        <div className="h-px flex-1 bg-slate-200/80" />
                    </div>

                    <GoogleAuthButton
                        label={
                            locale === 'zh'
                                ? '使用 Google 账号注册'
                                : 'Daftar dengan Google'
                        }
                    />
                    </>
                    )}

                    <p className="mt-6 text-center text-xs text-slate-600">
                        {locale === 'zh'
                            ? '已有账号？'
                            : 'Sudah memiliki akun?'}{' '}
                        <Link
                            href="/kandidat/masuk"
                            className="font-semibold text-[#0547D4] hover:underline"
                        >
                            {locale === 'zh' ? '直接登录' : 'Masuk di sini'}
                        </Link>
                    </p>
                </div>
            </div>
        </section>
    );
}

export default function CandidateRegisterPage() {
    return (
        <PublicLayout examMode>
            <Head title="Daftar Portal Kandidat | PT Donlim Technology Indonesia" />
            <CandidateRegisterContent />
        </PublicLayout>
    );
}

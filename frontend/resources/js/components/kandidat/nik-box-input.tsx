import { CheckCircle2 } from 'lucide-react';
import * as React from 'react';

export function NikBoxInput({
    value = '',
    onChange,
    idPrefix = 'nik',
}: {
    value: string;
    onChange: (next: string) => void;
    idPrefix?: string;
}) {
    const inputRefs = React.useRef<Array<HTMLInputElement | null>>([]);
    const digits = React.useMemo(() => {
        const clean = (value || '').replace(/\D/g, '').slice(0, 16);
        return Array.from({ length: 16 }, (_, i) => clean[i] ?? '');
    }, [value]);

    const filledCount = digits.filter(Boolean).length;

    const updateAt = (index: number, char: string) => {
        const next = [...digits];
        next[index] = char;
        onChange(next.join(''));
    };

    const handleChange = (index: number, raw: string) => {
        const clean = raw.replace(/\D/g, '');
        if (!clean) {
            updateAt(index, '');
            return;
        }
        if (clean.length > 1) {
            const next = [...digits];
            for (let i = 0; i < clean.length && index + i < 16; i++) {
                next[index + i] = clean[i];
            }
            onChange(next.join(''));
            const focusIdx = Math.min(15, index + clean.length);
            inputRefs.current[focusIdx]?.focus();
            return;
        }
        updateAt(index, clean[0]);
        if (index < 15) {
            inputRefs.current[index + 1]?.focus();
        }
    };

    const handleKeyDown = (
        index: number,
        e: React.KeyboardEvent<HTMLInputElement>,
    ) => {
        if (e.key === 'Backspace') {
            if (digits[index]) {
                e.preventDefault();
                updateAt(index, '');
            } else if (index > 0) {
                e.preventDefault();
                updateAt(index - 1, '');
                inputRefs.current[index - 1]?.focus();
            }
        } else if (e.key === 'ArrowLeft' && index > 0) {
            e.preventDefault();
            inputRefs.current[index - 1]?.focus();
        } else if (e.key === 'ArrowRight' && index < 15) {
            e.preventDefault();
            inputRefs.current[index + 1]?.focus();
        }
    };

    const handlePaste = (
        index: number,
        e: React.ClipboardEvent<HTMLInputElement>,
    ) => {
        const pasted = e.clipboardData
            .getData('text')
            .replace(/\D/g, '')
            .slice(0, 16);
        if (!pasted) return;
        e.preventDefault();
        if (pasted.length === 16) {
            onChange(pasted);
            inputRefs.current[15]?.focus();
            return;
        }
        const next = [...digits];
        for (let i = 0; i < pasted.length && index + i < 16; i++) {
            next[index + i] = pasted[i];
        }
        onChange(next.join(''));
        const focusIdx = Math.min(15, index + pasted.length);
        inputRefs.current[focusIdx]?.focus();
    };

    return (
        <div className="space-y-2">
            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                {[0, 4, 8, 12].map((groupStart) => (
                    <div
                        key={groupStart}
                        className="grid grid-cols-4 gap-1.5 rounded-xl border border-slate-200/90 bg-slate-50/80 p-1.5"
                    >
                        {[0, 1, 2, 3].map((offset) => {
                            const idx = groupStart + offset;
                            const digit = digits[idx];
                            return (
                                <input
                                    key={`${idPrefix}-${idx}`}
                                    id={
                                        idx === 0
                                            ? `${idPrefix}-0`
                                            : undefined
                                    }
                                    ref={(el) => {
                                        inputRefs.current[idx] = el;
                                    }}
                                    type="text"
                                    inputMode="numeric"
                                    maxLength={16}
                                    aria-label={`Digit NIK ke-${idx + 1}`}
                                    value={digit}
                                    onChange={(e) =>
                                        handleChange(idx, e.target.value)
                                    }
                                    onKeyDown={(e) => handleKeyDown(idx, e)}
                                    onPaste={(e) => handlePaste(idx, e)}
                                    onFocus={(e) => e.currentTarget.select()}
                                    className={`h-10 w-full rounded-lg border px-0 text-center font-mono text-base font-bold transition outline-none ${
                                        digit
                                            ? 'border-blue-500 bg-white text-slate-900 shadow-2xs ring-1 ring-blue-500/20'
                                            : 'border-slate-200 bg-white text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20'
                                    }`}
                                />
                            );
                        })}
                    </div>
                ))}
            </div>
            <div className="flex items-center justify-between text-[11px]">
                <span className="text-slate-500">
                    Bisa langsung tempel (paste) 16 digit NIK sekaligus.
                </span>
                <span
                    className={`inline-flex items-center gap-1 font-mono font-semibold ${
                        filledCount === 16
                            ? 'text-emerald-600'
                            : 'text-slate-500'
                    }`}
                >
                    {filledCount === 16 && (
                        <CheckCircle2 className="size-3.5" />
                    )}
                    {filledCount} / 16 digit
                </span>
            </div>
        </div>
    );
}

import * as React from 'react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { cn } from '@/lib/utils';

export interface PortalSelectOption {
    value: string;
    label: string;
}

const EMPTY_SENTINEL = '__empty__';

export function PortalSelect({
    id,
    value,
    onValueChange,
    options,
    placeholder = 'Pilih...',
    allowEmpty = true,
    emptyLabel,
    className,
    triggerClassName,
}: {
    id?: string;
    value: string;
    onValueChange: (val: string) => void;
    options: Array<PortalSelectOption | string>;
    placeholder?: string;
    allowEmpty?: boolean;
    emptyLabel?: string;
    className?: string;
    triggerClassName?: string;
}) {
    const normalizedOptions: PortalSelectOption[] = React.useMemo(
        () =>
            options.map((opt) =>
                typeof opt === 'string'
                    ? { value: opt, label: opt }
                    : opt,
            ),
        [options],
    );

    const hasCurrentValue =
        Boolean(value) && normalizedOptions.some((o) => o.value === value);

    const selectValue = value === '' ? EMPTY_SENTINEL : value;

    return (
        <div className={cn('w-full', className)}>
            <Select
                value={selectValue}
                onValueChange={(next) =>
                    onValueChange(next === EMPTY_SENTINEL ? '' : next)
                }
            >
                <SelectTrigger
                    id={id}
                    className={cn(
                        'mt-1.5 h-10 w-full cursor-pointer rounded-xl border border-white/90 bg-white/85 px-3.5 text-sm font-medium text-slate-900 shadow-2xs ring-1 ring-slate-200/70 transition-all hover:bg-white focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-500/20 data-[placeholder]:text-slate-400',
                        triggerClassName,
                    )}
                >
                    <SelectValue placeholder={placeholder} />
                </SelectTrigger>
                <SelectContent className="max-h-72 rounded-xl border border-slate-200/90 bg-white/95 p-1 shadow-xl backdrop-blur-xl">
                    {allowEmpty && (
                        <SelectItem
                            value={EMPTY_SENTINEL}
                            className="cursor-pointer rounded-lg text-slate-500"
                        >
                            {emptyLabel ?? placeholder}
                        </SelectItem>
                    )}
                    {Boolean(value) && !hasCurrentValue && (
                        <SelectItem
                            value={value}
                            className="cursor-pointer rounded-lg font-medium text-slate-800"
                        >
                            {value}
                        </SelectItem>
                    )}
                    {normalizedOptions.map((opt) => (
                        <SelectItem
                            key={opt.value}
                            value={opt.value}
                            className="cursor-pointer rounded-lg font-medium text-slate-800"
                        >
                            {opt.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

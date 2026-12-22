import React, { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import {
    ExternalLink,
    Eye,
    GripHorizontal,
    Maximize2,
    Minimize2,
    RotateCcw,
    X,
} from 'lucide-react';

export default function DocPreviewModal({ doc, onClose, isZh = false }) {
    const [offset, setOffset] = useState({ x: 0, y: 0 });
    const [maximized, setMaximized] = useState(false);
    const dragRef = useRef(null);

    useEffect(() => {
        setOffset({ x: 0, y: 0 });
        setMaximized(false);
    }, [doc?.url, doc?.label]);

    useEffect(() => {
        if (!doc) return;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                e.stopPropagation();
                onClose();
            }
        };
        document.addEventListener('keydown', onKeyDown, true);
        return () => document.removeEventListener('keydown', onKeyDown, true);
    }, [doc, onClose]);

    useEffect(() => {
        const onPointerMove = (e) => {
            const drag = dragRef.current;
            if (!drag) return;
            setOffset({
                x: drag.startOffsetX + (e.clientX - drag.startX),
                y: drag.startOffsetY + (e.clientY - drag.startY),
            });
        };
        const onPointerUp = () => {
            dragRef.current = null;
        };
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp);
        window.addEventListener('pointercancel', onPointerUp);
        return () => {
            window.removeEventListener('pointermove', onPointerMove);
            window.removeEventListener('pointerup', onPointerUp);
            window.removeEventListener('pointercancel', onPointerUp);
        };
    }, []);

    if (!doc) return null;

    const handleHeaderPointerDown = (e) => {
        if (maximized || e.target.closest('a, button')) return;
        e.preventDefault();
        dragRef.current = {
            startX: e.clientX,
            startY: e.clientY,
            startOffsetX: offset.x,
            startOffsetY: offset.y,
        };
    };

    const isMoved = offset.x !== 0 || offset.y !== 0;

    return createPortal(
        <div
            role="dialog"
            aria-modal="true"
            aria-label={doc.label}
            onClick={onClose}
            className="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/55 p-4 backdrop-blur-xs"
        >
            <div
                onClick={(e) => e.stopPropagation()}
                style={
                    maximized
                        ? undefined
                        : {
                              transform: `translate3d(${offset.x}px, ${offset.y}px, 0)`,
                          }
                }
                className={`flex flex-col overflow-hidden border border-gray-200 bg-white shadow-2xl dark:border-white/10 dark:bg-gray-900 ${
                    maximized
                        ? 'h-[94vh] w-[96vw] max-w-none rounded-2xl'
                        : 'max-h-[90vh] w-full max-w-3xl rounded-xl'
                }`}
            >
                <div
                    onPointerDown={handleHeaderPointerDown}
                    className={`flex items-center justify-between gap-3 border-b border-gray-200 bg-gray-50/70 px-5 py-3.5 select-none dark:border-white/10 dark:bg-white/[0.03] ${
                        maximized
                            ? ''
                            : 'cursor-grab active:cursor-grabbing'
                    }`}
                >
                    <div className="flex min-w-0 items-center gap-2.5">
                        <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            <Eye className="size-4" />
                        </span>
                        <div className="min-w-0">
                            <h3 className="truncate text-sm font-bold text-gray-900 dark:text-white">
                                {doc.label}
                            </h3>
                            <p className="flex items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                                <GripHorizontal className="size-3.5 text-gray-400" />
                                {isZh
                                    ? '可拖动标题栏移动窗口'
                                    : 'Geser header ini untuk memindahkan jendela'}
                            </p>
                        </div>
                    </div>
                    <div className="flex shrink-0 items-center gap-1.5">
                        {isMoved && !maximized && (
                            <button
                                type="button"
                                title={isZh ? '居中窗口' : 'Kembalikan ke tengah'}
                                onClick={() => setOffset({ x: 0, y: 0 })}
                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:bg-gray-100 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300"
                            >
                                <RotateCcw className="size-3.5" />
                            </button>
                        )}
                        <button
                            type="button"
                            title={
                                maximized
                                    ? isZh
                                        ? '还原窗口'
                                        : 'Perkecil jendela'
                                    : isZh
                                      ? '最大化'
                                      : 'Perbesar jendela'
                            }
                            onClick={() => setMaximized((m) => !m)}
                            className="flex size-8 cursor-pointer items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:bg-gray-100 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300"
                        >
                            {maximized ? (
                                <Minimize2 className="size-3.5" />
                            ) : (
                                <Maximize2 className="size-3.5" />
                            )}
                        </button>
                        <a
                            href={doc.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-primary-500 hover:text-primary-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200"
                        >
                            <span>
                                {isZh ? '新标签页打开' : 'Buka Tab Baru'}
                            </span>
                            <ExternalLink className="size-3.5" />
                        </a>
                        <button
                            type="button"
                            aria-label={isZh ? '关闭' : 'Tutup'}
                            onClick={onClose}
                            className="flex size-8 cursor-pointer items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10"
                        >
                            <X className="size-4" />
                        </button>
                    </div>
                </div>
                <div className="flex-1 overflow-auto bg-gray-100/80 p-4 dark:bg-gray-950">
                    {doc.is_image ? (
                        <div className="flex min-h-[300px] items-center justify-center">
                            <img
                                src={doc.url}
                                alt={doc.label}
                                className={`w-auto rounded-lg border border-gray-200 bg-white object-contain shadow-sm dark:border-white/10 ${
                                    maximized ? 'max-h-[82vh]' : 'max-h-[72vh]'
                                }`}
                            />
                        </div>
                    ) : (
                        <iframe
                            src={doc.url}
                            title={doc.label}
                            className={`w-full rounded-lg border border-gray-200 bg-white dark:border-white/10 ${
                                maximized ? 'h-[82vh]' : 'h-[72vh]'
                            }`}
                        />
                    )}
                </div>
            </div>
        </div>,
        document.body,
    );
}

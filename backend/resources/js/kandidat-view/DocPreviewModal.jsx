import React, { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import {
    AlertTriangle,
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
    const [size, setSize] = useState(null);
    const [maximized, setMaximized] = useState(false);
    const [interacting, setInteracting] = useState(false);
    const [loadError, setLoadError] = useState(false);
    const windowRef = useRef(null);
    const dragRef = useRef(null);
    const resizeRef = useRef(null);

    useEffect(() => {
        setOffset({ x: 0, y: 0 });
        setSize(null);
        setMaximized(false);
        setLoadError(false);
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
            if (drag) {
                const rawDx = e.clientX - drag.startX;
                const rawDy = e.clientY - drag.startY;
                const dx = Math.min(Math.max(rawDx, drag.minDx), drag.maxDx);
                const dy = Math.min(Math.max(rawDy, drag.minDy), drag.maxDy);
                setOffset({
                    x: drag.startOffsetX + dx,
                    y: drag.startOffsetY + dy,
                });
                return;
            }

            const resize = resizeRef.current;
            if (resize) {
                const maxW = Math.max(360, window.innerWidth - 24);
                const maxH = Math.max(280, window.innerHeight - 24);
                const nextW = Math.min(
                    Math.max(360, resize.startW + (e.clientX - resize.startX)),
                    maxW,
                );
                const nextH = Math.min(
                    Math.max(280, resize.startH + (e.clientY - resize.startY)),
                    maxH,
                );
                setSize({ width: nextW, height: nextH });
            }
        };

        const onPointerUp = () => {
            if (dragRef.current || resizeRef.current) {
                dragRef.current = null;
                resizeRef.current = null;
                setInteracting(false);
            }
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
        const rect = windowRef.current?.getBoundingClientRect();
        if (!rect) return;
        e.preventDefault();
        const minVisibleX = Math.min(160, rect.width);
        dragRef.current = {
            startX: e.clientX,
            startY: e.clientY,
            startOffsetX: offset.x,
            startOffsetY: offset.y,
            minDx: minVisibleX - rect.right,
            maxDx: window.innerWidth - minVisibleX - rect.left,
            minDy: 8 - rect.top,
            maxDy: window.innerHeight - 56 - rect.top,
        };
        setInteracting(true);
    };

    const handleResizePointerDown = (e) => {
        if (maximized) return;
        const rect = windowRef.current?.getBoundingClientRect();
        if (!rect) return;
        e.preventDefault();
        e.stopPropagation();
        resizeRef.current = {
            startX: e.clientX,
            startY: e.clientY,
            startW: rect.width,
            startH: rect.height,
        };
        setInteracting(true);
    };

    const isMoved = offset.x !== 0 || offset.y !== 0 || size !== null;

    const windowStyle = maximized
        ? undefined
        : {
              transform: `translate3d(${offset.x}px, ${offset.y}px, 0)`,
              ...(size
                  ? {
                        width: `${size.width}px`,
                        height: `${size.height}px`,
                    }
                  : {}),
          };

    return createPortal(
        <div
            role="dialog"
            aria-modal="false"
            aria-label={doc.label}
            className="pointer-events-none fixed inset-0 z-[9999] flex items-center justify-center p-4"
        >
            <div
                ref={windowRef}
                style={windowStyle}
                className={`pointer-events-auto relative flex flex-col overflow-hidden border border-gray-300 bg-white shadow-[0_24px_60px_-15px_rgba(15,23,42,0.38),0_0_0_1px_rgba(15,23,42,0.06)] dark:border-white/20 dark:bg-gray-900 dark:shadow-[0_24px_60px_-15px_rgba(0,0,0,0.8)] ${
                    maximized
                        ? 'h-[94vh] w-[96vw] max-w-none rounded-2xl'
                        : size
                          ? 'max-h-none max-w-none rounded-xl'
                          : 'max-h-[88vh] w-full max-w-2xl rounded-xl'
                }`}
            >
                <div
                    onPointerDown={handleHeaderPointerDown}
                    onDoubleClick={(e) => {
                        if (!e.target.closest('a, button')) {
                            setMaximized((m) => !m);
                        }
                    }}
                    className={`flex items-center justify-between gap-3 border-b border-gray-200 bg-gray-50 px-5 py-3 select-none dark:border-white/10 dark:bg-white/[0.04] ${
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
                                    ? '可拖动标题栏，后台数据可继续查看与滚动'
                                    : 'Geser jendela untuk mencocokkan data di belakang'}
                            </p>
                        </div>
                    </div>
                    <div className="flex shrink-0 items-center gap-1.5">
                        {isMoved && !maximized && (
                            <button
                                type="button"
                                title={
                                    isZh
                                        ? '重置位置与大小'
                                        : 'Reset posisi & ukuran'
                                }
                                onClick={() => {
                                    setOffset({ x: 0, y: 0 });
                                    setSize(null);
                                }}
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
                <div
                    className={`min-h-0 flex-1 overflow-auto bg-gray-100/80 p-4 dark:bg-gray-950 ${
                        interacting ? 'pointer-events-none select-none' : ''
                    }`}
                >
                    {doc.exists === false || loadError || !doc.url ? (
                        <div className="flex min-h-[260px] flex-col items-center justify-center rounded-xl border border-dashed border-amber-300 bg-amber-50/70 p-6 text-center dark:border-amber-500/35 dark:bg-amber-500/10">
                            <span className="mb-3 flex size-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300">
                                <AlertTriangle className="size-6" />
                            </span>
                            <h4 className="text-sm font-bold text-gray-900 dark:text-white">
                                {isZh
                                    ? '服务器中未找到该文件'
                                    : 'Berkas Tidak Ditemukan di Server'}
                            </h4>
                            <p className="mt-1.5 max-w-md text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                {isZh
                                    ? '数据库中有记录，但服务器存储目录中缺少物理文件（通常发生在未配置持久化存储的重新部署后）。请让候选人在门户重新上传，或挂载持久化存储（如 Clever Cloud FS Bucket）。'
                                    : 'Catatan berkas ada di database, tetapi file fisiknya tidak ditemukan di penyimpanan server (biasanya terjadi setelah redeploy tanpa penyimpanan persisten). Minta kandidat mengunggah ulang berkas di portal kandidat atau pastikan FS Bucket / S3 sudah terpasang.'}
                            </p>
                            {doc.path && (
                                <p className="mt-3 rounded-lg border border-amber-200 bg-white/80 px-3 py-1.5 font-mono text-[11px] text-gray-600 dark:border-amber-500/25 dark:bg-gray-900/70 dark:text-gray-300">
                                    {doc.path}
                                </p>
                            )}
                        </div>
                    ) : doc.is_image ? (
                        <div className="flex h-full min-h-[240px] items-center justify-center">
                            <img
                                src={doc.url}
                                alt={doc.label}
                                onError={() => setLoadError(true)}
                                className={`w-auto rounded-lg border border-gray-200 bg-white object-contain shadow-sm dark:border-white/10 ${
                                    maximized || size
                                        ? 'max-h-full max-w-full'
                                        : 'max-h-[68vh] max-w-full'
                                }`}
                            />
                        </div>
                    ) : (
                        <iframe
                            src={doc.url}
                            title={doc.label}
                            className={`w-full rounded-lg border border-gray-200 bg-white dark:border-white/10 ${
                                maximized || size ? 'h-full' : 'h-[68vh]'
                            }`}
                        />
                    )}
                </div>
                {!maximized && (
                    <div
                        role="presentation"
                        onPointerDown={handleResizePointerDown}
                        title={
                            isZh
                                ? '拖动调整窗口大小'
                                : 'Tarik untuk mengubah ukuran jendela'
                        }
                        className="absolute right-0 bottom-0 z-10 flex size-5 cursor-nwse-resize items-end justify-end p-1 text-gray-400 transition hover:text-gray-700 dark:text-gray-500 dark:hover:text-gray-300"
                    >
                        <svg
                            viewBox="0 0 12 12"
                            className="size-3"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="1.5"
                            strokeLinecap="round"
                        >
                            <path d="M11 5L5 11M11 9L9 11" />
                        </svg>
                    </div>
                )}
            </div>
        </div>,
        document.body,
    );
}

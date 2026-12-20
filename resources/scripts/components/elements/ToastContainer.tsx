import React, { useCallback, useEffect, useMemo } from 'react';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import {
    faCheckCircle,
    faExclamationCircle,
    faExclamationTriangle,
    faInfoCircle,
    faTimes,
} from '@fortawesome/free-solid-svg-icons';
import { Actions, useStoreActions, useStoreState } from 'easy-peasy';
import { ApplicationStore } from '@/state';
import { FlashMessage } from '@/state/flashes';
import { FlashMessageType } from '@/components/MessageBox';

const MAX_VISIBLE_TOASTS = 3;

const defaultTitle = (type: FlashMessageType): string => {
    switch (type) {
        case 'error':
            return 'Gagal';
        case 'success':
            return 'Berhasil';
        case 'warning':
            return 'Perhatian';
        default:
            return 'Informasi';
    }
};

type ToastTone = 'success' | 'warning' | 'danger' | 'info';

const toneOf = (type: FlashMessageType): ToastTone => (type === 'error' ? 'danger' : type);

const toneStyles: Record<ToastTone, { border: string; icon: string; action: string }> = {
    success: {
        border: 'border-l-success-500',
        icon: 'text-success-400',
        action: 'border-success-500/40 bg-success-500/10 text-success-300 hover:bg-success-500/20',
    },
    warning: {
        border: 'border-l-warning-500',
        icon: 'text-warning-400',
        action: 'border-warning-500/40 bg-warning-500/10 text-warning-300 hover:bg-warning-500/20',
    },
    danger: {
        border: 'border-l-danger-500',
        icon: 'text-danger-400',
        action: 'border-danger-500/40 bg-danger-500/10 text-danger-300 hover:bg-danger-500/20',
    },
    info: {
        border: 'border-l-info-500',
        icon: 'text-info-400',
        action: 'border-info-500/40 bg-info-500/10 text-info-300 hover:bg-info-500/20',
    },
};

const toneIcons: Record<ToastTone, typeof faInfoCircle> = {
    success: faCheckCircle,
    warning: faExclamationTriangle,
    danger: faExclamationCircle,
    info: faInfoCircle,
};

interface GroupedToast {
    key: string;
    type: FlashMessageType;
    title?: string;
    message: string;
    duration?: number;
    actionLabel?: string;
    onAction?: () => void;
    count: number;
    ids: string[];
    lastIndex: number;
}

interface ToastCardProps {
    toast: GroupedToast;
    onDismiss: (ids: string[]) => void;
}

const ToastCard = ({ toast, onDismiss }: ToastCardProps) => {
    const idKey = JSON.stringify(toast.ids);
    const tone = toneOf(toast.type);
    const style = toneStyles[tone];
    const icon = toneIcons[tone];

    useEffect(() => {
        const ids: string[] = JSON.parse(idKey);
        const timer = window.setTimeout(() => onDismiss(ids), toast.duration ?? 5000);
        return () => window.clearTimeout(timer);
    }, [toast.key, toast.count, toast.duration, idKey, onDismiss]);

    return (
        <div
            role={'alert'}
            className={
                'pointer-events-auto w-full rounded-lg border border-neutral-700 border-l-4 ' +
                `${style.border} bg-neutral-800 p-4 shadow-xl`
            }
        >
            <div className={'flex items-start gap-3'}>
                <FontAwesomeIcon icon={icon} className={'mt-0.5 ' + style.icon} />
                <div className={'min-w-0 flex-1'}>
                    <div className={'flex items-center gap-2'}>
                        <p className={'text-sm font-medium text-neutral-100'}>
                            {toast.title || defaultTitle(toast.type)}
                        </p>
                        {toast.count > 1 && (
                            <span
                                className={'fazz-badge is-' + tone}
                                aria-label={`${toast.count} notifikasi serupa`}
                                title={`${toast.count} notifikasi serupa`}
                            >
                                ×{toast.count}
                            </span>
                        )}
                    </div>
                    <p className={'mt-1 text-sm leading-snug text-neutral-300'}>{toast.message}</p>
                    {toast.onAction && (
                        <button
                            onClick={() => {
                                toast.onAction?.();
                                onDismiss(JSON.parse(idKey));
                            }}
                            className={
                                'mt-3 rounded border px-3 py-1 text-xs font-medium transition-colors duration-150 ' +
                                style.action
                            }
                        >
                            {toast.actionLabel || 'Coba lagi'}
                        </button>
                    )}
                </div>
                <button
                    onClick={() => onDismiss(JSON.parse(idKey))}
                    aria-label={'Tutup notifikasi'}
                    className={'text-neutral-400 transition-colors duration-150 hover:text-neutral-100'}
                >
                    <FontAwesomeIcon icon={faTimes} />
                </button>
            </div>
        </div>
    );
};

const ToastContainer = () => {
    const toasts = useStoreState((state: ApplicationStore) => state.flashes.items.filter((flash) => flash.toast));
    const removeFlash = useStoreActions((actions: Actions<ApplicationStore>) => actions.flashes.removeFlash);

    const groups = useMemo(() => {
        const byKey = new Map<string, GroupedToast>();

        toasts.forEach((toast: FlashMessage, index: number) => {
            const key = `${toneOf(toast.type)}:${toast.message}`;
            const existing = byKey.get(key);

            if (existing) {
                existing.count += 1;
                existing.ids.push(toast.id || key);
                existing.title = toast.title || existing.title;
                existing.duration = toast.duration ?? existing.duration;
                existing.actionLabel = toast.actionLabel || existing.actionLabel;
                existing.onAction = toast.onAction || existing.onAction;
                existing.lastIndex = index;
            } else {
                byKey.set(key, {
                    key,
                    type: toast.type,
                    title: toast.title,
                    message: toast.message,
                    duration: toast.duration,
                    actionLabel: toast.actionLabel,
                    onAction: toast.onAction,
                    count: 1,
                    ids: [toast.id || key],
                    lastIndex: index,
                });
            }
        });

        return Array.from(byKey.values()).sort((a, b) => a.lastIndex - b.lastIndex);
    }, [toasts]);

    const visible = groups.slice(-MAX_VISIBLE_TOASTS);
    const hiddenIds = useMemo(
        () => groups.slice(0, -MAX_VISIBLE_TOASTS).reduce<string[]>((ids, group) => ids.concat(group.ids), []),
        [groups]
    );

    const hiddenKey = JSON.stringify(hiddenIds);
    useEffect(() => {
        const ids: string[] = hiddenKey ? JSON.parse(hiddenKey) : [];
        ids.forEach((id) => removeFlash(id));
    }, [hiddenKey, removeFlash]);

    const dismiss = useCallback(
        (ids: string[]) => {
            ids.forEach((id) => removeFlash(id));
        },
        [removeFlash]
    );

    if (!visible.length) {
        return null;
    }

    return (
        <div
            className={
                'pointer-events-none fixed right-4 top-4 z-50 flex w-[22rem] max-w-[calc(100vw-2rem)] flex-col gap-2'
            }
        >
            {visible.map((toast) => (
                <ToastCard key={toast.key} toast={toast} onDismiss={dismiss} />
            ))}
        </div>
    );
};

export default ToastContainer;

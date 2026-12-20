import React, { useEffect, useState } from 'react';
import { Button } from '@/components/elements/button/index';
import Can from '@/components/elements/Can';
import { ServerContext } from '@/state/server';
import { PowerAction } from '@/components/server/console/ServerConsoleContainer';
import { Dialog } from '@/components/elements/dialog';

interface PowerButtonProps {
    className?: string;
}

const pendingLabels: Record<PowerAction, string> = {
    start: 'Menjalankan…',
    restart: 'Me-restart…',
    stop: 'Menghentikan…',
    kill: 'Menghentikan paksa…',
};

export default ({ className }: PowerButtonProps) => {
    const [open, setOpen] = useState(false);
    const [pending, setPending] = useState<PowerAction | null>(null);
    const status = ServerContext.useStoreState((state) => state.status.value);
    const instance = ServerContext.useStoreState((state) => state.socket.instance);

    const killable = status === 'stopping';
    const onButtonClick = (
        action: PowerAction | 'kill-confirmed',
        e: React.MouseEvent<HTMLButtonElement, MouseEvent>
    ): void => {
        e.preventDefault();
        if (action === 'kill') {
            return setOpen(true);
        }

        if (instance) {
            const powerAction: PowerAction = action === 'kill-confirmed' ? 'kill' : action;
            setOpen(false);
            setPending(powerAction);
            instance.send('set state', powerAction);
        }
    };

    useEffect(() => {
        setOpen(false);
        setPending(null);
    }, [status]);

    useEffect(() => {
        if (!pending) return;

        // Fallback jika status tidak pernah berubah setelah perintah dikirim.
        const timeout = setTimeout(() => setPending(null), 8000);
        return () => clearTimeout(timeout);
    }, [pending]);

    const busy = pending !== null;

    return (
        <div className={className} aria-busy={busy}>
            <Dialog.Confirm
                open={open}
                hideCloseIcon
                onClose={() => setOpen(false)}
                title={'Hentikan Paksa Proses?'}
                confirm={'Lanjutkan'}
                onConfirmed={onButtonClick.bind(this, 'kill-confirmed')}
            >
                Menghentikan paksa dapat menyebabkan kerusakan data.
            </Dialog.Confirm>
            <Can action={'control.start'}>
                <Button
                    className={'flex-1'}
                    disabled={busy || status !== 'offline'}
                    aria-busy={pending === 'start'}
                    onClick={onButtonClick.bind(this, 'start')}
                >
                    {pending === 'start' ? pendingLabels.start : 'Jalankan'}
                </Button>
            </Can>
            <Can action={'control.restart'}>
                <Button.Text
                    className={'flex-1'}
                    disabled={busy || !status}
                    aria-busy={pending === 'restart'}
                    onClick={onButtonClick.bind(this, 'restart')}
                >
                    {pending === 'restart' ? pendingLabels.restart : 'Mulai Ulang'}
                </Button.Text>
            </Can>
            <Can action={'control.stop'}>
                <Button.Danger
                    className={'flex-1'}
                    disabled={busy || status === 'offline'}
                    aria-busy={pending === 'stop' || pending === 'kill'}
                    onClick={onButtonClick.bind(this, killable ? 'kill' : 'stop')}
                >
                    {pending === 'kill'
                        ? pendingLabels.kill
                        : pending === 'stop'
                        ? pendingLabels.stop
                        : killable
                        ? 'Hentikan Paksa'
                        : 'Hentikan'}
                </Button.Danger>
            </Can>
        </div>
    );
};

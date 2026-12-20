import React, { useEffect, useState } from 'react';
import { Alert } from '@/components/elements/alert';
import http from '@/api/http';
import { ServerContext } from '@/state/server';

interface MaintenanceState {
    maintenance_mode: boolean;
    reason: string | null;
}

const MaintenanceBanner = () => {
    const uuid = ServerContext.useStoreState((state) => state.server.data!.uuid);
    const [state, setState] = useState<MaintenanceState | null>(null);

    useEffect(() => {
        http.get(`/api/client/servers/${uuid}/maintenance-state`)
            .then(({ data }) => setState(data))
            .catch(() => setState(null));
    }, [uuid]);

    if (!state?.maintenance_mode) {
        return null;
    }

    return (
        <Alert type={'warning'} className={'mb-4'}>
            Server ini sedang dalam mode maintenance oleh administrator.
            {state.reason ? ` Alasan: ${state.reason}` : ''} Hubungi administrator jika kamu memerlukan akses.
        </Alert>
    );
};

export default MaintenanceBanner;

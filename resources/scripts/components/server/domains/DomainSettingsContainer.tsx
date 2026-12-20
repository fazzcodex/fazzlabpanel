import React from 'react';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import Skeleton from '@/components/elements/Skeleton';
import Spinner from '@/components/elements/Spinner';
import SubdomainBlock from '@/components/server/console/SubdomainBlock';
import CustomDomainBlock from '@/components/server/console/CustomDomainBlock';
import DomainHealthCheck from '@/components/server/domains/DomainHealthCheck';

const DomainSettingsContainer = () => {
    return (
        <ServerContentBlock title={'Domain & Subdomain'}>
            <p className={'mb-4 text-sm text-gray-400'}>
                Subdomain otomatis menggunakan format &lt;slug&gt;-&lt;uuid pendek&gt;.fazzlab.cloud, sedangkan domain
                sendiri memerlukan record TXT dan mendapat SSL gratis melalui Cloudflare.
            </p>
            <div className={'grid grid-cols-1 gap-4 lg:grid-cols-2'}>
                <div className={'relative'}>
                    <Skeleton className={'absolute inset-0 rounded-lg'} />
                    <div className={'relative z-10'}>
                        <Spinner.Suspense>
                            <SubdomainBlock />
                        </Spinner.Suspense>
                    </div>
                </div>
                <div className={'relative'}>
                    <Skeleton className={'absolute inset-0 rounded-lg'} />
                    <div className={'relative z-10'}>
                        <Spinner.Suspense>
                            <CustomDomainBlock />
                        </Spinner.Suspense>
                    </div>
                </div>
            </div>
            <DomainHealthCheck />
        </ServerContentBlock>
    );
};

export default DomainSettingsContainer;

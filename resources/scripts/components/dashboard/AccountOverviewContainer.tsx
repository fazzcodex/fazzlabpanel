import * as React from 'react';
import { Link, useLocation } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faArrowRight } from '@fortawesome/free-solid-svg-icons';
import ContentBox from '@/components/elements/ContentBox';
import UpdatePasswordForm from '@/components/dashboard/forms/UpdatePasswordForm';
import UpdateEmailAddressForm from '@/components/dashboard/forms/UpdateEmailAddressForm';
import ConfigureTwoFactorForm from '@/components/dashboard/forms/ConfigureTwoFactorForm';
import PageContentBlock from '@/components/elements/PageContentBlock';
import tw from 'twin.macro';
import { breakpoint } from '@/theme';
import styled from 'styled-components/macro';
import MessageBox from '@/components/MessageBox';
import AccountSummaryCards from '@/components/dashboard/AccountSummaryCards';
import OnboardingChecklist from '@/components/dashboard/OnboardingChecklist';
import NotificationCenter from '@/components/dashboard/NotificationCenter';
import RecentActivity from '@/components/dashboard/RecentActivity';
import AnnouncementBanner from '@/components/dashboard/AnnouncementBanner';
import AccountTabs, { AccountTabDefinition } from '@/components/dashboard/AccountTabs';

const Container = styled.div`
    ${tw`flex flex-wrap`};

    & > div {
        ${tw`w-full`};

        ${breakpoint('sm')`
      width: calc(50% - 1rem);
    `}

        ${breakpoint('md')`
      ${tw`w-auto flex-1`};
    `}
    }
`;

const sectionLinkClass =
    'inline-flex items-center gap-2 rounded border border-cyan-500/30 bg-gray-800 px-3 py-2 ' +
    'text-xs text-cyan-300 no-underline transition-colors hover:border-orange-500/50 ' +
    'hover:bg-orange-500/10 hover:text-orange-300';

export default () => {
    const { state } = useLocation<undefined | { twoFactorRedirect?: boolean }>();

    const tabs: AccountTabDefinition[] = [
        {
            id: 'ringkasan',
            label: 'Ringkasan',
            content: (
                <>
                    <AnnouncementBanner />
                    <AccountSummaryCards />
                    <div className={'mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2'}>
                        <OnboardingChecklist />
                        <NotificationCenter />
                    </div>
                </>
            ),
        },
        {
            id: 'aktivitas',
            label: 'Aktivitas',
            content: (
                <div className={'flex flex-col items-start gap-3'}>
                    <RecentActivity />
                    <Link to={'/account/activity'} className={sectionLinkClass}>
                        Lihat semua aktivitas
                        <FontAwesomeIcon icon={faArrowRight} />
                    </Link>
                </div>
            ),
        },
        {
            id: 'keamanan',
            label: 'Keamanan',
            content: (
                <>
                    <Container css={[tw`lg:grid lg:grid-cols-3 mb-4`, state?.twoFactorRedirect ? tw`mt-4` : tw`mt-0`]}>
                        <ContentBox title={'Ubah Kata Sandi'} showFlashes={'account:password'}>
                            <UpdatePasswordForm />
                        </ContentBox>
                        <ContentBox
                            css={tw`mt-8 sm:mt-0 sm:ml-8`}
                            title={'Ubah Alamat Email'}
                            showFlashes={'account:email'}
                        >
                            <UpdateEmailAddressForm />
                        </ContentBox>
                        <ContentBox css={tw`md:ml-8 mt-8 md:mt-0`} title={'Verifikasi Dua Langkah'}>
                            <ConfigureTwoFactorForm />
                        </ContentBox>
                    </Container>
                    <Link to={'/account/sessions'} className={sectionLinkClass}>
                        Sesi &amp; Keamanan
                        <FontAwesomeIcon icon={faArrowRight} />
                    </Link>
                </>
            ),
        },
    ];

    return (
        <PageContentBlock title={'Ringkasan Akun'}>
            {state?.twoFactorRedirect && (
                <MessageBox title={'2FA Diperlukan'} type={'error'}>
                    Akun kamu harus mengaktifkan verifikasi dua langkah untuk melanjutkan.
                </MessageBox>
            )}
            <AccountTabs tabs={tabs} />
        </PageContentBlock>
    );
};

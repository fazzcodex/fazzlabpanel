import React from 'react';
import { Link, useLocation } from 'react-router-dom';

interface Props {
    children: React.ReactNode;
}

const highlights = [
    'Server dibuat otomatis setelah pembayaran',
    'Subdomain dan SSL langsung aktif',
    'Harga mulai Rp5.000 per bulan',
];

const AuthLayout = ({ children }: Props) => {
    const { pathname } = useLocation();
    const isLogin = pathname === '/auth/login' || pathname === '/auth';

    return (
        <div className={'fazz-auth min-h-screen w-full bg-black text-neutral-100'}>
            <div className={'mx-auto flex min-h-screen w-full max-w-screen-2xl flex-col lg:flex-row'}>
                <section
                    className={
                        'hidden flex-1 flex-col justify-between border-b-2 border-orange-500/60 px-8 py-12 ' +
                        'lg:flex lg:border-b-0 lg:border-r-2 xl:px-16'
                    }
                    style={{ backgroundColor: '#1f1711' }}
                >
                    <div>
                        <div className={'flex items-center gap-4'}>
                            <img src={'/assets/svgs/fazzlab.svg'} alt={'FazzLab'} className={'block w-32'} />
                            <span className={'h-8 w-0.5 bg-orange-500'} />
                            <span className={'text-xs font-semibold text-orange-400'}>Panel Server</span>
                        </div>

                        <div className={'mt-16 max-w-lg'}>
                            <h2 className={'text-3xl font-bold leading-snug text-neutral-50 xl:text-4xl'}>
                                Server dan domain,
                                <br />
                                <span className={'text-orange-400'}>satu panel saja.</span>
                            </h2>
                            <p className={'mt-4 text-sm leading-relaxed text-neutral-400'}>
                                Kelola server, domain, dan tagihan FazzLab tanpa perlu berpindah tempat.
                            </p>
                        </div>

                        <ul className={'mt-10 max-w-lg space-y-3'}>
                            {highlights.map((item) => (
                                <li key={item} className={'flex items-start gap-3 text-sm text-neutral-300'}>
                                    <span className={'mt-2 h-2 w-2 flex-none bg-orange-500'} />
                                    <span>{item}</span>
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div
                        className={'mt-12 flex items-center gap-3 border-2 border-orange-500/60 px-4 py-3'}
                        style={{ boxShadow: '4px 4px 0 #ea580c' }}
                    >
                        <span className={'h-2.5 w-2.5 flex-none bg-orange-500'} />
                        <p className={'text-xs font-semibold text-neutral-200'}>Sistem berjalan normal</p>
                    </div>
                </section>

                <section
                    className={'flex w-full flex-1 flex-col items-center justify-center px-5 py-8 sm:px-10 lg:py-12'}
                    style={{ maxWidth: 640 }}
                >
                    <div className={'mb-8 flex w-full items-center justify-between gap-4 lg:hidden'} style={{ maxWidth: 430 }}>
                        <img src={'/assets/svgs/fazzlab.svg'} alt={'FazzLab'} className={'block w-28 flex-none'} />
                        {!isLogin && (
                            <Link
                                to={'/auth/login'}
                                className={'text-xs font-semibold text-orange-400 no-underline hover:text-orange-300'}
                            >
                                &larr; Masuk
                            </Link>
                        )}
                    </div>

                    <div className={'w-full min-w-0'} style={{ maxWidth: 430 }}>
                        {children}
                    </div>

                    <footer className={'mt-8 w-full text-center text-xs text-neutral-500'} style={{ maxWidth: 430 }}>
                        <p>&copy; {new Date().getFullYear()} FazzLab &middot; Platform hosting pelajar</p>
                        <p className={'mt-2'}>
                            <a className={'text-orange-400 no-underline hover:text-orange-300'} href={'/bantuan'}>
                                Bantuan
                            </a>
                        </p>
                    </footer>
                </section>
            </div>
        </div>
    );
};

export default AuthLayout;

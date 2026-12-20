import React from 'react';
import { Link } from 'react-router-dom';

interface Props {
    items: { label: string; to?: string }[];
}

const Breadcrumbs = ({ items }: Props) => (
    <nav
        aria-label={'Breadcrumb'}
        className={'flex flex-wrap items-center gap-1 text-xs text-neutral-400'}
    >
        <Link to={'/'} className={'text-neutral-400 no-underline transition-colors hover:text-cyan-300'}>
            Beranda
        </Link>
        {items.map((item, index) => (
            <React.Fragment key={`${item.label}-${index}`}>
                <span className={'px-1 text-neutral-600'}>/</span>
                {item.to && index < items.length - 1 ? (
                    <Link
                        to={item.to}
                        className={'text-neutral-400 no-underline transition-colors hover:text-cyan-300'}
                    >
                        {item.label}
                    </Link>
                ) : (
                    <span className={'text-neutral-200'}>{item.label}</span>
                )}
            </React.Fragment>
        ))}
    </nav>
);

export default Breadcrumbs;

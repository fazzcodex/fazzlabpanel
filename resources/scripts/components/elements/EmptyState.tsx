import React from 'react';
import { Link } from 'react-router-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';

interface Props {
    icon: IconDefinition;
    title: string;
    description: string;
    action?: React.ReactNode;
    actionLabel?: string;
    onAction?: () => void;
    to?: string;
    href?: string;
    className?: string;
    children?: React.ReactNode;
}

const actionClasses =
    'mt-5 inline-flex items-center gap-2 rounded border border-cyan-500/40 bg-cyan-500/10 px-4 py-2 ' +
    'text-sm font-medium text-cyan-300 transition-colors duration-150 hover:bg-cyan-500/20';

const EmptyState = ({
    icon,
    title,
    description,
    action,
    actionLabel,
    onAction,
    to,
    href,
    className = '',
    children,
}: Props) => (
    <div
        className={
            'flex flex-col items-center justify-center rounded-lg border border-neutral-700 ' +
            'border-t-4 border-t-cyan-500 bg-neutral-800 px-6 py-10 text-center shadow-lg ' +
            className
        }
    >
        <span className={'flex h-12 w-12 items-center justify-center rounded-full bg-cyan-500/10 text-cyan-400'}>
            <FontAwesomeIcon icon={icon} className={'h-5 w-5'} />
        </span>
        <h3 className={'mt-4 text-lg font-medium text-neutral-100'}>{title}</h3>
        <p className={'mt-2 max-w-md text-sm text-neutral-400'}>{description}</p>
        {children}
        {action}
        {!action && actionLabel && to && (
            <Link to={to} className={actionClasses}>
                {actionLabel}
            </Link>
        )}
        {!action && actionLabel && !to && href && (
            <a href={href} rel={'noreferrer'} className={actionClasses}>
                {actionLabel}
            </a>
        )}
        {!action && actionLabel && !to && !href && onAction && (
            <button type={'button'} onClick={onAction} className={actionClasses}>
                {actionLabel}
            </button>
        )}
    </div>
);

export default EmptyState;

import {
    CheckCircleIcon,
    ExclamationIcon,
    InformationCircleIcon,
    ShieldExclamationIcon,
} from '@heroicons/react/outline';
import React from 'react';
import classNames from 'classnames';

type AlertType = 'success' | 'warning' | 'danger' | 'error' | 'info' | 'neutral';

interface AlertProps {
    type: AlertType;
    className?: string;
    children: React.ReactNode;
}

// Orange is reserved for the neutral/default state; statuses use semantic colors.
const alertStyles: Record<AlertType, { container: string; icon: string }> = {
    success: {
        container: 'border-success-500 bg-success-500/20 text-green-50',
        icon: 'text-success-400',
    },
    warning: {
        container: 'border-warning-500 bg-warning-500/20 text-yellow-50',
        icon: 'text-warning-400',
    },
    danger: {
        container: 'border-danger-500 bg-danger-500/20 text-red-50',
        icon: 'text-danger-400',
    },
    error: {
        container: 'border-danger-500 bg-danger-500/20 text-red-50',
        icon: 'text-danger-400',
    },
    info: {
        container: 'border-info-500 bg-info-500/20 text-sky-50',
        icon: 'text-info-400',
    },
    neutral: {
        container: 'border-primary-500 bg-primary-500/20 text-orange-50',
        icon: 'text-primary-400',
    },
};

const alertIcons: Record<AlertType, typeof ExclamationIcon> = {
    success: CheckCircleIcon,
    warning: ExclamationIcon,
    danger: ShieldExclamationIcon,
    error: ShieldExclamationIcon,
    info: InformationCircleIcon,
    neutral: ExclamationIcon,
};

export default ({ type, className, children }: AlertProps) => {
    const style = alertStyles[type] ?? alertStyles.neutral;
    const Icon = alertIcons[type] ?? alertIcons.neutral;

    return (
        <div
            className={classNames(
                'flex items-center border-l-8 rounded-md shadow px-4 py-3',
                style.container,
                className
            )}
        >
            <Icon className={classNames('w-6 h-6 mr-2', style.icon)} />
            {children}
        </div>
    );
};

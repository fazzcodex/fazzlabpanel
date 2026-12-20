import React, { forwardRef } from 'react';
import { Form } from 'formik';
import FlashMessageRender from '@/components/FlashMessageRender';

type Props = React.DetailedHTMLProps<React.FormHTMLAttributes<HTMLFormElement>, HTMLFormElement> & {
    title?: string;
    subtitle?: string;
    eyebrow?: string;
    footer?: React.ReactNode;
};

export default forwardRef<HTMLFormElement, Props>(
    ({ title, subtitle, eyebrow, footer, children, ...props }, ref) => (
        <div className={'w-full min-w-0'}>
            {(eyebrow || title || subtitle) && (
                <div className={'mb-6'}>
                    {eyebrow && <p className={'mb-2 text-xs font-semibold text-orange-400'}>{eyebrow}</p>}
                    {title && (
                        <h1 className={'text-2xl font-bold leading-snug text-neutral-50 sm:text-3xl'}>{title}</h1>
                    )}
                    {subtitle && <p className={'mt-2 text-sm leading-relaxed text-neutral-400'}>{subtitle}</p>}
                </div>
            )}

            <FlashMessageRender className={'mb-4'} />

            <Form {...props} ref={ref}>
                <div
                    className={'fazz-auth-card border-2 border-orange-500/70 bg-neutral-800 p-6 sm:p-8'}
                    style={{ boxShadow: '5px 5px 0 #ea580c' }}
                >
                    {children}
                </div>
            </Form>

            {footer && (
                <div className={'mt-6 border-t border-orange-500/30 px-1 pt-4 text-center text-sm leading-relaxed text-neutral-400'}>
                    {footer}
                </div>
            )}
        </div>
    )
);

import React, { useCallback, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { IconDefinition } from '@fortawesome/fontawesome-svg-core';
import { useLocation } from 'react-router-dom';
import classNames from 'classnames';

export interface NavMenuItem {
    label: string;
    icon: IconDefinition;
    href?: string;
    onClick?: () => void;
    active?: boolean;
}

interface Props {
    label: string;
    icon: IconDefinition;
    items: NavMenuItem[];
}

const isActiveHref = (pathname: string, href: string): boolean => pathname === href || pathname.startsWith(`${href}/`);

const NavMenu = ({ label, icon, items }: Props) => {
    const [open, setOpen] = useState(false);
    const [position, setPosition] = useState({ top: 0, right: 0 });
    const wrapperRef = useRef<HTMLDivElement>(null);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const menuRef = useRef<HTMLDivElement>(null);
    const { pathname } = useLocation();

    const updatePosition = useCallback(() => {
        const rect = triggerRef.current?.getBoundingClientRect();
        if (!rect) {
            return;
        }

        setPosition({ top: rect.bottom + 4, right: Math.max(window.innerWidth - rect.right, 8) });
    }, []);

    useLayoutEffect(() => {
        if (open) {
            updatePosition();
        }
    }, [open, updatePosition]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const handleOutside = (event: MouseEvent) => {
            const target = event.target as Node;
            if (wrapperRef.current?.contains(target) || menuRef.current?.contains(target)) {
                return;
            }
            setOpen(false);
        };
        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
                triggerRef.current?.focus();
            }
        };

        document.addEventListener('mousedown', handleOutside);
        document.addEventListener('keydown', handleKeyDown);
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', updatePosition, true);

        return () => {
            document.removeEventListener('mousedown', handleOutside);
            document.removeEventListener('keydown', handleKeyDown);
            window.removeEventListener('resize', updatePosition);
            window.removeEventListener('scroll', updatePosition, true);
        };
    }, [open, updatePosition]);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const frame = window.requestAnimationFrame(() =>
            menuRef.current?.querySelector<HTMLElement>('a, button')?.focus()
        );
        return () => window.cancelAnimationFrame(frame);
    }, [open]);

    const hasActiveItem = items.some((item) => !!item.href && isActiveHref(pathname, item.href));
    const itemClass = (active: boolean) =>
        classNames(
            'flex w-full items-center gap-3 rounded px-3 py-2 text-left text-sm transition-colors duration-150',
            'hover:bg-cyan-500/10 hover:text-cyan-300 focus:bg-cyan-500/10 focus:text-cyan-300 focus:outline-none',
            active ? 'bg-cyan-500/10 text-cyan-200' : 'text-neutral-200'
        );

    return (
        <div ref={wrapperRef} className={'relative flex h-full items-center'}>
            <button
                ref={triggerRef}
                type={'button'}
                aria-label={label}
                aria-haspopup={'menu'}
                aria-expanded={open}
                onClick={() => {
                    if (!open) {
                        updatePosition();
                    }
                    setOpen((value) => !value);
                }}
                className={classNames(
                    'flex h-full items-center px-4 text-neutral-300 no-underline transition-all duration-150',
                    'hover:bg-black hover:text-cyan-300 focus-visible:bg-black focus-visible:text-cyan-300',
                    open || hasActiveItem ? 'text-cyan-300' : ''
                )}
            >
                <FontAwesomeIcon icon={icon} />
                {open || hasActiveItem ? <span className={'absolute inset-x-0 bottom-0 h-0.5 bg-cyan-600'} /> : null}
            </button>
            {open &&
                createPortal(
                    <div
                        ref={menuRef}
                        role={'menu'}
                        aria-label={label}
                        className={
                            'fixed z-50 w-56 max-w-[calc(100vw-1rem)] overflow-hidden rounded-lg border border-cyan-500/30 ' +
                            'bg-neutral-800 py-1 shadow-xl'
                        }
                        style={{ top: `${position.top}px`, right: `${position.right}px` }}
                    >
                        {items.map((item) => {
                            const active = !!item.active || (!!item.href && isActiveHref(pathname, item.href));
                            const content = (
                                <>
                                    <FontAwesomeIcon
                                        icon={item.icon}
                                        className={active ? 'w-4 text-cyan-400' : 'w-4 text-neutral-400'}
                                    />
                                    <span>{item.label}</span>
                                </>
                            );

                            if (item.href) {
                                return (
                                    <a
                                        key={item.label}
                                        role={'menuitem'}
                                        href={item.href}
                                        rel={'noreferrer'}
                                        aria-current={active ? 'page' : undefined}
                                        className={itemClass(active)}
                                        onClick={() => setOpen(false)}
                                    >
                                        {content}
                                    </a>
                                );
                            }

                            return (
                                <button
                                    key={item.label}
                                    type={'button'}
                                    role={'menuitem'}
                                    className={itemClass(active)}
                                    onClick={() => {
                                        setOpen(false);
                                        item.onClick?.();
                                    }}
                                >
                                    {content}
                                </button>
                            );
                        })}
                    </div>,
                    document.body
                )}
        </div>
    );
};

export default NavMenu;

import React, { useEffect, useState } from 'react';
import { motion } from 'framer-motion';

export type AccountTabId = 'ringkasan' | 'aktivitas' | 'keamanan';

export interface AccountTabDefinition {
    id: AccountTabId;
    label: string;
    content: React.ReactNode;
}

interface Props {
    tabs: AccountTabDefinition[];
}

const STORAGE_KEY = 'fazzlab-account-tab';
const VALID_TABS: AccountTabId[] = ['ringkasan', 'aktivitas', 'keamanan'];

const readInitialTab = (): AccountTabId => {
    try {
        const stored = localStorage.getItem(STORAGE_KEY);
        if (stored && VALID_TABS.includes(stored as AccountTabId)) {
            return stored as AccountTabId;
        }
    } catch {
        // Ignore storage errors and use the default tab.
    }

    return 'ringkasan';
};

const AccountTabs = ({ tabs }: Props) => {
    const [active, setActive] = useState<AccountTabId>(readInitialTab);

    useEffect(() => {
        try {
            localStorage.setItem(STORAGE_KEY, active);
        } catch {
            // Ignore storage errors.
        }
    }, [active]);

    const selectTab = (id: AccountTabId) => setActive(id);

    const handleKeyDown = (event: React.KeyboardEvent<HTMLButtonElement>, index: number) => {
        if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;

        event.preventDefault();
        const offset = event.key === 'ArrowRight' ? 1 : -1;
        const next = (index + offset + tabs.length) % tabs.length;
        selectTab(tabs[next].id);
        event.currentTarget.parentElement?.querySelectorAll<HTMLButtonElement>('[role="tab"]')[next]?.focus();
    };

    return (
        <div>
            <div
                role={'tablist'}
                aria-label={'Bagian akun'}
                className={'mb-6 flex gap-1 overflow-x-auto border-b border-cyan-500/30'}
            >
                {tabs.map((tab, index) => {
                    const isActive = active === tab.id;

                    return (
                        <button
                            key={tab.id}
                            type={'button'}
                            role={'tab'}
                            id={`tab-${tab.id}`}
                            aria-selected={isActive}
                            aria-controls={`panel-${tab.id}`}
                            tabIndex={isActive ? 0 : -1}
                            onClick={() => selectTab(tab.id)}
                            onKeyDown={(event) => handleKeyDown(event, index)}
                            className={
                                '-mb-px shrink-0 border-b-2 px-3 py-2 text-sm font-medium transition-colors ' +
                                'sm:px-4 ' +
                                (isActive
                                    ? 'border-orange-500 text-orange-300'
                                    : 'border-transparent text-gray-400 hover:border-orange-500/40 ' +
                                      'hover:text-orange-300')
                            }
                        >
                            {tab.label}
                        </button>
                    );
                })}
            </div>
            {tabs.map((tab) => (
                <div
                    key={tab.id}
                    role={'tabpanel'}
                    id={`panel-${tab.id}`}
                    aria-labelledby={`tab-${tab.id}`}
                    hidden={active !== tab.id}
                >
                    {active === tab.id && (
                        <motion.div
                            initial={{ opacity: 0, y: 6 }}
                            animate={{ opacity: 1, y: 0 }}
                            transition={{ duration: 0.18 }}
                        >
                            {tab.content}
                        </motion.div>
                    )}
                </div>
            ))}
        </div>
    );
};

export default AccountTabs;

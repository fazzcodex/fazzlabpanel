import { useCallback, useEffect, useState } from 'react';

export type FontSize = 'normal' | 'large';

export interface DisplaySettings {
    compact: boolean;
    font: FontSize;
    toggleCompact: () => void;
    cycleFont: () => void;
}

const readCompact = (): boolean => localStorage.getItem('fazzlab-compact') === 'true';

const readFont = (): FontSize => (localStorage.getItem('fazzlab-font') === 'large' ? 'large' : 'normal');

const useDisplaySettings = (): DisplaySettings => {
    const [compact, setCompact] = useState<boolean>(readCompact);
    const [font, setFont] = useState<FontSize>(readFont);

    useEffect(() => {
        document.documentElement.dataset.compact = String(compact);
        localStorage.setItem('fazzlab-compact', String(compact));
    }, [compact]);

    useEffect(() => {
        document.documentElement.dataset.font = font;
        localStorage.setItem('fazzlab-font', font);
    }, [font]);

    const toggleCompact = useCallback(() => setCompact((value) => !value), []);
    const cycleFont = useCallback(() => setFont((value) => (value === 'large' ? 'normal' : 'large')), []);

    return { compact, font, toggleCompact, cycleFont };
};

export default useDisplaySettings;

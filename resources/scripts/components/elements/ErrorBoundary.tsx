import React from 'react';
import tw from 'twin.macro';
import Icon from '@/components/elements/Icon';
import { faExclamationTriangle } from '@fortawesome/free-solid-svg-icons';

interface State {
    hasError: boolean;
}

// eslint-disable-next-line @typescript-eslint/ban-types
class ErrorBoundary extends React.Component<{}, State> {
    state: State = {
        hasError: false,
    };

    static getDerivedStateFromError() {
        return { hasError: true };
    }

    componentDidCatch(error: Error) {
        console.error(error);
    }

    render() {
        return this.state.hasError ? (
            <div css={tw`flex items-center justify-center w-full my-4`}>
                <div
                    css={[
                        tw`flex flex-col items-start w-full max-w-lg bg-neutral-900 rounded-lg p-4`,
                        tw`border-l-4 border-cyan-500 text-red-500 shadow-lg`,
                    ]}
                >
                    <div css={tw`flex items-center`}>
                        <Icon icon={faExclamationTriangle} css={tw`h-4 w-auto mr-2`} />
                        <p css={tw`text-sm text-neutral-100`}>Terjadi kesalahan saat menampilkan halaman ini.</p>
                    </div>
                    <button
                        type={'button'}
                        onClick={() => window.location.reload()}
                        css={[
                            tw`mt-4 rounded border border-cyan-500/40 bg-cyan-500/10 px-3 py-1`,
                            tw`text-xs font-medium text-cyan-300 transition-colors duration-150 hover:bg-cyan-500/20`,
                        ]}
                    >
                        Muat ulang
                    </button>
                </div>
            </div>
        ) : (
            this.props.children
        );
    }
}

export default ErrorBoundary;

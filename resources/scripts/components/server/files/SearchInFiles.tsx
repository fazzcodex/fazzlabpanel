import React from 'react';
import tw from 'twin.macro';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { faSearch, faTimes } from '@fortawesome/free-solid-svg-icons';

interface SearchInFilesProps {
    query: string;
    onQueryChange: (query: string) => void;
    resultCount: number;
    totalCount: number;
}

const SearchInFiles = ({ query, onQueryChange, resultCount, totalCount }: SearchInFilesProps) => (
    <div css={tw`mb-3`}>
        <div css={tw`relative max-w-sm`}>
            <span css={tw`absolute inset-y-0 left-0 flex items-center pl-3 text-neutral-400`}>
                <FontAwesomeIcon icon={faSearch} />
            </span>
            <input
                type={'text'}
                value={query}
                onChange={(e) => onQueryChange(e.currentTarget.value)}
                placeholder={'Cari nama file...'}
                aria-label={'Cari nama file'}
                css={tw`w-full rounded border border-neutral-500 bg-neutral-700 py-2 pl-9 pr-9 text-sm text-neutral-100 placeholder-neutral-400 focus:border-cyan-400 focus:outline-none`}
            />
            {query && (
                <button
                    type={'button'}
                    onClick={() => onQueryChange('')}
                    aria-label={'Hapus pencarian'}
                    title={'Hapus pencarian'}
                    css={tw`absolute inset-y-0 right-0 flex items-center pr-3 text-neutral-400 hover:text-neutral-100`}
                >
                    <FontAwesomeIcon icon={faTimes} />
                </button>
            )}
        </div>
        <p css={tw`mt-2 text-xs text-neutral-400`} aria-live={'polite'}>
            Menampilkan {resultCount} dari {totalCount} file
        </p>
    </div>
);

export default SearchInFiles;

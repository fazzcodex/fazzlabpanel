import React, { useEffect, useState } from 'react';
import { httpErrorToHuman } from '@/api/http';
import { CSSTransition } from 'react-transition-group';
import Skeleton from '@/components/elements/Skeleton';
import FileObjectRow from '@/components/server/files/FileObjectRow';
import FileManagerBreadcrumbs from '@/components/server/files/FileManagerBreadcrumbs';
import { FileObject } from '@/api/server/files/loadDirectory';
import NewDirectoryButton from '@/components/server/files/NewDirectoryButton';
import { NavLink, useLocation } from 'react-router-dom';
import Can from '@/components/elements/Can';
import { ServerError } from '@/components/elements/ScreenBlock';
import tw from 'twin.macro';
import { Button } from '@/components/elements/button/index';
import { ServerContext } from '@/state/server';
import useFileManagerSwr from '@/plugins/useFileManagerSwr';
import FileManagerStatus from '@/components/server/files/FileManagerStatus';
import MassActionsBar from '@/components/server/files/MassActionsBar';
import UploadButton, { useFileUpload } from '@/components/server/files/UploadButton';
import ServerContentBlock from '@/components/elements/ServerContentBlock';
import { useStoreActions } from '@/state/hooks';
import ErrorBoundary from '@/components/elements/ErrorBoundary';
import { FileActionCheckbox } from '@/components/server/files/SelectFileCheckbox';
import { hashToPath } from '@/helpers';
import SearchInFiles from '@/components/server/files/SearchInFiles';
import { usePermissions } from '@/plugins/usePermissions';
import style from './style.module.css';

const sortFiles = (files: FileObject[]): FileObject[] => {
    const sortedFiles: FileObject[] = files
        .sort((a, b) => a.name.localeCompare(b.name))
        .sort((a, b) => (a.isFile === b.isFile ? 0 : a.isFile ? 1 : -1));
    return sortedFiles.filter((file, index) => index === 0 || file.name !== sortedFiles[index - 1].name);
};

const isFileDrag = (event: React.DragEvent): boolean =>
    Array.from(event.dataTransfer.types).some((type) => type.toLowerCase() === 'files');

export default () => {
    const id = ServerContext.useStoreState((state) => state.server.data!.id);
    const { hash } = useLocation();
    const { data: files, error, mutate } = useFileManagerSwr();
    const directory = ServerContext.useStoreState((state) => state.files.directory);
    const clearFlashes = useStoreActions((actions) => actions.flashes.clearFlashes);
    const setDirectory = ServerContext.useStoreActions((actions) => actions.files.setDirectory);

    const setSelectedFiles = ServerContext.useStoreActions((actions) => actions.files.setSelectedFiles);
    const selectedFiles = ServerContext.useStoreState((state) => state.files.selectedFiles);

    const [search, setSearch] = useState('');
    const [dropActive, setDropActive] = useState(false);
    const [canCreate] = usePermissions(['file.create']);
    const uploadFiles = useFileUpload();

    const sortedFiles = files ? sortFiles(files.slice(0, 250)) : [];
    const visibleFiles = sortedFiles.filter((file) => file.name.toLowerCase().includes(search.trim().toLowerCase()));
    const allVisibleSelected =
        visibleFiles.length > 0 && visibleFiles.every((file) => selectedFiles.indexOf(file.name) >= 0);

    useEffect(() => {
        clearFlashes('files');
        setSelectedFiles([]);
        setSearch('');
        setDirectory(hashToPath(hash));
    }, [hash]);

    useEffect(() => {
        mutate();
    }, [directory]);

    const onSearchChange = (value: string) => {
        setSearch(value);
        const normalized = value.trim().toLowerCase();
        const nextNames = sortedFiles
            .filter((file) => file.name.toLowerCase().includes(normalized))
            .map((file) => file.name);
        setSelectedFiles(selectedFiles.filter((name) => nextNames.indexOf(name) >= 0));
    };

    const onSelectAllClick = (e: React.ChangeEvent<HTMLInputElement>) => {
        setSelectedFiles(e.currentTarget.checked ? visibleFiles.map((file) => file.name) : []);
    };

    const onDragEnter = (e: React.DragEvent<HTMLDivElement>) => {
        if (!canCreate || !isFileDrag(e)) return;

        e.preventDefault();
        e.stopPropagation();
        setDropActive(true);
    };

    const onDragOver = (e: React.DragEvent<HTMLDivElement>) => {
        if (!isFileDrag(e)) return;

        e.preventDefault();
        if (!canCreate || !dropActive) return;

        e.dataTransfer.dropEffect = 'copy';
    };

    const onDragLeave = (e: React.DragEvent<HTMLDivElement>) => {
        if (e.currentTarget.contains(e.relatedTarget as Node | null)) return;

        setDropActive(false);
    };

    const onDrop = (e: React.DragEvent<HTMLDivElement>) => {
        e.preventDefault();
        e.stopPropagation();
        setDropActive(false);
        if (!canCreate || !e.dataTransfer.files.length) return;

        uploadFiles(e.dataTransfer.files);
    };

    if (error) {
        return <ServerError message={httpErrorToHuman(error)} onRetry={() => mutate()} />;
    }

    return (
        <ServerContentBlock title={'File Manager'} showFlashKey={'files'}>
            <ErrorBoundary>
                <div className={'flex flex-wrap-reverse md:flex-nowrap mb-4'}>
                    <FileManagerBreadcrumbs
                        renderLeft={
                            <FileActionCheckbox
                                type={'checkbox'}
                                css={tw`mx-4`}
                                title={'Pilih semua'}
                                aria-label={'Pilih semua'}
                                checked={allVisibleSelected}
                                onChange={onSelectAllClick}
                            />
                        }
                    />
                    <Can action={'file.create'}>
                        <div className={style.manager_actions}>
                            <FileManagerStatus />
                            <NewDirectoryButton />
                            <UploadButton />
                            <NavLink to={`/server/${id}/files/new${window.location.hash}`}>
                                <Button>New File</Button>
                            </NavLink>
                        </div>
                    </Can>
                </div>
            </ErrorBoundary>
            {!files ? (
                <div css={tw`space-y-2`} aria-label={'Memuat file'}>
                    {[0, 1, 2, 3, 4].map((index) => (
                        <Skeleton key={index} className={'h-8 w-full'} />
                    ))}
                </div>
            ) : (
                <div
                    data-file-drop-zone={'true'}
                    className={'relative'}
                    onDragEnter={onDragEnter}
                    onDragOver={onDragOver}
                    onDragLeave={onDragLeave}
                    onDrop={onDrop}
                >
                    <SearchInFiles
                        query={search}
                        onQueryChange={onSearchChange}
                        resultCount={visibleFiles.length}
                        totalCount={sortedFiles.length}
                    />
                    {!files.length ? (
                        <p css={tw`text-sm text-neutral-400 text-center`}>This directory seems to be empty.</p>
                    ) : (
                        <CSSTransition classNames={'fade'} timeout={150} appear in>
                            <div>
                                {files.length > 250 && (
                                    <div css={tw`rounded bg-yellow-400 mb-px p-3`}>
                                        <p css={tw`text-yellow-900 text-sm text-center`}>
                                            This directory is too large to display in the browser, limiting the output
                                            to the first 250 files.
                                        </p>
                                    </div>
                                )}
                                {visibleFiles.length ? (
                                    visibleFiles.map((file) => <FileObjectRow key={file.key} file={file} />)
                                ) : (
                                    <p css={tw`text-sm text-neutral-400 text-center py-4`}>
                                        Tidak ada file yang cocok dengan pencarian.
                                    </p>
                                )}
                                <MassActionsBar />
                            </div>
                        </CSSTransition>
                    )}
                    {dropActive && (
                        <div
                            css={tw`absolute inset-0 z-30 flex items-center justify-center rounded border-2 border-dashed border-orange-400 bg-cyan-900/70 pointer-events-none`}
                        >
                            <p css={tw`font-semibold text-cyan-50`}>Lepaskan untuk mengunggah</p>
                        </div>
                    )}
                </div>
            )}
        </ServerContentBlock>
    );
};

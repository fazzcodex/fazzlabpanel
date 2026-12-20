import React from 'react';

const Skeleton = ({ className = 'h-4 w-full' }: { className?: string }) => (
    <div className={`animate-pulse bg-neutral-700/60 rounded ${className}`} aria-hidden={'true'} />
);

export default Skeleton;

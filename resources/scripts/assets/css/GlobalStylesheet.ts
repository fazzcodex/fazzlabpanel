import tw from 'twin.macro';
import { createGlobalStyle } from 'styled-components/macro';
// @ts-expect-error untyped font file
import font from '@fontsource-variable/ibm-plex-sans/files/ibm-plex-sans-latin-wght-normal.woff2';

export default createGlobalStyle`
    @font-face {
        font-family: 'IBM Plex Sans';
        font-style: normal;
        font-display: swap;
        font-weight: 100 700;
        src: url(${font}) format('woff2-variations');
        unicode-range: U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD;
    }

    html {
        color-scheme: dark;
    }

    body {
        ${tw`font-sans bg-neutral-900 text-neutral-200`};
        letter-spacing: 0.015em;
    }

    h1, h2, h3, h4, h5, h6 {
        ${tw`font-medium tracking-normal font-header`};
    }

    p {
        ${tw`text-neutral-200 leading-snug font-sans`};
    }

    form {
        ${tw`m-0`};
    }

    textarea, select, input, button, button:focus, button:focus-visible {
        ${tw`outline-none`};
    }

    input[type=number]::-webkit-outer-spin-button,
    input[type=number]::-webkit-inner-spin-button {
        -webkit-appearance: none !important;
        margin: 0;
    }

    input[type=number] {
        -moz-appearance: textfield !important;
    }

    /* Reusable utilities. Plain CSS keeps twin.macro out of the global sheet. */
    .fazz-card {
        background-color: hsl(22, 16%, 15%);
        border: 1px solid hsl(24, 12%, 28%);
        border-radius: 8px;
        box-shadow: 0 1px 2px rgb(0 0 0 / 0.35);
    }

    .fazz-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.75rem;
        padding-bottom: 0.75rem;
        border-bottom: 1px solid hsl(24, 12%, 28%);
    }

    .fazz-field {
        margin-bottom: 1rem;
    }

    label.fazz-label {
        display: block;
        margin-bottom: 0.375rem;
        color: hsl(30, 20%, 82%);
        font-size: 0.75rem;
        font-weight: 600;
        letter-spacing: 0.05em;
        line-height: 1rem;
        text-transform: uppercase;
    }

    .fazz-help,
    .fazz-error {
        margin-top: 0.375rem;
        font-size: 0.75rem;
        line-height: 1.25rem;
    }

    .fazz-help,
    .fazz-help p {
        color: hsl(28, 18%, 65%);
    }

    .fazz-error,
    .fazz-error p {
        color: #fca5a5;
    }

    .fazz-help p,
    .fazz-error p {
        margin: 0;
        padding-top: 0;
        font-size: inherit;
        line-height: inherit;
    }

    .fazz-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        border: 1px solid transparent;
        border-radius: 9999px;
        padding: 0.125rem 0.5rem;
        font-size: 0.6875rem;
        font-weight: 600;
        letter-spacing: 0.025em;
        line-height: 1rem;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .fazz-badge.is-success {
        background-color: rgb(16 185 129 / 0.15);
        border-color: rgb(16 185 129 / 0.35);
        color: #6ee7b7;
    }

    .fazz-badge.is-warning {
        background-color: rgb(245 158 11 / 0.15);
        border-color: rgb(245 158 11 / 0.35);
        color: #fcd34d;
    }

    .fazz-badge.is-danger {
        background-color: rgb(239 68 68 / 0.15);
        border-color: rgb(239 68 68 / 0.35);
        color: #fca5a5;
    }

    .fazz-badge.is-info {
        background-color: rgb(14 165 233 / 0.15);
        border-color: rgb(14 165 233 / 0.35);
        color: #7dd3fc;
    }

    .fazz-badge.is-neutral {
        background-color: rgb(168 162 158 / 0.12);
        border-color: rgb(168 162 158 / 0.3);
        color: hsl(30, 20%, 82%);
    }

    table.fazz-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-variant-numeric: tabular-nums;
    }

    table.fazz-table thead th {
        position: sticky;
        top: 0;
        z-index: 1;
        background-color: hsl(22, 16%, 15%);
        border-bottom: 1px solid hsl(24, 12%, 28%);
        padding: 0.625rem 0.75rem;
        color: hsl(30, 20%, 82%);
        font-size: 0.6875rem;
        font-weight: 600;
        letter-spacing: 0.05em;
        line-height: 1rem;
        text-align: left;
        text-transform: uppercase;
    }

    table.fazz-table tbody td {
        border-bottom: 1px solid hsl(24, 12%, 22%);
        padding: 0.625rem 0.75rem;
        font-variant-numeric: tabular-nums;
    }

    table.fazz-table tbody tr:last-child td {
        border-bottom: 0;
    }

    table.fazz-table .is-numeric,
    table.fazz-table td[align='right'] {
        font-variant-numeric: tabular-nums;
        text-align: right;
    }

    input.fazz-input:not([type='checkbox']):not([type='radio']),
    textarea.fazz-input,
    select.fazz-input {
        width: 100%;
        min-width: 0;
        min-height: 2.5rem;
        padding: 0.5rem 0.75rem;
        border-radius: 0.25rem;
        font-size: 0.875rem;
        line-height: 1.25rem;
    }

    button.fazz-button,
    a.fazz-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        min-height: 2.25rem;
        border-radius: 0.25rem;
        font-size: 0.875rem;
        line-height: 1.25rem;
        text-align: center;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
    }

    button.fazz-button--xsmall,
    a.fazz-button--xsmall {
        min-height: 1.75rem;
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
    }

    button.fazz-button--small,
    a.fazz-button--small {
        min-height: 2.25rem;
        padding: 0.5rem 1rem;
    }

    button.fazz-button--large,
    a.fazz-button--large {
        min-height: 3rem;
        padding: 1rem;
    }

    button.fazz-button--xlarge,
    a.fazz-button--xlarge {
        min-height: 3rem;
        padding: 1rem;
        width: 100%;
    }

    /* Authentication: flat surfaces, hard borders, one accent colour. */
    .fazz-auth {
        overflow-x: hidden;
    }

    .fazz-auth .fazz-auth-card {
        background-color: #241a14 !important;
        border-color: #ea580c !important;
        border-radius: 0 !important;
        box-shadow: 5px 5px 0 #ea580c !important;
    }

    .fazz-auth input.fazz-input:not([type='checkbox']):not([type='radio']),
    .fazz-auth textarea.fazz-input {
        min-height: 2.75rem !important;
        padding: 0.625rem 0.875rem !important;
        border-width: 2px !important;
        border-radius: 0 !important;
        background-color: #17100c !important;
        border-color: #7c2d12 !important;
        color: #f5f5f4 !important;
        box-shadow: none !important;
    }

    .fazz-auth input.fazz-input:not([type='checkbox']):not([type='radio']):focus,
    .fazz-auth textarea.fazz-input:focus {
        border-color: #f97316 !important;
        box-shadow: 3px 3px 0 #ea580c !important;
    }

    .fazz-auth input.fazz-input:disabled {
        opacity: 0.65 !important;
    }

    .fazz-auth label {
        color: #fdba74 !important;
        font-size: 0.75rem !important;
        font-weight: 600 !important;
        letter-spacing: 0 !important;
        text-transform: none !important;
    }

    .fazz-auth button.fazz-button {
        border-width: 2px !important;
        border-radius: 0 !important;
        font-weight: 700 !important;
        letter-spacing: 0 !important;
        text-transform: none !important;
        box-shadow: 3px 3px 0 #17100c !important;
    }

    .fazz-auth button.fazz-button--xlarge {
        min-height: 3rem !important;
    }

    .fazz-auth .input-help,
    .fazz-auth .input-help p {
        color: #a8a29e !important;
    }

    .fazz-auth .input-help.error,
    .fazz-auth .input-help.error p {
        color: #fca5a5 !important;
    }

    /* Scroll Bar Style */
    ::-webkit-scrollbar {
        background: none;
        width: 16px;
        height: 16px;
    }

    ::-webkit-scrollbar-thumb {
        border: solid 0 rgb(0 0 0 / 0%);
        border-right-width: 4px;
        border-left-width: 4px;
        -webkit-border-radius: 9px 4px;
        -webkit-box-shadow: inset 0 0 0 1px hsl(24, 72%, 45%), inset 0 0 0 4px hsl(22, 16%, 18%);
    }

    ::-webkit-scrollbar-track-piece {
        margin: 4px 0;
    }

    ::-webkit-scrollbar-thumb:horizontal {
        border-right-width: 0;
        border-left-width: 0;
        border-top-width: 4px;
        border-bottom-width: 4px;
        -webkit-border-radius: 4px 9px;
    }

    ::-webkit-scrollbar-corner {
        background: transparent;
    }

    /* Light theme is opt-in; dark remains the default. */
    html[data-theme='light'] {
        color-scheme: light;
    }

    html[data-theme='light'] body {
        background-color: #f8fafc !important;
        color: #1e293b !important;
    }

    html[data-theme='light'] .fazz-card {
        background-color: #ffffff;
        border-color: #e2e8f0;
        box-shadow: 0 1px 2px rgb(15 23 42 / 0.08);
    }

    html[data-theme='light'] .fazz-toolbar,
    html[data-theme='light'] table.fazz-table thead th,
    html[data-theme='light'] table.fazz-table tbody td {
        border-color: #e2e8f0;
    }

    html[data-theme='light'] table.fazz-table thead th {
        background-color: #f8fafc;
        color: #475569;
    }

    html[data-theme='light'] label.fazz-label {
        color: #475569;
    }

    html[data-theme='light'] .fazz-help,
    html[data-theme='light'] .fazz-help p {
        color: #64748b;
    }

    html[data-theme='light'] .fazz-error,
    html[data-theme='light'] .fazz-error p {
        color: #dc2626;
    }

    html[data-theme='light'] .fazz-badge.is-success {
        background-color: rgb(16 185 129 / 0.12);
        border-color: rgb(16 185 129 / 0.3);
        color: #047857;
    }

    html[data-theme='light'] .fazz-badge.is-warning {
        background-color: rgb(245 158 11 / 0.12);
        border-color: rgb(245 158 11 / 0.3);
        color: #b45309;
    }

    html[data-theme='light'] .fazz-badge.is-danger {
        background-color: rgb(239 68 68 / 0.12);
        border-color: rgb(239 68 68 / 0.3);
        color: #b91c1c;
    }

    html[data-theme='light'] .fazz-badge.is-info {
        background-color: rgb(14 165 233 / 0.12);
        border-color: rgb(14 165 233 / 0.3);
        color: #0369a1;
    }

    html[data-theme='light'] .fazz-badge.is-neutral {
        background-color: rgb(100 116 139 / 0.1);
        border-color: rgb(100 116 139 / 0.25);
        color: #475569;
    }

    /* Compact mode only tightens the most common spacing utilities. */
    html[data-compact='true'] .p-6 {
        padding: 1rem !important;
    }

    html[data-compact='true'] .p-4 {
        padding: 0.75rem !important;
    }

    html[data-compact='true'] .px-6 {
        padding-left: 1rem !important;
        padding-right: 1rem !important;
    }

    html[data-compact='true'] .py-6 {
        padding-top: 1rem !important;
        padding-bottom: 1rem !important;
    }

    html[data-compact='true'] .gap-6 {
        gap: 0.75rem !important;
    }

    html[data-compact='true'] .space-y-6 > :not([hidden]) ~ :not([hidden]) {
        margin-top: 0.75rem !important;
    }

    html[data-compact='true'] .fazz-field {
        margin-bottom: 0.75rem;
    }

    html[data-compact='true'] .fazz-toolbar {
        gap: 0.5rem;
        padding-bottom: 0.5rem;
    }

    html[data-compact='true'] input.fazz-input:not([type='checkbox']):not([type='radio']),
    html[data-compact='true'] textarea.fazz-input,
    html[data-compact='true'] select.fazz-input {
        min-height: 2.25rem;
        padding: 0.375rem 0.625rem;
    }

    html[data-compact='true'] table.fazz-table thead th,
    html[data-compact='true'] table.fazz-table tbody td {
        padding: 0.375rem 0.5rem;
    }

    html[data-compact='true'] button.fazz-button,
    html[data-compact='true'] a.fazz-button {
        min-height: 2rem;
    }

    html[data-font='large'] {
        font-size: 112.5%;
    }
`;

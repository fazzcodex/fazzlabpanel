import { Action, action } from 'easy-peasy';
import { FlashMessageType } from '@/components/MessageBox';
import { httpErrorToHuman } from '@/api/http';

export interface FlashStore {
    items: FlashMessage[];
    addFlash: Action<FlashStore, FlashMessage>;
    addError: Action<FlashStore, { message: string; key?: string }>;
    addToast: Action<FlashStore, AddToastPayload>;
    clearAndAddHttpError: Action<FlashStore, { error?: Error | any | null; key?: string }>;
    clearFlashes: Action<FlashStore, string | void>;
    removeFlash: Action<FlashStore, string>;
}

export interface FlashMessage {
    id?: string;
    key?: string;
    type: FlashMessageType;
    title?: string;
    message: string;
    toast?: boolean;
    actionLabel?: string;
    onAction?: () => void;
    duration?: number;
}

export interface AddToastPayload {
    message: string;
    type?: FlashMessageType;
    title?: string;
    key?: string;
    actionLabel?: string;
    onAction?: () => void;
    duration?: number;
}

let nextToastId = 0;
const createId = () => `flash-${Date.now()}-${nextToastId++}`;

const flashes: FlashStore = {
    items: [],

    addFlash: action((state, payload) => {
        state.items.push({ ...payload, id: payload.id || createId() });
    }),

    addError: action((state, payload) => {
        state.items.push({ type: 'error', title: 'Error', toast: true, id: createId(), ...payload });
    }),

    addToast: action((state, payload) => {
        const { message, type = 'info', title, key, actionLabel, onAction, duration } = payload;

        state.items.push({
            id: createId(),
            key,
            type,
            title,
            message,
            toast: true,
            actionLabel,
            onAction,
            duration,
        });
    }),

    clearAndAddHttpError: action((state, payload) => {
        if (!payload.error) {
            state.items = [];
        } else {
            console.error(payload.error);

            state.items = [
                {
                    id: createId(),
                    type: 'error',
                    title: 'Error',
                    key: payload.key,
                    message: httpErrorToHuman(payload.error),
                    toast: true,
                },
            ];
        }
    }),

    clearFlashes: action((state, payload) => {
        state.items = payload ? state.items.filter((flashes) => flashes.key !== payload) : [];
    }),

    removeFlash: action((state, payload) => {
        state.items = state.items.filter((flash) => flash.id !== payload);
    }),
};

export default flashes;

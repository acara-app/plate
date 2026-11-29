import { ACARA_CHAT_CATALOG } from '@/components/chat/visuals/catalog-handshake';
import { decide } from '@/routes/approvals';
import { stream } from '@/routes/chat';
import { stop as stopStream } from '@/routes/chat/stream';
import type { AiAllowance } from '@/types';
import type { ApprovalDecisionsPayload, ChatStatus } from '@/types/chat';
import type { FileUIPart, UIMessage } from 'ai';
import { useCallback, useEffect, useReducer, useRef } from 'react';
import { chatReducer, createInitialState } from './chat/message-reducer';
import {
    createStreamTracking,
    type StreamTracking,
} from './chat/process-event';
import { useStreamChannel } from './chat/use-stream-channel';
import { useStreamRecovery } from './chat/use-stream-recovery';

interface UseChatStreamOptions {
    conversationId: string;
    userId: number;
    initialMessages: UIMessage[];
    initialStreaming?: boolean;
    onFinish?: () => void;
}

interface UseChatStreamReturn {
    messages: UIMessage[];
    sendMessage: (message: { text: string; files?: FileUIPart[] }) => void;
    submitApprovalDecisions: (
        decisions: ApprovalDecisionsPayload,
    ) => Promise<'resumed' | 'recorded'>;
    stop: () => void;
    clearError: () => void;
    status: ChatStatus;
    error: Error | undefined;
    isStreaming: boolean;
    isSubmitting: boolean;
    isConnected: boolean;
    usageLimitTrigger: AiAllowance | null;
    clearUsageLimitTrigger: () => void;
}

function isUsageLimitPayload(
    body: unknown,
): body is AiAllowance & { error: 'usage_limit_exceeded' } {
    return (
        typeof body === 'object' &&
        body !== null &&
        (body as { error?: unknown }).error === 'usage_limit_exceeded'
    );
}

export function useChatStream({
    conversationId,
    userId,
    initialMessages,
    initialStreaming = false,
    onFinish,
}: UseChatStreamOptions): UseChatStreamReturn {
    const [state, dispatch] = useReducer(
        chatReducer,
        initialMessages,
        createInitialState,
    );

    const seenEventIdsRef = useRef<Set<string>>(new Set());
    const trackingRef = useRef<StreamTracking>(createStreamTracking());
    const streamActiveRef = useRef(false);
    const onFinishRef = useRef(onFinish);
    onFinishRef.current = onFinish;

    const {
        startReplayPolling,
        stopReplayPolling,
        finishStream,
        resumeOnMount,
        resetReplayState,
        classifyLiveEvent,
        catchUp,
    } = useStreamRecovery({
        conversationId,
        dispatch,
        seenEventIdsRef,
        trackingRef,
        streamActiveRef,
        onFinishRef,
    });

    const { isConnected } = useStreamChannel({
        userId,
        conversationId,
        status: state.status,
        dispatch,
        seenEventIdsRef,
        trackingRef,
        streamActiveRef,
        startReplayPolling,
        stopReplayPolling,
        finishStream,
        resetReplayState,
        classifyLiveEvent,
        catchUp,
    });

    useEffect(() => {
        // initialStreaming = a turn was started server-side (e.g. from the
        // dashboard composer); force polling because it may not have buffered
        // its first event yet when this mounts.
        void resumeOnMount(initialStreaming);
    }, [resumeOnMount, initialStreaming]);

    useEffect(() => {
        dispatch({ type: 'SET_MESSAGES', messages: initialMessages });
    }, [initialMessages]);

    const clearError = useCallback(() => {
        dispatch({ type: 'CLEAR_ERROR' });
    }, []);

    const clearUsageLimitTrigger = useCallback(() => {
        dispatch({ type: 'CLEAR_USAGE_LIMIT' });
    }, []);

    const sendMessage = useCallback(
        (message: { text: string; files?: FileUIPart[] }) => {
            const parts: UIMessage['parts'] = [
                { type: 'text', text: message.text },
                ...(message.files ?? []),
            ];

            resetReplayState();

            dispatch({
                type: 'ADD_USER_MESSAGE',
                message: { id: `user-${Date.now()}`, role: 'user', parts },
            });

            void fetch(stream.url(conversationId), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                credentials: 'include',
                body: JSON.stringify({
                    messages: [{ role: 'user', parts }],
                    catalog: ACARA_CHAT_CATALOG,
                }),
            })
                .then(async (response) => {
                    if (response.status === 402) {
                        const body: unknown = await response.clone().json();

                        if (isUsageLimitPayload(body)) {
                            dispatch({ type: 'USAGE_LIMIT', trigger: body });

                            return;
                        }
                    }

                    if (response.status === 404) {
                        throw new Error('conversation_expired');
                    }

                    if (response.status === 422) {
                        const body = await response.json();
                        if (typeof body.message === 'string') {
                            throw new Error(body.message);
                        }
                    }

                    if (!response.ok) {
                        throw new Error('Failed to send message.');
                    }

                    startReplayPolling();
                })
                .catch((error: unknown) => {
                    stopReplayPolling();
                    dispatch({
                        type: 'FAILED',
                        message:
                            error instanceof Error
                                ? error.message
                                : 'Failed to send message.',
                    });
                });
        },
        [
            conversationId,
            resetReplayState,
            startReplayPolling,
            stopReplayPolling,
        ],
    );

    // A decision only queues a turn, so the outcome has to arrive through the same
    // streaming/replay lifecycle as any other turn rather than from this response.
    const submitApprovalDecisions = useCallback(
        async (
            decisions: ApprovalDecisionsPayload,
        ): Promise<'resumed' | 'recorded'> => {
            resetReplayState();

            const response = await fetch(
                decide.url({ conversation: conversationId }),
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                    },
                    credentials: 'include',
                    body: JSON.stringify({ decisions }),
                },
            );

            if (!response.ok) {
                throw new Error('Failed to submit the decision.');
            }

            const body: unknown = await response.json();
            const recorded =
                typeof body === 'object' &&
                body !== null &&
                (body as { status?: unknown }).status === 'recorded';

            if (recorded) {
                return 'recorded';
            }

            dispatch({ type: 'PROCESSING' });
            startReplayPolling();

            return 'resumed';
        },
        [conversationId, resetReplayState, startReplayPolling],
    );

    const stop = useCallback(() => {
        stopReplayPolling();
        dispatch({ type: 'FINISHED' });

        void fetch(stopStream.url(conversationId), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
        }).catch(() => {});
    }, [conversationId, stopReplayPolling]);

    return {
        messages: state.messages,
        sendMessage,
        submitApprovalDecisions,
        stop,
        clearError,
        status: state.status,
        error: state.error,
        isStreaming: state.status === 'streaming',
        isSubmitting: state.status === 'submitted',
        isConnected,
        usageLimitTrigger: state.usageLimitTrigger,
        clearUsageLimitTrigger,
    };
}

import { useEffect, useRef } from 'react';

/**
 * Polls a URL on an interval and calls `onData` with each response.
 *
 * Polling is used instead of WebSockets because community clinics often have
 * unreliable internet. A failed poll is simply retried on the next tick, and
 * nothing is lost if the tab is closed.
 *
 * @param {string}   url        Endpoint to poll.
 * @param {Function} onData     Called with the parsed JSON body.
 * @param {number}   intervalMs Poll interval in milliseconds.
 * @param {boolean}  enabled    Set false to stop polling.
 */
export default function usePolling(url, onData, intervalMs = 5000, enabled = true) {
    const callbackRef = useRef(onData);
    const abortRef = useRef(null);

    // Keep the latest callback without restarting the interval.
    useEffect(() => {
        callbackRef.current = onData;
    }, [onData]);

    useEffect(() => {
        if (!enabled || !url) {
            return undefined;
        }

        let cancelled = false;

        const tick = async () => {
            if (cancelled) return;

            abortRef.current?.abort();
            const controller = new AbortController();
            abortRef.current = controller;

            try {
                const response = await fetch(url, {
                    signal: controller.signal,
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });

                if (response.ok) {
                    const body = await response.json();
                    if (!cancelled) {
                        callbackRef.current?.(body);
                    }
                }
            } catch (error) {
                // A failed poll is not an error state for the user: the next
                // tick tries again.
                if (error.name !== 'AbortError') {
                    console.debug('Polling request failed, retrying.', error);
                }
            }
        };

        tick();
        const timer = setInterval(tick, intervalMs);

        return () => {
            cancelled = true;
            clearInterval(timer);
            abortRef.current?.abort();
        };
    }, [url, intervalMs, enabled]);
}

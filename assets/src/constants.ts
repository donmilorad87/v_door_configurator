declare global {
    interface Window {
        visifibDoorConfigurator?: {
            ajax_url: string;
            nonce: string;
            action: string;
            base_url: string;
            url_slug: string;
            recipient_email: string;
            mount?: () => void;
        };
    }
}

const injected = typeof window !== 'undefined' ? window.visifibDoorConfigurator : undefined;

export const constants = {
    base_url: injected?.base_url ?? (import.meta.env.VITE_BASE_URL as string | undefined) ?? '',
    ajax_url: injected?.ajax_url ?? '',
    nonce: injected?.nonce ?? '',
    action: injected?.action ?? 'visifib_send_quote',
    url_slug: injected?.url_slug ?? 'configurator',
    recipient_email: injected?.recipient_email ?? '',
};

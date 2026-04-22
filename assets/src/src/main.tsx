import { StrictMode } from 'react'
import { createRoot, type Root } from 'react-dom/client'
import './index.scss'
import App from './App.tsx'

/**
 * Lazy mount: React does NOT auto-render on script load. The host page's
 * toggle script calls `window.visifibDoorConfigurator.mount()` when the user
 * opens the configurator, and listens for the `visifib:ready` custom event
 * (dispatched from App.tsx after the first commit) to hide the loader and
 * reveal the configurator.
 */
let root: Root | null = null

function mount(): void {
    if (root) {
        // Already mounted — re-announce readiness for the waiting toggle JS.
        window.dispatchEvent(new CustomEvent('visifib:ready'))
        return
    }
    const el = document.getElementById('react-root')
    if (!el) return
    root = createRoot(el)
    root.render(
        <StrictMode>
            <App />
        </StrictMode>,
    )
}

if (typeof window !== 'undefined') {
    if (!window.visifibDoorConfigurator) {
        window.visifibDoorConfigurator = {
            ajax_url: '',
            nonce: '',
            action: 'visifib_send_quote',
            base_url: '',
            url_slug: 'configurator',
            recipient_email: '',
        }
    }
    window.visifibDoorConfigurator.mount = mount
}

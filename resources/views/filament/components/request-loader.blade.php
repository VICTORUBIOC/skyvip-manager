<div id="skyvip-request-loader" class="skyvip-request-loader" aria-hidden="true" aria-live="polite">
    <div class="skyvip-request-loader__content" role="status">
        <span class="skyvip-request-loader__spinner"></span>
        <span>Actualizando información…</span>
    </div>
</div>

<script data-navigate-once>
    (() => {
        const loader = document.getElementById('skyvip-request-loader')

        if (! loader) {
            return
        }

        let pendingRequests = 0

        const show = () => {
            pendingRequests += 1
            loader.dataset.active = 'true'
            loader.setAttribute('aria-hidden', 'false')
        }

        const hide = () => {
            pendingRequests = Math.max(0, pendingRequests - 1)

            if (pendingRequests === 0) {
                loader.dataset.active = 'false'
                loader.setAttribute('aria-hidden', 'true')
            }
        }

        document.addEventListener('livewire:init', () => {
            Livewire.hook('request', ({ succeed, fail }) => {
                show()
                succeed(hide)
                fail(hide)
            })
        })

        document.addEventListener('click', (event) => {
            const link = event.target.closest('a[href]')

            if (
                ! link ||
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                link.target ||
                link.hasAttribute('download') ||
                link.hasAttribute('wire:navigate') ||
                link.getAttribute('href')?.startsWith('#') ||
                new URL(link.href).origin !== window.location.origin
            ) {
                return
            }

            show()
        })

        document.addEventListener('submit', (event) => {
            const form = event.target

            if (form.getAttributeNames().some((name) => name.startsWith('wire:submit'))) {
                return
            }

            show()
        })

        window.addEventListener('pageshow', () => {
            pendingRequests = 0
            loader.dataset.active = 'false'
            loader.setAttribute('aria-hidden', 'true')
        })

    })()
</script>

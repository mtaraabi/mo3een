/**
 * Pieces that make Teamras feel like an installed app on phones:
 * the service worker, the browser/status bar color, and the one-time "add to home screen" hint.
 */

const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true
const isIos = () => /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.userAgent.includes('Macintosh') && navigator.maxTouchPoints > 1)

if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}))
}

/**
 * The browser bar (and the status bar of the installed app) takes the top bar's color,
 * light or dark, following the user's theme choice rather than only the phone's setting.
 */
function syncThemeColor() {
    const probe = document.createElement('div')
    probe.className = 'bg-appbar'
    probe.style.display = 'none'
    document.body.append(probe)
    const color = getComputedStyle(probe).backgroundColor
    probe.remove()

    // Turn any CSS color (oklch, color-mix…) into hex, which every browser accepts for theme-color.
    const canvas = document.createElement('canvas')
    canvas.width = canvas.height = 1
    const context = canvas.getContext('2d')
    context.fillStyle = color
    context.fillRect(0, 0, 1, 1)
    const [red, green, blue] = context.getImageData(0, 0, 1, 1).data
    const hex = '#' + [red, green, blue].map((value) => value.toString(16).padStart(2, '0')).join('')

    document.querySelectorAll('meta[name="theme-color"]').forEach((meta) => meta.setAttribute('content', hex))
}

document.addEventListener('DOMContentLoaded', () => {
    syncThemeColor()
    new MutationObserver(syncThemeColor).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] })
})
document.addEventListener('livewire:navigated', syncThemeColor)

let deferredInstall = null

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault()
    deferredInstall = event
    window.dispatchEvent(new CustomEvent('install-available'))
})

document.addEventListener('alpine:init', () => {
    /**
     * Shown once on phones that haven't installed the app. Chrome on Android offers a real install
     * button; iPhones (Safari or Chrome) only allow it from the share menu, so we say where.
     */
    window.Alpine.data('installHint', () => ({
        visible: false,
        canPrompt: false,
        ios: isIos(),

        init() {
            let dismissed = false

            try {
                dismissed = localStorage.getItem('teamras.install-hint') === 'dismissed'
            } catch {}

            const phone = window.matchMedia('(max-width: 1023px)').matches

            this.canPrompt = deferredInstall !== null
            this.visible = phone && ! isStandalone() && ! dismissed && (this.ios || this.canPrompt)

            window.addEventListener('install-available', () => {
                this.canPrompt = true
                this.visible = phone && ! isStandalone() && ! dismissed
            })
        },

        async install() {
            if (! deferredInstall) {
                return
            }

            deferredInstall.prompt()
            await deferredInstall.userChoice
            deferredInstall = null
            this.dismiss()
        },

        dismiss() {
            this.visible = false

            try {
                localStorage.setItem('teamras.install-hint', 'dismissed')
            } catch {}
        },
    }))
})

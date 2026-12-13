// The build without bundled CSS: its styles come from app.css, in a layer Tailwind can override.
import Swal from 'sweetalert2/dist/sweetalert2.esm.js'

/**
 * Every "are you sure?" in the app is a SweetAlert styled with the app's Tailwind colors,
 * light or dark to match the page.
 *
 * In Blade, keep using wire:confirm. Optional attributes on the same element:
 *   data-confirm-text="..."     a second, smaller line under the question
 *   data-confirm-button="..."   the confirm button's label (default: "تأكيد")
 *   data-confirm-variant="danger|primary"   (default: danger for delete/remove actions)
 */

const buttonBase = 'inline-flex h-10 min-w-24 items-center justify-center rounded-lg px-4 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-white dark:focus-visible:ring-offset-slate-900'

const variants = {
    danger: {
        button: 'bg-rose-600 text-white hover:bg-rose-700 focus-visible:ring-rose-500 dark:bg-rose-500 dark:hover:bg-rose-400',
        icon: 'warning',
        iconColor: 'var(--color-rose-500)',
    },
    primary: {
        button: 'bg-primary-600 text-white hover:bg-primary-700 focus-visible:ring-primary-500 dark:bg-primary-500 dark:hover:bg-primary-400',
        icon: 'question',
        iconColor: 'var(--color-primary-500)',
    },
}

const isDark = () => document.documentElement.classList.contains('dark')

/**
 * Shows a confirmation dialog and resolves to true when the user confirms.
 *
 * @param {{ title: string, text?: string, confirmText?: string, variant?: 'danger'|'primary', expected?: string }} options
 * @returns {Promise<boolean>}
 */
export async function confirmDialog({ title, text = '', confirmText = 'تأكيد', variant = 'danger', expected = null }) {
    const style = variants[variant] ?? variants.danger

    const result = await Swal.fire({
        title,
        text: text || undefined,
        icon: style.icon,
        iconColor: style.iconColor,
        theme: isDark() ? 'dark' : 'light',
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'إلغاء',
        focusCancel: variant === 'danger',
        buttonsStyling: false,
        returnFocus: true,
        backdrop: isDark() ? 'rgb(0 0 0 / 0.6)' : 'rgb(15 23 42 / 0.4)',
        input: expected ? 'text' : undefined,
        inputPlaceholder: expected ?? undefined,
        inputValidator: expected ? (value) => (value === expected ? null : `اكتب "${expected}" بالضبط للتأكيد`) : undefined,
        customClass: {
            container: 'backdrop-blur-[2px]',
            popup: 'w-[26rem] max-w-[calc(100vw-2rem)] rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl dark:border-slate-800 dark:bg-slate-900',
            icon: 'mt-1 mb-4 scale-75',
            title: 'p-0 text-lg font-semibold text-slate-900 dark:text-slate-100',
            htmlContainer: 'mx-0 mt-2 p-0 text-sm leading-6 text-slate-500 dark:text-slate-400',
            input: 'mx-0 mt-4 h-10 rounded-lg border border-slate-200 bg-white px-3 text-sm text-slate-900 shadow-none focus:border-primary-500 focus:ring-0 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100',
            validationMessage: 'mx-0 mt-2 rounded-lg bg-rose-50 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
            actions: 'mt-6 w-full gap-2',
            confirmButton: `${buttonBase} ${style.button}`,
            cancelButton: `${buttonBase} border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus-visible:ring-slate-400 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:hover:bg-slate-700/70`,
        },
    })

    return result.isConfirmed
}

window.confirmDialog = confirmDialog

/**
 * Livewire's wire:confirm calls el.__livewire_confirm(action, instead) and normally uses the
 * browser's confirm(). We answer with a SweetAlert instead, reading the message from the element.
 */
const livewireConfirm = Symbol('livewireConfirm')

Object.defineProperty(Element.prototype, '__livewire_confirm', {
    configurable: true,
    set(callback) {
        this[livewireConfirm] = callback
    },
    get() {
        if (! this[livewireConfirm]) {
            return undefined
        }

        return (action, instead) => {
            const attribute = Array.from(this.attributes).find((attr) => attr.name.startsWith('wire:confirm'))
            const message = (attribute?.value || 'متأكد؟').replaceAll('\\n', '\n')
            const isPrompt = attribute?.name.split('.').includes('prompt')
            const [title, expected] = isPrompt ? message.split('|') : [message, null]
            const clickExpression = Array.from(this.attributes).find((attr) => attr.name.startsWith('wire:click'))?.value ?? ''

            confirmDialog({
                title,
                text: this.dataset.confirmText,
                confirmText: this.dataset.confirmButton,
                variant: this.dataset.confirmVariant ?? (/delete|remove/i.test(clickExpression) ? 'danger' : 'primary'),
                expected,
            }).then((confirmed) => (confirmed ? action() : instead()))
        }
    },
})

/**
 * Livewire also asks with the browser's confirm() when the session has expired (419).
 */
document.addEventListener('livewire:init', () => {
    let asked = false

    window.Livewire.interceptRequest(({ onError }) => {
        onError(({ response, preventDefault }) => {
            if (response?.status !== 419) {
                return
            }

            preventDefault()

            if (asked) {
                return
            }

            asked = true

            confirmDialog({
                title: 'انتهت الجلسة',
                text: 'مرّ وقت طويل من آخر استخدام. حدّث الصفحة عشان تكمل.',
                confirmText: 'تحديث الصفحة',
                variant: 'primary',
            }).then((confirmed) => {
                asked = false

                if (confirmed) {
                    window.location.reload()
                }
            })
        })
    })
})

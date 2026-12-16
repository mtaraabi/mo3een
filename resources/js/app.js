import './confirm'
import './app-shell'

/**
 * Task attachments: pick, drop or paste files, check them in the browser,
 * then send them to the drawer one by one (so each request stays small).
 */
document.addEventListener('alpine:init', () => {
    /**
     * One shared status / priority / assignee menu for all task rows. Each row only
     * carries a small button that sends its task id and current value here.
     */
    window.Alpine.data('rowMenu', () => ({
        kind: null,
        task: null,
        current: null,
        selected: [],
        position: '',
        openedAt: 0,

        open({ kind, task, current = null, selected = [], el }) {
            if (this.kind && this.task === task && this.kind === kind) {
                return this.close(true)
            }

            Object.assign(this, { kind, task, current, selected: [...selected], position: '', openedAt: Date.now() })

            this.$nextTick(() => {
                const anchor = el.getBoundingClientRect()
                const panel = this.$refs.panel.getBoundingClientRect()
                const left = Math.max(8, Math.min(anchor.right - panel.width, window.innerWidth - panel.width - 8))
                const below = anchor.bottom + 4
                const top = below + panel.height > window.innerHeight - 8 ? Math.max(8, anchor.top - panel.height - 4) : below

                this.position = `top: ${top}px; left: ${left}px`
            })
        },

        close(force = false) {
            // The click that opened the menu also reaches the "outside" listener; ignore it.
            if (! force && Date.now() - this.openedAt < 50) {
                return
            }

            this.kind = null
        },

        pick(method, value) {
            this.$wire[method](this.task, value)
            this.close(true)
        },

        toggleMember(userId) {
            this.selected = this.selected.includes(userId)
                ? this.selected.filter((id) => id !== userId)
                : [...this.selected, userId]

            this.$wire.toggleAssignee(this.task, userId)
        },
    }))

    window.Alpine.data('attachmentUploader', ({ maxBytes, maxLabel, extensions, canUpload }) => ({
        canUpload,
        queue: [],
        uploading: null,
        progress: 0,
        dragging: false,
        preview: null,

        pick() {
            this.$refs.attachmentInput?.click()
        },

        drop(event) {
            this.dragging = false
            this.add(event.dataTransfer?.files)
        },

        paste(event) {
            const files = event.clipboardData?.files

            if (this.canUpload && files?.length) {
                event.preventDefault()
                this.add(files)
            }
        },

        add(fileList) {
            if (! this.canUpload) {
                return
            }

            for (const file of Array.from(fileList || [])) {
                const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : ''

                if (! extensions.includes(extension)) {
                    this.toast(`"${file.name}": نوع الملف غير مسموح`)
                } else if (file.size > maxBytes) {
                    this.toast(`"${file.name}" أكبر من ${maxLabel}، ما ينرفع`)
                } else {
                    this.queue.push(file)
                }
            }

            if (this.$refs.attachmentInput) {
                this.$refs.attachmentInput.value = ''
            }

            this.next()
        },

        next() {
            if (this.uploading || ! this.queue.length) {
                return
            }

            this.uploading = this.queue.shift()
            this.progress = 0

            const done = () => {
                this.uploading = null
                this.next()
            }

            this.$wire.upload('upload', this.uploading, done, () => {
                this.toast(`ما قدرنا نرفع "${this.uploading.name}"`)
                done()
            }, (event) => this.progress = event.detail.progress)
        },

        toast(message) {
            window.dispatchEvent(new CustomEvent('toast', { detail: { message } }))
        },
    }))
})

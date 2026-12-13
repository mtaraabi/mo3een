import './confirm'

/**
 * Task attachments: pick, drop or paste files, check them in the browser,
 * then send them to the drawer one by one (so each request stays small).
 */
document.addEventListener('alpine:init', () => {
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

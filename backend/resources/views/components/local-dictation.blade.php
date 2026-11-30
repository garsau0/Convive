@props(['fieldId', 'anonymous' => false])

<div
    class="grid gap-2"
    x-data="{
        state: 'ready',
        message: '',
        announcement: '',
        warning: '',
        atLimit: false,
        downloadAnnounced: false,
        fieldId: '',
        recorder: null,
        stream: null,
        timer: null,
        countdown: null,
        transcriptionOperation: null,
        transcriptionReminder: null,
        secondsRemaining: 30,
        warned: false,
        chunks: [],
        destroyed: false,
        init() {
            if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia || !window.MediaRecorder || !window.AudioContext || !window.OfflineAudioContext) {
                this.state = 'unavailable'
                this.message = 'El dictado no está disponible. Puedes escribir.'
                this.announcement = this.message
            }
        },
        async toggle() {
            if (this.state === 'listening') {
                this.stop()
                return
            }
            if (this.state !== 'ready') return
            this.state = 'preparing'
            this.warning = ''
            this.atLimit = false
            this.downloadAnnounced = false
            this.message = 'Solicitando acceso al micrófono.'
            this.announcement = this.message
            try {
                console.info('[Dictado] Solicitando acceso al micrófono.')
                const stream = await navigator.mediaDevices.getUserMedia({
                    audio: {
                        channelCount: 1,
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true
                    }
                })
                if (this.destroyed) {
                    stream.getTracks().forEach(track => track.stop())
                    return
                }
                this.stream = stream
                this.chunks = []
                const recorder = new MediaRecorder(stream)
                console.info('[Dictado] MediaRecorder creado.', { formato: recorder.mimeType })
                this.recorder = recorder
                recorder.ondataavailable = event => {
                    if (event.data.size) this.chunks.push(event.data)
                }
                recorder.onerror = event => {
                    console.error('[Dictado] Error durante la grabación:', event.error || new Error('Error de MediaRecorder'))
                    recorder.onstop = null
                    recorder.ondataavailable = null
                    this.chunks = []
                    this.releaseAudio()
                    if (!this.destroyed) {
                        this.state = 'ready'
                        this.message = 'Error de reconocimiento. Puedes escribir o volver a intentarlo.'
                        this.announcement = this.message
                    }
                }
                recorder.onstop = () => this.transcribe(recorder.mimeType)
                recorder.start()
                console.info('[Dictado] Grabación iniciada.')
                this.state = 'listening'
                this.message = 'Te estamos escuchando.'
                this.announcement = this.message
                this.secondsRemaining = 30
                this.warned = false
                const endsAt = Date.now() + 30000
                this.countdown = window.setInterval(() => {
                    this.secondsRemaining = Math.max(0, Math.ceil((endsAt - Date.now()) / 1000))
                    if (this.secondsRemaining > 0 && this.secondsRemaining <= 10 && !this.warned) {
                        this.warned = true
                        this.warning = 'Quedan ' + this.secondsRemaining + ' segundos de grabación.'
                    }
                }, 250)
                this.timer = window.setTimeout(() => this.stop(true), 30000)
            } catch (error) {
                console.error('[Dictado] Error al preparar el micrófono o la grabación:', error)
                this.releaseAudio()
                if (!this.destroyed) {
                    this.state = 'ready'
                    this.message = error.name === 'NotAllowedError'
                        ? 'No hay permiso para usar el micrófono. Puedes escribir.'
                        : 'No se pudo usar el micrófono. Puedes escribir.'
                    this.announcement = this.message
                }
            }
        },
        stop(atLimit = false) {
            if (this.state !== 'listening') return
            this.state = 'transcribing'
            this.atLimit = atLimit
            this.warning = ''
            this.message = atLimit
                ? 'Has llegado al límite de grabación. Preparando la transcripción del fragmento.'
                : 'Preparando la transcripción del fragmento.'
            this.announcement = this.message
            if (this.timer !== null) window.clearTimeout(this.timer)
            this.timer = null
            if (this.countdown !== null) window.clearInterval(this.countdown)
            this.countdown = null
            try {
                const recorder = Alpine.raw(this.recorder)
                if (!recorder || recorder.state === 'inactive') throw new Error('recorder unavailable')
                recorder.stop()
                console.info('[Dictado] Grabación detenida; esperando audio.')
            } catch (error) {
                console.error('[Dictado] Error al detener la grabación:', error)
                this.releaseAudio()
                this.state = 'ready'
                this.message = 'Error de reconocimiento. Puedes escribir o volver a intentarlo.'
                this.announcement = this.message
            }
        },
        async transcribe(type) {
            const chunks = this.chunks
            this.chunks = []
            this.releaseAudio()
            if (this.destroyed) return
            const operation = Symbol()
            this.transcriptionOperation = operation
            const isCurrent = () => this.transcriptionOperation === operation && !this.destroyed && this.$el.isConnected
            let inferenceStarted = false
            let context
            let phase = 'preparación del audio'
            try {
                if (typeof window.transcribeLocally !== 'function') throw new Error('worker unavailable')
                const blob = new Blob(chunks, { type })
                if (!blob.size) throw new Error('La grabación está vacía.')
                console.info('[Dictado] Grabación recibida para decodificar.', { formato: type, bytes: blob.size })
                phase = 'decodificación del audio'
                context = new AudioContext()
                const decoded = await context.decodeAudioData(await blob.arrayBuffer())
                console.info('[Dictado] Audio decodificado.', { canales: decoded.numberOfChannels, frecuencia: decoded.sampleRate })
                phase = 'conversión a mono de 16 kHz'
                const offline = new OfflineAudioContext(1, Math.ceil(decoded.duration * 16000), 16000)
                const source = offline.createBufferSource()
                source.buffer = decoded
                source.connect(offline.destination)
                source.start()
                const audio = await offline.startRendering()
                console.info('[Dictado] Conversión completada.', { canales: audio.numberOfChannels, frecuencia: audio.sampleRate })
                if (!isCurrent()) return
                phase = 'transferencia e inferencia en el worker'
                const text = await window.transcribeLocally(audio.getChannelData(0), progress => {
                    if (!isCurrent()) return
                    if (progress.status === 'loading') {
                        this.message = 'Preparando el modelo de reconocimiento de voz.'
                        if (!this.atLimit) this.announcement = this.message
                    }
                    if (progress.status === 'progress') {
                        this.message = 'Descargando modelo: ' + Math.round(progress.progress) + ' % del archivo actual.'
                        if (!this.downloadAnnounced) {
                            this.downloadAnnounced = true
                            this.announcement = this.atLimit
                                ? 'Has llegado al límite de grabación. Descargando el modelo para transcribir el fragmento.'
                                : 'Descargando el modelo de reconocimiento de voz.'
                        }
                    }
                    if (progress.status === 'transcribing' && !inferenceStarted) {
                        inferenceStarted = true
                        this.message = 'Transcribiendo el fragmento…'
                        this.announcement = this.atLimit
                            ? 'Has llegado al límite de grabación. ' + this.message
                            : this.message
                        this.scheduleTranscriptionReminders(isCurrent)
                    }
                })
                console.info('[Dictado] Resultado recibido del worker.')
                if (!isCurrent()) return
                phase = 'sincronización con el formulario'
                const field = document.getElementById(this.fieldId)
                if (!field) throw new Error('field unavailable')
                const result = text.trim()
                if (!result) {
                    this.message = 'No se ha detectado voz. Inténtalo de nuevo.'
                } else {
                    const separator = field.value && !/\s$/.test(field.value) ? ' ' : ''
                    const remaining = field.maxLength < 0 ? result.length + 1 : field.maxLength - field.value.length
                    const addition = (separator + result).slice(0, Math.max(0, remaining))
                    if (!addition) {
                        this.message = 'El texto ha alcanzado el límite.'
                    } else {
                        const editing = document.activeElement === field
                        const selectionStart = editing ? field.selectionStart : null
                        const selectionEnd = editing ? field.selectionEnd : null
                        const selectionDirection = editing ? field.selectionDirection : null
                        const scrollTop = field.scrollTop
                        const scrollLeft = field.scrollLeft
                        field.value += addition
                        if (editing && selectionStart !== null && selectionEnd !== null) {
                            field.setSelectionRange(selectionStart, selectionEnd, selectionDirection)
                            field.scrollTop = scrollTop
                            field.scrollLeft = scrollLeft
                        }
                        field.dispatchEvent(new Event('input', { bubbles: true }))
                        console.info('[Dictado] Campo actualizado y sincronizado mediante input.')
                        this.message = addition.length < separator.length + result.length
                            ? 'Transcripción incompleta: el texto ha alcanzado el límite.'
                            : 'Transcripción completada. Revisa el texto.'
                    }
                }
                this.announcement = this.message
                this.state = 'ready'
            } catch (error) {
                console.error('[Dictado] Error en ' + phase + ':', error)
                if (isCurrent()) {
                    this.state = 'ready'
                    this.message = 'Error de reconocimiento. Puedes escribir o volver a intentarlo.'
                    this.announcement = this.message
                }
            } finally {
                if (this.transcriptionOperation === operation) this.endTranscription()
                if (context) await context.close().catch(error => console.error('[Dictado] Error al cerrar AudioContext:', error))
            }
        },
        scheduleTranscriptionReminders(isCurrent) {
            this.transcriptionReminder = window.setTimeout(() => {
                if (!isCurrent()) return
                this.announcement = 'La transcripción sigue en curso.'
                this.transcriptionReminder = window.setTimeout(() => {
                    if (!isCurrent()) return
                    this.transcriptionReminder = null
                    this.announcement = 'La transcripción sigue en curso después de un minuto.'
                }, 40000)
            }, 20000)
        },
        endTranscription() {
            this.transcriptionOperation = null
            if (this.transcriptionReminder !== null) window.clearTimeout(this.transcriptionReminder)
            this.transcriptionReminder = null
        },
        releaseAudio() {
            if (this.timer !== null) window.clearTimeout(this.timer)
            this.timer = null
            if (this.countdown !== null) window.clearInterval(this.countdown)
            this.countdown = null
            const stream = Alpine.raw(this.stream)
            if (stream) stream.getTracks().forEach(track => track.stop())
            this.stream = null
            this.recorder = null
        },
        release() {
            this.destroyed = true
            this.endTranscription()
            const recorder = Alpine.raw(this.recorder)
            if (recorder) {
                recorder.ondataavailable = null
                recorder.onstop = null
                recorder.onerror = null
                try { if (recorder.state !== 'inactive') recorder.stop() } catch (error) {}
            }
            this.chunks = []
            this.releaseAudio()
        },
        destroy() { this.release() }
    }"
    data-field-id="{{ $fieldId }}"
    x-init="fieldId = $el.dataset.fieldId"
    x-on:pagehide.window="release()"
    x-on:pageshow.window="if ($event.persisted) { destroyed = false; state = 'ready'; message = ''; announcement = ''; warning = ''; init() }"
    x-on:livewire:navigating.window="release()"
>
    @if ($anonymous)
        <p>Puedes escribirlo o contarlo con tu voz</p>
    @endif
    <p x-show="state !== 'unavailable'">Puedes grabar hasta 30 segundos cada vez y continuar dictando después.</p>
    <div class="flex flex-wrap gap-3">
        <button
            type="button"
            class="inline-flex items-center justify-center gap-2 rounded-xl border-2 px-5 font-bold {{ $anonymous ? 'min-h-14' : 'min-h-11' }}"
            style="border-color: var(--border)"
            x-show="state !== 'unavailable'"
            x-bind:aria-disabled="state !== 'ready' && state !== 'listening' ? 'true' : 'false'"
            x-on:click="toggle()"
        >
            <x-lucide name="mic" x-show="state !== 'listening'" />
            <x-lucide name="square" x-show="state === 'listening'" x-cloak />
            <span x-text="state === 'listening' ? '{{ $anonymous ? 'Dejar de hablar' : 'Detener dictado' }}' : '{{ $anonymous ? 'Pulsa para hablar' : 'Dictar' }}'"></span>
        </button>
    </div>
    <p x-show="state === 'listening'" x-cloak aria-hidden="true">Tiempo restante: <span x-text="secondsRemaining"></span> segundos.</p>
    <p aria-hidden="true" x-text="message"></p>
    <p class="sr-only" role="status" aria-atomic="true" x-text="announcement"></p>
    <p role="status" aria-atomic="true" x-text="warning"></p>
    <p x-show="state !== 'unavailable'">Tu voz se procesa en este dispositivo.</p>
    @if ($anonymous)
        <p>No guardamos grabaciones de tu voz.</p>
        <p>Al enviar, una persona adulta revisará el texto.</p>
    @endif
</div>

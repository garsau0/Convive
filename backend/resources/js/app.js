let dictationWorker;
let pendingDictation;

window.transcribeLocally = (audio, onProgress) => {
    if (pendingDictation) {
        console.error('[Dictado: worker] Ya hay una transcripción en curso.');
        return Promise.reject(new Error('busy'));
    }

    if (!dictationWorker) {
        console.info('[Dictado: worker] Creando worker de Vite.');
        dictationWorker = new Worker(new URL('./dictation-worker.js', import.meta.url), { type: 'module' });
        dictationWorker.onmessage = ({ data }) => {
            if (!pendingDictation) return;
            if (data.status === 'progress' || data.status === 'loading' || data.status === 'transcribing') {
                pendingDictation.onProgress(data);
            } else if (data.status === 'complete' || data.status === 'error') {
                const pending = pendingDictation;
                pendingDictation = null;
                if (data.status === 'complete') {
                    console.info('[Dictado: worker] Transcripción recibida.');
                    pending.resolve(data.text);
                } else {
                    const error = new Error(data.error?.message || 'Error de transcripción');
                    error.name = data.error?.name || 'Error';
                    if (data.error?.stack) error.stack = data.error.stack;
                    console.error(`[Dictado: worker] Fallo comunicado en ${data.phase}:`, error);
                    pending.reject(error);
                }
            }
        };
        dictationWorker.onerror = (event) => {
            console.error('[Dictado: worker] Error al cargar o ejecutar el worker:', event.error || event.message, {
                archivo: event.filename, linea: event.lineno, columna: event.colno,
            });
            if (pendingDictation) pendingDictation.reject(event.error || new Error(event.message || 'Error del worker'));
            pendingDictation = null;
            dictationWorker.terminate();
            dictationWorker = null;
        };
        dictationWorker.onmessageerror = () => {
            console.error('[Dictado: worker] Error al deserializar la respuesta del worker.');
            if (pendingDictation) pendingDictation.reject(new Error('No se pudo leer la respuesta del worker.'));
            pendingDictation = null;
            dictationWorker.terminate();
            dictationWorker = null;
        };
    }

    return new Promise((resolve, reject) => {
        pendingDictation = { resolve, reject, onProgress };
        try {
            console.info('[Dictado: worker] Enviando muestras de audio al worker.');
            dictationWorker.postMessage({ audio }, [audio.buffer]);
        } catch (error) {
            console.error('[Dictado: worker] Error al transferir audio:', error);
            pendingDictation = null;
            reject(error);
        }
    });
};

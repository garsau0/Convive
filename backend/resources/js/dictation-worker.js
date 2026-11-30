import { env, pipeline } from '@huggingface/transformers';

env.useBrowserCache = true;

let recognizer;

console.info('[Dictado: worker] Transformers.js cargado; ejecución WASM.');

self.onmessage = async ({ data }) => {
    let phase = 'validación del audio';
    try {
        if (!(data.audio instanceof Float32Array) || data.audio.length === 0) {
            throw new Error('El worker no recibió muestras de audio válidas.');
        }
        console.info('[Dictado: worker] Audio recibido para inferencia.');
        if (!recognizer) {
            phase = 'descarga del modelo e inicialización WASM';
            console.info('[Dictado: worker] Cargando modelo y motor WASM.');
            self.postMessage({ status: 'loading' });
            recognizer = await pipeline('automatic-speech-recognition', 'onnx-community/whisper-base', {
                device: 'wasm',
                dtype: 'q8',
                progress_callback: (progress) => {
                    if (['initiate', 'done'].includes(progress.status)) {
                        console.info('[Dictado: worker] Recurso del modelo:', progress.status, progress.file);
                    }
                    if (progress.status === 'progress' && Number.isFinite(progress.progress)) {
                        self.postMessage({ status: 'progress', progress: progress.progress });
                    }
                },
            });
            console.info('[Dictado: worker] Modelo y motor WASM preparados.');
        }

        phase = 'inferencia';
        console.info('[Dictado: worker] Iniciando inferencia en español.');
        self.postMessage({ status: 'transcribing' });
        const result = await recognizer(data.audio, { language: 'spanish', task: 'transcribe' });
        phase = 'preparación del resultado';
        if (typeof result?.text !== 'string') throw new Error('La inferencia no devolvió texto válido.');
        console.info('[Dictado: worker] Inferencia completada.');
        self.postMessage({ status: 'complete', text: result.text });
    } catch (error) {
        console.error(`[Dictado: worker] Error en ${phase}:`, error);
        recognizer = null;
        self.postMessage({
            status: 'error',
            phase,
            error: { name: error?.name || 'Error', message: String(error?.message || error), stack: error?.stack },
        });
    }
};

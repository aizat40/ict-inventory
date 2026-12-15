export function cameraSession(requestStream) {
    let pending = false;
    let generation = 0;
    let stream = null;
    const release = media => media?.getTracks().forEach(track => track.stop());

    return {
        get pending() { return pending; },
        async start(video) {
            if (pending || stream) return null;
            const request = ++generation;
            pending = true;
            try {
                const candidate = await requestStream({ video, audio: false });
                if (request !== generation) {
                    release(candidate);
                    return null;
                }
                stream = candidate;
                return stream;
            } catch (error) {
                if (request === generation) throw error;
                return null;
            } finally {
                pending = false;
            }
        },
        stop() {
            generation++;
            release(stream);
            stream = null;
        },
    };
}

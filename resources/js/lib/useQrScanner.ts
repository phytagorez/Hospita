import { nextTick, onBeforeUnmount, ref } from 'vue';

export function useQrScanner(onDetected: (code: string) => string) {
    const scannerMessage = ref('');
    const scanning = ref(false);
    const startingCamera = ref(false);
    let isMounted = true;
    const video = ref<HTMLVideoElement | null>(null);
    let stream: MediaStream | null = null;
    let frame: number | null = null;

    function stopScan() {
        scanning.value = false;
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        if (frame !== null) cancelAnimationFrame(frame);
        frame = null;
    }
    async function scan() {
        scannerMessage.value = '';
        const Detector = (
            window as unknown as {
                BarcodeDetector?: new (options: { formats: string[] }) => {
                    detect: (
                        video: HTMLVideoElement,
                    ) => Promise<{ rawValue: string }[]>;
                };
            }
        ).BarcodeDetector;
        if (!Detector) {
            scannerMessage.value =
                'Browser ini belum mendukung pemindai kamera. Cari pasien di tabel untuk check-in.';
            return;
        }
        startingCamera.value = true;
        try {
            const camera = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' },
            });
            if (!isMounted) {
                camera.getTracks().forEach((track) => track.stop());
                return;
            }
            stream = camera;
            scanning.value = true;
            await nextTick();
            const detector = new Detector({ formats: ['qr_code'] });
            if (video.value) {
                video.value.srcObject = stream;
                await video.value.play();
            }
            async function detect() {
                if (!scanning.value || !video.value) return;
                try {
                    const codes = await detector.detect(video.value);
                    if (!scanning.value) return;
                    if (codes[0]) {
                        const code = codes[0].rawValue.trim().toUpperCase();
                        stopScan();
                        scannerMessage.value = onDetected(code);
                        return;
                    }
                    frame = requestAnimationFrame(() => {
                        void detect();
                    });
                } catch {
                    stopScan();
                    scannerMessage.value =
                        'Pemindaian gagal. Cari pasien di tabel untuk check-in.';
                }
            }
            frame = requestAnimationFrame(() => {
                void detect();
            });
        } catch {
            stopScan();
            scannerMessage.value =
                'Kamera tidak tersedia. Cari pasien di tabel untuk check-in.';
        } finally {
            startingCamera.value = false;
        }
    }

    onBeforeUnmount(() => {
        isMounted = false;
        stopScan();
    });

    return { scannerMessage, scanning, startingCamera, video, scan, stopScan };
}

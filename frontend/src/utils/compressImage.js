import imageCompression from 'browser-image-compression';

const DEFAULT_OPTIONS = {
  maxSizeMB: 0.5,
  maxWidthOrHeight: 1920,
  useWebWorker: true,
};

export function isImageFile(file) {
  if (!file) return false;
  const mime = String(file.type || '').toLowerCase();
  if (mime.startsWith('image/')) return true;
  return /\.(jpe?g|png|webp|gif|bmp|heic|heif)$/i.test(file.name || '');
}

/**
 * Kompres file gambar ke <= 500KB & dimensi maks 1920px, lalu pastikan output bertipe File.
 */
export async function compressImageFile(inputFile, customOptions = {}) {
  if (!isImageFile(inputFile)) {
    throw new Error('Hanya format gambar (JPG/PNG/WebP) yang diperbolehkan.');
  }

  const baseOpts = {
    ...DEFAULT_OPTIONS,
    ...customOptions,
  };

  let compressedBlob;
  try {
    compressedBlob = await imageCompression(inputFile, baseOpts);
  } catch {
    // WebView / beberapa browser mobile kadang memblokir Blob WebWorker; coba ulang di main thread
    try {
      compressedBlob = await imageCompression(inputFile, {
        ...baseOpts,
        useWebWorker: false,
      });
    } catch (err) {
      if (inputFile.size <= 5 * 1024 * 1024 && /^(image\/(jpeg|jpg|png|webp))$/i.test(inputFile.type || '')) {
        compressedBlob = inputFile;
      } else {
        throw err;
      }
    }
  }

  const rawMime = String(compressedBlob.type || inputFile.type || '').toLowerCase();
  const mimeType = /^image\/(jpeg|jpg|png|webp|gif)$/.test(rawMime)
    ? (rawMime === 'image/jpg' ? 'image/jpeg' : rawMime)
    : 'image/jpeg';
  const rawName = (inputFile.name || `foto-${Date.now()}.jpg`).trim();
  const safeName = /\.(jpe?g|png|webp|gif)$/i.test(rawName)
    ? rawName
    : `${rawName}.jpg`;

  if (compressedBlob instanceof File && compressedBlob.name === safeName && compressedBlob.type === mimeType) {
    return compressedBlob;
  }

  return new File([compressedBlob], safeName, {
    type: mimeType,
    lastModified: Date.now(),
  });
}

export function isLikelyMobileDevice() {
  if (typeof window === 'undefined') return false;
  const coarse = window.matchMedia?.('(pointer: coarse)')?.matches ||
    window.matchMedia?.('(any-pointer: coarse)')?.matches;
  const smallTouch = (navigator.maxTouchPoints || 0) > 0 && window.innerWidth <= 1024;
  const uaMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|Mobile|Tablet/i.test(
    navigator.userAgent || ''
  );
  return Boolean(coarse || smallTouch || uaMobile);
}

export function supportsLiveCamera() {
  return (
    typeof navigator !== 'undefined' &&
    Boolean(navigator.mediaDevices && typeof navigator.mediaDevices.getUserMedia === 'function')
  );
}

export const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
const EXTENSIONS = { 'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp' };
const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

export function imageMime(source) {
    if (typeof source === 'string') return /^data:(image\/(?:jpeg|png|webp));base64,/i.exec(source)?.[1].toLowerCase() ?? '';
    return IMAGE_TYPES.includes(source?.type) ? source.type : '';
}

export async function pickImageAttachment(input, editor, editableTypes = IMAGE_TYPES) {
    const file = input.files?.[0];
    input.value = '';
    if (!file) return null;
    return editableTypes.includes(imageMime(file)) ? await editor?.edit(file) ?? null : file;
}

export function centeredCrop(region, ratio) {
    if (!ratio) return { ...region };
    const width = Math.min(region.width, region.height * ratio);
    const height = width / ratio;
    return { x: region.x + (region.width - width) / 2, y: region.y + (region.height - height) / 2, width, height };
}

export function moveCrop(rect, bounds, dx, dy) {
    return {
        ...rect,
        x: clamp(rect.x + dx, 0, Math.max(0, bounds.width - rect.width)),
        y: clamp(rect.y + dy, 0, Math.max(0, bounds.height - rect.height)),
    };
}

export function resizeLimits(rect, bounds, corner, ratio) {
    const west = corner.includes('w');
    const north = corner.includes('n');
    const x = west ? rect.x + rect.width : rect.x;
    const y = north ? rect.y + rect.height : rect.y;
    const availableWidth = Math.max(rect.width, west ? x : bounds.width - x);
    const availableHeight = Math.max(rect.height, north ? y : bounds.height - y);
    const minimum = Math.min(24, bounds.width / 8, bounds.height / 8);
    const maxWidth = ratio ? Math.min(availableWidth, availableHeight * ratio) : availableWidth;
    const maxHeight = ratio ? maxWidth / ratio : availableHeight;
    const minWidth = Math.min(maxWidth, ratio ? Math.max(minimum, minimum * ratio) : minimum);
    return { west, north, x, y, minWidth, minHeight: ratio ? minWidth / ratio : Math.min(maxHeight, minimum), maxWidth, maxHeight };
}

export function resizeCrop(rect, bounds, corner, dx, dy, ratio) {
    const { west, north, x, y, minWidth, minHeight, maxWidth, maxHeight } = resizeLimits(rect, bounds, corner, ratio);
    const deltaWidth = west ? -dx : dx;
    const deltaHeight = north ? -dy : dy;
    const primaryDelta = ratio && Math.abs(deltaHeight * ratio) > Math.abs(deltaWidth) ? deltaHeight * ratio : deltaWidth;
    const width = clamp(rect.width + primaryDelta, minWidth, maxWidth);
    const height = ratio ? width / ratio : clamp(rect.height + deltaHeight, minHeight, maxHeight);
    return { x: west ? x - width : x, y: north ? y - height : y, width, height };
}

export function rotateCrop(rect, bounds, direction) {
    return direction > 0
        ? { x: bounds.height - rect.y - rect.height, y: rect.x, width: rect.height, height: rect.width }
        : { x: rect.y, y: bounds.width - rect.x - rect.width, width: rect.height, height: rect.width };
}

export async function renderCropFile({ image, bounds, rect, angle, mime, name, maxSize, maxBytes }) {
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    if (!context) throw new Error('Kanvas tidak tersedia.');
    let scale = Math.min(1, maxSize / Math.max(rect.width, rect.height));

    try {
        for (let attempt = 0; attempt < 5; attempt += 1) {
            canvas.width = Math.max(1, Math.round(rect.width * scale));
            canvas.height = Math.max(1, Math.round(rect.height * scale));
            context.imageSmoothingQuality = 'high';
            context.scale(canvas.width / rect.width, canvas.height / rect.height);
            context.translate(bounds.width / 2 - rect.x, bounds.height / 2 - rect.y);
            context.rotate(angle * Math.PI / 180);
            context.drawImage(image, -image.naturalWidth / 2, -image.naturalHeight / 2);

            const qualityLevels = mime === 'image/png' ? [undefined] : [0.94, 0.8];
            for (const quality of qualityLevels) {
                const blob = await new Promise((resolve) => canvas.toBlob(resolve, mime, quality));
                if (blob?.size > 0 && blob.size <= maxBytes && EXTENSIONS[blob.type]) {
                    const stem = name?.replace(/\.[^.]+$/, '') || 'gambar';
                    return new File([blob], `${stem}.${EXTENSIONS[blob.type]}`, { type: blob.type });
                }
            }
            scale *= 0.75;
        }
        throw new Error('Hasil gambar masih terlalu besar.');
    } finally {
        canvas.width = canvas.height = 1;
    }
}

export function asImageDataUrl(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = () => reject(reader.error);
        reader.readAsDataURL(file);
    });
}

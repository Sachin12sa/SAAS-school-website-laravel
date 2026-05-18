(() => {
  const defaults = { maxDimension: 2200, quality: 0.82, maxBytes: 1800 * 1024 };
  const human = bytes => bytes < 1024 * 1024 ? `${Math.round(bytes / 1024)} KB` : `${(bytes / 1024 / 1024).toFixed(1)} MB`;
  const canOptimize = file => file && /^image\/(jpeg|png|webp)$/i.test(file.type);
  async function optimize(file, options) {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, options.maxDimension / Math.max(bitmap.width, bitmap.height));
    if (scale >= 1 && file.size <= options.maxBytes) return file;
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
    canvas.getContext('2d', { alpha: false }).drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/webp', options.quality));
    if (!blob || blob.size >= file.size) return file;
    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp', lastModified: Date.now() });
  }
  async function handle(input) {
    const files = Array.from(input.files || []);
    if (!files.length) return;
    const options = { ...defaults, maxDimension: Number(input.dataset.optimizeMaxDimension || defaults.maxDimension), quality: Number(input.dataset.optimizeQuality || defaults.quality) };
    const dt = new DataTransfer();
    let changed = false;
    for (const file of files) {
      const next = canOptimize(file) ? await optimize(file, options) : file;
      changed ||= next !== file;
      dt.items.add(next);
    }
    if (changed) {
      input.files = dt.files;
      const note = input.closest('.form-row-label, .mb-3, div')?.querySelector('[data-image-opt-note]');
      if (note) note.textContent = `Optimized before upload: ${files.map(f => human(f.size)).join(', ')} → ${Array.from(dt.files).map(f => human(f.size)).join(', ')}`;
    }
  }
  document.addEventListener('change', event => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'file' || !input.matches('[data-optimize-image]')) return;
    handle(input).catch(() => {});
  });
})();

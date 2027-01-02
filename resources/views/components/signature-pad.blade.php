@props([
    'id' => 'sigPad',
    'name' => 'ttd_pemohon',
    'label' => 'Tanda Tangan Digital',
    'required' => false,
    'savedSignature' => null,
    'saveCheckboxName' => 'save_signature',
    'height' => 140,
])

<div class="sigpad-component" data-sigpad-root="{{ $id }}">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
    <label class="form-label small fw-semibold mb-0">
      {{ $label }} @if ($required)<span class="text-danger">*</span>@endif
    </label>
    <div class="d-inline-flex align-items-center gap-1">
      @if (! empty($savedSignature))
        <button type="button"
          class="btn btn-outline-primary btn-sm py-0 px-2 js-sigpad-use-saved"
          data-saved="{{ $savedSignature }}"
          style="font-size: 11px;">
          <i class="bi bi-pen me-1"></i>Gunakan TTD Tersimpan
        </button>
      @endif
      <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 js-sigpad-clear" style="font-size: 11px;">
        <i class="bi bi-eraser me-1"></i>Ulangi
      </button>
    </div>
  </div>

  <div class="sigpad-canvas-wrap position-relative border rounded-2 bg-white" style="border-style: dashed !important; border-color: #94a3b8 !important; overflow: hidden;">
    <canvas
      id="{{ $id }}Canvas"
      class="js-sigpad-canvas d-block w-100"
      style="height: {{ (int) $height }}px; touch-action: none; cursor: crosshair;"
    ></canvas>
    <div class="js-sigpad-placeholder position-absolute top-50 start-50 translate-middle text-muted small pe-none text-center" style="font-size: 11.5px; opacity: 0.7;">
      <i class="bi bi-vector-pen d-block fs-5 mb-1"></i>
      Gores tanda tangan digital di area ini (mouse / layar sentuh)
    </div>
  </div>

  <input type="hidden"
    id="{{ $id }}Input"
    name="{{ $name }}"
    class="js-sigpad-input"
    data-required="{{ $required ? '1' : '0' }}"
    value="">

  <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-1">
    <div class="form-check mb-0">
      <input class="form-check-input" type="checkbox" name="{{ $saveCheckboxName }}" value="1" id="{{ $id }}SaveCheck" checked>
      <label class="form-check-label text-muted" for="{{ $id }}SaveCheck" style="font-size: 11px;">
        Simpan TTD digital ini agar bisa dipakai lagi dengan 1 klik
      </label>
    </div>
    <span class="js-sigpad-error text-danger small d-none" style="font-size: 11px;">Tanda tangan digital wajib digores terlebih dahulu.</span>
  </div>
</div>

@once
  @push('scripts')
    <script>
      (function () {
        function setupSigPad(root) {
          if (root.dataset.sigpadInit === '1') return;
          root.dataset.sigpadInit = '1';

          const canvas = root.querySelector('.js-sigpad-canvas');
          const input = root.querySelector('.js-sigpad-input');
          const placeholder = root.querySelector('.js-sigpad-placeholder');
          const errorEl = root.querySelector('.js-sigpad-error');
          const clearBtn = root.querySelector('.js-sigpad-clear');
          const useSavedBtn = root.querySelector('.js-sigpad-use-saved');
          if (!canvas || !input) return;

          const ctx = canvas.getContext('2d');
          let drawing = false;
          let hasStroke = false;
          let lastPt = null;

          function resizeCanvas(preserveImage = true) {
            const prevData = preserveImage && hasStroke ? canvas.toDataURL('image/png') : null;
            const rect = canvas.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) return;
            const dpr = Math.max(window.devicePixelRatio || 1, 1);
            canvas.width = Math.round(rect.width * dpr);
            canvas.height = Math.round(rect.height * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = '#000000';
            ctx.lineWidth = 3.4;

            if (prevData) {
              const img = new Image();
              img.onload = () => ctx.drawImage(img, 0, 0, rect.width, rect.height);
              img.src = prevData;
            }
          }

          function getPoint(e) {
            const rect = canvas.getBoundingClientRect();
            return { x: e.clientX - rect.left, y: e.clientY - rect.top };
          }

          function exportCompactBase64() {
            const w = canvas.width;
            const h = canvas.height;
            if (!w || !h) return '';

            // Auto-crop area transparan di sekitar goresan agar TTD/paraf tampil besar & rapat
            const imgData = ctx.getImageData(0, 0, w, h).data;
            let minX = w, minY = h, maxX = 0, maxY = 0, found = false;
            for (let y = 0; y < h; y++) {
              const rowOff = y * w * 4;
              for (let x = 0; x < w; x++) {
                if (imgData[rowOff + x * 4 + 3] > 10) {
                  if (x < minX) minX = x;
                  if (x > maxX) maxX = x;
                  if (y < minY) minY = y;
                  if (y > maxY) maxY = y;
                  found = true;
                }
              }
            }

            if (!found) return '';

            const pad = 10;
            const sx = Math.max(0, minX - pad);
            const sy = Math.max(0, minY - pad);
            const sw = Math.min(w - sx, (maxX - minX) + pad * 2);
            const sh = Math.min(h - sy, (maxY - minY) + pad * 2);

            const maxW = 420;
            const scale = Math.min(1, maxW / Math.max(sw, 1));
            const targetW = Math.max(20, Math.round(sw * scale));
            const targetH = Math.max(20, Math.round(sh * scale));

            const off = document.createElement('canvas');
            off.width = targetW;
            off.height = targetH;
            const octx = off.getContext('2d');
            octx.drawImage(canvas, sx, sy, sw, sh, 0, 0, targetW, targetH);
            return off.toDataURL('image/png').replace(/^data:image\/png;base64,/, '');
          }

          function markSigned() {
            hasStroke = true;
            if (placeholder) placeholder.classList.add('d-none');
            if (errorEl) errorEl.classList.add('d-none');
            input.value = exportCompactBase64();
          }

          function clearPad() {
            const rect = canvas.getBoundingClientRect();
            ctx.clearRect(0, 0, rect.width || canvas.width, rect.height || canvas.height);
            hasStroke = false;
            input.value = '';
            if (placeholder) placeholder.classList.remove('d-none');
          }

          canvas.addEventListener('pointerdown', (e) => {
            if (canvas.width === 0) resizeCanvas(false);
            drawing = true;
            canvas.setPointerCapture(e.pointerId);
            lastPt = getPoint(e);
            ctx.beginPath();
            ctx.moveTo(lastPt.x, lastPt.y);
            ctx.lineTo(lastPt.x + 0.1, lastPt.y + 0.1);
            ctx.stroke();
            markSigned();
          });

          canvas.addEventListener('pointermove', (e) => {
            if (!drawing) return;
            const pt = getPoint(e);
            ctx.beginPath();
            ctx.moveTo(lastPt.x, lastPt.y);
            ctx.lineTo(pt.x, pt.y);
            ctx.stroke();
            lastPt = pt;
          });

          const endDraw = () => {
            if (!drawing) return;
            drawing = false;
            lastPt = null;
            if (hasStroke) {
              input.value = exportCompactBase64();
            }
          };
          canvas.addEventListener('pointerup', endDraw);
          canvas.addEventListener('pointercancel', endDraw);

          clearBtn?.addEventListener('click', clearPad);

          useSavedBtn?.addEventListener('click', () => {
            const saved = useSavedBtn.getAttribute('data-saved');
            if (!saved) return;
            if (canvas.width === 0) resizeCanvas(false);
            clearPad();
            const rect = canvas.getBoundingClientRect();
            const img = new Image();
            img.onload = () => {
              const scale = Math.min((rect.width - 16) / img.width, (rect.height - 16) / img.height, 1);
              const w = img.width * scale;
              const h = img.height * scale;
              ctx.drawImage(img, (rect.width - w) / 2, (rect.height - h) / 2, w, h);
              hasStroke = true;
              if (placeholder) placeholder.classList.add('d-none');
              if (errorEl) errorEl.classList.add('d-none');
              input.value = saved.replace(/^data:image\/png;base64,/, '');
            };
            img.src = saved.startsWith('data:image/') ? saved : ('data:image/png;base64,' + saved);
          });

          // Resize saat modal tempat canvas berada terbuka
          const parentModal = root.closest('.modal');
          if (parentModal) {
            parentModal.addEventListener('shown.bs.modal', () => resizeCanvas(true));
          } else {
            resizeCanvas(false);
          }

          root._sigpadResize = () => resizeCanvas(true);
          root._sigpadClear = clearPad;
          root._sigpadValidate = () => {
            if (input.getAttribute('data-required') === '1' && !input.value) {
              if (errorEl) errorEl.classList.remove('d-none');
              return false;
            }
            return true;
          };
        }

        window.initSignaturePads = function (scope) {
          (scope || document).querySelectorAll('[data-sigpad-root]').forEach(setupSigPad);
        };

        document.addEventListener('DOMContentLoaded', () => window.initSignaturePads(document));
      })();
    </script>
  @endpush
@endonce

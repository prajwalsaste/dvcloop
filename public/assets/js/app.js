/* Lightweight app shell JS for sidebar toggle, copy buttons, instant image preview/compression/upload, live preview */
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

const sidebar = document.getElementById('panel-sidebar');
const backdrop = document.getElementById('panel-backdrop');
const menuBtn = document.getElementById('panel-menu-btn');

function closeSidebar() {
  sidebar?.classList.remove('is-open');
  backdrop?.classList.remove('is-open');
}
menuBtn?.addEventListener('click', () => {
  sidebar?.classList.toggle('is-open');
  backdrop?.classList.toggle('is-open');
});
backdrop?.addEventListener('click', closeSidebar);

// Status banner helper inside Card Editor
const statusBanner = document.getElementById('upload-status-banner');
function showStatus(msg, isError = false) {
  if (!statusBanner) return;
  statusBanner.textContent = msg;
  statusBanner.className = 'alert ' + (isError ? 'alert-err' : 'alert-ok');
  statusBanner.style.display = 'block';
}

// Copy-to-clipboard buttons
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-copy]');
  if (!btn) return;
  const val = btn.getAttribute('data-copy') || '';
  const orig = btn.innerHTML;
  try {
    await navigator.clipboard.writeText(val);
    btn.textContent = 'Copied!';
    setTimeout(() => { btn.innerHTML = orig; }, 1600);
  } catch (_) {
    prompt('Copy URL:', val);
  }
});

// Auto-compress oversized images via HTML5 canvas before upload (handles strict PHP 2M shared hosts!)
async function prepareImageFile(file, maxBytes) {
  if (!file || !file.type.startsWith('image/')) return file;
  if (file.type === 'image/svg+xml') {
    throw new Error('SVG files are not allowed. Please upload JPG, PNG, or WebP.');
  }
  const threshold = Math.min(maxBytes || 1800000, 1800000);
  if (file.size <= threshold) return file;

  return new Promise((resolve) => {
    const img = new Image();
    const objUrl = URL.createObjectURL(file);
    img.onload = () => {
      URL.revokeObjectURL(objUrl);
      const maxDim = 1400;
      let w = img.naturalWidth;
      let h = img.naturalHeight;
      if (w > maxDim || h > maxDim) {
        const ratio = Math.min(maxDim / w, maxDim / h);
        w = Math.max(1, Math.round(w * ratio));
        h = Math.max(1, Math.round(h * ratio));
      }
      const canvas = document.createElement('canvas');
      canvas.width = w;
      canvas.height = h;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(img, 0, 0, w, h);
      canvas.toBlob((blob) => {
        if (blob && blob.size < file.size) {
          resolve(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp' }));
        } else {
          canvas.toBlob((jpegBlob) => {
            resolve(jpegBlob ? new File([jpegBlob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }) : file);
          }, 'image/jpeg', 0.82);
        }
      }, 'image/webp', 0.84);
    };
    img.onerror = () => {
      URL.revokeObjectURL(objUrl);
      resolve(file);
    };
    img.src = objUrl;
  });
}

// Simple immediate preview for onboarding page file inputs
document.querySelectorAll('[data-preview-img]').forEach((input) => {
  input.addEventListener('change', async () => {
    const file = input.files?.[0];
    if (!file) return;
    const prev = document.getElementById(input.dataset.previewImg);
    if (prev) {
      prev.src = URL.createObjectURL(file);
      prev.style.display = 'block';
    }
    if (input.dataset.autoCompress === '1') {
      const form = input.closest('form');
      const maxBytes = parseInt(form?.dataset.maxUploadBytes || '1900000', 10);
      try {
        const optimized = await prepareImageFile(file, maxBytes);
        if (optimized !== file && typeof DataTransfer !== 'undefined') {
          const dt = new DataTransfer();
          dt.items.add(optimized);
          input.files = dt.files;
        }
      } catch (err) {
        alert(err.message);
        input.value = '';
      }
    }
  });
});

// Mobile Edit / Preview switch in Unified Card Editor
const editorRoot = document.getElementById('editor-root');
document.querySelectorAll('[data-editor-mode]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const mode = btn.getAttribute('data-editor-mode');
    if (editorRoot && mode) editorRoot.setAttribute('data-mode', mode);
    document.querySelectorAll('[data-editor-mode]').forEach((b) => {
      b.classList.toggle('btn-primary', b === btn);
      b.classList.toggle('btn-secondary', b !== btn);
    });
  });
});

const previewFrame = document.getElementById('card-preview-frame');
function refreshPreview(templateKey = null) {
  if (!previewFrame) return;
  const base = previewFrame.dataset.baseSrc || previewFrame.src;
  const url = new URL(base, window.location.origin);
  if (templateKey) url.searchParams.set('template', templateKey);
  url.searchParams.set('_t', Date.now().toString());
  previewFrame.src = url.toString();
}
document.getElementById('refresh-preview-btn')?.addEventListener('click', () => refreshPreview());

// Instant template radio highlight + live iframe switch
document.querySelectorAll('input[name="template_id"][data-tpl-key]').forEach((radio) => {
  radio.addEventListener('change', () => {
    document.querySelectorAll('.tpl-radio-card').forEach((card) => card.classList.remove('is-selected'));
    radio.closest('.tpl-radio-card')?.classList.add('is-selected');
    refreshPreview(radio.dataset.tplKey);
  });
});

// Instant AJAX upload handler for Profile, Cover, Logo, About, Service/Product images
async function handleInstantUpload(input) {
  const file = input.files?.[0];
  if (!file || !editorRoot) return;
  const uploadUrl = editorRoot.dataset.uploadUrl;
  const maxBytes = parseInt(editorRoot.dataset.maxUploadBytes || '1900000', 10);
  const collection = input.dataset.instantUpload;

  // 1. Immediate local preview
  const prevEl = input.dataset.previewTarget ? document.getElementById(input.dataset.previewTarget) : null;
  const emptyEl = input.dataset.emptyTarget ? document.getElementById(input.dataset.emptyTarget) : null;
  if (prevEl) {
    prevEl.src = URL.createObjectURL(file);
    prevEl.style.display = 'block';
  }
  if (emptyEl) emptyEl.style.display = 'none';

  showStatus(`Uploading & optimizing ${collection} image...`, false);

  try {
    const readyFile = await prepareImageFile(file, maxBytes);
    const fd = new FormData();
    fd.append('collection', collection);
    fd.append('image', readyFile);
    if (input.dataset.serviceId) fd.append('service_id', input.dataset.serviceId);

    const res = await fetch(uploadUrl, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      body: fd,
    });
    const data = await res.json().catch(() => ({ ok: false, message: 'Upload failed. Check file type and size.' }));

    if (!res.ok || !data.ok) {
      showStatus(data.message || data.errors?.image?.[0] || 'Image upload failed.', true);
      return;
    }

    if (prevEl && data.path) prevEl.src = data.path + '?v=' + Date.now();
    const removeBtn = document.getElementById(`slot-remove-${collection}`);
    if (removeBtn) removeBtn.style.display = 'inline-flex';

    // Store path inside service row hidden input if applicable
    if (input.dataset.targetInputClass) {
      const row = input.closest('.service-row');
      const hidden = row?.querySelector('.' + input.dataset.targetInputClass);
      if (hidden && data.path) hidden.value = data.path;
    }

    showStatus(data.message || 'Image uploaded and optimized!', false);
    refreshPreview();
  } catch (err) {
    showStatus(err.message || 'Network error while uploading image.', true);
  } finally {
    input.value = '';
  }
}

document.addEventListener('change', (e) => {
  const input = e.target.closest('[data-instant-upload]');
  if (input) handleInstantUpload(input);
});

// Remove media slot (Profile / Cover / Logo / About)
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-remove-slot]');
  if (!btn || !editorRoot) return;
  const col = btn.dataset.removeSlot;
  if (!confirm(`Remove the ${col} image?`)) return;

  try {
    const res = await fetch(editorRoot.dataset.removeSlotUrl, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json',
      },
      body: JSON.stringify({ collection: col }),
    });
    const data = await res.json().catch(() => ({ ok: false }));
    if (!res.ok || !data.ok) {
      showStatus(data.message || 'Could not remove image.', true);
      return;
    }
    const prevEl = document.getElementById(btn.dataset.previewTarget);
    const emptyEl = document.getElementById(btn.dataset.emptyTarget);
    if (prevEl) { prevEl.src = ''; prevEl.style.display = 'none'; }
    if (emptyEl) emptyEl.style.display = 'inline';
    btn.style.display = 'none';
    showStatus(data.message || 'Image removed.', false);
    refreshPreview();
  } catch (_) {
    showStatus('Network error removing image.', true);
  }
});

// Gallery upload & delete
const galleryInput = document.getElementById('gallery-file-input');
galleryInput?.addEventListener('change', async () => {
  const file = galleryInput.files?.[0];
  if (!file || !editorRoot) return;
  const caption = document.getElementById('gallery-caption-input')?.value || '';
  const maxBytes = parseInt(editorRoot.dataset.maxUploadBytes || '1900000', 10);
  showStatus('Uploading gallery photo...', false);

  try {
    const readyFile = await prepareImageFile(file, maxBytes);
    const fd = new FormData();
    fd.append('collection', 'gallery');
    fd.append('image', readyFile);
    fd.append('alt_text', caption);

    const res = await fetch(editorRoot.dataset.uploadUrl, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      body: fd,
    });
    const data = await res.json().catch(() => ({ ok: false }));
    if (!res.ok || !data.ok) {
      showStatus(data.message || 'Gallery upload failed.', true);
      return;
    }

    const grid = document.getElementById('gallery-grid');
    if (grid) {
      const tile = document.createElement('div');
      tile.className = 'gallery-tile';
      const delBtn = data.delete_url
        ? `<button type="button" class="btn btn-danger btn-sm btn-block" data-delete-gallery="${data.delete_url}">Remove</button>`
        : `<span class="muted" style="font-size:11px;">Saved</span>`;
      tile.innerHTML = `<img src="${data.thumb_path || data.path}" alt="" style="width:100%;aspect-ratio:4/3;object-fit:cover;"><div style="padding:6px;">${delBtn}</div>`;
      grid.appendChild(tile);
    }
    const capEl = document.getElementById('gallery-caption-input');
    if (capEl) capEl.value = '';
    showStatus(data.message || 'Gallery photo added!', false);
    refreshPreview();
  } catch (err) {
    showStatus(err.message || 'Gallery upload error.', true);
  } finally {
    galleryInput.value = '';
  }
});

document.addEventListener('click', async (e) => {
  const btn = e.target.closest('[data-delete-gallery]');
  if (!btn) return;
  if (!confirm('Remove this gallery photo?')) return;
  try {
    const res = await fetch(btn.dataset.deleteGallery, {
      method: 'DELETE',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    });
    if (res.ok) {
      btn.closest('.gallery-tile')?.remove();
      showStatus('Gallery photo removed.', false);
      refreshPreview();
    } else {
      showStatus('Could not remove gallery photo.', true);
    }
  } catch (_) {
    showStatus('Network error removing photo.', true);
  }
});

// Live focal/crop position preview binding
document.querySelectorAll('[data-mirror-pos]').forEach((select) => {
  select.addEventListener('change', () => {
    const target = document.getElementById(select.dataset.mirrorPos);
    if (target) target.style.objectPosition = select.value;
    const doc = previewFrame?.contentDocument;
    if (doc && select.dataset.livePos) {
      doc.querySelectorAll(select.dataset.livePos).forEach((img) => {
        img.style.objectPosition = select.value;
      });
    }
  });
});

// Dynamic live color & text updates inside preview iframe
if (previewFrame) {
  const bindLiveColors = () => {
    const doc = previewFrame.contentDocument;
    if (!doc) return;
    const isPrestige = doc.body.classList.contains('tpl-prestige');
    const isElite = doc.body.classList.contains('tpl-elite');
    const prefix = isPrestige ? 'p' : (isElite ? 'e' : 'n');

    document.querySelectorAll('[data-live-var]').forEach((input) => {
      input.oninput = () => {
        const key = input.getAttribute('data-live-var');
        const val = input.value;
        if (val && /^#[0-9A-Fa-f]{6}$/.test(val)) {
          doc.documentElement.style.setProperty(`--${prefix}-${key}`, val);
        }
      };
    });

    document.querySelectorAll('[data-live-text]').forEach((input) => {
      const selector = input.getAttribute('data-live-text');
      input.oninput = () => {
        const el = doc.querySelector(selector);
        if (el) el.textContent = input.value;
      };
    });
  };
  previewFrame.addEventListener('load', bindLiveColors);
}

// Dedicated Service / Product drag-and-drop WebP uploader (works for BOTH existing & newly added items!)
async function uploadServiceImageFile(file, dropzone, serviceId = null) {
  if (!file || !editorRoot || !dropzone) return;
  const row = dropzone.closest('.service-row');
  const prevImg = dropzone.querySelector('img');
  const emptyEl = dropzone.querySelector('.srv-drop-empty');
  const statusEl = dropzone.querySelector('.srv-upload-status');
  const hiddenInput = row?.querySelector('.service-img-path');
  const labelSpan = dropzone.querySelector('.srv-upload-label');
  const removeBtn = dropzone.querySelector('[data-srv-remove-img]');
  const maxBytes = parseInt(editorRoot.dataset.maxUploadBytes || '1900000', 10);

  if (file.type === 'image/svg+xml') {
    if (statusEl) { statusEl.className = 'srv-upload-status is-err'; statusEl.textContent = 'SVG not allowed. Upload JPG, PNG, or WebP.'; }
    return;
  }

  // Immediate local preview
  if (prevImg) { prevImg.src = URL.createObjectURL(file); prevImg.style.display = 'block'; }
  if (emptyEl) emptyEl.style.display = 'none';
  if (statusEl) { statusEl.className = 'srv-upload-status'; statusEl.textContent = 'Compressing & uploading image to WebP...'; }

  try {
    const readyFile = await prepareImageFile(file, maxBytes);
    const fd = new FormData();
    fd.append('collection', 'service');
    fd.append('image', readyFile);
    if (serviceId) fd.append('service_id', serviceId);

    const res = await fetch(editorRoot.dataset.uploadUrl, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      body: fd,
    });
    const data = await res.json().catch(() => ({ ok: false, message: 'Upload failed. Check image format and size.' }));
    if (!res.ok || !data.ok) {
      if (statusEl) { statusEl.className = 'srv-upload-status is-err'; statusEl.textContent = data.message || data.errors?.image?.[0] || 'Upload failed.'; }
      return;
    }

    if (hiddenInput && data.path) hiddenInput.value = data.path;
    if (prevImg && data.path) prevImg.src = data.path + '?v=' + Date.now();
    if (labelSpan) labelSpan.textContent = 'Change Image';
    if (removeBtn) removeBtn.style.display = 'inline-flex';
    if (statusEl) { statusEl.className = 'srv-upload-status'; statusEl.textContent = `Uploaded & optimized (${data.size_kb} KB WebP)`; }
    showStatus(`Service image uploaded (${data.size_kb} KB WebP). Click Save Changes or Publish Card to finalize.`, false);
    refreshPreview();
  } catch (err) {
    if (statusEl) { statusEl.className = 'srv-upload-status is-err'; statusEl.textContent = err.message || 'Network error uploading image.'; }
  }
}

document.addEventListener('change', (e) => {
  const srvInput = e.target.closest('[data-service-upload]');
  if (srvInput) {
    const file = srvInput.files?.[0];
    const dz = srvInput.closest('[data-srv-dropzone]');
    if (file && dz) uploadServiceImageFile(file, dz, srvInput.dataset.serviceId || null);
    srvInput.value = '';
    return;
  }
  const fitSelect = e.target.closest('[data-srv-fit]');
  if (fitSelect) {
    const img = document.getElementById(fitSelect.dataset.srvFit);
    const wrap = img?.closest('.srv-drop-preview');
    if (img) img.style.objectFit = fitSelect.value;
    wrap?.classList.toggle('is-contain', fitSelect.value === 'contain');
    return;
  }
  const posSelect = e.target.closest('[data-srv-pos]');
  if (posSelect) {
    const img = document.getElementById(posSelect.dataset.srvPos);
    if (img) img.style.objectPosition = posSelect.value;
  }
});

// Remove image from service/product row
document.addEventListener('click', async (e) => {
  const rmBtn = e.target.closest('[data-srv-remove-img]');
  if (!rmBtn || !editorRoot) return;
  const dz = rmBtn.closest('[data-srv-dropzone]');
  const row = rmBtn.closest('.service-row');
  const serviceId = rmBtn.dataset.serviceId;
  if (serviceId) {
    await fetch(editorRoot.dataset.removeSlotUrl, {
      method: 'DELETE',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
      body: JSON.stringify({ collection: 'service', service_id: parseInt(serviceId, 10) }),
    }).catch(() => {});
  }
  const prevImg = dz?.querySelector('img');
  const emptyEl = dz?.querySelector('.srv-drop-empty');
  const hiddenInput = row?.querySelector('.service-img-path');
  const labelSpan = dz?.querySelector('.srv-upload-label');
  const statusEl = dz?.querySelector('.srv-upload-status');
  if (hiddenInput) hiddenInput.value = '';
  if (prevImg) { prevImg.src = ''; prevImg.style.display = 'none'; }
  if (emptyEl) emptyEl.style.display = 'flex';
  if (labelSpan) labelSpan.textContent = 'Upload Image';
  if (statusEl) { statusEl.className = 'srv-upload-status'; statusEl.textContent = 'Image removed.'; }
  rmBtn.style.display = 'none';
  refreshPreview();
});

// Drag & Drop events for every Service / Product dropzone
['dragenter', 'dragover'].forEach((evt) => {
  document.addEventListener(evt, (e) => {
    const dz = e.target.closest('[data-srv-dropzone]');
    if (!dz) return;
    e.preventDefault();
    dz.classList.add('is-dragover');
  });
});
['dragleave', 'drop'].forEach((evt) => {
  document.addEventListener(evt, (e) => {
    const dz = e.target.closest('[data-srv-dropzone]');
    if (!dz) return;
    e.preventDefault();
    dz.classList.remove('is-dragover');
    if (evt === 'drop') {
      const file = e.dataTransfer?.files?.[0];
      const serviceId = dz.querySelector('[data-service-upload]')?.dataset.serviceId || null;
      if (file) uploadServiceImageFile(file, dz, serviceId);
    }
  });
});

// Add dynamic rows in Card Editor (Services & Products / Socials)
document.getElementById('add-service-row')?.addEventListener('click', () => {
  const list = document.getElementById('services-list');
  if (!list) return;
  const idx = Date.now();
  const row = document.createElement('div');
  row.className = 'card card-pad service-row';
  row.style.background = '#FAFBFD';
  row.innerHTML = `
    <input type="hidden" name="services[${idx}][image_path]" value="" class="service-img-path">
    <div class="srv-dropzone" data-srv-dropzone>
      <div class="srv-drop-preview" id="srv-prev-wrap-${idx}">
        <img id="srv-prev-${idx}" src="" alt="Service preview" style="object-fit:contain;object-position:center center;display:none;">
        <div class="srv-drop-empty" id="srv-empty-${idx}">
          <strong>Drag &amp; drop image here</strong>
          <span>JPG, PNG, or WebP · Auto-compressed to WebP</span>
        </div>
      </div>
      <div class="srv-drop-actions">
        <div class="row" style="gap:6px;">
          <label class="btn btn-primary btn-sm" style="cursor:pointer;">
            <span class="srv-upload-label">Upload Image</span>
            <input type="file" accept="image/jpeg,image/png,image/webp" hidden data-service-upload data-preview-img="srv-prev-${idx}" data-empty-el="srv-empty-${idx}">
          </label>
          <button type="button" class="btn btn-danger btn-sm" data-srv-remove-img style="display:none;">Remove Image</button>
        </div>
        <div class="srv-fit-row">
          <select name="services[${idx}][image_fit]" data-srv-fit="srv-prev-${idx}" aria-label="Image fit mode">
            <option value="contain" selected>Show Full Image (Screenshots / Products)</option>
            <option value="cover">Fill Frame (Photos)</option>
          </select>
          <select name="services[${idx}][image_position]" data-srv-pos="srv-prev-${idx}" aria-label="Image focus position">
            <option value="center center">Focus: Center</option>
            <option value="center top">Focus: Top</option>
            <option value="center bottom">Focus: Bottom</option>
            <option value="left center">Focus: Left</option>
            <option value="right center">Focus: Right</option>
          </select>
        </div>
        <div class="srv-upload-status" role="status"></div>
      </div>
    </div>
    <div class="form-grid mt-2">
      <div class="field"><label>Type</label><select name="services[${idx}][item_type]"><option value="service">Service</option><option value="product" selected>Product</option></select></div>
      <div class="field"><label>Title *</label><input type="text" name="services[${idx}][title]" required maxlength="100" placeholder="e.g. Hotel Billing System"></div>
      <div class="field"><label>Price <span class="muted">(optional)</span></label><input type="text" name="services[${idx}][price]" maxlength="60" placeholder="e.g. ₹14,999"></div>
      <div class="field"><label>Website / Details URL <span class="muted">(optional)</span></label><input type="url" name="services[${idx}][url]" placeholder="https://..."></div>
      <div class="field col-span-2"><label>Description</label><textarea name="services[${idx}][description]" rows="2" maxlength="500" placeholder="Explain what this service or product includes..."></textarea></div>
      <div class="field"><label>Display Order</label><input type="number" name="services[${idx}][sort_order]" value="1" min="0" max="999"></div>
      <div class="field row-between" style="align-items:flex-end;">
        <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
          <input type="hidden" name="services[${idx}][is_active]" value="0">
          <input type="checkbox" name="services[${idx}][is_active]" value="1" checked> Visible on card
        </label>
        <button type="button" class="btn btn-danger btn-sm remove-row">Delete Item</button>
      </div>
    </div>
  `;
  list.appendChild(row);
});

document.getElementById('add-social-row')?.addEventListener('click', () => {
  const list = document.getElementById('socials-list');
  if (!list) return;
  const idx = Date.now();
  const row = document.createElement('div');
  row.className = 'card card-pad social-row';
  row.style.background = 'var(--surface-muted)';
  row.innerHTML = `
    <div class="form-grid-3">
      <div class="field">
        <label>Platform</label>
        <select name="socials[${idx}][platform]">
          <option value="instagram">Instagram</option>
          <option value="facebook">Facebook</option>
          <option value="linkedin">LinkedIn</option>
          <option value="youtube">YouTube</option>
          <option value="x">X (Twitter)</option>
          <option value="github">GitHub</option>
          <option value="telegram">Telegram</option>
          <option value="website">Website</option>
          <option value="whatsapp">WhatsApp</option>
          <option value="google_maps">Google Maps</option>
          <option value="google_review">Google Review</option>
          <option value="custom">Custom Link</option>
        </select>
      </div>
      <div class="field"><label>Label</label><input type="text" name="socials[${idx}][label]" required maxlength="60" value="GitHub"></div>
      <div class="field"><label>URL</label><input type="url" name="socials[${idx}][url]" required placeholder="https://..."></div>
      <div class="field"><label>Order</label><input type="number" name="socials[${idx}][sort_order]" value="1" min="0" max="999"></div>
      <div class="field" style="display:flex;align-items:flex-end;">
        <label style="display:flex;align-items:center;gap:6px;margin:0;cursor:pointer;">
          <input type="hidden" name="socials[${idx}][is_active]" value="0">
          <input type="checkbox" name="socials[${idx}][is_active]" value="1" checked> Active
        </label>
      </div>
    </div>
    <button type="button" class="btn btn-danger btn-sm mt-2 remove-row">Remove</button>
  `;
  list.appendChild(row);
});

document.addEventListener('click', (e) => {
  const rm = e.target.closest('.remove-row');
  if (rm) rm.closest('.service-row, .social-row')?.remove();
});

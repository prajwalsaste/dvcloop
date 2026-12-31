/* Lightweight vanilla ES module for TapLoop public card interactions (<6 KB raw) */
const root = document.querySelector('[data-card-slug]');
const slug = root?.dataset.cardSlug || '';
const cardUrl = root?.dataset.cardUrl || window.location.href;
const cardTitle = root?.dataset.cardTitle || document.title;
const isPreview = root?.dataset.isPreview === '1';
const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

const toastEl = document.getElementById('tl-toast');
let toastTimer;
function showToast(message) {
  if (!toastEl) return;
  toastEl.textContent = message;
  toastEl.classList.add('is-visible');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toastEl.classList.remove('is-visible'), 2500);
}

function trackEvent(eventName) {
  if (isPreview || !slug || !eventName) return;
  try {
    fetch(`/c/${encodeURIComponent(slug)}/event`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json',
      },
      body: JSON.stringify({ event: eventName }),
      keepalive: true,
    }).catch(() => {});
  } catch (_) {}
}

function closeAllOverlays() {
  document.querySelectorAll('.tl-overlay.is-open').forEach((ov) => {
    ov.classList.remove('is-open');
    ov.setAttribute('aria-hidden', 'true');
  });
}

function openOverlay(id) {
  const el = document.getElementById(id);
  if (!el) return;
  closeAllOverlays();
  el.classList.add('is-open');
  el.setAttribute('aria-hidden', 'false');
  const focusTarget = el.querySelector('input:not([type="hidden"]):not([tabindex="-1"]), [data-close-overlay]');
  focusTarget?.focus();
}

function closeOverlay(el) {
  if (!el) return;
  el.classList.remove('is-open');
  el.setAttribute('aria-hidden', 'true');
}

// Compatible copy-to-clipboard (works on HTTPS Clipboard API AND plain HTTP LAN/mobile fallback)
async function copyTextSafely(text) {
  if (navigator.clipboard && window.isSecureContext) {
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch (_) {}
  }
  try {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.top = '-9999px';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    ta.setSelectionRange(0, text.length);
    const ok = document.execCommand('copy');
    document.body.removeChild(ta);
    return ok;
  } catch (_) {
    return false;
  }
}

// Open modal buttons (always closes menu or any other overlay first)
document.querySelectorAll('[data-open-overlay]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const target = btn.getAttribute('data-open-overlay');
    if (btn.dataset.track) trackEvent(btn.dataset.track);
    if (target) openOverlay(target);
  });
});

// Close buttons
document.querySelectorAll('[data-close-overlay]').forEach((btn) => {
  btn.addEventListener('click', () => closeOverlay(btn.closest('.tl-overlay')));
});

// Links inside menu close the drawer cleanly
document.querySelectorAll('[data-close-only]').forEach((link) => {
  link.addEventListener('click', () => closeAllOverlays());
});

// Scroll to page section (after closing menu), or fall back to modal overlay
document.querySelectorAll('[data-scroll-or-open]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const selector = btn.getAttribute('data-scroll-or-open');
    const fallback = btn.getAttribute('data-fallback-overlay');
    closeAllOverlays();
    const section = selector ? document.querySelector(selector) : null;
    if (section) {
      section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else if (fallback) {
      openOverlay(fallback);
    }
  });
});

// Service / Product Details Dialog (clicking any horizontal scroll card!)
const sdType = document.getElementById('tl-sd-type');
const sdImgBtn = document.getElementById('tl-sd-img-btn');
const sdImg = document.getElementById('tl-sd-img');
const sdTitle = document.getElementById('tl-sd-title');
const sdPrice = document.getElementById('tl-sd-price');
const sdDesc = document.getElementById('tl-sd-desc');
const sdUrl = document.getElementById('tl-sd-url');
const sdEnquire = document.getElementById('tl-sd-enquire');
let activeSrvId = '';
let activeSrvTitle = '';

document.querySelectorAll('[data-open-service-detail]').forEach((btn) => {
  btn.addEventListener('click', () => {
    activeSrvId = btn.dataset.srvId || '';
    activeSrvTitle = btn.dataset.srvTitle || '';
    const imgSrc = btn.dataset.srvImg || '';
    const price = btn.dataset.srvPrice || '';
    const desc = btn.dataset.srvDesc || '';
    const url = btn.dataset.srvUrl || '';
    const type = btn.dataset.srvType || 'Service';

    if (sdType) sdType.textContent = type;
    if (sdTitle) sdTitle.textContent = activeSrvTitle;
    if (sdPrice) {
      sdPrice.textContent = price;
      sdPrice.style.display = price ? 'inline' : 'none';
    }
    if (sdDesc) {
      sdDesc.textContent = desc;
      sdDesc.style.display = desc ? 'block' : 'none';
    }
    if (sdImgBtn && sdImg) {
      if (imgSrc) {
        sdImg.src = imgSrc;
        sdImg.alt = activeSrvTitle;
        sdImgBtn.style.display = 'block';
        sdImgBtn.setAttribute('data-lightbox-src', imgSrc);
        sdImgBtn.setAttribute('data-lightbox-alt', activeSrvTitle);
      } else {
        sdImg.src = '';
        sdImgBtn.style.display = 'none';
      }
    }
    if (sdUrl) {
      if (url) {
        sdUrl.href = url;
        sdUrl.style.display = 'inline-flex';
      } else {
        sdUrl.style.display = 'none';
      }
    }
    openOverlay('tl-service-detail-sheet');
  });
});

sdImgBtn?.addEventListener('click', () => {
  const src = sdImgBtn.getAttribute('data-lightbox-src') || '';
  const alt = sdImgBtn.getAttribute('data-lightbox-alt') || 'Image Preview';
  if (!src) return;
  if (lbImg) { lbImg.src = src; lbImg.alt = alt; }
  if (lbCap) lbCap.textContent = alt;
  if (lbCounter) lbCounter.textContent = alt;
  openOverlay('tl-lightbox');
});

sdEnquire?.addEventListener('click', () => {
  openOverlay('tl-enquiry-sheet');
  const select = document.getElementById('enq-service');
  const titleInput = document.getElementById('enq-service-title');
  if (select && activeSrvId) {
    select.value = activeSrvId;
  } else if (select && activeSrvTitle) {
    const opt = Array.from(select.options).find((o) => o.dataset.title === activeSrvTitle);
    if (opt) select.value = opt.value;
  }
  if (titleInput) titleInput.value = activeSrvTitle;
  const msgInput = document.getElementById('enq-msg');
  if (msgInput && activeSrvTitle && !msgInput.value.trim()) {
    msgInput.placeholder = `Hi, I'm interested in ${activeSrvTitle}...`;
  }
});

// Clicking service "Send Enquiry" preselects that service inside Enquiry modal
document.querySelectorAll('[data-enquire-service]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const serviceId = btn.getAttribute('data-enquire-service') || '';
    const serviceTitle = btn.getAttribute('data-enquire-title') || '';
    openOverlay('tl-enquiry-sheet');
    const select = document.getElementById('enq-service');
    const titleInput = document.getElementById('enq-service-title');
    if (select && serviceId) {
      select.value = serviceId;
    } else if (select && serviceTitle) {
      const opt = Array.from(select.options).find((o) => o.dataset.title === serviceTitle);
      if (opt) select.value = opt.value;
    }
    if (titleInput) titleInput.value = serviceTitle;
    const msgInput = document.getElementById('enq-msg');
    if (msgInput && serviceTitle && !msgInput.value.trim()) {
      msgInput.placeholder = `Hi, I'm interested in ${serviceTitle}...`;
    }
  });
});

// Keep hidden service_title synced when dropdown changes manually
document.getElementById('enq-service')?.addEventListener('change', (e) => {
  const opt = e.target.selectedOptions?.[0];
  const titleInput = document.getElementById('enq-service-title');
  if (titleInput) titleInput.value = opt?.dataset.title || '';
});

// Update submit button text when WhatsApp / Email radio toggles
document.querySelectorAll('input[name="channel"]').forEach((radio) => {
  radio.addEventListener('change', () => {
    const btn = document.getElementById('tl-enq-submit');
    if (btn) btn.textContent = radio.value === 'email' ? 'Continue to Email' : 'Continue to WhatsApp';
  });
});

// Backdrop click & Escape key close overlays
document.querySelectorAll('.tl-overlay').forEach((overlay) => {
  overlay.addEventListener('click', (e) => {
    if (e.target === overlay) closeOverlay(overlay);
  });
});

// Share button using native Web Share API with verified copy fallback
document.querySelectorAll('[data-share-card]').forEach((btn) => {
  btn.addEventListener('click', async () => {
    trackEvent('share');
    if (navigator.share) {
      try {
        await navigator.share({ title: cardTitle, url: cardUrl });
        return;
      } catch (err) {
        if (err && err.name === 'AbortError') return;
      }
    }
    const ok = await copyTextSafely(cardUrl);
    showToast(ok ? 'Card link copied to clipboard' : 'Could not copy automatically — please copy from address bar');
  });
});

// Copy Card Link buttons (only reports success when copying actually succeeded)
document.querySelectorAll('[data-copy-text]').forEach((btn) => {
  btn.addEventListener('click', async () => {
    const text = btn.getAttribute('data-copy-text') || cardUrl;
    const ok = await copyTextSafely(text);
    closeAllOverlays();
    showToast(ok ? 'Card link copied!' : 'Copy failed — please copy manually: ' + text);
  });
});

// Track outbound link clicks
document.querySelectorAll('[data-track]').forEach((el) => {
  if (el.hasAttribute('data-open-overlay')) return;
  el.addEventListener('click', () => trackEvent(el.dataset.track));
});

// Privacy-first Enquiry dispatch (WhatsApp or Email — zero personal data stored in DB!)
const enqForm = document.getElementById('tl-enquiry-form');
const enqFeedback = document.getElementById('tl-enq-feedback');
const enqSubmit = document.getElementById('tl-enq-submit');
const enqLaunch = document.getElementById('tl-enq-launch');

if (enqForm && !isPreview) {
  enqForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (enqSubmit) {
      enqSubmit.disabled = true;
      enqSubmit.textContent = 'Preparing...';
    }
    if (enqFeedback) enqFeedback.style.display = 'none';
    if (enqLaunch) enqLaunch.style.display = 'none';

    try {
      const res = await fetch(enqForm.action, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': csrf,
          'Accept': 'application/json',
        },
        body: new FormData(enqForm),
      });
      const data = await res.json().catch(() => ({ ok: false, message: 'Server error. Please try again.' }));

      if (!res.ok || !data.ok) {
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
        if (enqFeedback) {
          enqFeedback.className = 'tl-alert-err';
          enqFeedback.textContent = firstErr || data.message || 'Could not prepare enquiry. Please check your details.';
          enqFeedback.style.display = 'block';
        }
        return;
      }

      if (enqFeedback) {
        enqFeedback.className = 'tl-alert-ok';
        enqFeedback.textContent = data.message || 'Ready to send!';
        enqFeedback.style.display = 'block';
      }
      if (enqLaunch && data.redirect_url) {
        enqLaunch.href = data.redirect_url;
        enqLaunch.textContent = data.channel === 'email' ? 'Open Email App →' : 'Open WhatsApp →';
        enqLaunch.style.display = 'inline-flex';
        window.open(data.redirect_url, '_blank', 'noopener,noreferrer');
      }
      enqForm.reset();
    } catch (_) {
      if (enqFeedback) {
        enqFeedback.className = 'tl-alert-err';
        enqFeedback.textContent = 'Network error. Please check your connection and try again.';
        enqFeedback.style.display = 'block';
      }
    } finally {
      if (enqSubmit) {
        enqSubmit.disabled = false;
        const checked = document.querySelector('input[name="channel"]:checked') || document.querySelector('input[name="channel"]');
        enqSubmit.textContent = checked?.value === 'email' ? 'Continue to Email' : 'Continue to WhatsApp';
      }
    }
  });
}

// Lightweight Full-Image Lightbox (for Service/Product photos & screenshots)
const lbImg = document.getElementById('tl-lightbox-img');
const lbCap = document.getElementById('tl-lightbox-cap');
const lbCounter = document.getElementById('tl-lightbox-counter');

document.querySelectorAll('[data-lightbox-src]').forEach((btn) => {
  btn.addEventListener('click', () => {
    const src = btn.getAttribute('data-lightbox-src') || '';
    const alt = btn.getAttribute('data-lightbox-alt') || 'Image Preview';
    if (!src) return;
    if (lbImg) {
      lbImg.src = src;
      lbImg.alt = alt;
    }
    if (lbCap) lbCap.textContent = alt;
    if (lbCounter) lbCounter.textContent = alt;
    openOverlay('tl-lightbox');
  });
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') closeAllOverlays();
});

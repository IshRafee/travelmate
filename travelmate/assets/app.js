/* Shared front-end helpers: fetch API wrapper, wishlist, plan renderer (used by Planner and Marlin AI). */
const TM = { base: document.querySelector('meta[name=base]').content, csrf: document.querySelector('meta[name=csrf]').content };
async function api(path, data) {
  try {
    const r = await fetch(TM.base + '/api/' + path, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': TM.csrf }, body: JSON.stringify(data || {}) });
    let j; try { j = await r.json(); } catch (e) { j = { error: 'Unexpected server response.' }; }
    if (!r.ok && !j.error) j.error = 'Request failed (' + r.status + ')';
    return j;
  } catch (e) { return { error: 'Network error. Is the server running?' }; }
}
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const money = n => '৳' + Math.round(Number(n) || 0).toLocaleString('en-US');
const themeToggle = document.getElementById('theme-toggle');
const setTheme = theme => {
  const isDark = theme === 'dark';
  document.documentElement.dataset.theme = isDark ? 'dark' : 'light';
  if (themeToggle) {
    themeToggle.setAttribute('aria-pressed', String(isDark));
    themeToggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
    themeToggle.innerHTML = isDark
      ? '<i class="fa-solid fa-sun" aria-hidden="true"></i><span class="theme-toggle-label ms-1">Light</span>'
      : '<i class="fa-solid fa-moon" aria-hidden="true"></i><span class="theme-toggle-label ms-1">Dark</span>';
  }
};
if (themeToggle) {
  setTheme(document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light');
  themeToggle.addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    setTheme(next);
    try { localStorage.setItem('tm_theme', next); } catch (_) { }
  });
}
/* Site-wide background music: attempt autoplay, then retry after the visitor's first gesture if blocked. */
(() => {
  const audio = document.getElementById('site-bgm');
  if (!audio) return;
  const key = 'tm_bgm_position';
  let saved = 0;
  try { saved = Number(sessionStorage.getItem(key) || 0); } catch (_) { }
  let lastSave = 0;
  audio.volume = 0.32;
  audio.addEventListener('loadedmetadata', () => {
    if (saved > 0 && Number.isFinite(audio.duration) && saved < audio.duration) audio.currentTime = saved;
  }, { once: true });
  const savePosition = () => {
    try { sessionStorage.setItem(key, String(audio.currentTime || 0)); } catch (_) { }
  };
  audio.addEventListener('timeupdate', () => {
    if (Date.now() - lastSave > 4000) { lastSave = Date.now(); savePosition(); }
  });
  window.addEventListener('pagehide', savePosition);
  const start = () => {
    const result = audio.play();
    if (result && result.catch) result.catch(() => { });
    ['pointerdown', 'click', 'keydown', 'touchstart'].forEach(type => document.removeEventListener(type, start, true));
  };
  start();
  ['pointerdown', 'click', 'keydown', 'touchstart'].forEach(type => document.addEventListener(type, start, { capture: true, once: true, passive: true }));
})();
function toast(msg, type = 'success') {
  const d = document.createElement('div'); d.className = `alert alert-${type} position-fixed top-0 start-50 translate-middle-x mt-3 shadow`; d.style.zIndex = 2000; d.textContent = msg;
  document.body.appendChild(d); setTimeout(() => d.remove(), 3500);
}
document.addEventListener('click', async e => {
  const w = e.target.closest('[data-wish]'); if (!w) return;
  e.preventDefault(); const [type, id] = w.dataset.wish.split(':');
  const r = await api('wishlist.php', { type, id: +id });
  if (r.error) return toast(r.error, 'danger');
  w.classList.toggle('btn-danger', r.saved); w.classList.toggle('btn-outline-danger', !r.saved);
  w.querySelector('span').textContent = r.saved ? 'Saved' : 'Save';
});

/* ---------- Plan renderer ---------- */
const CATS = [['transport', 'Transport', 'fa-bus'], ['accommodation', 'Accommodation', 'fa-hotel'], ['food', 'Food', 'fa-utensils'], ['attractions', 'Attraction fees', 'fa-landmark'], ['guide', 'Guide', 'fa-user-tie'], ['other', 'Other', 'fa-ellipsis']];
const srcBadge = s => s === 'database' ? '<span class="badge text-bg-success">database</span>' : `<span class="badge text-bg-warning">${esc(s)}</span>`;
function renderPlan(plan, el) {
  window.TMPLAN = plan; const p = plan.params, c = plan.costs;
  let h = `<div class="card shadow-sm mb-3"><div class="card-body">
   <div class="d-flex flex-wrap justify-content-between gap-2"><div><h4 class="mb-0">${p.days}-day trip to ${esc(p.destination)}</h4>
   <div class="text-muted small">${p.travelers} traveler(s) · from ${esc(p.origin)}${p.budget ? ' · budget ' + money(p.budget) : ' · no budget set'}</div></div>
   <div class="text-end"><div class="fs-4 fw-bold text-primary">${money(plan.total)}</div><div class="small text-muted">${money(plan.per_person)} per person</div></div></div>
   ${plan.within_budget === null ? '' : plan.within_budget ? `<div class="alert alert-success py-2 mt-2 mb-0">Within budget · ${money(plan.remaining)} remaining</div>` : `<div class="alert alert-danger py-2 mt-2 mb-0">Over budget by ${money(-plan.remaining)}. Try a cheaper hotel tier, fewer days or a package.</div>`}
   ${(plan.notes || []).map(n => `<div class="small text-warning-emphasis mt-2"><i class="fa-solid fa-circle-info"></i> ${esc(n)}</div>`).join('')}</div></div>`;
  h += `<div class="row g-3 mb-3"><div class="col-lg-7">`;
  plan.days.forEach((d, di) => {
    h += `<div class="card day-card shadow-sm mb-3"><div class="card-body"><div class="d-flex justify-content-between align-items-center mb-2"><h6 class="mb-0">Day ${d.day}: ${esc(d.title)}</h6>
     <button class="btn btn-sm btn-outline-primary" data-act="regen" data-day="${di}"><i class="fa-solid fa-rotate"></i> Regenerate day</button></div>`;
    d.items.forEach((it, ii) => {
      const rm = ['attraction', 'meal', 'free'].includes(it.kind) ? `<button class="btn btn-sm text-danger p-0 ms-2" title="Remove" data-act="rm" data-day="${di}" data-i="${ii}"><i class="fa-solid fa-xmark"></i></button>` : '';
      h += `<div class="it-row"><div class="it-time">${esc(it.time)}</div><div class="flex-grow-1"><div>${esc(it.title)} ${srcBadge(it.source)}</div>
       <div class="small text-muted">${esc(it.note || '')}${it.cost ? ' ' + (it.kind === 'attraction' || it.kind === 'meal' ? money(it.cost) + ' pp' : '') : ''}</div></div>${rm}</div>`;
    });
    h += `</div></div>`;
  });
  h += `</div><div class="col-lg-5">`;
  h += `<div class="card shadow-sm mb-3"><div class="card-body"><h6>Estimated budget breakdown</h6>`;
  CATS.forEach(([k, l, ic]) => { const v = c[k] || 0, pc = plan.total ? Math.round(v * 100 / plan.total) : 0;
    h += `<div class="mb-2" title="${esc(plan.basis[k])}"><div class="d-flex justify-content-between small"><span><i class="fa-solid ${ic} me-1"></i>${l}</span><span>${money(v)}</span></div><div class="bar"><span style="width:${pc}%"></span></div></div>`; });
  h += `<div class="small text-muted mt-2">Hover a row for how it was calculated. Figures marked estimate are assumptions, not confirmed prices.</div></div></div>`;
  if (plan.hotel) h += `<div class="card shadow-sm mb-3"><div class="card-body"><h6><i class="fa-solid fa-hotel"></i> Recommended stay</h6><div>${esc(plan.hotel.name)} ${'★'.repeat(plan.hotel.star)}</div><div class="small text-muted">${esc(plan.hotel.room)} · ${plan.hotel.rooms} room(s) × ${plan.hotel.nights} night(s) · ${money(plan.hotel.price)}/night</div><a class="small" href="${TM.base}/view.php?type=hotels&id=${plan.hotel.hotel_id}">View hotel</a></div></div>`;
  if (plan.transport.legs.length) h += `<div class="card shadow-sm mb-3"><div class="card-body"><h6><i class="fa-solid fa-bus"></i> Transport (round trip assumed)</h6>${plan.transport.legs.map(l => `<div>${esc(l.provider)} <span class="badge text-bg-light">${esc(l.type)}</span><div class="small text-muted">${esc(l.route)} · ${esc(l.time)} · ${money(l.price)} pp one way</div></div>`).join('')}${plan.transport.local_options.length ? `<div class="small mt-2 text-muted">Local car hire: ${plan.transport.local_options.map(o => esc(o.provider) + ' ' + money(o.price)).join(', ')} (not included in total)</div>` : ''}</div></div>`;
  if (plan.guide) h += `<div class="card shadow-sm mb-3"><div class="card-body"><h6><i class="fa-solid fa-user-tie"></i> Guide</h6>${esc(plan.guide.name)} · ${esc(plan.guide.languages)} · ${money(plan.guide.daily)}/day</div></div>`;
  if (plan.packages.length) h += `<div class="card shadow-sm mb-3"><div class="card-body"><h6><i class="fa-solid fa-suitcase-rolling"></i> Compare with ready packages</h6>${plan.packages.map(k => `<div class="d-flex justify-content-between small border-bottom py-1"><a href="${TM.base}/view.php?type=packages&id=${k.id}">${esc(k.name)}</a><span>${money(k.total)} <span class="${k.diff <= 0 ? 'text-success' : 'text-danger'}">(${k.diff <= 0 ? '−' : '+'}${money(Math.abs(k.diff))} vs your plan)</span></span></div>`).join('')}</div></div>`;
  h += `<div class="card shadow-sm"><div class="card-body"><label class="form-label small mb-1">Trip title</label><input id="tripTitle" class="form-control form-control-sm mb-2" value="${esc(p.days + ' days in ' + p.destination)}">
   <label class="form-label small mb-1">Start date (needed to convert into bookings)</label><input id="tripStart" type="date" class="form-control form-control-sm mb-2" value="${esc(p.start_date || '')}" min="${new Date().toISOString().slice(0, 10)}">
   <div class="d-grid gap-2"><button class="btn btn-primary" data-act="save"><i class="fa-solid fa-floppy-disk"></i> Save trip</button>
   <button class="btn btn-outline-primary" data-act="calc"><i class="fa-solid fa-calculator"></i> Open in budget calculator</button>
   <button class="btn btn-outline-success" data-act="convert"><i class="fa-solid fa-ticket"></i> Convert to booking plan</button></div><div id="planMsg" class="small mt-2"></div></div></div>`;
  h += `</div></div>`;
  el.innerHTML = h;
  el.onclick = async ev => {
    const b = ev.target.closest('[data-act]'); if (!b) return; const a = b.dataset.act, msg = el.querySelector('#planMsg');
    if (a === 'regen' || a === 'rm') {
      const r = await api('plan.php', a === 'regen' ? { action: 'regen_day', plan: window.TMPLAN, day: +b.dataset.day, seed: Math.floor(Math.random() * 99999) + 1 } : { action: 'remove_item', plan: window.TMPLAN, day: +b.dataset.day, i: +b.dataset.i });
      return r.error ? toast(r.error, 'danger') : renderPlan(r, el);
    }
    if (a === 'calc') { localStorage.setItem('tm_budget', JSON.stringify({ costs: window.TMPLAN.costs, travelers: p.travelers, budget: p.budget, label: p.destination })); location.href = TM.base + '/budget.php'; return; }
    const payload = { action: a === 'save' ? 'save' : 'convert', plan: window.TMPLAN, title: el.querySelector('#tripTitle').value, start_date: el.querySelector('#tripStart').value, id: window.TMTRIP || 0, source: window.TMSOURCE || 'planner' };
    const r = await api('trip.php', payload);
    if (r.error) { msg.className = 'small mt-2 text-danger'; msg.textContent = r.error; return; }
    if (r.id) window.TMTRIP = r.id;
    msg.className = 'small mt-2 text-success';
    msg.innerHTML = a === 'save' ? `Trip saved. <a href="${TM.base}/dashboard.php">Open dashboard</a>` : (r.results || []).map(x => `<div class="${x.ok ? 'text-success' : 'text-danger'}">${esc(x.service)}: ${esc(x.msg)}</div>`).join('') + `<a href="${TM.base}/bookings.php">Go to my bookings</a>`;
  };
}

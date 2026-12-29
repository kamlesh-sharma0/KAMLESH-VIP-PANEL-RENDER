// CREATE BY @KAMLESHMODZZ CHANNEL LINK @SRCWALA1
/* ============================================================
   KAMLESH VIP PANEL — UI demo logic (mock data, no backend)
   ============================================================ */

const $  = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
const ic = (name, cls = "i") => `<svg class="${cls}"><use href="#i-${name}"/></svg>`;
const STORE = "kamlesh_vip_panel_v1";
const TOKEN_KEY = "kamlesh_vip_token";
const LOGIN_AT_KEY = "kamlesh_vip_login_at";
const SESSION_MS = 30 * 60 * 1000; // 30 minutes, same as the old panel.
let authToken = "";
function saveAuth(token) {
  authToken = token || "";
  try {
    localStorage.setItem(TOKEN_KEY, authToken);
    localStorage.setItem(LOGIN_AT_KEY, String(Date.now()));
  } catch (e) { /* private mode */ }
}
function restoreAuth() {
  try {
    authToken = localStorage.getItem(TOKEN_KEY) || "";
    const at = Number(localStorage.getItem(LOGIN_AT_KEY) || 0);
    if (authToken && at && Date.now() - at > SESSION_MS) {
      authToken = "";
      localStorage.removeItem(TOKEN_KEY);
      localStorage.removeItem(LOGIN_AT_KEY);
    }
  } catch (e) { authToken = ""; }
}
restoreAuth();

/* ------------------------------ real backend API ------------------------------ */
async function api(path, opts = {}) {
  const headers = { Accept: "application/json" };
  if (opts.body !== undefined) headers["Content-Type"] = "application/json";
  if (authToken) headers.Authorization = "Bearer " + authToken;
  const res = await fetch("/v2/api.php?p=" + encodeURIComponent(path), {
    method: opts.method || "GET",
    headers,
    body: opts.body !== undefined ? JSON.stringify(opts.body) : undefined
  });
  let data = null;
  try { data = await res.json(); } catch (e) { /* non-JSON */ }
  if (!res.ok) throw new Error((data && data.error) || ("Request failed (" + res.status + ")"));
  return data;
}

const defaultAppearance = { logo: "K", accent: "#0b63e5", size: "normal", font: "serif" };
const SIZE_PX = { compact: 16, normal: 17.5, large: 19, xl: 21 };
const FONT_STACKS = {
  inter: '"Inter", "SF Pro Display", "Segoe UI", Roboto, system-ui, -apple-system, sans-serif',
  system: 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
  rounded: '"SF Pro Rounded", "Nunito", "Quicksand", ui-rounded, "Segoe UI", system-ui, sans-serif',
  serif: 'Georgia, "Iowan Old Style", "Palatino Linotype", "Times New Roman", serif'
};

/* ------------------------------ seed ------------------------------ */
const seedPlans = [
  { id: 1, hours: 2,    label: "2 Hours",  tag: "",        per: 80 },
  { id: 2, hours: 5,    label: "5 Hours",  tag: "",        per: 150 },
  { id: 3, hours: 12,   label: "12 Hours", tag: "",        per: 250 },
  { id: 4, hours: 24,   label: "1 Day",    tag: "Popular", per: 350 },
  { id: 5, hours: 72,   label: "3 Days",   tag: "",        per: 500 },
  { id: 6, hours: 168,  label: "1 Week",   tag: "Best",    per: 800 },
  { id: 7, hours: 720,  label: "1 Month",  tag: "",        per: 1500 },
  { id: 8, hours: 2160, label: "3 Months", tag: "",        per: 3200 },
  { id: 9, hours: 0,    label: "Lifetime", tag: "Lifetime", per: 6000 }
];

const seedKeys = [
  { id: 101, code: "2HXKAMLESH7F2QK9", game: "BGMI",         planLabel: "2 Hours",  devices: 1, max: 1, status: "active",  created: "Today, 10:24" },
  { id: 102, code: "1DXKAMLESH9P4M2T", game: "PUBG Mobile",  planLabel: "1 Day",    devices: 2, max: 3, status: "active",  created: "Today, 09:58" },
  { id: 103, code: "7DXKAMLESHP3L8V1", game: "BGMI",         planLabel: "1 Week",   devices: 1, max: 1, status: "active",  created: "Today, 09:12" },
  { id: 104, code: "2HXKAMLESHQ8W2N4", game: "BGMI",         planLabel: "2 Hours",  devices: 0, max: 1, status: "unused",  created: "Today, 08:47" },
  { id: 105, code: "3DXKAMLESH6R5C7B", game: "PUBG Mobile",  planLabel: "3 Days",   devices: 0, max: 2, status: "unused",  created: "Yesterday" },
  { id: 106, code: "30DXKAMLESH2T9Y4E", game: "BGMI",        planLabel: "1 Month",  devices: 1, max: 2, status: "active",  created: "Yesterday" },
  { id: 107, code: "5HXKAMLESH8M3Z6K", game: "PUBG Mobile",  planLabel: "5 Hours",  devices: 1, max: 1, status: "expired", created: "12 Dec 2026" },
  { id: 108, code: "12HXKAMLESH4V7B1Q", game: "BGMI",        planLabel: "12 Hours", devices: 2, max: 2, status: "expired", created: "12 Dec 2026" },
  { id: 109, code: "2HXKAMLESH5N1J8S", game: "BGMI",         planLabel: "2 Hours",  devices: 1, max: 1, status: "active",  created: "12 Dec 2026" },
  { id: 110, code: "1DXKAMLESH3C6F9P", game: "PUBG Mobile",  planLabel: "1 Day",    devices: 1, max: 1, status: "expired", created: "11 Dec 2026" },
  { id: 111, code: "90DXKAMLESH7K2W5R", game: "BGMI",        planLabel: "3 Months", devices: 1, max: 2, status: "active",  created: "11 Dec 2026" },
  { id: 112, code: "LTXKAMLESH4D8N6X", game: "BGMI",         planLabel: "Lifetime", devices: 3, max: 3, status: "active",  created: "10 Dec 2026" }
];

const seedUsers = [
  { id: 1, name: "kamlesh",   role: "Owner",    keys: 42, saldo: "Unlimited", status: "Active" },
  { id: 2, name: "ashish",    role: "Owner",    keys: 18, saldo: "12,000",    status: "Active" },
  { id: 3, name: "rahul",     role: "Admin",    keys: 24, saldo: "4,800",     status: "Active" },
  { id: 4, name: "vip_rahul", role: "Reseller", keys: 11, saldo: "950",       status: "Active" },
  { id: 5, name: "guest99",   role: "Reseller", keys: 2,  saldo: "0",         status: "Banned" }
];

const seedRefs = [
  { id: 1, code: "@KAMLESHMODZZ", level: "Owner",  saldo: 0,   days: 30, used: 0, created: "Today" },
  { id: 2, code: "VIP2026",   level: "Reseller", saldo: 100, days: 15, used: 3, created: "12 Dec 2026" }
];

const seedState = () => ({
  userName: "Kamlesh",
  brand: "KAMLESH",
  tagline: "VIP PANEL",
  contact: "@KAMLESHMODZZ",
  mod: "KAMLESH LOADER",
  floatText: "KAMLESH VIP • SAFE • FAST",
  saldo: 1845200,
  currency: "USD",
  announcement: {
    text: "",
    style: "Info",
    active: false
  },
  maint: false,
  floatOn: true,
  safe: true,
  bannerHidden: false,
  appearance: { ...defaultAppearance },
  plans: JSON.parse(JSON.stringify(seedPlans)),
  keys: JSON.parse(JSON.stringify(seedKeys)),
  users: JSON.parse(JSON.stringify(seedUsers)),
  refs: JSON.parse(JSON.stringify(seedRefs)),
  bots: []
});

let state = load() || seedState();
let keyFilter = "all";
let keySearch = "";
let userSearch = "";

function load() {
  try {
    const raw = localStorage.getItem(STORE);
    if (!raw) return null;
    const parsed = JSON.parse(raw);
    if (!parsed || !Array.isArray(parsed.keys)) return null;
    const base = seedState();
    const merged = { ...base, ...parsed };
    merged.announcement = { ...base.announcement, ...(parsed.announcement || {}) };
    merged.appearance = { ...base.appearance, ...(parsed.appearance || {}) };
    if (!Array.isArray(merged.users) || !merged.users.length) merged.users = base.users;
    if (!Array.isArray(merged.refs)) merged.refs = base.refs;
    if (!Array.isArray(merged.bots)) merged.bots = [];
    if (!Array.isArray(merged.plans) || !merged.plans.length) merged.plans = base.plans;
    return merged;
  } catch (e) {
    return null;
  }
}
function save() {
  try { localStorage.setItem(STORE, JSON.stringify(state)); } catch (e) { /* private mode */ }
  if (!authToken) return;
  clearTimeout(save._timer);
  save._timer = setTimeout(pushState, 450);
}

// Immediate, awaited save — call this from settings/publish forms so a quick
// refresh cannot lose the change (the debounced save() is for small edits).
async function saveNow() {
  try { localStorage.setItem(STORE, JSON.stringify(state)); } catch (e) { /* private mode */ }
  if (!authToken) return true;
  clearTimeout(save._timer);
  try {
    await api("/bootstrap", { method: "PUT", body: { state } });
    return true;
  } catch (err) {
    toast("Save failed: " + err.message, "err");
    return false;
  }
}

let syncBusy = false;
let syncAgain = false;
async function pushState() {
  if (syncBusy) { syncAgain = true; return; }
  syncBusy = true;
  try {
    await api("/bootstrap", { method: "PUT", body: { state } });
  } catch (err) {
    toast("Save failed: " + err.message, "err");
  } finally {
    syncBusy = false;
    if (syncAgain) { syncAgain = false; pushState(); }
  }
}

function applyServerState(data) {
  const base = seedState();
  const s = (data && data.state) || {};
  state = {
    ...base,
    ...s,
    announcement: { ...base.announcement, ...(s.announcement || {}) },
    appearance: { ...base.appearance, ...(s.appearance || {}) },
    plans: Array.isArray(s.plans) && s.plans.length ? s.plans : base.plans,
    keys: Array.isArray(s.keys) ? s.keys : [],
    users: Array.isArray(s.users) ? s.users : [],
    refs: Array.isArray(s.refs) ? s.refs : [],
    bots: Array.isArray(s.bots) ? s.bots : []
  };
  if (data && data.user) {
    state.userName = data.user.fullname || data.user.username || state.userName;
    state.username = data.user.username || "";
    state.role = data.user.role || "reseller";
    state.userPerms = data.user.perms || {};
    state.saldo = (data.user.saldo !== undefined) ? data.user.saldo : state.saldo;
  }
  applyBrand();
}

async function refreshFromServer() {
  const data = await api("/bootstrap");
  applyServerState(data);
  renderAll();
  return data;
}

function isOwnerRole() { return (state.role || "") === "owner"; }
function isMainOwner() { return isOwnerRole() && (String(state.username||'').toLowerCase() === 'kamlesh'); }
function isAdminRole() { return (state.role || "") === "admin"; }
function canManageUsers() { return isOwnerRole() || isAdminRole(); }
function canCreateReferral() { return isOwnerRole() || isAdminRole(); }

function applyRole() {
  const owner = isOwnerRole();
  const admin = isAdminRole();
  const canUsers = canManageUsers();
  const canRef = canCreateReferral();

  $$("[data-page]").forEach(el => {
    const p = el.dataset.page;
    if (p === "owner" || p === "pricing") el.classList.toggle("hidden", !owner);
    if (p === "users") el.classList.toggle("hidden", !canUsers);
    if (p === "referral") el.classList.toggle("hidden", !canRef);
  });
  $$(".owner-only").forEach(el => el.classList.toggle("hidden", !owner));
  $$(".owner-only-ref").forEach(el => el.classList.toggle("hidden", !owner));
  $$(".main-owner-only").forEach(el => el.classList.toggle("hidden", !isMainOwner()));
  $$(".admin-only").forEach(el => el.classList.toggle("hidden", !(owner || admin)));
  $$(".ref-only").forEach(el => el.classList.toggle("hidden", !canRef));

  const refLevel = $("#refLevel");
  if (refLevel) {
    if (!owner) refLevel.value = "Reseller";
    $$("#refLevel option").forEach(o => {
      if (o.value === "Owner" || o.value === "Admin") o.hidden = !owner;
    });
  }
  const addUserBtn = $("#addUserBtn");
  if (addUserBtn) addUserBtn.classList.toggle("hidden", !isMainOwner());
  const announceCard = $("#announceCard");
  if (announceCard) announceCard.classList.toggle("hidden", !isMainOwner());

  const cur = window.__currentPage;
  if ((cur === "owner" || cur === "pricing") && !owner) go("dashboard");
  if (cur === "users" && !canUsers) go("dashboard");
  if (cur === "referral" && !canRef) go("dashboard");

  const chip = $("#roleChip");
  if (chip) {
    chip.textContent = owner ? "OWNER" : admin ? "ADMIN" : "RESELLER";
  }
  renderBrandInputs();
}

function renderSecurity() {
  const who = $("#securityUser");
  if (who) who.textContent = "Signed in as @" + (state.username || "user");
  const secU = $("#secUsername");
  if (secU) secU.value = state.username || "";
  const secF = $("#secFullname");
  if (secF) secF.value = state.userName || "";
  const roleText = state.role === "owner" ? "OWNER" : state.role === "admin" ? "ADMIN" : "RESELLER";
  const sideRole = $("#sideRoleLabel");
  if (sideRole) sideRole.textContent = roleText;
  const role = $("#securityRole");
  if (role) {
    role.textContent = state.role === "owner" ? "Owner" : state.role === "admin" ? "Admin" : "Reseller";
  }
}

async function logout() {
  try { await api("/auth/logout", { method: "POST" }); } catch (e) { /* already gone */ }
  authToken = "";
  try {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(LOGIN_AT_KEY);
    localStorage.removeItem(STORE);
  } catch (e) { /* private mode */ }
  state = seedState();
  const kl = $("#keysList");
  if (kl) kl.innerHTML = "";
  showAuth();
  toast("Logged out");
}
function money(n) {
  return "$" + Number(n || 0).toLocaleString("en-US");
}
function esc(s) {
  return String(s).replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
}
function randCode(len = 7) {
  const chars = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
  let out = "";
  for (let i = 0; i < len; i++) out += chars[Math.floor(Math.random() * chars.length)];
  return out;
}
function prefixFor(hours) {
  const map = { 0: "LT", 2: "2H", 5: "5H", 12: "12H", 24: "1D", 72: "3D", 168: "7D", 720: "30D", 2160: "90D" };
  return map[hours] || (hours + "H");
}

/* ------------------------------ appearance ------------------------------ */
function isDark(hex) {
  const rgb = hexToRgb(hex);
  if (!rgb) return false;
  return (rgb[0] * 299 + rgb[1] * 587 + rgb[2] * 114) / 1000 < 128;
}
function hexToRgb(hex) {
  let h = String(hex || "").replace("#", "").trim();
  if (h.length === 3) h = h.split("").map(c => c + c).join("");
  if (!/^[0-9a-f]{6}$/i.test(h)) return null;
  return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
}
function rgbToHex(rgb) {
  return "#" + rgb.map(v => Math.round(Math.max(0, Math.min(255, v))).toString(16).padStart(2, "0")).join("");
}
function mixColor(hex, target, amount) {
  const a = hexToRgb(hex) || [11, 99, 229];
  const b = hexToRgb(target) || [255, 255, 255];
  return rgbToHex(a.map((v, i) => v + (b[i] - v) * amount));
}
function shade(hex, amount) { return mixColor(hex, "#000000", amount); }
function tint(hex, amount) { return mixColor(hex, "#ffffff", amount); }

function appearance() {
  return { ...defaultAppearance, ...(state.appearance || {}) };
}
function cleanLogo(v) {
  const t = String(v || "").trim();
  return t.slice(0, 4) || "K";
}

function applyAppearance() {
  const a = appearance();
  const rgb = hexToRgb(a.accent) || [11, 99, 229];
  const root = document.documentElement;
  root.style.setProperty("--brand", a.accent);
  root.style.setProperty("--brand-600", shade(a.accent, .14));
  root.style.setProperty("--brand-dark", shade(a.accent, .46));
  root.style.setProperty("--brand-light", tint(a.accent, .30));
  root.style.setProperty("--brand-050", tint(a.accent, .93));
  root.style.setProperty("--brand-line", tint(a.accent, .85));
  root.style.setProperty("--brand-line-2", tint(a.accent, .74));
  root.style.setProperty("--brand-ink", shade(a.accent, .38));
  root.style.setProperty("--brand-rgb", rgb.join(", "));
  const bg = a.bg || "#f4f8ff";
  root.style.setProperty("--panel-bg", bg);
  root.style.setProperty("--bg", bg);
  root.style.setProperty("--ink", isDark(bg) ? "#e6edf7" : "#0b1526");
  root.style.setProperty("--panel-ink", isDark(bg) ? "#e6edf7" : "#102043");
  root.style.setProperty("--panel-card", isDark(bg) ? "#1b2436" : "#ffffff");
  document.body.classList.toggle("dark-ui", isDark(bg));
  // Appearance font size applies to the panel shell only, never to the
  // centered auth screen (otherwise the signup/login card overflows on phones).
  const shell = $("#shell");
  if (shell) shell.style.fontSize = (SIZE_PX[a.size] || SIZE_PX.normal) + "px";
  root.style.setProperty("--font", FONT_STACKS[a.font] || FONT_STACKS.serif);
  $$(".logo, .preview-logo").forEach(el => { el.textContent = cleanLogo(a.logo); });
}

function syncAppearanceControls() {
  const a = appearance();
  if ($("#setLogo")) $("#setLogo").value = cleanLogo(a.logo);
  if ($("#setFont")) $("#setFont").value = a.font || "serif";
  if ($("#accentColor")) $("#accentColor").value = a.accent;
  if ($("#bgColor")) $("#bgColor").value = a.bg || "#f4f8ff";
  $$("#bgSwatches .swatch").forEach(b => b.classList.toggle("active", (b.dataset.bg || "").toLowerCase() === (a.bg || "#f4f8ff").toLowerCase()));
  $$("#accentSwatches .swatch").forEach(b => b.classList.toggle("active", (b.dataset.accent || "").toLowerCase() === a.accent.toLowerCase()));
  if ($("#sizeSelect")) $("#sizeSelect").value = a.size || "normal";
}

function setAppearance(patch, opts = {}) {
  const next = { ...appearance(), ...patch };
  if (typeof next.logo === "string") next.logo = cleanLogo(next.logo);
  state.appearance = next;
  applyAppearance();
  syncAppearanceControls();
  const pb = $("#previewBrand");
  if (pb) pb.textContent = state.brand;
  const pt = $("#previewTag");
  if (pt) pt.textContent = state.tagline;
  if (!opts.silent) save();
}

/* ------------------------------ render ------------------------------ */
function applyBrand() {
  applyAppearance();
  $("#brandTop").textContent = state.brand;
  $("#authBrandName").textContent = state.brand;
  $$(".brand-sub").forEach(el => el.textContent = state.tagline);
  document.title = state.brand + " " + state.tagline;
  $("#userName").textContent = state.userName;
  $("#avatarBtn").textContent = (state.userName || "K").charAt(0).toUpperCase();
  const pb = $("#previewBrand");
  if (pb) pb.textContent = state.brand;
  const pt = $("#previewTag");
  if (pt) pt.textContent = state.tagline;
  const bn = $("#bootName");
  if (bn) bn.textContent = state.brand + " " + state.tagline;
  const bt = $("#bootTag");
  if (bt) bt.textContent = state.tagline;
}

function renderStats() {
  const total = state.keys.length;
  const active = state.keys.filter(k => k.status === "active").length;
  const expired = state.keys.filter(k => k.status === "expired").length;
  const users = state.users.length;
  const hk = $("#heroKeysCount"); if (hk) hk.textContent = total;
  const hu = $("#heroUsersCount"); if (hu) hu.textContent = users;
  const cards = [
    { icon: "key", tint: "", label: "Total Keys", value: total, trend: "TOTAL" },
    { icon: "shield", tint: "green", label: "Active Keys", value: active, trend: "LIVE" },
    { icon: "clock", tint: "red", label: "Expired Keys", value: expired, trend: "EXPIRED", down: expired > 0 },
    { icon: "users", tint: "violet", label: "Users", value: users, trend: "TOTAL" }
  ];
  $("#statsGrid").innerHTML = cards.map(c => `
    <div class="stat">
      <div class="top">
        <span class="icon-tile ${c.tint}">${ic(c.icon)}</span>
        <span class="trend ${c.down ? "down" : ""}">${c.trend}</span>
      </div>
      <div class="val">${c.value}</div>
      <div class="lbl">${c.label}</div>
    </div>`).join("");
  $("#navKeyCount").textContent = total;
}

function statusPill(status) {
  if (status === "active") return `<span class="pill pill-green"><span class="dot"></span> Active</span>`;
  if (status === "expired") return `<span class="pill pill-red"><span class="dot"></span> Expired</span>`;
  return `<span class="pill pill-blue"><span class="dot"></span> Unused</span>`;
}

function keyCard(k) {
  // Single status dot: amber when at least one device used the key, else grey.
  const used = (k.devices || 0) > 0;
  const dots = `<i class="${used ? "full" : ""}"></i>`;
  return `
    <div class="key-card">
      <div class="kc-top">
        <span class="key-code">${esc(k.code)}</span>
      </div>
      <div class="key-actions">
        <button class="icon-btn" title="Copy key" data-act="copy-key" data-id="${k.id}">${ic("copy")}</button>
        <button class="icon-btn" title="Edit key (devices / time)" data-act="edit-key" data-id="${k.id}">${ic("edit")}</button>
        ${(isMainOwner() || (k.status === "unused" && Number(k.devices || 0) === 0))
          ? `<button class="icon-btn danger" title="Delete key" data-act="delete-key" data-id="${k.id}">${ic("trash")}</button>` : ""}
      </div>
      <div class="key-meta">
        <span class="mi">${ic("device")} ${esc(k.game)}</span>
        <span class="mi">${ic("clock")} ${esc(k.planLabel)}</span>
        ${statusPill(k.status)}
      </div>
      <div class="key-expiry">⏳ Expires: ${esc(k.expiry || "Not Started")}</div>
      <div class="key-devices">
        <span class="small muted" style="font-size:0.656rem">Devices</span>
        <div class="dev-dots">${dots}</div>
        <span class="small" style="font-size:0.656rem;font-weight:700">${k.devices}/${k.max}</span>
        <span class="small muted" style="font-size:0.625rem;white-space:nowrap">${esc(k.created)}</span>
      </div>
    </div>`;
}

function renderRecent() {
  const box = $("#recentKeys");
  if (!state.keys.length) {
    box.innerHTML = emptyState("key", "No keys yet", "Generate your first key.");
    return;
  }
  box.innerHTML = state.keys.slice(0, 3).map(keyCard).join("");
}

let keyPage = 1;
const KEY_PAGE_SIZE = 50;

function renderKeys() {
  const q = keySearch.trim().toLowerCase();
  const list = state.keys.filter(k => {
    const okFilter = keyFilter === "all" || k.status === keyFilter;
    const okSearch = !q || k.code.toLowerCase().includes(q) || k.game.toLowerCase().includes(q) || k.planLabel.toLowerCase().includes(q);
    return okFilter && okSearch;
  });
  const pages = Math.max(1, Math.ceil(list.length / KEY_PAGE_SIZE));
  if (keyPage > pages) keyPage = pages;
  const start = (keyPage - 1) * KEY_PAGE_SIZE;
  const pageItems = list.slice(start, start + KEY_PAGE_SIZE);
  const box = $("#keysList");
  let html = pageItems.length
    ? pageItems.map(keyCard).join("")
    : emptyState("search", "No keys found", "Change the filter or generate a new key.");
  if (pages > 1) {
    html += `<div class="pager" id="keyPager">`;
    html += `<button class="pager-btn" data-kpage="prev" ${keyPage === 1 ? "disabled" : ""}>‹ Prev</button>`;
    for (let p = 1; p <= pages; p++) {
      html += `<button class="pager-btn ${p === keyPage ? "active" : ""}" data-kpage="${p}">${p}</button>`;
    }
    html += `<button class="pager-btn" data-kpage="next" ${keyPage === pages ? "disabled" : ""}>Next ›</button>`;
    html += `</div>`;
  }
  box.innerHTML = html;
  $$("#keyFilters .chip").forEach(ch => ch.classList.toggle("active", ch.dataset.filter === keyFilter));
}

// Pagination clicks (delegated: buttons are recreated on each render).
document.addEventListener("click", (e) => {
  const btn = e.target.closest("[data-kpage]");
  if (!btn) return;
  const pages = Math.max(1, Math.ceil(state.keys.length / KEY_PAGE_SIZE));
  const v = btn.dataset.kpage;
  if (v === "prev") keyPage = Math.max(1, keyPage - 1);
  else if (v === "next") keyPage = Math.min(pages, keyPage + 1);
  else keyPage = Math.max(1, Math.min(pages, parseInt(v, 10) || 1));
  renderKeys();
  $("#keysList").scrollIntoView({ behavior: "smooth", block: "start" });
});

function renderPricing() {
  const box = $("#pricingList");
  box.innerHTML = state.plans.map(p => `
    <div class="plan-row" data-plan="${esc(String(p.id))}">
      <div class="dur">
        <span class="tagdot"></span>
        <label class="field" style="margin:0;flex:1">
          <input class="input" data-field="label" value="${esc(p.label)}">
        </label>
      </div>
      <label class="field" style="margin:0;width:80px" title="Hours">
        <input class="input" data-field="hours" type="number" min="1" value="${Number(p.hours || p.duration || 24)}" placeholder="Hours">
      </label>
      <label class="field tagcol" style="margin:0">
        <input class="input" data-field="tag" value="${esc(p.tag)}" placeholder="Tag">
      </label>
      <label class="field" style="margin:0">
        <input class="input" data-field="per" type="number" min="0" value="${p.per}">
      </label>
      <label class="field" style="margin:0">
        <input class="input money" data-field="total" type="number" min="0" value="${p.per}">
      </label>
      <button class="icon-btn danger del" data-act="del-plan" data-id="${p.id}" title="Remove plan">${ic("trash")}</button>
    </div>`).join("");
  $("#planCount").textContent = state.plans.length + " plans";
  $("#currencySel").value = state.currency;
}

function rolePill(role) {
  const cls = role === "Owner" ? "pill-violet" : role === "Admin" ? "pill-blue" : "";
  return `<span class="pill ${cls}">${role === "Owner" ? ic("crown", "i") + " " : ""}${role}</span>`;
}

let userPage = 1;
const USER_PAGE_SIZE = 10;

function renderUsers() {
  const owner = isOwnerRole();
  const q = userSearch.trim().toLowerCase();
  const list = state.users.filter(u => !q || u.name.toLowerCase().includes(q) || u.role.toLowerCase().includes(q));
  const pages = Math.max(1, Math.ceil(list.length / USER_PAGE_SIZE));
  if (userPage > pages) userPage = pages;
  const start = (userPage - 1) * USER_PAGE_SIZE;
  const items = list.slice(start, start + USER_PAGE_SIZE);
  const box = $("#usersList");
  let html = items.length ? items.map(u => `
    <div class="row-item">
      <div class="avatar-sm ${u.role === "Owner" ? "violet" : u.role === "Admin" ? "green" : ""}">${esc(u.name.slice(0, 2))}</div>
      <div class="row-main">
        <div class="nm">${esc(u.name)} ${u.role === "Owner" ? `<span class="pill pill-violet">${ic("crown", "i")} Owner</span>` : rolePill(u.role)}</div>
        <div class="sub">${u.keys} keys · balance ${u.saldo === "Unlimited" ? "∞ Unlimited" : money(u.saldo)} · <span style="color:${u.status === "Banned" ? "var(--red)" : "var(--green)"};font-weight:700">${u.status}</span></div>
      </div>
      <div class="row-side">
        ${owner ? `<button class="icon-btn" data-act="edit-user" data-id="${u.id}" title="Edit user">${ic("edit")}</button>` : ""}
        ${isMainOwner() && u.role !== "Owner" ? `<button class="btn btn-soft btn-sm" data-act="make-owner" data-id="${u.id}">${ic("crown")} Make Owner</button>` : ""}
        ${((isMainOwner() && u.role !== "Owner") || (isAdminRole() && u.level === 3 && u.uplink === state.username))
          ? `<button class="icon-btn ${u.status === "Banned" ? "" : "danger"}" data-act="ban-user" data-id="${u.id}" title="${u.status === "Banned" ? "Unban" : "Ban"}">
          ${ic(u.status === "Banned" ? "check" : "ban")}
        </button>` : ""}
        ${((isMainOwner() && u.role !== "Owner") || (isAdminRole() && u.level === 3 && u.uplink === state.username))
          ? `<button class="icon-btn danger" data-act="del-user" data-id="${u.id}" title="Delete user">${ic("trash")}</button>` : ""}
      </div>
    </div>`).join("") : emptyState("users", "No users found", "Clear the search.");
  if (pages > 1) {
    html += `<div class="pager" id="userPager">`;
    html += `<button class="pager-btn" data-upage="prev" ${userPage === 1 ? "disabled" : ""}>‹ Prev</button>`;
    for (let p = 1; p <= pages; p++) {
      html += `<button class="pager-btn ${p === userPage ? "active" : ""}" data-upage="${p}">${p}</button>`;
    }
    html += `<button class="pager-btn" data-upage="next" ${userPage === pages ? "disabled" : ""}>Next ›</button>`;
    html += `</div>`;
  }
  box.innerHTML = html;
  $("#userCount").textContent = state.users.length;
}

document.addEventListener("click", (e) => {
  const btn = e.target.closest("[data-upage]");
  if (!btn) return;
  const pages = Math.max(1, Math.ceil(state.users.length / USER_PAGE_SIZE));
  const v = btn.dataset.upage;
  if (v === "prev") userPage = Math.max(1, userPage - 1);
  else if (v === "next") userPage = Math.min(pages, userPage + 1);
  else userPage = Math.max(1, Math.min(pages, parseInt(v, 10) || 1));
  renderUsers();
  $("#usersList").scrollIntoView({ behavior: "smooth", block: "start" });
});

function renderRefs() {
  const box = $("#refList");
  const refs = Array.isArray(state.refs) ? state.refs : [];
  box.innerHTML = refs.length ? refs.map(r => `
    <div class="row-item">
      <div class="avatar-sm ${r.level === "Owner" ? "violet" : "green"}">${ic("gift")}</div>
      <div class="row-main">
        <div class="nm"><span class="referral-code">${esc(r.code)}</span> ${rolePill(r.level)}</div>
        <div class="sub">Balance ${money(r.saldo)} · ${r.days} days · ${r.used} use${r.used === 1 ? "" : "s"} · ${esc(r.created)}</div>
      </div>
      <div class="row-side">
        <button class="icon-btn" data-act="copy-ref" data-id="${r.id}" title="Copy code">${ic("copy")}</button>
      </div>
    </div>`).join("") : emptyState("gift", "No referral codes", "Create a new code from the form.");
  $("#refCount").textContent = refs.length + " codes";
}

function renderBots() {
  const box = $("#botList");
  if (!box) return;
  const bots = Array.isArray(state.bots) ? state.bots : [];
  box.innerHTML = bots.length ? bots.map(b => `
    <div class="row-item">
      <div class="avatar-sm violet">${ic("send")}</div>
      <div class="row-main">
        <div class="nm">${esc(b.name || "BOT")} <span class="pill ${b.status === "active" ? "pill-green" : "pill-red"}"><span class="dot"></span> ${b.status === "active" ? "Active" : "Stopped"}</span></div>
        <div class="sub">${esc(b.username || "")}${b.chatId ? " · CHAT ID: " + esc(b.chatId) : ""}${b.note ? " · " + esc(b.note) : ""}</div>
      </div>
      <div class="row-side">
        <button class="btn btn-soft btn-sm" data-act="edit-bot" data-id="${b.id}">Edit</button>
        <button class="btn btn-soft btn-sm" data-act="toggle-bot" data-id="${b.id}">${b.status === "active" ? "Stop" : "Start"}</button>
        <button class="icon-btn danger" data-act="delete-bot" data-id="${b.id}" title="Delete">${ic("trash")}</button>
      </div>
    </div>`).join("") : emptyState("send", "No bots", "Create your bot from this panel.");
  const c = $("#botCount"); if (c) c.textContent = bots.length;
}

function addBotModal(editId) {
  if ((state.role || "owner") !== "owner") { toast("Owner access required", "err"); return; }
  const editing = editId ? (state.bots || []).find(b => String(b.id) === String(editId)) : null;
  openModal(`
    ${modalHead(editing ? "Edit Bot" : "Create Bot", "send", "violet")}
    <div class="modal-body">
      <p class="modal-note"></p>
      <div class="form-grid" style="margin-top:12px">
        <label class="field"><span>Bot Name</span><input class="input" id="botName" placeholder="My Bot" value="${esc(editing?.name || "")}"></label>
        <label class="field"><span>Bot Username</span><input class="input" id="botUser" placeholder="@mybot" value="${esc(editing?.username || "")}"></label>
      </div>
      <label class="field" style="margin-top:10px"><span>Bot Token</span><input class="input" id="botToken" placeholder="123456:ABC..." autocomplete="off" value="${esc(editing?.token || "")}"></label>
      <label class="field" style="margin-top:10px"><span>Owner Chat ID</span><input class="input" id="botChatId" placeholder="Telegram Chat ID" value="${esc(editing?.chatId || "")}"></label>
      <label class="field" style="margin-top:10px"><span>Note</span><input class="input" id="botNote" placeholder="Telegram Bot" value="${esc(editing?.note || "")}"></label>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" data-close>Cancel</button>
      ${editing ? `<button class="btn btn-soft" id="doConnectBot">Connect</button>` : ""}
      <button class="btn" id="doAddBot">${ic("plus")} ${editing ? "Save Bot" : "Create Bot"}</button>
    </div>`);
  const collect = () => {
    const name = ($("#botName").value || "").trim() || "Bot";
    const username = ($("#botUser").value || "").trim();
    const token = ($("#botToken").value || "").trim();
    const chatId = ($("#botChatId").value || "").trim();
    const note = ($("#botNote").value || "").trim();
    if (!token) { toast("Bot token is required", "err"); return null; }
    if (!chatId) { toast("Owner chat ID is required", "err"); return null; }
    return { name, username, token, chatId, note };
  };
  $("#doAddBot").addEventListener("click", async () => {
    const data = collect(); if (!data) return;
    const addBtn = $("#doAddBot"); addBtn.disabled = true;
    try {
      let bid = editing ? editing.id : null;
      if (editing) {
        await api("/bots/" + bid, { method: "PATCH", body: data });
        Object.assign(editing, data);
      } else {
        const res = await api("/bots", { method: "POST", body: data });
        bid = res.id;
        state.bots.unshift({ ...data, id: bid, status: "active", created: "Just now" });
      }
      save(); renderBots(); closeModal(); toast(editing ? "Bot updated" : "Bot created");
      // Auto connect after save — same as the old loader board.
      try {
        await api("/bots/connect", { method: "POST", body: { botId: String(bid), token: data.token, chatId: data.chatId } });
        toast("Bot connected");
      } catch (e) { toast("Saved, connect failed: " + e.message, "err"); }
    } catch (e) { toast(e.message || "Bot save failed", "err"); }
    finally { addBtn.disabled = false; }
  });
  const cb = $("#doConnectBot");
  if (cb) cb.addEventListener("click", async () => {
    const data = collect(); if (!data || !editing) return;
    cb.disabled = true;
    try {
      await api("/bots/" + editing.id, { method: "PATCH", body: data });
      Object.assign(editing, data); save(); renderBots();
      await api("/bots/connect", { method: "POST", body: { botId: String(editing.id), token: data.token, chatId: data.chatId } });
      closeModal(); toast("Bot connected");
    } catch (e) { toast(e.message || "Connect failed", "err"); }
    finally { cb.disabled = false; }
  });
}

function handleBotAction(act, id) {
  const b = (state.bots || []).find(x => String(x.id) === String(id));
  if (!b) return;
  if (act === "edit-bot") { addBotModal(b.id); return; }
  if (act === "toggle-bot") {
    b.status = b.status === "active" ? "stopped" : "active";
    save(); renderBots();
    toast(b.status === "active" ? "Bot started" : "Bot stopped");
    api("/bots/" + b.id, { method: "PATCH", body: { status: b.status } })
      .catch(e => toast("Status save failed: " + e.message, "err"));
  } else if (act === "delete-bot") {
    confirmDialog("Delete bot?", `${esc(b.name)} will be removed.`, "Delete", () => {
      state.bots = state.bots.filter(x => String(x.id) !== String(b.id));
      save(); renderBots(); toast("Bot deleted");
      api("/bots/" + b.id, { method: "DELETE" })
        .catch(e => toast("Delete failed: " + e.message, "err"));
    }, true);
  }
}

function emptyState(icon, title, text) {
  return `<div class="empty"><span class="icon-tile">${ic(icon)}</span><b>${title}</b>${text}</div>`;
}

function renderDurationSelect() {
  const sel = $("#genDuration");
  const prev = sel.value;
  sel.innerHTML = state.plans.map(p => `<option value="${p.id}">${esc(p.label)}${p.per ? " — " + money(p.per) + "/device" : ""}</option>`).join("");
  if (prev && state.plans.some(p => String(p.id) === prev)) sel.value = prev;
  updatePrice();
}

function renderBrandInputs() {
  $("#brandInput").value = state.brand;
  $("#taglineInput").value = state.tagline;
  $("#setBrand").value = state.brand;
  $("#setTagline").value = state.tagline;
  $("#setContact").value = state.contact;
  $("#setMod").value = state.mod;
  $("#setFloat").value = state.floatText;
  if ($("#currencySel")) $("#currencySel").value = state.currency;
  syncAppearanceControls();
  const owner = isOwnerRole();
  const admin = isAdminRole();
  const unlimited = (state.role === "owner" && (state.saldo === "Unlimited" || state.saldo === null || state.saldo === undefined));
  $("#heroSaldo").textContent = unlimited ? "∞" : Number(state.saldo || 0).toLocaleString("en-US");
  $("#hubSaldo").textContent = unlimited ? "∞" : Number(state.saldo || 0).toLocaleString("en-US");
  $("#heroCurrency").textContent = unlimited ? "" : "$";
  $("#hubCurrency").textContent = unlimited ? "" : "$";
  $("#sideSaldo").textContent = unlimited ? "∞ UNLIMITED" : money(state.saldo || 0);
  const sideLabel = $("#sideSaldoLabel");
  if (sideLabel) sideLabel.textContent = owner ? "OWNER BALANCE" : (admin ? "MY BALANCE" : "MY BALANCE");
  const sideTag = $("#sideSaldoTag");
  if (sideTag) sideTag.textContent = owner ? "UNLIMITED" : "";
  const heroLabel = $("#heroLabel");
  if (heroLabel) heroLabel.textContent = owner ? "OWNER BALANCE" : "MY BALANCE";
  const heroMeta = $("#heroMeta");
  if (heroMeta) heroMeta.textContent = "";
  $("#announceText").value = state.announcement.text;
  $("#announceStyle").value = state.announcement.style;
  $("#announceActive").value = state.announcement.active ? "1" : "0";
  const st = $("#announceStatus");
  st.className = "pill " + (state.announcement.active ? "pill-green" : "pill-red");
  st.innerHTML = `<span class="dot"></span> ${state.announcement.active ? "Enabled" : "Disabled"}`;
  $("#maintToggle").checked = !!state.maint;
  $("#floatToggle").checked = !!state.floatOn;
  $("#safeToggle").checked = !!state.safe;

  const banner = $("#dashBanner");
  if (banner) {
    const styleMap = { Info: "", Success: "success", Warning: "warning", Danger: "danger" };
    banner.className = "banner " + (styleMap[state.announcement.style] || "");
    if (!state.announcement.active || state.bannerHidden) banner.classList.add("hidden");
    $("#dashBannerText").textContent = state.announcement.text;
  }
}

function renderSecurity() {
  const who = $("#securityUser");
  if (who) who.textContent = "Signed in as @" + (state.username || "user");
  const secU = $("#secUsername");
  if (secU) secU.value = state.username || "";
  const secF = $("#secFullname");
  if (secF) secF.value = state.userName || "";
  const roleText = state.role === "owner" ? "OWNER" : state.role === "admin" ? "ADMIN" : "RESELLER";
  const sideRole = $("#sideRoleLabel");
  if (sideRole) sideRole.textContent = roleText;
  const role = $("#securityRole");
  if (role) {
    role.textContent = state.role === "owner" ? "Owner" : state.role === "admin" ? "Admin" : "Reseller";
  }
}

function renderNotifications() {
  const box = $("#notifList");
  if (!box) return;
  const items = [];
  if (state.announcement && state.announcement.active && state.announcement.text) {
    items.push({ title: "Broadcast", text: state.announcement.text, style: state.announcement.style || "Info" });
  }
  box.innerHTML = items.length ? items.map(n => `
    <div class="row-item">
      <div class="avatar-sm amber">${ic("bell")}</div>
      <div class="row-main">
        <div class="nm">${esc(n.title)} <span class="pill pill-blue">${esc(n.style)}</span></div>
        <div class="sub">${esc(n.text)}</div>
      </div>
    </div>`).join("") : emptyState("bell", "No notifications", "");
  const dot = $("#bellDot");
  if (dot) dot.classList.toggle("hidden", items.length === 0);
}

function renderAll() {
  // Any missing optional element must never break the shell — otherwise
  // refresh would drop straight back to login.
  const safe = (fn) => { try { fn(); } catch (e) { console.warn('render skipped:', e.message); } };
  safe(applyBrand);
  safe(renderStats);
  safe(renderRecent);
  safe(renderKeys);
  safe(renderPricing);
  safe(renderUsers);
  safe(renderRefs);
  safe(renderDurationSelect);
  safe(renderBrandInputs);
  safe(renderSecurity);
  safe(renderNotifications);
}

function updatePrice() {
  const plan = state.plans.find(p => String(p.id) === $("#genDuration").value) || state.plans[0];
  const devices = Math.max(1, parseInt($("#genDevices").value || "1", 10));
  const count = Math.max(1, parseInt($("#genCount").value || "1", 10));
  const total = (plan.per || 0) * devices * count;
  $("#genPrice").textContent = money(total);
  $("#genBreakdown").textContent = `${plan.label} · ${devices} device${devices > 1 ? "s" : ""} × ${count} key${count > 1 ? "s" : ""}`;
}

/* ------------------------------ navigation ------------------------------ */
function go(page, opts = {}) {
  window.__currentPage = page;
  try { localStorage.setItem("kamlesh_vip_last_page", page); } catch (e) {}
  $$(".page").forEach(p => p.classList.toggle("hidden", p.id !== "page-" + page));
  $$(".nav-link").forEach(b => b.classList.toggle("active", b.dataset.page === page));
  $$("#bottomNav button").forEach(b => b.classList.toggle("active", b.dataset.page === page && !b.hasAttribute("data-goto-generate")));
  closeSidebar();
  if (!opts.noScroll) window.scrollTo({ top: 0, behavior: "smooth" });
  // Keep action buttons/filters/options in sync on every page switch.
  renderAll();
  if (page === "keys") renderKeys();
  if (page === "pricing") renderPricing();
  if (page === "users") renderUsers();
  if (page === "referral") renderRefs();
  if (page === "notifications") renderNotifications();
  if (page === "settings" || page === "owner") renderBrandInputs();
}

function openSidebar() {
  $("#sidebar").classList.add("open");
  $("#scrim").classList.add("show");
}
function closeSidebar() {
  $("#sidebar").classList.remove("open");
  $("#scrim").classList.remove("show");
}

function showShell(name, opts = {}) {
  if (name) state.userName = name;
  scheduleAutoLogout();
  applyBrand();
  $("#bootScreen").classList.add("hidden");
  $("#authScreen").classList.add("hidden");
  $("#shell").classList.remove("hidden");
  renderAll();
  applyRole();
  let page = opts.page || "dashboard";
  try { if (!opts.page) page = localStorage.getItem("kamlesh_vip_last_page") || "dashboard"; } catch (e) {}
  const allowed = ["dashboard","keys","pricing","owner","users","referral","settings","notifications"];
  if (page === "bot") {
    const bi = $("#botChatId");
    if (bi && state.telegramChatId) bi.value = state.telegramChatId;
    const st = $("#botPageStatus");
    if (st && state.telegramChatId) { st.textContent = "Linked · " + state.telegramChatId; st.className = "pill pill-green"; }
  }
  if (!allowed.includes(page)) page = "dashboard";
  // permission guards
  if ((page === "owner" || page === "pricing") && !isOwnerRole()) page = "dashboard";
  if (page === "users" && !canManageUsers()) page = "dashboard";
  if (page === "referral" && !canCreateReferral()) page = "dashboard";
  go(page, { noScroll: true });
}
function showAuth() {
  $("#bootScreen").classList.add("hidden");
  $("#shell").classList.add("hidden");
  $("#authScreen").classList.remove("hidden");
  window.scrollTo(0, 0);
}

/* ------------------------------ toast / modal ------------------------------ */
function toast(msg, type = "ok") {
  const el = document.createElement("div");
  el.className = "toast " + (type === "err" ? "err" : "ok");
  el.innerHTML = `${ic(type === "err" ? "alert" : "check")}<span>${esc(msg)}</span>`;
  $("#toastRoot").appendChild(el);
  setTimeout(() => {
    el.style.transition = "opacity .25s ease, transform .25s ease";
    el.style.opacity = "0";
    el.style.transform = "translateY(8px)";
    setTimeout(() => el.remove(), 260);
  }, 2800);
}

function openModal(html, cls = "") {
  $("#modalRoot").innerHTML = `<div class="modal-overlay" data-overlay><div class="modal ${cls}">${html}</div></div>`;
  document.body.style.overflow = "hidden";
}
function closeModal() {
  $("#modalRoot").innerHTML = "";
  document.body.style.overflow = "";
}
function modalHead(title, icon = "spark", tint = "") {
  return `<div class="modal-head">
    <div class="card-title"><span class="icon-tile ${tint}">${ic(icon)}</span><span class="modal-title">${title}</span></div>
    <button class="icon-btn close" data-close>${ic("close")}</button>
  </div>`;
}
function confirmDialog(title, text, confirmLabel, onConfirm, danger = true) {
  openModal(`
    ${modalHead("Confirm action", "alert", "red")}
    <div class="modal-body">
      <p class="modal-title" style="font-size:0.9375rem">${esc(title)}</p>
      <p class="modal-note" style="margin-top:7px">${text}</p>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" data-close>Cancel</button>
      <button class="btn ${danger ? "btn-danger" : ""}" data-confirm>${confirmLabel}</button>
    </div>`);
  $("[data-confirm]").addEventListener("click", () => {
    closeModal();
    onConfirm();
  });
}

async function copyText(text) {
  try {
    await navigator.clipboard.writeText(text);
    return true;
  } catch (e) {
    try {
      const ta = document.createElement("textarea");
      ta.value = text;
      ta.style.position = "fixed";
      ta.style.opacity = "0";
      document.body.appendChild(ta);
      ta.select();
      document.execCommand("copy");
      ta.remove();
      return true;
    } catch (e2) { return false; }
  }
}
async function copyKey(id) {
  const k = state.keys.find(x => x.id === id);
  if (!k) return;
  const ok = await copyText(k.code);
  toast(ok ? "Key copied to clipboard" : "Copy failed — copy it manually", ok ? "ok" : "err");
}
function downloadText(filename, text) {
  const blob = new Blob([text], { type: "text/plain;charset=utf-8" });
  const a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  setTimeout(() => URL.revokeObjectURL(a.href), 1000);
}

/* ------------------------------ modals ------------------------------ */
function successModal(keys, plan, devices) {
  const codes = keys.map(k => k.code).join("\n");
  openModal(`
    <div class="modal-body" style="padding-top:22px">
      <div class="success-ico">${ic("check")}</div>
      <div class="modal-title center">Successfully Generated!</div>
      <div class="modal-sub center">Keys are ready — copy and share them.</div>
      <div class="meta-grid">
        <div class="meta-box"><span>Number of keys</span><b>${keys.length}</b></div>
        <div class="meta-box"><span>Admin username</span><b>${esc(state.userName)}</b></div>
        <div class="meta-box"><span>Duration</span><b>${esc(plan.label)}</b></div>
        <div class="meta-box"><span>Available for</span><b>${devices} Device${devices > 1 ? "s" : ""}</b></div>
      </div>
      <div class="key-reveal">${codes.split("\n").map(esc).join("<br>")}</div>
      <div class="note-strip">${ic("clock")}<span>Duration starts when the key is first used. Each key locks to ${devices} device${devices > 1 ? "s" : ""}.</span></div>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" id="dlKeys">${ic("download")} Download</button>
      <button class="btn btn-soft" id="copyKeys">${ic("copy")} Copy</button>
      <button class="btn" data-close>Done</button>
    </div>`);
  $("#copyKeys").addEventListener("click", async () => {
    const ok = await copyText(codes);
    toast(ok ? "Key copied" : "Copy failed", ok ? "ok" : "err");
  });
  $("#dlKeys").addEventListener("click", () => {
    downloadText("kamlesh-keys.txt", `KAMLESH VIP PANEL — generated keys\n${new Date().toLocaleString()}\n\n${codes}\n`);
    toast("Keys file downloaded");
  });
}

function editKeyModal(id) {
  const k = state.keys.find(x => x.id === id);
  if (!k) return;
  openModal(`
    ${modalHead("Edit Key", "edit", "green")}
    <div class="modal-body">
      <p class="modal-note">${esc(k.code)} · ${esc(k.game)}</p>
      <div class="form-grid" style="margin-top:12px">
        <label class="field"><span>Max devices</span><input class="input" id="ekDevices" type="number" min="1" value="${k.max}"></label>
        <label class="field"><span>Duration (hours)</span><input class="input" id="ekHours" type="number" min="1" value="${k.hours || 24}"></label>
        <label class="field span-2"><span>Expire time (h:i AM/PM d/m/y)</span><input class="input" id="ekExpiry" value="${esc(k.expiry && k.expiry !== "Not Started" ? k.expiry : "")}" placeholder="12:45 PM 20/12/26"></label>
      </div>
      <div class="time-preview" id="ekPreview"></div>
      <div class="note-strip" style="margin-top:12px">${ic("clock")}<span>Devices aur timing dono badal sakte ho. Expire time khali chhodo to duration ke hisaab se set hoga.</span></div>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" data-close>Cancel</button>
      <button class="btn" id="doEditKey">${ic("check")} Save Key</button>
    </div>`);
  function preview() {
    const h = Math.max(1, parseInt($("#ekHours").value || "24", 10));
    const sec = h * 3600;
    const when = new Date(Date.now() + sec * 1000);
    const pad = (n) => String(n).padStart(2, '0');
    const h24 = when.getHours();
    const ampm = h24 >= 12 ? 'PM' : 'AM';
    const h12 = pad(h24 % 12 || 12);
    const nice = h12 + ':' + pad(when.getMinutes()) + ' ' + ampm + ' ' + pad(when.getDate()) + '/' + pad(when.getMonth() + 1) + '/' + String(when.getFullYear()).slice(-2);
    const el = $("#ekPreview");
    if (el) el.innerHTML = '⏱ <b>' + h + ' hours / ' + sec.toLocaleString('en-US') + ' seconds</b> baad expire hoga.<br>🕒 Default expire: <b>' + nice + '</b>';
  }
  $("#ekHours").addEventListener("input", preview);
  preview();
  $("#doEditKey").addEventListener("click", async () => {
    try {
      const data = await api("/keys/edit", { method: "POST", body: {
        code: k.code,
        devices: Math.max(1, parseInt($("#ekDevices").value || "1", 10)),
        hours: Math.max(1, parseInt($("#ekHours").value || "24", 10)),
        expiry: $("#ekExpiry").value.trim()
      }});
      closeModal();
      const boot = await api("/bootstrap");
      applyServerState(boot);
      renderAll();
      toast("Key update ho gayi");
    } catch (err) { toast(err.message || "Edit failed", "err"); }
  });
}
function editUserModal(userId) {
  const u = state.users.find(x => x.id === userId);
  if (!u) return;
  const saldoVal = String(u.saldo).replace(/[^0-9]/g, "");
  // Same full form as the original "Edit User Account" screen.
  openModal(`
    ${modalHead("Edit User Account", "users", "blue")}
    <div class="modal-body">
      <div class="modal-note">User: ${esc(u.name || u.username)}</div>
      <div class="form-grid" style="margin-top:12px">
        <label class="field"><span>Username</span><input class="input" id="euUsername" value="${esc(u.username)}"></label>
        <label class="field"><span>Full Name</span><input class="input" id="euName" value="${esc(u.name)}"></label>
        <label class="field"><span>User Role</span><select class="input" id="euRole">
          <option value="">&mdash; Select Role &mdash;</option>
          <option value="Admin" ${u.role === "Admin" ? "selected" : ""}>Admin</option>
          <option value="Reseller" ${u.role === "Reseller" ? "selected" : ""}>Reseller</option>
          <option value="Owner" ${u.role === "Owner" ? "selected" : ""}>Owner</option>
        </select></label>
        <label class="field"><span>Account Status</span><select class="input" id="euStatus">
          <option value="">&mdash; Select Status &mdash;</option>
          <option value="banned" ${u.status === "Banned" ? "selected" : ""}>Banned/Block</option>
          <option value="active" ${u.status === "Active" ? "selected" : ""}>Active</option>
          <option value="expired" ${u.status === "Expired" ? "selected" : ""}>Expired</option>
        </select></label>
        <label class="field"><span>Saldo Balance</span><input class="input" type="number" id="euSaldo" value="${esc(saldoVal)}"></label>
        <label class="field"><span>Uplink</span><input class="input" id="euUplink" value="${esc(u.uplink || "")}"></label>
        <label class="field"><span>Expiration</span><input class="input" id="euExpiration" value="${esc(u.expiration_date || "")}"></label>
        <label class="field"><span>Email</span><input class="input" id="euEmail" value="${esc(u.email || "")}"></label>
        <label class="field"><span>Telegram Chat ID</span><input class="input" id="euChatId" value="${esc(u.telegramChatId || "")}" placeholder="Telegram Chat ID"></label>
        <label class="field"><span>Telegram Username</span><input class="input" id="euTgUsername" value="${esc(u.tgUsername || "")}" placeholder="@username"></label>
      </div>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" data-close>Cancel</button>
      <button class="btn" id="doEditUser">Update Account Information</button>
    </div>`);
  $("#doEditUser").addEventListener("click", async () => {
    try {
      const role = $("#euRole").value;
      const status = $("#euStatus").value;
      if (!role) { toast("Select a role", "err"); return; }
      if (!status) { toast("Select account status", "err"); return; }
      const body = {
        username: $("#euUsername").value.trim(),
        name: $("#euName").value.trim(),
        role,
        status,
        saldo: $("#euSaldo").value.trim(),
        uplink: $("#euUplink").value.trim(),
        expiration_date: $("#euExpiration").value.trim(),
        email: $("#euEmail").value.trim(),
        telegramChatId: $("#euChatId").value.trim(),
        tgUsername: $("#euTgUsername").value.trim(),
      };
      const data = await api(`/users/${userId}`, { method: "PATCH", body });
      Object.assign(u, data.user);
      closeModal();
      renderUsers();
      toast(`Successfully updated ${u.name}.`);
    } catch (err) {
      toast(err.message || "Update failed", "err");
    }
  });
}

function creditsModal(userId) {
  if ((state.role || "owner") !== "owner") {
    toast("Owner access required", "err");
    return;
  }
  const targets = state.users.filter(u => u.role !== "Owner");
  if (!targets.length) {
    toast("Create a user first", "err");
    return;
  }
  const selected = targets.some(u => u.id === userId) ? userId : targets[0].id;
  const options = targets.map(u => `<option value="${u.id}" ${u.id === selected ? "selected" : ""}>${esc(u.name)} — ${money(u.saldo)}</option>`).join("");
  openModal(`
    ${modalHead("Add Credits", "wallet", "green")}
    <div class="modal-body">
      <p class="modal-note">Add credits to a user's wallet. The user can spend them on key generation.</p>
      <label class="field" style="margin-top:13px">
        <span>User</span>
        <select class="select" id="creditUser">${options}</select>
      </label>
      <label class="field" style="margin-top:10px">
        <span>Amount (USD)</span>
        <input class="input" id="creditAmt" type="number" min="1" value="100">
      </label>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" data-close>Cancel</button>
      <button class="btn" id="doCredit">${ic("plus")} Add Credits</button>
    </div>`);
  $("#doCredit").addEventListener("click", async () => {
    const uid = Number($("#creditUser").value);
    const amt = Math.max(0, parseInt($("#creditAmt").value || "0", 10));
    const user = state.users.find(x => x.id === uid);
    if (!user || amt <= 0) { toast("Enter a valid amount", "err"); return; }
    const btn = $("#doCredit");
    btn.disabled = true;
    try {
      await api(`/users/${uid}/credits`, { method: "POST", body: { amount: amt } });
      closeModal();
      await refreshFromServer();
      toast(money(amt) + " added to " + user.name);
    } catch (err) {
      toast(err.message, "err");
      btn.disabled = false;
    }
  });
}

function addUserModal() {
  openModal(`
    ${modalHead("Add User", "users")}
    <div class="modal-body">
      <div class="form-grid">
        <label class="field span-2"><span>Username</span><input class="input" id="nuName" placeholder="e.g. rahul02"></label>
        <label class="field span-2"><span>Password</span><input class="input" id="nuPass" type="text" placeholder="At least 6 characters"></label>
        <label class="field"><span>Role</span>
          <select class="select" id="nuRole"><option>Reseller</option><option>Admin</option><option>Owner</option></select>
        </label>
        <label class="field"><span>Starting balance</span><input class="input" id="nuSaldo" type="number" min="0" value="0"></label>
      </div>
      <p class="modal-note" style="margin-top:12px">The user must log in with this username and password. Note the password now.</p>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" data-close>Cancel</button>
      <button class="btn" id="doUser">${ic("plus")} Create User</button>
    </div>`);
  $("#doUser").addEventListener("click", async () => {
    const name = $("#nuName").value.trim();
    const password = $("#nuPass").value;
    if (!/^[a-zA-Z0-9_]{4,25}$/.test(name)) { toast("Username 4-25 characters, letters/numbers/_", "err"); return; }
    if (password.length < 6) { toast("Password must be at least 6 characters", "err"); return; }
    if (state.users.some(u => u.name.toLowerCase() === name.toLowerCase())) { toast("Username already exists", "err"); return; }
    const btn = $("#doUser");
    btn.disabled = true;
    try {
      const data = await api("/users", {
        method: "POST",
        body: {
          username: name,
          password,
          role: $("#nuRole").value,
          saldo: Math.max(0, parseInt($("#nuSaldo").value || "0", 10))
        }
      });
      state.users.unshift(data.user);
      save(); renderAll(); closeModal();
      toast("User created — remember the password");
    } catch (err) {
      toast(err.message, "err");
    } finally {
      btn.disabled = false;
    }
  });
}

function batchExtendModal() {
  openModal(`
    ${modalHead("Saari keys extend karein", "clock", "green")}
    <div class="modal-body">
      <p class="modal-note">Jitne ghante likhoge wo sab unused aur active keys me add ho jayenge.</p>
      <label class="field" style="margin-top:13px">
        <span>Ghante add karein</span>
        <input class="input" id="batchHours" type="number" min="1" value="24">
      </label>
    </div>
    <div class="modal-foot">
      <button class="btn btn-ghost" data-close>Cancel</button>
      <button class="btn" id="doBatch">${ic("check")} Sab extend karein</button>
    </div>`);
  $("#doBatch").addEventListener("click", async () => {
    const hours = Math.max(1, parseInt($("#batchHours").value || "24", 10));
    try {
      const data = await api("/owner/action", { method: "POST", body: { action: "batch-extend", hours } });
      closeModal();
      const boot = await api("/bootstrap");
      applyServerState(boot);
      renderAll();
      toast(`${data.affected} keys ${hours}h extend ho gayin`);
    } catch (err) {
      toast(err.message || "Extend fail", "err");
    }
  });
}

/* ------------------------------ actions ------------------------------ */
async function generateKeys(e) {
  e.preventDefault();
  const plan = state.plans.find(p => String(p.id) === $("#genDuration").value);
  if (!plan) { toast("Select a duration", "err"); return; }
  const game = $("#genGame").value || "PUBG";
  const devices = Math.max(1, parseInt($("#genDevices").value || "1", 10));
  const count = Math.max(1, parseInt($("#genCount").value || "1", 10));
  const custom = ($("#genCustom").value || "").trim();
  const btn = e.target.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  try {
    // Save to the OLD database through the V2 API.
    const data = await api("/keys/generate", {
      method: "POST",
      body: { duration: plan.hours || plan.duration, devices, count, game, custom }
    });
    const codes = (data && data.keys) || [];
    const newKeys = codes.map((code, i) => ({
      id: 'k' + Date.now() + i,
      code,
      game,
      planLabel: plan.label || plan.title,
      devices: 0,
      max: devices,
      status: "unused",
      created: "Just now"
    }));
    state.keys.unshift(...newKeys);
    save(); renderAll();
    successModal(newKeys, plan, devices);
    toast(`${newKeys.length} key${newKeys.length > 1 ? "s" : ""} generated`);
  } catch (err) {
    toast(err.message || "Generate failed", "err");
  } finally {
    if (btn) btn.disabled = false;
  }
}

function exportCsv() {
  const rows = [["Key", "Game", "Duration", "Devices", "Max Devices", "Status", "Created"]];
  state.keys.forEach(k => rows.push([k.code, k.game, k.planLabel, k.devices, k.max, k.status, k.created]));
  const csv = rows.map(r => r.map(v => `"${String(v).replace(/"/g, '""')}"`).join(",")).join("\n");
  const blob = new Blob([csv], { type: "text/csv;charset=utf-8" });
  const a = document.createElement("a");
  a.href = URL.createObjectURL(blob);
  a.download = "kamlesh-keys.csv";
  document.body.appendChild(a); a.click(); a.remove();
  setTimeout(() => URL.revokeObjectURL(a.href), 1000);
  toast("CSV exported");
}

async function ownerBulk(action, title, desc, okLabel, extra = {}) {
  confirmDialog(title, desc, okLabel, async () => {
    try {
      const data = await api("/owner/action", { method: "POST", body: { action, ...extra } });
      toast(`${data.affected} par kaam ho gaya`);
      // Refresh full state from the old DB.
      const boot = await api("/bootstrap");
      applyServerState(boot);
      renderAll();
    } catch (err) {
      toast(err.message || "Fail ho gaya", "err");
    }
  });
}

function handleAction(action) {
  if (action === "purge-expired") {
    ownerBulk("purge-expired", "Expired keys delete karein?", "Saari expire hui keys permanently delete ho jayengi.", "OK");
  }
  if (action === "purge-unused") {
    ownerBulk("purge-unused", "Unused keys delete karein?", "Jin keys par kisi ne device use nahi kiya, wo delete ho jayengi.", "OK");
  }
  if (action === "reset-devices") {
    ownerBulk("reset-devices", "Saare devices reset karein?", "Har key par registered devices 0 ho jayenge.", "OK");
  }
  if (action === "batch-extend") batchExtendModal();
  if (action === "broadcast") {
    go("owner");
    setTimeout(() => {
      $("#announceText").focus();
      $("#announceText").scrollIntoView({ behavior: "smooth", block: "center" });
    }, 200);
    toast("Broadcast editor tayyar hai");
  }
  if (action === "export") exportCsv();
  if (action === "delete-all-keys") {
    ownerBulk("delete-all-keys", "Saari keys delete karein?", "Saari keys permanently delete ho jayengi. Ye wapas nahi aa sakti.", "OK", { confirm: "DELETE ALL" });
  }
  if (action === "reset-demo") {
    refreshFromServer()
      .then(() => toast("Fresh data loaded from server"))
      .catch(err => toast(err.message, "err"));
  }
}

function handleKeyAction(act, id) {
  if (act === "copy-key") copyKey(id);
  if (act === "edit-key") editKeyModal(id);
  if (act === "delete-key") {
    const k = state.keys.find(x => x.id === id);
    if (!k) return;
    if (!isMainOwner() && !(k.status === "unused" && Number(k.devices || 0) === 0)) {
      toast("Sirf apni unused key delete kar sakte ho", "err");
      return;
    }
    confirmDialog("Delete key?", `${esc(k.code)} will be permanently deleted.`, "OK", async () => {
      try {
        await api("/keys/delete", { method: "POST", body: { code: k.code } });
        state.keys = state.keys.filter(x => x.id !== id);
        save(); renderAll(); toast("Key deleted from panel & DB");
      } catch (err) {
        toast(err.message || "Delete failed", "err");
      }
    });
  }
}

function handleUserAction(act, id) {
  const u = state.users.find(x => x.id === id);
  if (!u) return;
  if (act === "add-credits") {
    creditsModal(id);
    return;
  }
  if (act === "edit-user") {
    editUserModal(id);
    return;
  }
  if (act === "ban-user") {
    const nextStatus = u.status === "Banned" ? 1 : 0;
    api(`/users/${id}`, { method: "PATCH", body: { status: nextStatus } })
      .then(data => {
        u.status = data.user.status;
        renderUsers();
        toast(`${u.name} ${u.status === "Banned" ? "banned" : "unbanned"}`);
      })
      .catch(err => toast(err.message, "err"));
  }
  if (act === "del-user") {
    confirmDialog("Delete user?", `${u.name} aur uski saari keys permanently delete ho jayengi.`, "Delete", async () => {
      try {
        await api(`/users/${id}`, { method: "DELETE" });
        state.users = state.users.filter(x => x.id !== id);
        state.keys = state.keys.filter(k => k.registrator !== u.username);
        renderAll(); toast(`${u.name} deleted`);
      } catch (err) { toast(err.message || "Delete failed", "err"); }
    });
  }
  if (act === "make-owner") {
    confirmDialog("Make owner?", `${u.name} will get full owner access.`, "Make Owner", () => {
      api(`/users/${id}`, { method: "PATCH", body: { role: "Owner" } })
        .then(data => {
          u.role = data.user.role;
          renderUsers();
          toast(`${u.name} is now an Owner`);
        })
        .catch(err => toast(err.message, "err"));
    }, false);
  }
}

/* ------------------------------ events ------------------------------ */
document.addEventListener("click", (e) => {
  const closeBtn = e.target.closest("[data-close]");
  if (closeBtn) { closeModal(); return; }
  if (e.target.matches("[data-overlay]")) { closeModal(); return; }

  if (e.target.closest("#togglePass")) {
    const pw = $("#loginPassword");
    const btn = $("#togglePass");
    if (pw && btn) {
      const show = pw.type === "password";
      pw.type = show ? "text" : "password";
      btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
      btn.innerHTML = `<svg class="i"><use href="#i-${show ? "eye-off" : "eye"}"/></svg>`;
    }
    return;
  }

  const authTab = e.target.closest("[data-auth-tab]");
  if (authTab) {
    const tab = authTab.dataset.authTab;
    $$("[data-auth-tab]").forEach(b => b.classList.toggle("active", b === authTab));
    $("#loginForm").classList.toggle("hidden", tab !== "login");
    $("#signupForm").classList.toggle("hidden", tab !== "signup");
    $("#authTitle").textContent = tab === "login" ? "Welcome back" : "Create account";
    $("#authSub").textContent = tab === "login" ? "Sign in to manage your licence panel." : "Create an account and join the panel.";
    return;
  }

  const toastEl = e.target.closest("[data-toast]");
  if (toastEl) { toast(toastEl.dataset.toast, "err"); return; }

  const gotoGen = e.target.closest("[data-goto-generate]");
  if (gotoGen) {
    go("dashboard");
    setTimeout(() => {
      const card = $("#generateCard");
      card.scrollIntoView({ behavior: "smooth", block: "center" });
      card.classList.remove("ring-flash");
      void card.offsetWidth;
      card.classList.add("ring-flash");
    }, 180);
    return;
  }

  const bgSwatch = e.target.closest("#bgSwatches .swatch");
  if (bgSwatch) {
    setAppearance({ bg: bgSwatch.dataset.bg });
    toast("Background colour badal gaya");
    return;
  }
  const swatch = e.target.closest("#accentSwatches .swatch");
  if (swatch) {
    setAppearance({ accent: swatch.dataset.accent });
    toast("Accent colour badal gaya");
    return;
  }

  if (e.target && e.target.id === "sizeSelect") {
    setAppearance({ size: e.target.value });
    toast("Text size: " + (e.target.selectedOptions[0]?.textContent || e.target.value));
    return;
  }

  if (e.target.closest("#resetAppearanceBtn")) {
    setAppearance({ ...defaultAppearance });
    toast("Default look restored");
    return;
  }

  if (e.target.closest("#previewBtn")) {
    toast("Live preview — settings applied");
    return;
  }

  const navBtn = e.target.closest("[data-page]");
  if (navBtn) { go(navBtn.dataset.page); return; }

  const actionBtn = e.target.closest("[data-action]");
  if (actionBtn) { handleAction(actionBtn.dataset.action); return; }

  const keyBtn = e.target.closest("[data-act]");
  if (keyBtn) {
    const act = keyBtn.dataset.act;
    const rawId = keyBtn.dataset.id;
    const id = Number(rawId);
    if (["copy-key", "edit-key", "delete-key"].includes(act)) handleKeyAction(act, rawId);
    else if (["ban-user", "make-owner", "edit-user"].includes(act)) handleUserAction(act, Number(rawId));
    else if (act === "copy-ref") {
      const r = state.refs.find(x => x.id === id);
      if (r) copyText(r.code).then(ok => toast(ok ? "Referral code copied" : "Copy failed", ok ? "ok" : "err"));
    }
    else if (act === "del-plan") {
      if (state.plans.length <= 1) { toast("At least one plan is required", "err"); return; }
      const p = state.plans.find(x => String(x.id) === String(id));
      const timedLeft = state.plans.filter(x => String(x.id) !== String(id) && Number(x.hours || x.duration || 0) > 0);
      if (!timedLeft.length) { toast("Kam az kam ek timed (non-lifetime) plan rakho", "err"); return; }
      confirmDialog("Remove plan?", `${p ? esc(p.label) : "Plan"} will be removed from pricing.`, "Remove", () => {
        state.plans = state.plans.filter(x => String(x.id) !== String(id));
        saveNow(); renderAll(); toast("Plan removed");
      });
    }
    return;
  }

  const chip = e.target.closest("#keyFilters .chip");
  if (chip) { keyFilter = chip.dataset.filter; renderKeys(); return; }

  if (e.target.closest("#menuBtn")) { openSidebar(); return; }
  if (e.target.closest("#scrim")) { closeSidebar(); return; }
  if (e.target.closest("#dashBannerClose")) {
    state.bannerHidden = true;
    save(); renderBrandInputs();
    toast("Announcement hidden");
    return;
  }

  if (e.target.closest("#avatarBtn")) { go("settings"); return; }
  if (e.target.closest("#logoutBtn") || e.target.closest("#logoutBtn2")) { logout(); return; }


  if (e.target.closest("#exportCsvBtn")) { exportCsv(); return; }
  if (e.target.closest("#addUserBtn")) { if (!isOwnerRole()) { toast("Owner access required","err"); return; } addUserModal(); return; }
  if (e.target.closest("#addPlanBtn")) {
    const hrs = 24;
    state.plans.push({ id: String(Date.now()), hours: hrs, duration: hrs, title: "New Plan", label: "New Plan", tag: "", per: 100, price: 100, total: 100 });
    saveNow(); renderPricing(); toast("Plan added — edit the details");
    return;
  }
  if (e.target.closest("#savePricingBtn")) { savePricing(); return; }
  if (e.target.closest("#savePanelBtn")) {
    state.maint = $("#maintToggle").checked;
    state.floatOn = $("#floatToggle").checked;
    state.safe = $("#safeToggle").checked;
    state.floatText = $("#setFloat").value.trim();
    save(); toast("Panel controls saved");
    return;
  }
});

document.addEventListener("input", (e) => {
  if (e.target.id === "genDevices" || e.target.id === "genCount" || e.target.id === "genDuration") updatePrice();
  if (e.target.id === "keySearch") { keySearch = e.target.value; renderKeys(); }
  if (e.target.id === "userSearch") { userSearch = e.target.value; renderUsers(); }
  if (e.target.id === "accentColor") setAppearance({ accent: e.target.value });
  if (e.target.id === "bgColor") setAppearance({ bg: e.target.value });
  if (e.target.id === "setLogo") {
    const raw = e.target.value.slice(0, 4);
    e.target.value = raw;
    state.appearance = { ...appearance(), logo: raw.trim() || "K" };
    $$(".logo, .preview-logo").forEach(el => { el.textContent = raw.trim() || "K"; });
  }
  if (e.target.id === "brandInput" || e.target.id === "setBrand") {
    const pb = $("#previewBrand");
    if (pb) pb.textContent = e.target.value || "KAMLESH";
  }
  if (e.target.id === "taglineInput" || e.target.id === "setTagline") {
    const pt = $("#previewTag");
    if (pt) pt.textContent = e.target.value || "VIP PANEL";
  }
});

$("#loginForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const username = (fd.get("username") || "").toString().trim();
  const password = (fd.get("password") || "").toString();
  const btn = e.target.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  try {
    const data = await api("/auth/login", { method: "POST", body: { username, password } });
    saveAuth(data.token);
    const boot = await api("/bootstrap");
    applyServerState(boot);
    showShell();
    toast("Welcome back, " + state.userName);
  } catch (err) {
    toast(err.message, "err");
  } finally {
    if (btn) btn.disabled = false;
  }
});

$("#signupForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const username = (fd.get("username") || "").toString().trim();
  const email = (fd.get("email") || "").toString().trim();
  const password = (fd.get("password") || "").toString();
  const referral = (fd.get("referral") || "").toString().trim();
  const chatId = (fd.get("chat_id") || "").toString().trim();
  const tgUsername = (fd.get("tg_username") || "").toString().trim();
  const btn = e.target.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  try {
    const data = await api("/auth/register", { method: "POST", body: { username, email, password, referral, chat_id: chatId, tg_username: tgUsername } });
    saveAuth(data.token);
    const boot = await api("/bootstrap");
    applyServerState(boot);
    showShell();
    toast("Account created · referral " + referral + " applied");
  } catch (err) {
    toast(err.message, "err");
  } finally {
    if (btn) btn.disabled = false;
  }
});

$("#genForm").addEventListener("submit", generateKeys);

$("#announceForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  state.announcement.text = $("#announceText").value;
  state.announcement.style = $("#announceStyle").value;
  state.announcement.active = $("#announceActive").value === "1";
  state.bannerHidden = false;
  await saveNow(); renderBrandInputs();
  toast("Announcement updated for all users");
});

$("#brandForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const b = $("#brandInput").value.trim() || "KAMLESH";
  state.brand = b;
  state.tagline = $("#taglineInput").value.trim() || "VIP PANEL";
  await saveNow(); applyBrand();
  toast("Header brand name updated successfully!");
});

$("#appearanceForm").addEventListener("submit", (e) => {
  e.preventDefault();
  const logo = ($("#setLogo").value || "K").trim().slice(0, 4) || "K";
  state.appearance = {
    ...appearance(),
    logo,
    font: $("#setFont").value || "serif",
    bg: $("#bgColor").value || appearance().bg || "#f4f8ff",
    accent: $("#accentColor").value || appearance().accent,
    size: $("#sizeSelect").value || "normal",
  };
  save();
  applyBrand();
  syncAppearanceControls();
  toast("Appearance saved successfully");
});

$("#settingsForm").addEventListener("submit", (e) => {
  e.preventDefault();
  state.brand = $("#setBrand").value.trim() || "KAMLESH";
  state.tagline = $("#setTagline").value.trim() || "VIP PANEL";
  state.contact = $("#setContact").value.trim();
  state.mod = $("#setMod").value.trim();
  save(); applyBrand(); renderBrandInputs();
  toast("Settings saved successfully");
});

// Own username / full name edit (same old DB).
$("#saveProfileBtn").addEventListener("click", async () => {
  const username = ($("#secUsername").value || "").trim();
  const name = ($("#secFullname").value || "").trim();
  if (!username) { toast("Username required", "err"); return; }
  const me = state.users.find(u => u.username === state.username || u.name === state.userName);
  if (!me) { toast("Account not found", "err"); return; }
  try {
    const data = await api(`/users/${me.id}`, { method: "PATCH", body: { username, name } });
    Object.assign(me, data.user);
    state.username = username;
    state.userName = name;
    renderSecurity();
    toast("Profile updated");
  } catch (err) {
    toast(err.message || "Update failed", "err");
  }
});

$("#passwordForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const current = $("#pwCurrent").value;
  const next = $("#pwNew").value;
  const confirm = $("#pwConfirm").value;
  if (next.length < 6) { toast("New password must be at least 6 characters", "err"); return; }
  if (next !== confirm) { toast("Passwords do not match", "err"); return; }
  const btn = e.target.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  try {
    const data = await api("/auth/password", { method: "POST", body: { current, new: next } });
    saveAuth(data.token);
    e.target.reset();
    toast("Password updated — remember the new password");
  } catch (err) {
    toast(err.message, "err");
  } finally {
    if (btn) btn.disabled = false;
  }
});

$("#refForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type="submit"]');
  if (btn) btn.disabled = true;
  const saldo = Math.max(0, parseInt($("#refSaldo").value || "0", 10));
  const days = Math.max(1, parseInt($("#refDays").value || "30", 10));
  const levelText = $("#refLevel").value;
  const level = levelText === "Owner" ? 1 : levelText === "Admin" ? 2 : 3;
  try {
    // Code DB me save hota hai — local state me nahi, warna refresh par gayab ho jata tha.
    const data = await api("/referral/create", { method: "POST", body: { saldo, days, level } });
    await refreshFromServer(); // DB se fresh refs lo, reload ke baad bhi dikhein
    toast("Referral " + data.code + " created");
  } catch (err) {
    toast(err.message || "Create failed", "err");
  } finally {
    if (btn) btn.disabled = false;
  }
});

$("#currencySel").addEventListener("change", (e) => {
  state.currency = e.target.value;
  save(); renderAll();
  toast("Currency set to " + state.currency);
});

$("#maintToggle").addEventListener("change", (e) => {
  state.maint = e.target.checked;
  save();
  toast(state.maint ? "Maintenance mode ON" : "Maintenance mode OFF");
});
$("#floatToggle").addEventListener("change", (e) => { state.floatOn = e.target.checked; save(); toast("Floating text " + (state.floatOn ? "enabled" : "disabled")); });
$("#safeToggle").addEventListener("change", (e) => { state.safe = e.target.checked; save(); toast("Safe mode " + (state.safe ? "enabled" : "disabled")); });

function savePricing() {
  $$("#pricingList .plan-row").forEach(row => {
    const id = String(row.dataset.plan);
    const plan = state.plans.find(p => String(p.id) === id);
    if (!plan) return;
    plan.label = $('[data-field="label"]', row).value.trim() || plan.label;
    const hrsEl = $('[data-field="hours"]', row);
    if (hrsEl) {
      plan.hours = Math.max(1, parseInt(hrsEl.value || "24", 10));
      plan.duration = plan.hours;
      plan.title = plan.label;
    }
    plan.tag = $('[data-field="tag"]', row).value.trim();
    plan.per = Math.max(0, parseInt($('[data-field="per"]', row).value || "0", 10));
    plan.price = plan.per;
    const total = $('[data-field="total"]', row);
    if (total) total.value = plan.per;
  });
  saveNow(); renderAll();
  toast("Key pricing updated successfully!");
}

// Auth screen logo / Telegram button are direct <a href> links to the bot.

// Telegram FAB + sidebar Bot button -> open dedicated Bot page.
function openTelegramPage(e) {
  if (e) e.preventDefault();
  try { go("bot"); } catch (err) { console.warn('bot page:', err); }
  setTimeout(() => {
    const input = $("#botChatId");
    if (input) {
      if (state.telegramChatId) input.value = state.telegramChatId;
      input.focus();
    }
  }, 120);
}
if ($("#tgFab")) $("#tgFab").addEventListener("click", openTelegramPage);
if ($("#botNavBtn")) $("#botNavBtn").addEventListener("click", openTelegramPage);
if ($("#botPageForm")) $("#botPageForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  const chatId = ($("#botChatId").value || "").trim();
  if (!/^[0-9]{5,20}$/.test(chatId)) { toast("Valid Chat ID daalo", "err"); return; }
  try {
    const res = await api("/telegram/link", { method: "POST", body: { chatId } });
    const linked = (res && res.chatId) ? String(res.chatId) : chatId;
    state.telegramChatId = linked;
    save();
    const st = $("#botPageStatus");
    if (st) { st.textContent = "Linked · " + linked; st.className = "pill pill-green"; }
    toast("Telegram linked — ab bot use kar sakte ho");
  } catch (err) { toast(err.message || "Link failed", "err"); }
});

/* ------------------------------ boot ------------------------------ */
// Auto logout after 30 minutes from login (like the old panel).
function scheduleAutoLogout() {
  let at = 0;
  try { at = Number(localStorage.getItem(LOGIN_AT_KEY) || 0); } catch (e) { at = 0; }
  if (!at) return;
  const remaining = SESSION_MS - (Date.now() - at);
  if (remaining <= 0) { logout(); return; }
  setTimeout(() => {
    try {
      const nowAt = Number(localStorage.getItem(LOGIN_AT_KEY) || 0);
      if (nowAt && Date.now() - nowAt >= SESSION_MS) logout();
    } catch (e) { /* ignore */ }
  }, remaining + 500);
}

(function init() {
  const today = new Date().toLocaleDateString("en-GB", { weekday: "long", day: "numeric", month: "short", year: "numeric" });
  $("#todayLine").textContent = "";
  applyBrand();
  renderDurationSelect();
  updatePrice();
  renderAll();

  if (authToken) {
    api("/bootstrap")
      .then(data => {
        applyServerState(data);
        showShell();
      })
      .catch(() => {
        // Network hiccup must not log the user out on refresh.
        try { showShell(); } catch (e) { showAuth(); }
      });
  } else {
    showAuth();
  }
})();

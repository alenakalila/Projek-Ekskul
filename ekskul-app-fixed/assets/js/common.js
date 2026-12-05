// Script JavaScript Umum
const B = window.BOOT;
const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
const esc = (value) =>
  String(value ?? "").replace(
    /[&<>"']/g,
    (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c],
  );
const EKSKUL = B.courses,
  MATERI = B.materials,
  TUGAS = B.tasks,
  PENGUMUMAN = B.announcements;
const me = () => B.user;
const ekById = (id) => EKSKUL.find((e) => e.id === id || e.dbid === Number(id));
const myRegistration = () => B.registration;
const isReg = (id) => ["diterima", "mengajukan_keluar"].includes(B.registration?.status) && B.registration.ek === id;
const myEkskul = () => (["diterima", "mengajukan_keluar"].includes(B.registration?.status) ? ekById(B.registration.ek) : null);
const canJoin = () => !B.registration || ["ditolak", "dibatalkan", "keluar"].includes(B.registration.status);
const ownCourses = () => EKSKUL.filter((e) => e.pembina_ids.includes(Number(B.user?.id)));
const ic = (name) => `<svg class="ico" aria-hidden="true"><use href="#i-${name}"/></svg>`;
const initials = (name) =>
  String(name || "")
    .split(/\s+/)
    .slice(0, 2)
    .map((x) => x[0])
    .join("")
    .toUpperCase();
const fmt = (value, options = { day: "numeric", month: "short", year: "numeric" }) =>
  new Date(String(value).replace(" ", "T")).toLocaleDateString("id-ID", options);
const time = (value) =>
  new Date(String(value).replace(" ", "T")).toLocaleTimeString("id-ID", {
    hour: "2-digit",
    minute: "2-digit",
  });
const katLabel = (key) => (key === "LKS" ? "LKS SMK" : key);
const thumb = (e) =>
  `<span class="thumb" style="background-image:url('${esc(e.foto)}')" role="img" aria-label="${esc(e.n)}"></span>`;
const slot = (key, options = {}) =>
  `<div class="photo ${options.cls || ""}" data-slot="${esc(key)}"></div>`;
const stat = (icon, label, value, tone = "tech") =>
  `<div class="stat glass"><span class="ic ${tone}">${ic(icon)}</span><div><b>${esc(value)}</b><small>${esc(label)}</small></div></div>`;
const emptyState = (icon, title, body, button = "") =>
  `<div class="empty"><span class="ic tech">${ic(icon)}</span><b>${esc(title)}</b><p>${esc(body)}</p>${button}</div>`;
const paragraphs = (value) =>
  String(value || "")
    .split(/\n+/)
    .map((p) => `<p>${esc(p)}</p>`)
    .join("");
const courseOptions = (own = false) =>
  (own ? ownCourses() : EKSKUL)
    .map((e) => `<option value="${e.dbid}">${esc(e.n)}</option>`)
    .join("");
const statusPill = (value) =>
  `<span class="pill ${["diterima", "terbit"].includes(value) ? "ok" : ["menunggu", "mengajukan_keluar"].includes(value) ? "warn" : ["ditolak", "keluar", "dibatalkan"].includes(value) ? "bad" : ""}">${esc(String(value || "").replace("_", " "))}</span>`;
const submissionFor = (id) => B.submissions.find((s) => Number(s.tugas_id) === Number(id));
function attendanceStats() {
  const records = B.attendance.filter((a) => a.diverifikasi_oleh && a.diverifikasi_pada);
  const out = { Hadir: 0, Izin: 0, Sakit: 0, Alpa: 0, total: records.length, pct: 0 };
  records.forEach((a) => out[a.status]++);
  out.pct = out.total ? Math.round((out.Hadir / out.total) * 100) : 0;
  return out;
}
let toastTimer;
function toast(message) {
  const box = $("#toast");
  if (!box) {
    alert(message);
    return;
  }
  box.textContent = message;
  box.classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => box.classList.remove("show"), 4500);
}
async function request(endpoint, data, flash = false) {
  const options = {
    method: "POST",
    headers: { "X-CSRF-Token": B.csrf, "X-Flash-Message": flash ? "1" : "0" },
    credentials: "same-origin",
  };
  if (data instanceof FormData) options.body = data;
  else {
    options.headers["Content-Type"] = "application/json";
    options.body = JSON.stringify(data);
  }
  const response = await fetch(B.base + "/api/" + endpoint + ".php", options);
  let result;
  try {
    result = await response.json();
  } catch {
    throw new Error("Server tidak memberikan respons yang valid. Periksa log PHP.");
  }
  if (!response.ok || !result.ok) {
    if (response.status === 401 && B.user)
      location.href = B.base + (B.user.role === "guru" ? "/guru-login.php" : "/index.php#login");
    throw new Error(result.message || "Permintaan belum berhasil.");
  }
  return result.data;
}
async function save(endpoint, data, button) {
  if (button) button.disabled = true;
  try {
    const result = await request(endpoint, data, true);
    if (result.redirect) location.href = result.redirect;
    else location.reload();
  } catch (error) {
    toast(error.message);
    if (button) button.disabled = false;
  }
}
function bindForm(id, endpoint, makeData) {
  const form = $("#" + id);
  if (!form) return;
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    save(
      endpoint,
      makeData ? makeData(form) : new FormData(form),
      form.querySelector("[type=submit]"),
    );
  });
}
function initPhotos(root = document) {
  $$("[data-slot]", root).forEach((el) => {
    const key = el.dataset.slot;
    let src = "Media/hero.jpeg";
    if (key.startsWith("ekskul-")) src = ekById(key.slice(7))?.foto || src;
    else if (key.startsWith("materi-")) {
      const m = MATERI.find((x) => Number(x.id) === Number(key.slice(7)));
      src = m ? ekById(m.ek)?.foto || src : src;
    } else if (key.startsWith("avatar")) src = B.user?.foto || "";
    el.classList.add("photo");
    el.style.backgroundImage = src ? `url("${src.replace(/"/g, "%22")}")` : "";
    el.style.backgroundSize = "cover";
    el.style.backgroundPosition = "center";
    if (!src) el.innerHTML = `<span class="ph tone-tech">${esc(initials(B.user?.nama))}</span>`;
  });
}
let modalTrigger;
function openModal(html) {
  if ($("#modal").hidden) modalTrigger = document.activeElement;
  $("#modalBody").innerHTML = html;
  $("#modal").hidden = false;
  const card = $("#modal .modal-card"),
    title = $("#modalBody h3");
  card.tabIndex = -1;
  if (title) {
    title.id = "dialogTitle";
    card.setAttribute("aria-labelledby", "dialogTitle");
  }
  $(".shell").inert = true;
  document.body.classList.add("modal-open");
  card.focus();
}
function closeModal() {
  if (!$("#modal") || $("#modal").hidden) return;
  $("#modal").hidden = true;
  $("#modalBody").innerHTML = "";
  $(".shell").inert = false;
  document.body.classList.remove("modal-open");
  if (modalTrigger?.isConnected) modalTrigger.focus();
}
function confirmAction(title, body, action) {
  openModal(
    `<h3>${esc(title)}</h3><p class="sub">${esc(body)}</p><div class="foot-row"><button class="btn ghost" id="confirmBack" type="button">Kembali</button><button class="btn" id="confirmAction" type="button">Konfirmasi</button></div>`,
  );
  $("#confirmBack").onclick = closeModal;
  $("#confirmAction").onclick = () => action($("#confirmAction"));
}
function attachments(material) {
  return material.lampiran.length
    ? material.lampiran
        .map(
          (a) =>
            `<a class="attach attachment-link" href="${esc(a.url)}" target="_blank" rel="noopener noreferrer">${ic("download")}<span>${esc(a.nama)} ↗</span></a>`,
        )
        .join("")
    : '<p class="muted">Belum ada lampiran.</p>';
}
let APP;
function closeSide() {
  if (!$("#side")) return;
  $("#side").classList.remove("open");
  $("#scrim").classList.remove("on");
  $("#burger").setAttribute("aria-expanded", "false");
  $(".main").inert = false;
  $("#tabbar").inert = false;
}
function startApp(config) {
  APP = config;
  const close = document.createElement("button");
  close.id = "sideClose";
  close.type = "button";
  close.className = "btn ghost only-mobile";
  close.textContent = "Tutup menu";
  $("#side").prepend(close);
  close.onclick = () => {
    closeSide();
    $("#burger").focus();
  };
  $("#sideName").textContent = B.user.nama;
  $("#sideRole").textContent = B.user.role === "guru" ? "Pembina Ekskul" : "Siswa";
  $("#crumb").textContent = B.user.role === "guru" ? "Pembina" : "Siswa";
  for (const id of ["sideAvatar", "topAvatar"])
    $("#" + id).innerHTML = B.user.foto
      ? `<img src="${esc(B.user.foto)}" alt="" style="width:100%;height:100%;object-fit:cover">`
      : `<span class="ph tone-tech">${esc(initials(B.user.nama))}</span>`;
  $("#topAvatar").href = "#" + config.profile;
  $("#bellBtn").hidden = B.user.role === "guru";
  function route() {
    const [raw, param = ""] = (location.hash.slice(1) || config.home).split("/"),
      id = config.pages[raw] ? raw : config.home,
      page = config.pages[id];
    closeModal();
    closeSide();
    const navKey = page.nav || id;
    $("#nav").innerHTML = config.nav
      .map((x) =>
        Array.isArray(x)
          ? `<a href="#${x[0]}" ${x[0] === navKey ? 'aria-current="page"' : ""}>${ic(x[2])}<span>${esc(x[1])}</span></a>`
          : `<div class="nav-group">${esc(x.group)}</div>`,
      )
      .join("");
    $("#tabbar").innerHTML = config.tabs
      .map(
        (x) =>
          `<a href="#${x[0]}" ${x[0] === navKey ? 'aria-current="page"' : ""}>${ic(x[2])}<span>${esc(x[1])}</span></a>`,
      )
      .join("");
    $$(".page").forEach((p) => {
      p.classList.toggle("active", p.id === id);
      p.setAttribute("aria-hidden", String(p.id !== id));
    });
    $("#pageTitle").textContent = page.title;
    document.title = page.title + " · SMKN 5 Telkom";
    $("#backBtn").hidden = !page.back;
    if (page.back) $("#backBtn").href = "#" + page.back;
    let decoded = "";
    try {
      decoded = decodeURIComponent(param);
    } catch {}
    page.render(decoded);
    initPhotos();
    window.scrollTo(0, 0);
    $("#pageTitle").tabIndex = -1;
    $("#pageTitle").focus({ preventScroll: true });
    $("#bellDot").hidden = !PENGUMUMAN.some((n) => !n.read);
  }
  window.addEventListener("hashchange", route);
  $("#burger").onclick = () => {
    $("#side").classList.add("open");
    $("#scrim").classList.add("on");
    $("#burger").setAttribute("aria-expanded", "true");
    $(".main").inert = true;
    $("#tabbar").inert = true;
    close.focus();
  };
  $("#scrim").onclick = closeSide;
  $("#modalX").onclick = closeModal;
  $("#modal").onclick = (e) => {
    if (e.target.id === "modal") closeModal();
  };
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      if (!$("#modal").hidden) closeModal();
      else if ($("#side").classList.contains("open")) {
        closeSide();
        $("#burger").focus();
      }
    }
    if (e.key !== "Tab") return;
    const root = !$("#modal").hidden
      ? $("#modal .modal-card")
      : $("#side").classList.contains("open")
        ? $("#side")
        : null;
    if (!root) return;
    const list = $$(
      "a[href],button:not(:disabled),input:not(:disabled),select,textarea",
      root,
    ).filter((n) => n.getClientRects().length);
    if (!list.length) return;
    if (e.shiftKey && (document.activeElement === list[0] || document.activeElement === root)) {
      e.preventDefault();
      list.at(-1).focus();
    } else if (
      !e.shiftKey &&
      (document.activeElement === list.at(-1) || document.activeElement === root)
    ) {
      e.preventDefault();
      list[0].focus();
    }
  });
  route();
  if (B.flash) toast(B.flash);
}
document.addEventListener("click", (event) => {
  const logout = event.target.closest("[id^=logout]");
  if (logout) {
    event.preventDefault();
    save("auth", { action: "logout" }, logout);
  }
  if (event.target.closest(".skip-link")) {
    event.preventDefault();
    const h = $(".page.active h2,.screen.active h1,.screen.active h2");
    if (h) {
      h.tabIndex = -1;
      h.focus();
      h.scrollIntoView();
    }
  }
});
function setupProfile(role) {
  const user = B.user,
    isGuru = role === "guru";
  bindForm(isGuru ? "gpForm" : "pfForm", "profil", (form) => {
    const data = new FormData(form);
    data.set("action", "simpan");
    data.set("nama", $(isGuru ? "#gpNama" : "#pfNama").value);
    data.set("email", $(isGuru ? "#gpEmail" : "#pfEmail").value);
    data.set("no_hp", $(isGuru ? "#gpHp" : "#pfHp").value);
    if (isGuru) data.set("nip_nuptk", $("#gpNip").value);
    else {
      data.set("jurusan_id", $("#pfJurusan").value);
      data.set("kelas", $("#pfKelas").value);
    }
    return data;
  });
  bindForm("photoForm", "profil", (form) => {
    const d = new FormData(form);
    d.set("action", "foto");
    return d;
  });
  bindForm("passwordForm", "profil", (form) => {
    const d = new FormData(form);
    d.set("action", "password");
    return d;
  });
}

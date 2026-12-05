/* Panel siswa: render data server dan kirim perubahan melalui API PHP. */
function registrationStatus() {
  const p = myRegistration();
  if (!p) return "";
  const messages = {
    menunggu:
      "Pembina sedang memeriksa pendaftaranmu. Materi dan absensi terbuka setelah diterima.",
    diterima: "Pendaftaran disetujui. Jadwal, materi, tugas, dan absensi sudah tersedia.",
    mengajukan_keluar:
      "Pengajuan pengunduran diri sedang menunggu persetujuan pembina. Kamu masih terdaftar sampai pembina menyetujuinya.",
    keluar: "Kamu telah resmi keluar dari ekskul ini. Kamu sekarang dapat memilih dan mendaftar ke ekskul baru.",
    ditolak: "Pendaftaran belum disetujui. Kamu dapat mengajukan pilihan kembali.",
    dibatalkan: "Pilihan sebelumnya dibatalkan. Kamu dapat memilih ekskul kembali.",
  };
  return `<div class="notice ${["menunggu", "mengajukan_keluar"].includes(p.status) ? "warn" : ""}"><h3>${esc(p.ekskul)} · ${esc(p.status.replace("_", " "))}</h3><p>${messages[p.status] || ""}</p>${p.catatan_verifikasi ? `<p>Catatan pembina: ${esc(p.catatan_verifikasi)}</p>` : ""}${p.status === "menunggu" ? '<div class="row"><button class="btn ghost sm" type="button" id="cancelRegistration">Batalkan pendaftaran</button></div>' : ""}${p.status === "diterima" ? '<div class="row" style="margin-top:10px"><button class="btn ghost sm bad" type="button" id="btnAjukanKeluar">Ajukan Pengunduran Diri</button></div>' : ""}${p.status === "mengajukan_keluar" ? '<div class="row" style="margin-top:10px"><button class="btn ghost sm" type="button" id="btnBatalKeluar">Batalkan Pengajuan Keluar</button></div>' : ""}</div>`;
}
document.addEventListener("click", (event) => {
  if (event.target.closest("#cancelRegistration"))
    confirmAction(
      "Batalkan pendaftaran?",
      "Kamu dapat memilih kembali setelah pembatalan.",
      (button) => save("pendaftaran", { action: "batal", id: Number(B.registration.id) }, button),
    );
  if (event.target.closest("#btnAjukanKeluar")) {
    openModal(
      `<h3>Pengajuan Pengunduran Diri</h3><p class="sub">${esc(B.registration.ekskul)}</p><form id="resignForm" class="form"><input name="action" type="hidden" value="ajukan_keluar"><input name="id" type="hidden" value="${B.registration.id}"><div class="field"><label for="resignReason">Alasan Pengunduran Diri</label><textarea id="resignReason" name="alasan" rows="3" required placeholder="Tuliskan alasan ingin mengundurkan diri dari ekskul ini..." minlength="5" maxlength="2000"></textarea></div><p class="muted" style="margin-bottom:14px"><small>Catatan: Kamu tetap menjadi anggota sampai pembina menyetujui pengunduran diri. Setelah disetujui, kamu bisa mendaftar ke ekskul baru.</small></p><button class="btn bad" type="submit">Kirim Pengajuan</button></form>`,
    );
    bindForm("resignForm", "pendaftaran");
  }
  if (event.target.closest("#btnBatalKeluar")) {
    confirmAction(
      "Batalkan pengunduran diri?",
      "Statusmu akan kembali aktif sebagai anggota ekskul ini.",
      (button) => save("pendaftaran", { action: "batal_keluar", id: Number(B.registration.id) }, button),
    );
  }
});
function rDashboard() {
  const a = attendanceStats(),
    mine = myEkskul();
  $("#sdGreeting").textContent = "Halo, " + me().nama.split(" ")[0] + "!";
  $("#tahunAjaran").textContent = B.year.nama;
  $("#sdRegistration").innerHTML = registrationStatus();
  $("#sdStats").innerHTML =
    stat("users", "Ekskul diikuti", mine ? "1/1" : "0/1") +
    stat("check", "Kehadiran", a.total ? a.pct + "%" : "—", "mind") +
    stat(
      "task",
      "Tugas aktif",
      TUGAS.filter((t) => t.status === "terbit" && !submissionFor(t.id)).length,
      "sun",
    ) +
    stat(
      "book",
      "Materi baru",
      MATERI.filter((m) => !B.readMaterials.includes(Number(m.id))).length,
      "art",
    );
  $("#sdNext").innerHTML =
    mine && mine.jadwal.length
      ? mine.jadwal
          .map(
            (j) =>
              `<div class="item">${thumb(mine)}<div class="grow"><b>${esc(mine.n)}</b><small>${esc(j.hari)}, ${esc(j.jam_mulai.slice(0, 5))}–${esc(j.jam_selesai.slice(0, 5))} · ${esc(j.tempat)}</small></div></div>`,
          )
          .join("")
      : emptyState(
          "calendar",
          "Belum ada jadwal",
          "Jadwal tersedia setelah pendaftaran diterima dan pembina menetapkan kegiatan.",
          '<a class="btn sm" href="#siswa-ekskul">Lihat ekskul</a>',
        );
  $("#sdNews").innerHTML =
    PENGUMUMAN.slice(0, 3)
      .map(
        (n) =>
          `<a class="item" href="#materi-pengumuman"><div class="grow"><b>${esc(n.judul)}</b><small>${esc(n.kategori)} · ${fmt(n.published_at)}</small></div>${!n.read ? '<span class="pill">Baru</span>' : ""}</a>`,
      )
      .join("") ||
    emptyState("bell", "Belum ada pengumuman", "Informasi terbaru akan tampil di sini.");
}
let ekFilter = "Semua";
$("#ekChips").innerHTML = [{ kode: "Semua" }, ...B.categories]
  .map(
    (c) =>
      `<button class="chip ${c.kode === "Semua" ? "on" : ""}" type="button" data-f="${esc(c.kode)}" aria-pressed="${c.kode === "Semua"}">${esc(katLabel(c.kode))}</button>`,
  )
  .join("");
function courseCard(e) {
  const pending = B.registration?.ek === e.id && B.registration.status === "menunggu";
  let action = isReg(e.id)
    ? statusPill("diterima")
    : pending
      ? statusPill("menunggu")
      : !canJoin()
        ? '<span class="pill">Maks. 1 ekskul</span>'
        : !e.aktif
          ? '<span class="pill">Nonaktif</span>'
          : e.sisa <= 0
            ? '<span class="pill bad">Penuh</span>'
            : `<a class="btn sm" href="#siswa-daftar/${e.id}">Daftar</a>`;
  return `<article class="ecard glass"><div class="ecard-top">${slot("ekskul-" + e.id)}<span class="pill tag">${esc(e.kat)}</span></div><div class="ecard-body"><b>${esc(e.n)}</b><div class="meta"><span>${ic("calendar")}${esc(e.hari)} · ${esc(e.jam)}</span><span>${ic("users")}${e.anggota} anggota · sisa ${e.sisa}</span></div><div class="ecard-foot"><a class="btn ghost sm" href="#siswa-detail/${e.id}">Detail</a>${action}</div></div></article>`;
}
function rCourses() {
  $("#ekRegistration").innerHTML = registrationStatus();
  const q = $("#ekQ").value.trim().toLowerCase();
  const rows = EKSKUL.filter(
    (e) =>
      (ekFilter === "Semua" || e.kat === ekFilter) && `${e.n} ${e.desk}`.toLowerCase().includes(q),
  );
  $("#ekGrid").innerHTML =
    rows.map(courseCard).join("") ||
    emptyState(
      "grid",
      "Belum ada ekskul yang sesuai",
      "Coba kata kunci lain. Jika katalog kosong, tunggu pembina menambahkan kegiatan.",
    );
  initPhotos($("#ekGrid"));
}
$("#ekQ").oninput = rCourses;
$("#ekChips").onclick = (event) => {
  const b = event.target.closest("[data-f]");
  if (!b) return;
  ekFilter = b.dataset.f;
  $$("#ekChips .chip").forEach((c) => {
    c.classList.toggle("on", c === b);
    c.setAttribute("aria-pressed", String(c === b));
  });
  rCourses();
};
function rDetail(id) {
  const e = ekById(id);
  if (!e) {
    location.hash = "#siswa-ekskul";
    return;
  }
  const pending = B.registration?.ek === e.id && B.registration.status === "menunggu";
  const button = isReg(e.id)
    ? '<a class="btn" href="#siswa-jadwal">Lihat jadwal</a>'
    : pending
      ? '<span class="pill light">Menunggu verifikasi</span>'
      : canJoin() && e.sisa > 0 && e.aktif
        ? `<a class="btn" href="#siswa-daftar/${e.id}">Daftar sekarang ↗</a>`
        : '<span class="pill light">Pendaftaran tidak tersedia</span>';
  $("#detailBody").innerHTML =
    `<div class="stack"><div class="detail-hero glass">${slot("ekskul-" + e.id, { cls: "banner-photo" })}<div class="banner-body"><span class="pill light">${esc(e.kat)} · ${esc(e.tipe)}</span><h2>${esc(e.n)}</h2><p>${esc(e.desk)}</p><div class="row">${button}</div></div></div><div class="cols"><section class="card glass"><h3>Informasi kegiatan</h3><div class="list"><div class="item"><div><small>Pembina</small><b>${esc(e.pembina)}</b></div></div>${e.jadwal.map((j) => `<div class="item"><div><b>${esc(j.hari)} · ${esc(j.jam_mulai.slice(0, 5))}–${esc(j.jam_selesai.slice(0, 5))}</b><small>${esc(j.tempat)}</small></div></div>`).join("") || '<p class="muted">Jadwal belum ditetapkan.</p>'}<p class="muted">${e.anggota} anggota diterima · ${e.terisi} tempat terpakai dari kuota ${e.kuota}</p></div></section><section class="card glass"><h3>Prestasi</h3>${e.prestasi.map((p) => `<div class="achv">${ic("trophy")}<span>${esc(p)}</span></div>`).join("") || '<p class="muted">Belum ada prestasi tercatat.</p>'}</section></div></div>`;
}
function fillJurusan(select) {
  select.innerHTML =
    '<option value="">Pilih jurusan</option>' +
    B.jurusan.map((j) => `<option value="${j.id}">${esc(j.nama)}</option>`).join("");
}
fillJurusan($("#fJurusan"));
fillJurusan($("#pfJurusan"));
function registrationSide() {
  const e = ekById(Number($("#fEkskul").value));
  $("#regSide").innerHTML = e
    ? `<h3>Ringkasan pilihan</h3><div class="item">${thumb(e)}<div class="grow"><b>${esc(e.n)}</b><small>${esc(e.pembina)}</small></div></div><p>${esc(e.hari)} · ${esc(e.jam)}</p><p class="muted">Sisa kuota ${e.sisa} dari ${e.kuota}. Pendaftaran menunggu juga memakai slot.</p>`
    : '<p class="muted">Pilih ekskul untuk melihat ringkasan.</p>';
}
function rRegister(id) {
  if (!canJoin()) {
    location.hash = "#siswa-ekskul";
    return;
  }
  $("#fEkskul").innerHTML =
    '<option value="">Pilih ekskul</option>' +
    EKSKUL.filter((e) => e.aktif && e.sisa > 0 && e.pembina_ids.length)
      .map((e) => `<option value="${e.dbid}">${esc(e.n)}</option>`)
      .join("");
  const selected = ekById(id);
  if (selected) $("#fEkskul").value = selected.dbid;
  $("#fNama").value = me().nama;
  $("#fKelas").value = me().kelas || "";
  $("#fJurusan").value = me().jurusan_id || "";
  $("#fHp").value = me().no_hp || "";
  $("#fAlasan").value = "";
  $("#fSetuju").checked = false;
  registrationSide();
}
$("#fEkskul").onchange = registrationSide;
bindForm("regEkForm", "pendaftaran", () => ({
  action: "daftar",
  nama: $("#fNama").value,
  kelas: $("#fKelas").value,
  jurusan_id: Number($("#fJurusan").value),
  ekskul_id: Number($("#fEkskul").value),
  no_hp: $("#fHp").value,
  alasan: $("#fAlasan").value,
  setuju_tata_tertib: $("#fSetuju").checked,
}));
let jdDay = B.weekday,
  jdScope = "saya";
const days = ["Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu", "Minggu"];
function rSchedule() {
  const pool = jdScope === "saya" ? (myEkskul() ? [myEkskul()] : []) : EKSKUL;
  $("#jdDays").innerHTML = days
    .map(
      (d) =>
        `<button type="button" class="chip ${d === jdDay ? "on" : ""}" data-d="${d}" aria-pressed="${d === jdDay}">${d}</button>`,
    )
    .join("");
  const schedules = pool
    .flatMap((e) => e.jadwal.filter((j) => j.hari === jdDay).map((j) => ({ e, j })))
    .sort((a, b) => a.j.jam_mulai.localeCompare(b.j.jam_mulai));
  $("#jdList").innerHTML =
    schedules
      .map(
        ({ e, j }) =>
          `<a class="item" href="#siswa-detail/${e.id}">${thumb(e)}<div class="grow"><b>${esc(e.n)}</b><small>${esc(j.jam_mulai.slice(0, 5))}–${esc(j.jam_selesai.slice(0, 5))} · ${esc(j.tempat)}</small></div></a>`,
      )
      .join("") ||
    emptyState("calendar", "Tidak ada kegiatan", "Belum ada jadwal untuk hari dan pilihan ini.");
}
$("#jdDays").onclick = (e) => {
  const b = e.target.closest("[data-d]");
  if (b) {
    jdDay = b.dataset.d;
    rSchedule();
  }
};
$("#jdScope").onclick = (e) => {
  const b = e.target.closest("[data-s]");
  if (b) {
    jdScope = b.dataset.s;
    $$("#jdScope button").forEach((x) => x.classList.toggle("on", x === b));
    rSchedule();
  }
};
function rAttendance() {
  const mine = myEkskul(),
    a = attendanceStats(),
    record = B.attendance.find((a) => a.tanggal === B.today),
    scheduled = mine?.jadwal.some((j) => j.hari === B.weekday);
  $("#abHead").innerHTML = mine
    ? `<div class="ab-photo" style="background-image:url('${esc(mine.foto)}')"></div><div class="ab-info"><span class="pill">Ekskul saya</span><h3>${esc(mine.n)}</h3><p>${esc(mine.pembina)}</p>${record ? `<span class="pill ${record.diverifikasi_oleh ? "ok" : "warn"}">${esc(record.status)} · ${record.diverifikasi_oleh ? "Terverifikasi" : "Menunggu verifikasi"}</span>` : '<span class="pill">Belum absen hari ini</span>'}</div>`
    : emptyState(
        "grid",
        "Belum ada ekskul yang diterima",
        "Absensi tersedia setelah pendaftaran disetujui pembina.",
      );
  $("#abStats").innerHTML = ["Hadir", "Izin", "Sakit", "Alpa"]
    .map((s, i) =>
      stat(["check", "file", "user", "x"][i], s, a[s], ["mind", "sun", "tech", "love"][i]),
    )
    .join("");
  const c = 2 * Math.PI * 54;
  $("#abRing").innerHTML =
    `<svg viewBox="0 0 128 128"><circle cx="64" cy="64" r="54" fill="none" stroke="#e6edf8" stroke-width="12"/><circle cx="64" cy="64" r="54" fill="none" stroke="#245edb" stroke-width="12" stroke-dasharray="${(a.pct / 100) * c} ${c}"/></svg><div class="num"><div><b>${a.total ? a.pct + "%" : "—"}</b><br><small>Kehadiran</small></div></div>`;
  $("#abNoteTxt").textContent = `Hadir ${a.Hadir} dari ${a.total} pertemuan terverifikasi.`;
  $("#abEkskul").innerHTML = mine
    ? `<option value="${mine.dbid}">${esc(mine.n)}</option>`
    : "<option>Belum ada ekskul</option>";
  $("#abForm [type=submit]").disabled = !mine || !scheduled || !!record;
  $("#abHelp").textContent = !mine
    ? "Pendaftaran belum diterima."
    : !scheduled
      ? "Hari ini tidak ada jadwal ekskul."
      : record
        ? "Catatan hari ini sudah dikirim. Hubungi pembina untuk koreksi."
        : "Absensi menggunakan tanggal server dan akan diperiksa pembina.";
}
bindForm("abForm", "absensi", () => ({
  action: "siswa",
  status: $("#abStatus").value,
  catatan: $("#abNote").value,
}));
function rProfile() {
  $("#pfName").textContent = me().nama;
  $("#pfMeta").textContent = `${me().email} · ${me().kelas || "Kelas belum diisi"}`;
  $("#pfNama").value = me().nama;
  $("#pfEmail").value = me().email;
  $("#pfKelas").value = me().kelas || "X";
  $("#pfHp").value = me().no_hp || "";
  $("#pfJurusan").value = me().jurusan_id || "";
  const e = myEkskul();
  $("#pfEkskul").innerHTML = e
    ? courseCard(e)
    : registrationStatus() ||
      emptyState("grid", "Belum bergabung", "Pilih ekskul yang sesuai minatmu.");
}
setupProfile("siswa");
function rMaterials() {
  $("#mtSub").textContent = myEkskul()
    ? `Materi ${myEkskul().n}.`
    : "Materi tersedia setelah pendaftaran diterima.";
  const q = $("#mtQ").value.trim().toLowerCase(),
    items = MATERI.filter((m) => m.judul.toLowerCase().includes(q));
  $("#mtGrid").innerHTML =
    items
      .map(
        (m) =>
          `<article class="ecard mcard glass"><div class="ecard-top">${slot("materi-" + m.id)}<span class="pill type">${esc(m.tipe)}</span></div><div class="ecard-body"><b>${esc(m.judul)}</b><div class="meta">${esc(m.penulis || "Pembina")} · ${fmt(m.published_at)}</div><div class="ecard-foot"><a class="btn sm" href="#materi-detail/${m.id}">${B.readMaterials.includes(Number(m.id)) ? "Buka lagi" : "Buka materi"}</a></div></div></article>`,
      )
      .join("") ||
    emptyState(
      "book",
      "Belum ada materi",
      "Materi muncul setelah pembina menerbitkannya untuk ekskulmu.",
    );
  initPhotos($("#mtGrid"));
}
$("#mtQ").oninput = rMaterials;
function rMaterial(id) {
  const m = MATERI.find((m) => Number(m.id) === Number(id));
  if (!m) {
    location.hash = "#materi-daftar";
    return;
  }
  $("#mtDetail").innerHTML =
    `<div class="stack"><div class="detail-hero glass">${slot("materi-" + m.id, { cls: "banner-photo" })}<div class="banner-body"><span class="pill light">${esc(m.tipe)}</span><h2>${esc(m.judul)}</h2><p>${esc(m.penulis || "Pembina")} · ${fmt(m.published_at)}</p></div></div><div class="cols wide-left"><section class="card glass prose"><h3>Isi materi</h3>${paragraphs(m.isi)}</section><section class="card glass"><h3>Lampiran</h3>${attachments(m)}</section></div></div>`;
  if (!B.readMaterials.includes(Number(m.id)))
    request("materi", { action: "baca", id: Number(m.id) })
      .then(() => B.readMaterials.push(Number(m.id)))
      .catch((e) => toast(e.message));
}
let tgScope = "semua";
function rTasks() {
  const items = TUGAS.filter(
    (t) =>
      tgScope === "semua" || (tgScope === "selesai" ? !!submissionFor(t.id) : !submissionFor(t.id)),
  );
  $("#tgList").innerHTML =
    items
      .map((t) => {
        const done = submissionFor(t.id),
          late = new Date(t.tenggat.replace(" ", "T")) < new Date(B.now);
        return `<div class="item glass" style="padding:18px">${thumb(ekById(t.ek))}<div class="grow"><b>${esc(t.judul)}</b><small>Tenggat ${fmt(t.tenggat)} ${time(t.tenggat)}</small></div>${done ? '<span class="pill ok">Dikumpulkan</span>' : late || t.status === "ditutup" ? '<span class="pill bad">Ditutup</span>' : '<span class="pill warn">Belum dikumpulkan</span>'}<button class="btn sm" type="button" data-task="${t.id}" ${!done && (late || t.status === "ditutup") ? "disabled" : ""}>${done ? "Lihat jawaban" : "Kumpulkan"}</button></div>`;
      })
      .join("") ||
    emptyState(
      "task",
      "Belum ada tugas di sini",
      "Tugas muncul setelah pembina menerbitkannya untuk ekskulmu.",
    );
}
$("#tgTabs").onclick = (e) => {
  const b = e.target.closest("[data-s]");
  if (b) {
    tgScope = b.dataset.s;
    $$("#tgTabs button").forEach((x) => x.classList.toggle("on", x === b));
    rTasks();
  }
};
$("#tgList").onclick = (event) => {
  const button = event.target.closest("[data-task]");
  if (!button) return;
  const task = TUGAS.find((t) => Number(t.id) === Number(button.dataset.task));
  if (!task) return;
  const done = submissionFor(task.id);
  if (done) {
    openModal(
      `<h3>${esc(task.judul)}</h3><p class="sub">Dikumpulkan ${fmt(done.dikumpulkan_pada)}</p><div class="prose">${paragraphs(done.catatan)}</div>${done.url ? `<a class="attachment-link" href="${esc(done.url)}">Unduh ${esc(done.nama_berkas)}</a>` : '<p class="muted">Tanpa berkas.</p>'}`,
    );
    return;
  }
  openModal(
    `<h3>${esc(task.judul)}</h3><p class="sub">${esc(task.deskripsi)}</p><form id="submitTask" class="form" enctype="multipart/form-data"><input name="action" type="hidden" value="kumpulkan"><input name="tugas_id" type="hidden" value="${task.id}"><div class="field"><label for="tgNote">Catatan / tautan jawaban</label><textarea id="tgNote" name="catatan" rows="4" maxlength="10000"></textarea></div><div class="field"><label for="tgFile">Berkas jawaban (opsional)</label><input id="tgFile" name="berkas" type="file" accept=".pdf,.txt,.jpg,.jpeg,.png,.webp,.mp4"><small class="form-note">PDF, TXT, JPG, PNG, WebP, atau MP4. Maksimal 5 MB.</small></div><button class="btn" type="submit">Kirim tugas</button></form>`,
  );
  bindForm("submitTask", "tugas");
};
function rNews() {
  $("#pgList").innerHTML =
    PENGUMUMAN.map(
      (n) =>
        `<article class="item glass" style="padding:18px;flex-wrap:wrap"><button class="news-toggle" type="button" data-news="${n.id}" aria-expanded="false"><b>${esc(n.judul)}</b><small>${esc(n.kategori)} · ${fmt(n.published_at)}</small></button>${!n.read ? '<span class="pill">Baru</span>' : ""}<div class="prose" id="news-${n.id}" hidden style="flex-basis:100%">${paragraphs(n.isi)}</div></article>`,
    ).join("") ||
    emptyState("bell", "Belum ada pengumuman", "Informasi terbaru akan tampil di sini.");
}
$("#pgList").onclick = async (event) => {
  const button = event.target.closest("[data-news]");
  if (!button) return;
  const n = PENGUMUMAN.find((n) => Number(n.id) === Number(button.dataset.news));
  const content = $("#news-" + n.id);
  content.hidden = !content.hidden;
  button.setAttribute("aria-expanded", String(!content.hidden));
  if (!n.read) {
    try {
      await request("pengumuman", { action: "baca", id: Number(n.id) });
      n.read = true;
      button.parentElement.querySelector(".pill")?.remove();
      $("#bellDot").hidden = !PENGUMUMAN.some((n) => !n.read);
    } catch (error) {
      toast(error.message);
    }
  }
};
startApp({
  role: "siswa",
  home: "siswa-dashboard",
  profile: "siswa-profil",
  nav: [
    { group: "Utama" },
    ["siswa-dashboard", "Dashboard", "home"],
    ["siswa-ekskul", "Ekstrakurikuler", "grid"],
    ["siswa-jadwal", "Jadwal", "calendar"],
    ["siswa-absensi", "Absensi", "check"],
    ["siswa-profil", "Profil", "user"],
    { group: "Pembelajaran" },
    ["materi-daftar", "Materi", "book"],
    ["materi-tugas", "Tugas", "task"],
    ["materi-pengumuman", "Pengumuman", "bell"],
  ],
  tabs: [
    ["siswa-dashboard", "Beranda", "home"],
    ["siswa-ekskul", "Ekskul", "grid"],
    ["materi-daftar", "Materi", "book"],
    ["siswa-jadwal", "Jadwal", "calendar"],
    ["siswa-profil", "Profil", "user"],
  ],
  pages: {
    "siswa-dashboard": { title: "Dashboard Siswa", render: rDashboard },
    "siswa-ekskul": { title: "Daftar Ekstrakurikuler", render: rCourses },
    "siswa-detail": {
      title: "Detail Ekskul",
      nav: "siswa-ekskul",
      back: "siswa-ekskul",
      render: rDetail,
    },
    "siswa-daftar": {
      title: "Pendaftaran Ekskul",
      nav: "siswa-ekskul",
      back: "siswa-ekskul",
      render: rRegister,
    },
    "siswa-jadwal": { title: "Jadwal Kegiatan", render: rSchedule },
    "siswa-absensi": { title: "Absensi Saya", render: rAttendance },
    "siswa-profil": { title: "Profil Siswa", render: rProfile },
    "materi-daftar": { title: "Materi Pembelajaran", render: rMaterials },
    "materi-detail": {
      title: "Detail Materi",
      nav: "materi-daftar",
      back: "materi-daftar",
      render: rMaterial,
    },
    "materi-tugas": { title: "Tugas", render: rTasks },
    "materi-pengumuman": { title: "Pengumuman", render: rNews },
  },
});

/* Panel guru. Semua form dikirim ke PHP; daftar yang dibaca sudah dibatasi server. */
const mine = ownCourses();
function rDashboard() {
  $("#gdGreeting").textContent = "Selamat datang, " + me().nama;
  $("#guru-dashboard .pill").textContent = "Tahun Ajaran " + B.year.nama;
  $("#gdStats").innerHTML =
    stat("grid", "Ekskul dibina", mine.length) +
    stat("users", "Anggota diterima", B.members.length, "mind") +
    stat("book", "Materi", MATERI.length, "art") +
    stat("task", "Tugas terbit", TUGAS.filter((t) => t.status === "terbit").length, "sun");
  $("#gdMine").innerHTML =
    mine
      .map(
        (e) =>
          `<a class="item" href="#guru-anggota/${e.id}">${thumb(e)}<div class="grow"><b>${esc(e.n)}</b><small>${esc(e.hari)} · ${esc(e.jam)} · ${e.anggota} anggota</small></div><span class="pill">${e.terisi}/${e.kuota}</span></a>`,
      )
      .join("") ||
    emptyState(
      "grid",
      "Belum ada ekskul binaan",
      "Buat ekskul pertama untuk memulai.",
      '<a class="btn sm" href="#guru-ekskul">Kelola ekskul</a>',
    );
  $("#gdAct").innerHTML =
    B.activities
      .map(
        (a) =>
          `<div class="item"><div class="grow"><b>${esc(a.keterangan)}</b><small>${esc(a.nama)} · ${fmt(a.created_at)}</small></div></div>`,
      )
      .join("") ||
    emptyState(
      "spark",
      "Belum ada aktivitas",
      "Aktivitas akan tampil setelah kegiatan mulai dikelola.",
    );
}
let requestScope = "menunggu";
function rRequests() {
  const rows = B.requests.filter((p) => requestScope === "semua" || p.status === requestScope);
  $("#grRequests").innerHTML =
    `<div class="seg" id="requestScope"><button data-s="menunggu" class="${requestScope === "menunggu" ? "on" : ""}">Pendaftaran Baru</button><button data-s="mengajukan_keluar" class="${requestScope === "mengajukan_keluar" ? "on" : ""}">Pengajuan Keluar</button><button data-s="semua" class="${requestScope === "semua" ? "on" : ""}">Semua status</button></div><div style="margin-top:18px">${rows.map((p) => `<article class="request-card">${statusPill(p.status)}<h3 style="margin-top:10px">${esc(p.nama)}</h3><p>${esc(p.ekskul)} · Kelas ${esc(p.kelas)} · ${esc(p.jurusan)}</p><p><b>Alasan pendaftaran:</b> ${esc(p.alasan)}</p><p>WhatsApp: ${esc(p.no_hp)} · ${fmt(p.created_at)}</p>${p.catatan_verifikasi ? `<p>Catatan: ${esc(p.catatan_verifikasi)}</p>` : ""}${p.status === "menunggu" ? `<div class="row"><button class="btn ok" type="button" data-decision="diterima" data-request="${p.id}">Terima</button><button class="btn ghost" type="button" data-decision="ditolak" data-request="${p.id}">Tolak</button></div>` : ""}${p.status === "mengajukan_keluar" ? `<div class="row"><button class="btn ok" type="button" data-exit-decision="setujui_keluar" data-request="${p.id}">Setujui Keluar</button><button class="btn ghost" type="button" data-exit-decision="tolak_keluar" data-request="${p.id}">Tolak Keluar</button></div>` : ""}</article>`).join("") || emptyState("users", "Belum ada pengajuan di sini", "Pengajuan siswa untuk ekskul binaan Anda akan tampil di sini.")}</div>`;
}
$("#grRequests").onclick = (event) => {
  const filter = event.target.closest("[data-s]");
  if (filter) {
    requestScope = filter.dataset.s;
    rRequests();
    return;
  }
  const exitButton = event.target.closest("[data-exit-decision]");
  if (exitButton) {
    const p = B.requests.find((p) => Number(p.id) === Number(exitButton.dataset.request));
    if (!p) return;
    const isApprove = exitButton.dataset.exitDecision === "setujui_keluar";
    openModal(
      `<h3>${isApprove ? "Setujui" : "Tolak"} pengunduran diri?</h3><p class="sub">${esc(p.nama)} · ${esc(p.ekskul)}</p><form id="exitDecisionForm" class="form"><input name="action" type="hidden" value="${exitButton.dataset.exitDecision}"><input name="id" type="hidden" value="${p.id}"><div class="field"><label for="exitDecisionNote">Catatan pembina (opsional)</label><textarea id="exitDecisionNote" name="catatan" rows="3" maxlength="2000"></textarea></div><button class="btn ${isApprove ? "bad" : ""}" type="submit">${isApprove ? "Setujui Keluar" : "Tolak Keluar"}</button></form>`,
    );
    bindForm("exitDecisionForm", "pendaftaran");
    return;
  }
  const button = event.target.closest("[data-request]");
  if (!button) return;
  const p = B.requests.find((p) => Number(p.id) === Number(button.dataset.request));
  if (!p) return;
  openModal(
    `<h3>${button.dataset.decision === "diterima" ? "Terima" : "Tolak"} pendaftaran?</h3><p class="sub">${esc(p.nama)} · ${esc(p.ekskul)}</p><form id="decisionForm" class="form"><input name="action" type="hidden" value="verifikasi"><input name="id" type="hidden" value="${p.id}"><input name="status" type="hidden" value="${button.dataset.decision}"><div class="field"><label for="decisionNote">Catatan pembina (opsional)</label><textarea id="decisionNote" name="catatan" rows="3" maxlength="2000"></textarea></div><button class="btn" type="submit">Konfirmasi</button></form>`,
  );
  bindForm("decisionForm", "pendaftaran");
};
let gaCourse = mine[0]?.id,
  gaDraft = {};
function rMembers(id) {
  if (mine.some((e) => e.id === id)) gaCourse = id;
  const e = ekById(gaCourse);
  $("#gaChips").innerHTML = mine
    .map(
      (e) =>
        `<button class="chip ${e.id === gaCourse ? "on" : ""}" type="button" data-e="${e.id}" aria-pressed="${e.id === gaCourse}">${esc(e.n)}</button>`,
    )
    .join("");
  $("#gaDate").textContent =
    B.weekday + ", " + fmt(B.today) + " · " + (e ? e.n : "Belum ada ekskul");
  gaDraft = {};
  if (e)
    B.attendance
      .filter((a) => a.ek === e.id && a.tanggal === B.today)
      .forEach((a) => (gaDraft[a.pendaftaran_id] = a.status));
  renderMembers();
}
function renderMembers() {
  const e = ekById(gaCourse),
    all = e ? B.members.filter((m) => m.ek === e.id) : [],
    q = $("#gaQ").value.trim().toLowerCase(),
    members = all.filter((m) => m.nama.toLowerCase().includes(q));
  const labels = ["Hadir", "Izin", "Sakit", "Alpa"],
    unmarked = all.filter((m) => !gaDraft[m.id]).length;
  $("#gaSummary").innerHTML =
    labels
      .map((s) => `<span class="pill">${s} ${all.filter((m) => gaDraft[m.id] === s).length}</span>`)
      .join("") + `<span class="pill warn">Belum diisi ${unmarked}</span>`;
  $("#gaList").innerHTML =
    members
      .map((m) => {
        const record = B.attendance.find(
          (a) => Number(a.pendaftaran_id) === Number(m.id) && a.tanggal === B.today,
        );
        return `<div class="member"><span class="av" style="background:#245edb">${esc(initials(m.nama))}</span><div class="grow"><b>${esc(m.nama)}</b><small>Kelas ${esc(m.kelas)} · ${record ? (record.diverifikasi_oleh ? "Terverifikasi" : "Pengajuan siswa: " + esc(record.status)) : "Belum diisi"}</small></div><div class="status-seg" data-member="${m.id}">${labels.map((s) => `<button type="button" data-status="${s}" aria-label="${s} untuk ${esc(m.nama)}" aria-pressed="${gaDraft[m.id] === s}" class="${gaDraft[m.id] === s ? "on" : ""}">${s}</button>`).join("")}</div></div>`;
      })
      .join("") ||
    emptyState(
      "users",
      "Belum ada anggota yang sesuai",
      "Anggota tampil setelah pendaftaran diterima.",
    );
  const scheduled = e?.jadwal.some((j) => j.hari === B.weekday);
  $("#gaSave").disabled = !all.length || unmarked > 0 || !scheduled;
  if (e && !scheduled)
    $("#gaList").insertAdjacentHTML(
      "beforeend",
      '<p class="notice">Hari ini tidak ada jadwal kegiatan. Atur jadwal melalui menu Jadwal Kegiatan.</p>',
    );
}
$("#gaQ").oninput = renderMembers;
$("#gaChips").onclick = (event) => {
  const b = event.target.closest("[data-e]");
  if (b) {
    gaCourse = b.dataset.e;
    rMembers(gaCourse);
  }
};
$("#gaList").onclick = (event) => {
  const button = event.target.closest("[data-status]");
  if (!button) return;
  gaDraft[button.parentElement.dataset.member] = button.dataset.status;
  renderMembers();
};
$("#gaSave").onclick = () => {
  const e = ekById(gaCourse);
  if (!e) return;
  const members = B.members.filter((m) => m.ek === e.id);
  save(
    "absensi",
    {
      action: "guru",
      ekskul_id: e.dbid,
      items: members.map((m) => ({ pendaftaran_id: Number(m.id), status: gaDraft[m.id] })),
    },
    $("#gaSave"),
  );
};
function rMaterials() {
  $("#gmEkskul").innerHTML = courseOptions(true);
  $("#gmList").innerHTML =
    MATERI.map(
      (m) =>
        `<div class="item"><div class="grow"><b>${esc(m.judul)}</b><small>${esc(ekById(m.ek)?.n)} · ${esc(m.penulis || "Pembina")} · ${esc(m.status)}</small></div><button class="btn ghost sm" type="button" data-view-material="${m.id}">Lihat</button>${Number(m.guru_id) === Number(me().id) ? `<button class="btn ghost sm" type="button" data-edit-material="${m.id}">Ubah</button><button class="btn ghost sm" type="button" data-delete-material="${m.id}">Hapus</button>` : ""}</div>`,
    ).join("") ||
    emptyState("book", "Belum ada materi", "Tambahkan materi untuk siswa yang telah diterima.");
  $("#gmForm [type=submit]").disabled = !mine.length;
}
bindForm("gmForm", "materi", (form) => {
  const d = new FormData(form);
  d.set("action", "simpan");
  return d;
});
$("#gmList").onclick = (event) => {
  const view = event.target.closest("[data-view-material]"),
    edit = event.target.closest("[data-edit-material]"),
    del = event.target.closest("[data-delete-material]"),
    button = view || edit || del;
  if (!button) return;
  const id =
      button.dataset.viewMaterial || button.dataset.editMaterial || button.dataset.deleteMaterial,
    m = MATERI.find((m) => Number(m.id) === Number(id));
  if (!m) return;
  if (view) {
    openModal(
      `<h3>${esc(m.judul)}</h3><p class="sub">${esc(m.status)} · ${esc(m.penulis || "Pembina")}</p><div class="prose">${paragraphs(m.isi)}</div>${attachments(m)}`,
    );
    return;
  }
  if (del) {
    confirmAction("Hapus materi?", m.judul, (button) =>
      save("materi", { action: "hapus", id: Number(m.id) }, button),
    );
    return;
  }
  $("#gmForm h3").textContent = "Ubah materi";
  $("#gmId").value = m.id;
  $("#gmJudul").value = m.judul;
  $("#gmDesk").value = m.isi;
  $("#gmEkskul").value = m.ekskul_id;
  $("#gmTipe").value = m.tipe;
  $("#gmStatus").value = m.status;
  $("#gmUrl").value = "";
  $("#gmJudul").focus();
};
function rProfile() {
  $("#gpName").textContent = me().nama;
  $("#gpMeta").textContent = `Pembina ${mine.length} ekstrakurikuler`;
  $("#gpNama").value = me().nama;
  $("#gpEmail").value = me().email;
  $("#gpNip").value = me().nip_nuptk || "";
  $("#gpHp").value = me().no_hp || "";
  $("#gpEkskul").innerHTML =
    mine
      .map(
        (e) =>
          `<a class="item" href="#guru-anggota/${e.id}">${thumb(e)}<div class="grow"><b>${esc(e.n)}</b><small>${esc(e.hari)} · ${esc(e.jam)}</small></div></a>`,
      )
      .join("") || '<p class="muted">Belum ada ekskul binaan.</p>';
}
setupProfile("guru");
function prepareSelects() {
  for (const id of ["mentorCourse", "achievementCourse", "scheduleCourse", "taskCourse"])
    $("#" + id).innerHTML = courseOptions(true);
  $("#newsCourse").innerHTML =
    '<option value="0">Umum (seluruh siswa)</option>' + courseOptions(true);
  $("#mentorUser").innerHTML = B.teachers
    .map((t) => `<option value="${t.id}">${esc(t.nama)}</option>`)
    .join("");
  $("#courseCategory").innerHTML = B.categories
    .map((c) => `<option value="${c.id}">${esc(c.nama)}</option>`)
    .join("");
  $("#achievementYear").value = B.today.slice(0, 4);
}
prepareSelects();
function rCourses() {
  $("#renewableList").innerHTML = (B.renewableCourses || [])
    .map(
      (e) =>
        `<div class="notice"><p>${esc(e.nama)} · Binaan dari tahun sebelumnya</p><button class="btn ghost sm" type="button" data-renew="${e.id}">Lanjutkan binaan tahun ini</button></div>`,
    )
    .join("");
  $("#courseList").innerHTML =
    mine
      .map(
        (e) =>
          `<div class="item"><div class="grow"><b>${esc(e.n)}</b><small>${e.aktif ? "Aktif" : "Nonaktif"} · ${e.anggota} anggota · kuota ${e.kuota}</small><small>${esc(e.pembina)}</small></div><button class="btn ghost sm" type="button" data-edit-course="${e.dbid}">Ubah</button><button class="btn ghost sm bad" type="button" data-delete-course="${e.dbid}">Hapus</button></div>`,
      )
      .join("") ||
    emptyState("grid", "Belum ada ekskul", "Gunakan form untuk membuat ekskul pertama.");
}
bindForm("courseForm", "ekskul");
bindForm("mentorForm", "ekskul");
bindForm("achievementForm", "ekskul");
$("#newCourse").onclick = () => {
  $("#courseForm").reset();
  $("#courseId").value = 0;
  $("#courseFormTitle").textContent = "Ekskul baru";
  $("#courseName").focus();
};
$("#courseList").onclick = (event) => {
  const delBtn = event.target.closest("[data-delete-course]");
  if (delBtn) {
    const e = mine.find((e) => e.dbid === Number(delBtn.dataset.deleteCourse));
    if (!e) return;
    confirmAction(
      `Hapus ekskul ${e.n}?`,
      "Semua jadwal, materi, tugas, pendaftaran, absensi, dan pengumuman ekskul ini pada seluruh tahun ajaran akan dihapus permanen. Siswa yang terdaftar dapat memilih ekskul lain.",
      (button) => save("ekskul", { action: "hapus", ekskul_id: e.dbid }, button),
    );
    return;
  }
  const button = event.target.closest("[data-edit-course]");
  if (!button) return;
  const e = mine.find((e) => e.dbid === Number(button.dataset.editCourse));
  if (!e) return;
  const values = {
    courseId: e.dbid,
    courseName: e.n,
    courseCode: e.id,
    courseCategory: e.kategori_id,
    courseType: e.tipe,
    courseQuota: e.kuota,
    courseDescription: e.desk,
    courseColor: e.c,
    courseActive: e.aktif ? "1" : "0",
    coursePopular: e.populer ? "1" : "0",
  };
  for (const [id, value] of Object.entries(values)) $("#" + id).value = value;
  $("#courseFormTitle").textContent = "Ubah " + e.n;
  $("#coursePhotoDefault").value = "";
  $("#courseName").focus();
};
function rSchedule() {
  const items = mine.flatMap((e) => e.jadwal.map((j) => ({ e, j })));
  $("#scheduleList").innerHTML =
    items
      .map(
        ({ e, j }) =>
          `<div class="item"><div class="grow"><b>${esc(e.n)} · ${esc(j.hari)}</b><small>${esc(j.jam_mulai.slice(0, 5))}–${esc(j.jam_selesai.slice(0, 5))} · ${esc(j.tempat)}</small></div><button class="btn ghost sm" type="button" data-edit-schedule="${j.id}">Ubah</button><button class="btn ghost sm" type="button" data-delete-schedule="${j.id}" data-course="${e.dbid}">Hapus</button></div>`,
      )
      .join("") ||
    emptyState("calendar", "Belum ada jadwal", "Tambahkan jadwal untuk ekskul binaan.");
}
bindForm("scheduleForm", "ekskul");
$("#newSchedule").onclick = () => {
  $("#scheduleForm").reset();
  $("#scheduleId").value = 0;
};
$("#scheduleList").onclick = (event) => {
  const edit = event.target.closest("[data-edit-schedule]"),
    del = event.target.closest("[data-delete-schedule]");
  if (del) {
    confirmAction(
      "Hapus jadwal?",
      "Absensi tidak akan dibuka pada hari yang dihapus, kecuali ada jadwal lain.",
      (button) =>
        save(
          "ekskul",
          {
            action: "hapus_jadwal",
            id: Number(del.dataset.deleteSchedule),
            ekskul_id: Number(del.dataset.course),
          },
          button,
        ),
    );
    return;
  }
  if (!edit) return;
  const schedules = mine.flatMap((e) => e.jadwal),
    j = schedules.find((j) => Number(j.id) === Number(edit.dataset.editSchedule));
  if (!j) return;
  $("#scheduleId").value = j.id;
  $("#scheduleCourse").value = j.ekskul_id;
  $("#scheduleDay").value = j.hari;
  $("#scheduleStart").value = j.jam_mulai.slice(0, 5);
  $("#scheduleEnd").value = j.jam_selesai.slice(0, 5);
  $("#schedulePlace").value = j.tempat;
  $("#schedulePlace").focus();
};
function rTasks() {
  $("#teacherTaskList").innerHTML =
    TUGAS.map(
      (t) =>
        `<div class="item"><div class="grow"><b>${esc(t.judul)}</b><small>${esc(ekById(t.ek)?.n)} · ${esc(t.status)} · ${fmt(t.tenggat)} ${time(t.tenggat)}</small></div>${Number(t.guru_id) === Number(me().id) ? `<button class="btn ghost sm" type="button" data-edit-task="${t.id}">Ubah</button>` : ""}</div>`,
    ).join("") || emptyState("task", "Belum ada tugas", "Terbitkan tugas pertama melalui form.");
  $("#submissionList").innerHTML =
    B.submissions
      .map(
        (s) =>
          `<article class="request-card"><h3>${esc(s.siswa)} · ${esc(s.judul)}</h3><p>${esc(s.ekskul)} · ${fmt(s.dikumpulkan_pada)}</p><div class="prose">${paragraphs(s.catatan)}</div>${s.url ? `<a class="attachment-link" href="${esc(s.url)}">Unduh ${esc(s.nama_berkas)}</a>` : '<p class="muted">Tanpa berkas.</p>'}</article>`,
      )
      .join("") ||
    emptyState("file", "Belum ada pengumpulan", "Jawaban siswa akan tampil di sini.");
  $("#taskForm [type=submit]").disabled = !mine.length;
}
bindForm("taskForm", "tugas");
$("#newTask").onclick = () => {
  $("#taskForm").reset();
  $("#taskId").value = 0;
};
$("#teacherTaskList").onclick = (event) => {
  const b = event.target.closest("[data-edit-task]");
  if (!b) return;
  const t = TUGAS.find((t) => Number(t.id) === Number(b.dataset.editTask));
  if (!t) return;
  $("#taskId").value = t.id;
  $("#taskCourse").value = t.ekskul_id;
  $("#taskTitle").value = t.judul;
  $("#taskDescription").value = t.deskripsi;
  $("#taskDeadline").value = t.tenggat.replace(" ", "T").slice(0, 16);
  $("#taskStatus").value = t.status;
  $("#taskTitle").focus();
};
function rNews() {
  $("#teacherNewsList").innerHTML =
    PENGUMUMAN.map(
      (n) =>
        `<article class="request-card"><h3>${esc(n.judul)}</h3><p>${esc(n.kategori)} · ${esc(n.status)} · ${esc(n.penulis || "Pembina")}</p><div class="prose">${paragraphs(n.isi)}</div>${Number(n.penulis_id) === Number(me().id) ? `<div class="row"><button class="btn ghost sm" type="button" data-edit-news="${n.id}">Ubah</button><button class="btn ghost sm" type="button" data-delete-news="${n.id}">Hapus</button></div>` : ""}</article>`,
    ).join("") ||
    emptyState(
      "bell",
      "Belum ada pengumuman",
      "Tambahkan informasi umum atau informasi khusus ekskul.",
    );
}
bindForm("newsForm", "pengumuman");
$("#newNews").onclick = () => {
  $("#newsForm").reset();
  $("#newsId").value = 0;
};
$("#teacherNewsList").onclick = (event) => {
  const edit = event.target.closest("[data-edit-news]"),
    del = event.target.closest("[data-delete-news]");
  if (del) {
    confirmAction("Hapus pengumuman?", "Pengumuman tidak lagi tampil bagi siswa.", (button) =>
      save("pengumuman", { action: "hapus", id: Number(del.dataset.deleteNews) }, button),
    );
    return;
  }
  if (!edit) return;
  const n = PENGUMUMAN.find((n) => Number(n.id) === Number(edit.dataset.editNews));
  if (!n) return;
  $("#newsId").value = n.id;
  $("#newsCourse").value = n.ekskul_id || 0;
  $("#newsTitle").value = n.judul;
  $("#newsCategory").value = n.kategori;
  $("#newsBody").value = n.isi;
  $("#newsStatus").value = n.status;
  $("#newsTitle").focus();
};
function rMaster() {
  $("#masterList").innerHTML =
    `<p><b>Kategori:</b> ${B.categories.map((c) => esc(c.kode) + " — " + esc(c.nama)).join(", ")}</p><p style="margin-top:12px"><b>Jurusan:</b> ${B.jurusan.map((c) => esc(c.nama)).join(", ")}</p><p style="margin-top:12px"><b>Tahun ajaran:</b> ${B.years.map((y) => esc(y.nama)).join(", ")}. Aktif: ${esc(B.year.nama)}.</p>`;
}
for (const id of ["categoryForm", "majorForm", "yearForm"]) bindForm(id, "master");
startApp({
  role: "guru",
  home: "guru-dashboard",
  profile: "guru-profil",
  nav: [
    { group: "Pembina" },
    ["guru-dashboard", "Dashboard", "home"],
    ["guru-pendaftaran", "Pendaftaran", "users"],
    ["guru-anggota", "Anggota & Absensi", "check"],
    { group: "Kegiatan" },
    ["guru-ekskul", "Kelola Ekskul", "grid"],
    ["guru-jadwal", "Jadwal Kegiatan", "calendar"],
    ["guru-materi", "Materi", "book"],
    ["guru-tugas", "Tugas & Jawaban", "task"],
    ["guru-pengumuman", "Pengumuman", "bell"],
    { group: "Pengaturan" },
    ["guru-master", "Data Referensi", "grid"],
    ["guru-profil", "Profil", "user"],
  ],
  tabs: [
    ["guru-dashboard", "Beranda", "home"],
    ["guru-pendaftaran", "Pendaftar", "users"],
    ["guru-anggota", "Absensi", "check"],
    ["guru-materi", "Materi", "book"],
    ["guru-profil", "Profil", "user"],
  ],
  pages: {
    "guru-dashboard": { title: "Dashboard Pembina", render: rDashboard },
    "guru-pendaftaran": { title: "Pendaftaran Siswa", render: rRequests },
    "guru-anggota": { title: "Anggota & Absensi", render: rMembers },
    "guru-ekskul": { title: "Kelola Ekskul", render: rCourses },
    "guru-jadwal": { title: "Jadwal Kegiatan", render: rSchedule },
    "guru-materi": { title: "Kelola Materi", render: rMaterials },
    "guru-tugas": { title: "Tugas & Pengumpulan", render: rTasks },
    "guru-pengumuman": { title: "Pengumuman", render: rNews },
    "guru-master": { title: "Data Referensi", render: rMaster },
    "guru-profil": { title: "Profil Pembina", render: rProfile },
  },
});

$("#renewableList").onclick = (event) => {
  const b = event.target.closest("[data-renew]");
  if (b)
    confirmAction(
      "Lanjutkan binaan?",
      "Penugasan ditambahkan untuk tahun ajaran " + B.year.nama,
      (button) =>
        save("ekskul", { action: "lanjut_tahun", ekskul_id: Number(b.dataset.renew) }, button),
    );
};

$("#newMaterial").onclick = () => {
  $("#gmForm").reset();
  $("#gmId").value = 0;
  $("#gmForm h3").textContent = "Materi baru";
  $("#gmJudul").focus();
};


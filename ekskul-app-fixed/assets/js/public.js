/* Form akun mengirim ke api/auth.php; keputusan login datang dari server. */
function mark(input, bad) {
  input.closest(".field").classList.toggle("bad", bad);
  input.setAttribute("aria-invalid", String(bad));
  return !bad;
}
function feedback(form, message) {
  const el = form.querySelector(".form-feedback");
  el.hidden = false;
  el.textContent = message;
  el.focus();
}
for (const form of $$("#loginForm,#guruLoginForm"))
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    const teacher = form.id === "guruLoginForm",
      identity = $(teacher ? "#guruUser" : "#lu"),
      password = $(teacher ? "#guruPassword" : "#lp");
    if (![mark(identity, !identity.value.trim()), mark(password, !password.value)].every(Boolean)) {
      form.querySelector("[aria-invalid=true]").focus();
      return;
    }
    const button = form.querySelector("[type=submit]");
    button.disabled = true;
    try {
      const result = await request("auth", {
        action: "login",
        identitas: identity.value.trim(),
        password: password.value,
      });
      location.href = result.redirect;
    } catch (error) {
      feedback(form, error.message);
      password.value = "";
      button.disabled = false;
    }
  });
$("#regForm")?.addEventListener("submit", async (event) => {
  event.preventDefault();
  const form = event.currentTarget;
  const valid = [
    mark($("#rn"), $("#rn").value.trim().length < 2),
    mark($("#ru"), !/^[a-zA-Z0-9._-]{3,80}$/.test($("#ru").value)),
    mark($("#re"), !/^\S+@\S+\.\S+$/.test($("#re").value)),
    mark($("#rp"), $("#rp").value.length < 8),
    mark($("#rc"), $("#rc").value !== $("#rp").value),
  ].every(Boolean);
  if (!valid) {
    form.querySelector("[aria-invalid=true]").focus();
    return;
  }
  const button = form.querySelector("[type=submit]");
  button.disabled = true;
  try {
    const result = await request("auth", {
      action: "register",
      nama: $("#rn").value.trim(),
      username: $("#ru").value.trim(),
      email: $("#re").value.trim(),
      password: $("#rp").value,
      konfirmasi_password: $("#rc").value,
    });
    location.href = result.redirect;
  } catch (error) {
    feedback(form, error.message);
    button.disabled = false;
  }
});
$$("[data-toggle-password]").forEach((button) =>
  button.addEventListener("click", () => {
    const input = $("#" + button.dataset.togglePassword),
      show = input.type === "password";
    input.type = show ? "text" : "password";
    button.setAttribute("aria-pressed", String(show));
    button.setAttribute("aria-label", show ? "Sembunyikan password" : "Tampilkan password");
  }),
);
$("#toggleGuru")?.addEventListener("click", (event) => {
  const input = $("#guruPassword"),
    show = input.type === "password";
  input.type = show ? "text" : "password";
  event.currentTarget.setAttribute("aria-pressed", String(show));
  event.currentTarget.setAttribute(
    "aria-label",
    show ? "Sembunyikan password" : "Tampilkan password",
  );
});
if ($("#regForm") && new URLSearchParams(location.search).has("registered")) {
  feedback($("#loginForm"), "Akun siswa berhasil dibuat. Silakan masuk menggunakan akun baru.");
}
// Halaman pembina hanya membutuhkan form di atas.
if ($("#cards")) {
  const links = [
    ["landing", "Beranda"],
    ["about", "Tentang"],
    ["list", "Ekstrakurikuler"],
  ];
  function header() {
    const items = links
      .map(([id, label]) => `<a href="#${id}" data-nav="${id}">${label}</a>`)
      .join("");
    const destination = B.user ? (B.user.role === "guru" ? "guru.php" : "siswa.php") : "#login";
    return `<header class="topbar"><div class="wrap navbar-inner"><a href="#landing" class="brand-link"><span class="brand-mark"><img src="Media/logo.jpeg" alt="" width="46" height="46"></span><span class="brand-text"><b>SMK Negeri 5 Telkom</b><small>Banda Aceh · Ekstrakurikuler</small></span></a><nav class="nav-links" aria-label="Menu utama">${items}<a href="guru-login.php">Pembina</a><a href="${destination}" class="btn sm">${B.user ? "Dashboard" : "Masuk siswa"} ↗</a></nav><button class="burger" type="button" aria-label="Buka menu" aria-expanded="false">☰</button></div><nav class="menu-pop glass-light" hidden aria-label="Menu seluler">${items}<a href="${destination}">${B.user ? "Dashboard" : "Masuk siswa"}</a><a href="guru-login.php">Masuk pembina</a><a href="#register">Buat akun siswa</a></nav></header>`;
  }
  $$("[data-header]").forEach((el) => (el.outerHTML = header()));
  const closeMenus = () => {
    $$(".menu-pop").forEach((el) => (el.hidden = true));
    $$(".burger").forEach((b) => b.setAttribute("aria-expanded", "false"));
  };
  document.addEventListener("click", (event) => {
    const button = event.target.closest(".burger");
    if (button) {
      const menu = button.closest("header").querySelector(".menu-pop"),
        open = menu.hidden;
      closeMenus();
      menu.hidden = !open;
      button.setAttribute("aria-expanded", String(open));
    } else if (!event.target.closest(".menu-pop")) closeMenus();
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      const active = $(".burger[aria-expanded=true]");
      closeMenus();
      active?.focus();
    }
  });
  $("#heroCount").textContent = EKSKUL.filter((e) => e.aktif).length;
  $("#heroCategories").textContent = B.categories.length;
  $("#popular").innerHTML =
    EKSKUL.filter((e) => e.populer && e.aktif)
      .slice(0, 6)
      .map(
        (e) =>
          `<article class="pop glass-light"><div class="pop-photo" style="background-image:url('${esc(e.foto)}')"></div><div><small>${esc(e.kat)} · ${esc(e.tipe)}</small><b>${esc(e.n)}</b><a class="more" href="#list">Lihat kegiatan ↗</a></div></article>`,
      )
      .join("") ||
    '<p class="empty">Kegiatan akan tampil setelah pembina menambahkan data ekskul.</p>';
  $("#chips").innerHTML = [{ kode: "Semua", nama: "Semua" }, ...B.categories]
    .map(
      (c) =>
        `<button type="button" class="chip ${c.kode === "Semua" ? "on" : ""}" data-f="${esc(c.kode)}" aria-pressed="${c.kode === "Semua"}">${esc(c.kode === "Semua" ? "Semua" : c.nama)}<em>${EKSKUL.filter((e) => e.aktif && (c.kode === "Semua" || e.kat === c.kode)).length}</em></button>`,
    )
    .join("");
  let filter = "Semua";
  function renderList() {
    const q = $("#q").value.trim().toLowerCase(),
      items = EKSKUL.filter(
        (e) =>
          e.aktif &&
          (filter === "Semua" || e.kat === filter) &&
          `${e.n} ${e.desk} ${e.tipe}`.toLowerCase().includes(q),
      );
    $("#resultInfo").textContent =
      `Menampilkan ${items.length} ekstrakurikuler · Tahun ajaran ${B.year.nama}`;
    $("#cards").innerHTML =
      items
        .map(
          (e) =>
            `<article class="card glass-light"><div class="card-photo" style="background-image:url('${esc(e.foto)}')"><span class="card-tag">${esc(e.kat)}</span></div><div class="card-body"><small class="card-kicker">${esc(e.tipe)}</small><b>${esc(e.n)}</b><span class="card-meta">${esc(e.hari)} · ${esc(e.jam)}</span><small class="muted">Sisa ${e.sisa} dari ${e.kuota} tempat</small><a class="btn sm" href="${B.user?.role === "siswa" ? "siswa.php#siswa-detail/" + e.id : "#login"}">Lihat & daftar ↗</a></div></article>`,
        )
        .join("") ||
      '<div class="empty">Belum ada kegiatan yang sesuai. Coba kata kunci atau kategori lain.</div>';
  }
  $("#q").addEventListener("input", renderList);
  $("#chips").addEventListener("click", (event) => {
    const b = event.target.closest("[data-f]");
    if (!b) return;
    filter = b.dataset.f;
    $$("#chips .chip").forEach((c) => {
      c.classList.toggle("on", c === b);
      c.setAttribute("aria-pressed", String(c === b));
    });
    renderList();
  });
  const pages = ["landing", "about", "list", "login", "register"];
  function route() {
    const id = pages.includes(location.hash.slice(1)) ? location.hash.slice(1) : "landing";
    pages.forEach((name) => {
      const el = $("#" + name);
      el.classList.toggle("active", name === id);
      el.setAttribute("aria-hidden", String(name !== id));
    });
    $$("[data-nav]").forEach((a) =>
      a.dataset.nav === id
        ? a.setAttribute("aria-current", "page")
        : a.removeAttribute("aria-current"),
    );
    closeMenus();
    window.scrollTo(0, 0);
    const title = $("#" + id + " h1") || $("#" + id + " h2");
    if (title) {
      title.tabIndex = -1;
      title.focus({ preventScroll: true });
    }
  }
  window.addEventListener("hashchange", route);
  renderList();
  route();
}

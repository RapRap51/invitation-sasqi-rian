/* ==========================================================
   Check-in Manual — live search & check-in tanpa reload (AJAX).
   Tanpa JavaScript, form biasa tetap jalan.
========================================================== */
(() => {
    "use strict";

    const form = document.getElementById("manualSearchForm");
    const input = document.getElementById("manualSearch");
    const results = document.getElementById("manualResults");
    const toast = document.getElementById("manualToast");
    if (!form || !input || !results) return;

    const csrf = form.dataset.csrf;

    const escape = value => String(value ?? "").replace(/[&<>"']/g, c => (
        { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]
    ));

    let toastTimer;
    function showToast(message, ok) {
        toast.textContent = (ok ? "✓ " : "") + message;
        toast.className = "mc-toast " + (ok ? "is-ok" : "is-error");
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 3500);
    }

    function checkinHtml(guest) {
        return guest.arrived
            ? '<div class="mc-status is-arrived">✓ Sudah check-in</div>'
            : '<div class="mc-status">Belum check-in</div>'
              + '<button type="button" class="admin-btn admin-btn-success mc-checkin-btn" data-url="'
              + escape(guest.confirm_url) + '" data-name="' + escape(guest.name) + '">✓ Check-in</button>';
    }

    function cardHtml(guest) {
        return '<article class="admin-card mc-guest">'
            + '<h3>' + escape(guest.name) + '</h3>'
            + '<dl class="mc-info">'
            + '<div><dt>No HP</dt><dd>' + escape(guest.phone || "-") + '</dd></div>'
            + '<div><dt>Jumlah</dt><dd>' + escape(guest.invitation_count) + ' orang</dd></div>'
            + '<div><dt>Kode</dt><dd><span class="admin-code">' + escape(guest.code) + '</span></dd></div>'
            + '</dl>'
            + '<div class="mc-checkin">' + checkinHtml(guest) + '</div>'
            + '</article>';
    }

    function render(guests, query) {
        if (!query) {
            results.innerHTML = '<p class="mc-hint">Ketik minimal 2 huruf untuk mencari tamu.</p>';
            return;
        }
        results.innerHTML = guests.length
            ? guests.map(cardHtml).join("")
            : '<div class="admin-card admin-empty">Tidak ditemukan tamu dengan pencarian: <strong>'
              + escape(query) + '</strong></div>';
    }

    let controller = null;
    let timer = null;

    async function search() {
        const query = input.value.trim();
        const url = new URL(form.action);
        url.searchParams.set("search", query);

        if (controller) controller.abort();
        if (query.length < 2) {
            form.classList.remove("is-loading");
            render([], "");
            history.replaceState(null, "", form.dataset.resetUrl);
            return;
        }

        controller = new AbortController();
        form.classList.add("is-loading");
        try {
            const res = await fetch(url, {
                headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
                signal: controller.signal
            });
            if (!res.ok) throw new Error(res.status);
            const data = await res.json();
            render(data.guests, query);
            history.replaceState(null, "", url);
            form.classList.remove("is-loading");
        } catch (e) {
            if (e.name === "AbortError") return;
            form.classList.remove("is-loading");
            showToast("Pencarian gagal. Periksa koneksi lalu coba lagi.", false);
        }
    }

    input.addEventListener("input", () => {
        clearTimeout(timer);
        timer = setTimeout(search, 250);
    });

    input.addEventListener("keydown", event => {
        if (event.key === "Escape" && input.value) {
            input.value = "";
            search();
        }
    });

    form.addEventListener("submit", event => {
        event.preventDefault();
        clearTimeout(timer);
        search();
    });

    // Check-in tanpa reload: kartu langsung berubah jadi "Sudah check-in".
    results.addEventListener("click", async event => {
        const button = event.target.closest(".mc-checkin-btn[data-url]");
        if (!button) return;
        if (!confirm("Konfirmasi check-in " + button.dataset.name + "?")) return;

        button.disabled = true;
        button.textContent = "Memproses...";
        const card = button.closest(".mc-guest");
        const area = button.closest(".mc-checkin");

        try {
            const res = await fetch(button.dataset.url, {
                method: "POST",
                headers: { "Accept": "application/json", "X-CSRF-TOKEN": csrf, "X-Requested-With": "XMLHttpRequest" }
            });
            const data = await res.json().catch(() => ({}));
            if (!data.arrived) throw new Error(data.message || res.status);
            area.innerHTML = '<div class="mc-status is-arrived">✓ Sudah check-in</div>';
            card.classList.add("is-just-arrived");
            showToast(data.message || "Check-in berhasil.", res.ok);
        } catch (e) {
            button.disabled = false;
            button.textContent = "✓ Check-in";
            showToast("Check-in gagal disimpan. Coba lagi.", false);
        }
    });

    // Hasil dari server (mis. setelah refresh dengan ?search=) dibuat seragam dengan versi AJAX.
    if (input.value.trim().length >= 2) search();
})();

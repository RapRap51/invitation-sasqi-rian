/* ==========================================================
   Daftar Tamu — kirim undangan via WhatsApp + live search
   - "Kirim WA" membuka WhatsApp (aplikasi / web / HP) dengan pesan terisi,
     lalu menandai tamu "Terkirim".
   - Checklist di kolom WhatsApp mengubah status secara manual.
   - Kirim berurutan: centang beberapa tamu, lalu tekan tombol berulang kali.
   - Live search (AJAX): ketik di kolom cari, tab filter & halaman tabel
     dimuat ulang tanpa refresh halaman.
========================================================== */
(() => {
    "use strict";

    const panel = document.getElementById("waPanel");
    const filterForm = document.getElementById("guestFilter");
    const results = document.getElementById("guestResults");
    if (!panel || !results) return;

    const csrf = panel.dataset.csrf;
    const templateSelect = document.getElementById("waTemplate");
    const modeButtons = [...document.querySelectorAll(".wa-segment-btn")];
    const queueBtn = document.getElementById("waQueueBtn");
    const sentCount = document.getElementById("waSentCount");
    const totalCount = document.getElementById("waTotalCount");
    const sentBar = document.getElementById("waSentBar");

    const rows = () => [...results.querySelectorAll(".wa-row")];
    const selectAll = () => results.querySelector("#waSelectAll");

    const store = {
        get: key => { try { return localStorage.getItem(key); } catch (e) { return null; } },
        set: (key, value) => { try { localStorage.setItem(key, value); } catch (e) { /* mode privat */ } }
    };

    // HP / tablet: wa.me langsung membuka aplikasi WhatsApp di perangkat itu.
    const isMobile = window.matchMedia("(pointer: coarse)").matches && window.innerWidth < 900;

    /* ---------- Pilihan "kirim sebagai" & "buka di" (diingat di browser) ---------- */
    if (templateSelect) {
        const saved = store.get("wa-template");
        if (saved && templateSelect.querySelector(`option[value="${saved}"]`)) templateSelect.value = saved;
        templateSelect.addEventListener("change", () => store.set("wa-template", templateSelect.value));
    }

    let mode = store.get("wa-mode") === "web" ? "web" : "app";
    function setMode(next) {
        mode = next;
        store.set("wa-mode", next);
        modeButtons.forEach(btn => {
            const active = btn.dataset.mode === next;
            btn.classList.toggle("is-active", active);
            btn.setAttribute("aria-checked", active ? "true" : "false");
        });
    }
    modeButtons.forEach(btn => btn.addEventListener("click", () => setMode(btn.dataset.mode)));
    setMode(mode);
    // Di HP pilihan ini tidak berlaku (selalu membuka aplikasi WhatsApp di HP).
    if (isMobile && modeButtons[0]) modeButtons[0].closest(".wa-control").hidden = true;

    /* ---------- Link WhatsApp ---------- */
    function whatsappUrl(phone, text) {
        const t = encodeURIComponent(text);
        if (isMobile) return phone ? `https://wa.me/${phone}?text=${t}` : `https://wa.me/?text=${t}`;
        if (mode === "web") return `https://web.whatsapp.com/send?${phone ? `phone=${phone}&` : ""}text=${t}`;
        return `whatsapp://send?${phone ? `phone=${phone}&` : ""}text=${t}`;
    }

    function openWhatsApp(url) {
        if (url.startsWith("whatsapp://")) {
            window.location.href = url; // aplikasi desktop
        } else {
            // Satu tab WhatsApp Web dipakai ulang supaya tidak membuka banyak tab.
            const win = window.open(url, isMobile ? "_blank" : "whatsapp-web");
            if (win) win.focus();
        }
    }

    /* ---------- Status terkirim ---------- */
    function updateProgress(delta) {
        if (!sentCount) return;
        const total = Number(totalCount ? totalCount.textContent : 0);
        const sent = Math.max(0, Number(sentCount.textContent) + delta);
        sentCount.textContent = sent;
        if (sentBar) sentBar.style.width = (total ? Math.round(sent / total * 100) : 0) + "%";
    }

    function renderStatus(row, data) {
        const label = row.querySelector(".wa-status");
        const text = row.querySelector(".wa-status-text");
        label.classList.toggle("is-sent", data.sent);
        row.querySelector(".wa-sent-toggle").checked = data.sent;
        text.textContent = data.sent ? "Terkirim" : "Belum";
        if (data.sent) {
            const small = document.createElement("small");
            small.textContent = data.sent_at + (data.sent_as ? " · " + data.sent_as : "");
            text.appendChild(small);
        }
    }

    async function mark(row, sent, templateId) {
        const toggle = row.querySelector(".wa-sent-toggle");
        const wasSent = row.querySelector(".wa-status").classList.contains("is-sent");
        toggle.disabled = true;
        try {
            const res = await fetch(row.dataset.markUrl, {
                method: "POST",
                headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": csrf },
                body: JSON.stringify({ sent, template_id: templateId || null })
            });
            if (!res.ok) throw new Error(res.status);
            const data = await res.json();
            renderStatus(row, data);
            if (data.sent !== wasSent) updateProgress(data.sent ? 1 : -1);
        } catch (e) {
            toggle.checked = wasSent;
            alert("Status WhatsApp gagal disimpan. Muat ulang halaman lalu coba lagi.");
        } finally {
            toggle.disabled = false;
            updateQueue();
        }
    }

    function send(row) {
        if (!templateSelect) return;
        const messages = JSON.parse(row.dataset.messages || "{}");
        const text = messages[templateSelect.value];
        if (!text) return;
        openWhatsApp(whatsappUrl(row.dataset.phone, text));
        mark(row, true, templateSelect.value);
    }

    /* ---------- Kirim berurutan ---------- */
    const selectedRows = () => rows().filter(r => r.querySelector(".wa-select").checked);

    function updateQueue() {
        const all = selectAll();
        if (all) {
            const unsent = rows().filter(r => !r.querySelector(".wa-sent-toggle").checked);
            all.checked = unsent.length > 0 && unsent.every(r => r.querySelector(".wa-select").checked);
        }
        if (!queueBtn) return;
        const queue = selectedRows();
        queueBtn.disabled = queue.length === 0 || !templateSelect;
        queueBtn.textContent = queue.length
            ? `Kirim ke ${queue[0].dataset.name} (${queue.length} tersisa)`
            : "Centang tamu dulu";
    }

    queueBtn?.addEventListener("click", () => {
        const [next] = selectedRows();
        if (!next) return;
        next.querySelector(".wa-select").checked = false;
        send(next);
        updateQueue();
    });

    /* ---------- Aksi di tabel (delegasi, tetap jalan setelah tabel dimuat ulang) ---------- */
    results.addEventListener("click", event => {
        const sendBtn = event.target.closest(".wa-send");
        if (sendBtn) send(sendBtn.closest(".wa-row"));

        const pageLink = event.target.closest(".admin-pagination a[href]");
        if (pageLink) {
            event.preventDefault();
            load(pageLink.href, { scroll: true });
        }
    });

    results.addEventListener("change", event => {
        const target = event.target;
        if (target.matches(".wa-sent-toggle")) {
            mark(target.closest(".wa-row"), target.checked);
        } else if (target.matches(".wa-select")) {
            updateQueue();
        } else if (target.id === "waSelectAll") {
            // Pilih semua = semua tamu di halaman ini yang belum dikirimi.
            rows().forEach(r => {
                const sent = r.querySelector(".wa-sent-toggle").checked;
                r.querySelector(".wa-select").checked = target.checked && !sent;
            });
            updateQueue();
        }
    });

    /* ---------- Live search (AJAX) ---------- */
    let controller = null;
    let timer = null;

    async function load(url, { scroll = false } = {}) {
        if (controller) controller.abort();
        controller = new AbortController();
        filterForm?.classList.add("is-loading");
        results.classList.add("is-loading");
        try {
            const res = await fetch(url, {
                headers: { "X-Requested-With": "XMLHttpRequest", "Accept": "text/html" },
                signal: controller.signal
            });
            if (!res.ok) throw new Error(res.status);
            const doc = new DOMParser().parseFromString(await res.text(), "text/html");

            const nextResults = doc.getElementById("guestResults");
            const nextTabs = doc.getElementById("guestTabs");
            if (!nextResults) throw new Error("hasil tidak ditemukan");
            results.innerHTML = nextResults.innerHTML;
            const tabs = document.getElementById("guestTabs");
            if (tabs && nextTabs) tabs.innerHTML = nextTabs.innerHTML;
            ["waSentCount", "waTotalCount"].forEach(id => {
                const el = document.getElementById(id);
                const next = doc.getElementById(id);
                if (el && next) el.textContent = next.textContent;
            });
            updateProgress(0);

            history.replaceState(null, "", url);
            updateQueue();
            if (scroll) results.scrollIntoView({ behavior: "smooth", block: "start" });
        } catch (e) {
            if (e.name !== "AbortError") window.location.href = url; // cadangan: muat halaman biasa
        } finally {
            if (controller && !controller.signal.aborted) {
                filterForm?.classList.remove("is-loading");
                results.classList.remove("is-loading");
            }
        }
    }

    function searchUrl() {
        const params = new URLSearchParams(new FormData(filterForm));
        [...params.keys()].forEach(key => { if (!params.get(key)) params.delete(key); });
        const query = params.toString();
        return filterForm.action + (query ? "?" + query : "");
    }

    if (filterForm) {
        const search = document.getElementById("guestSearch");
        const waInput = document.getElementById("guestWa");

        search?.addEventListener("input", () => {
            clearTimeout(timer);
            timer = setTimeout(() => load(searchUrl()), 300);
        });

        search?.addEventListener("keydown", event => {
            if (event.key === "Escape" && search.value) {
                search.value = "";
                clearTimeout(timer);
                load(searchUrl());
            }
        });

        filterForm.addEventListener("submit", event => {
            event.preventDefault();
            clearTimeout(timer);
            load(searchUrl());
        });

        filterForm.addEventListener("click", event => {
            const tab = event.target.closest(".wa-tab[data-wa]");
            if (!tab) return;
            event.preventDefault();
            if (waInput) waInput.value = tab.dataset.wa;
            filterForm.querySelectorAll(".wa-tab").forEach(t => t.classList.toggle("is-active", t === tab));
            load(searchUrl());
        });
    }

    updateQueue();
})();

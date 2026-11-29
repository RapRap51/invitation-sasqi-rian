/* ==========================================================
   Kelola Ucapan — hapus ucapan tanpa reload, hapus beberapa
   sekaligus, dan live search (AJAX).
========================================================== */
(() => {
    "use strict";

    const filter = document.getElementById("wishFilter");
    const results = document.getElementById("wishResults");
    if (!filter || !results) return;

    const csrf = filter.dataset.csrf;
    const search = document.getElementById("wishSearch");
    const selectAll = document.getElementById("wishSelectAll");
    const bulkBtn = document.getElementById("wishBulkDelete");
    const totalEl = document.getElementById("wishTotal");

    const items = () => [...results.querySelectorAll(".wish-item")];
    const selected = () => items().filter(item => item.querySelector(".wish-select").checked);

    function updateBulk() {
        const count = selected().length;
        bulkBtn.disabled = count === 0;
        bulkBtn.textContent = count ? `Hapus terpilih (${count})` : "Hapus terpilih";
        const all = items();
        selectAll.checked = all.length > 0 && count === all.length;
        selectAll.disabled = all.length === 0;
    }

    function setTotal(total) {
        if (totalEl && total !== undefined) totalEl.textContent = total;
    }

    function removeItems(list) {
        list.forEach(item => {
            item.classList.add("is-removing");
            setTimeout(() => item.remove(), 300);
        });
        setTimeout(() => {
            // Halaman jadi kosong → muat ulang daftar sesuai isi kolom cari saat ini.
            if (!items().length && !controller) load(searchUrl());
            updateBulk();
        }, 320);
    }

    async function request(url, options) {
        const res = await fetch(url, {
            ...options,
            headers: { "Accept": "application/json", "Content-Type": "application/json", "X-CSRF-TOKEN": csrf }
        });
        if (!res.ok) throw new Error(res.status);
        return res.json();
    }

    // Hapus satu ucapan
    results.addEventListener("submit", async event => {
        const form = event.target.closest(".wish-delete-form");
        if (!form) return;
        event.preventDefault();
        const item = form.closest(".wish-item");
        if (!confirm(`Hapus ucapan dari ${item.dataset.name}? Ucapan ini tidak bisa dikembalikan.`)) return;

        const button = form.querySelector("button");
        button.disabled = true;
        try {
            const data = await request(item.dataset.deleteUrl, { method: "DELETE" });
            setTotal(data.total);
            removeItems([item]);
        } catch (e) {
            button.disabled = false;
            alert("Ucapan gagal dihapus. Muat ulang halaman lalu coba lagi.");
        }
    });

    // Hapus beberapa sekaligus
    bulkBtn.addEventListener("click", async () => {
        const list = selected();
        if (!list.length) return;
        if (!confirm(`Hapus ${list.length} ucapan terpilih? Ucapan yang dihapus tidak bisa dikembalikan.`)) return;

        bulkBtn.disabled = true;
        try {
            const data = await request(filter.dataset.bulkUrl, {
                method: "POST",
                body: JSON.stringify({ ids: list.map(item => Number(item.dataset.id)) })
            });
            setTotal(data.total);
            removeItems(list);
        } catch (e) {
            alert("Ucapan gagal dihapus. Muat ulang halaman lalu coba lagi.");
            updateBulk();
        }
    });

    results.addEventListener("change", event => {
        if (event.target.matches(".wish-select")) updateBulk();
    });

    selectAll.addEventListener("change", () => {
        items().forEach(item => { item.querySelector(".wish-select").checked = selectAll.checked; });
        updateBulk();
    });

    // Live search & pindah halaman tanpa reload
    let controller = null;
    let timer = null;

    function searchUrl() {
        const query = search.value.trim();
        return filter.action + (query ? "?q=" + encodeURIComponent(query) : "");
    }

    async function load(url) {
        if (controller) controller.abort();
        controller = new AbortController();
        filter.classList.add("is-loading");
        results.classList.add("is-loading");
        try {
            const res = await fetch(url, { headers: { "Accept": "text/html" }, signal: controller.signal });
            if (!res.ok) throw new Error(res.status);
            const doc = new DOMParser().parseFromString(await res.text(), "text/html");
            const next = doc.getElementById("wishResults");
            if (!next) throw new Error("hasil tidak ditemukan");
            results.innerHTML = next.innerHTML;
            setTotal(doc.getElementById("wishTotal")?.textContent);
            history.replaceState(null, "", url);
            updateBulk();
            filter.classList.remove("is-loading");
            results.classList.remove("is-loading");
            controller = null;
        } catch (e) {
            if (e.name !== "AbortError") window.location.href = url;
        }
    }

    search.addEventListener("input", () => {
        clearTimeout(timer);
        timer = setTimeout(() => load(searchUrl()), 300);
    });

    search.addEventListener("keydown", event => {
        if (event.key === "Escape" && search.value) {
            search.value = "";
            load(searchUrl());
        }
    });

    filter.addEventListener("submit", event => {
        event.preventDefault();
        clearTimeout(timer);
        load(searchUrl());
    });

    results.addEventListener("click", event => {
        const link = event.target.closest(".admin-pagination a[href]");
        if (!link) return;
        event.preventDefault();
        load(link.href);
        filter.scrollIntoView({ behavior: "smooth", block: "start" });
    });

    updateBulk();
})();

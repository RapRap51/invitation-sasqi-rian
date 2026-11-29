/* ==========================================================
   Wedding invitation interactions — Sasqia & Rian
========================================================== */
(() => {
    "use strict";

    const cover = document.getElementById("cover");
    const mainContent = document.getElementById("mainContent");
    const music = document.getElementById("music");
    const musicToggle = document.querySelector(".music-toggle");
    // Terjemahan (wedding-i18n.js). Fallback ke teks Indonesia bila file itu tidak dimuat.
    const t = (key, fallback) => (window.weddingI18n ? window.weddingI18n.t(key) : fallback);

    // Sampul memakai video (layer PNG lama sudah tidak dipakai), jadi animasi
    // sampul bisa langsung dimulai tanpa menunggu gambar apa pun.
    window.__coverLayered = false;
    document.dispatchEvent(new CustomEvent("cover:ready", { detail: { layered: false } }));

    // Mode video: sampul diam (freeze) di frame pertama amplop.
    // Saat amplop / tombol diklik, video melompat ke adegan amplop terbuka
    // (OPEN_START-OPEN_END) dan memutarnya perlahan, baru undangan utama tampil.
    const COVER_OPEN_START = 2.6;
    const COVER_OPEN_END = 4.6;
    const COVER_OPEN_RATE = 0.55;   // < 1 = lebih lambat
    const coverVideo = cover ? cover.querySelector(".scene-video") : null;
    let opened = false;
    if (coverVideo) {
        const freeze = () => { if (!opened) { coverVideo.pause(); coverVideo.currentTime = 0; } };
        if (coverVideo.readyState >= 1) freeze();
        else coverVideo.addEventListener("loadedmetadata", freeze, { once: true });

        // Video (10 MB) tidak diunduh di awal (preload="none" + poster), supaya layar amplop
        // cepat tampil. Setelah halaman selesai dimuat, video mulai diunduh di latar belakang
        // agar siap saat amplop dibuka. Bila tamu membuka lebih cepat, undangan tetap terbuka
        // tanpa adegan video.
        const startVideo = () => {
            if (coverVideo.preload === "auto" || opened) return;
            coverVideo.preload = "auto";
            coverVideo.load();
        };
        const whenIdle = () => ("requestIdleCallback" in window
            ? window.requestIdleCallback(startVideo, { timeout: 2500 })
            : window.setTimeout(startVideo, 800));
        if (document.readyState === "complete") whenIdle();
        else window.addEventListener("load", whenIdle, { once: true });
    }

    function afterCoverIntro(done) {
        const videoMode = coverVideo && !window.__coverLayered && coverVideo.readyState >= 2;
        if (!videoMode) return window.setTimeout(done, 1600);
        let finished = false;
        const finish = () => { if (finished) return; finished = true; window.clearInterval(watch); coverVideo.pause(); done(); };
        // Lompat ke adegan amplop terbuka. Bila server tidak mendukung seek
        // (mis. `php artisan serve` tanpa HTTP Range), video tetap diputar dari awal
        // dengan kecepatan normal lalu melambat saat adegan terbuka dimulai.
        coverVideo.currentTime = COVER_OPEN_START;
        coverVideo.playbackRate = 1;
        coverVideo.play().catch(finish);
        const watch = window.setInterval(() => {
            const t = coverVideo.currentTime;
            if (t >= COVER_OPEN_START - 0.05 && coverVideo.playbackRate !== COVER_OPEN_RATE) coverVideo.playbackRate = COVER_OPEN_RATE;
            if (t >= COVER_OPEN_END || coverVideo.ended) finish();
        }, 30);
        // Batas aman: durasi adegan (termasuk kemungkinan putar dari awal) + sedikit jeda.
        window.setTimeout(finish, (COVER_OPEN_START + (COVER_OPEN_END - COVER_OPEN_START) / COVER_OPEN_RATE) * 1000 + 1500);
    }

    function revealMainContent() {
        if (!cover || !mainContent || opened) return;
        opened = true;
        cover.classList.add("is-opening");
        document.dispatchEvent(new CustomEvent("invitation:opening"));
        afterCoverIntro(() => {
            cover.classList.add("is-hidden");
            mainContent.classList.add("is-visible");
            mainContent.setAttribute("aria-hidden", "false");
            document.body.classList.add("invitation-opened");
            initRevealObserver();
            if (coverVideo) window.setTimeout(() => coverVideo.pause(), 900);
            document.dispatchEvent(new CustomEvent("invitation:opened"));
        });
    }

    window.openInvitation = function openInvitation() {
        if (opened) return;
        revealMainContent();
        if (music) {
            music.volume = 0.45;
            music.play().then(() => setMusicState(true)).catch(() => setMusicState(false));
        }
    };

    function setMusicState(playing) {
        if (!musicToggle) return;
        musicToggle.classList.toggle("is-playing", playing);
        musicToggle.setAttribute("aria-pressed", playing ? "true" : "false");
        musicToggle.dataset.i18nAria = playing ? "music.pause" : "music.play";
        musicToggle.setAttribute("aria-label", playing ? t("music.pause", "Jeda musik") : t("music.play", "Putar musik"));
    }

    if (musicToggle && music) {
        musicToggle.addEventListener("click", () => {
            if (music.paused) {
                music.play().then(() => setMusicState(true)).catch(() => setMusicState(false));
            } else {
                music.pause();
                setMusicState(false);
            }
        });
        music.addEventListener("pause", () => setMusicState(false));
        music.addEventListener("play", () => setMusicState(true));
    }

    // Countdown: tanggal acara yang sudah digunakan pada project.
    const weddingDate = new Date("2027-01-23T11:00:00+07:00").getTime();
    const countdownIds = ["days", "hours", "minutes", "seconds"];
    function updateCountdown() {
        const distance = weddingDate - Date.now();
        const values = distance <= 0 ? [0, 0, 0, 0] : [
            Math.floor(distance / 86400000),
            Math.floor((distance % 86400000) / 3600000),
            Math.floor((distance % 3600000) / 60000),
            Math.floor((distance % 60000) / 1000)
        ];
        countdownIds.forEach((id, index) => {
            const node = document.getElementById(id);
            if (node) node.textContent = String(values[index]).padStart(2, "0");
        });
    }
    updateCountdown();
    window.setInterval(updateCountdown, 1000);

    // Scroll reveal
    let revealObserver;
    function initRevealObserver() {
        const elements = document.querySelectorAll(".reveal:not(.is-visible)");
        if (!("IntersectionObserver" in window)) {
            elements.forEach(el => el.classList.add("is-visible"));
            return;
        }
        if (!revealObserver) {
            revealObserver = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add("is-visible");
                        revealObserver.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: "0px 0px -35px 0px" });
        }
        elements.forEach(el => revealObserver.observe(el));
    }

    // RSVP quantity field
    const attendance = document.getElementById("kehadiran");
    const quantityWrapper = document.getElementById("jumlahwrapper");
    if (attendance && quantityWrapper) {
        const updateQuantityVisibility = () => {
            const absent = attendance.value === "Tidak Hadir";
            quantityWrapper.style.opacity = absent ? "0" : "1";
            quantityWrapper.style.maxHeight = absent ? "0" : "120px";
            quantityWrapper.style.pointerEvents = absent ? "none" : "auto";
        };
        attendance.addEventListener("change", updateQuantityVisibility);
        updateQuantityVisibility();
    }

    // Galeri ala kolase: sampul bingkai oval + "Buka Galeri".
    // Setelah dibuka, kolase menjadi berwarna dan bisa digeser kanan-kiri.
    const galleryStage = document.getElementById("gallery");
    const galleryCollage = document.getElementById("galleryCollage");
    if (galleryStage && galleryCollage) {
        const openBtn = galleryStage.querySelector(".gallery-open");
        const closeBtn = galleryStage.querySelector(".gallery-close");
        const swipe = galleryStage.querySelector(".gallery-swipe");

        const setOpen = open => {
            galleryStage.classList.toggle("is-open", open);
            if (openBtn) openBtn.setAttribute("aria-expanded", open ? "true" : "false");
            if (closeBtn) closeBtn.hidden = !open;
            galleryCollage.tabIndex = open ? 0 : -1;
            if (open) {
                galleryCollage.scrollLeft = 0;
                if (swipe) swipe.classList.add("is-visible");
                // Pas-kan galeri memenuhi layar (dikoreksi sekali bila tata letak bergeser saat scroll).
                const fit = behavior => window.scrollTo({ top: galleryStage.getBoundingClientRect().top + window.scrollY, behavior });
                fit("smooth");
                window.setTimeout(() => { if (Math.abs(galleryStage.getBoundingClientRect().top) > 4) fit("smooth"); }, 700);
                galleryCollage.focus({ preventScroll: true });
                document.dispatchEvent(new CustomEvent("gallery:opened"));
            } else {
                if (swipe) swipe.classList.remove("is-visible");
                galleryCollage.scrollTo({ left: 0, behavior: "smooth" });
                if (openBtn) openBtn.focus({ preventScroll: true });
                document.dispatchEvent(new CustomEvent("gallery:closed"));
            }
        };

        if (openBtn) openBtn.addEventListener("click", () => setOpen(true));
        if (closeBtn) closeBtn.addEventListener("click", () => setOpen(false));
        document.addEventListener("keydown", event => {
            if (event.key === "Escape" && galleryStage.classList.contains("is-open") && !document.body.classList.contains("photo-viewer-open")) setOpen(false);
        });
        // Petunjuk "Geser" hilang setelah tamu mulai menggeser.
        galleryCollage.addEventListener("scroll", () => {
            if (swipe && galleryCollage.scrollLeft > 30) swipe.classList.remove("is-visible");
        }, { passive: true });
        // Roda mouse vertikal → geser horizontal (desktop).
        galleryCollage.addEventListener("wheel", event => {
            if (!galleryStage.classList.contains("is-open") || Math.abs(event.deltaX) > Math.abs(event.deltaY)) return;
            const max = galleryCollage.scrollWidth - galleryCollage.clientWidth;
            const atEdge = (event.deltaY < 0 && galleryCollage.scrollLeft <= 0) || (event.deltaY > 0 && galleryCollage.scrollLeft >= max - 1);
            if (atEdge) return; // biarkan halaman lanjut scroll di ujung galeri
            event.preventDefault();
            galleryCollage.scrollLeft += event.deltaY;
        }, { passive: false });
        galleryCollage.addEventListener("keydown", event => {
            const step = galleryCollage.clientWidth * 0.8;
            if (event.key === "ArrowRight") { event.preventDefault(); galleryCollage.scrollBy({ left: step, behavior: "smooth" }); }
            if (event.key === "ArrowLeft") { event.preventDefault(); galleryCollage.scrollBy({ left: -step, behavior: "smooth" }); }
        });

        // Ketuk foto → tampilkan file aslinya layar penuh, dengan tombol "Kembali".
        // Tombol kembali bawaan HP juga menutup foto (lewat riwayat browser), bukan keluar dari undangan.
        const viewer = document.getElementById("photoViewer");
        const photos = Array.from(galleryCollage.querySelectorAll("img[data-full]"));
        if (viewer && photos.length) {
            const viewerImg = viewer.querySelector(".photo-viewer-img");
            const counter = viewer.querySelector(".photo-viewer-count");
            const backBtn = viewer.querySelector(".photo-viewer-back");
            let current = 0;
            let lastFocus = null;

            const show = index => {
                current = (index + photos.length) % photos.length;
                const photo = photos[current];
                viewerImg.src = photo.dataset.full;
                viewerImg.alt = photo.alt;
                counter.textContent = `${current + 1} / ${photos.length}`;
            };
            const isShown = () => !viewer.hidden;
            const hide = () => {
                viewer.hidden = true;
                document.body.classList.remove("photo-viewer-open");
                if (lastFocus) lastFocus.focus({ preventScroll: true });
            };
            const open = index => {
                lastFocus = document.activeElement;
                show(index);
                viewer.hidden = false;
                document.body.classList.add("photo-viewer-open");
                history.pushState({ photoViewer: true }, "");
                backBtn.focus({ preventScroll: true });
            };
            // Semua jalan menutup lewat history.back() supaya riwayat tetap rapi.
            const close = () => { if (isShown()) history.back(); };
            window.addEventListener("popstate", () => { if (isShown()) hide(); });

            photos.forEach((photo, index) => photo.addEventListener("click", () => {
                if (galleryStage.classList.contains("is-open")) open(index);
            }));
            backBtn.addEventListener("click", close);
            viewer.querySelector(".is-prev").addEventListener("click", () => show(current - 1));
            viewer.querySelector(".is-next").addEventListener("click", () => show(current + 1));
            viewer.addEventListener("click", event => { if (event.target === viewer) close(); });
            document.addEventListener("keydown", event => {
                if (!isShown()) return;
                if (event.key === "Escape") { event.preventDefault(); close(); }
                if (event.key === "ArrowRight") show(current + 1);
                if (event.key === "ArrowLeft") show(current - 1);
            });
            // Geser kiri/kanan di HP untuk ganti foto.
            let touchX = null;
            viewer.addEventListener("touchstart", event => { touchX = event.touches[0].clientX; }, { passive: true });
            viewer.addEventListener("touchend", event => {
                if (touchX === null) return;
                const dx = event.changedTouches[0].clientX - touchX;
                touchX = null;
                if (Math.abs(dx) > 50) show(current + (dx < 0 ? 1 : -1));
            });
        }
    }

    // Load more guest wishes
    const loadMoreButton = document.getElementById("loadMoreWishes");
    const wishesList = document.getElementById("wishesList");
    let wishesPage = 1;
    function escapeHtml(value) {
        return String(value ?? "").replace(/[&<>"']/g, char => ({
            "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#039;"
        })[char]);
    }
    if (loadMoreButton && wishesList) {
        loadMoreButton.addEventListener("click", async () => {
            const segments = window.location.pathname.split("/").filter(Boolean);
            const code = segments[segments.length - 1];
            loadMoreButton.disabled = true;
            loadMoreButton.dataset.i18n = "wishes.loading";
            loadMoreButton.textContent = t("wishes.loading", "Memuat ucapan...");
            try {
                const response = await fetch(`/undangan/${encodeURIComponent(code)}/wishes?page=${wishesPage + 1}`, {
                    headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" }
                });
                if (!response.ok) throw new Error("Gagal mengambil ucapan.");
                const result = await response.json();
                (result.data || []).forEach(wish => {
                    const card = document.createElement("article");
                    card.className = "wish-card";
                    card.innerHTML = `
                        <div class="wish-avatar">${escapeHtml(wish.initial)}</div>
                        <div class="wish-content">
                            <div class="wish-header">
                                <div><h3>${escapeHtml(wish.name)}</h3><small class="wish-time">${escapeHtml(wish.time)}</small></div>
                                <span class="wish-heart">♡</span>
                            </div>
                            <p class="wish-message">${escapeHtml(wish.message)}</p>
                        </div>`;
                    wishesList.appendChild(card);
                });
                wishesPage += 1;
                if (!result.next_page) {
                    const pagination = document.getElementById("wishPagination");
                    if (pagination) pagination.remove();
                } else {
                    loadMoreButton.disabled = false;
                    loadMoreButton.dataset.i18n = "wishes.more";
                    loadMoreButton.textContent = t("wishes.more", "Lihat ucapan lainnya \u2193");
                }
            } catch (error) {
                loadMoreButton.disabled = false;
                loadMoreButton.dataset.i18n = "wishes.retry";
                loadMoreButton.textContent = t("wishes.retry", "Coba lagi");
            }
        });
    }

    // Amplop digital: salin nomor rekening (clipboard API, fallback untuk http / browser lama).
    async function copyText(text) {
        if (navigator.clipboard && window.isSecureContext) {
            try { await navigator.clipboard.writeText(text); return true; } catch (e) { /* lanjut fallback */ }
        }
        const area = document.createElement("textarea");
        area.value = text;
        area.setAttribute("readonly", "");
        area.style.cssText = "position:fixed;top:0;left:0;opacity:0;";
        document.body.appendChild(area);
        area.select();
        area.setSelectionRange(0, text.length);
        let ok = false;
        try { ok = document.execCommand("copy"); } catch (e) { ok = false; }
        area.remove();
        return ok;
    }

    document.querySelectorAll(".gift-copy[data-copy]").forEach(button => {
        const label = button.querySelector(".gift-copy-label");
        let timer;
        button.addEventListener("click", async () => {
            const ok = await copyText(button.dataset.copy);
            window.clearTimeout(timer);
            button.classList.toggle("is-copied", ok);
            label.textContent = ok ? t("gift.copied", "Tersalin ✓") : t("gift.copyFail", "Salin manual: " + button.dataset.copy);
            timer = window.setTimeout(() => {
                button.classList.remove("is-copied");
                label.textContent = t("gift.copy", "Salin Nomor Rekening");
            }, 2200);
        });
    });

    // Menu (#beranda, #acara, ...) meluncur halus ke bagiannya. Dibuat lewat JS, bukan
    // CSS `scroll-behavior: smooth`, karena CSS itu merusak hitungan posisi ScrollTrigger.
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    document.addEventListener("click", event => {
        const link = event.target.closest && event.target.closest('a[href^="#"]');
        if (!link || link.getAttribute("href").length < 2) return;
        const target = document.getElementById(link.getAttribute("href").slice(1));
        if (!target) return;
        event.preventDefault();
        target.scrollIntoView({ behavior: reduceMotion ? "auto" : "smooth", block: "start" });
    });

    // Direct QR links can open the invitation and move to the QR area.
    document.addEventListener("DOMContentLoaded", () => {
        const params = new URLSearchParams(window.location.search);
        if (params.get("opened") === "1") {
            revealMainContent();
            window.setTimeout(() => {
                const qr = document.getElementById("guest-qr");
                if (qr) qr.scrollIntoView({ behavior: "smooth", block: "center" });
            }, 950);
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    });
})();

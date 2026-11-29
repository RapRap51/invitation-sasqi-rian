<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f8edf1">
    {{-- Cegah browser HP (Samsung Internet, Chrome Android) menggelapkan undangan secara paksa.
         Browser hanya berhenti memaksa gelap bila halaman mengaku punya tema gelap sendiri,
         jadi kita nyatakan "light dark" — tema gelapnya (di CSS) sengaja dibuat sama persis
         dengan tampilan terang. --}}
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title data-i18n="meta.title">Undangan Pernikahan Sasqia & Rian</title>
    @include('partials.favicon')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @php
        // Tambah ?v=<waktu ubah file> agar browser tamu selalu memuat CSS/JS terbaru
        // (file berversi disimpan lama di cache browser, lihat public/.htaccess).
        $versioned = fn (string $path) => asset($path) . '?v=' . @filemtime(public_path($path));
        $fontsUrl = 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600&family=Great+Vibes&family=Pinyon+Script&family=Playfair+Display:ital,wght@0,500;1,400;1,500&display=swap';
    @endphp
    {{-- Font dimuat tanpa menahan tampilan pertama (teks langsung tampil, lalu berganti ke font ini). --}}
    <link rel="preload" as="style" href="{{ $fontsUrl }}">
    <link rel="stylesheet" href="{{ $fontsUrl }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ $fontsUrl }}"></noscript>
    {{-- Gambar layar amplop diminta paling awal. --}}
    <link rel="preload" as="image" href="{{ asset('img/cover/poster.webp') }}" fetchpriority="high">
    <link rel="stylesheet" href="{{ $versioned('css/wedding-invitation.css') }}">
</head>
<body class="wedding-site">
    <audio id="music" loop preload="none">
        <source src="{{ $versioned('music.mp3') }}" type="audio/mpeg">
    </audio>

    <div class="ambient ambient-one" aria-hidden="true"></div>
    <div class="ambient ambient-two" aria-hidden="true"></div>

    {{-- COVER / ENVELOPE --}}
    <section id="cover" class="invitation-cover">
        {{-- Adegan sampul: video amplop (diam di frame pertama, diputar saat amplop dibuka). --}}
        <div class="cover-backdrop" style="background-image:url('{{ asset('img/cover/poster.webp') }}')" aria-hidden="true"></div>
        <div class="cover-scene" aria-hidden="true">
            <div class="scene-stage">
                <video class="scene-video" muted playsinline preload="none" poster="{{ asset('img/cover/poster.webp') }}">
                    <source src="{{ asset('video/cover.mp4') }}" type="video/mp4">
                </video>
                <div class="scene-petals"></div>
            </div>
        </div>

        <div class="cover-inner">
            <div class="cover-top">
                <h1 class="cover-title cover-logo">
                    <picture>
                        <source srcset="{{ asset('img/brand/wedding-logo-glow.webp') }}" type="image/webp">
                        <img src="{{ asset('img/brand/wedding-logo-glow.png') }}" alt="The wedding of Sasqia & Rian" width="1000" height="781">
                    </picture>
                </h1>
            </div>

            <button type="button" class="envelope-hotspot" onclick="openInvitation()" aria-label="Buka undangan" data-i18n-aria="cover.openAria">
                <span class="hotspot-ring"></span>
                <span class="hotspot-hint" data-i18n="cover.tap">Ketuk amplop</span>
            </button>

            <div class="cover-bottom">
                <div class="guest-greeting">
                    <span data-i18n="cover.dear">Kepada Yth.</span>
                    <strong>{{ $guest->name }}</strong>
                    <small class="guest-quota" data-i18n-html="cover.quota" data-n="{{ $guest->invitation_count }}">Undangan berlaku untuk <b>{{ $guest->invitation_count }} orang</b></small>
                </div>
                <button type="button" class="button button-primary open-button" onclick="openInvitation()">
                    <span class="button-icon">✉</span> <span data-i18n="cover.open">Buka Undangan</span>
                </button>
                <p class="cover-footnote" data-i18n="cover.footnote">Mohon doa restu dan kehadiran Anda</p>
                <div class="lang-switch lang-switch--cover" role="group" aria-label="Pilih bahasa" data-i18n-aria="lang.label">
                    <button type="button" data-lang="id" aria-pressed="true">ID</button>
                    <button type="button" data-lang="en" aria-pressed="false">EN</button>
                </div>
            </div>
        </div>
    </section>

    {{-- MAIN INVITATION --}}
    <main id="mainContent" class="invitation-main" aria-hidden="true">
        <header class="site-header">
            <a class="brand-mark" href="#home">S <span>&</span> R</a>
            <nav class="desktop-nav" aria-label="Navigasi undangan" data-i18n-aria="nav.aria">
                <a href="#home" data-i18n="nav.home">Beranda</a>
                <a href="#couple" data-i18n="nav.couple">Mempelai</a>
                <a href="#event" data-i18n="nav.event">Acara</a>
                <a href="#gallery" data-i18n="nav.gallery">Galeri</a>
                <a href="#rsvp">RSVP</a>
                <a href="#wishes" data-i18n="nav.wishes">Ucapan</a>
            </nav>
            <div class="header-actions">
                <div class="lang-switch" role="group" aria-label="Pilih bahasa" data-i18n-aria="lang.label">
                    <button type="button" data-lang="id" aria-pressed="true">ID</button>
                    <button type="button" data-lang="en" aria-pressed="false">EN</button>
                </div>
                <button class="music-toggle" type="button" aria-label="Putar atau jeda musik" aria-pressed="false">
                    <span class="music-note">♫</span><span class="music-label" data-i18n="music.label">Musik</span>
                </button>
            </div>
        </header>

        {{-- Hero: latar taman gazebo + cutout Sasqia & Rian berdansa di depannya --}}
        <section id="home" class="hero-section hero-scene">
            <div class="hero-bg" aria-hidden="true">
                <img src="{{ asset('img/scenes/hero-garden.webp') }}" alt="" width="1600" height="900" decoding="async">
            </div>
            <div class="hero-copy">
                <h1 class="hero-logo">
                    <picture>
                        <source srcset="{{ asset('img/brand/wedding-logo.webp') }}" type="image/webp">
                        <img src="{{ asset('img/brand/wedding-logo.png') }}" alt="The wedding of Sasqia & Rian" width="900" height="535" decoding="async">
                    </picture>
                </h1>
                <p class="hero-subtitle" data-i18n="hero.subtitle">Kami mengundangmu ke hari bahagia kami.</p>
                <div class="ornament-divider"><span>❦</span></div>
                <p class="hero-date" data-i18n="hero.date">SABTU, 23 JANUARI 2027</p>
                <p class="wedding-hashtag">#TIARAandtheDANIS</p>
                <!-- <a href="#event" class="text-link"><span data-i18n="hero.details">Lihat detail acara</span> <span>↓</span></a> -->
            </div>
            <div class="hero-couple">
                <img src="{{ asset('img/scenes/hero-couple.webp') }}" alt="Ilustrasi Sasqia dan Rian berdansa di depan gazebo" data-i18n-alt="hero.alt" width="820" height="1279" decoding="async">
            </div>
        </section>

        <section class="quote-section scene-section section-shell">
            <div class="scene-bg" aria-hidden="true"><img src="{{ asset('img/scenes/scene-wisteria.webp') }}" alt="" width="720" height="1280" loading="lazy" decoding="async"></div>
            <div class="scene-card reveal">
                <div class="ornament-divider"><span>❦</span></div>
                <p class="quote-verse" data-i18n="quote.verse">“Dan di antara tanda-tanda kebesaran-Nya ialah Dia menciptakan pasangan-pasangan untukmu dari jenismu sendiri, agar kamu merasa tenteram kepadanya.”</p>
                <p class="quote-source" data-i18n="quote.source">QS. Ar-Rum: 21</p>
            </div>
        </section>

        <section id="couple" class="couple-section section-shell">
            <div class="section-heading reveal">
                <h2 data-i18n-html="couple.title">Memperkenalkan <em>Mempelai</em></h2>
                <p data-i18n="couple.lead">Dengan memohon rahmat dan ridho Allah SWT, kami bermaksud menyelenggarakan pernikahan putra-putri kami.</p>
            </div>
        </section>

        {{-- Profil mempelai: section ini "menempel" di layar, dan saat di-scroll ke bawah
             panoramanya bergeser dari Sasqia (kiri) ke Rian (kanan). Tanpa GSAP: bisa digeser manual. --}}
        <section class="couple-pan" aria-label="Profil mempelai" data-i18n-aria="couple.aria">
            <div class="pan-stage">
                <div class="pan-backdrop" style="background-image:url('{{ asset('img/scenes/couple-panorama.webp') }}')" aria-hidden="true"></div>
                <div class="pan-window">
                    <div class="pan-track">
                        <img src="{{ asset('img/scenes/couple-panorama.webp') }}" alt="Ilustrasi Sasqia dan Rian berdansa di taman wisteria" data-i18n-alt="couple.alt" width="1317" height="1280" loading="lazy" decoding="async" draggable="false">
                    </div>
                    <div class="pan-dots" aria-hidden="true">
                        <span class="pan-dot pan-dot-bride">Sasqia</span>
                        <span class="pan-dot pan-dot-groom">Rian</span>
                    </div>
                    <p class="pan-hint" aria-hidden="true"><b data-i18n="couple.hint">Gulir atau geser untuk berkenalan</b> <span>↓</span></p>
                </div>
            </div>
            <div class="sr-only">
                <h3>Sasqia Tiara Megaprilia, SE</h3>
                <p data-i18n="couple.brideParents">Putri Kedua dari Bapak Patmanjaya, SE dan Ibu Ida Wahyuniari, SH</p>
                <h3>Rian Danis Adi Pratama, Ph.D</h3>
                <p data-i18n="couple.groomParents">Putra Pertama dari Bapak Ir. Adi Wijaya Sama dan Ibu Ir. Christina Indrias Dwi</p>
            </div>
        </section>

        <section class="countdown-section section-shell reveal">
            <p class="eyebrow" data-i18n="countdown.eyebrow">MENUJU HARI BAHAGIA</p>
            <h2 data-i18n="countdown.title">Menghitung Hari</h2>
            <p class="section-lead" data-i18n="countdown.lead">Menuju hari istimewa yang kami nantikan.</p>
            <div id="timer" class="countdown-grid">
                <div class="countdown-item"><strong id="days">0</strong><span data-i18n="countdown.days">Hari</span></div>
                <div class="countdown-item"><strong id="hours">0</strong><span data-i18n="countdown.hours">Jam</span></div>
                <div class="countdown-item"><strong id="minutes">0</strong><span data-i18n="countdown.minutes">Menit</span></div>
                <div class="countdown-item"><strong id="seconds">0</strong><span data-i18n="countdown.seconds">Detik</span></div>
            </div>
            <p class="countdown-date">23 · 01 · 2027</p>
        </section>

        <section id="event" class="event-section scene-section section-shell">
            <div class="scene-bg" aria-hidden="true"><img src="{{ asset('img/scenes/scene-fountain.webp') }}" alt="" width="720" height="1280" loading="lazy" decoding="async"></div>
            <article class="event-card reveal">
                <p class="save-the-date"><span>Save</span> THE DATE</p>
                <h3 data-i18n-html="event.title">Pernikahan Sasqia &amp; Rian</h3>
                <div class="event-detail"><span>▦</span><div><small data-i18n="event.dateLabel">HARI & TANGGAL</small><strong data-i18n="event.date">Sabtu, 23 Januari 2027</strong></div></div>
                <div class="event-detail"><span>◷</span><div><small data-i18n="event.timeLabel">WAKTU</small><strong data-i18n="event.time">11.00 – 14.00 WIB</strong></div></div>
                <div class="event-detail"><span>⌖</span><div><small data-i18n="event.placeLabel">LOKASI</small><strong>Hotel Dafam Pacific Caesar Surabaya</strong><em>Jl. Dr. Ir. Soekarno No. 45C, Surabaya</em></div></div>
                <a class="button button-outline" href="https://www.google.com/maps/search/?api=1&amp;query=Hotel+Dafam+Pacific+Caesar+Surabaya" target="_blank" rel="noopener" data-i18n="event.maps">Lihat Lokasi di Google Maps ↗</a>
                <p class="event-note" data-i18n="event.note">Kehadiran dan doa restu Anda merupakan hadiah terindah bagi kami.</p>
            </article>
        </section>

        <section id="gallery" class="gallery-stage" aria-label="Galeri" data-i18n-aria="nav.gallery">
            {{-- Kolase foto: hitam-putih & samar di belakang sampul, berwarna & bisa digeser setelah "Buka Galeri". --}}
            <div class="gallery-collage" id="galleryCollage" tabindex="-1" aria-label="Galeri foto, geser ke kanan atau kiri" data-i18n-aria="gallery.trackAria">
                <figure class="collage-item"><img src="{{ asset('img/gallery/photo-6.webp') }}" data-full="{{ asset('img/gallery/photo-6.jpg') }}" alt="Rian memeluk Sasqia dari belakang" data-i18n-alt="gallery.alt6" width="1280" height="854" loading="lazy" decoding="async" draggable="false"></figure>
                <figure class="collage-item"><img src="{{ asset('img/gallery/photo-1.webp') }}" data-full="{{ asset('img/gallery/photo-1.jpg') }}" alt="Sasqia dan Rian menunjukkan cincin" data-i18n-alt="gallery.alt1" width="854" height="1280" loading="lazy" decoding="async" draggable="false"></figure>
                <figure class="collage-item"><img src="{{ asset('img/gallery/photo-2.webp') }}" data-full="{{ asset('img/gallery/photo-2.jpg') }}" alt="Sasqia dan Rian di depan dekorasi bunga" data-i18n-alt="gallery.alt2" width="1280" height="960" loading="lazy" decoding="async" draggable="false"></figure>
                <figure class="collage-item"><img src="{{ asset('img/gallery/photo-3.webp') }}" data-full="{{ asset('img/gallery/photo-3.jpg') }}" alt="Rian menyampaikan sambutan" data-i18n-alt="gallery.alt3" width="854" height="1280" loading="lazy" decoding="async" draggable="false"></figure>
                <figure class="collage-item"><img src="{{ asset('img/gallery/photo-4.webp') }}" data-full="{{ asset('img/gallery/photo-4.jpg') }}" alt="Sasqia dan Rian tertawa bersama" data-i18n-alt="gallery.alt4" width="1280" height="854" loading="lazy" decoding="async" draggable="false"></figure>
                <figure class="collage-item"><img src="{{ asset('img/gallery/photo-5.webp') }}" data-full="{{ asset('img/gallery/photo-5.jpg') }}" alt="Sasqia dan Rian duduk berdampingan" data-i18n-alt="gallery.alt5" width="854" height="1280" loading="lazy" decoding="async" draggable="false"></figure>
            </div>

            <div class="gallery-cover">
                <div class="section-heading">
                    <p class="eyebrow" data-i18n="gallery.eyebrow">MOMEN KECIL KAMI</p>
                    <h2 data-i18n-html="gallery.title">Galeri <em>Cerita</em></h2>
                </div>
                <div class="gallery-frame">
                    {{-- Foto dipotong oval di belakang, bingkai emas + bunga di depannya --}}
                    <div class="gallery-frame-photo"><img src="{{ asset('img/gallery/photo-1.webp') }}" alt="" width="854" height="1280" loading="lazy" decoding="async"></div>
                    <img class="gallery-frame-border" src="{{ asset('img/brand/gallery-frame.webp') }}" alt="" width="860" height="836" loading="lazy">
                </div>
                <button type="button" class="button button-primary gallery-open" aria-controls="galleryCollage" aria-expanded="false" data-i18n="gallery.open">Buka Galeri</button>
            </div>

            <button type="button" class="gallery-close" aria-label="Tutup galeri" data-i18n-aria="gallery.close" hidden>✕</button>
            <div class="gallery-swipe" aria-hidden="true"><span class="swipe-hand">☝</span><span data-i18n="gallery.swipe">Geser</span></div>
        </section>

        {{-- Amplop digital: nomor rekening + tombol salin --}}
        <section id="gift" class="gift-section section-shell">
            <div class="section-heading reveal">
                <p class="eyebrow" data-i18n="gift.eyebrow">TANDA KASIH</p>
                <h2 data-i18n-html="gift.title">Amplop <em>Digital</em></h2>
                <p data-i18n="gift.lead">Doa restu Anda adalah karunia yang sangat berarti bagi kami. Namun jika ingin memberikan tanda kasih, Anda dapat mengirimkannya melalui rekening berikut.</p>
            </div>
            <article class="gift-card reveal">
                <img class="gift-bank" src="{{ asset('img/brand/bca-logo.webp') }}" alt="Bank BCA" width="600" height="190" loading="lazy">
                <p class="gift-number">1520 7794 65</p>
                <p class="gift-name"><span data-i18n="gift.holder">a.n.</span> Sasqia Tiara Megaprilia</p>
                <button type="button" class="button button-primary gift-copy" data-copy="1520779465">
                    <span class="gift-copy-label" data-i18n="gift.copy" aria-live="polite">Salin Nomor Rekening</span>
                </button>
            </article>
        </section>

        <section id="rsvp" class="rsvp-section section-shell">
            <div class="section-heading reveal">
                <p class="eyebrow" data-i18n="rsvp.eyebrow">MOHON KONFIRMASI</p>
                <h2 data-i18n-html="rsvp.title">Konfirmasi <em>Kehadiran</em></h2>
                <p data-i18n="rsvp.lead">Mohon bantu kami mempersiapkan acara dengan mengisi konfirmasi berikut.</p>
            </div>
            @if (session('success'))
                <div class="notice notice-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="notice notice-error">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
            @endif

            <form id="rsvpForm" class="form-card reveal" method="POST" action="{{ route('rsvp.store', ['code' => $guest->short_code]) }}">
                @csrf
                <label for="nama" data-i18n="rsvp.name">Nama lengkap</label>
                <input type="text" name="nama" id="nama" value="{{ $guest->name }}" placeholder="Nama Anda" data-i18n-placeholder="form.namePh" required>
                <label for="kehadiran" data-i18n="rsvp.attend">Konfirmasi kehadiran</label>
                <select name="kehadiran" id="kehadiran" required>
                    <option value="Hadir" data-i18n="rsvp.yes">Dengan senang hati, saya hadir</option>
                    <option value="Tidak Hadir" data-i18n="rsvp.no">Maaf, saya belum dapat hadir</option>
                </select>
                <div id="jumlahwrapper">
                    <label for="jumlah" data-i18n="rsvp.count">Jumlah tamu yang hadir</label>
                    <select name="jumlah" id="jumlah" required>
                        @php
                            // Bawaan: jawaban RSVP sebelumnya, atau jumlah sesuai undangan.
                            $selectedCount = (int) (optional($guest->rsvp)->quantity ?: $guest->invitation_count);
                        @endphp
                        @for ($i = 1; $i <= $guest->maxAttendees(); $i++)
                            <option value="{{ $i }}" data-i18n="rsvp.people" data-n="{{ $i }}" @selected($i === $selectedCount)>{{ $i }} orang</option>
                        @endfor
                    </select>
                </div>
                <button type="submit" class="button button-primary form-submit"><span data-i18n="rsvp.submit">Kirim Konfirmasi</span> <span>→</span></button>
            </form>

            @if ($guest->rsvp_status === 'confirmed')
                @php
                    $shortCode = $guest->short_code;
                    $checkinUrl = route('invitation.show', ['code' => $shortCode]);
                @endphp
                <div class="guest-qr-section reveal" id="guest-qr">
                    <span class="qr-check">✓</span>
                    <h3 data-i18n="qr.title">RSVP Berhasil</h3>
                    <p data-i18n="qr.lead">Simpan QR Code ini dan tunjukkan kepada panitia saat hari acara.</p>
                    <div class="guest-qr-card">{!! QrCode::size(220)->generate($checkinUrl) !!}</div>
                    <strong class="guest-qr-code">{{ $shortCode }}</strong>
                    <small data-i18n="qr.note">QR ini merupakan tanda check-in undangan Anda.</small>
                </div>
            @endif
        </section>

        <section id="wishes" class="wishes-section section-shell">
            <div class="section-heading reveal">
                <p class="eyebrow" data-i18n="wishes.eyebrow">DARI LUBUK HATI</p>
                <h2 data-i18n-html="wishes.title">Ucapan & <em>Doa</em></h2>
                <p data-i18n="wishes.lead">Tuliskan doa terbaik untuk mengiringi awal perjalanan kami.</p>
            </div>
            @if (session('wish_success'))
                <div class="notice notice-success">{{ session('wish_success') }}</div>
            @endif
            <form method="POST" action="{{ route('wish.store', ['code' => $guest->short_code]) }}" class="wish-form form-card reveal">
                @csrf
                <label for="wishName" data-i18n="wishes.name">Nama</label>
                <input type="text" name="nama" id="wishName" placeholder="Nama Anda" data-i18n-placeholder="form.namePh" required>
                <label for="wishMessage" data-i18n="wishes.message">Ucapan dan doa</label>
                <textarea name="ucapan" id="wishMessage" placeholder="Tuliskan ucapan dan doa terbaik..." data-i18n-placeholder="wishes.messagePh" required></textarea>
                <button type="submit" class="button button-primary form-submit"><span data-i18n="wishes.submit">Kirim Ucapan</span> <span>♡</span></button>
            </form>

            <div class="wishes-list" id="wishesList">
                @forelse ($wishes as $wish)
                    <article class="wish-card reveal">
                        <div class="wish-avatar">{{ mb_strtoupper(mb_substr($wish->name, 0, 1)) }}</div>
                        <div class="wish-content">
                            <div class="wish-header"><div><h3>{{ $wish->name }}</h3><small class="wish-time">{{ $wish->created_at->timezone('Asia/Jakarta')->diffForHumans() }}</small></div><span class="wish-heart">♡</span></div>
                            <p class="wish-message">{{ $wish->message }}</p>
                        </div>
                    </article>
                @empty
                    <div class="wish-empty" id="wishEmpty"><span>♡</span><p data-i18n="wishes.empty">Belum ada ucapan dan doa.</p><small data-i18n="wishes.emptyNote">Jadilah yang pertama mengirimkan doa terbaik.</small></div>
                @endforelse
            </div>
            @if ($wishes->hasMorePages())
                <div class="wish-pagination" id="wishPagination"><button type="button" id="loadMoreWishes" class="button button-outline wish-load-more" data-i18n="wishes.more">Lihat ucapan lainnya ↓</button></div>
            @endif
        </section>

        <section class="closing-section section-shell reveal">
            <div class="closing-flower">❀</div>
            <p class="eyebrow" data-i18n="closing.eyebrow">DENGAN CINTA DAN TERIMA KASIH</p>
            <h2 data-i18n="closing.title">Terima Kasih</h2>
            <p data-i18n="closing.lead">Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir dan memberikan doa restu.</p>
            <p class="closing-wedding-of" data-i18n="common.weddingOf">pernikahan</p>
            <p class="closing-sign">Sasqia <span>&</span> Rian</p>
            <p class="wedding-hashtag">#TIARAandtheDANIS</p>
            <small>23 · 01 · 2027</small>
        </section>

        <footer class="site-footer">a little note by <strong>nodetone</strong></footer>
    </main>

    <nav class="mobile-dock" aria-label="Navigasi cepat" data-i18n-aria="nav.quickAria">
        <a href="#home"><span>⌂</span><small data-i18n="nav.home">Beranda</small></a>
        <a href="#couple"><span>♡</span><small data-i18n="nav.couple">Mempelai</small></a>
        <a href="#event"><span>✧</span><small data-i18n="nav.event">Acara</small></a>
        <a href="#gallery"><span>▧</span><small data-i18n="nav.gallery">Galeri</small></a>
        <a href="#rsvp"><span>✓</span><small>RSVP</small></a>
    </nav>

    {{-- Penampil foto ukuran asli: muncul saat foto di galeri diketuk --}}
    <div class="photo-viewer" id="photoViewer" role="dialog" aria-modal="true" aria-label="Foto ukuran asli" data-i18n-aria="gallery.viewerAria" hidden>
        <button type="button" class="photo-viewer-back" data-i18n="gallery.back">‹ Kembali</button>
        <span class="photo-viewer-count" aria-live="polite"></span>
        <img class="photo-viewer-img" src="" alt="">
        <button type="button" class="photo-viewer-nav is-prev" aria-label="Foto sebelumnya" data-i18n-aria="gallery.prev">‹</button>
        <button type="button" class="photo-viewer-nav is-next" aria-label="Foto berikutnya" data-i18n-aria="gallery.next">›</button>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    <script src="{{ $versioned('js/wedding-i18n.js') }}"></script>
    <script src="{{ $versioned('js/wedding-invitation.js') }}"></script>
    <script src="{{ $versioned('js/wedding-gsap.js') }}"></script>
</body>
</html>

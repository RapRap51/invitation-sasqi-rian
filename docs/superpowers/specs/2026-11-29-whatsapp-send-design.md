# Kirim Undangan via WhatsApp — Desain

## Tujuan
Admin mengirim undangan ke tiap tamu lewat WhatsApp dengan pesan dari template
(nama + link undangan pribadi), lalu bisa memantau siapa yang sudah dan belum dikirimi.
Hanya admin yang mengirim (keputusan user) — tidak ada halaman publik untuk keluarga.

## Non-goal
- Tidak mengirim otomatis lewat API WhatsApp (berbayar, butuh nomor bisnis). Admin tetap
  menekan "Kirim" di WhatsApp sendiri.
- Tidak mendeteksi pesan benar-benar terkirim/terbaca — sistem tidak punya akses ke situ.

## Pendekatan
1. **Link WhatsApp + status di database (dipilih).** Tombol membuka WhatsApp dengan pesan
   terisi; klik dianggap "terkirim" dan bisa dibatalkan manual. Gratis, tanpa risiko blokir.
2. Halaman portal terpisah seperti desirayyan.vercel.app/share — ditolak: user hanya butuh
   admin, dan daftar terpisah berisiko tidak sinkron dengan daftar tamu.
3. Gateway WhatsApp tidak resmi / API bisnis — ditolak: berbayar atau nomor bisa diblokir.

## Desain
**Data**
- `guests`: tambah `wa_sent_at` (timestamp, null = belum) dan `wa_sent_as` (nama template).
- Tabel baru `wa_templates`: `name` (= "kirim sebagai", mis. Pengantin), `body`, `sort_order`.
  Diisi awal 3 template: Pengantin, Orang Tua Sasqia, Orang Tua Rian.
- Placeholder di template: `{nama}`, `{link}`, `{jumlah}`, `{kode}`.

**Daftar Tamu (digabung, bukan menu terpisah)**
- Bar atas: pilih "Kirim sebagai" (template) dan "Buka di: Aplikasi | Browser"
  (diingat di browser). Di HP otomatis memakai wa.me.
- Kolom baru "WhatsApp": checklist status (✓ Terkirim + tanggal / — Belum); klik untuk
  ubah manual.
- Tombol "Kirim" per baris: membuka WhatsApp (aplikasi: `whatsapp://send`, browser:
  `web.whatsapp.com/send`) dan langsung menandai terkirim.
- Nomor dinormalisasi: 08… / +62… → 628…. Tamu tanpa nomor: WhatsApp dibuka tanpa nomor
  sehingga admin memilih kontak sendiri.
- Filter: Semua / Belum dikirim / Sudah dikirim, plus pencarian nama.
- Kirim berurutan: centang beberapa tamu → tombol "Kirim berikutnya (n tersisa)" membuka satu
  per satu (browser memblokir banyak jendela sekaligus).

**Dashboard**
- Kartu "Undangan WA terkirim X / Y" dengan bar progres dan link ke daftar yang belum dikirim.

**Menu Template WA (baru, admin)**
- Daftar template; tambah / edit / hapus; form dengan pratinjau langsung memakai contoh tamu
  dan tombol sisip placeholder.

**Akses**: semua fitur ini hanya untuk role admin (middleware `admin`), bukan petugas.

## Diserahkan ke pembuat
Tata letak detail mengikuti gaya admin yang ada; isi kalimat template awal (bisa diubah user).

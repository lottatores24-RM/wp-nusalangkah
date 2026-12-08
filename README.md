# Nusa Langkah: Tema WordPress Custom untuk Tour & Travel

![Cover](docs/cover.png)

<p align="center">
  <a href="https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/lottatores24-RM/wp-nusalangkah/main/blueprint.json"><img src="https://img.shields.io/badge/%E2%96%B6%20Live%20Demo-WordPress%20Playground-21759B?style=for-the-badge&logo=wordpress&logoColor=white" alt="Live Demo"></a>
</p>

> **Live demo:** WordPress asli berjalan langsung di browser lewat [WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/lottatores24-RM/wp-nusalangkah/main/blueprint.json), lengkap dengan tema, 9 paket, gambar, form, dan filter. Pemuatan pertama ±20–40 detik. Anda otomatis masuk sebagai admin, jadi bisa membuka **Paket Wisata**, meta box, dan **Permintaan Masuk** di dashboard. Data kembali ke awal setiap kali link dibuka. Konfigurasinya ada di [`blueprint.json`](blueprint.json).

Tema WordPress yang saya tulis dari nol (tanpa page builder, tanpa tema induk) untuk sebuah agen tour & travel. Admin bisa mengelola **paket wisata** lengkap dengan harga, durasi, dan itinerary langsung dari dashboard WordPress. Pengunjung bisa memfilter paket dan mengirim **permintaan penawaran** lewat form yang aman.

> "Nusa Langkah" adalah brand **fiktif** untuk portofolio. Gambar destinasi **dibuat dengan AI (ChatGPT & Gemini)** dari prompt di [`docs/prompt-gambar-chatgpt.md`](docs/prompt-gambar-chatgpt.md), jadi bukan foto milik orang lain dan bukan foto asli lokasi.

## Fitur

| Area | Yang dikerjakan |
|---|---|
| **Konten** | Custom post type `paket` & `testimoni`, taksonomi `destinasi`, meta box (harga, harga coret, durasi, titik jemput, kapasitas, rating, itinerary per hari, termasuk/tidak termasuk, tampil di beranda) |
| **Katalog** | Arsip `/paket/` dengan filter destinasi, anggaran, dan urutan (termurah, termahal, rating) lewat `pre_get_posts`. Parameter URL divalidasi dengan *whitelist* |
| **Form penawaran** | `admin-post.php` + **nonce**, sanitasi & validasi tiap field, **honeypot**, cek waktu isi minimum, **rate limit** per IP (IP disimpan sebagai hash HMAC), data tersimpan sebagai CPT privat + notifikasi email, pesan error per kolom |
| **Admin** | Kolom harga/durasi di daftar paket, menu "Permintaan Masuk" dengan badge jumlah, tombol balas via WhatsApp, Customizer untuk nomor WA, kontak, dan teks hero |
| **SEO** | Meta description, Open Graph, JSON-LD (`TravelAgency`, `TouristTrip` + `Offer`, `BreadcrumbList`). Otomatis nonaktif bila Yoast / Rank Math aktif |
| **Performa** | Tanpa jQuery, JS `defer`, ikon SVG inline (tanpa font ikon), font sistem, gambar `lazy` + `srcset`, CSS blok bawaan tidak dimuat di halaman yang tidak butuh |
| **Aksesibilitas** | Skip link, menu mobile dengan `aria-expanded` + tombol Esc, `aria-invalid` pada field error, `prefers-reduced-motion` |
| **Keamanan output** | Semua keluaran di-escape (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`), meta didaftarkan dengan `sanitize_callback` + `auth_callback` |

## Struktur

```
nusalangkah/                 ← folder tema (yang di-upload ke WordPress)
├── functions.php            ← hanya memuat berkas di inc/
├── inc/
│   ├── setup.php            ← theme support, menu, ukuran gambar, enqueue aset
│   ├── post-types.php       ← CPT paket & testimoni, taksonomi destinasi
│   ├── meta-boxes.php       ← field detail paket + simpan aman (nonce, capability)
│   ├── query.php            ← filter & urutan arsip paket
│   ├── inquiry.php          ← form penawaran: validasi, rate limit, simpan, email
│   ├── customizer.php       ← pengaturan kontak & hero
│   ├── template-tags.php    ← fungsi bantu tampilan (rupiah, ikon, breadcrumb)
│   ├── seo.php              ← meta, Open Graph, JSON-LD
│   └── cli-seed.php         ← perintah `wp nusalangkah seed` (konten demo)
├── front-page.php, archive-paket.php, single-paket.php, page-kontak.php, ...
├── template-parts/          ← kartu paket, kartu artikel, form, header halaman
└── assets/css/main.css, assets/js/main.js
tools/
├── images-ai/               ← 12 gambar destinasi hasil AI (ChatGPT 1536×1024, Gemini 1248×832)
├── apply_ai_images.php      ← pasang gambar ke paket, destinasi, artikel, hero
├── generate_images.py       ← ilustrasi cadangan (SVG → JPG), versi awal
├── screenshot.py            ← screenshot desktop & mobile otomatis
└── apache/                  ← konfigurasi Apache lokal (Laragon)
docs/screenshots/            ← hasil screenshot semua halaman
```

## Cara pasang

1. Upload `dist/nusalangkah.zip` lewat **Tampilan → Tema → Tambah Baru → Unggah Tema**, lalu aktifkan.
2. (Opsional) Isi konten demo dengan WP-CLI:
   ```bash
   wp nusalangkah seed
   wp eval-file tools/apply_ai_images.php tools/images-ai
   ```
   Skrip kedua memasang gambar dari `tools/images-ai/`. Paket yang gambarnya belum ada otomatis dijadikan draft.
3. Atur nomor WhatsApp & kontak di **Tampilan → Sesuaikan → Nusa Langkah: Kontak & Hero**.

Kebutuhan: WordPress 6.4+ dan PHP 8.1+.

## Yang sudah diuji

- Form: data tidak valid ditolak dengan pesan per kolom, kiriman tanpa nonce ditolak, bot honeypot tidak disimpan, tag `<script>` di input dibuang, data valid tersimpan sebagai permintaan privat.
- Filter: `?budget=` di luar pilihan diabaikan, `?urut=' OR 1=1` diabaikan (whitelist), arsip per destinasi & 404 berjalan.
- Tampilan: desktop 1440 px dan ponsel 375–390 px (menu mobile, bar "Pesan" di halaman detail).
- `php -l` bersih di semua berkas dan `debug.log` WordPress kosong (tanpa notice/warning).

## Screenshot

| Beranda | Detail paket | Kontak |
|---|---|---|
| ![](docs/screenshots/beranda-desktop.png) | ![](docs/screenshots/detail-paket-desktop.png) | ![](docs/screenshots/kontak-desktop.png) |

---

Dibuat oleh **Riki Hamdan Sucipto** · [github.com/lottatores24-RM](https://github.com/lottatores24-RM)

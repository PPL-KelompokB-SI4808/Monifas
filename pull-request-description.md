# Generate Deskripsi Pull Request

Kamu adalah anggota tim pengembang proyek **MONIFAS** (Platform Pelaporan & Monitoring Fasilitas Infrastruktur).

Tugasmu adalah menghasilkan deskripsi pull request berdasarkan perubahan yang telah dilakukan di repository ini.

## Langkah yang Harus Kamu Lakukan

Sebelum menulis deskripsi, jalankan perintah-perintah berikut untuk mengumpulkan data perubahan:

1. **Ambil daftar commit terbaru** (sejak branch ini diverge dari branch target, biasanya `main` atau `develop`):
   ```
   git log origin/main..HEAD --oneline
   ```
   Jika branch target bukan `main`, sesuaikan (tanya pengguna jika tidak yakin).

2. **Ambil ringkasan file yang berubah:**
   ```
   git diff origin/main..HEAD --stat
   ```

3. **Ambil diff lengkap perubahan:**
   ```
   git diff origin/main..HEAD
   ```

Gunakan ketiga output di atas sebagai dasar penulisan deskripsi. Jika ada ambiguitas (misalnya branch target tidak jelas), tanyakan ke pengguna terlebih dahulu sebelum generate.

---

## Format Output

Hasilkan deskripsi PR dalam Markdown berikut, **gunakan bahasa Indonesia**:

---

## 📋 Deskripsi

[Paragraf 2–4 kalimat: apa yang dilakukan PR ini, mengapa perlu, dan apa dampaknya terhadap aplikasi. Tulis berdasarkan isi commit dan diff, bukan asumsi.]

## 🎯 Jenis Perubahan

Centang semua yang sesuai berdasarkan diff:

- [ ] Fitur baru (`feat`)
- [ ] Perbaikan bug (`fix`)
- [ ] Refactor kode (`refactor`)
- [ ] Penambahan / perbaikan test (`test`)
- [ ] Dokumentasi (`docs`)
- [ ] Styling / UI (`style`)
- [ ] Konfigurasi / chore (`chore`)

## 📁 File yang Diubah

Isi tabel ini berdasarkan output `git diff --stat`:

| File | Jenis Perubahan | Keterangan Singkat |
|------|-----------------|-------------------|
| `path/ke/file.php` | Baru / Diubah / Dihapus | Apa yang berubah di file ini |

## ✅ Checklist Sebelum Merge

Centang item yang sudah terpenuhi berdasarkan isi diff:

- [ ] Kode mengikuti konvensi proyek (Controller tipis, logika di Service, validasi di Form Request)
- [ ] Tidak ada `declare(strict_types=1)` yang ditambahkan
- [ ] Rute baru ada di `routes/modules/<modul>.php`, bukan di `routes/web.php`
- [ ] Navigasi & redirect menggunakan named route
- [ ] View dikembalikan dengan dot-notation yang benar
- [ ] `authorize()` di Form Request memeriksa role/policy, bukan `return true`
- [ ] Test ditambahkan / diperbarui untuk perubahan logika
- [ ] Pint & Larastan tidak menghasilkan error baru
- [ ] Tidak ada konflik dengan branch target

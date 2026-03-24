Paket deploy untuk subfolder /flux sudah siap.

Upload isi folder ini ke document root subfolder hosting Anda, misalnya:
public_html/flux/

Struktur hasil upload yang diharapkan:
- public_html/flux/index.html
- public_html/flux/200.html
- public_html/flux/404.html
- public_html/flux/_nuxt/
- public_html/flux/uploads/
- public_html/flux/api-php/

Catatan:
- Sesuaikan config database di api-php/config.php pada hosting.
- Jika logo tidak tampil, pastikan file uploads/logo ikut ter-upload.

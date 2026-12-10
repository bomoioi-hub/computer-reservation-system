# Third-Party Notices

CRS Platform dirilis dengan lisensi MIT. Proyek ini memakai komponen pihak ketiga berikut; seluruh lisensinya kompatibel untuk dipakai, dimodifikasi, dan didistribusikan bersama aplikasi MIT. Pemberitahuan hak cipta dan lisensi masing-masing komponen wajib dipertahankan.

## Aset front-end yang disertakan di `public/vendor`

| Komponen | Versi | Lisensi |
|---|---|---|
| Bootstrap | 5.3.9 | MIT |
| Bootstrap Icons | 1.13.1 | MIT |
| Chart.js | 4.5.1 | MIT |
| SweetAlert2 | 11.22.5 | MIT |
| html5-qrcode | 2.3.8 | Apache-2.0 |
| Font Inter, Plus Jakarta Sans, Poppins, Roboto, Nunito (paket @fontsource, subset Latin 400–700) | — | SIL Open Font License 1.1 |

Berkas lisensi asli disertakan di masing-masing folder. Catatan: beberapa versi SweetAlert2 memiliki perilaku khusus pada domain berakhiran `.ru`, `.su`, dan `.рф` (diumumkan oleh pemeliharanya). Pengguna yang tidak menginginkannya dapat mengganti konfirmasi dengan modal Bootstrap; `public/js/crs.js` sudah memiliki *fallback* ke `window.confirm` bila SweetAlert2 tidak dimuat.

## Dependensi PHP (Composer)

Mayoritas dependensi berlisensi MIT atau BSD-3-Clause (Laravel Framework, Laravel Sanctum, OpenSpout, dan pustaka Symfony/League). Pengecualian yang perlu diketahui: `dompdf/dompdf` (LGPL-2.1), `dompdf/php-font-lib` (LGPL-2.1-or-later), dan `dompdf/php-svg-lib` (LGPL-3.0-or-later) dipakai sebagai pustaka tanpa modifikasi melalui Composer, sehingga kompatibel dengan distribusi aplikasi MIT; `chillerlan/php-qrcode` berlisensi ganda MIT/Apache-2.0; `nette/utils` dan `nette/schema` berlisensi BSD-3-Clause (dengan opsi GPL). Daftar lengkap dapat dilihat dengan `composer licenses`.

## Pernyataan

Proyek ini tidak menyalin kode sumber proprietary dari Amadeus, Sabre, Travelport, atau produk komersial lainnya. Istilah industri seperti PNR, GDS, dan NDC dipakai hanya sebagai konsep domain.

# Map Tiles Lokal (Offline Fallback)

Folder ini adalah lokasi penyimpanan tile peta lokal untuk Leaflet.

Aplikasi menggunakan **OpenStreetMap online sebagai sumber utama**. Jika tile online gagal dimuat (offline/error), peta beralih ke tile lokal dari URL:

`/maps/{z}/{x}/{y}.png`

Letakkan file di:

`public/maps/{z}/{x}/{y}.png`

Gunakan `public/maps/` atau ubah `VITE_MAP_TILE_URL` bila path tile berbeda.

Contoh struktur:

```text
public/maps/
  0/0/0.png
  10/512/340.png
  15/16320/10880.png
```

## Catatan penting

- Leaflet CSS/JS proyek ini sudah dibundel secara lokal lewat Vite (bukan CDN).
- Online-first: OSM dipakai saat koneksi tersedia.
- Offline fallback: tile lokal dipakai saat OSM gagal. Agar fallback benar-benar tampil, file tile harus tersedia.
- Jangan mengunduh massal tile dari server publik yang melarang scraping/bulk download.
- Gunakan sumber data dengan izin distribusi/offline jelas (mis. ekstrak OSM area sendiri/MBTiles yang diekspor ke XYZ).

## Konfigurasi

Atur di `.env` (opsional):

```env
VITE_MAP_ONLINE_TILE_URL=https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png
VITE_MAP_ONLINE_ATTRIBUTION=&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors
VITE_MAP_TILE_URL=/maps/{z}/{x}/{y}.png
VITE_MAP_ATTRIBUTION="Peta lokal (offline)"
VITE_MAP_MIN_ZOOM=0
VITE_MAP_MAX_ZOOM=19
```

Setelah mengubah nilai `VITE_*`, jalankan ulang `npm run build`.

# Hardware — ESP32 RFID Absensi

Folder ini berisi sketch Arduino/ESP32 untuk alat absensi RFID.

| File | Keterangan |
|---|---|
| `esp32_rfid_code.ino` | Versi yang dipakai pada aplikasi lokal (buzzer di pin 4) |
| `Codingann.ino` | Versi alternatif dengan pengecekan WiFi non-blocking (buzzer di pin 27) |

## Komponen

- ESP32
- Modul RFID MFRC522 (SPI)
- LCD I2C 16x2 (alamat `0x27`)
- Relay (kipas + solenoid pintu)
- Buzzer

## Konfigurasi wajib

Sebelum upload, ganti bagian berikut sesuai jaringan dan wiring Anda:

```cpp
const char* ssid = "WIFI_SSID";
const char* password = "WIFI_PASSWORD";
String serverBaseUrl = "http://192.168.1.10:8000/input-rfid";
```

Pastikan ESP32 dan komputer server berada di jaringan yang sama, dan
`php artisan serve --host=0.0.0.0 --port=8000` dijalankan agar alat bisa
mengakses endpoint `/input-rfid`.

## Alur

1. Kartu ditempel ke reader.
2. ESP32 mengirim `GET /input-rfid?uid=<UID>`.
3. Server memvalidasi UID, jadwal, dan mencatat absensi.
4. Jika berhasil, solenoid pintu dibuka dan LCD menampilkan status.

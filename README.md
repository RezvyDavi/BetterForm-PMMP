# BetterForm

**BetterForm** adalah plugin/library PocketMine-MP modern yang mempermudah pembuatan UI Form (Simple Form, Modal Form, dan Custom Form). Menggunakan gaya penulisan pemrograman berantai (*method chaining*) dan callback per elemen yang membuat kode Anda jauh lebih bersih, terstruktur, dan mudah dibaca.

Library ini **100% backward compatible** dengan format asli FormAPI, sehingga Anda tetap bisa menggunakan format lama jika diinginkan.

---

## Fitur Utama
* **Fluent API & Method Chaining**: Buat dan kirim form dalam satu alur penulisan yang bersambung.
* **Callback Per Elemen**: Tidak perlu lagi `switch-case` manual untuk memetakan index tombol.
* **Type-Safe Response**: Data dari Custom Form dibungkus dalam objek `CustomFormResponse` yang mendukung akses dinamis via properti (`$data->field_name`).
* **Backward Compatible**: Mendukung penuh kode warisan (*legacy code*) yang ditulis untuk FormAPI asli.

---

## Cara Integrasi (Untuk Developer)

### 1. Sebagai Plugin Mandiri
Anda dapat mengunduh phar BetterForm dan memasukkannya ke folder `plugins`. Untuk mewajibkan keberadaannya di plugin Anda, tambahkan baris berikut di `plugin.yml`:
```yaml
depend:
  - BetterForm
```

### 2. Sebagai Virion (Poggit)
Jika Anda menggunakan Poggit untuk membangun plugin, Anda dapat mengintegrasikannya sebagai virion dengan menambahkan baris ini di `.poggit.yml` Anda:
```yaml
projects:
  YourPlugin:
    libs:
      - src: rezvy/BetterForm/libBetterForm
        version: ^1.0.0
```

---

## API & Contoh Penggunaan

### 1. Simple Form (Form dengan Tombol)
Simple Form digunakan untuk menampilkan daftar tombol. Callback untuk setiap tombol dapat ditulis secara inline.

```php
use pocketmine\player\Player;
use rezvy\BetterForm\BetterForm;
use rezvy\BetterForm\SimpleForm;

BetterForm::simple("Menu Utama", "Silakan pilih salah satu opsi di bawah ini:")
    ->addButton("Profil Saya", function(Player $player) {
        $player->sendMessage("Membuka Profil...");
    })
    ->addButton("Hubungi Admin", function(Player $player) {
        $player->sendMessage("Membuka Hubungi Admin...");
    })
    ->addButton("Tombol Ber-Gambar", function(Player $player) {
        $player->sendMessage("Membuka Gambar...");
    }, SimpleForm::IMAGE_TYPE_URL, "https://example.com/icon.png")
    ->onClose(function(Player $player) {
        $player->sendMessage("Anda menutup menu.");
    })
    ->send($player);
```

#### Variasi `addButton()`:
* **Teks saja:** `->addButton("Tombol", fn(Player $p) => ...)`
* **Gambar URL:** `->addButton("Tombol", SimpleForm::IMAGE_TYPE_URL, "https://url.com/img.png", fn(Player $p) => ...)`
* **Gambar Path (Resource Pack):** `->addButton("Tombol", SimpleForm::IMAGE_TYPE_PATH, "textures/items/diamond", fn(Player $p) => ...)`

---

### 2. Modal Form (Konfirmasi Ya / Tidak)
Modal Form digunakan untuk meminta persetujuan konfirmasi (Ya/Tidak) dari player.

```php
use pocketmine\player\Player;
use rezvy\BetterForm\BetterForm;

BetterForm::modal("Konfirmasi Pembelian", "Apakah Anda yakin ingin membeli item ini?")
    ->setYesButton("Beli (Ya)")
    ->setNoButton("Batal (Tidak)")
    ->onYes(function(Player $player) {
        $player->sendMessage("Item berhasil dibeli!");
    })
    ->onNo(function(Player $player) {
        $player->sendMessage("Pembelian dibatalkan.");
    })
    ->onClose(function(Player $player) {
        $player->sendMessage("Form ditutup tanpa memilih.");
    })
    ->send($player);
```

---

### 3. Custom Form (Form Input Kompleks)
Custom Form digunakan untuk form dengan input beragam seperti input teks, toggle, slider, dropdown, dsb.

```php
use pocketmine\player\Player;
use rezvy\BetterForm\BetterForm;
use rezvy\BetterForm\CustomFormResponse;

BetterForm::custom("Pengaturan Akun")
    ->addInputField("username", "Masukkan Nama Baru:", "Tulis nama di sini...")
    ->addToggleField("vip_tag", "Aktifkan Tag VIP", false)
    ->addSliderField("fov", "Batas FOV", 70, 110, 5, 90) // min, max, step, default
    ->addDropdownField("server", "Pilih Server Tujuan", ["Lobby", "Survival", "Skyblock"])
    ->onSubmit(function(Player $player, CustomFormResponse $data) {
        // Akses mudah via properti dinamis objek
        $name = $data->username;
        $showVip = $data->vip_tag;
        $fovValue = $data->fov;
        
        // Akses via array offset
        $selectedServer = $data["server"]; // mengembalikan index (0, 1, atau 2)

        $player->sendMessage("Halo {$name}, FOV Anda disetel ke {$fovValue}!");
    })
    ->onClose(function(Player $player) {
        $player->sendMessage("Pengaturan tidak disimpan.");
    })
    ->send($player);
```

---

## Perbandingan Fitur

| Fitur | FormAPI Klasik | BetterForm (API Baru) |
|---|---|---|
| **Penanganan Klik** | Menggunakan `switch-case` pada index angka tombol | Callback langsung ditempatkan per tombol |
| **Metode Pembuatan** | Instansiasi manual `new SimpleForm(...)` | Menggunakan static builder `BetterForm::simple(...)` |
| **Pengiriman Form** | `$player->sendForm($form)` terpisah | Method chaining langsung `->send($player)` |
| **Akses Data Custom Form** | Harus mengetahui posisi array dan index manual | Menggunakan properti objek type-safe (`$data->key`) |
| **Event Close** | Harus dicek manual jika `$data === null` | Tersedia method `->onClose(...)` terdedikasi |

# Diagram Sistem I Wash (Manajemen Laundry)

Stack: HTML + JavaScript, PHP (PDO), MySQL/MariaDB.

## 1. Use Case Diagram

Mermaid belum punya tipe use case bawaan, sehingga digambar dengan flowchart.

```mermaid
flowchart LR
    AK["👤 Admin/Kasir"]
    OW["👤 Owner"]

    subgraph S["Sistem I Wash"]
        UC1(["Login / Logout"])
        UC2(["Melihat dashboard"])
        UC3(["Melihat pelanggan dan riwayat"])
        UC4(["Tambah / ubah pelanggan"])
        UC5(["Kelola layanan"])
        UC6(["Membuat transaksi"])
        UC7(["Memperbarui status cucian"])
        UC8(["Melihat detail dan cetak nota"])
        UC9(["Melunasi pembayaran"])
        UC10(["Melihat laporan pendapatan"])
    end

    AK --- UC1
    AK --- UC2
    AK --- UC3
    AK --- UC4
    AK --- UC5
    AK --- UC6
    AK --- UC7
    AK --- UC8
    AK --- UC9
    OW --- UC1
    OW --- UC2
    OW --- UC3
    OW --- UC5
    OW --- UC10
```

## 2. Class Diagram

Backend ditulis secara prosedural, jadi diagram ini menggambarkan model data (tabel di `database.sql`). Method menunjukkan aksi pada `api.php`.

```mermaid
classDiagram
    class User {
        +int id
        +string nama
        +string email
        -string password
        +enum role
        +bool aktif
        +login()
        +logout()
    }
    class Pelanggan {
        +int id
        +string nama
        +string telepon
        +string alamat
        +string catatan
        +list()
        +save()
        +history()
    }
    class Layanan {
        +int id
        +string nama
        +enum jenis
        +string satuan
        +int harga
        +int durasi_jam
        +bool aktif
        +list()
        +save()
        +toggle()
    }
    class Transaksi {
        +int id
        +string no_order
        +int total
        +enum status
        +enum metode_pembayaran
        +enum status_pembayaran
        +int uang_diterima
        +int kembalian
        +datetime estimasi_selesai
        +create()
        +updateStatus()
        +pay()
    }
    class TransaksiItem {
        +int id
        +string nama_layanan
        +decimal jumlah
        +int harga_satuan
        +int subtotal
    }
    class Pembayaran {
        +int id
        +int jumlah
        +enum metode
        +datetime created_at
    }
    class RiwayatStatus {
        +int id
        +enum status
        +datetime created_at
    }

    Pelanggan "1" --> "0..*" Transaksi : memesan
    User "1" --> "0..*" Transaksi : mencatat
    Transaksi "1" *-- "1..*" TransaksiItem : berisi
    Layanan "0..1" --> "0..*" TransaksiItem : dipilih
    Layanan "1" --> "0..*" Transaksi : layanan utama
    Transaksi "1" --> "0..*" Pembayaran : dibayar
    Transaksi "1" --> "1..*" RiwayatStatus : dilacak
    User "1" --> "0..*" Pembayaran : menerima
    User "1" --> "0..*" RiwayatStatus : mengubah
```

## 3. Activity Diagram

### 3.1 Membuat Transaksi

```mermaid
flowchart TD
    A((Mulai)) --> B[Pilih pelanggan]
    B --> C{Pelanggan sudah terdaftar?}
    C -- Tidak --> D[Tambah pelanggan baru] --> E
    C -- Ya --> E[Pilih layanan dan jumlah]
    E --> F[Sistem menghitung total]
    F --> G[Pilih metode pembayaran]
    G --> H{Tunai dan uang kurang?}
    H -- Ya --> I{Simpan sebagai belum lunas?}
    I -- Tidak --> G
    I -- Ya --> J[Simpan transaksi: belum lunas]
    H -- Tidak --> K[Simpan transaksi: lunas]
    J --> L[Buat nomor order dan status Diproses]
    K --> L
    L --> M((Selesai))
```

### 3.2 Proses Cucian sampai Diambil

```mermaid
flowchart TD
    A((Mulai)) --> B[Diproses]
    B --> C[Dicuci]
    C --> D[Disetrika]
    D --> E[Selesai]
    E --> F{Sudah lunas?}
    F -- Tidak --> G[Lunasi pembayaran] --> H
    F -- Ya --> H[Sudah Diambil]
    H --> I((Selesai))
```

## 4. Sequence Diagram

### 4.1 Login

```mermaid
sequenceDiagram
    actor U as Pengguna
    participant W as login.html
    participant A as api.php
    participant DB as MySQL

    U->>W: Isi email dan kata sandi
    W->>A: POST action=login
    A->>DB: SELECT user berdasarkan email
    DB-->>A: Data user
    alt Kredensial salah
        A-->>W: 401
        W-->>U: Tampilkan pesan error
    else Akun nonaktif
        A-->>W: 403
        W-->>U: Tampilkan pesan error
    else Berhasil
        A->>A: Buat sesi
        A-->>W: Data user dan role
        W-->>U: Buka halaman sesuai role
    end
```

### 4.2 Membuat Transaksi

```mermaid
sequenceDiagram
    actor K as Admin/Kasir
    participant W as transaksi.html
    participant A as api.php
    participant DB as MySQL

    W->>A: GET customers.list dan services.list
    A->>DB: Ambil pelanggan dan layanan aktif
    DB-->>A: Data
    A-->>W: JSON
    K->>W: Pilih pelanggan, layanan, pembayaran
    W->>A: POST orders.create
    A->>DB: Validasi pelanggan dan layanan
    alt Uang tunai kurang
        A-->>W: 409 payment_short
        W-->>K: Minta konfirmasi belum lunas
        K->>W: Setuju
        W->>A: POST orders.create (allow_unpaid)
        A->>DB: Validasi ulang
    end
    A->>DB: BEGIN
    A->>DB: Simpan transaksi dan item
    opt Ada uang dibayarkan
        A->>DB: Simpan pembayaran
    end
    A->>DB: Simpan riwayat status
    A->>DB: COMMIT
    A-->>W: id dan nomor order
    W-->>K: Tampilkan hasil transaksi
```

### 4.3 Memperbarui Status

```mermaid
sequenceDiagram
    actor K as Admin/Kasir
    participant W as status_cucian.html
    participant A as api.php
    participant DB as MySQL

    K->>W: Klik tahap berikutnya
    W->>A: POST orders.status
    A->>DB: Kunci dan baca transaksi
    DB-->>A: Status saat ini
    alt Urutan tidak valid atau belum lunas saat diambil
        A->>DB: ROLLBACK
        A-->>W: 409
        W-->>K: Tampilkan pesan
    else Valid
        A->>DB: UPDATE status dan INSERT riwayat
        A->>DB: COMMIT
        A-->>W: Status baru
        W-->>K: Perbarui tampilan
    end
```

## 5. Deployment Diagram

Konfigurasi untuk menjalankan secara lokal (misalnya dengan XAMPP).

```mermaid
flowchart LR
    subgraph C["Device: Komputer Pengguna"]
        B["Web Browser<br/>HTML, CSS, JavaScript, api.js"]
    end
    subgraph S["Device: Server (localhost)"]
        subgraph W["Apache + PHP"]
            P["api.php<br/>setup.php<br/>config.php"]
            H["File statis *.html"]
        end
        subgraph D["MariaDB"]
            DB[("Database iwash")]
        end
    end

    B -- "HTTP: minta halaman" --> H
    B -- "HTTP: JSON + cookie sesi" --> P
    P -- "PDO, TCP 3306" --> DB
```

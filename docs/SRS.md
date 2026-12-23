# Software Requirements Specification (SRS)

## Askan — Sistem Ticketing Personal & Permintaan Layanan

| Atribut | Nilai |
| --- | --- |
| **Nama Proyek** | Askan |
| **Jenis Dokumen** | Software Requirements Specification (SRS) |
| **Versi Dokumen** | `1.1.0-draft` |
| **Status** | Draft (Diselaraskan untuk Phase 1 MVP) |
| **Tanggal** | 2026-12-23 |
| **Penulis** | Pemilik Produk / Solo Admin Askan |
| **Organisasi / Pemilik** | Askan (Independent / Personal Project) |
| **Standar Acuan** | IEEE Std 830-1998, ISO/IEC/IEEE 29148:2018, [`jam01/SRS-Template`](https://github.com/jam01/SRS-Template/blob/master/srs-template.md) |

---

## Table of Contents

- [Revision History](#revision-history)
- [1. Introduction](#1-introduction)
  - [1.1 Document Purpose](#11-document-purpose)
  - [1.2 Product Scope](#12-product-scope)
  - [1.3 Definitions, Acronyms, and Abbreviations](#13-definitions-acronyms-and-abbreviations)
  - [1.4 References](#14-references)
  - [1.5 Document Overview](#15-document-overview)
- [2. Product Overview](#2-product-overview)
  - [2.1 Product Perspective](#21-product-perspective)
  - [2.2 Product Functions](#22-product-functions)
  - [2.3 Product Constraints](#23-product-constraints)
  - [2.4 User Characteristics](#24-user-characteristics)
  - [2.5 Assumptions and Dependencies](#25-assumptions-and-dependencies)
  - [2.6 Apportioning of Requirements](#26-apportioning-of-requirements)
- [3. Requirements](#3-requirements)
  - [3.1 External Interfaces](#31-external-interfaces)
    - [3.1.1 User Interfaces](#311-user-interfaces)
    - [3.1.2 Hardware Interfaces](#312-hardware-interfaces)
    - [3.1.3 Software Interfaces](#313-software-interfaces)
    - [3.1.4 Communications Interfaces](#314-communications-interfaces)
  - [3.2 Functional Requirements](#32-functional-requirements)
    - [3.2.1 Autentikasi & Manajemen Akun](#321-autentikasi--manajemen-akun)
    - [3.2.2 Manajemen Tiket, Kuota & Siklus Hidup](#322-manajemen-tiket-kuota--siklus-hidup)
    - [3.2.3 Percakapan Thread & Lampiran File](#323-percakapan-thread--lampiran-file)
    - [3.2.4 Notifikasi](#324-notifikasi)
    - [3.2.5 Dashboard & Moderasi Admin](#325-dashboard--moderasi-admin)
    - [3.2.6 REST API](#326-rest-api)
    - [3.2.7 Payment, Fast-Track & Subscription](#327-payment-fast-track--subscription)
    - [3.2.8 Integrasi AI Hybrid](#328-integrasi-ai-hybrid)
  - [3.3 Quality of Service](#33-quality-of-service)
    - [3.3.1 Performance](#331-performance)
    - [3.3.2 Security](#332-security)
    - [3.3.3 Reliability & Availability](#333-reliability--availability)
    - [3.3.4 Usability & Accessibility](#334-usability--accessibility)
    - [3.3.5 Observability](#335-observability)
  - [3.4 Compliance](#34-compliance)
  - [3.5 Design and Implementation Constraints](#35-design-and-implementation-constraints)
  - [3.6 AI/ML](#36-aiml)
    - [3.6.1 Model & Architecture Specification](#361-model--architecture-specification)
    - [3.6.2 Data Management & Tenant Isolation](#362-data-management--tenant-isolation)
    - [3.6.3 Guardrails & Fallback](#363-guardrails--fallback)
    - [3.6.4 Ethics & Human-in-the-Loop](#364-ethics--human-in-the-loop)
- [4. Verification](#4-verification)
  - [4.1 Verification Methods](#41-verification-methods)
  - [4.2 Verification Environment](#42-verification-environment)
  - [4.3 Requirements Traceability Matrix](#43-requirements-traceability-matrix)
- [Appendixes](#appendixes)
  - [Appendix A: Gambaran Awal Model Data Konseptual (Non-Normative)](#appendix-a-gambaran-awal-model-data-konseptual-non-normative)
  - [Appendix B: Rekap Keputusan Kunci](#appendix-b-rekap-keputusan-kunci)

---

## Revision History

| Versi | Tanggal | Penulis | Ringkasan Perubahan |
| --- | --- | --- | --- |
| `1.0.0-draft` | 2026-12-22 | Pemilik Produk / Solo Admin | Penyusunan awal SRS Askan berdasarkan 21 keputusan hasil penyelarasan kebutuhan (Phase 1 MVP rinci, Phase 2 & 3 konseptual). |
| `1.1.0-draft` | 2026-12-23 | Pemilik Produk / Solo Admin | Penyelarasan detail Phase 1 (MVP): hak tutup paksa `Closed` oleh Admin, pesan *append-only* untuk semua pihak, deskripsi awal sebagai *Message* pertama, urutan FIFO & tab *Spam/Restore*, email ringkas tanpa isi pesan + *cooldown* 5 menit, stack Blade+Tailwind v4+Alpine.js & PostgreSQL 15+, serta penambahan `GLOSSARY.md` dan `docs/adr/`. |

---

## 1. Introduction

### 1.1 Document Purpose

Dokumen Software Requirements Specification (SRS) ini mendefinisikan kebutuhan fungsional, non-fungsional, antarmuka eksternal, batasan, dan kriteria verifikasi untuk sistem ticketing **Askan**.

Dokumen ini berfungsi sebagai:
1. **Kontrak kebutuhan resmi** untuk pengembangan **Phase 1 (MVP)** yang bersifat rinci, spesifik, dan dapat diuji (*verifiable*).
2. **Pedoman arsitektur dan *roadmap*** untuk perluasan **Phase 2 (REST API & Payment/Subscription)** serta **Phase 3 (Integrasi AI Hybrid)** yang ditulis pada tingkat konseptual agar keputusan desain MVP tidak menghalangi pengembangan berikutnya, tanpa melakukan *over-specifying* atas detail yang belum final.
3. **Acuan tunggal** bagi pemilik produk/pengembang, penguji (QA/UAT), serta asisten AI selama siklus perancangan, implementasi, dan pengujian.

### 1.2 Product Scope

**Askan** adalah sistem ticketing berbasis web yang dirancang khusus bagi seorang *solo-admin* (pemilik produk/pengembang) sebagai satu pintu resmi untuk menerima, mengelola, dan menjawab pertanyaan, permintaan, maupun laporan bug dari para pengguna (*Customer*) terkait seluruh produk atau proyek yang dibangun oleh pemilik sistem.

#### Dalam Cakupan (*In-Scope*)

| Fase | Status | Ringkasan Cakupan |
| --- | --- | --- |
| **Phase 1 — MVP** | Rinci & Wajib (*Must-Have*) | Aplikasi web full-stack Laravel PHP; autentikasi email/password (self-register khusus Customer, akun Admin via seeder/CLI); portal Customer & dashboard Admin; tiket privat dengan ID unik, kategori, kuota tiket aktif (default maks 1), prioritas internal khusus Admin, dan siklus hidup 5 status; thread percakapan asinkron dengan Markdown aman & lampiran privat; notifikasi email async & *unread badge*; moderasi spam (*soft delete*) & suspend Customer. |
| **Phase 2 — REST API & Payment** | Terencana (*Planned*) | Ekspos REST API `/api/v1/` (Laravel Sanctum) dengan paritas alur Customer untuk klien eksternal/embed widget; monetisasi gabungan **Pay-per-Ticket Fast-Track** (prioritas & SLA lebih cepat) dan **Tiered Subscription** (peningkatan kuota tiket aktif, mis. Tier X = 3, Tier Y = 5, serta benefit prioritas); abstraksi *Payment Gateway Adapter* (fokus awal pasar Indonesia). |
| **Phase 3 — AI Hybrid** | Terencana (*Planned*) | Manajemen *Knowledge Base* (KB) publik oleh Admin; **Pre-Ticket FAQ Assistant** (defleksi pertanyaan berulang sebelum tiket dibuat, berbasis KB publik); **Admin Copilot** (ringkasan tiket, saran kategori, dan draf balasan tanpa pengiriman otomatis); *guardrail* privasi ketat dan *fallback* saat layanan AI gagal. |

#### Di Luar Cakupan (*Out-of-Scope* untuk MVP)

Hal-hal berikut **secara eksplisit tidak termasuk** dalam Phase 1 (MVP):
- Halaman registrasi (*signup*) publik untuk peran Admin.
- Manajemen multi-agen, *team assignment*, *department routing*, atau eskalasi bertingkat antar-Admin.
- *Live chat* real-time berbasis WebSocket (mis. Laravel Reverb, Pusher, Redis pub/sub).
- Tiket publik, forum komunitas, atau fitur berbagi/voting tiket antar-Customer.
- *Social login* (Google, GitHub, dll.) atau *Single Sign-On* (SSO).
- Penghapusan tiket/pesan oleh Customer atau fitur *reopen* tiket berstatus `Closed`.
- Integrasi notifikasi WhatsApp, SMS, atau *push notification* browser.
- Pembayaran, *payment gateway*, dan *auto-refund* otomatis jika target SLA terlewat.
- Chatbot AI otomatis atau pembalasan otomatis atas nama Admin.

### 1.3 Definitions, Acronyms, and Abbreviations

| Istilah / Akronim | Definisi |
| --- | --- |
| **Askan** | Nama resmi sistem ticketing personal yang dispesifikasikan dalam dokumen ini. |
| **Customer** | Pengguna eksternal yang mendaftar secara publik untuk membuat tiket pertanyaan/permintaan/laporan dan berkomunikasi dengan Admin melalui thread privat. |
| **Admin** | Pemilik tunggal sistem (*solo-admin*) yang mengelola seluruh tiket, kategori, pengguna, dan konfigurasi Askan. |
| **Ticket (Tiket)** | Unit rekaman permintaan/pertanyaan privat antara satu Customer dan Admin dengan ID unik (mis. `ASK-0001`). |
| **Active Ticket (Tiket Aktif)** | Setiap tiket milik Customer yang statusnya **belum** `Closed`—mencakup `Open`, `In Progress`, `Waiting for Customer`, dan **`Resolved`**. |
| **Active Ticket Quota (Kuota Tiket Aktif)** | Batas maksimum jumlah *Active Ticket* yang boleh dimiliki seorang Customer pada satu waktu. Default akun gratis adalah **1** tiket aktif. |
| **Internal Triage Priority** | Label prioritas triase internal (`Low`, `Normal`, `High`) yang **hanya dikontrol oleh Admin/sistem dan tersembunyi dari Customer**. |
| **Service Tier** | Label tingkat layanan yang terlihat oleh Customer (mulai Phase 2), seperti `Standard` (gratis) atau `Priority / Fast-Track` (berbayar). |
| **Fast-Track** | Opsi pembayaran per tiket (*Pay-per-Ticket*) pada Phase 2 untuk menaikkan satu tiket ke jalur prioritas dengan target respon lebih cepat. |
| **SLA** | *Service Level Agreement* — target waktu respon pertama/tindak lanjut Admin yang dihitung pada jam operasional Admin tanpa mekanisme *auto-refund*. |
| **Internal Notes** | Catatan teks pribadi pada halaman detail tiket yang hanya dapat dilihat dan ditulis oleh Admin (tidak pernah dikirim atau ditampilkan ke Customer). |
| **Append-Only** | Kebijakan integritas pesan yang melarang pengeditan maupun penghapusan pesan setelah dikirim ke dalam thread tiket baik oleh Customer maupun Admin. |
| **Soft Delete** | Mekanisme penyembunyian/penghapusan logis pada basis data (mis. mengisi kolom `deleted_at`) sehingga data tetap tersimpan untuk jejak audit. |
| **KB (Knowledge Base)** | Kumpulan artikel FAQ/dokumentasi publik yang dikurasi Admin sebagai satu-satunya sumber jawaban *Pre-Ticket FAQ Assistant* pada Phase 3. |
| **Pre-Ticket Deflection** | Upaya menjawab pertanyaan umum Customer melalui *Pre-Ticket FAQ Assistant* sebelum Customer benar-benar membuka tiket baru. |
| **Admin Copilot** | Fitur bantuan AI di Admin Dashboard (Phase 3) yang membuat ringkasan tiket, saran kategori, dan draf balasan untuk ditinjau Admin sebelum dikirim. |
| **HITL** | *Human-in-the-Loop* — prinsip kendali manusia wajib di mana AI tidak mengirim balasan kepada Customer tanpa persetujuan eksplisit Admin. |
| **IDOR** | *Insecure Direct Object Reference* — kerentanan keamanan saat pengguna dapat mengakses objek milik pengguna lain hanya dengan memanipulasi ID di URL/request. |
| **RBAC** | *Role-Based Access Control* — mekanisme pembatasan hak akses berdasarkan peran (`customer` vs `admin`). |
| **REST API** | *Representational State Transfer Application Programming Interface* berbasis JSON over HTTP/HTTPS (Phase 2). |
| **Sanctum** | Paket autentikasi resmi Laravel untuk menerbitkan dan memvalidasi *Bearer API token* (Phase 2). |
| **Queue** | Mekanisme antrean tugas asinkron (mis. pengiriman email) agar permintaan HTTP pengguna tetap cepat. |
| **MVP** | *Minimum Viable Product* — versi awal fungsional penuh (Phase 1) yang siap digunakan secara produksi. |

### 1.4 References

1. IEEE Computer Society, *IEEE Std 830-1998: IEEE Recommended Practice for Software Requirements Specifications*.
2. ISO/IEC/IEEE, *ISO/IEC/IEEE 29148:2018: Systems and software engineering — Life cycle processes — Requirements engineering*.
3. `jam01/SRS-Template`, [*srs-template.md*](https://github.com/jam01/SRS-Template/blob/master/srs-template.md) — Referensi struktur SRS Markdown modern.
4. Laravel Documentation, [*Laravel 11.x / 12.x Documentation*](https://laravel.com/docs) — Konvensi arsitektur, keamanan, Queue, Scheduler, dan Sanctum.
5. OWASP Foundation, [*OWASP Top 10 Web Application Security Risks*](https://owasp.org/www-project-top-ten/).
6. Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP) Republik Indonesia — Acuan prinsip minimisasi, keamanan, dan isolasi data pribadi.

### 1.5 Document Overview

- **Bagian 2 (Product Overview)** menyajikan konteks sistem, diagram alur dan siklus hidup tiket, batasan produk, karakteristik pengguna, asumsi/ketergantungan, serta pembagian kebutuhan lintas fase (*apportioning*).
- **Bagian 3 (Requirements)** mendefinisikan secara terstruktur seluruh antarmuka eksternal (`IF-*`), kebutuhan fungsional (`FR-*`), atribut kualitas/NFR (`NFR-*`), kepatuhan, batasan desain/implementasi, dan ketentuan AI/ML.
- **Bagian 4 (Verification)** menjelaskan metode verifikasi, lingkungan pengujian, dan *Requirements Traceability Matrix* (RTM).
- **Appendixes** berisi gambaran awal model data konseptual (non-normatif) dan rekap 21 keputusan desain hasil penyelarasan bersama pemilik produk.

---

## 2. Product Overview

### 2.1 Product Perspective

**Askan** adalah aplikasi web *standalone* yang dibangun menggunakan **Laravel PHP** dengan pola arsitektur monolitik modular (*full-stack server-rendered* pada Phase 1) dan lapisan logika bisnis (*service/domain layer*) terpisah agar siap melayani klien eksternal melalui REST API pada Phase 2.

Diagram berikut menunjukkan konteks sistem Askan beserta batas komponen Phase 1 (MVP) dan integrasi terencana pada Phase 2 serta Phase 3:

```mermaid
flowchart LR
    Customer["Customer (Browser)"]
    Admin["Solo Admin (Browser)"]
    ExtClient["Klien Eksternal / Widget (Phase 2)"]

    subgraph Askan["Sistem Askan (Laravel PHP)"]
        WebUI["Web Portal & Admin Dashboard (Phase 1)"]
        ApiLayer["REST API /api/v1 + Sanctum (Phase 2)"]
        Domain["Domain / Service Layer (Tiket, Kuota, Auth)"]
        Queue["Queue Worker & Scheduler"]
        PayAdapter["Payment Gateway Adapter (Phase 2)"]
        AiAdapter["AI / LLM Adapter (Phase 3)"]
    end

    DB["Relational DB (MySQL / PostgreSQL)"]
    Storage["Private File Storage"]
    SMTP["Layanan Email / SMTP"]
    PayGW["Payment Gateway ID (Midtrans / Xendit)"]
    LLM["External LLM Provider API"]

    Customer --> WebUI
    Admin --> WebUI
    ExtClient -.-> ApiLayer
    WebUI --> Domain
    ApiLayer -.-> Domain
    Domain --> DB
    Domain --> Storage
    Domain --> Queue
    Queue --> SMTP
    Domain -.-> PayAdapter
    PayAdapter -.-> PayGW
    Domain -.-> AiAdapter
    AiAdapter -.-> LLM
```

> *Catatan:* Garis solid menunjukkan komponen wajib **Phase 1 (MVP)**, sedangkan garis putus-putus menunjukkan perluasan terencana **Phase 2 & Phase 3**.

### 2.2 Product Functions

Ringkasan kapabilitas fungsional Askan per modul:
1. **Autentikasi & Akun** (Phase 1): Registrasi mandiri Customer dengan verifikasi email, login terpusat dengan pengalihan berbasis peran (*role redirect*), reset password, edit profil, pembuatan akun Admin via seeder/CLI, dan mekanisme *suspend* akun.
2. **Manajemen Tiket & Kuota Aktif** (Phase 1): Pembuatan tiket dengan nomor referensi unik, privasi ketat per tiket, penerapan kuota tiket aktif *configurable* sejak MVP (default maks 1 tiket aktif), kontrol prioritas internal khusus Admin, dan pengelolaan siklus hidup 5 status.
3. **Thread Percakapan & Lampiran** (Phase 1): Percakapan asinkron kronologis, format Markdown aman, unggah/unduh lampiran privat terotorisasi, sifat pesan *append-only*, serta pelacakan status *unread*.
4. **Notifikasi** (Phase 1): *Unread badge* di web UI dan pengiriman email asinkron melalui Queue untuk 4 pemicu operasional utama.
5. **Dashboard & Moderasi Admin** (Phase 1): Kartu ringkasan metrik, antrean tiket dengan filter/pencarian/pengurutan triase, *Internal Notes* privat, CRUD kategori/topik, *soft delete* tiket spam, serta manajemen & *suspend* Customer.
6. **REST API** (Phase 2): Akses JSON terautentikasi token Sanctum untuk konsumsi SPA, mobile app, atau *embed widget* di situs proyek lain milik pemilik sistem.
7. **Payment, Fast-Track & Subscription** (Phase 2): Monetisasi berbasis *Pay-per-Ticket Fast-Track* dan *Tiered Subscription* (meningkatkan kuota tiket aktif dan prioritas) via *Payment Gateway Adapter*.
8. **AI Hybrid** (Phase 3): *Pre-Ticket FAQ Assistant* berbasis *Knowledge Base* publik dan *Admin Copilot* di halaman detail tiket dengan prinsip *Human-in-the-Loop*.

#### Diagram Siklus Hidup Status Tiket

```mermaid
stateDiagram-v2
    [*] --> Open : Customer membuat tiket baru
    Open --> In_Progress : Admin mulai menangani / balas (default)
    Open --> Waiting_for_Customer : Admin meminta info lanjutan
    Open --> Resolved : Admin menandai selesai
    Open --> Closed : Customer klik "Konfirmasi Selesai" / Admin tutup paksa

    In_Progress --> Waiting_for_Customer : Admin meminta info lanjutan
    In_Progress --> Resolved : Admin menandai selesai
    In_Progress --> Closed : Customer klik "Konfirmasi Selesai" / Admin tutup paksa

    Waiting_for_Customer --> In_Progress : Customer membalas pesan (auto)
    Waiting_for_Customer --> Resolved : Admin menandai selesai
    Waiting_for_Customer --> Closed : Customer klik "Konfirmasi Selesai" / Admin tutup paksa

    Resolved --> Open : Customer membalas pesan (auto)
    Resolved --> Closed : Customer klik "Konfirmasi Selesai" / Admin tutup paksa
    Resolved --> Closed : Auto-close scheduler (7 hari / 168 jam tanpa balasan)

    Closed --> [*] : Read-only / terminal (tidak dapat dibalas atau di-reopen)
```

> *Catatan Status Aktif & Koreksi Admin:* Status `Open`, `In Progress`, `Waiting for Customer`, dan **`Resolved`** seluruhnya dihitung sebagai **tiket aktif** terhadap kuota tiket aktif Customer sampai tiket resmi berstatus `Closed`. Selama tiket belum `Closed`, Admin bebas memindahkan status secara manual di antara 4 status aktif maupun menutup paksa ke `Closed`.

### 2.3 Product Constraints

1. **Model Operasional Solo-Admin:** Seluruh manajemen tiket ditangani oleh 1 orang Admin; alur harus efisien untuk satu operator dan tidak mengasumsikan ketersediaan *real-time* 24/7.
2. **Keamanan Peran Admin:** Tidak boleh ada rute atau halaman registrasi publik untuk peran Admin.
3. **Privasi Tiket Mutlak:** Seluruh tiket dan lampirannya bersifat privat (hanya dapat diakses oleh Customer pembuat tiket dan Admin).
4. **Kuota Tiket Aktif sejak MVP:** Setiap akun gratis dibatasi maksimal **1 tiket aktif** pada satu waktu (`Open`, `In Progress`, `Waiting for Customer`, atau `Resolved`) hingga tiket berstatus `Closed`.
5. **Kontrol Prioritas Internal:** Customer tidak boleh memilih atau mengubah `internal_priority` (`Low`/`Normal`/`High`) dan label tersebut tidak boleh ditampilkan kepada Customer.
6. **Batasan Lampiran & Integritas Thread:** Format diizinkan hanya `JPG`, `PNG`, `WebP`, `PDF`, `TXT`, dan `ZIP`; ukuran maks **5 MB per file**; jumlah maks **3 file per pesan**; pesan bersifat *append-only* (tidak dapat diedit/dihapus oleh Customer maupun Admin) dan wajib berisi teks.
7. **Kebijakan SLA Phase 2:** Target waktu respon (SLA) dihitung berdasarkan jam operasional Admin yang diumumkan secara transparan tanpa mekanisme *auto-refund*.
8. **Teknologi Inti:** Harus dibangun menggunakan ekosistem Laravel PHP (PHP 8.2+) dan basis data relasional (MySQL 8+ atau PostgreSQL 15+).

### 2.4 User Characteristics

| Peran | Deskripsi & Jumlah | Pembuatan Akun | Kemampuan Teknis | Hak Akses Utama |
| --- | --- | --- | --- | --- |
| **Customer** | Pengguna eksternal yang bertanya, mengajukan permintaan, atau melaporkan bug atas proyek milik Admin (puluhan hingga ratusan pengguna aktif di skala awal). | Registrasi mandiri (*self-register*) dengan verifikasi email wajib. | Umum (terbiasa menggunakan aplikasi web standar di desktop/mobile). | Mengelola profil sendiri, membuat tiket (sesuai kuota aktif), melihat & membalas tiket milik sendiri, mengunduh lampiran tiket sendiri, dan menutup (`Closed`) tiket sendiri. |
| **Admin** | Pemilik tunggal produk (*solo-admin*, tepat 1 akun pada operasi MVP). | Dibuat melalui *database seeder* atau perintah Artisan CLI (tanpa signup publik). | Tinggi (pengembang & operator sistem). | Akses penuh ke dashboard metrik, seluruh tiket, ubah status (antar 4 status aktif & tutup paksa `Closed`), ubah prioritas internal/kategori, kelola *Internal Notes*, *soft delete* & *restore* tiket spam, CRUD kategori, serta lihat riwayat & *suspend/unsuspend* Customer. |

### 2.5 Assumptions and Dependencies

#### Asumsi
- Admin memiliki alamat email operasional aktif untuk menerima notifikasi tiket baru dan balasan Customer.
- Admin menetapkan dan mengomunikasikan jam operasional respon secara jelas pada halaman portal/pricing (terutama saat Phase 2 aktif).
- Skala penggunaan awal berada pada kisaran puluhan hingga ratusan Customer aktif sehingga satu *instance* VPS atau PaaS standar memadai.
- Untuk Phase 3, Admin bersedia menyusun dan memperbarui artikel *Knowledge Base* publik sebagai sumber data *Pre-Ticket FAQ Assistant*.

#### Ketergantungan
- **Layanan SMTP / Transactional Email** (mis. Mailgun, Postmark, SES, Resend, atau SMTP server) untuk verifikasi email, reset password, dan notifikasi tiket.
- **Queue Worker & Cron Scheduler** pada server produksi untuk menjalankan antrean email asinkron dan tugas terjadwal *auto-close* tiket `Resolved` setelah 7 hari.
- **Sertifikat SSL/TLS (HTTPS)** aktif pada lingkungan produksi.
- **Payment Gateway Pihak Ketiga** (Phase 2 — kandidat awal: Midtrans atau Xendit untuk pasar Indonesia).
- **External LLM Provider API** (Phase 3 — diakses melalui antarmuka adaptor agar tidak terkunci pada satu vendor).

### 2.6 Apportioning of Requirements

Tabel berikut memetakan pembagian fitur lintas fase beserta *architectural hooks* yang wajib disiapkan sejak Phase 1:

| Area Fitur | Phase 1 (MVP — Must-Have) | Phase 2 (Planned) | Phase 3 (Planned) | *Architectural Hook* di Phase 1 |
| --- | --- | --- | --- | --- |
| **Autentikasi & Akun** | Email+password, verifikasi email, reset password, single login page, Admin seeder/CLI, suspend Customer | Token API via Laravel Sanctum | — | Kolom `role`, `status` (aktif/suspended), dan kebijakan RBAC terpusat |
| **Tiket & Kuota** | ID unik, kategori, kuota aktif (default 1), 5 status, auto-close 7 hari, *soft delete* spam | Kuota dinamis dari langganan (mis. Tier X = 3, Tier Y = 5) | Integrasi saran kategori & eskalasi dari FAQ Assistant | Nilai `active_ticket_quota` disimpan *configurable* per user/tier, bukan *hardcoded* `1` |
| **Prioritas & Tier** | `internal_priority` (`Low`/`Normal`/`High`) khusus Admin & tersembunyi dari Customer | `service_tier` (`Standard` vs `Priority / Fast-Track`) otomatis menaikkan prioritas internal | — | Pisahkan kolom `internal_priority` (internal) dan `service_tier` (eksternal) |
| **Percakapan & Notifikasi** | Thread asinkron, Markdown aman, lampiran privat (5 MB / 3 file), *append-only*, email queue + *unread badge* | Akses thread & unggah lampiran via REST API | Ringkasan & draf balasan Admin Copilot (HITL) | Bungkus logika tiket & pesan dalam *Domain/Service Layer* yang reusable |
| **Antarmuka Klien** | Web Blade + Tailwind CSS (responsif desktop & mobile) | REST API `/api/v1/` (paritas alur Customer terlebih dahulu) | Widget *Pre-Ticket FAQ Assistant* & panel *Admin Copilot* | Controller tipis; validasi via FormRequest/Action |
| **Monetisasi** | — | Pay-per-Ticket Fast-Track & Tiered Subscription (Midtrans/Xendit) | Pembatasan kuota AI opsional bila diperlukan | Pola *Payment Gateway Adapter* saat Phase 2 dimulai |
| **AI / Knowledge Base** | — | — | KB Markdown publik, Pre-Ticket FAQ Assistant, Admin Copilot | Tidak mencampur tiket privat dengan tabel konten publik |

---

## 3. Requirements

Konvensi penulisan kebutuhan:
- **`[Phase 1 - MVP]`**: Wajib selesai, teruji, dan dirilis pada MVP.
- **`[Phase 2 - Planned]`**: Spesifikasi konseptual untuk tahap REST API & Payment/Subscription.
- **`[Phase 3 - Planned]`**: Spesifikasi konseptual untuk tahap Integrasi AI Hybrid.
- Kata **"harus"** (*shall*) menyatakan kewajiban normatif yang dapat diverifikasi.

### 3.1 External Interfaces

#### 3.1.1 User Interfaces

| ID | Fase | Deskripsi Kebutuhan Antarmuka Pengguna |
| --- | --- | --- |
| `IF-UI-01` | `[Phase 1 - MVP]` | **Halaman Depan & Autentikasi Terpusat:** Sistem harus menyediakan halaman depan (`/`) 1 layar ringkas (menampilkan nama/deskripsi singkat Askan serta tombol Masuk & Daftar, dengan pengalihan otomatis ke Portal Customer atau Admin Dashboard jika sudah login), satu halaman login terpusat, halaman registrasi khusus Customer, halaman permintaan verifikasi ulang email, serta halaman lupa/reset password. |
| `IF-UI-02` | `[Phase 1 - MVP]` | **Portal Customer:** Sistem harus menyediakan tampilan daftar tiket milik Customer (beserta *unread badge*, status, dan tanggal pembaruan terakhir), indikator kuota tiket aktif (format `X / Y`), halaman pembuatan tiket baru (yang terkunci disertai penjelasan jelas saat kuota penuh atau email belum terverifikasi), halaman profil/ganti password, dan halaman detail thread tiket (riwayat pesan kronologis, form balasan + lampiran, serta tombol **"Konfirmasi Selesai (Close)"**). |
| `IF-UI-03` | `[Phase 1 - MVP]` | **Admin Dashboard:** Sistem harus menyediakan kartu ringkasan metrik (`Open`, `In Progress`, `Waiting for Customer`, dan *Needs Response*), tabel antrean tiket (default hanya tiket aktif dengan filter/tab terpisah untuk `Closed` dan `Spam` beserta tombol *Restore*, filter kategori/prioritas internal, pencarian, dan pengurutan), halaman detail tiket Admin (thread, form balasan + lampiran dengan pilihan target status langsung, kontrol status/tutup paksa `Closed`/prioritas internal/kategori, tombol *soft delete* spam, serta panel **Internal Notes** terpisah secara visual), halaman CRUD Kategori, dan halaman manajemen Customer (daftar, riwayat tiket, lencana *Suspended*, tombol suspend/unsuspend). |
| `IF-UI-04` | `[Phase 1 - MVP]` | **Responsivitas Antarmuka:** Seluruh halaman Portal Customer dan Admin Dashboard harus responsif dan dapat digunakan dengan baik pada browser modern di layar desktop (≥ 1024px) maupun mobile (≥ 360px). |
| `IF-UI-05` | `[Phase 2 / 3 - Planned]` | **Antarmuka Layanan Lanjutan:** Pada Phase 2 sistem menyediakan antarmuka pemilihan *Fast-Track*/paket langganan, status pembayaran, dan tampilan *service tier* (tanpa menampilkan `internal_priority`). Pada Phase 3 sistem menyediakan antarmuka *Pre-Ticket FAQ Assistant* di alur pra-tiket Customer serta panel *Admin Copilot* di halaman detail tiket Admin. |

#### 3.1.2 Hardware Interfaces

Sistem Askan merupakan aplikasi web murni dan **tidak memiliki antarmuka perangkat keras khusus**. Sistem hanya mengandalkan:
- Perangkat pengguna standar (komputer/ponsel) yang menjalankan web browser modern (Chrome, Firefox, Safari, Edge versi terbaru).
- Server host Linux (single VPS atau cloud PaaS standar) dengan kapasitas CPU, RAM, dan penyimpanan yang memadai untuk runtime PHP, database relasional, penyimpanan lampiran privat, dan proses queue worker.

#### 3.1.3 Software Interfaces

| ID | Fase | Antarmuka Perangkat Lunak | Spesifikasi Integrasi |
| --- | --- | --- | --- |
| `IF-SW-01` | `[Phase 1 - MVP]` | **Relational Database** | Sistem harus terintegrasi dengan MySQL 8.0+ atau PostgreSQL 15+ melalui Eloquent ORM dan *database migrations*. |
| `IF-SW-02` | `[Phase 1 - MVP]` | **Private File Storage** | Sistem harus menyimpan lampiran tiket pada disk penyimpanan privat (lokal di luar direktori publik atau S3-compatible privat) dan menyajikannya hanya melalui rute terotorisasi. |
| `IF-SW-03` | `[Phase 1 - MVP]` | **Email / SMTP Service** | Sistem harus mengirim email transaksional (verifikasi akun, reset password, dan notifikasi tiket) melalui *mailer driver* Laravel yang dapat dikonfigurasi lewat `.env` dan diproses via Queue. |
| `IF-SW-04` | `[Phase 1 - MVP]` | **Task Scheduler** | Sistem harus menyediakan perintah terjadwal Laravel (`artisan schedule:run`) untuk menjalankan proses *auto-close* tiket `Resolved` yang tidak dibalas selama 7 hari (168 jam). |
| `IF-SW-05` | `[Phase 2 - Planned]` | **Payment Gateway Adapter** | Sistem harus berkomunikasi dengan payment gateway eksternal (kandidat awal: Midtrans atau Xendit untuk pasar Indonesia) melalui antarmuka abstraksi (*adapter/interface*) agar provider tambahan (mis. Stripe) dapat ditambahkan tanpa mengubah logika bisnis tiket. |
| `IF-SW-06` | `[Phase 3 - Planned]` | **External LLM Provider Adapter** | Sistem harus mengakses API model bahasa besar (LLM) melalui antarmuka adaptor terisolasi dengan pengaturan *timeout*, *retry* terbatas, dan *logging* penggunaan tanpa mengirimkan data tiket lintas-Customer. |

#### 3.1.4 Communications Interfaces

| ID | Fase | Protokol / Mekanisme | Spesifikasi |
| --- | --- | --- | --- |
| `IF-COM-01` | `[Phase 1 - MVP]` | **HTTPS (TLS 1.2+)** | Seluruh lalu lintas HTTP pada lingkungan produksi harus dienkripsi melalui HTTPS; permintaan HTTP biasa harus diarahkan (*redirect*) ke HTTPS. |
| `IF-COM-02` | `[Phase 1 - MVP]` | **Web HTML & Session + CSRF** | Antarmuka web Phase 1 menggunakan form HTML/AJAX dengan cookie sesi `HttpOnly`/`Secure`/`SameSite` dan perlindungan token CSRF bawaan Laravel. |
| `IF-COM-03` | `[Phase 2 - Planned]` | **JSON REST API (`/api/v1/`)** | Komunikasi klien eksternal menggunakan format JSON over HTTPS dengan autentikasi *Bearer Token* (Laravel Sanctum), kode status HTTP standar, dan *pagination* konsisten. |
| `IF-COM-04` | `[Phase 2 - Planned]` | **Payment Webhook (HTTPS)** | Notifikasi status transaksi dari Payment Gateway diterima melalui *endpoint* HTTPS khusus yang memverifikasi *signature/checksum* kriptografis sebelum mengubah status pembayaran atau kuota. |

### 3.2 Functional Requirements

#### 3.2.1 Autentikasi & Manajemen Akun

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `FR-AUTH-01` | `[Phase 1 - MVP]` | Sistem harus menyediakan fitur registrasi mandiri (*self-registration*) publik khusus bagi peran **Customer** menggunakan nama, alamat email unik, dan password. |
| `FR-AUTH-02` | `[Phase 1 - MVP]` | Sistem harus mengirim tautan verifikasi email kepada Customer baru dan **melarang** Customer membuat tiket baru sebelum alamat email terverifikasi. |
| `FR-AUTH-03` | `[Phase 1 - MVP]` | Sistem harus menyediakan fitur lupa password (*forgot password*) dan reset password berbasis token sekali pakai yang memiliki masa kedaluwarsa melalui email. |
| `FR-AUTH-04` | `[Phase 1 - MVP]` | Sistem harus menyediakan halaman edit profil bagi Customer maupun Admin untuk memperbarui nama tampilan dan mengganti password (dengan verifikasi password saat ini). Pengubahan alamat email dari antarmuka web dan penghapusan akun mandiri tidak disediakan pada Phase 1 (MVP). |
| `FR-AUTH-05` | `[Phase 1 - MVP]` | Sistem **tidak boleh** menyediakan halaman atau rute registrasi (*signup*) publik untuk peran **Admin**. Setiap permintaan registrasi publik harus selalu menetapkan peran `customer` di sisi server tanpa mempercayai input klien. |
| `FR-AUTH-06` | `[Phase 1 - MVP]` | Sistem harus menyediakan mekanisme *database seeder* dan/atau perintah Artisan CLI untuk membuat akun **Admin** tunggal menggunakan kredensial yang dikonfigurasi melalui *environment variable* atau input CLI interaktif (tanpa password hardcoded). |
| `FR-AUTH-07` | `[Phase 1 - MVP]` | Sistem harus menggunakan satu halaman login terpusat (Email + Password) yang otomatis mengarahkan Admin ke Admin Dashboard (`/admin`) dan Customer ke Portal Customer, serta melindungi seluruh rute `/admin/*` dengan *middleware* otorisasi peran Admin (mengembalikan HTTP `403` untuk Customer). |
| `FR-AUTH-08` | `[Phase 1 - MVP]` | Sistem harus menolak login, mengakhiri/menginvalidasi sesi aktif, dan memblokir pembuatan tiket maupun pengiriman balasan bagi akun Customer yang berstatus *suspended*. |

#### 3.2.2 Manajemen Tiket, Kuota & Siklus Hidup

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `FR-TKT-01` | `[Phase 1 - MVP]` | Sistem harus memungkinkan Customer terverifikasi untuk membuat tiket baru dengan atribut: **Kategori** (dari daftar kategori aktif Admin), **Subjek**, **Deskripsi awal** (disimpan sebagai **Message** pertama di thread tiket), dan **Lampiran** opsional. Apabila tidak ada kategori aktif, formulir menampilkan pesan ramah bahwa pengajuan tiket sementara belum tersedia. |
| `FR-TKT-02` | `[Phase 1 - MVP]` | Sistem harus menghasilkan **ID referensi tiket unik** yang mudah dibaca manusia dari urutan `tickets.id` dengan format `ASK-` + minimal 4 digit *zero-padded* (`ASK-0001`..`ASK-9999`, meluas otomatis ke `ASK-10000` dst.), digunakan sebagai pengenal pada URL (`/tickets/ASK-0001`), dengan status awal `Open` (*gap* nomor akibat *rollback* transaksi atau *soft delete* spam diperbolehkan). |
| `FR-TKT-03` | `[Phase 1 - MVP]` | Sistem harus menegakkan **privasi tiket ketat**: seorang Customer hanya dapat melihat, membalas, dan menutup tiket yang dibuat oleh dirinya sendiri. Akses ke ID tiket milik Customer lain harus ditolak dengan HTTP `403` atau `404` (anti-IDOR). |
| `FR-TKT-04` | `[Phase 1 - MVP]` | Sistem harus menerapkan **kuota tiket aktif** sejak Phase 1 (MVP) dengan batas default **1 tiket aktif** untuk akun gratis. Nilai batas kuota harus disimpan secara *configurable* (per user/tier) agar siap diperluas pada Phase 2. |
| `FR-TKT-05` | `[Phase 1 - MVP]` | Sistem harus menghitung seluruh tiket yang statusnya **bukan** `Closed`—yakni `Open`, `In Progress`, `Waiting for Customer`, dan **`Resolved`**—sebagai tiket aktif terhadap kuota tiket aktif Customer (tiket yang di-*soft delete* oleh Admin sebagai spam tidak dihitung sebagai aktif). |
| `FR-TKT-06` | `[Phase 1 - MVP]` | Ketika kuota tiket aktif Customer penuh, sistem harus **mengunci** aksi pembuatan tiket baru baik di antarmuka web (UI) maupun melalui validasi sisi server, sambil tetap mengizinkan Customer membalas tiket aktifnya, mengonfirmasi penutupan tiket, dan membaca riwayat tiket lama (`Closed`). |
| `FR-TKT-07` | `[Phase 1 - MVP]` | Sistem harus menetapkan **`internal_priority`** awal seluruh tiket baru sebagai `Normal`. Customer **tidak boleh** memilih atau mengubah `internal_priority`, dan nilai `internal_priority` (`Low`/`Normal`/`High`) **tidak boleh ditampilkan** pada Portal Customer maupun respons API Customer. Hanya Admin (dan otomatisasi Phase 2 untuk Fast-Track/Subscription) yang dapat mengubah nilai ini. |
| `FR-TKT-08` | `[Phase 1 - MVP]` | Sistem harus mengelola 5 status tiket (`Open`, `In Progress`, `Waiting for Customer`, `Resolved`, `Closed`). Selama tiket belum `Closed`, hanya **Admin** yang dapat mengubah status secara manual di antara 4 status aktif (`Open`, `In Progress`, `Waiting for Customer`, `Resolved`), dan **Admin** juga berwenang menutup paksa tiket secara langsung ke `Closed`. |
| `FR-TKT-09` | `[Phase 1 - MVP]` | Sistem harus menyediakan tombol **"Konfirmasi Selesai (Close)"** bagi Customer (khususnya ditonjolkan saat tiket berstatus `Resolved`, namun tersedia pada seluruh status aktif) untuk langsung mengubah status tiket menjadi `Closed` dan membebaskan kuota tiket aktifnya. |
| `FR-TKT-10` | `[Phase 1 - MVP]` | Sistem harus melakukan transisi status otomatis ketika Customer mengirim balasan baru pada tiket: (a) dari `Waiting for Customer` → otomatis menjadi `In Progress`; (b) dari `Resolved` → otomatis kembali menjadi `Open`. |
| `FR-TKT-11` | `[Phase 1 - MVP]` | Sistem harus menjalankan tugas terjadwal (*auto-close scheduler*) yang otomatis mengubah status tiket dari `Resolved` menjadi `Closed` apabila tidak ada balasan baru dari Customer selama **7 hari (168 jam)** sejak tiket ditandai `Resolved` (beserta pencatatan waktu penutupan otomatis). |
| `FR-TKT-12` | `[Phase 1 - MVP]` | Sistem harus memberlakukan status `Closed` sebagai kondisi terminal (*read-only*): tidak boleh ada balasan baru maupun aksi *reopen* pada tiket `Closed` oleh Customer maupun Admin; pertanyaan lanjutan mengharuskan pembukaan tiket baru (pengguna dapat mencantumkan ID tiket lama di subjek/deskripsi). Customer tidak boleh menghapus tiket; hanya Admin yang dapat melakukan *soft delete* pada tiket spam. |

#### 3.2.3 Percakapan Thread & Lampiran File

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `FR-MSG-01` | `[Phase 1 - MVP]` | Sistem harus menyediakan thread percakapan asinkron (tanpa WebSocket *real-time*) pada setiap tiket yang menampilkan deskripsi awal (sebagai **Message** pertama) dan seluruh balasan secara kronologis beserta identitas pengirim (`Customer` atau `Admin`) dan stempel waktu (*timestamp*). Teks pesan wajib diisi pada setiap **Message** (tidak mengizinkan pesan lampiran kosong tanpa teks). |
| `FR-MSG-02` | `[Phase 1 - MVP]` | Sistem harus mendukung format teks **Markdown dasar** (tebal, miring, daftar, tautan, blok kode) pada deskripsi tiket dan pesan balasan, dengan sanitasi HTML ketat di sisi server sebelum ditampilkan untuk mencegah serangan XSS. |
| `FR-MSG-03` | `[Phase 1 - MVP]` | Sistem harus mendukung unggahan lampiran file pada pembuatan tiket baru maupun balasan pesan dengan batasan: format diizinkan **`JPG`, `PNG`, `WebP`, `PDF`, `TXT`, `ZIP`**; ukuran maksimal **5 MB per file**; dan maksimal **3 file per pesan**. Validasi ekstensi dan tipe MIME asli wajib dilakukan di sisi server. |
| `FR-MSG-04` | `[Phase 1 - MVP]` | Sistem harus menyimpan seluruh file lampiran di penyimpanan privat (bukan URL publik langsung yang dapat ditebak) dengan nama file acak/UUID, dan menyajikannya hanya melalui endpoint terotorisasi yang memverifikasi hak akses pemilik tiket atau Admin (dengan header `Content-Disposition` aman). Lampiran gambar (`JPG`/`PNG`/`WebP`) ditampilkan sebagai preview di dalam thread lewat rute privat tersebut, sedangkan `PDF`/`TXT`/`ZIP` disajikan sebagai tautan unduhan. |
| `FR-MSG-05` | `[Phase 1 - MVP]` | Sistem harus memberlakukan sifat pesan **append-only** untuk **semua pihak**: setiap **Message** yang telah berhasil dikirim ke dalam thread tiket tidak dapat diedit maupun dihapus baik oleh Customer maupun Admin demi menjaga keutuhan riwayat percakapan, konsistensi notifikasi, dan jejak audit. |
| `FR-MSG-06` | `[Phase 1 - MVP]` | Sistem harus melacak status baca (*unread/read state*) secara terpisah untuk **Admin** dan **Customer** pada setiap tiket: tiket ditandai *unread* saat tiket baru dibuat (untuk Admin) atau saat pihak lawan mengirim pesan baru, dan otomatis kembali *read* begitu halaman detail tiket dibuka (tanpa tombol *mark as unread* pada MVP). |

#### 3.2.4 Notifikasi

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `FR-NTF-01` | `[Phase 1 - MVP]` | Sistem harus menampilkan indikator pesan belum dibaca (*unread badge*) pada daftar tiket di Portal Customer dan Admin Dashboard berdasarkan status baca (`FR-MSG-06`). |
| `FR-NTF-02` | `[Phase 1 - MVP]` | Sistem harus mengirim email notifikasi asinkron (melalui Queue) kepada **Admin** ketika tiket baru berhasil dibuat dalam format info singkat (ID tiket, kategori, subjek, nama Customer, dan tombol tautan langsung ke detail tiket Admin, tanpa menyertakan isi pesan demi privasi). |
| `FR-NTF-03` | `[Phase 1 - MVP]` | Sistem harus mengirim email notifikasi asinkron kepada **Admin** (format info singkat + tombol tautan tanpa isi pesan) ketika Customer mengirim balasan baru pada tiket (termasuk saat balasan memicu transisi otomatis dari `Waiting for Customer` atau `Resolved`), dengan jeda (*cooldown*) **5 menit per tiket** untuk balasan beruntun selama Admin belum membuka tiket (jeda langsung di-reset saat tiket dibuka). |
| `FR-NTF-04` | `[Phase 1 - MVP]` | Sistem harus mengirim email notifikasi asinkron kepada **Customer** (format info singkat + tombol tautan tanpa isi pesan dan tanpa pernah menyertakan *Internal Notes*) ketika Admin mengirim balasan baru pada tiket miliknya, dengan jeda (*cooldown*) **5 menit per tiket** untuk balasan beruntun selama Customer belum membuka tiket (jeda langsung di-reset saat tiket dibuka). |
| `FR-NTF-05` | `[Phase 1 - MVP]` | Sistem harus mengirim email notifikasi asinkron kepada **Customer** ketika status tiket berubah menjadi `Resolved` (memuat ajakan menekan tombol "Konfirmasi Selesai" serta informasi *auto-close* 7 hari) atau `Closed` (baik ditutup manual oleh Customer, ditutup paksa oleh Admin, maupun otomatis oleh sistem). |

#### 3.2.5 Dashboard & Moderasi Admin

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `FR-ADM-01` | `[Phase 1 - MVP]` | Sistem harus menampilkan kartu ringkasan metrik pada Admin Dashboard yang mencakup jumlah tiket berstatus `Open`, `In Progress`, `Waiting for Customer`, serta daftar/jumlah tiket yang menunggu balasan Admin (*Needs Response*, yaitu tiket `Open`/`In Progress` dengan pesan terakhir dari Customer atau belum pernah dibalas Admin). |
| `FR-ADM-02` | `[Phase 1 - MVP]` | Sistem harus menyediakan tabel manajemen antrean tiket yang secara default **hanya menampilkan tiket aktif** (dengan tab/filter terpisah untuk `Closed` dan `Spam`), dilengkapi **filter** (status, kategori, `internal_priority`), **pencarian** (ID tiket, subjek, nama Customer, atau email Customer), dan **pengurutan default** berdasarkan `internal_priority` tertinggi (`High` → `Normal` → `Low`), lalu **waktu tunggu terlama (FIFO berdasarkan `last_message_at` paling lama)**. |
| `FR-ADM-03` | `[Phase 1 - MVP]` | Sistem harus menyediakan kontrol pada halaman detail tiket Admin untuk mengirim balasan (dengan lampiran opsional serta pilihan target status langsung dalam 1 kali kirim — bawaan otomatis `Open` → `In Progress`, status aktif lain tetap kecuali diganti), mengubah status bebas di antara 4 status aktif atau menutup paksa ke `Closed` (sesuai `FR-TKT-08` & `FR-TKT-12`), mengubah `internal_priority` (`Low`/`Normal`/`High`), dan memindahkan Kategori tiket. |
| `FR-ADM-04` | `[Phase 1 - MVP]` | Sistem harus menyediakan fitur **Internal Notes** pada halaman detail tiket yang dapat dibuat, dibaca, **diedit, dan dihapus** secara eksklusif oleh Admin. Sistem wajib memastikan isi *Internal Notes* tidak pernah ditampilkan pada Portal Customer, tidak pernah masuk ke email Customer, dan tidak terekspos pada endpoint Customer (termasuk REST API Phase 2). |
| `FR-ADM-05` | `[Phase 1 - MVP]` | Sistem harus menyediakan fitur *soft delete* pada tiket bagi Admin untuk menangani tiket spam/tidak relevan beserta tombol **Restore** pada tab/filter Spam; tiket yang di-*soft delete* disembunyikan dari Portal Customer dan antrean aktif Admin serta membebaskan kuota aktif Customer, namun tetap tersimpan sebagai arsip di basis data. |
| `FR-ADM-06` | `[Phase 1 - MVP]` | Sistem harus menyediakan halaman manajemen master (CRUD) **Kategori** tiket (nama, slug, deskripsi singkat, status aktif/nonaktif) beserta 3 kategori bawaan saat instalasi awal (*Pertanyaan Umum*, *Laporan Bug*, *Permintaan Fitur*). Kategori yang masih dirujuk oleh tiket lama tidak boleh dihapus secara permanen (*hard delete*), melainkan dinonaktifkan agar tidak muncul di formulir tiket baru. |
| `FR-ADM-07` | `[Phase 1 - MVP]` | Sistem harus menyediakan halaman daftar **Customer** bagi Admin yang menampilkan profil ringkas, jumlah tiket aktif/kuota, tautan ke seluruh riwayat tiket Customer tersebut, serta aksi **suspend / unsuspend** akun tanpa menghapus riwayat tiket lamanya. Saat Customer di-*suspend*, tiket aktifnya dibiarkan pada status terakhir (ditandai lencana *Suspended* di tampilan Admin) dan tanpa pengiriman email pemberitahuan suspend pada MVP. |

#### 3.2.6 REST API

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `FR-API-01` | `[Phase 2 - Planned]` | Sistem harus mengekspos antarmuka REST API berversi di bawah prefix `/api/v1/` menggunakan format JSON untuk mendukung klien eksternal seperti SPA terpisah, aplikasi mobile, atau *embed widget* di situs proyek milik Admin. |
| `FR-API-02` | `[Phase 2 - Planned]` | Sistem harus mengamankan *endpoint* terproteksi REST API menggunakan autentikasi *Bearer Token* berbasis **Laravel Sanctum** (termasuk endpoint registrasi/login/logout/revoke token). |
| `FR-API-03` | `[Phase 2 - Planned]` | Sistem harus memprioritaskan paritas penuh **alur Customer** pada rilis awal REST API: autentikasi, profil & kuota aktif, daftar kategori aktif, daftar & detail tiket milik sendiri, buat tiket baru, kirim balasan + lampiran, unduh lampiran terotorisasi, dan konfirmasi penutupan (`Closed`) tiket. *Endpoint* khusus Admin bersifat opsional pada iterasi berikutnya. |
| `FR-API-04` | `[Phase 2 - Planned]` | Sistem harus memanfaatkan kembali *domain/service layer*, validasi kuota, aturan privasi, dan transisi status yang sama persis dengan antarmuka Web MVP agar tidak terjadi duplikasi atau divergensi aturan bisnis. |
| `FR-API-05` | `[Phase 2 - Planned]` | Sistem harus menerapkan pembatasan laju (*rate limiting*) per token/IP, *pagination* terstandar, dan format respons galat JSON yang konsisten (tanpa membocorkan *stack trace* atau data internal seperti `internal_priority` dan *Internal Notes*). |

#### 3.2.7 Payment, Fast-Track & Subscription

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `FR-PAY-01` | `[Phase 2 - Planned]` | Sistem harus mendukung model monetisasi **Pay-per-Ticket Fast-Track**, di mana Customer dengan tiket standar gratis dapat membayar per tiket untuk menaikkan *service tier* tiket tersebut menjadi `Priority / Fast-Track` (otomatis menetapkan `internal_priority = High` dan menampilkan indikator prioritas pada antrean Admin). |
| `FR-PAY-02` | `[Phase 2 - Planned]` | Sistem harus mendukung model monetisasi **Tiered Subscription** (langganan berkala) yang meningkatkan batas **kuota tiket aktif** Customer (mis. tier gratis = 1, Tier X = 3, Tier Y = 5, dan seterusnya sesuai konfigurasi Admin) sekaligus memberikan benefit prioritas jalur respon. |
| `FR-PAY-03` | `[Phase 2 - Planned]` | Sistem harus mengabstraksikan integrasi pembayaran melalui antarmuka **Payment Gateway Adapter** dengan target integrasi awal penyedia pembayaran Indonesia (kandidat: Midtrans atau Xendit) dan kesiapan desain untuk menambah provider internasional (mis. Stripe) di masa mendatang. |
| `FR-PAY-04` | `[Phase 2 - Planned]` | Sistem harus memproses pembaruan status pembayaran melalui webhook HTTPS yang memverifikasi *signature* kriptografis serta bersifat **idempoten** (pengiriman ulang webhook yang sama tidak boleh menggandakan perpanjangan langganan atau aktivasi Fast-Track). |
| `FR-PAY-05` | `[Phase 2 - Planned]` | Sistem harus menampilkan secara transparan ketentuan **target SLA berbasis jam operasional Admin** pada halaman *pricing*/checkout beserta pernyataan bahwa tidak ada mekanisme *auto-refund* otomatis apabila target respon terlewat. |
| `FR-PAY-06` | `[Phase 2 - Planned]` | Sistem harus menangani **downgrade / kedaluwarsa langganan secara aman (*graceful downgrade*)**: apabila kuota Customer turun kembali ke default gratis (1) sementara Customer masih memiliki lebih dari 1 tiket aktif, seluruh tiket aktif yang sedang berjalan tetap dapat dilanjutkan dan diselesaikan, namun pembuatan tiket baru dikunci hingga jumlah tiket aktif berada di bawah batas kuota baru. |

#### 3.2.8 Integrasi AI Hybrid

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `FR-AI-01` | `[Phase 3 - Planned]` | Sistem harus menyediakan manajemen **Knowledge Base (KB)** publik sederhana (berbasis artikel Markdown) bagi Admin sebagai basis pengetahuan resmi yang dapat diaktifkan/nonaktifkan. |
| `FR-AI-02` | `[Phase 3 - Planned]` | Sistem harus menyediakan **Pre-Ticket FAQ Assistant** pada alur pra-pembuatan tiket Customer untuk menjawab pertanyaan berulang sebelum tiket dibuka, dengan menyertakan tautan referensi ke artikel KB relevan serta tombol eskalasi langsung ("Tetap Buat Tiket") apabila jawaban belum memadai. |
| `FR-AI-03` | `[Phase 3 - Planned]` | Sistem harus memastikan *Pre-Ticket FAQ Assistant* **hanya** menggunakan konteks dari artikel KB publik yang dikurasi Admin dan **tidak pernah** mengakses, mengindeks, atau membocorkan isi tiket privat maupun *Internal Notes* milik Customer mana pun. |
| `FR-AI-04` | `[Phase 3 - Planned]` | Sistem harus menyediakan **Admin Copilot** pada halaman detail tiket Admin yang mampu menghasilkan: (a) ringkasan percakapan tiket yang sedang dibuka, (b) saran kategori tiket, dan (c) draf balasan pada editor teks Admin. *Admin Copilot* **tidak boleh** mengirim balasan otomatis ke Customer tanpa peninjauan dan aksi kirim eksplisit oleh Admin. |
| `FR-AI-05` | `[Phase 3 - Planned]` | Sistem harus menerapkan *graceful degradation*: apabila layanan LLM eksternal mengalami *timeout*, galat, atau melebihi batas anggaran (*rate/cost limit*), Customer tetap dapat melewati *Pre-Ticket FAQ Assistant* untuk membuat tiket secara normal, dan Admin tetap dapat membalas tiket secara manual tanpa gangguan. |

### 3.3 Quality of Service

#### 3.3.1 Performance

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `NFR-PERF-01` | `[Phase 1 - MVP]` | Waktu muat halaman web utama (daftar tiket, detail tiket, Admin Dashboard) pada beban normal skala awal (puluhan–ratusan Customer aktif) harus mencapai **p95 < 2 detik** (tidak termasuk waktu unggah/unduh file lampiran). |
| `NFR-PERF-02` | `[Phase 1 - MVP]` | Pengiriman seluruh email notifikasi harus dieksekusi secara asinkron melalui **Queue** sehingga aksi pembuatan tiket, balasan pesan, dan perubahan status tidak tertunda oleh latensi server SMTP. |
| `NFR-PERF-03` | `[Phase 1 - MVP]` | Daftar tiket, daftar Customer, dan hasil pencarian harus menggunakan **pagination** (mis. 15–25 baris per halaman) serta pengindeksan basis data pada kolom filter/pencarian utama (`ticket_code`, `status`, `internal_priority`, `user_id`, `category_id`, `updated_at`) dan menghindari query N+1. |

#### 3.3.2 Security

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `NFR-SEC-01` | `[Phase 1 - MVP]` | Seluruh komunikasi produksi harus menggunakan **HTTPS (TLS 1.2+)**; cookie sesi harus dikonfigurasi dengan atribut `HttpOnly`, `Secure`, dan `SameSite=Lax` (atau lebih ketat). |
| `NFR-SEC-02` | `[Phase 1 - MVP]` | Password pengguna harus disimpan dalam bentuk hash satu arah menggunakan **Argon2id** atau **Bcrypt** dengan faktor biaya sesuai standar terbaru Laravel (tidak pernah disimpan sebagai teks polos atau log). |
| `NFR-SEC-03` | `[Phase 1 - MVP]` | Sistem harus menerapkan perlindungan standar OWASP: proteksi **CSRF** pada semua form web yang mengubah state, sanitasi output/Markdown untuk mencegah **XSS**, *parameterized query* via Eloquent untuk mencegah **SQL Injection**, serta validasi *authorization policy* pada setiap aksi objek untuk mencegah **IDOR** (termasuk pada rute unduhan lampiran). |
| `NFR-SEC-04` | `[Phase 1 - MVP]` | Sistem harus menerapkan **rate limiting** pada rute sensitif: percobaan login, registrasi, lupa/reset password, pengiriman ulang verifikasi email, pembuatan tiket, dan pengiriman pesan balasan (serta endpoint REST API pada Phase 2). |
| `NFR-SEC-05` | `[Phase 1 - MVP]` | File lampiran wajib disimpan di luar direktori publik (`storage/app/private` atau *bucket* privat), tidak boleh dieksekusi oleh web server, dan nama file asli pengguna tidak boleh dipakai langsung sebagai path penyimpanan di disk. |
| `NFR-SEC-06` | `[Phase 1 - MVP]` | Kredensial sensitif (`APP_KEY`, database, SMTP, serta kunci API Phase 2 & 3) wajib dikelola melalui *environment variables* (`.env`) dan tidak boleh di-commit ke repositori kode. Mode `APP_DEBUG` wajib bernilai `false` di produksi. |

#### 3.3.3 Reliability & Availability

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `NFR-REL-01` | `[Phase 1 - MVP]` | Target ketersediaan (*availability*) lingkungan produksi pada single VPS / PaaS standar adalah **99% (*best-effort*)**, tidak termasuk jadwal pemeliharaan terencana. |
| `NFR-REL-02` | `[Phase 1 - MVP]` | Basis data produksi harus dicadangkan (*backup*) secara otomatis **minimal 1 kali sehari** dengan masa retensi 7–14 hari pada lokasi terpisah dari direktori runtime aplikasi, beserta prosedur pemulihan dasar yang terdokumentasi. |
| `NFR-REL-03` | `[Phase 1 - MVP]` | Job Queue yang gagal (mis. SMTP gangguan sementara) harus memiliki mekanisme *retry* dengan *backoff* dan dicatat pada tabel `failed_jobs` agar Admin dapat meninjau dan menjalankan ulang tanpa kehilangan notifikasi. |

#### 3.3.4 Usability & Accessibility

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `NFR-USE-01` | `[Phase 1 - MVP]` | Antarmuka pengguna utama, label formulir, status kuota, dan pesan galat validasi harus disajikan dalam **Bahasa Indonesia** yang jelas dan ringkas (dengan istilah teknis standar seperti *Open*, *In Progress*, *Waiting for Customer*, *Resolved*, *Closed* tetap konsisten) serta menggunakan zona waktu standar **WIB (`Asia/Jakarta`)** pada tampilan web maupun email. |
| `NFR-USE-02` | `[Phase 1 - MVP]` | Ketika aksi pengguna diblokir (mis. email belum terverifikasi, kuota tiket aktif penuh, format/ukuran lampiran ditolak, atau tiket sudah `Closed`), sistem harus menampilkan alasan yang eksplisit beserta langkah yang bisa dilakukan pengguna selanjutnya. |
| `NFR-USE-03` | `[Phase 1 - MVP]` | Elemen antarmuka harus mengikuti praktik aksesibilitas web dasar: struktur HTML semantik, label formulir eksplisit (`<label>`), kontras teks yang memadai, serta navigasi keyboard standar pada form utama. |

#### 3.3.5 Observability

| ID | Fase | Deskripsi Kebutuhan |
| --- | --- | --- |
| `NFR-OBS-01` | `[Phase 1 - MVP]` | Sistem harus menghasilkan *structured logging* untuk kejadian penting: autentikasi gagal/berhasil Admin, perubahan status tiket (manual maupun *auto-close* 7 hari), aksi *suspend/unsuspend* Customer, *soft delete* tiket spam, kegagalan *queue job*, galat aplikasi (HTTP 5xx), serta hasil pemrosesan webhook pembayaran pada Phase 2—tanpa mencatat password, token, atau isi pesan sensitif secara berlebihan. |
| `NFR-OBS-02` | `[Phase 1 - MVP]` | Sistem harus menyediakan *health check endpoint* ringan (mis. `/up` bawaan Laravel) untuk memudahkan pemantauan ketersediaan server oleh alat *uptime monitor* eksternal. |

### 3.4 Compliance

Askan beroperasi terutama untuk pengguna di Indonesia dan mengikuti prinsip dasar pelindungan data pribadi (**UU No. 27 Tahun 2022 / UU PDP**):
- **Minimisasi Data:** Pada Phase 1 (MVP), sistem hanya mengumpulkan data akun minimal yang diperlukan (nama, alamat email, hash password, dan data tiket yang dikirim secara sukarela oleh Customer).
- **Isolasi & Kerahasiaan Data:** Tiket dan lampiran Customer diisolasi secara ketat agar tidak dapat diakses pihak ketiga atau Customer lain.
- **Transparansi Layanan & Pembayaran (Phase 2):** Kebijakan target SLA berbasis jam operasional Admin dan ketiadaan *auto-refund* ditampilkan secara eksplisit sebelum pembayaran.
- **Kerahasiaan Data pada AI (Phase 3):** Konten tiket privat Customer tidak boleh digunakan untuk melatih model AI pihak ketiga maupun dijadikan sumber jawaban bagi Customer lain.

### 3.5 Design and Implementation Constraints

1. **Technology Stack (MVP):**
   - **Backend:** Laravel PHP (PHP 8.3+, Laravel 13; autentikasi tipis bawaan Laravel tanpa starter kit berat).
   - **Frontend:** Blade templates + Tailwind CSS v4 + Alpine.js ringan (tanpa Livewire).
   - **Database:** Target produksi **PostgreSQL 15+** dengan migrasi Eloquent standar yang tetap portabel ke MySQL 8.0+ dan dapat dijalankan pada SQLite untuk *automated test* lokal.
   - **Asynchronous Processing:** Laravel Queue (database driver cukup untuk skala awal MVP, dapat ditingkatkan ke Redis bila beban tumbuh) dan Laravel Scheduler via cron.
2. **Pemisahan Lapisan Logika (Maintainability & Reusability):** Operasi bisnis inti (membuat tiket dengan cek kuota, mengirim balasan + auto-transisi status, menutup tiket, menghitung kuota) harus ditempatkan pada *Service/Action class* yang terpisah dari *Controller*, sehingga dapat digunakan ulang langsung oleh REST API pada Phase 2.
3. **Pola Adapter untuk Ekstensi Eksternal:** Integrasi Payment Gateway (Phase 2) dan LLM Provider (Phase 3) wajib menggunakan kontrak (*interface/adapter*) yang diikat melalui Laravel Service Container.
4. **Build, Delivery & Portability:** Seluruh skema basis data harus dikelola melalui Laravel *migrations* yang deterministik, dilengkapi *seeder* akun Admin & kategori contoh, serta konfigurasi berbasis `.env` agar mudah dipasang ulang di lingkungan lokal, *staging*, maupun VPS/PaaS produksi.

### 3.6 AI/ML

Bagian ini berlaku untuk **Phase 3 (Planned — Integrasi AI Hybrid)** sebagai batasan normatif sebelum implementasi fitur AI dimulai.

#### 3.6.1 Model & Architecture Specification

- Sistem memanfaatkan model bahasa besar (*Large Language Model* / LLM) eksternal melalui *API adapter* untuk dua kapabilitas berbeda:
  1. **Pre-Ticket FAQ Assistant** (sisi Customer): pendekatan *Retrieval-Augmented Generation* (RAG) atau pencarian semantik/kata kunci terbatas **hanya** pada tabel artikel KB publik terkurasi.
  2. **Admin Copilot** (sisi Admin): pemrosesan satu konteks tiket yang sedang dibuka Admin untuk menghasilkan ringkasan, klasifikasi kategori yang disarankan, dan draf jawaban.
- Tidak ada pelatihan ulang (*fine-tuning*) model dari data tiket Customer dalam cakupan Askan.

#### 3.6.2 Data Management & Tenant Isolation

- Sumber data *Pre-Ticket FAQ Assistant* terpisah secara fisik/logis dari tabel `tickets`, `ticket_messages`, dan `ticket_internal_notes`.
- Pada *Admin Copilot*, hanya pesan dari **satu tiket aktif yang sedang dibuka** (dan opsional artikel KB publik) yang dikirim ke penyedia LLM; *Internal Notes* hanya diikutsertakan apabila Admin mengaktifkan opsi secara eksplisit atau dikecualikan secara default demi minimisasi data.
- Penyedia LLM yang dipilih wajib memiliki kebijakan *no-training-on-API-data* (*opt-out* penggunaan data API untuk pelatihan model).

#### 3.6.3 Guardrails & Fallback

- Sistem menerapkan pembatasan instruksi (*system prompt guardrails*) agar *Pre-Ticket FAQ Assistant* menolak menjawab pertanyaan di luar cakupan artikel KB publik dan segera mengarahkan pengguna untuk membuat tiket.
- Diberlakukan batas *rate limit*, batas panjang input/token, serta batas waktu (*timeout*) permintaan ke API LLM.
- Jika API LLM gagal atau tidak tersedia, fitur AI nonaktif secara senyap/ramah dan alur pembuatan maupun pembalasan tiket reguler tetap berjalan 100%.

#### 3.6.4 Ethics & Human-in-the-Loop

- Seluruh keluaran *Pre-Ticket FAQ Assistant* harus diberi penanda jelas sebagai **"Jawaban Otomatis (AI)"** agar tidak disalahartikan sebagai jawaban resmi dari Admin.
- *Admin Copilot* wajib mematuhi prinsip **Human-in-the-Loop (HITL)**: draf balasan hanya dimasukkan ke kotak teks editor Admin dan **tidak pernah dikirim otomatis** ke Customer tanpa peninjauan serta klik kirim dari Admin.

---

## 4. Verification

### 4.1 Verification Methods

| Kode Metode | Nama Metode | Deskripsi |
| --- | --- | --- |
| **T-AUTO** | Automated Feature / Unit Test | Pengujian otomatis menggunakan PHPUnit atau Pest (validasi kuota, transisi status, auto-close scheduler, Markdown sanitization, validasi lampiran, webhook idempotency Phase 2). |
| **T-SEC** | Security & Authorization Test | Pengujian hak akses lintas pengguna (anti-IDOR), akses rute `/admin/*` oleh Customer, larangan signup Admin publik, blokir akun *suspended*, verifikasi sanitasi XSS, dan proteksi unduhan lampiran privat. |
| **T-UAT** | Manual User Acceptance Test | Skenario uji penerimaan manual end-to-end oleh pemilik produk pada browser desktop dan mobile (termasuk pengecekan UI, email sandbox, *unread badge*, dan kenyamanan alur solo-admin). |
| **T-PERF** | Smoke Performance & Inspection | Pengukuran waktu muat halaman utama pada dataset representatif, inspeksi query N+1, serta verifikasi konfigurasi indeks basis data dan antrean Queue. |

### 4.2 Verification Environment

- **Lokal / CI:** PHP 8.2+, Composer, Node.js/Vite, SQLite in-memory atau MySQL/PostgreSQL container untuk *automated testing*, `Mail::fake()` / `Queue::fake()` / `Storage::fake()` untuk isolasi pengujian.
- **Staging (Pra-Rilis):** Konfigurasi menyerupai produksi (VPS/PaaS dengan HTTPS, MySQL 8+/PostgreSQL 15+, *queue worker* aktif, *cron scheduler* aktif, dan layanan email sandbox seperti Mailpit/Mailtrap) untuk menjalankan `T-UAT` dan `T-PERF`.
- **Phase 2 & 3 Tambahan:** Sandbox resmi Payment Gateway (Midtrans/Xendit) beserta simulasi webhook berulang untuk uji idempotensi; serta *mock/stub* API LLM untuk pengujian *guardrail* dan *graceful degradation*.

### 4.3 Requirements Traceability Matrix

| ID Requirement | Kategori | Fase | Prioritas | Metode Verifikasi | Ringkasan Kriteria Uji |
| --- | --- | --- | --- | --- | --- |
| `IF-UI-01` | Interface (UI) | Phase 1 | Must | `T-UAT`, `T-AUTO` | Halaman depan (`/`) ringkas, login terpusat, signup Customer, verifikasi, & reset password tampil dan berfungsi benar. |
| `IF-UI-02` | Interface (UI) | Phase 1 | Must | `T-UAT` | Portal Customer menampilkan indikator kuota `X / Y`, penguncian form saat penuh, thread, dan tombol Konfirmasi Selesai. |
| `IF-UI-03` | Interface (UI) | Phase 1 | Must | `T-UAT` | Admin Dashboard menampilkan kartu metrik, antrean aktif + tab Closed/Spam (Restore), form balas + status, Internal Notes, CRUD kategori, & daftar Customer. |
| `IF-UI-04` | Interface (UI) | Phase 1 | Must | `T-UAT` | Seluruh halaman utama usable pada viewport desktop (≥ 1024px) dan mobile (≥ 360px) tanpa overflow mengganggu. |
| `IF-UI-05` | Interface (UI) | Phase 2–3 | Planned | `T-UAT` | UI paket/Fast-Track (Phase 2) dan FAQ Assistant/Copilot (Phase 3) tersedia tanpa mengekspos `internal_priority`. |
| `IF-SW-01` | Interface (SW) | Phase 1 | Must | `T-AUTO` | Migrasi berjalan bersih di MySQL 8+/PostgreSQL 15+ dari database kosong. |
| `IF-SW-02` | Interface (SW) | Phase 1 | Must | `T-SEC`, `T-AUTO` | File tersimpan di disk privat dan hanya terunduh lewat rute terotorisasi. |
| `IF-SW-03` | Interface (SW) | Phase 1 | Must | `T-AUTO`, `T-UAT` | Email terkirim via *mailer* Laravel yang dikonfigurasi di `.env` melalui Queue. |
| `IF-SW-04` | Interface (SW) | Phase 1 | Must | `T-AUTO` | Perintah scheduler memproses tiket `Resolved` > 168 jam tanpa balasan menjadi `Closed`. |
| `IF-SW-05` | Interface (SW) | Phase 2 | Planned | `T-AUTO` | Adapter pembayaran dapat ditukar/dimock tanpa mengubah service tiket. |
| `IF-SW-06` | Interface (SW) | Phase 3 | Planned | `T-AUTO` | Adapter LLM dapat dimock untuk uji timeout/error dan isolasi data. |
| `IF-COM-01` | Interface (COM) | Phase 1 | Must | `T-SEC` | Produksi memaksa HTTPS (TLS 1.2+) dan redirect HTTP → HTTPS. |
| `IF-COM-02` | Interface (COM) | Phase 1 | Must | `T-SEC` | Cookie sesi aman (`HttpOnly`, `Secure`, `SameSite`) & CSRF aktif pada POST/PUT/DELETE. |
| `IF-COM-03` | Interface (COM) | Phase 2 | Planned | `T-AUTO`, `T-SEC` | Endpoint `/api/v1/` menerima & mengembalikan JSON tervalidasi dengan Sanctum Bearer Token. |
| `IF-COM-04` | Interface (COM) | Phase 2 | Planned | `T-SEC`, `T-AUTO` | Webhook pembayaran dengan signature tidak valid ditolak (HTTP 401/403). |
| `FR-AUTH-01` | Auth | Phase 1 | Must | `T-AUTO`, `T-UAT` | Customer baru bisa daftar dengan email unik; duplikat email ditolak. |
| `FR-AUTH-02` | Auth | Phase 1 | Must | `T-AUTO` | Customer belum verifikasi email tidak bisa mengakses form/aksi buat tiket baru. |
| `FR-AUTH-03` | Auth | Phase 1 | Must | `T-AUTO`, `T-UAT` | Token reset password bekerja sekali pakai dan kedaluwarsa setelah batas waktu. |
| `FR-AUTH-04` | Auth | Phase 1 | Must | `T-AUTO` | Customer dapat mengubah nama & password dengan validasi password lama. |
| `FR-AUTH-05` | Auth | Phase 1 | Must | `T-SEC` | Tidak ada rute signup Admin; injeksi field `role=admin` saat register tetap menghasilkan `customer`. |
| `FR-AUTH-06` | Auth | Phase 1 | Must | `T-AUTO`, `T-UAT` | Seeder/CLI berhasil membuat akun Admin tunggal tanpa password hardcoded di kode. |
| `FR-AUTH-07` | Auth | Phase 1 | Must | `T-SEC`, `T-AUTO` | Login terpusat mengarahkan sesuai role; Customer akses `/admin/*` mendapat HTTP `403`. |
| `FR-AUTH-08` | Auth | Phase 1 | Must | `T-SEC`, `T-AUTO` | Akun *suspended* gagal login, sesi aktif diinvalidasi, dan tidak bisa kirim tiket/balasan. |
| `FR-TKT-01` | Ticket | Phase 1 | Must | `T-AUTO` | Tiket baru tersimpan lengkap dengan kategori aktif, subjek, deskripsi, dan lampiran opsional. |
| `FR-TKT-02` | Ticket | Phase 1 | Must | `T-AUTO` | ID referensi unik (mis. `ASK-0001`) dibuat otomatis tanpa duplikasi; status awal `Open`. |
| `FR-TKT-03` | Ticket | Phase 1 | Must | `T-SEC` | Customer A tidak bisa membaca, membalas, atau menutup tiket milik Customer B (`403`/`404`). |
| `FR-TKT-04` | Ticket | Phase 1 | Must | `T-AUTO` | Default kuota tiket aktif = 1 dan nilai diambil dari konfigurasi per user/tier. |
| `FR-TKT-05` | Ticket | Phase 1 | Must | `T-AUTO` | Tiket `Open`, `In Progress`, `Waiting for Customer`, & `Resolved` semuanya terhitung aktif; `Closed` dan *soft-deleted* tidak terhitung aktif. |
| `FR-TKT-06` | Ticket | Phase 1 | Must | `T-AUTO`, `T-UAT` | Saat kuota penuh, pembuatan tiket baru ditolak di UI & HTTP POST, namun balas tiket aktif & baca riwayat tetap berhasil. |
| `FR-TKT-07` | Ticket | Phase 1 | Must | `T-SEC`, `T-AUTO` | Prioritas awal selalu `Normal`, input prioritas dari Customer diabaikan, dan label `internal_priority` tidak muncul di tampilan Customer. |
| `FR-TKT-08` | Ticket | Phase 1 | Must | `T-SEC`, `T-AUTO` | Hanya Admin yang dapat berpindah manual antar 4 status aktif atau menutup paksa ke `Closed`. |
| `FR-TKT-09` | Ticket | Phase 1 | Must | `T-AUTO`, `T-UAT` | Customer dapat menekan "Konfirmasi Selesai (Close)" pada tiket aktif dan kuota langsung bebas kembali. |
| `FR-TKT-10` | Ticket | Phase 1 | Must | `T-AUTO` | Balasan Customer pada `Waiting for Customer` → `In Progress`; balasan pada `Resolved` → `Open`. |
| `FR-TKT-11` | Ticket | Phase 1 | Must | `T-AUTO` | Tiket `Resolved` tanpa balasan Customer selama ≥ 168 jam otomatis berubah menjadi `Closed`; tiket < 168 jam atau sudah dibalas tetap tidak tertutup. |
| `FR-TKT-12` | Ticket | Phase 1 | Must | `T-AUTO`, `T-SEC` | Tiket `Closed` menolak balasan & *reopen*; Customer gagal menghapus tiket; *soft delete* hanya oleh Admin. |
| `FR-MSG-01` | Message | Phase 1 | Must | `T-AUTO`, `T-UAT` | Seluruh pesan tampil kronologis lengkap dengan pengirim dan waktu kirim. |
| `FR-MSG-02` | Message | Phase 1 | Must | `T-SEC`, `T-AUTO` | Markdown ter-render rapi sementara tag `<script>` / event handler berbahaya dibersihkan. |
| `FR-MSG-03` | Message | Phase 1 | Must | `T-AUTO` | Validasi menolak > 3 file, ukuran > 5 MB, atau MIME/ekstensi di luar `JPG/PNG/WebP/PDF/TXT/ZIP`. |
| `FR-MSG-04` | Message | Phase 1 | Must | `T-SEC` | Unduhan lampiran oleh user tak berhak ditolak; file tidak bisa diakses via URL `/storage/...` publik. |
| `FR-MSG-05` | Message | Phase 1 | Must | `T-SEC` | Tidak ada endpoint edit/hapus **Message** bagi Customer maupun Admin; riwayat pesan bersifat *append-only*. |
| `FR-MSG-06` | Message | Phase 1 | Must | `T-AUTO` | Status *unread* terupdate saat pesan baru masuk dan kembali *read* saat dibuka pihak terkait. |
| `FR-NTF-01` | Notification | Phase 1 | Must | `T-UAT` | *Unread badge* akurat di daftar tiket Customer dan Admin. |
| `FR-NTF-02` | Notification | Phase 1 | Must | `T-AUTO` | Job email ringkas (tanpa isi pesan) dikirim ke Admin saat tiket baru dibuat. |
| `FR-NTF-03` | Notification | Phase 1 | Must | `T-AUTO` | Job email ringkas dikirim ke Admin saat Customer membalas, menghormati *cooldown* 5 menit (reset saat tiket dibuka). |
| `FR-NTF-04` | Notification | Phase 1 | Must | `T-AUTO` | Job email ringkas dikirim ke Customer saat Admin membalas (tanpa isi pesan & *Internal Notes*), menghormati *cooldown* 5 menit. |
| `FR-NTF-05` | Notification | Phase 1 | Must | `T-AUTO` | Job email dikirim ke Customer saat status berubah menjadi `Resolved` atau `Closed` (oleh Customer, Admin, atau auto-close). |
| `FR-ADM-01` | Admin | Phase 1 | Must | `T-AUTO`, `T-UAT` | Kartu metrik dan daftar *Needs Response* menghitung jumlah tiket dengan benar. |
| `FR-ADM-02` | Admin | Phase 1 | Must | `T-AUTO`, `T-UAT` | Default antrean hanya tiket aktif, urut prioritas tertinggi lalu FIFO (`last_message_at` terlama); tab Closed/Spam & filter/search akurat. |
| `FR-ADM-03` | Admin | Phase 1 | Must | `T-AUTO`, `T-UAT` | Form balas Admin mendukung pilih target status 1 klik (default `Open` → `In Progress`), ubah status/tutup paksa `Closed`, prioritas internal, & kategori. |
| `FR-ADM-04` | Admin | Phase 1 | Must | `T-SEC`, `T-AUTO` | *Internal Notes* dapat dibuat/diedit/dihapus oleh Admin, dan 0% muncul di HTML/JSON/email Customer. |
| `FR-ADM-05` | Admin | Phase 1 | Must | `T-AUTO` | *Soft delete* spam menyembunyikan tiket & membebaskan kuota, serta tombol *Restore* di tab Spam mengembalikannya dengan benar. |
| `FR-ADM-06` | Admin | Phase 1 | Must | `T-AUTO` | CRUD kategori berjalan; kategori nonaktif hilang dari form tiket baru sementara tiket lama tetap utuh. |
| `FR-ADM-07` | Admin | Phase 1 | Must | `T-AUTO`, `T-UAT` | Admin dapat melihat riwayat tiket Customer dan melakukan *suspend/unsuspend* tanpa menghapus tiket lama. |
| `FR-API-01` | REST API | Phase 2 | Planned | `T-AUTO` | Endpoint `/api/v1/` tersedia dan sesuai spesifikasi OpenAPI saat Phase 2 dibangun. |
| `FR-API-02` | REST API | Phase 2 | Planned | `T-SEC` | Request API tanpa/dengan token Sanctum tidak valid ditolak dengan HTTP `401`. |
| `FR-API-03` | REST API | Phase 2 | Planned | `T-AUTO` | Alur lengkap Customer (auth, kuota, kategori, tiket, balasan, lampiran, close) berjalan via API. |
| `FR-API-04` | REST API | Phase 2 | Planned | `T-AUTO` | Aturan kuota & transisi status API konsisten 100% dengan Web karena memakai *service layer* yang sama. |
| `FR-API-05` | REST API | Phase 2 | Planned | `T-SEC`, `T-AUTO` | Rate limit, pagination, dan sanitasi respons error JSON aktif di API. |
| `FR-PAY-01` | Payment | Phase 2 | Planned | `T-AUTO`, `T-UAT` | Pembayaran Fast-Track terkonfirmasi menaikkan `service_tier` & `internal_priority = High`. |
| `FR-PAY-02` | Payment | Phase 2 | Planned | `T-AUTO`, `T-UAT` | Langganan aktif menaikkan `active_ticket_quota` sesuai tier (mis. 3 atau 5). |
| `FR-PAY-03` | Payment | Phase 2 | Planned | `T-AUTO` | Abstraksi adapter pembayaran bekerja dengan provider sandbox Indonesia. |
| `FR-PAY-04` | Payment | Phase 2 | Planned | `T-AUTO`, `T-SEC` | Webhook ganda (idempoten) tidak menggandakan efek pembayaran; signature palsu ditolak. |
| `FR-PAY-05` | Payment | Phase 2 | Planned | `T-UAT` | Informasi target SLA berbasis jam operasional & tanpa auto-refund tampil jelas sebelum checkout. |
| `FR-PAY-06` | Payment | Phase 2 | Planned | `T-AUTO` | Setelah langganan berakhir saat tiket aktif > 1, tiket berjalan tetap jalan tetapi buat tiket baru terkunci. |
| `FR-AI-01` | AI Hybrid | Phase 3 | Planned | `T-UAT` | Admin dapat membuat, mengedit, dan menonaktifkan artikel KB Markdown publik. |
| `FR-AI-02` | AI Hybrid | Phase 3 | Planned | `T-UAT` | *Pre-Ticket FAQ Assistant* menampilkan jawaban berlabel AI + tombol eskalasi ke form tiket. |
| `FR-AI-03` | AI Hybrid | Phase 3 | Planned | `T-SEC`, `T-AUTO` | Prompt retrieval KB tidak pernah menyertakan data dari tabel `tickets`/`ticket_messages`/`internal_notes`. |
| `FR-AI-04` | AI Hybrid | Phase 3 | Planned | `T-UAT`, `T-SEC` | *Admin Copilot* hanya mengisi draf editor Admin; tidak ada balasan terkirim otomatis tanpa klik Admin. |
| `FR-AI-05` | AI Hybrid | Phase 3 | Planned | `T-AUTO` | Saat mock LLM mengembalikan error/timeout, alur buat & balas tiket reguler tetap berhasil. |
| `NFR-PERF-01` | Performance | Phase 1 | Must | `T-PERF` | p95 response time halaman utama < 2 detik pada beban normal staging. |
| `NFR-PERF-02` | Performance | Phase 1 | Must | `T-AUTO` | Pengiriman email masuk ke Queue (tidak dieksekusi sinkron di HTTP request). |
| `NFR-PERF-03` | Performance | Phase 1 | Must | `T-PERF`, `T-AUTO` | Pagination, indeks DB utama, dan bebas query N+1 terverifikasi. |
| `NFR-SEC-01` | Security | Phase 1 | Must | `T-SEC` | Konfigurasi HTTPS & flag cookie sesi terverifikasi di staging/produksi. |
| `NFR-SEC-02` | Security | Phase 1 | Must | `T-AUTO` | Hash password di DB terverifikasi menggunakan Argon2id/Bcrypt. |
| `NFR-SEC-03` | Security | Phase 1 | Must | `T-SEC` | Checklist OWASP (CSRF, XSS, SQLi, IDOR) lolos seluruh uji negatif. |
| `NFR-SEC-04` | Security | Phase 1 | Must | `T-AUTO`, `T-SEC` | Rate limiting mengembalikan HTTP `429` saat ambang percobaan dilampaui. |
| `NFR-SEC-05` | Security | Phase 1 | Must | `T-SEC` | Lampiran tidak berada di `public/` dan tersimpan dengan nama file acak/UUID. |
| `NFR-SEC-06` | Security | Phase 1 | Must | `T-SEC` | Tidak ada rahasia di Git history; `APP_DEBUG=false` di produksi. |
| `NFR-REL-01` | Reliability | Phase 1 | Must | `T-UAT` | Target uptime 99% (*best-effort*) dipantau dengan uptime monitor eksternal. |
| `NFR-REL-02` | Reliability | Phase 1 | Must | `T-UAT` | Backup harian otomatis terjadwal dan uji restore ke DB terpisah berhasil. |
| `NFR-REL-03` | Reliability | Phase 1 | Must | `T-AUTO` | Simulasi kegagalan job menghasilkan retry lalu tercatat rapi di `failed_jobs`. |
| `NFR-USE-01` | Usability | Phase 1 | Must | `T-UAT` | Teks UI, kuota, dan validasi menggunakan Bahasa Indonesia yang jelas dan konsisten. |
| `NFR-USE-02` | Usability | Phase 1 | Must | `T-UAT` | Setiap kondisi blokir menampilkan alasan & tindakan lanjutan yang dapat dilakukan pengguna. |
| `NFR-USE-03` | Usability | Phase 1 | Must | `T-UAT` | Navigasi keyboard, label form, dan kontras teks lolos pengecekan aksesibilitas dasar. |
| `NFR-OBS-01` | Observability | Phase 1 | Must | `T-AUTO`, `T-UAT` | Event penting tercatat pada log terstruktur tanpa membocorkan password/token. |
| `NFR-OBS-02` | Observability | Phase 1 | Must | `T-AUTO` | Endpoint `/up` mengembalikan HTTP `200` saat aplikasi & koneksi sehat. |

---

## Appendixes

### Appendix A: Gambaran Awal Model Data Konseptual (Non-Normative)

> Bagian ini bersifat pendukung (non-normatif) sebagai jembatan awal menuju perancangan *Software Design Description* (SDD) dan migrasi Laravel. Skema final tetap dapat disesuaikan saat fase implementasi.

#### Entitas Inti — Phase 1 (MVP)

| Entitas / Tabel | Atribut Utama (Konseptual) |
| --- | --- |
| `users` | `id`, `name`, `email` (unique), `email_verified_at`, `password`, `role` (`customer`/`admin`), `is_suspended`, `suspended_at`, `active_ticket_quota` (default `1`), `timestamps`. |
| `categories` | `id`, `name`, `slug` (unique), `description`, `is_active`, `sort_order`, `timestamps`. |
| `tickets` | `id`, `ticket_code` (unique, mis. `ASK-0001`), `user_id` (FK), `category_id` (FK), `subject`, `status` (`open`/`in_progress`/`waiting_for_customer`/`resolved`/`closed`), `internal_priority` (`low`/`normal`/`high`, default `normal`), `service_tier` (default `standard` — *hook* Phase 2), `resolved_at`, `closed_at`, `closed_by_type` (`customer`/`admin`/`system`), `admin_last_read_at`, `customer_last_read_at`, `last_message_at`, `last_message_by_role`, `deleted_at` (*soft delete*), `timestamps`. |
| `ticket_messages` | `id`, `ticket_id` (FK), `user_id` (FK), `sender_role` (`customer`/`admin`), `body` (Markdown wajib isi), `timestamps` (*append-only* untuk Customer & Admin; deskripsi awal disimpan sebagai pesan pertama). |
| `ticket_attachments` | `id`, `ticket_message_id` (FK), `original_name`, `storage_path` (UUID/privat), `mime_type`, `size_bytes`, `timestamps`. |
| `ticket_internal_notes` | `id`, `ticket_id` (FK), `admin_id` (FK), `body`, `timestamps` (eksklusif Admin). |

#### Entitas Terencana — Phase 2 & Phase 3

| Fase | Entitas / Tabel | Tujuan Ringkas |
| --- | --- | --- |
| Phase 2 | `plans` | Definisi tier langganan (nama tier, harga, batas `active_ticket_quota`, benefit prioritas, durasi). |
| Phase 2 | `subscriptions` | Relasi langganan aktif Customer terhadap `plans` (periode mulai/berakhir, status). |
| Phase 2 | `payments` | Catatan transaksi *Pay-per-Ticket Fast-Track* maupun langganan (`gateway`, `external_ref` unique untuk idempotensi webhook, `status`, `amount`, `paid_at`). |
| Phase 3 | `kb_articles` | Artikel FAQ publik Markdown (`title`, `slug`, `content`, `is_published`, `timestamps`) sebagai satu-satunya sumber *Pre-Ticket FAQ Assistant*. |

### Appendix B: Rekap Keputusan Kunci

Ringkasan 21 keputusan yang disepakati sebagai dasar penyusunan SRS ini:

| Topik | Keputusan Final |
| --- | --- |
| Identitas & Bahasa | Nama produk **Askan**, SRS berbahasa Indonesia (istilah teknis Inggris), disimpan di `SRS.md`. |
| Struktur Fase | Satu dokumen SRS: Phase 1 (MVP) rinci & *testable*; Phase 2 (REST API & Payment) dan Phase 3 (AI Hybrid) tingkat konseptual. |
| Autentikasi & Admin | Hanya Customer yang punya signup publik; Admin tunggal dibuat via seeder/CLI; login terpusat Email + Password (verifikasi email & reset password, tanpa *social login* di MVP). |
| Privasi & Model Thread | Semua tiket privat; deskripsi awal = **Message** pertama; thread percakapan asinkron (tanpa WebSocket); Markdown tersanitasi; teks wajib diisi; lampiran maks 5 MB/file & 3 file/pesan (`JPG/PNG/WebP/PDF/TXT/ZIP`, penyimpanan privat, gambar tampil sebagai preview); **Message** *append-only* untuk Customer & Admin. |
| Prioritas vs Service Tier | `internal_priority` (`Low`/`Normal`/`High`) dikontrol penuh Admin/sistem dan tersembunyi dari Customer; sisi Customer hanya melihat `service_tier` (`Standard` / `Priority / Fast-Track`) mulai Phase 2. |
| Kuota Tiket Aktif | Diterapkan sejak MVP: default gratis maks **1 tiket aktif** (nilai *configurable* per user/tier); status `Resolved` **masih dihitung aktif** sampai `Closed`. |
| Siklus Hidup 5 Status | `Open`, `In Progress`, `Waiting for Customer`, `Resolved`, `Closed`. Admin bebas berpindah antar 4 status aktif & bisa tutup paksa `Closed` (form balas menyertakan pilih status 1 klik, default `Open` → `In Progress`). Balasan Customer pada `Waiting for Customer` → `In Progress`, pada `Resolved` → `Open`. Tombol "Konfirmasi Selesai (Close)" bagi Customer. Auto-close `Resolved` setelah **7 hari** tanpa balasan. `Closed` bersifat *read-only* tanpa *reopen*. |
| Moderasi & Audit | Customer tidak bisa menghapus tiket; Admin dapat *soft delete* & *restore* tiket spam, serta *suspend/unsuspend* akun tanpa menghapus riwayat tiket (tiket aktif tetap di status terakhir, tanpa email suspend di MVP). |
| Notifikasi | *Unread badge* otomatis hilang saat detail dibuka + email asinkron via Queue format info singkat tanpa isi pesan untuk 4 pemicu dengan jeda *cooldown* 5 menit per tiket (reset saat dibuka). |
| Dashboard Admin | Kartu metrik + *Needs Response*, default hanya tiket aktif urut prioritas tertinggi lalu FIFO (`last_message_at` terlama), tab terpisah `Closed` & `Spam` (*Restore*), *Internal Notes* privat (bisa edit/hapus), CRUD Kategori (3 kategori bawaan), dan manajemen Customer. |
| REST API (Phase 2) | Laravel Sanctum `/api/v1/` untuk klien eksternal/embed widget, prioritas paritas alur Customer dengan *shared service layer*. |
| Payment (Phase 2) | Gabungan **Pay-per-Ticket Fast-Track** + **Tiered Subscription** (kuota tiket aktif & prioritas); *Payment Gateway Adapter* fokus awal Indonesia (Midtrans/Xendit); target SLA berbasis jam operasional tanpa *auto-refund*; *graceful downgrade*. |
| AI Hybrid (Phase 3) | **Pre-Ticket FAQ Assistant** (khusus dari KB publik, zero leakage dari tiket privat) + **Admin Copilot** (ringkasan, saran kategori, draf balasan HITL tanpa kirim otomatis). |
| Stack & NFR | Laravel 13 (PHP 8.3+), Blade + Tailwind CSS v4 + Alpine.js ringan (tanpa Livewire/starter kit berat), target produksi PostgreSQL 15+ (test lokal SQLite), zona waktu WIB (`Asia/Jakarta`), halaman depan `/` ringkas, p95 < 2 detik, availability 99% (*best-effort*), HTTPS, OWASP, *rate limiting*, backup DB harian. |

# TimAI API — REST API Pengelola Tim Agen AI

**TimAI API** adalah REST API berbasis **Laravel 12** untuk mengelola ruang kerja (*workspace*), daftar agen AI dengan peran serta model masing-masing, dan riwayat eksekusi *prompt* (`Agent Run`) lengkap dengan perhitungan total token dan estimasi biaya otomatis. Aplikasi ini menerapkan CRUD lengkap, relasi One-to-Many dengan Eloquent ORM, validasi Form Request, API Resource, eager loading, dan pagination.

## 1. Konsep Sistem

Sistem ini bekerja seperti pengelola tim asisten AI:
- **Workspace**: Folder/proyek untuk mengelompokkan pekerjaan (misal *Tugas Kuliah* atau *Content Studio*).
- **AI Agent**: Asisten AI di dalam suatu workspace yang memiliki peran (`coder`, `researcher`, `writer`, dll.), model AI (`gemini-2.5-flash`, `gpt-4o`, `claude-sonnet-4`, dll.), dan status aktif (`is_active`).
- **Agent Run**: Catatan setiap perintah (*prompt*) yang dijalankan oleh sebuah agent, lengkap dengan hasil output, status (`pending`, `running`, `completed`, `failed`), jumlah token, dan estimasi biaya USD yang dihitung otomatis di server.

## 2. Teknologi yang Digunakan

- **PHP** `8.2+`
- **Laravel** `12`
- **Database**: SQLite (siap pakai secara default) atau **MySQL** (via XAMPP/Laragon)
- **Eloquent ORM** & **Eager Loading** (`with()`, `load()`)
- **Laravel API Resource** (`WorkspaceResource`, `AiAgentResource`, `AgentRunResource` dengan `whenLoaded()`)
- **Form Request Validation**
- **PHPUnit** (Automated Feature & Unit Tests)
- **Postman** (koleksi pengujian siap impor)

## 3. Struktur Database & Relasi

```mermaid
erDiagram
    WORKSPACE ||--o{ AI_AGENT : has
    WORKSPACE {
        bigint id PK
        string name UK
        string owner_name
        text description
    }
    AI_AGENT ||--o{ AGENT_RUN : executes
    AI_AGENT {
        bigint id PK
        bigint workspace_id FK
        string name
        string role
        string model_name
        text system_prompt
        boolean is_active
    }
    AGENT_RUN {
        bigint id PK
        bigint ai_agent_id FK
        text prompt_input
        text response_output
        int input_tokens
        int output_tokens
        int total_tokens
        decimal estimated_cost_usd
        string status
    }
```

- Satu `Workspace` memiliki banyak `AiAgent` (`hasMany` / `belongsTo`).
- Satu `AiAgent` memiliki banyak `AgentRun` (`hasMany` / `belongsTo`).

## 4. Daftar Endpoint API

Base URL: `http://127.0.0.1:8000/api`

### A. Workspaces (`/api/workspaces`)
| Method | Endpoint | Fungsi | Status Code |
|---|---|---|---|
| `GET` | `/api/workspaces` | Menampilkan daftar workspace (paginated, opsional `?search=` & `?per_page=`) | `200` |
| `POST` | `/api/workspaces` | Menambahkan workspace baru | `201`, `422` |
| `GET` | `/api/workspaces/{id}` | Detail workspace beserta daftar AI Agent-nya | `200`, `404` |
| `PUT/PATCH` | `/api/workspaces/{id}` | Memperbarui data workspace | `200`, `404`, `422` |
| `DELETE` | `/api/workspaces/{id}` | Menghapus workspace | `204`, `404` |

### B. AI Agents (`/api/ai-agents`)
| Method | Endpoint | Fungsi | Status Code |
|---|---|---|---|
| `GET` | `/api/ai-agents` | Daftar AI Agent (filter: `?workspace_id=`, `?role=`, `?model_name=`, `?is_active=true/false`, `?search=`) | `200`, `422` |
| `POST` | `/api/ai-agents` | Menambahkan AI Agent baru ke workspace | `201`, `422` |
| `GET` | `/api/ai-agents/{id}` | Detail agent beserta workspace dan riwayat run-nya | `200`, `404` |
| `PUT/PATCH` | `/api/ai-agents/{id}` | Mengubah data/status aktif agent | `200`, `404`, `422` |
| `DELETE` | `/api/ai-agents/{id}` | Menghapus AI Agent | `204`, `404` |

### C. Agent Runs (`/api/agent-runs`)
| Method | Endpoint | Fungsi | Status Code |
|---|---|---|---|
| `GET` | `/api/agent-runs` | Daftar eksekusi prompt (filter: `?ai_agent_id=`, `?status=`, `?search=`) | `200`, `422` |
| `POST` | `/api/agent-runs` | Mencatat eksekusi baru (menghitung `total_tokens` & `estimated_cost_usd` otomatis; ditolak jika agent nonaktif) | `201`, `422` |
| `GET` | `/api/agent-runs/{id}` | Detail run beserta relasi agent & workspace | `200`, `404` |
| `PUT/PATCH` | `/api/agent-runs/{id}` | Memperbarui output/status/token & hitung ulang biaya | `200`, `404`, `422` |
| `DELETE` | `/api/agent-runs/{id}` | Menghapus riwayat run | `204`, `404` |

## 5. HTTP Status Codes

- `200 OK`: Request berhasil dibaca atau diperbarui.
- `201 Created`: Data baru berhasil dibuat.
- `204 No Content`: Data berhasil dihapus.
- `404 Not Found`: Data tidak ditemukan.
- `422 Unprocessable Content`: Validasi input gagal atau aturan bisnis dilanggar (misal menjalankan run pada agent yang `is_active = false`).

## 6. Contoh Request & Response JSON

### Membuat AI Agent Baru (`POST /api/ai-agents`)
```json
{
  "workspace_id": 1,
  "name": "SQL Optimizer Bot",
  "role": "coder",
  "model_name": "gemini-2.5-flash",
  "system_prompt": "Optimalkan query SQL agar lebih cepat.",
  "is_active": true
}
```

### Mencatat Eksekusi Prompt (`POST /api/agent-runs`)
```json
{
  "ai_agent_id": 1,
  "prompt_input": "Jelaskan fungsi Eager Loading di Laravel.",
  "response_output": "Eager loading menggunakan with() untuk mengurangi query berulang.",
  "input_tokens": 120,
  "output_tokens": 260,
  "status": "completed"
}
```
Server otomatis mengisi `total_tokens` (`380`) dan `estimated_cost_usd`.

## 7. Instalasi & Cara Menjalankan Project

1. Clone repository dan masuk ke folder project:
   ```bash
   git clone https://github.com/FajarDL/TimAI-API.git
   cd TimAI-API
   ```
2. Install dependensi PHP, salin `.env`, dan generate key:
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

### Opsi 1: Langsung Jalan (SQLite Default)
Project ini sudah terkonfigurasi dengan SQLite agar bisa langsung dijalankan:
```bash
php artisan migrate:fresh --seed
php artisan serve
```

### Opsi 2: Menggunakan MySQL (XAMPP / Laragon)
1. Nyalakan **MySQL** di XAMPP Control Panel lalu buat database bernama `tim_ai_api`.
2. Ubah konfigurasi database di file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=tim_ai_api
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan migrasi dan seeder:
   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

## 8. Pengujian

### Automated Test (PHPUnit)
```bash
php artisan test
```

### Pengujian Manual dengan Postman
1. Buka aplikasi **Postman** → klik **Import**.
2. Pilih file [`docs/TimAI_API.postman_collection.json`](docs/TimAI_API.postman_collection.json).
3. Pastikan server berjalan (`php artisan serve`), lalu coba request di masing-masing folder (`Workspaces`, `AI Agents`, `Agent Runs`).

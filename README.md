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
**Request:**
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

**Response (`201 Created`):** *(server otomatis mengisi `total_tokens` dan `estimated_cost_usd`)*
```json
{
  "data": {
    "id": 10,
    "ai_agent_id": 1,
    "prompt_input": "Jelaskan fungsi Eager Loading di Laravel.",
    "response_output": "Eager loading menggunakan with() untuk mengurangi query berulang.",
    "input_tokens": 120,
    "output_tokens": 260,
    "total_tokens": 380,
    "estimated_cost_usd": 0.000174,
    "status": "completed",
    "ai_agent": {
      "id": 1,
      "workspace_id": 1,
      "name": "Laravel Code Mentor",
      "role": "coder",
      "model_name": "gemini-2.5-flash",
      "system_prompt": "Bantu jelaskan konsep Laravel, migrasi database, dan REST API dengan bahasa sederhana.",
      "is_active": true,
      "workspace": {
        "id": 1,
        "name": "Tugas Kuliah Informatika",
        "owner_name": "Mahasiswa Pemweb",
        "description": "Ruang kerja AI untuk membantu riset materi, koding Laravel, dan review tugas kuliah.",
        "created_at": "2026-12-08T14:06:17.000000Z",
        "updated_at": "2026-12-08T14:06:17.000000Z"
      },
      "created_at": "2026-12-08T14:06:17.000000Z",
      "updated_at": "2026-12-08T14:06:17.000000Z"
    },
    "created_at": "2026-12-08T15:19:31.000000Z",
    "updated_at": "2026-12-08T15:19:31.000000Z"
  }
}
```

### Contoh Filter & Pagination (`GET /api/ai-agents?is_active=true&per_page=1`)
**Response (`200 OK`):**
```json
{
  "data": [
    {
      "id": 6,
      "workspace_id": 3,
      "name": "QA Test Planner",
      "role": "reviewer",
      "model_name": "gemini-2.5-flash",
      "system_prompt": "Susun skenario pengujian API termasuk kasus positif dan validasi gagal.",
      "is_active": true,
      "agent_runs_count": 1,
      "workspace": {
        "id": 3,
        "name": "Data & Product Analytics",
        "owner_name": "Tim Produk",
        "description": "Workspace analisis feedback pengguna dan laporan mingguan.",
        "created_at": "2026-12-08T14:06:18.000000Z",
        "updated_at": "2026-12-08T14:06:18.000000Z"
      },
      "created_at": "2026-12-08T14:06:18.000000Z",
      "updated_at": "2026-12-08T14:06:18.000000Z"
    }
  ],
  "links": {
    "first": "http://localhost/api/ai-agents?is_active=true&per_page=1&page=1",
    "last": "http://localhost/api/ai-agents?is_active=true&per_page=1&page=5",
    "prev": null,
    "next": "http://localhost/api/ai-agents?is_active=true&per_page=1&page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 5,
    "path": "http://localhost/api/ai-agents",
    "per_page": 1,
    "to": 1,
    "total": 5
  }
}
```

### Contoh Error Validasi Agent Nonaktif (`422 Unprocessable Content`)
```json
{
  "message": "The selected AI agent is inactive and cannot accept runs.",
  "errors": {
    "ai_agent_id": [
      "The selected AI agent is inactive and cannot accept runs."
    ]
  }
}
```

### Contoh Data Tidak Ditemukan (`404 Not Found`)
```json
{
  "message": "No query results for model [App\\Models\\Workspace] 999"
}
```
*(Saat `APP_DEBUG=true`, Laravel juga menyertakan detail debug `exception`, `file`, `line`, dan `trace`.)*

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

## 8. Pengujian & Hasil Percobaan

### Automated Test (PHPUnit)
```bash
php artisan test
```
Hasil pengujian otomatis (`10 passed`, `77 assertions`):
- Perhitungan `total_tokens` & `estimated_cost_usd` (model dikenal, model kustom, dan 0 token)
- CRUD, validasi nama unik, pagination, & 404 JSON pada `workspaces`
- CRUD, filter `?is_active=`, & validasi filter pada `ai-agents`
- CRUD, kalkulasi otomatis server, filter `?status=`, dan penolakan agent nonaktif (`422`) pada `agent-runs`
- Idempotensi `AgenticWorkspaceSeeder`

### Ringkasan Skenario Pengujian Postman
File koleksi tersedia di [`docs/TimAI_API.postman_collection.json`](docs/TimAI_API.postman_collection.json).

1. Buka aplikasi **Postman** → klik **Import** → pilih [`docs/TimAI_API.postman_collection.json`](docs/TimAI_API.postman_collection.json).
2. Pastikan server berjalan (`php artisan serve`).

| No | Skenario Pengujian | Endpoint | Status Code | Hasil |
|---|---|---|---|---|
| 1 | Menampilkan daftar workspace + pagination | `GET /api/workspaces?per_page=10` | `200 OK` | Berhasil |
| 2 | Menambahkan workspace baru & cek duplikasi nama | `POST /api/workspaces` | `201 Created` / `422` | Berhasil |
| 3 | Menampilkan daftar AI Agent aktif + relasi workspace | `GET /api/ai-agents?is_active=true` | `200 OK` | Berhasil |
| 4 | Menambahkan & mengubah status AI Agent | `POST` / `PATCH /api/ai-agents/{id}` | `201` / `200 OK` | Berhasil |
| 5 | Mencatat Agent Run + hitung otomatis token & biaya | `POST /api/agent-runs` | `201 Created` | Berhasil |
| 6 | Menolak Agent Run jika AI Agent nonaktif (`is_active=false`) | `POST /api/agent-runs` | `422` | Berhasil |
| 7 | Menampilkan detail data tidak ditemukan | `GET /api/workspaces/999` | `404 Not Found` | Berhasil |
| 8 | Menghapus data workspace / agent / run | `DELETE /api/{resource}/{id}` | `204 No Content` | Berhasil |

### Dokumentasi Screenshot *(Opsional)*
Simpan file screenshot pengujian Postman ke folder [`docs/screenshots/`](docs/screenshots/), lalu tampilkan di sini menggunakan format:
```markdown
![Pengujian Create Agent Run](docs/screenshots/create-agent-run.png)
```

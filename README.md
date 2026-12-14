# Jobless — Agregador y Analizador de Mercado Laboral Tech

**Jobless** es una plataforma web para centralizar ofertas laborales del sector tecnológico, comparar las
tecnologías demandadas con el perfil del postulante y apoyar el proceso de postulación.

**Asignatura:** Sistemas de Información III — **Grupo 5**
**Universidad Privada Domingo Savio**

---

## Descripción del proyecto

El proyecto está dividido en dos aplicaciones independientes dentro del mismo repositorio (monorepo):

| Parte | Tecnología | Rol |
| :--- | :--- | :--- |
| `backend/` | Laravel 12 (PHP 8.2+) | API REST JSON con autenticación por tokens |
| `frontend/` | Vue 3 + Vite + TypeScript + Tailwind CSS | SPA que consume la API |

### Alcance implementado: Módulos 1 a 5 (Sistema Completo — RF-01 a RF-24)

- **Módulo 1 — Usuarios, Perfiles, CV y Portafolio (`RF-01` a `RF-04`)**:
  - Registro e inicio/cierre de sesión por **nombre de usuario** con tokens Bearer (**Laravel Sanctum**).
  - Gestión de perfil profesional, enlaces, formación, experiencia, habilidades técnicas, **portafolio de proyectos** (`proyectos` + `habilidad_proyecto`) y **exportación de CV estructurado** (`GET /api/perfil/exportar-cv`).
- **Módulo 2 — Ingesta y Extracción Automatizada (`RF-05` a `RF-10`)**:
  - Catálogo de `fuentes_portales`, rastreo con **Firecrawl** (`FirecrawlAdapter`), normalización (`NormalizadorService`), deduplicación SHA-256 (`DeduplicadorService`), registro de `tareas_ingesta`, monitoreo de `registros_errores` y ejecución programada diaria (`php artisan ingesta:ejecutar`).
- **Módulo 3 — Motor de IA, Extracción y Análisis de Brechas (`RF-11` a `RF-14`, `RF-16`)**:
  - Integración con **Google Gemini** (`GeminiAdapter`) optimizada para cuidar cuota (persistencia en `calculos_afinidad`, `brechas_habilidad` y `sugerencias_proyecto`, con detección local previa y respaldo automático).
- **Módulo 4 — Generación Asistida de Cartas (`RF-15`, `RF-17`)**:
  - Redacción personalizada con Gemini, edición, copia al portapapeles y exportación a `.txt`.
- **Módulo 5 — Postulaciones, Kanban y Dashboard Analítico (`RF-18` a `RF-24`)**:
  - Listado/detalle de vacantes con filtros por texto, modalidad y tecnología; tablero **Kanban Drag & Drop** de 5 etapas con auditoría en `historial_etapas`; dashboard de stacks más demandados, modalidades y métricas personales.

### Arquitectura del backend

El backend sigue una separación por capas para mantener los controladores delgados:

```text
Request (validación) → Controller → Service (reglas de negocio) → Repository → Model (Eloquent)
```

- **Policies** para autorización de propiedad sobre perfiles e ítems.
- **Resources** para dar formato a las respuestas JSON.
- **Migrations y seeders** para el esquema y los datos iniciales.
- **Tests de integración** para autenticación y perfil.

---

## Estructura del repositorio

```text
Jobless/
├── README.md
├── backend/                       # API REST en Laravel 12
│   ├── app/
│   │   ├── Adapters/              # Reservado para módulos futuros (Firecrawl, LLM)
│   │   ├── Http/
│   │   │   ├── Controllers/Api/   # Controladores delgados
│   │   │   ├── Requests/          # Validación en español
│   │   │   └── Resources/         # Respuestas JSON
│   │   ├── Models/                # Modelos Eloquent
│   │   ├── Policies/              # Autorización por propietario
│   │   ├── Providers/             # Servicios y rate limiting
│   │   ├── Repositories/          # Contracts + implementaciones Eloquent
│   │   └── Services/              # Lógica de negocio y transacciones
│   ├── database/
│   │   ├── migrations/            # Esquema relacional
│   │   └── seeders/               # Roles, habilidades y usuarios de prueba
│   ├── routes/api.php             # Endpoints de la API
│   └── tests/Feature/             # AuthTest y PerfilTest
└── frontend/                      # SPA en Vue 3 + Vite + TypeScript
    └── src/
        ├── assets/                # Tokens de diseño y estilos globales
        ├── components/            # ui/ (reutilizables) y perfil/ (secciones)
        ├── composables/           # useToast, useFormErrors
        ├── layouts/               # AuthLayout, AppLayout
        ├── router/                # Rutas y guards de autenticación
        ├── services/              # Cliente Axios + módulos por recurso
        ├── stores/                # Pinia (auth, perfil)
        ├── types/                 # Tipos TypeScript
        └── views/                 # Login, Registro, Inicio, Perfil, NotFound
```

---

## Requisitos previos

Instala y verifica estas herramientas antes de comenzar:

| Herramienta | Versión mínima | Verificación |
| :--- | :--- | :--- |
| PHP | 8.2 | `php -v` |
| Composer | 2.6 | `composer -V` |
| Node.js | 22.18 (o 24.12+) | `node -v` |
| npm | Incluido con Node | `npm -v` |
| MySQL | 8.0 | `mysql --version` |

Extensiones de PHP necesarias: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`
(en Windows suelen venir habilitadas en `php.ini`; si no, descomenta las líneas correspondientes).

---

## Instalación en otro PC (Windows / PowerShell)

> Estos pasos asumen una instalación limpia del repositorio. Los archivos `.env` **no** se versionan,
> por lo que debes crearlos a partir de los `.env.example`.

### 1. Clonar el repositorio

```powershell
git clone <URL_DEL_REPOSITORIO> Jobless
cd Jobless
```

### 2. Crear la base de datos

Abre MySQL (Workbench, phpMyAdmin o consola) y ejecuta:

```sql
CREATE DATABASE jobless CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 3. Configurar el backend

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Edita `backend/.env` con las credenciales de tu MySQL local:

```dotenv
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jobless
DB_USERNAME=root
DB_PASSWORD=tu_password

CORS_ALLOWED_ORIGINS=http://localhost:5173

FIRECRAWL_API_URL=https://api.firecrawl.dev/v1
FIRECRAWL_API_KEY=tu_api_key_firecrawl

GEMINI_API_URL=https://generativelanguage.googleapis.com/v1beta
GEMINI_API_KEY=tu_api_key_gemini
GEMINI_MODEL=gemini-2.0-flash
```

Crea las tablas y carga los datos iniciales (roles, catálogo de habilidades y usuarios de prueba):

```powershell
php artisan migrate --seed
```

> Si necesitas reiniciar la base de datos desde cero (borra todos los datos):
> `php artisan migrate:fresh --seed`

### 4. Configurar el frontend

En otra terminal, desde la raíz del repositorio:

```powershell
cd frontend
npm install
Copy-Item .env.example .env
```

Verifica que `frontend/.env` apunte a la API:

```dotenv
VITE_API_URL=http://localhost:8000/api
```

---

## Iniciar los servicios en desarrollo

Abre **dos terminales** y ejecuta:

**Terminal 1 — Backend (API):**

```powershell
cd backend
php artisan serve
```

La API quedará disponible en `http://localhost:8000`.

**Terminal 2 — Frontend (SPA):**

```powershell
cd frontend
npm run dev
```

La aplicación quedará disponible en `http://localhost:5173`.

> Ambos servicios deben estar en ejecución al mismo tiempo. Si el frontend muestra errores de conexión,
> revisa que el backend esté corriendo y que `CORS_ALLOWED_ORIGINS` incluya `http://localhost:5173`.

---

## Usuarios de prueba

Los usuarios se crean con el seeder (`php artisan db:seed` o `php artisan migrate --seed`).
El inicio de sesión se realiza con el **nombre de usuario**.

| Rol | Nombre de usuario | Correo electrónico | Contraseña |
| :--- | :--- | :--- | :--- |
| `admin` | `favio` | `favio@jobless.com` | `123456` |
| `postulante` | `lucia` | `lucia@jobless.com` | `123456` |

> Credenciales solo para desarrollo. Cámbialas antes de desplegar a producción.

---

## Endpoints principales de la API

| Método | Ruta | Descripción | Autenticación |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/registro` | Registrar un postulante | No |
| `POST` | `/api/login` | Iniciar sesión (`nombre_usuario` + `password`) | No |
| `POST` | `/api/logout` | Cerrar sesión y revocar el token | Bearer |
| `GET` | `/api/me` | Obtener el usuario autenticado | Bearer |
| `GET` | `/api/perfil` | Consultar el perfil propio | Bearer |
| `PUT` | `/api/perfil` | Actualizar el perfil propio | Bearer |
| `GET/POST` | `/api/perfil/enlaces` | Listar / crear enlaces profesionales | Bearer |
| `GET/PUT/DELETE` | `/api/perfil/enlaces/{id}` | Consultar / editar / eliminar un enlace | Bearer |
| `GET/POST` | `/api/perfil/formaciones` | Listar / crear formación académica | Bearer |
| `GET/PUT/DELETE` | `/api/perfil/formaciones/{id}` | Consultar / editar / eliminar formación | Bearer |
| `GET/POST` | `/api/perfil/experiencias` | Listar / crear experiencia laboral | Bearer |
| `GET/PUT/DELETE` | `/api/perfil/experiencias/{id}` | Consultar / editar / eliminar experiencia | Bearer |
| `GET` | `/api/habilidades` | Catálogo de habilidades (filtro `?buscar=`) | Bearer |
| `PUT` | `/api/perfil/habilidades` | Sincronizar habilidades del perfil | Bearer |

Los endpoints protegidos esperan el encabezado:

```http
Authorization: Bearer <token>
```

---

## Pruebas y verificación de calidad

**Backend (PHPUnit):**

```powershell
cd backend
php artisan test
```

**Frontend (lint y build de producción):**

```powershell
cd frontend
npm run lint:check
npm run build
```

---

## Comandos útiles

| Comando | Ubicación | Descripción |
| :--- | :--- | :--- |
| `php artisan migrate` | `backend/` | Aplicar migraciones pendientes |
| `php artisan db:seed` | `backend/` | Ejecutar seeders |
| `php artisan migrate:fresh --seed` | `backend/` | Reiniciar la base de datos y sembrarla |
| `php artisan route:list` | `backend/` | Listar rutas de la API |
| `php artisan test` | `backend/` | Ejecutar pruebas |
| `npm run dev` | `frontend/` | Servidor de desarrollo Vite |
| `npm run build` | `frontend/` | Build de producción |

---

## Solución de problemas frecuentes

- **`SQLSTATE[HY000] [1045] Access denied`**: revisa `DB_USERNAME`, `DB_PASSWORD` y que MySQL esté iniciado.
- **`Unknown database 'jobless'`**: crea la base con el comando `CREATE DATABASE` indicado arriba.
- **`No application encryption key`**: ejecuta `php artisan key:generate` en `backend/`.
- **El frontend no conecta con la API**: confirma que `php artisan serve` esté activo, que
  `VITE_API_URL` sea `http://localhost:8000/api` y que `CORS_ALLOWED_ORIGINS` incluya `http://localhost:5173`.
- **Puerto ocupado**: usa otro puerto, por ejemplo `php artisan serve --port=8001`, y actualiza
  `VITE_API_URL` en `frontend/.env`.
- **Cambios de configuración que no se reflejan**: ejecuta `php artisan config:clear` y reinicia el servidor.

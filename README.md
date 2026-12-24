# ConstrucKIT

API REST y panel web para el control de flota, consumo de combustible, mantenciones y alertas preventivas (>250h) de maquinaria en faena.

Construido con **Laravel 12 (PHP 8.4)**, **MySQL 8**, **Vue 3 (Vite)**, **Docker Compose**, **SonarQube** y despliegue del frontend estático a **Google Cloud Storage (GCS)** mediante GitHub Actions.

---

## Requisitos previos

- Docker Desktop (con Docker Compose v2)
- Git

No requiere instalar PHP, Composer, Node.js ni MySQL de forma local.

---

## Instalación y puesta en marcha

```bash
git clone <url-del-repositorio>
cd constructkit
./setup.sh --build
```

El script crea `.env` desde `.env.example` (ya configurado para Docker con `DB_HOST=mysql`), construye las imágenes, levanta `app`, `nginx` y `mysql`, instala dependencias, ejecuta migraciones con datos de prueba y compila el frontend.

- **Demo en vivo (Cloud Run)**: `https://constructkit-app-914811908462.us-central1.run.app`
- **Aplicación web local**: `http://localhost:8000`
- **API base**: `http://localhost:8000/api`
- **Usuarios demo**:
  - `admin@construckit.cl` / `password` (rol `admin`: acceso completo incluyendo crear/editar/eliminar equipos)
  - `operador@construckit.cl` / `password` (rol `operador`: consulta equipos, registra cargas/mantenciones y ve reportes/alertas; `403` al intentar modificar equipos)

### Comandos útiles

| Comando | Descripción |
| :--- | :--- |
| `./setup.sh --up` | Levanta `app`, `nginx` y `mysql` |
| `./setup.sh --down` | Detiene los contenedores |
| `./setup.sh --seed` | Ejecuta migraciones y seeders |
| `./setup.sh --test` | Ejecuta Pint, PHPStan, PHPUnit, ESLint y Prettier |
| `./setup.sh --sonar` | Levanta SonarQube Community (perfil opcional) |

---

## Uso de la API

Todos los endpoints de negocio requieren autenticación con Bearer Token (Laravel Sanctum), excepto `POST /api/auth/login`.

| Método | Endpoint | Descripción |
| :--- | :--- | :--- |
| `POST` | `/api/auth/login` | Inicia sesión y entrega token Bearer |
| `POST` | `/api/auth/logout` | Revoca el token actual |
| `GET` | `/api/auth/me` | Devuelve el usuario autenticado |
| `GET/POST` | `/api/equipments` | Lista o crea equipos |
| `GET/PUT/DELETE` | `/api/equipments/{id}` | Consulta, actualiza o elimina un equipo |
| `POST` | `/api/equipments/{id}/fuel-logs` | Registra carga de combustible |
| `POST` | `/api/equipments/{id}/maintenances` | Registra mantención preventiva o correctiva |
| `GET` | `/api/equipments/{id}/report?desde=...&hasta=...` | Reporte de litros, costos y rendimiento |
| `GET` | `/api/equipments/preventive-alerts` | Equipos con >250h desde última preventiva |

Colección lista para importar: [ConstrucKIT.postman_collection.json](docs/postman/ConstrucKIT.postman_collection.json).

### Ejemplos con `curl`

```bash
# Login
TOKEN=$(curl -s -X POST http://localhost:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@construckit.cl","password":"password"}' | jq -r '.token')

# Listar y crear equipo
curl -H "Authorization: Bearer $TOKEN" http://localhost:8000/api/equipments

curl -X POST http://localhost:8000/api/equipments \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"codigo_interno":"EXC-099","tipo":"excavadora","patente":null,"marca":"Caterpillar","modelo":"320D","horometro_actual":150,"estado":"operativo"}'

# Registrar carga de combustible válida
curl -X POST http://localhost:8000/api/equipments/1/fuel-logs \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"fecha_hora":"2026-12-23 10:00:00","litros":120.5,"monto_clp":138500,"horometro":1540}'

# Rechazo HTTP 422 por horómetro menor al último registrado
curl -i -X POST http://localhost:8000/api/equipments/1/fuel-logs \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"fecha_hora":"2026-12-23 11:00:00","litros":50,"monto_clp":57500,"horometro":900}'

# Reporte por rango de fechas y alertas preventivas (>250h)
curl -H "Authorization: Bearer $TOKEN" \
  "http://localhost:8000/api/equipments/1/report?desde=2026-11-01&hasta=2026-12-31"

curl -H "Authorization: Bearer $TOKEN" \
  http://localhost:8000/api/equipments/preventive-alerts
```

---

## Arquitectura y flujo

- Diagrama: [constructkit-flujo-operacional.bpmn](docs/diagrams/constructkit-flujo-operacional.bpmn)

```mermaid
%%{init: {'theme': 'base', 'flowchart': {'rankSpacing': 60}, 'themeVariables': {'lineColor': '#5F6368', 'edgeLabelBackground': '#FFFFFF', 'textColor': '#202124'}}}%%
flowchart TB
    classDef actor fill:#E8F0FE,stroke:#4285F4,stroke-width:2px,color:#174EA6
    classDef service fill:#FEF7E0,stroke:#FBBC04,stroke-width:2px,color:#B06000
    classDef db fill:#E8F0FE,stroke:#1A73E8,stroke-width:2px,color:#174EA6
    classDef ok fill:#E6F4EA,stroke:#34A853,stroke-width:2px,color:#137333
    classDef err fill:#FCE8E6,stroke:#EA4335,stroke-width:2px,color:#C5221F

    subgraph Flujo1["Flujo 1: Operación y Horómetro"]
        direction LR
        OP["Operador / Admin"]:::actor -->|"Sanctum + CRUD /equipments"| API1["API Laravel 12"]:::service
        OP -->|"POST fuel-logs / maintenances"| API1
        API1 -->|"DB::transaction + lockForUpdate()"| DB[("MySQL 8")]:::db
        DB -->|"< último registrado"| ERR["HTTP 422 Rechazado"]:::err
        DB -->|">= último (actualiza si > actual)"| OK["HTTP 201 Guardado"]:::ok
    end

    Flujo1 ~~~ Flujo2

    subgraph Flujo2["Flujo 2 (Independiente): Reportes y Alertas"]
        direction LR
        JEFE["Jefe de Mantención (Vue 3 en GCS)"]:::actor -->|"GET report / preventive-alerts"| API2["API Laravel 12"]:::service
        API2 -->|"Acumula > 250h desde últ. preventiva (o 0)"| ALERTA["Lista preventiva"]:::ok
    end

    style Flujo1 fill:#F8F9FA,stroke:#DADCE0,stroke-width:1.5px,color:#202124
    style Flujo2 fill:#F8F9FA,stroke:#DADCE0,stroke-width:1.5px,color:#202124
```

### Evolución v2 (RBAC, Comprobantes, CRUD y CSV)

```mermaid
%%{init: {'theme': 'base', 'flowchart': {'rankSpacing': 60}, 'themeVariables': {'lineColor': '#5F6368', 'edgeLabelBackground': '#FFFFFF', 'textColor': '#202124'}}}%%
flowchart TB
    classDef actor fill:#E8F0FE,stroke:#4285F4,stroke-width:2px,color:#174EA6
    classDef service fill:#FEF7E0,stroke:#FBBC04,stroke-width:2px,color:#B06000
    classDef ok fill:#E6F4EA,stroke:#34A853,stroke-width:2px,color:#137333
    classDef err fill:#FCE8E6,stroke:#EA4335,stroke-width:2px,color:#C5221F

    subgraph FlujoV2A["Flujo v2.1: Control de Roles (RBAC)"]
        direction LR
        USR["Admin / Operador (Vue 3)"]:::actor -->|"POST/PUT/DELETE /equipments"| RBAC["Middleware role:admin"]:::service
        RBAC -->|"Operador"| FORB["HTTP 403 Forbidden"]:::err
        RBAC -->|"Admin"| CRUD["CRUD + Gráfico + CSV"]:::ok
    end

    FlujoV2A ~~~ FlujoV2B

    subgraph FlujoV2B["Flujo v2.2: Adjunto de Comprobantes"]
        direction LR
        OP2["Admin / Operador"]:::actor -->|"Multipart PDF / JPG / PNG"| REC["HorometroService"]:::service
        REC -->|"Horómetro válido"| ST["/storage/comprobantes/"]:::ok
    end

    style FlujoV2A fill:#F8F9FA,stroke:#DADCE0,stroke-width:1.5px,color:#202124
    style FlujoV2B fill:#F8F9FA,stroke:#DADCE0,stroke-width:1.5px,color:#202124
```

---

## Decisiones que tomé (y qué no alcancé a meter)

- Dejé `patente` como opcional porque los camiones tienen, pero una excavadora o un generador no.
- Si mandan una carga o mantención con el mismo horómetro que ya tiene el equipo (`==`), pasa sin problema (a veces cargan combustible y le hacen mantención en el mismo turno). Solo actualizo `horometro_actual` cuando sube (`>`). Si llega un número menor al último guardado, devuelvo 422. Todo va dentro de `DB::transaction` con `lockForUpdate()` para que dos requests al mismo tiempo no se pisen.
- Cuando en el rango de fechas hay una sola carga o ninguna, la diferencia de horas da 0. Para no tirar división por cero ni mostrar un `0 L/h` mentiroso, el endpoint devuelve `null` y en Vue muestro "Sin variación".
- En `/api/equipments/preventive-alerts`, si el equipo nunca tuvo una mantención preventiva, parto contando desde 0.
<<<<<<< Updated upstream
=======
- Agregué roles (`admin` / `operador`, donde solo `admin` crea/edita/elimina equipos) y adjunto opcional de boletas/facturas (`pdf/jpg/png`, con 3 muestras en [docs/samples](docs/samples)) usando `RECEIPTS_DISK` (`public` por defecto).
>>>>>>> Stashed changes
---

## Parte 2 - Preguntas cortas

**1. Despliegue en Google Cloud**
Subiría la API en un contenedor Docker (PHP-FPM + Nginx) en Cloud Run, conectada por IP privada (VPC Access) a Cloud SQL con MySQL 8. Las claves (`APP_KEY`, `DB_PASSWORD`, etc.) en Secret Manager, nada en el repo. Las migraciones las correría con un Cloud Run Job antes de mandar tráfico a la versión nueva. El build de Vue (`dist/`) en un bucket de GCS con Cloud CDN y Load Balancer HTTPS delante. Para respaldos: backups diarios automáticos en Cloud SQL con 30 días de retención y binlog encendido para *Point-in-Time Recovery*, más un `mysqldump` semanal a otro bucket de GCS por si acaso.

**2. Incidente un lunes a las 8:00**
Antes de tocar nada, le pregunto a un supervisor si le pasa solo a él (mala señal en obra, app desactualizada, caché) o a todo el equipo. Después pruebo `/up` y `/api/auth/login` con `curl` desde mi equipo para descartar DNS, SSL o red. Si la API no responde o tira 500, reviso los logs en Cloud Run, miro si hubo un deploy el viernes y chequeo conexiones y disco en Cloud SQL. En paralelo les aviso a los supervisores que ya estoy mirándolo y en cuánto les doy noticias. Si el corte empezó justo después de un deploy, vuelvo atrás a la revisión anterior en Cloud Run y recién después me pongo a buscar el bug en detalle.

**3. Reporte de 15 segundos con 2 años de datos**
Partiría corriendo `EXPLAIN ANALYZE` sobre la consulta real para ver dónde se está pegando el *full scan*. Casi siempre es una de dos: o PHP está trayendo miles de filas para sumarlas en memoria, o faltan índices compuestos. Pasar todo a `SUM`, `MIN` y `MAX` directo en MySQL usando los índices `(equipment_id, fecha_hora)` en `fuel_logs` y `(equipment_id, fecha)` en `maintenances` debería bajarlo bastante. Si aun así con varios años se pone lento, cacheo los rangos de fechas ya cerrados en Redis o armo una tabla de resúmenes diarios con un job en la noche.

### 4. Priorización de soporte TI
1. **Correo bloqueado**: lo atiendo primero porque suele tomar pocos minutos (reset de clave o desbloqueo en consola) y le confirmo apenas quede operativo.
2. **Notebook que no enciende**: reviso cargador y batería por unos 10 minutos; si no arranca, le entrego un equipo de respaldo o acceso temporal en otro PC y le aviso que la revisión física queda para después.
3. **Desarrollo con entrega hoy**: una vez resueltos esos dos puntos, retomo el desarrollo y le confirmo al solicitante la hora exacta de entrega.

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/SQLite-003B57?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite">
  <img src="https://img.shields.io/badge/Vanilla_JS-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black" alt="JavaScript">
</p>

<h1 align="center">📋 Hazlog</h1>

<p align="center">
  <strong>Bitácora de Progreso</strong><br>
  Timeline de actividades ligero, autosuficiente y con estilo dark.<br>
  Sin frameworks. Sin dependencias. Sin complicaciones.
</p>

<br>

<p align="center">
  <img src="https://img.shields.io/badge/zero_dependencies-✓-2ea043?style=flat-square">
  <img src="https://img.shields.io/badge/single_file_API-✓-2ea043?style=flat-square">
  <img src="https://img.shields.io/badge/auth_built_in-✓-2ea043?style=flat-square">
  <img src="https://img.shields.io/badge/mobile_responsive-✓-2ea043?style=flat-square">
</p>

---

## ✨ Características

- **Timeline de actividades** — Registra tareas, resultados, consultas, acciones e información con estados visuales (pendiente, OK, no OK)
- **Autenticación integrada** — Login con sesiones, roles admin/usuario, cambio de contraseña
- **Admin de usuarios** — Alta, edición y baja de usuarios (solo admin)
- **Filtros rápidos** — Filtrado por tipo y estado en un click
- **Subtítulo dinámico** — Personalizá el nombre de tu proyecto desde la configuración
- **Dark theme** — Interfaz moderna y oscura, lista para usar
- **Responsive** — Se ve bien en desktop y mobile
- **Zero dependencies** — PHP + SQLite puro. Sin Composer, sin npm, sin Docker

## 🖥 Capturas

> *Próximamente: capturas de pantalla del login, timeline y admin de usuarios*

## 🚀 Instalación

```bash
# Clonar el repositorio
git clone https://github.com/EduardoCohen/hazlog.git
cd hazlog

# Iniciar el servidor (PHP built-in)
php -S localhost:8081
```

Abrir `http://localhost:8081` en el navegador.

### Credenciales por defecto

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| `admin` | `admin123` | Admin |

> ⚠️ **Cambiar la contraseña después del primer login.**

## 📁 Estructura

```
hazlog/
├── index.php      # Frontend — HTML completo (login, app, modales)
├── api.php         # Backend — API REST + auth + DB (todo en un archivo)
├── script.js       # Lógica frontend — CRUD, filtros, modales, auth
├── style.css       # Estilos — dark theme, responsive, animaciones
└── .gitignore      # Excluye hazlog.db y archivos temporales
```

## 🔌 API Endpoints

Todas las requests van a `api.php?action=<accion>`.

### Públicos

| Acción | Método | Descripción |
|--------|--------|-------------|
| `check_auth` | GET | Verificar sesión activa |
| `login` | POST | Autenticar usuario (`username`, `password`) |
| `logout` | GET | Cerrar sesión |
| `get_subtitulo` | GET | Obtener subtítulo de la app |

### Autenticados

| Acción | Método | Descripción |
|--------|--------|-------------|
| `list` | GET | Listar actividades (filtros: `tipo`, `estado`) |
| `change_password` | POST | Cambiar contraseña propia |

### Solo Admin

| Acción | Método | Descripción |
|--------|--------|-------------|
| `create` | POST | Crear actividad (`titulo`, `descripcion`, `tipo`) |
| `update_status` | POST | Cambiar estado (`id`, `estado`) |
| `delete` | POST | Eliminar actividad (`id`) |
| `set_subtitulo` | POST | Guardar subtítulo |
| `list_users` | GET | Listar usuarios |
| `create_user` | POST | Crear usuario |
| `update_user` | POST | Editar usuario |
| `delete_user` | POST | Eliminar usuario |
| `reset_password` | POST | Resetear contraseña de un usuario |

## 🗃️ Base de Datos

SQLite automático — se crea `hazlog.db` en el primer request.

### Tabla `actividades`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INTEGER PK | ID autoincremental |
| `titulo` | TEXT | Título de la actividad |
| `descripcion` | TEXT | Detalles opcionales |
| `tipo` | TEXT | `Tarea`, `Resultado`, `Consulta`, `Accion`, `Informacion` |
| `estado` | TEXT | `pendiente`, `ok`, `nook` |
| `creado_en` | DATETIME | Fecha de creación (auto) |
| `actualizado_en` | DATETIME | Última actualización (auto) |

### Tabla `usuarios`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INTEGER PK | ID autoincremental |
| `username` | TEXT UNIQUE | Nombre de usuario |
| `password` | TEXT | Hash bcrypt |
| `rol` | TEXT | `admin` o `usuario` |
| `activo` | INTEGER | 1 = activo, 0 = inactivo |
| `creado_en` | DATETIME | Fecha de creación (auto) |

### Tabla `config`

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `clave` | TEXT PK | Nombre del setting |
| `valor` | TEXT | Valor configurado |

## ⚙️ Requisitos

- **PHP 8.0+** con PDO y sesión
- Extensión `pdo_sqlite` habilitada (viene por defecto)
- Navegador moderno

Eso es todo. No necesita Apache, Nginx, MySQL ni nada extra.

## 🔒 Seguridad

- Contraseñas hasheadas con `password_hash()` (bcrypt)
- Sesiones PHP nativas con `session_write_close()` para evitar locks en SQLite
- Validación de permisos admin en cada endpoint protegido
- Protección contra desactivarse/eliminarse a sí mismo
- PDO con parámetros preparados (sin SQL injection)

## 🛠 Personalización

- **Subtítulo**: Desde el botón 🔒 del header, los admins pueden configurar el subtítulo que aparece junto a "Hazlog" en el header
- **Colores**: Variables CSS en `:root` al inicio de `style.css`
- **Tipos de actividad**: Modificar las opciones en `index.php` y la validación en `api.php`

## 📝 Licencia

MIT — Usalo como quieras.

---

<p align="center">
  Hecho por <a href="https://eduardocohen.com">Eduardo Cohen</a> en 🇦🇷 Posadas, Misiones
</p>
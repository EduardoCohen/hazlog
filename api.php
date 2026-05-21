<?php
/**
 * Hazlog - API Backend
 * Timeline de Actividades y Bitácora de Progreso
 * PHP 8+ / SQLite / Sesiones nativas
 * Optimizado para PHP built-in server (sin locks)
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

const DB_FILE  = __DIR__ . '/hazlog.db';

// ── SQLite (sin static — cada request abre y cierra) ───────────
function getDB(): PDO {
    $exists = file_exists(DB_FILE);
    $db = new PDO('sqlite:' . DB_FILE);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_TIMEOUT, 10);
    if (!$exists) {
        $db->exec("
            CREATE TABLE IF NOT EXISTS actividades (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                titulo TEXT NOT NULL,
                descripcion TEXT DEFAULT '',
                tipo TEXT NOT NULL DEFAULT 'Tarea',
                estado TEXT DEFAULT 'pendiente' CHECK(estado IN ('pendiente','ok','nook')),
                creado_en DATETIME DEFAULT (datetime('now','localtime')),
                actualizado_en DATETIME DEFAULT (datetime('now','localtime'))
            )
        ");
        ensureUsersTable($db);
        ensureConfigTable($db);
    } else {
        migrateDB($db);
    }
    ensureUsersTable($db);
    ensureConfigTable($db);
    return $db;
}

function migrateDB(PDO $db): void {
    $sql = $db->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='actividades'")->fetchColumn();
    if ($sql && str_contains($sql, "CHECK(tipo IN")) {
        $db->exec("ALTER TABLE actividades RENAME TO actividades_old");
        $db->exec("
            CREATE TABLE actividades (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                titulo TEXT NOT NULL,
                descripcion TEXT DEFAULT '',
                tipo TEXT NOT NULL DEFAULT 'Tarea',
                estado TEXT DEFAULT 'pendiente' CHECK(estado IN ('pendiente','ok','nook')),
                creado_en DATETIME DEFAULT (datetime('now','localtime')),
                actualizado_en DATETIME DEFAULT (datetime('now','localtime'))
            )
        ");
        $db->exec("INSERT INTO actividades (id,titulo,descripcion,tipo,estado,creado_en,actualizado_en) SELECT id,titulo,descripcion,tipo,estado,creado_en,actualizado_en FROM actividades_old");
        $db->exec("DROP TABLE actividades_old");
    }
}

// ── Tabla de configuración ──────────────────────────────────────
function ensureConfigTable(PDO $db): void {
    $db->exec("
        CREATE TABLE IF NOT EXISTS config (
            clave TEXT PRIMARY KEY,
            valor TEXT DEFAULT ''
        )
    ");
    // Valor por defecto
    $stmt = $db->prepare("INSERT OR IGNORE INTO config (clave, valor) VALUES ('subtitulo', '')");
    $stmt->execute();
    $stmt = null;
}
function ensureUsersTable(PDO $db): void {
    $tableExists = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name='usuarios'")->fetch();
    if (!$tableExists) {
        $db->exec("
            CREATE TABLE usuarios (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT UNIQUE NOT NULL,
                password TEXT NOT NULL,
                rol TEXT DEFAULT 'usuario' CHECK(rol IN ('admin','usuario')),
                activo INTEGER DEFAULT 1,
                creado_en DATETIME DEFAULT (datetime('now','localtime'))
            )
        ");
        // Insertar admin por defecto
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO usuarios (username, password, rol) VALUES (:u, :p, 'admin')");
        $stmt->execute([':u' => 'admin', ':p' => $hash]);
        $stmt = null;
    }
    $db = null;
}

// ── Helpers ────────────────────────────────────────────────────
function jsonResponse(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function isAuthenticated(): bool {
    return !empty($_SESSION['hazlog_auth']);
}

function isAdmin(): bool {
    return isset($_SESSION['hazlog_rol']) && $_SESSION['hazlog_rol'] === 'admin';
}

// ── Router ─────────────────────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── Públicos (no necesitan sesión) ─────────────────────────────

if ($action === 'check_auth') {
    session_start();
    $auth = isAuthenticated();
    $rol = $_SESSION['hazlog_rol'] ?? null;
    session_write_close();
    jsonResponse(['authenticated' => $auth, 'rol' => $rol, 'user' => $_SESSION['hazlog_user'] ?? null]);
}

if ($action === 'login' && $method === 'POST') {
    session_start();
    $user = trim($_POST['username'] ?? '');
    $pass = trim($_POST['password'] ?? '');

    // Buscar en tabla usuarios
    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, password, rol, activo FROM usuarios WHERE username = :u");
    $stmt->execute([':u' => $user]);
    $usuario = $stmt->fetch();
    $stmt = null;
    $db = null;

    if ($usuario && (int)$usuario['activo'] === 1 && password_verify($pass, $usuario['password'])) {
        $_SESSION['hazlog_auth']    = true;
        $_SESSION['hazlog_user']    = $usuario['username'];
        $_SESSION['hazlog_rol']     = $usuario['rol'];
        $_SESSION['hazlog_user_id'] = $usuario['id'];
        session_write_close();
        jsonResponse(['success' => true, 'rol' => $usuario['rol'], 'user' => $usuario['username']]);
    }

    session_write_close();
    jsonResponse(['error' => 'Credenciales incorrectas'], 401);
}

if ($action === 'logout') {
    session_start();
    session_destroy();
    jsonResponse(['success' => true]);
}

// ── Protegidos ─────────────────────────────────────────────────
session_start();
if (!isAuthenticated()) {
    session_write_close();
    jsonResponse(['error' => 'No autorizado'], 401);
}
session_write_close();

// ── DB Operations ─────────────────────────────────────────────

// Listar actividades
if ($method === 'GET' && $action === 'list') {
    $db = getDB();
    $tipo   = $_GET['tipo']   ?? '';
    $estado = $_GET['estado'] ?? '';

    $sql    = "SELECT * FROM actividades WHERE 1=1";
    $params = [];

    if ($tipo !== '') {
        $sql .= " AND tipo = :tipo";
        $params[':tipo'] = $tipo;
    }
    if ($estado !== '') {
        $sql .= " AND estado = :estado";
        $params[':estado'] = $estado;
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $stmt = null;
    $db = null;

    jsonResponse(['success' => true, 'data' => $rows]);
}

// Crear actividad
if ($method === 'POST' && $action === 'create') {
    requireAdmin();
    $db = getDB();
    $titulo      = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $tipo        = trim($_POST['tipo'] ?? '');

    if ($titulo === '') {
        $db = null;
        jsonResponse(['error' => 'El título es obligatorio'], 422);
    }
    if (!in_array($tipo, ['Tarea', 'Resultado', 'Consulta', 'Accion', 'Informacion'], true)) {
        $db = null;
        jsonResponse(['error' => 'Tipo de entrada inválido'], 422);
    }

    $stmt = $db->prepare("
        INSERT INTO actividades (titulo, descripcion, tipo)
        VALUES (:titulo, :descripcion, :tipo)
    ");
    $stmt->execute([
        ':titulo'      => $titulo,
        ':descripcion' => $descripcion,
        ':tipo'        => $tipo,
    ]);

    $id = (int)$db->lastInsertId();
    $stmt = null;
    $db = null;

    jsonResponse(['success' => true, 'id' => $id]);
}

// Actualizar estado
if ($method === 'POST' && $action === 'update_status') {
    requireAdmin();
    $db = getDB();
    $id     = (int)($_POST['id'] ?? 0);
    $estado = trim($_POST['estado'] ?? '');

    if ($id <= 0) {
        $db = null;
        jsonResponse(['error' => 'ID inválido'], 422);
    }
    if (!in_array($estado, ['pendiente', 'ok', 'nook'], true)) {
        $db = null;
        jsonResponse(['error' => 'Estado inválido'], 422);
    }

    $stmt = $db->prepare("
        UPDATE actividades
        SET estado = :estado, actualizado_en = datetime('now','localtime')
        WHERE id = :id
    ");
    $stmt->execute([':estado' => $estado, ':id' => $id]);
    $stmt = null;
    $db = null;

    jsonResponse(['success' => true]);
}

// Eliminar actividad
if ($method === 'POST' && $action === 'delete') {
    requireAdmin();
    $db = getDB();
    $id = (int)($_POST['id'] ?? 0);
    if ($id <= 0) {
        $db = null;
        jsonResponse(['error' => 'ID inválido'], 422);
    }

    $stmt = $db->prepare("DELETE FROM actividades WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $stmt = null;
    $db = null;

    jsonResponse(['success' => true]);
}

// ═══════════════════════════════════════════════════════════════
// ── CONFIGURACIÓN ─────────────────────────────────────────────
// ═══════════════════════════════════════════════════════════════

// Obtener subtítulo (público, para el header)
if ($method === 'GET' && $action === 'get_subtitulo') {
    $db = getDB();
    $stmt = $db->prepare("SELECT valor FROM config WHERE clave = 'subtitulo'");
    $stmt->execute();
    $row = $stmt->fetch();
    $stmt = null;
    $db = null;
    jsonResponse(['success' => true, 'subtitulo' => $row['valor'] ?? '']);
}

// Guardar subtítulo (solo admin)
if ($method === 'POST' && $action === 'set_subtitulo') {
    requireAdmin();
    $db = getDB();
    $subtitulo = trim($_POST['subtitulo'] ?? '');
    $stmt = $db->prepare("UPDATE config SET valor = :v WHERE clave = 'subtitulo'");
    $stmt->execute([':v' => $subtitulo]);
    $stmt = null;
    $db = null;
    jsonResponse(['success' => true]);
}

// ═══════════════════════════════════════════════════════════════
// ── USUARIOS ──────────────────────────────────────────────────
// ═══════════════════════════════════════════════════════════════

// Verificar admin helper
function requireAdmin(): void {
    if (!isAdmin()) {
        jsonResponse(['error' => 'Se requieren permisos de administrador'], 403);
    }
}

// Cambiar contraseña propio usuario
if ($method === 'POST' && $action === 'change_password') {
    $db = getDB();
    $currentPass = trim($_POST['password_actual'] ?? '');
    $newPass     = trim($_POST['password_nueva'] ?? '');
    $userId      = $_SESSION['hazlog_user_id'] ?? 0;

    if ($currentPass === '' || $newPass === '') {
        $db = null;
        jsonResponse(['error' => 'Completá ambos campos'], 422);
    }
    if (strlen($newPass) < 4) {
        $db = null;
        jsonResponse(['error' => 'La contraseña debe tener al menos 4 caracteres'], 422);
    }

    // Verificar password actual
    $stmt = $db->prepare("SELECT password FROM usuarios WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();
    $stmt = null;

    if (!$user || !password_verify($currentPass, $user['password'])) {
        $db = null;
        jsonResponse(['error' => 'Contraseña actual incorrecta'], 401);
    }

    // Actualizar
    $newHash = password_hash($newPass, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE usuarios SET password = :p WHERE id = :id");
    $stmt->execute([':p' => $newHash, ':id' => $userId]);
    $stmt = null;
    $db = null;

    jsonResponse(['success' => true]);
}

// Listar usuarios (solo admin)
if ($method === 'GET' && $action === 'list_users') {
    requireAdmin();
    $db = getDB();
    $stmt = $db->query("SELECT id, username, rol, activo, creado_en FROM usuarios ORDER BY id ASC");
    $rows = $stmt->fetchAll();
    $stmt = null;
    $db = null;
    jsonResponse(['success' => true, 'data' => $rows]);
}

// Crear usuario (solo admin)
if ($method === 'POST' && $action === 'create_user') {
    requireAdmin();
    $db = getDB();
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $rol      = trim($_POST['rol'] ?? 'usuario');

    if ($username === '' || $password === '') {
        $db = null;
        jsonResponse(['error' => 'Usuario y contraseña son obligatorios'], 422);
    }
    if (strlen($username) < 3) {
        $db = null;
        jsonResponse(['error' => 'El usuario debe tener al menos 3 caracteres'], 422);
    }
    if (strlen($password) < 4) {
        $db = null;
        jsonResponse(['error' => 'La contraseña debe tener al menos 4 caracteres'], 422);
    }
    if (!in_array($rol, ['admin', 'usuario'], true)) {
        $db = null;
        jsonResponse(['error' => 'Rol inválido'], 422);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $stmt = $db->prepare("INSERT INTO usuarios (username, password, rol) VALUES (:u, :p, :r)");
        $stmt->execute([':u' => $username, ':p' => $hash, ':r' => $rol]);
        $id = (int)$db->lastInsertId();
        $stmt = null;
        $db = null;
        jsonResponse(['success' => true, 'id' => $id]);
    } catch (PDOException $e) {
        $db = null;
        if (str_contains($e->getMessage(), 'UNIQUE')) {
            jsonResponse(['error' => 'El nombre de usuario ya existe'], 409);
        }
        jsonResponse(['error' => 'Error al crear usuario'], 500);
    }
}

// Actualizar usuario (solo admin)
if ($method === 'POST' && $action === 'update_user') {
    requireAdmin();
    $db = getDB();
    $id       = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $rol      = trim($_POST['rol'] ?? 'usuario');
    $activo   = (int)($_POST['activo'] ?? 1);

    if ($id <= 0) {
        $db = null;
        jsonResponse(['error' => 'ID inválido'], 422);
    }
    if ($username === '') {
        $db = null;
        jsonResponse(['error' => 'El usuario es obligatorio'], 422);
    }
    if (!in_array($rol, ['admin', 'usuario'], true)) {
        $db = null;
        jsonResponse(['error' => 'Rol inválido'], 422);
    }

    // No permitir desactivar al propio admin
    if ($id === ($_SESSION['hazlog_user_id'] ?? 0) && $activo === 0) {
        $db = null;
        jsonResponse(['error' => 'No podés desactivar tu propia cuenta'], 422);
    }

    try {
        $stmt = $db->prepare("UPDATE usuarios SET username = :u, rol = :r, activo = :a WHERE id = :id");
        $stmt->execute([':u' => $username, ':r' => $rol, ':a' => $activo, ':id' => $id]);
        $stmt = null;
        $db = null;
        jsonResponse(['success' => true]);
    } catch (PDOException $e) {
        $db = null;
        if (str_contains($e->getMessage(), 'UNIQUE')) {
            jsonResponse(['error' => 'El nombre de usuario ya existe'], 409);
        }
        jsonResponse(['error' => 'Error al actualizar usuario'], 500);
    }
}

// Eliminar usuario (solo admin)
if ($method === 'POST' && $action === 'delete_user') {
    requireAdmin();
    $db = getDB();
    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        $db = null;
        jsonResponse(['error' => 'ID inválido'], 422);
    }

    // No permitir borrarse a sí mismo
    if ($id === ($_SESSION['hazlog_user_id'] ?? 0)) {
        $db = null;
        jsonResponse(['error' => 'No podés eliminar tu propia cuenta'], 422);
    }

    $stmt = $db->prepare("DELETE FROM usuarios WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $stmt = null;
    $db = null;

    jsonResponse(['success' => true]);
}

// Resetear contraseña de usuario (solo admin)
if ($method === 'POST' && $action === 'reset_password') {
    requireAdmin();
    $db       = getDB();
    $id       = (int)($_POST['id'] ?? 0);
    $newPass  = trim($_POST['nueva_password'] ?? '');

    if ($id <= 0) {
        $db = null;
        jsonResponse(['error' => 'ID inválido'], 422);
    }
    if (strlen($newPass) < 4) {
        $db = null;
        jsonResponse(['error' => 'La contraseña debe tener al menos 4 caracteres'], 422);
    }

    $hash = password_hash($newPass, PASSWORD_DEFAULT);
    $stmt = $db->prepare("UPDATE usuarios SET password = :p WHERE id = :id");
    $stmt->execute([':p' => $hash, ':id' => $id]);
    $stmt = null;
    $db = null;

    jsonResponse(['success' => true]);
}

jsonResponse(['error' => 'Acción no reconocida'], 400);

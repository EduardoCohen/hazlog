<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hazlog — Timeline de Actividades</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ═══════════ LOGIN ═══════════ -->
<div id="login-screen" class="login-overlay">
    <div class="login-box">
        <div class="login-logo">📋</div>
        <h1>Hazlog</h1>
        <p class="login-sub">Bitácora de Progreso</p>
        <form id="login-form">
            <div class="form-group">
                <input type="text" id="login-user" placeholder="Usuario" autocomplete="username" required>
            </div>
            <div class="form-group">
                <input type="password" id="login-pass" placeholder="Contraseña" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Ingresar</button>
            <p id="login-error" class="error-msg"></p>
        </form>
    </div>
</div>

<!-- ═══════════ APP ═══════════ -->
<div id="app" class="hidden">

    <!-- Header -->
    <header class="topbar">
        <div class="topbar-left">
            <span class="topbar-logo">📋</span>
            <h1 class="topbar-title">Hazlog<span id="topbar-subtitulo" class="topbar-subtitulo"></span></h1>
        </div>
        <div class="topbar-right">
            <span class="user-badge" id="user-badge">👤 Usuario</span>
            <button id="btn-change-pass" class="btn btn-sm btn-outline" title="Cambiar contraseña">🔒</button>
            <button id="btn-admin-users" class="btn btn-sm btn-outline hidden" title="Administrar usuarios">👥</button>
            <button id="btn-logout" class="btn btn-sm btn-outline" title="Cerrar sesión">Salir</button>
        </div>
    </header>

    <main class="container">

        <!-- Formulario de carga -->
        <section class="card form-card">
            <h2 class="section-title">Nueva Entrada</h2>
            <form id="form-actividad">
                <div class="form-row">
                    <div class="form-group">
                        <label for="inp-titulo">Título</label>
                        <input type="text" id="inp-titulo" name="titulo" placeholder="¿Qué hiciste?" required>
                    </div>
                    <div class="form-group">
                        <label for="inp-tipo">Tipo</label>
                        <select id="inp-tipo" name="tipo" required>
                            <option value="">— Seleccionar —</option>
                            <option value="Tarea">🔵 Tarea</option>
                            <option value="Resultado">🟢 Resultado</option>
                            <option value="Consulta">🟡 Consulta</option>
                            <option value="Accion">🟠 Acción</option>
                            <option value="Informacion">🟣 Información</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="inp-desc">Descripción</label>
                    <textarea id="inp-desc" name="descripcion" rows="3" placeholder="Detalles, notas, contexto..."></textarea>
                </div>
                <button type="submit" class="btn btn-primary">
                    <span class="btn-icon">＋</span> Agregar al Timeline
                </button>
            </form>
        </section>

        <!-- Filtros -->
        <section class="filters-bar">
            <div class="filter-group">
                <span class="filter-label">Tipo:</span>
                <button class="filter-btn active" data-filter="tipo" data-value="">Todos</button>
                <button class="filter-btn" data-filter="tipo" data-value="Tarea">🔵 Tarea</button>
                <button class="filter-btn" data-filter="tipo" data-value="Resultado">🟢 Resultado</button>
                <button class="filter-btn" data-filter="tipo" data-value="Consulta">🟡 Consulta</button>
                <button class="filter-btn" data-filter="tipo" data-value="Accion">🟠 Acción</button>
                <button class="filter-btn" data-filter="tipo" data-value="Informacion">🟣 Información</button>
            </div>
            <div class="filter-group">
                <span class="filter-label">Estado:</span>
                <button class="filter-btn active" data-filter="estado" data-value="">Todos</button>
                <button class="filter-btn" data-filter="estado" data-value="pendiente">⏳ Pendiente</button>
                <button class="filter-btn" data-filter="estado" data-value="ok">✅ OK</button>
                <button class="filter-btn" data-filter="estado" data-value="nook">❌ No OK</button>
            </div>
        </section>

        <!-- Timeline -->
        <section id="timeline" class="timeline">
            <!-- Las tarjetas se inyectan por JS -->
        </section>

        <div id="empty-state" class="empty-state hidden">
            <div class="empty-icon">📭</div>
            <p>No hay actividades para mostrar.</p>
        </div>

    </main>

</div>

<!-- ═══════════ FOOTER GLOBAL ═══════════ -->
<footer class="footer">
    &copy; <?= date('Y') ?> Hazlog v1.0 &mdash; <a href="https://eduardocohen.com" target="_blank" rel="noopener noreferrer">Eduardo Cohen</a>
</footer>

<!-- ═══════════ MODAL CONFIGURACIÓN ═══════════ -->
<div id="modal-pass" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3>🔒 Configuración</h3>
            <button class="modal-close" data-close="modal-pass">✕</button>
        </div>

        <!-- Sección Subtítulo (solo admin) -->
        <div id="modal-section-subtitulo" class="modal-section hidden">
            <h4 class="modal-section-title">Título de la aplicación</h4>
            <form id="form-subtitulo">
                <div class="form-group">
                    <label for="inp-subtitulo">Subtítulo (se muestra junto a "Hazlog" en el header)</label>
                    <input type="text" id="inp-subtitulo" name="subtitulo" placeholder="Ej: Proyecto Alpha" maxlength="60">
                </div>
                <p id="subtitulo-status" class="status-msg"></p>
                <div class="modal-actions">
                    <button type="submit" class="btn btn-primary btn-sm">💾 Guardar Título</button>
                </div>
            </form>
        </div>

        <hr class="modal-divider">

        <!-- Sección Contraseña -->
        <div class="modal-section">
            <h4 class="modal-section-title">Cambiar contraseña</h4>
            <form id="form-change-pass">
                <div class="form-group">
                    <label for="pass-actual">Contraseña actual</label>
                    <input type="password" id="pass-actual" required autocomplete="current-password">
                </div>
                <div class="form-group">
                    <label for="pass-nueva">Nueva contraseña</label>
                    <input type="password" id="pass-nueva" required minlength="4" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="pass-confirm">Confirmar nueva contraseña</label>
                    <input type="password" id="pass-confirm" required minlength="4" autocomplete="new-password">
                </div>
                <p id="pass-error" class="error-msg"></p>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" data-close="modal-pass">Cerrar</button>
                    <button type="submit" class="btn btn-primary btn-sm">🔒 Cambiar Contraseña</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ═══════════ MODAL ADMIN USUARIOS ═══════════ -->
<div id="modal-users" class="modal-overlay hidden">
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <h3>👥 Administrar Usuarios</h3>
            <button class="modal-close" data-close="modal-users">✕</button>
        </div>

        <!-- Formulario nuevo usuario -->
        <div class="card" style="margin-bottom:1rem">
            <h4 class="section-title" style="font-size:.95rem">Nuevo Usuario</h4>
            <form id="form-new-user">
                <div class="form-row">
                    <div class="form-group">
                        <label for="new-username">Usuario</label>
                        <input type="text" id="new-username" required minlength="3" placeholder="mín. 3 caracteres">
                    </div>
                    <div class="form-group">
                        <label for="new-user-pass">Contraseña</label>
                        <input type="password" id="new-user-pass" required minlength="4" placeholder="mín. 4 caracteres">
                    </div>
                    <div class="form-group">
                        <label for="new-user-rol">Rol</label>
                        <select id="new-user-rol">
                            <option value="usuario">Usuario</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">＋ Crear Usuario</button>
            </form>
        </div>

        <!-- Tabla de usuarios -->
        <div class="table-wrapper">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Usuario</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Creado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody id="users-tbody">
                    <!-- Inyectado por JS -->
                </tbody>
            </table>
        </div>

        <div class="modal-actions" style="margin-top:1rem">
            <button type="button" class="btn btn-outline" data-close="modal-users">Cerrar</button>
        </div>
    </div>
</div>

<!-- ═══════════ MODAL EDITAR USUARIO ═══════════ -->
<div id="modal-edit-user" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3>✏️ Editar Usuario</h3>
            <button class="modal-close" data-close="modal-edit-user">✕</button>
        </div>
        <form id="form-edit-user">
            <input type="hidden" id="edit-user-id">
            <div class="form-group">
                <label for="edit-username">Usuario</label>
                <input type="text" id="edit-username" required minlength="3">
            </div>
            <div class="form-group">
                <label for="edit-rol">Rol</label>
                <select id="edit-rol">
                    <option value="usuario">Usuario</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label for="edit-activo">Estado</label>
                <select id="edit-activo">
                    <option value="1">Activo</option>
                    <option value="0">Inactivo</option>
                </select>
            </div>
            <p id="edit-user-error" class="error-msg"></p>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close="modal-edit-user">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════ MODAL RESET PASSWORD ═══════════ -->
<div id="modal-reset-pass" class="modal-overlay hidden">
    <div class="modal-box">
        <div class="modal-header">
            <h3>🔑 Resetear Contraseña</h3>
            <button class="modal-close" data-close="modal-reset-pass">✕</button>
        </div>
        <form id="form-reset-pass">
            <input type="hidden" id="reset-user-id">
            <p class="modal-info" id="reset-pass-info"></p>
            <div class="form-group">
                <label for="reset-nueva-pass">Nueva contraseña</label>
                <input type="password" id="reset-nueva-pass" required minlength="4" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="reset-confirm-pass">Confirmar contraseña</label>
                <input type="password" id="reset-confirm-pass" required minlength="4" autocomplete="new-password">
            </div>
            <p id="reset-pass-error" class="error-msg"></p>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close="modal-reset-pass">Cancelar</button>
                <button type="submit" class="btn btn-primary">Resetear</button>
            </div>
        </form>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>

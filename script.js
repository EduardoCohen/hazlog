/**
 * Hazlog — Lógica Frontend
 * Interacciones, filtros, Fetch API, Admin de Usuarios
 */

(function () {
    'use strict';

    // ── Estado ────────────────────────────────────
    const state = {
        filterTipo: '',
        filterEstado: '',
        isAdmin: false,
        username: '',
    };

    // ── Referencias DOM ──────────────────────────
    const $ = (sel) => document.querySelector(sel);
    const loginScreen  = $('#login-screen');
    const appScreen    = $('#app');
    const loginForm    = $('#login-form');
    const loginError   = $('#login-error');
    const btnLogout    = $('#btn-logout');
    const btnChangePass = $('#btn-change-pass');
    const btnAdminUsers = $('#btn-admin-users');
    const userBadge    = $('#user-badge');
    const formAct      = $('#form-actividad');
    const timeline     = $('#timeline');
    const emptyState   = $('#empty-state');

    // ── Helpers ──────────────────────────────────
    function showToast(msg, type = 'success') {
        const t = document.createElement('div');
        t.className = `toast ${type}`;
        t.textContent = msg;
        document.body.appendChild(t);
        setTimeout(() => t.remove(), 2800);
    }

    async function api(url, options = {}) {
        const opts = {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            ...options,
        };
        const res = await fetch(url, opts);
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || `HTTP ${res.status}`);
        return data;
    }

    // ── Modals ───────────────────────────────────
    function openModal(id) {
        $(`#${id}`).classList.remove('hidden');
    }
    function closeModal(id) {
        $(`#${id}`).classList.add('hidden');
    }

    document.querySelectorAll('[data-close]').forEach(el => {
        el.addEventListener('click', () => closeModal(el.dataset.close));
    });

    // Cerrar modal con click fuera
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.classList.add('hidden');
        });
    });

    // ── Subtítulo ─────────────────────────────────
    async function loadSubtitulo() {
        try {
            const r = await api('api.php?action=get_subtitulo');
            const el = $('#topbar-subtitulo');
            if (el) el.textContent = r.subtitulo || '';
        } catch { /* ignore */ }
    }

    async function saveSubtitulo(texto) {
        try {
            const fd = new FormData();
            fd.append('action', 'set_subtitulo');
            fd.append('subtitulo', texto);
            await api('api.php', { method: 'POST', body: fd });
            const el = $('#topbar-subtitulo');
            if (el) el.textContent = texto;
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    // ── Auth ─────────────────────────────────────
    async function checkAuth() {
        try {
            const r = await api('api.php?action=check_auth');
            if (r.authenticated) {
                state.isAdmin = (r.rol === 'admin');
                state.username = r.user || 'Usuario';
                showApp();
            } else {
                showLogin();
            }
        } catch {
            showLogin();
        }
    }

    function showLogin() {
        loginScreen.classList.remove('hidden');
        appScreen.classList.add('hidden');
    }

    function showApp() {
        loginScreen.classList.add('hidden');
        appScreen.classList.remove('hidden');
        userBadge.textContent = `👤 ${state.username}`;
        if (state.isAdmin) {
            btnAdminUsers.classList.remove('hidden');
            formAct.classList.remove('hidden');
        } else {
            btnAdminUsers.classList.add('hidden');
            formAct.classList.add('hidden');
        }
        loadActivities();
        loadSubtitulo();
    }

    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        loginError.textContent = '';
        const user = $('#login-user').value.trim();
        const pass = $('#login-pass').value.trim();
        try {
            const fd = new FormData();
            fd.append('action', 'login');
            fd.append('username', user);
            fd.append('password', pass);
            const r = await api('api.php', { method: 'POST', body: fd });
            state.isAdmin = (r.rol === 'admin');
            state.username = r.user || 'Usuario';
            showApp();
        } catch (err) {
            loginError.textContent = err.message;
        }
    });

    btnLogout.addEventListener('click', async () => {
        try {
            await api('api.php?action=logout');
        } catch { /* ignore */ }
        state.isAdmin = false;
        showLogin();
    });

    // ── CRUD Actividades ─────────────────────────
    async function loadActivities() {
        timeline.innerHTML = '';
        try {
            const params = new URLSearchParams({ action: 'list' });
            if (state.filterTipo)   params.set('tipo', state.filterTipo);
            if (state.filterEstado) params.set('estado', state.filterEstado);

            const r = await api(`api.php?${params}`);
            const items = r.data || [];

            if (items.length === 0) {
                emptyState.classList.remove('hidden');
                return;
            }
            emptyState.classList.add('hidden');

            items.forEach(item => timeline.appendChild(buildCard(item, state.isAdmin)));
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    function buildCard(item, isAdmin) {
        const card = document.createElement('div');
        const tipoClass   = tipoSlug(item.tipo);
        const estadoClass = `estado-${item.estado}`;
        card.className = `activity-card ${tipoClass} ${estadoClass}`;
        card.dataset.id = item.id;

        const date = formatDate(item.creado_en);
        const desc = escapeHtml(item.descripcion || '');
        const actionsHtml = isAdmin ? `
            <div class="card-actions">
                <span class="status-label">Estado:</span>
                <button class="btn-pend ${item.estado === 'pendiente' ? 'active' : ''}"
                        data-action="set-status" data-estado="pendiente">⏳ Pendiente</button>
                <button class="btn-ok ${item.estado === 'ok' ? 'active' : ''}"
                        data-action="set-status" data-estado="ok">✅ OK</button>
                <button class="btn-nook ${item.estado === 'nook' ? 'active' : ''}"
                        data-action="set-status" data-estado="nook">❌ No OK</button>
                <button class="btn-delete" data-action="delete" title="Eliminar">🗑️</button>
            </div>
        ` : '';

        card.innerHTML = `
            <div class="card-header">
                <span class="card-title">${escapeHtml(item.titulo)}</span>
                <div class="card-meta">
                    <span class="card-badge badge-${tipoClass}">${item.tipo}</span>
                    <span class="card-date">${date}</span>
                </div>
            </div>
            ${desc ? `<div class="card-desc">${desc}</div>` : ''}
            ${actionsHtml}
        `;

        return card;
    }

    formAct.addEventListener('submit', async (e) => {
        e.preventDefault();
        const data = new URLSearchParams(new FormData(formAct));
        data.append('action', 'create');
        try {
            await api('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: data.toString(),
            });
            formAct.reset();
            showToast('Entrada agregada');
            setTimeout(loadActivities, 150);
        } catch (err) {
            showToast(err.message, 'error');
        }
    });

    timeline.addEventListener('click', async (e) => {
        const btn = e.target.closest('button');
        if (!btn) return;

        const card = btn.closest('.activity-card');
        const id = card?.dataset.id;
        if (!id) return;

        const action = btn.dataset.action;

        if (action === 'set-status') {
            const estado = btn.dataset.estado;
            try {
                const data = new URLSearchParams();
                data.append('action', 'update_status');
                data.append('id', id);
                data.append('estado', estado);
                await api('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: data.toString(),
                });
                setTimeout(loadActivities, 100);
            } catch (err) {
                showToast(err.message, 'error');
            }
        }

        if (action === 'delete') {
            if (!confirm('¿Eliminar esta entrada?')) return;
            try {
                const data = new URLSearchParams();
                data.append('action', 'delete');
                data.append('id', id);
                await api('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: data.toString(),
                });
                showToast('Entrada eliminada');
                setTimeout(loadActivities, 100);
            } catch (err) {
                showToast(err.message, 'error');
            }
        }
    });

    // ── Filtros ──────────────────────────────────
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.filter;
            const value  = btn.dataset.value;

            document.querySelectorAll(`.filter-btn[data-filter="${filter}"]`)
                .forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            if (filter === 'tipo')   state.filterTipo   = value;
            if (filter === 'estado') state.filterEstado = value;

            loadActivities();
        });
    });

    // ═══════════════════════════════════════════════
    // ── CAMBIAR CONTRASEÑA ───────────────────────
    // ═══════════════════════════════════════════════

    btnChangePass.addEventListener('click', async () => {
        $('#pass-error').textContent = '';
        $('#subtitulo-status').textContent = '';
        $('#form-change-pass').reset();
        // Mostrar sección de subtítulo solo si es admin
        const subtituloSection = $('#modal-section-subtitulo');
        if (state.isAdmin) {
            subtituloSection.classList.remove('hidden');
            // Cargar subtítulo actual
            try {
                const r = await api('api.php?action=get_subtitulo');
                $('#inp-subtitulo').value = r.subtitulo || '';
            } catch { /* ignore */ }
        } else {
            subtituloSection.classList.add('hidden');
        }
        openModal('modal-pass');
    });

    // Guardar subtítulo (formulario independiente)
    $('#form-subtitulo').addEventListener('submit', async (e) => {
        e.preventDefault();
        const subtitulo = $('#inp-subtitulo').value.trim();
        const statusEl  = $('#subtitulo-status');
        statusEl.textContent = '';
        statusEl.className = 'status-msg';
        try {
            await saveSubtitulo(subtitulo);
            statusEl.textContent = '✓ Guardado';
            statusEl.className = 'status-msg ok';
            setTimeout(() => { statusEl.textContent = ''; }, 2000);
        } catch (err) {
            statusEl.textContent = err.message;
            statusEl.className = 'status-msg error';
        }
    });

    // Cambiar contraseña (formulario independiente)
    $('#form-change-pass').addEventListener('submit', async (e) => {
        e.preventDefault();
        const actual   = $('#pass-actual').value.trim();
        const nueva    = $('#pass-nueva').value.trim();
        const confirm  = $('#pass-confirm').value.trim();
        const errEl    = $('#pass-error');

        errEl.textContent = '';

        if (nueva !== confirm) {
            errEl.textContent = 'Las contraseñas no coinciden';
            return;
        }

        try {
            const fd = new FormData();
            fd.append('action', 'change_password');
            fd.append('password_actual', actual);
            fd.append('password_nueva', nueva);
            await api('api.php', { method: 'POST', body: fd });
            closeModal('modal-pass');
            showToast('Contraseña cambiada correctamente');
        } catch (err) {
            errEl.textContent = err.message;
        }
    });

    // ═══════════════════════════════════════════════
    // ── ADMIN USUARIOS ───────────────────────────
    // ═══════════════════════════════════════════════

    btnAdminUsers.addEventListener('click', () => {
        $('#form-new-user').reset();
        loadUsers();
        openModal('modal-users');
    });

    async function loadUsers() {
        const tbody = $('#users-tbody');
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-dim);padding:2rem">Cargando...</td></tr>';
        try {
            const r = await api('api.php?action=list_users');
            const users = r.data || [];

            if (users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;color:var(--text-dim);padding:2rem">No hay usuarios</td></tr>';
                return;
            }

            tbody.innerHTML = '';
            users.forEach(u => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${u.id}</td>
                    <td><strong>${escapeHtml(u.username)}</strong></td>
                    <td><span class="role-badge role-${u.rol}">${u.rol === 'admin' ? '🛡️ Admin' : '👤 Usuario'}</span></td>
                    <td><span class="status-badge ${u.activo ? 'status-active' : 'status-inactive'}">${u.activo ? 'Activo' : 'Inactivo'}</span></td>
                    <td class="text-dim">${formatDate(u.creado_en)}</td>
                    <td class="user-actions">
                        <button class="btn btn-sm btn-outline" data-action="edit-user" data-id="${u.id}" title="Editar">✏️</button>
                        <button class="btn btn-sm btn-outline" data-action="reset-pass" data-id="${u.id}" data-user="${escapeHtml(u.username)}" title="Resetear contraseña">🔑</button>
                        <button class="btn btn-sm btn-delete" data-action="delete-user" data-id="${u.id}" title="Eliminar">🗑️</button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;color:var(--s-nook);padding:2rem">${err.message}</td></tr>`;
        }
    }

    // Crear usuario
    $('#form-new-user').addEventListener('submit', async (e) => {
        e.preventDefault();
        const username = $('#new-username').value.trim();
        const password = $('#new-user-pass').value.trim();
        const rol      = $('#new-user-rol').value;

        try {
            const fd = new FormData();
            fd.append('action', 'create_user');
            fd.append('username', username);
            fd.append('password', password);
            fd.append('rol', rol);
            await api('api.php', { method: 'POST', body: fd });
            $('#form-new-user').reset();
            showToast(`Usuario "${username}" creado`);
            loadUsers();
        } catch (err) {
            showToast(err.message, 'error');
        }
    });

    // Acciones en tabla de usuarios (delegación)
    $('#users-tbody').addEventListener('click', async (e) => {
        const btn = e.target.closest('button');
        if (!btn) return;

        const action = btn.dataset.action;
        const id     = parseInt(btn.dataset.id, 10);

        if (action === 'edit-user') {
            // Cargar datos del usuario
            try {
                const r = await api('api.php?action=list_users');
                const user = (r.data || []).find(u => u.id === id);
                if (!user) return;

                $('#edit-user-id').value   = user.id;
                $('#edit-username').value  = user.username;
                $('#edit-rol').value       = user.rol;
                $('#edit-activo').value    = user.activo;
                $('#edit-user-error').textContent = '';
                openModal('modal-edit-user');
            } catch (err) {
                showToast(err.message, 'error');
            }
        }

        if (action === 'reset-pass') {
            $('#reset-user-id').value = id;
            $('#reset-pass-info').textContent = `Nueva contraseña para: ${btn.dataset.user}`;
            $('#reset-pass-error').textContent = '';
            $('#form-reset-pass').reset();
            openModal('modal-reset-pass');
        }

        if (action === 'delete-user') {
            if (!confirm('¿Eliminar este usuario?')) return;
            try {
                const fd = new FormData();
                fd.append('action', 'delete_user');
                fd.append('id', id);
                await api('api.php', { method: 'POST', body: fd });
                showToast('Usuario eliminado');
                loadUsers();
            } catch (err) {
                showToast(err.message, 'error');
            }
        }
    });

    // Guardar edición de usuario
    $('#form-edit-user').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id       = $('#edit-user-id').value;
        const username = $('#edit-username').value.trim();
        const rol      = $('#edit-rol').value;
        const activo   = $('#edit-activo').value;

        try {
            const fd = new FormData();
            fd.append('action', 'update_user');
            fd.append('id', id);
            fd.append('username', username);
            fd.append('rol', rol);
            fd.append('activo', activo);
            await api('api.php', { method: 'POST', body: fd });
            closeModal('modal-edit-user');
            showToast('Usuario actualizado');
            loadUsers();
        } catch (err) {
            $('#edit-user-error').textContent = err.message;
        }
    });

    // Resetear contraseña
    $('#form-reset-pass').addEventListener('submit', async (e) => {
        e.preventDefault();
        const id      = $('#reset-user-id').value;
        const pass    = $('#reset-nueva-pass').value.trim();
        const confirm = $('#reset-confirm-pass').value.trim();
        const errEl   = $('#reset-pass-error');

        errEl.textContent = '';

        if (pass !== confirm) {
            errEl.textContent = 'Las contraseñas no coinciden';
            return;
        }

        try {
            const fd = new FormData();
            fd.append('action', 'reset_password');
            fd.append('id', id);
            fd.append('nueva_password', pass);
            await api('api.php', { method: 'POST', body: fd });
            closeModal('modal-reset-pass');
            showToast('Contraseña reseteada');
        } catch (err) {
            errEl.textContent = err.message;
        }
    });

    // ── Utilidades ───────────────────────────────
    function tipoSlug(tipo) {
        const map = { Tarea: 'tarea', Resultado: 'resultado', Consulta: 'consulta', Accion: 'accion', Informacion: 'informacion' };
        return map[tipo] || 'tarea';
    }

    function formatDate(str) {
        if (!str) return '';
        try {
            const d = new Date(str.replace(' ', 'T'));
            return d.toLocaleDateString('es-AR', {
                day: '2-digit', month: 'short', year: 'numeric',
                hour: '2-digit', minute: '2-digit'
            });
        } catch {
            return str;
        }
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // ── Init ─────────────────────────────────────
    checkAuth();

})();

@extends('layouts.app')

@section('title', 'Bases (AJAX)')

@section('content')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h2 mb-1">Bases - page unique AJAX</h1>
            <p class="text-secondary mb-0">
                Cette page demontre le systeme AJAX : creation, modification, suppression
                et recherche sans rechargement de page. Le CRUD classique reste disponible
                via le menu "Bases".
            </p>
        </div>
    </div>

    {{-- Conteneur d'alertes pilote par JS --}}
    <div id="ajax-alert" class="mb-3"></div>

    <div class="row g-4">
        {{-- ============================================================
             COLONNE GAUCHE : formulaire creation / edition
             ============================================================ --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3" id="form-title">Nouvelle base</h2>

                    <form id="base-form" novalidate>
                        <input type="hidden" name="id" id="base-id">

                        <div class="mb-3">
                            <label for="name" class="form-label">Nom</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                            <div class="invalid-feedback" data-error-for="name"></div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4" required></textarea>
                            <div class="invalid-feedback" data-error-for="description"></div>
                        </div>

                        <div class="mb-3">
                            <label for="user_id" class="form-label">Utilisateur</label>
                            <select class="form-select" id="user_id" name="user_id" required>
                                <option value="">-- choisir --</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback" data-error-for="user_id"></div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary" id="submit-btn">Creer</button>
                            <button type="button" class="btn btn-outline-secondary" id="reset-btn">Annuler</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Demo session : affichage / preference --}}
            <div class="card border-0 shadow-sm mt-4">
                <div class="card-body">
                    <h2 class="h6 mb-3">Preference d'affichage (session)</h2>
                    <div class="btn-group" role="group" aria-label="Mode d'affichage">
                        <button type="button" class="btn btn-outline-primary" data-view-mode="compact">Compact</button>
                        <button type="button" class="btn btn-outline-primary" data-view-mode="detail">Detaille</button>
                    </div>
                    <p class="small text-secondary mt-2 mb-0">
                        Mode actuel : <strong id="current-view-mode">-</strong>
                        (stocke en session via AJAX)
                    </p>
                </div>
            </div>
        </div>

        {{-- ============================================================
             COLONNE DROITE : recherche + tableau
             ============================================================ --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <input type="search" id="search-input" class="form-control" placeholder="Rechercher (nom, description)...">
                        </div>
                        <div class="col-md-6">
                            <select id="filter-user" class="form-select">
                                <option value="">Filtrer par utilisateur (tous)</option>
                                @foreach ($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Nom</th>
                                    <th class="d-none d-md-table-cell">Description</th>
                                    <th>Utilisateur</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="bases-tbody">
                                <tr><td colspan="5" class="text-center py-4 text-secondary">Chargement...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-secondary small">
                    Total : <strong id="stat-total">0</strong>
                </div>
            </div>
        </div>
    </div>

    {{-- ============================================================
         SCRIPT INLINE : pilotage de la page via window.Ajax
         ============================================================ --}}
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const $ = (sel) => document.querySelector(sel);
        const tbody       = $('#bases-tbody');
        const form        = $('#base-form');
        const idField     = $('#base-id');
        const submitBtn   = $('#submit-btn');
        const resetBtn    = $('#reset-btn');
        const formTitle   = $('#form-title');
        const searchInput = $('#search-input');
        const filterUser  = $('#filter-user');
        const alertBox    = $('#ajax-alert');

        let searchTimer = null;

        /* ---------------- Helpers UI ---------------- */
        function flash(type, message) {
            alertBox.innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>`;
        }

        function clearErrors() {
            form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            form.querySelectorAll('[data-error-for]').forEach(el => el.textContent = '');
        }

        function showErrors(errors) {
            clearErrors();
            Object.entries(errors || {}).forEach(([field, messages]) => {
                const input = form.querySelector(`[name="${field}"]`);
                const slot  = form.querySelector(`[data-error-for="${field}"]`);
                if (input) input.classList.add('is-invalid');
                if (slot)  slot.textContent = Array.isArray(messages) ? messages[0] : messages;
            });
        }

        function resetForm() {
            form.reset();
            idField.value = '';
            formTitle.textContent = 'Nouvelle base';
            submitBtn.textContent = 'Creer';
            clearErrors();
        }

        function escapeHtml(str) {
            return String(str ?? '').replace(/[&<>"']/g, c => ({
                '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;'
            }[c]));
        }

        function renderRows(bases) {
            if (!bases.length) {
                tbody.innerHTML = `<tr><td colspan="5" class="text-center py-4 text-secondary">Aucun resultat.</td></tr>`;
                return;
            }
            tbody.innerHTML = bases.map(b => `
                <tr data-id="${b.id}">
                    <td>${b.id}</td>
                    <td class="fw-semibold">${escapeHtml(b.name)}</td>
                    <td class="d-none d-md-table-cell">${escapeHtml((b.description || '').slice(0, 80))}</td>
                    <td>${escapeHtml(b.user?.name ?? 'Non defini')}</td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-secondary" data-action="edit">Modifier</button>
                        <button class="btn btn-sm btn-outline-danger"    data-action="delete">Supprimer</button>
                    </td>
                </tr>
            `).join('');
        }

        /* ---------------- Chargement de la liste ---------------- */
        async function loadBases() {
            const res = await Ajax.get('/ajax/bases', {
                q: searchInput.value,
                user_id: filterUser.value,
            });
            if (!res.ok) {
                flash('danger', res.message || 'Erreur de chargement.');
                return;
            }
            renderRows(res.data.bases);
            $('#stat-total').textContent = res.data.stats.total;
        }

        /* ---------------- Soumission formulaire ---------------- */
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            clearErrors();

            const payload = {
                name:        form.name.value,
                description: form.description.value,
                user_id:     form.user_id.value,
            };
            const id = idField.value;

            const res = id
                ? await Ajax.put(`/ajax/bases/${id}`, payload)
                : await Ajax.post('/ajax/bases', payload);

            if (!res.ok) {
                if (res.errors) showErrors(res.errors);
                flash('danger', res.message || 'Erreur.');
                return;
            }

            flash('success', res.message);
            resetForm();
            loadBases();
        });

        resetBtn.addEventListener('click', resetForm);

        /* ---------------- Actions sur les lignes ---------------- */
        tbody.addEventListener('click', async (e) => {
            const btn = e.target.closest('button[data-action]');
            if (!btn) return;
            const tr = btn.closest('tr');
            const id = tr.dataset.id;

            if (btn.dataset.action === 'delete') {
                if (!confirm('Supprimer cette base ?')) return;
                const res = await Ajax.delete(`/ajax/bases/${id}`);
                if (res.ok) {
                    flash('success', res.message);
                    loadBases();
                } else {
                    flash('danger', res.message || 'Erreur.');
                }
                return;
            }

            if (btn.dataset.action === 'edit') {
                // Recharger la liste pour avoir les donnees a jour, puis preremplir
                const res = await Ajax.get('/ajax/bases', { user_id: '', q: '' });
                if (!res.ok) return;
                const base = res.data.bases.find(b => String(b.id) === String(id));
                if (!base) return;
                idField.value     = base.id;
                form.name.value        = base.name;
                form.description.value = base.description;
                form.user_id.value     = base.user_id;
                formTitle.textContent  = `Modifier #${base.id}`;
                submitBtn.textContent  = 'Mettre a jour';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });

        /* ---------------- Recherche / filtre (debounce) ---------------- */
        const debouncedReload = () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(loadBases, 250);
        };
        searchInput.addEventListener('input', debouncedReload);
        filterUser.addEventListener('change', loadBases);

        /* ---------------- Demo session : preference d'affichage ---------------- */
        async function refreshViewMode() {
            const res = await Session.get('view_mode');
            const mode = res.ok ? (res.data.view_mode ?? 'compact') : 'compact';
            $('#current-view-mode').textContent = mode;
            document.querySelectorAll('[data-view-mode]').forEach(b => {
                b.classList.toggle('active', b.dataset.viewMode === mode);
            });
        }
        document.querySelectorAll('[data-view-mode]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const res = await Session.set('view_mode', btn.dataset.viewMode);
                if (res.ok) refreshViewMode();
            });
        });

        /* ---------------- Init ---------------- */
        loadBases();
        refreshViewMode();
    });
    </script>
@endsection

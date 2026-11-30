@extends('layouts.principal')
@section('title', 'Mi perfil · Propuesta')
@section('content')

    @include('components.header-admin')
    @include('components.nav-usuario')

    @php
        $profileUser = auth()->user();
        $profileName = $fullName ?: $profileUser->name;
        $profileUsername = $profileUser->username ?? explode('@', $profileUser->email)[0];
        $profilePositionRaw = $profileUser->position->name ?? 'Sin cargo';
        $profilePosition = preg_replace('/\blider\b/iu', 'Líder', $profilePositionRaw);
        $profileDistrictRaw = $profileUser->district->name ?? 'Sin distrito';
        $profileDistrictParts = preg_split('/\s*-\s*/u', $profileDistrictRaw, 2);
        $profileDistrict = count($profileDistrictParts) === 2
            ? mb_strtoupper(trim($profileDistrictParts[0]), 'UTF-8') . ' · ' . \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower(trim($profileDistrictParts[1])))
            : $profileDistrictRaw;
        $profilePhone = $profileUser->formattedPhone() ?? 'Sin teléfono registrado';
        $profilePhoneHref = $profileUser->phoneHref();
        $profileRegistrationDate = $profileUser->formatted_registration_date
            ?? optional($profileUser->created_at)->format('d/m/Y')
            ?? 'Sin registro';
        $profileRole = strtolower($profileUser->role->name ?? 'Usuario');
        $profileRoleLabel = match ($profileRole) {
            'admin', 'administrador' => 'Administrador',
            'coordinator', 'coordinador' => 'Coordinador',
            'operator', 'operador' => 'Operador',
            'invitado' => 'Invitado',
            default => ucfirst($profileRole),
        };
        $profileRoleClass = match ($profileRole) {
            'admin', 'administrador' => 'admin',
            'coordinator', 'coordinador' => 'coordinator',
            'operator', 'operador' => 'operator',
            'invitado' => 'guest',
            default => 'neutral',
        };
        $showProfileContactHelp = in_array($profileRole, [
            'coordinator', 'coordinador', 'operator', 'operador', 'guest', 'invitado',
        ], true);
    @endphp

    <div class="users-form-page profile-proposal-page px-4 sm:px-6 lg:px-10 pt-6 lg:pt-8 pb-8 lg:pb-10">
        <div class="profile-proposal-container">
            <x-ui.page-header
                title="Mi perfil"
                description="Consulta tu información personal y los datos de tu cuenta."
            />

            <article class="users-form-card profile-account-card profile-proposal-card">
                <header class="profile-proposal-overview">
                    <div class="profile-proposal-identity">
                    <div class="profile-avatar-control">
                        <div class="profile-avatar-frame">
                            @if($profileUser->profile_photo_path)
                                <img src="{{ asset('storage/' . $profileUser->profile_photo_path) }}" alt="Foto de perfil de {{ $profileName }}" class="profile-avatar" data-profile-avatar>
                            @else
                                <img src="{{ asset('images/default_pfp.svg.png') }}" alt="Avatar predeterminado de {{ $profileName }}" class="profile-avatar profile-avatar-placeholder" data-profile-avatar>
                            @endif
                        </div>

                        <button type="button" id="photoMenuBtn" class="profile-photo-button" title="Opciones de fotografía" aria-label="Opciones de fotografía" aria-haspopup="menu" aria-expanded="false" aria-controls="photoMenu">
                            <i class="fas fa-camera" aria-hidden="true"></i>
                        </button>

                        <div id="photoMenu" class="profile-photo-menu hidden" role="menu" aria-label="Acciones de fotografía">
                            <button type="button" id="uploadPhotoBtn" class="profile-photo-menu-item" role="menuitem">
                                <i class="fas fa-camera" aria-hidden="true"></i>
                                <span>Cambiar fotografía</span>
                            </button>
                            <button type="button" id="deletePhotoBtn" class="profile-photo-menu-item profile-photo-menu-item-danger {{ $profileUser->profile_photo_path ? '' : 'hidden' }}" role="menuitem">
                                <i class="fas fa-trash" aria-hidden="true"></i>
                                <span>Eliminar fotografía</span>
                            </button>
                        </div>

                        <input type="file" id="photoInput" accept="image/jpeg,image/png,image/jpg" class="hidden" aria-label="Seleccionar fotografía de perfil">
                    </div>

                    <div class="profile-proposal-copy">
                        <h2>{{ $profileName }}</h2>
                        <div class="profile-proposal-meta" aria-label="Resumen de la cuenta">
                            <span class="profile-proposal-username">{{ '@' . $profileUsername }}</span>
                            <span class="profile-proposal-meta-separator" aria-hidden="true"></span>
                            <span class="profile-role-badge app-category-tag app-category-tag--{{ $profileRoleClass }}">{{ $profileRoleLabel }}</span>
                        </div>
                    </div>
                    </div>

                    @if(in_array($profileRole, ['admin', 'administrador'], true))
                        <a href="{{ route('user.edit', ['user' => $profileUser, 'from' => 'profile']) }}" class="profile-manage-account-button profile-proposal-manage-button">
                            <i class="fas fa-user-cog" aria-hidden="true"></i>
                            Administrar esta cuenta
                        </a>
                    @endif
                </header>

            <div class="profile-proposal-details">
                <section class="profile-detail-group" aria-labelledby="proposal-personal-title">
                    <h2 id="proposal-personal-title" class="profile-detail-title">
                        <i class="far fa-user" aria-hidden="true"></i>
                        Información personal
                    </h2>
                    <dl class="profile-data-list">
                        <div class="profile-data-item">
                            <dt>Correo electrónico</dt>
                            <dd><a href="mailto:{{ $profileUser->email }}">{{ $profileUser->email }}</a></dd>
                        </div>
                        <div class="profile-data-item">
                            <dt>Teléfono</dt>
                            <dd class="profile-tabular">
                                @if($profilePhoneHref)
                                    <a href="tel:{{ $profilePhoneHref }}">{{ $profilePhone }}</a>
                                @else
                                    {{ $profilePhone }}
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>

                <section class="profile-detail-group" aria-labelledby="proposal-work-title">
                    <h2 id="proposal-work-title" class="profile-detail-title">
                        <i class="far fa-building" aria-hidden="true"></i>
                        Información laboral
                    </h2>
                    <dl class="profile-data-list">
                        <div class="profile-data-item">
                            <dt>Cargo</dt>
                            <dd>{{ $profilePosition }}</dd>
                        </div>
                        <div class="profile-data-item">
                            <dt>Distrito</dt>
                            <dd>{{ $profileDistrict }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="profile-detail-group" aria-labelledby="proposal-account-title">
                    <h2 id="proposal-account-title" class="profile-detail-title">
                        <i class="far fa-id-card" aria-hidden="true"></i>
                        Información de cuenta
                    </h2>
                    <dl class="profile-data-list">
                        <div class="profile-data-item">
                            <dt>Fecha de alta</dt>
                            <dd class="profile-tabular">{{ $profileRegistrationDate }}</dd>
                        </div>
                        <div class="profile-data-item">
                            <dt>{{ $profileSessionState === 'online' ? 'Estado de sesión' : 'Última sesión' }}</dt>
                            <dd>
                                @if($profileSessionDatetime)
                                    <time class="dt-session-badge profile-proposal-session is-{{ $profileSessionState }}" datetime="{{ $profileSessionDatetime }}" title="{{ $profileSessionTitle }}">{{ $profileSessionLabel }}</time>
                                @else
                                    <span class="dt-session-badge profile-proposal-session is-{{ $profileSessionState }}" title="{{ $profileSessionTitle }}">{{ $profileSessionLabel }}</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            @if($showProfileContactHelp)
                <div class="profile-help-note">
                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                    <div>
                        <strong>¿Necesitas actualizar tus datos?</strong>
                        @if($systemContact)
                            <p>
                                Solicita la modificación al responsable del sistema:
                                <span class="profile-help-contact-name">{{ $systemContact->contactDisplayName() }}</span>
                                @if($systemContact->email)
                                    <span aria-hidden="true"> · </span><a href="mailto:{{ $systemContact->email }}">{{ $systemContact->email }}</a>
                                @endif
                                @if($systemContact->phoneHref())
                                    <span aria-hidden="true"> · </span><a class="profile-tabular" href="tel:{{ $systemContact->phoneHref() }}">{{ $systemContact->formattedPhone(true) }}</a>
                                @endif
                            </p>
                        @else
                            <p>Comunícate con el área responsable del sistema para solicitar la modificación.</p>
                        @endif
                    </div>
                </div>
            @endif

            </article>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const menuButton = document.getElementById('photoMenuBtn');
            const menu = document.getElementById('photoMenu');
            const uploadButton = document.getElementById('uploadPhotoBtn');
            const deleteButton = document.getElementById('deletePhotoBtn');
            const input = document.getElementById('photoInput');
            const defaultAvatarUrl = '{{ asset('images/default_pfp.svg.png') }}';

            const notify = (message, type = 'success') => {
                if (typeof window.showToast === 'function') window.showToast(message, type, 3000);
                else console[type === 'error' ? 'error' : 'log'](message);
            };
            const closeMenu = (focus = false) => {
                menu?.classList.add('hidden');
                menuButton?.setAttribute('aria-expanded', 'false');
                if (focus) menuButton?.focus();
            };
            const updateAvatars = (src, alt, placeholder = false) => {
                document.querySelectorAll('[data-profile-avatar]').forEach((avatar) => {
                    avatar.src = src;
                    avatar.alt = alt;
                    avatar.classList.toggle('profile-avatar-placeholder', placeholder && Boolean(avatar.closest('.profile-avatar-frame')));
                    avatar.classList.toggle('app-header-avatar-placeholder', placeholder && Boolean(avatar.closest('.app-header-profile-summary')));
                });
            };
            const responseJson = async (response) => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(data.message || Object.values(data.errors || {}).flat()[0] || 'No se pudo completar la acción.');
                return data;
            };

            menuButton?.addEventListener('click', (event) => {
                event.stopPropagation();
                const opening = menu.classList.contains('hidden');
                menu.classList.toggle('hidden', !opening);
                menuButton.setAttribute('aria-expanded', String(opening));
                if (opening) uploadButton?.focus();
            });
            document.addEventListener('click', (event) => {
                if (!event.target.closest('#photoMenu') && !event.target.closest('#photoMenuBtn')) closeMenu();
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !menu?.classList.contains('hidden')) closeMenu(true);
            });
            menu?.addEventListener('keydown', (event) => {
                if (!['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) return;
                const items = [...menu.querySelectorAll('[role="menuitem"]')].filter((item) => !item.classList.contains('hidden') && !item.disabled);
                if (!items.length) return;
                event.preventDefault();
                const current = items.indexOf(document.activeElement);
                const next = event.key === 'Home' ? 0 : event.key === 'End' ? items.length - 1 : event.key === 'ArrowDown' ? (current + 1 + items.length) % items.length : (current - 1 + items.length) % items.length;
                items[next].focus();
            });

            uploadButton?.addEventListener('click', () => { closeMenu(); input?.click(); });
            input?.addEventListener('change', async (event) => {
                const file = event.target.files[0];
                if (!file) return;
                if (file.size > 5 * 1024 * 1024) {
                    notify('El archivo es demasiado grande. El tamaño máximo es 5 MB.', 'warning');
                    input.value = '';
                    return;
                }
                const original = uploadButton.innerHTML;
                const form = new FormData();
                form.append('profile_photo', file);
                form.append('_token', '{{ csrf_token() }}');
                uploadButton.disabled = true;
                uploadButton.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i><span>Subiendo...</span>';
                try {
                    const data = await fetch('{{ route('usuario.upload-photo') }}', { method: 'POST', headers: { Accept: 'application/json' }, body: form }).then(responseJson);
                    updateAvatars(data.photo_url, 'Foto de perfil de {{ $profileName }}');
                    deleteButton?.classList.remove('hidden');
                    notify(data.message || 'La foto de perfil se actualizó correctamente.');
                } catch (error) {
                    notify(error.message, 'error');
                } finally {
                    uploadButton.disabled = false;
                    uploadButton.innerHTML = original;
                    input.value = '';
                }
            });

            deleteButton?.addEventListener('click', async () => {
                closeMenu();
                const confirmed = typeof window.confirmDeleteDialog === 'function' && await window.confirmDeleteDialog({
                    title: 'Eliminar foto de perfil',
                    subject: 'tu foto de perfil',
                    description: 'Se mostrará el avatar predeterminado y la foto actual no podrá recuperarse.'
                });
                if (!confirmed) return;
                deleteButton.disabled = true;
                try {
                    const data = await fetch('{{ route('usuario.delete-photo') }}', {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json', Accept: 'application/json' }
                    }).then(responseJson);
                    updateAvatars(defaultAvatarUrl, 'Avatar predeterminado de {{ $profileName }}', true);
                    deleteButton.classList.add('hidden');
                    notify(data.message || 'La foto de perfil se eliminó correctamente.');
                } catch (error) {
                    notify(error.message, 'error');
                } finally {
                    deleteButton.disabled = false;
                }
            });
        });
    </script>
@endsection

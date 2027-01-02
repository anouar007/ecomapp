@extends('layouts.app')

@section('title', 'Emails & Alertes')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <h1 class="page-title h3 mb-1">Emails & Alertes</h1>
            <p class="text-muted small mb-0">Configurez l'adresse e-mail d'envoi, le mot de passe SMTP et les notifications de nouvelles commandes.</p>
        </div>
        <button type="submit" form="email-settings-form" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold shadow-sm">
            <i class="fas fa-save me-1.5"></i> Enregistrer
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    @endif

    <form id="email-settings-form" action="{{ route('settings.email.update') }}" method="POST">
        @csrf
        @method('PUT')

        {{-- Notifications de Nouvelles Commandes --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1 d-flex align-items-center gap-2">
                    <i class="fas fa-bell" style="color: #8D6C3A;"></i>
                    <span>Notifications de Nouvelles Commandes</span>
                </h2>
                <p class="text-muted small mb-3">Recevez un e-mail automatique dès qu'un client passe une commande sur la boutique.</p>

                <div class="row g-3">
                    <div class="col-12 col-md-5">
                        <label class="form-label fw-bold small text-dark">Statut des alertes</label>
                        <div class="form-check form-switch mt-2">
                            <input type="hidden" name="settings[order_notifications_enabled]" value="0">
                            <input class="form-check-input" type="checkbox" name="settings[order_notifications_enabled]" value="1" id="order_notifications_enabled" {{ setting('order_notifications_enabled', true) ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold text-dark small" for="order_notifications_enabled">
                                Activer l'envoi d'e-mail à chaque nouvelle commande
                            </label>
                        </div>
                    </div>

                    <div class="col-12 col-md-7">
                        <label class="form-label fw-bold small text-dark">E-mail(s) qui reçoivent les alertes <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-inbox" style="color: #8D6C3A;"></i></span>
                            <input type="text" name="settings[order_notification_email]" class="form-control"
                                   value="{{ setting('order_notification_email', setting('company_email', 'solinagallery.ma.co@gmail.com')) }}"
                                   placeholder="ex: solinagallery.ma.co@gmail.com">
                        </div>
                        <div class="form-text small text-muted">
                            Vous pouvez saisir plusieurs adresses séparées par une virgule.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Configuration SMTP --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-1">
                    <h2 class="h5 fw-bold mb-0 d-flex align-items-center gap-2">
                        <i class="fas fa-server" style="color: #8D6C3A;"></i>
                        <span>Configuration du Serveur d'Envoi (SMTP)</span>
                    </h2>
                    <span class="badge bg-light text-dark border">
                        <i class="fas fa-lock text-success me-1"></i>Connexion Sécurisée
                    </span>
                </div>
                <p class="text-muted small mb-3">Identifiants de la boîte e-mail utilisée pour expédier les notifications.</p>

                <div class="d-flex align-items-center gap-2 mb-3 flex-wrap bg-light p-2.5 rounded border">
                    <span class="small text-muted fw-bold"><i class="fas fa-magic text-warning me-1"></i> Pré-remplir pour :</span>
                    <button type="button" class="btn btn-sm bg-white border shadow-sm rounded-pill px-3 py-1" onclick="applySmtpPreset('hostinger')">
                        <i class="fas fa-cloud me-1 text-primary"></i> <strong>Hostinger Webmail</strong>
                    </button>
                    <button type="button" class="btn btn-sm bg-white border shadow-sm rounded-pill px-3 py-1" onclick="applySmtpPreset('gmail')">
                        <i class="fab fa-google me-1 text-danger"></i> <strong>Gmail SMTP</strong>
                    </button>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-bold small text-dark">E-mail d'envoi / Compte SMTP <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-user-circle text-muted"></i></span>
                            <input type="text" name="settings[mail_username]" id="mail_username_input" class="form-control"
                                   value="{{ setting('mail_username', '') }}"
                                   placeholder="ex: solinagallery.ma.co@gmail.com"
                                   oninput="syncFromAddress(this.value)">
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-bold small text-dark">Mot de passe de la boîte e-mail <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fas fa-key text-muted"></i></span>
                            <input type="password" name="settings[mail_password]" id="mail_password_input" class="form-control"
                                   value="{{ setting('mail_password', '') }}"
                                   placeholder="Mot de passe ou mot de passe d'application">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('mail_password_input', this)">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <label class="form-label fw-bold small text-dark">Serveur SMTP (Host)</label>
                        <input type="text" name="settings[mail_host]" id="mail_host_input" class="form-control"
                               value="{{ setting('mail_host', 'smtp.hostinger.com') }}"
                               placeholder="smtp.hostinger.com">
                    </div>

                    <div class="col-6 col-md-4">
                        <label class="form-label fw-bold small text-dark">Port SMTP</label>
                        <input type="number" name="settings[mail_port]" id="mail_port_input" class="form-control"
                               value="{{ setting('mail_port', 465) }}"
                               placeholder="465">
                    </div>

                    <div class="col-6 col-md-4">
                        <label class="form-label fw-bold small text-dark">Chiffrement (Encryption)</label>
                        <select name="settings[mail_encryption]" id="mail_encryption_input" class="form-select">
                            <option value="ssl" {{ setting('mail_encryption', 'ssl') == 'ssl' ? 'selected' : '' }}>SSL (Port 465 - Recommandé)</option>
                            <option value="tls" {{ setting('mail_encryption') == 'tls' ? 'selected' : '' }}>TLS (Port 587)</option>
                            <option value="none" {{ setting('mail_encryption') == 'none' ? 'selected' : '' }}>Aucun (Non sécurisé)</option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-bold small text-dark">E-mail expéditeur affiché</label>
                        <input type="email" name="settings[mail_from_address]" id="mail_from_address_input" class="form-control"
                               value="{{ setting('mail_from_address', setting('mail_username', 'solinagallery.ma.co@gmail.com')) }}"
                               placeholder="ex: solinagallery.ma.co@gmail.com">
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-bold small text-dark">Nom de l'expéditeur affiché</label>
                        <input type="text" name="settings[mail_from_name]" class="form-control"
                               value="{{ setting('mail_from_name', setting('app_name', 'Solina Gallery')) }}"
                               placeholder="ex: Solina Gallery">
                    </div>
                </div>
            </div>
        </div>
    </form>

    {{-- Test Email Form --}}
    <form id="test-email-form" action="{{ route('settings.test-email') }}" method="POST">
        @csrf
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div>
                    <h3 class="h6 fw-bold mb-1 d-flex align-items-center gap-2">
                        <i class="fas fa-paper-plane" style="color: #8D6C3A;"></i>
                        <span>Tester la configuration et envoyer un e-mail test</span>
                    </h3>
                    <p class="small text-muted mb-0">
                        Cliquez sur <strong>Enregistrer</strong> avant de lancer le test.
                    </p>
                </div>
                <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold shadow-sm">
                    <i class="fas fa-vial me-1.5"></i> Tester l'envoi immédiat
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isPwd = input.type === 'password';
    input.type = isPwd ? 'text' : 'password';
    const icon = btn.querySelector('i');
    if (icon) icon.className = isPwd ? 'fas fa-eye-slash' : 'fas fa-eye';
}

function syncFromAddress(val) {
    const fromInput = document.getElementById('mail_from_address_input');
    if (fromInput && (!fromInput.value || fromInput.dataset.synced === '1')) {
        fromInput.value = val;
        fromInput.dataset.synced = '1';
    }
}

function applySmtpPreset(provider) {
    const host = document.getElementById('mail_host_input');
    const port = document.getElementById('mail_port_input');
    const enc = document.getElementById('mail_encryption_input');
    if (provider === 'hostinger') {
        if (host) host.value = 'smtp.hostinger.com';
        if (port) port.value = 465;
        if (enc) enc.value = 'ssl';
    } else if (provider === 'gmail') {
        if (host) host.value = 'smtp.gmail.com';
        if (port) port.value = 587;
        if (enc) enc.value = 'tls';
    }
}
</script>
@endsection

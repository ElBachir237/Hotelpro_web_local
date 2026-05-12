<x-app-layout>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">
            <i class="bi bi-envelope-check me-2"></i>Personnalisation des notifications client
        </h2>
        <a href="{{ route('hotel.dashboard') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Retour
        </a>
    </div>

    <div class="container-fluid">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <p class="text-muted mb-4">
            Configurez ici les emails, SMS et WhatsApp envoyés aux clients de votre hôtel.
            Vous pouvez personnaliser les sujets, contenus et activer la copie de l'hôtel.
        </p>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-light">
                <h6 class="mb-0"><i class="bi bi-info-circle me-2"></i>Variables disponibles</h6>
            </div>
            <div class="card-body py-2">
                <div class="row small">
                    @foreach(array_chunk($placeholders, 4, true) as $chunk)
                        <div class="col-md-4">
                            @foreach($chunk as $key => $label)
                                <code>{{ '{{ ' . $key . ' }' . '}' }}</code> <span class="text-muted">— {{ $label }}</span><br>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <form action="{{ route('hotel.notifications.update') }}" method="POST">
            @csrf
            @method('PUT')

            <ul class="nav nav-tabs mb-3" id="channelTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="email-tab" data-bs-toggle="tab" data-bs-target="#email-panel" type="button" role="tab">
                        <i class="bi bi-envelope me-2"></i>Email
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="sms-tab" data-bs-toggle="tab" data-bs-target="#sms-panel" type="button" role="tab">
                        <i class="bi bi-chat-dots me-2"></i>SMS
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="whatsapp-tab" data-bs-toggle="tab" data-bs-target="#whatsapp-panel" type="button" role="tab">
                        <i class="bi bi-whatsapp me-2"></i>WhatsApp
                    </button>
                </li>
            </ul>

            <div class="tab-content" id="channelTabsContent">
                <div class="tab-pane fade show active" id="email-panel" role="tabpanel">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="form-check form-switch mb-4">
                                <input type="hidden" name="notification_settings[email][enabled]" value="0">
                                <input class="form-check-input" type="checkbox" name="notification_settings[email][enabled]" value="1" id="email-enabled"
                                    {{ !empty($config['email']['enabled']) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="email-enabled">Activer l'envoi d'emails au client</label>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nom de l'expéditeur (optionnel)</label>
                                <input type="text" name="notification_settings[email][from_name]" class="form-control" value="{{ $config['email']['from_name'] ?? '' }}" placeholder="{{ $hotel->name }}">
                            </div>
                            <div class="form-check form-switch mb-4">
                                <input type="hidden" name="notification_settings[email][copy_hotel_on_client_emails]" value="0">
                                <input class="form-check-input" type="checkbox" name="notification_settings[email][copy_hotel_on_client_emails]" value="1" id="email-copy-hotel"
                                    {{ !empty($config['email']['copy_hotel_on_client_emails']) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="email-copy-hotel">Mettre l'hôtel en copie des emails clients</label>
                            </div>

                            @foreach([
                                'created' => ['label' => 'Enregistrement enregistré', 'help' => 'Envoyé à la création de la demande'],
                                'validated' => ['label' => 'Enregistrement validé', 'help' => 'Envoyé après validation'],
                                'rejected' => ['label' => 'Enregistrement rejeté', 'help' => 'Envoyé après rejet (variable {{ RAISON_REJET }})'],
                                'check_in' => ['label' => 'Message de bienvenue (check-in)', 'help' => 'Envoyé lors du check-in'],
                                'check_out' => ['label' => 'Message d\'au revoir (check-out)', 'help' => 'Envoyé lors du check-out'],
                            ] as $event => $opts)
                                @php $t = $config['email']['templates'][$event] ?? []; @endphp
                                <div class="border rounded p-3 mb-4">
                                    <h6 class="text-primary">{{ $opts['label'] }}</h6>
                                    <p class="small text-muted mb-2">{{ $opts['help'] }}</p>
                                    <div class="form-check form-switch mb-2">
                                        <input type="hidden" name="notification_settings[email][templates][{{ $event }}][use_system_default]" value="0">
                                        <input class="form-check-input" type="checkbox" name="notification_settings[email][templates][{{ $event }}][use_system_default]" value="1" id="email-use-default-{{ $event }}"
                                            {{ !empty($t['use_system_default']) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="email-use-default-{{ $event }}">Utiliser le message par défaut du système</label>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small">Sujet</label>
                                        <input type="text" name="notification_settings[email][templates][{{ $event }}][subject]" class="form-control form-control-sm" value="{{ $t['subject'] ?? '' }}">
                                    </div>
                                    <div>
                                        <label class="form-label small">Corps de l'email (HTML)</label>
                                        <textarea name="notification_settings[email][templates][{{ $event }}][body_html]" class="form-control font-monospace small" rows="8">{{ $t['body_html'] ?? '' }}</textarea>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="sms-panel" role="tabpanel">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="form-check form-switch mb-4">
                                <input type="hidden" name="notification_settings[sms][enabled]" value="0">
                                <input class="form-check-input" type="checkbox" name="notification_settings[sms][enabled]" value="1" id="sms-enabled"
                                    {{ !empty($config['sms']['enabled']) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="sms-enabled">Activer l'envoi de SMS</label>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Clé API SMS</label>
                                    <input type="text" name="notification_settings[sms][api_key]" class="form-control" value="{{ $config['sms']['api_key'] ?? '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Expéditeur SMS</label>
                                    <input type="text" name="notification_settings[sms][sender]" class="form-control" value="{{ $config['sms']['sender'] ?? '' }}">
                                </div>
                            </div>
                            @foreach(['created' => 'Enregistrement enregistré', 'validated' => 'Enregistrement validé', 'rejected' => 'Enregistrement rejeté', 'check_in' => 'Message de bienvenue (check-in)', 'check_out' => 'Message d\'au revoir (check-out)'] as $event => $label)
                                <div class="mb-3">
                                    <label class="form-label">{{ $label }}</label>
                                    <textarea name="notification_settings[sms][templates][{{ $event }}]" class="form-control" rows="2">{{ $config['sms']['templates'][$event] ?? '' }}</textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="tab-pane fade" id="whatsapp-panel" role="tabpanel">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="form-check form-switch mb-4">
                                <input type="hidden" name="notification_settings[whatsapp][enabled]" value="0">
                                <input class="form-check-input" type="checkbox" name="notification_settings[whatsapp][enabled]" value="1" id="whatsapp-enabled"
                                    {{ !empty($config['whatsapp']['enabled']) ? 'checked' : '' }}>
                                <label class="form-check-label fw-bold" for="whatsapp-enabled">Activer l'envoi WhatsApp</label>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Clé API WhatsApp</label>
                                    <input type="text" name="notification_settings[whatsapp][api_key]" class="form-control" value="{{ $config['whatsapp']['api_key'] ?? '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone Number ID</label>
                                    <input type="text" name="notification_settings[whatsapp][phone_number_id]" class="form-control" value="{{ $config['whatsapp']['phone_number_id'] ?? '' }}">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Numéro expéditeur</label>
                                    <input type="text" name="notification_settings[whatsapp][sender_number]" class="form-control" value="{{ $config['whatsapp']['sender_number'] ?? '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Nom affiché</label>
                                    <input type="text" name="notification_settings[whatsapp][sender_name]" class="form-control" value="{{ $config['whatsapp']['sender_name'] ?? $hotel->name }}">
                                </div>
                            </div>
                            @foreach(['created' => 'Enregistrement enregistré', 'validated' => 'Enregistrement validé', 'rejected' => 'Enregistrement rejeté', 'check_in' => 'Message de bienvenue (check-in)', 'check_out' => 'Message d\'au revoir (check-out)'] as $event => $label)
                                <div class="mb-3">
                                    <label class="form-label">{{ $label }}</label>
                                    <textarea name="notification_settings[whatsapp][templates][{{ $event }}]" class="form-control" rows="3">{{ $config['whatsapp']['templates'][$event] ?? '' }}</textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-lg me-2"></i>Enregistrer
                </button>
                <a href="{{ route('hotel.dashboard') }}" class="btn btn-outline-secondary">Annuler</a>
            </div>
        </form>
    </div>
</x-app-layout>

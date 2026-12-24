@php
    $specRows = collect(old('specifications', $specifications ?? []))
        ->map(fn($r) => [
            'label' => is_array($r) ? ($r['label'] ?? '') : '',
            'value' => is_array($r) ? ($r['value'] ?? '') : '',
        ])
        ->filter(fn($r) => $r['label'] !== '' || $r['value'] !== '')
        ->values()
        ->all();
    $presets = ['Hauteur', 'Couleur', 'Détail', 'Socle', 'Style', 'Dimensions', 'Matière'];
@endphp

<div class="product-form-card" id="productSpecificationsCard">
    <div class="product-form-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h2 class="product-form-card-title">
                <i class="fas fa-list-ul me-1.5" style="color: #8D6C3A;"></i> Caractéristiques &amp; Informations complémentaires
            </h2>
            <p class="product-form-card-subtitle mb-0">Ex : Hauteur, Couleur, Détail, Socle, Style, Dimensions (affiché au-dessus de la description)</p>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" onclick="addSpecRow()">
            <i class="fas fa-plus me-1"></i> Ajouter une ligne
        </button>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-1.5 mb-3">
        <span class="text-muted small me-1">Ajouts rapides :</span>
        @foreach($presets as $presetLabel)
            <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-0.5" style="font-size: 0.75rem;" onclick="addSpecRow('{{ $presetLabel }}')">
                + {{ $presetLabel }}
            </button>
        @endforeach
    </div>

    <div id="specificationsRepeaterList" class="d-flex flex-column gap-2">
        @forelse($specRows as $idx => $row)
            <div class="row g-2 align-items-center spec-repeater-row">
                <div class="col-md-4">
                    <input type="text" name="specifications[{{ $idx }}][label]" class="form-control form-control-sm" placeholder="Libellé (ex: Hauteur)" value="{{ $row['label'] }}">
                </div>
                <div class="col-md-7">
                    <input type="text" name="specifications[{{ $idx }}][value]" class="form-control form-control-sm" placeholder="Valeur (ex: 54 cm)" value="{{ $row['value'] }}">
                </div>
                <div class="col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-circle" onclick="this.closest('.spec-repeater-row').remove()" title="Supprimer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @empty
            <div class="row g-2 align-items-center spec-repeater-row">
                <div class="col-md-4">
                    <input type="text" name="specifications[0][label]" class="form-control form-control-sm" placeholder="Libellé (ex: Hauteur)">
                </div>
                <div class="col-md-7">
                    <input type="text" name="specifications[0][value]" class="form-control form-control-sm" placeholder="Valeur (ex: 54 cm)">
                </div>
                <div class="col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-circle" onclick="this.closest('.spec-repeater-row').remove()" title="Supprimer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        @endforelse
    </div>
</div>

<script>
window.specRowIndex = {{ max(count($specRows), 1) }};
window.addSpecRow = function(presetLabel = '') {
    const list = document.getElementById('specificationsRepeaterList');
    if (!list) return;
    if (presetLabel) {
        const emptyRow = Array.from(list.querySelectorAll('.spec-repeater-row')).find(r => {
            const inputs = r.querySelectorAll('input');
            return inputs[0] && inputs[0].value.trim() === '' && inputs[1] && inputs[1].value.trim() === '';
        });
        if (emptyRow) {
            emptyRow.querySelectorAll('input')[0].value = presetLabel;
            emptyRow.querySelectorAll('input')[1].focus();
            return;
        }
    }
    const idx = window.specRowIndex++;
    const div = document.createElement('div');
    div.className = 'row g-2 align-items-center spec-repeater-row';
    div.innerHTML = `
        <div class="col-md-4">
            <input type="text" name="specifications[${idx}][label]" class="form-control form-control-sm" placeholder="Libellé (ex: Hauteur)" value="${presetLabel.replace(/"/g, '&quot;')}">
        </div>
        <div class="col-md-7">
            <input type="text" name="specifications[${idx}][value]" class="form-control form-control-sm" placeholder="Valeur (ex: 54 cm)">
        </div>
        <div class="col-md-1 text-end">
            <button type="button" class="btn btn-sm btn-outline-danger rounded-circle" onclick="this.closest('.spec-repeater-row').remove()" title="Supprimer">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    list.appendChild(div);
    div.querySelectorAll('input')[presetLabel ? 1 : 0].focus();
};
</script>

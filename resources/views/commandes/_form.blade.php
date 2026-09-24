<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label" for="client_id">Client <span class="text-danger">*</span></label>
        <div class="input-group">
            <select name="client_id" id="client_id" required class="form-select @error('client_id') is-invalid @enderror">
                <option value="">— Choisir un client —</option>
                @foreach($clients as $client)
                    <option value="{{ $client->id }}" @selected(old('client_id', $commande->client_id) == $client->id)>
                        {{ $client->nom }} ({{ $client->quartier }})
                    </option>
                @endforeach
            </select>
            <a href="{{ route('clients.create', ['retour' => request()->getRequestUri()]) }}" class="btn btn-outline-secondary" title="Nouveau client">
                <i class="bi bi-person-plus"></i>
            </a>
        </div>
        @error('client_id')<div class="text-danger small">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="semi_id">Semi <span class="text-danger">*</span></label>
        <select name="semi_id" id="semi_id" required class="form-select @error('semi_id') is-invalid @enderror">
            <option value="">— Choisir un semi —</option>
            @foreach($semis as $semi)
                <option value="{{ $semi->id }}" @selected(old('semi_id', $commande->semi_id) == $semi->id)>
                    {{ $semi->numero }} — {{ $semi->nom }}
                    @if($semi->date_livraison) ({{ $semi->date_livraison->format('d/m') }}) @endif
                </option>
            @endforeach
        </select>
        @error('semi_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if($semis->isEmpty())
            <div class="small text-danger mt-1">
                Aucun semi dans cette période. <a href="{{ route('semis.create') }}">Enregistrez d'abord un semi.</a>
            </div>
        @endif
    </div>
</div>

<div class="row g-3 mb-3">
    @foreach(['32' => 'CPJ 32.5', '42' => 'CPJ 42.5'] as $type => $libelle)
        @php $coche = (bool) old('ciment'.$type, $commande->{'ciment'.$type}); @endphp
        <div class="col-md-6">
            <div class="card h-100 bloc-ciment" data-type="{{ $type }}">
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="ciment{{ $type }}" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" value="1"
                               id="ciment{{ $type }}" name="ciment{{ $type }}" @checked($coche)>
                        <label class="form-check-label fw-semibold" for="ciment{{ $type }}">{{ $libelle }}</label>
                    </div>

                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small" for="quantite{{ $type }}">Nombre de sacs</label>
                            <input type="number" min="1" step="1" inputmode="numeric"
                                   name="quantite{{ $type }}" id="quantite{{ $type }}"
                                   class="form-control @error('quantite'.$type) is-invalid @enderror"
                                   value="{{ old('quantite'.$type, $commande->{'quantite'.$type}) }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small" for="prix{{ $type }}">Prix du sac (FCFA)</label>
                            <input type="number" min="0" step="any" inputmode="decimal"
                                   name="prix{{ $type }}" id="prix{{ $type }}"
                                   class="form-control @error('prix'.$type) is-invalid @enderror"
                                   value="{{ old('prix'.$type, $commande->{'prix'.$type} !== null ? (float) $commande->{'prix'.$type} : null) }}">
                        </div>
                    </div>

                    <div class="small text-muted mt-2">Sous-total : <strong id="sousTotal{{ $type }}">0 FCFA</strong></div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 align-items-end">
    <div class="col-md-4">
        <label class="form-label" for="prix_commission">Commission par sac (FCFA) <span class="text-danger">*</span></label>
        <input type="number" min="0" step="any" inputmode="decimal" required
               name="prix_commission" id="prix_commission"
               class="form-control @error('prix_commission') is-invalid @enderror"
               value="{{ old('prix_commission', $commande->prix_commission !== null ? (float) $commande->prix_commission : null) }}">
        @error('prix_commission')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-8">
        <div class="apercu p-3">
            <div class="row text-center">
                <div class="col-4">
                    <div class="small text-muted">Sacs</div>
                    <div class="fw-bold fs-5" id="apercuSacs">0</div>
                </div>
                <div class="col-4">
                    <div class="small text-muted">Montant total</div>
                    <div class="fw-bold fs-5 text-success" id="apercuMontant">0 FCFA</div>
                </div>
                <div class="col-4">
                    <div class="small text-muted">Commission</div>
                    <div class="fw-bold fs-5 text-warning-emphasis" id="apercuCommission">0 FCFA</div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const fcfa = n => Math.round(n).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' FCFA';
    const val = id => parseFloat(document.getElementById(id).value) || 0;

    function recalculer() {
        let sacs = 0, montant = 0;

        ['32', '42'].forEach(type => {
            const actif = document.getElementById('ciment' + type).checked;
            ['quantite', 'prix'].forEach(champ => document.getElementById(champ + type).disabled = !actif);
            document.querySelector('.bloc-ciment[data-type="' + type + '"]').classList.toggle('border-primary', actif);

            const sousTotal = actif ? val('quantite' + type) * val('prix' + type) : 0;
            document.getElementById('sousTotal' + type).textContent = fcfa(sousTotal);

            if (actif) {
                sacs += val('quantite' + type);
                montant += sousTotal;
            }
        });

        document.getElementById('apercuSacs').textContent = sacs.toLocaleString('fr-FR');
        document.getElementById('apercuMontant').textContent = fcfa(montant);
        document.getElementById('apercuCommission').textContent = fcfa(sacs * val('prix_commission'));
    }

    document.querySelectorAll('#ciment32, #ciment42, #quantite32, #quantite42, #prix32, #prix42, #prix_commission')
        .forEach(el => el.addEventListener('input', recalculer));

    recalculer();
})();
</script>
@endpush

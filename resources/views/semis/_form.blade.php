<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label" for="numero">Numéro du semi <span class="text-danger">*</span></label>
        <input type="text" name="numero" id="numero" required
               class="form-control @error('numero') is-invalid @enderror"
               value="{{ old('numero', $semi->numero) }}" placeholder="ex. LT 1234 A">
        @error('numero')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="nom">Nom / chauffeur <span class="text-danger">*</span></label>
        <input type="text" name="nom" id="nom" required
               class="form-control @error('nom') is-invalid @enderror"
               value="{{ old('nom', $semi->nom) }}">
        @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="date_livraison">Date de livraison</label>
        <input type="date" name="date_livraison" id="date_livraison"
               class="form-control @error('date_livraison') is-invalid @enderror"
               value="{{ old('date_livraison', $semi->date_livraison?->format('Y-m-d')) }}">
        @error('date_livraison')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

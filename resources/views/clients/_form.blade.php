<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label" for="nom">Nom <span class="text-danger">*</span></label>
        <input type="text" name="nom" id="nom" required autofocus
               class="form-control @error('nom') is-invalid @enderror"
               value="{{ old('nom', $client->nom) }}">
        @error('nom')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="telephone">Téléphone <span class="text-danger">*</span></label>
        <input type="tel" name="telephone" id="telephone" required
               class="form-control @error('telephone') is-invalid @enderror"
               value="{{ old('telephone', $client->telephone) }}" placeholder="6XX XX XX XX">
        @error('telephone')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="quartier">Quartier <span class="text-danger">*</span></label>
        <input type="text" name="quartier" id="quartier" required
               class="form-control @error('quartier') is-invalid @enderror"
               value="{{ old('quartier', $client->quartier) }}">
        @error('quartier')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

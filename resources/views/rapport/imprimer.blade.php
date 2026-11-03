@php
    use App\Services\RapportMensuel;

    // « 30 tonnes », « 32,5 tonnes » (comme le format du fichier Excel).
    $tonnes = fn ($t) => str_replace('.', ',', (string) round((float) $t, 2)).' tonnes';
    $destination = mb_strtoupper((string) config('cimenterie.destination'));
    $mois = \Illuminate\Support\Carbon::create($periode->annee, $periode->mois, 1)->locale('fr')->translatedFormat('M-y');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $rapport->nomFichier($periode, auth()->user()) }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm 10mm; }

        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: #e9ecef; font-family: Calibri, Carlito, "Segoe UI", Arial, sans-serif; color: #000; }

        .barre { display: flex; gap: .5rem; justify-content: center; align-items: center; padding: .75rem; background: #fff; border-bottom: 1px solid #dee2e6; font-size: .9rem; }
        .barre button, .barre a { font: inherit; padding: .4rem .9rem; border-radius: .35rem; border: 1px solid #385724; cursor: pointer; text-decoration: none; }
        .barre button { background: #385724; color: #fff; }
        .barre a { background: #fff; color: #385724; }

        .page { width: 190mm; margin: 1rem auto; background: #fff; padding: 4mm; box-shadow: 0 2px 10px rgba(0,0,0,.15); }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { padding: 0 1mm; font-size: 6.5pt; height: 4.2mm; text-align: center; vertical-align: middle; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }

        /* Bande brune de la colonne A, sur toute la hauteur */
        .bande { background: #806000; padding: 0; }

        /* En-tête : logo, mois, titre, commercial, sacs */
        .entete td { height: 4.6mm; }
        .logo, .sacs { padding: 0; height: auto; }
        .logo img, .sacs img { display: block; width: 100%; height: 31mm; object-fit: contain; }
        .mois { color: #f00; font-weight: bold; font-size: 9pt; text-align: center; }
        .titre { background: #385724; color: #fff; font-weight: bold; font-size: 10pt; white-space: normal; }
        .commercial { background: #e2f0d9; font-family: "Bahnschrift Condensed", Bahnschrift, "Arial Narrow", sans-serif; font-stretch: condensed; font-size: 12pt; white-space: normal; }

        /* Tableau des bordereaux */
        .tableau th { background: #c55911; color: #fff; font-weight: bold; font-size: 7pt; height: 6mm; white-space: normal; line-height: 1.1;
                      border: 1px solid #000; border-top: 2px solid #000; }
        .tableau td { border: 1px solid #000; }
        .tableau td.sn { background: #c55911; color: #fff; font-weight: bold; font-size: 7.5pt; }
        .tableau td.client { text-align: left; }

        /* Totaux et remarques */
        .libelle { background: #f2f2f2; color: #385724; font-weight: bold; font-size: 7pt; border: 1px solid #000; border-left: 2px solid #000; }
        .valeur { background: #f2f2f2; color: #002060; font-weight: bold; border: 1px solid #000; border-right: 2px solid #000; }
        .notes-titre { background: #bdd7ee; font-weight: bold; font-size: 7pt; border: 1px solid #000; border-right: 2px solid #000; white-space: normal; }
        .notes { background: #bdd7ee; border: 1px solid #000; border-right: 2px solid #000; border-bottom: 2px solid #000; white-space: normal; text-align: left; vertical-align: top; padding: 1mm 1.5mm; }
        .pied td { border-top-width: 1px; }
        .pied:first-child td:not(.bande) { border-top: 2px solid #000; }
        .pied.dernier .libelle, .pied.dernier .valeur { border-bottom: 2px solid #000; }

        @media print {
            body { background: #fff; }
            .barre { display: none; }
            .page { width: auto; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>

<div class="barre">
    <button type="button" onclick="window.print()">Imprimer</button>
    <a href="{{ route('rapport.index') }}">Retour au rapport</a>
</div>

<div class="page">
    <table>
        {{-- Largeurs des colonnes A à M du modèle Excel --}}
        <colgroup>
            <col style="width:1.6%"><col style="width:2.1%"><col style="width:9.9%"><col style="width:8%">
            <col style="width:7.7%"><col style="width:9.5%"><col style="width:8.1%"><col style="width:6%">
            <col style="width:9%"><col style="width:6%"><col style="width:7.4%"><col style="width:12.9%"><col style="width:9.4%">
        </colgroup>

        {{-- En-tête (lignes 1 à 7) --}}
        <tbody class="entete">
            <tr>
                <td class="bande"></td>
                <td class="logo" colspan="3" rowspan="7"><img src="{{ asset('images/rapport/logo-cimaco.png') }}" alt="CIMACO"></td>
                <td colspan="5"></td>
                <td class="sacs" colspan="4" rowspan="7"><img src="{{ asset('images/rapport/sacs-cimaco.png') }}" alt="Sacs de ciment CIMACO"></td>
            </tr>
            <tr><td class="bande"></td><td></td><td class="mois" colspan="4">{{ $mois }}</td></tr>
            <tr><td class="bande"></td><td colspan="5"></td></tr>
            <tr><td class="bande"></td><td class="titre" colspan="5" rowspan="2">SUIVI DES VENTES CLIENTS POUR {{ mb_strtoupper(config('cimenterie.nom')) }}</td></tr>
            <tr><td class="bande"></td></tr>
            <tr><td class="bande"></td><td class="commercial" colspan="5" rowspan="2">{{ mb_strtoupper($commercial) }} - {{ $destination }}</td></tr>
            <tr><td class="bande"></td></tr>
        </tbody>

        {{-- Bordereaux (une ligne par bordereau, 25 lignes au minimum) --}}
        <tbody class="tableau">
            <tr>
                <td class="bande"></td>
                <th>SN</th><th>CLIENTS</th><th>CONTACTS</th><th>DATE</th><th>N° DU B.L</th><th>QUANTITES</th>
                <th>TYPES</th><th>DESTINATION</th><th>PRIX</th><th>MONTANT</th><th>N° DU BV BANCAIRE</th><th>MODE ACHAT</th>
            </tr>
            @for($i = 0; $i < $lignes; $i++)
                @php $semi = $bordereaux[$i] ?? null; @endphp
                <tr>
                    <td class="bande"></td>
                    <td class="sn">{{ $i + 1 }}</td>
                    @if($semi)
                        <td class="client">{{ $semi->client?->nom ?? 'À COMPLÉTER' }}</td>
                        <td>{{ $semi->client?->telephone }}</td>
                        <td>{{ $semi->date_livraison?->format('d/m/Y') }}</td>
                        <td>{{ $semi->numero }}</td>
                        <td>{{ $tonnes($semi->tonnes) }}</td>
                        <td>{{ RapportMensuel::types($semi) }}</td>
                        <td>{{ $destination }}</td>
                        <td>{{ RapportMensuel::prix($semi) }}</td>
                        <td>{{ format_nombre($semi->montant_cimenterie) }}</td>
                        <td>{{ $rapport->referencesBv($semi) }}</td>
                        <td>{{ $rapport->modeAchat($semi) }}</td>
                    @else
                        @for($c = 0; $c < 11; $c++)<td></td>@endfor
                    @endif
                </tr>
            @endfor
        </tbody>

        {{-- Totaux, objectif et remarques --}}
        <tbody>
            <tr class="pied">
                <td class="bande"></td>
                <td class="libelle" colspan="5">TOTAL DES SACS DISTRIBUES</td>
                <td class="valeur">{{ format_nombre($totaux['sacs']) }}</td>
                <td class="notes-titre" colspan="6">NOTES ET REMARQUES GENERALE DU MARCHE ET PRATIQUES DES CONCURRENTS:</td>
            </tr>
            <tr class="pied">
                <td class="bande"></td>
                <td class="libelle" colspan="5">TOTAL EN TONNE</td>
                <td class="valeur">{{ $tonnes($totaux['tonnes']) }}</td>
                <td class="notes" colspan="6" rowspan="3">{!! nl2br(e((string) $remarques)) !!}</td>
            </tr>
            <tr class="pied">
                <td class="bande"></td>
                <td class="libelle" colspan="5">OBJECTIF DE VENTE MENSUEL</td>
                <td class="valeur">{{ $objectif ? $tonnes($objectif) : '' }}</td>
            </tr>
            <tr class="pied dernier">
                <td class="bande"></td>
                <td class="libelle" colspan="5">POURCENTAGE DE REALISATION DES OBJECTIFS</td>
                <td class="valeur">{{ $realisation !== null ? round($realisation * 100).' %' : '' }}</td>
            </tr>
        </tbody>
    </table>
</div>

<script>
    // Ouvre directement la fenêtre d'impression, une fois les logos chargés.
    window.addEventListener('load', () => window.print());
</script>
</body>
</html>

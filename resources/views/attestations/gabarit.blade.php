<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Attestation de paiement {{ $attestation->saison }} — {{ $attestation->adherent }}</title>
    <style>
        @font-face {
            font-family: 'Montserrat';
            font-weight: 100 900;
            src: url('{{ $police }}') format('truetype');
        }

        @page { size: A4; margin: 0; }

        html, body { margin: 0; padding: 0; background: #fff; }

        body {
            --couleur: {{ $attestation->couleur }};
            font-family: 'Montserrat', sans-serif;
            font-size: 10pt;
            line-height: 1.55;
            color: #1f2421;
            -webkit-font-smoothing: antialiased;
        }

        .page { width: 210mm; min-height: 297mm; box-sizing: border-box; padding: 18mm 20mm; }

        .entete {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10mm;
            padding-bottom: 6mm;
            border-bottom: 0.6mm solid var(--couleur);
        }

        .entete h1 { margin: 0; font-size: 19pt; font-weight: 700; }

        .entete .sous-titre { margin: 1mm 0 0; color: var(--couleur); font-weight: 600; }

        .entete img { max-width: 30mm; max-height: 24mm; object-fit: contain; }

        .association {
            margin: 10mm 0 12mm;
            padding-left: 4mm;
            border-left: 0.6mm solid var(--couleur);
            font-size: 8.5pt;
            color: #4a514d;
        }

        .association strong { display: block; margin-bottom: 1mm; font-size: 10pt; color: #1f2421; }

        .association p { margin: 0; }

        .montant { color: var(--couleur); font-weight: 700; }

        .reglement {
            display: flex;
            margin: 9mm 0;
            background: #f4f5f4;
            border-radius: 1.5mm;
        }

        .reglement div { flex: 1; padding: 5mm 6mm; }

        .reglement div + div { border-left: 0.3mm solid #dcdfdd; }

        .reglement span {
            display: block;
            margin-bottom: 1.5mm;
            font-size: 6.5pt;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #7a817d;
        }

        .reglement strong { font-size: 10pt; }

        .detail {
            width: 100%;
            margin: 9mm 0;
            border-collapse: collapse;
            background: #f4f5f4;
            border-radius: 1.5mm;
            overflow: hidden;
        }

        .detail th {
            padding: 3mm 6mm;
            text-align: left;
            font-size: 6.5pt;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #7a817d;
        }

        .detail td { padding: 3mm 6mm; border-top: 0.3mm solid #dcdfdd; }

        .detail .droite { text-align: right; }

        .detail tfoot td {
            font-weight: 700;
            border-top: 0.6mm solid var(--couleur);
        }

        .mention { font-size: 8.5pt; font-style: italic; color: #4a514d; }

        .signature { margin: 14mm 0 0 auto; width: 75mm; }

        .signature .libelle {
            margin: 2mm 0;
            font-size: 7pt;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #7a817d;
        }

        .signature img { display: block; max-width: 60mm; max-height: 32mm; margin: 2mm 0; }

        .signature .signataire { margin: 2mm 0 0; font-weight: 700; }

        .signature .qualite { margin: 0; font-size: 8.5pt; color: #4a514d; }
    </style>
</head>
<body>
<div class="page">
    <header class="entete">
        <div>
            <h1>Attestation de paiement</h1>
            <p class="sous-titre">Cotisation d'adhésion — Saison {{ $attestation->saison }}</p>
        </div>
        @if ($attestation->logo)
            <img src="{{ $attestation->logo }}" alt="Logo {{ $attestation->assoNom }}">
        @endif
    </header>

    <section class="association">
        <strong>{{ $attestation->assoNom }}</strong>
        <p>{{ $attestation->assoAdresse }}</p>
        <p>{{ $attestation->assoEmail }}</p>
    </section>

    <p>{{ $attestation->signataireNom }}, {{ mb_strtolower($attestation->signataireQualite) }} de l'association {{ $attestation->assoNom }}, atteste par la présente que :</p>

    @php($groupee = count($attestation->lignes) > 1)

    <p>
        <strong>{{ $attestation->adherent }}</strong> a réglé la somme de
        <span class="montant">{{ $attestation->montant }} €</span> ({{ $attestation->montantEnLettres }})
        @if ($groupee)
            au titre des cotisations d'adhésion au {{ $attestation->assoNom }} pour la saison {{ $attestation->saison }},
            pour les adhérents suivants :
        @else
            au titre de la cotisation d'adhésion au {{ $attestation->assoNom }} pour la saison {{ $attestation->saison }}.
        @endif
    </p>

    @if ($groupee)
        <table class="detail">
            <thead>
                <tr><th>Adhérent</th><th>Date de paiement</th><th>Mode de paiement</th><th class="droite">Montant</th></tr>
            </thead>
            <tbody>
                @foreach ($attestation->lignes as $ligne)
                    <tr>
                        <td><strong>{{ $ligne->adherent }}</strong></td>
                        <td>{{ $ligne->dateReglement }}</td>
                        <td>{{ $ligne->modeReglement }}</td>
                        <td class="droite">{{ $ligne->montant }} €</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3">Total réglé</td><td class="droite">{{ $attestation->montant }} €</td></tr>
            </tfoot>
        </table>
    @else
        <section class="reglement">
            <div><span>Adhérent</span><strong>{{ $attestation->adherent }}</strong></div>
            <div><span>Date de paiement</span><strong>{{ $attestation->dateReglement }}</strong></div>
            <div><span>Mode de paiement</span><strong>{{ $attestation->modeReglement }}</strong></div>
        </section>
    @endif

    <p class="mention">Cette attestation est délivrée pour servir et valoir ce que de droit.</p>

    <section class="signature">
        <p>Fait à {{ $attestation->lieu }}, le {{ $attestation->dateSignature }}</p>
        <p class="libelle">Signature et cachet</p>
        @if ($attestation->signature)
            <img src="{{ $attestation->signature }}" alt="Signature et cachet">
        @endif
        <p class="signataire">{{ $attestation->signataireNom }}</p>
        <p class="qualite">{{ $attestation->signataireQualite }}</p>
    </section>
</div>
</body>
</html>

# 0001 — Attestations de paiement de la cotisation

- **Statut** : validée (réponses de Corentin au round 1)
- **Mode** : maîtrisé (cadrage `claude.md`)
- **Branche** : `feat/attestations-paiement`

## Objectif

Depuis la liste des adhésions, générer pour une adhésion une **attestation de paiement de la cotisation d'adhésion** à l'association (PDF A4), la prévisualiser, puis l'envoyer par mail aux destinataires de l'adhésion. La mise en page reprend l'esprit d'une attestation existante : en-tête titre et logo, bloc association, phrase d'attestation avec montant en chiffres et en lettres, tableau adhérent / date / mode de paiement, mention « pour servir et valoir ce que de droit », « Fait à …, le … », signature et cachet, nom et qualité du signataire.

### Critères d'acceptation

1. Une attestation n'est générée **que si** la carte de l'adhésion a été envoyée (statut `envoye`) **et** le paiement est enregistré (montant encaissé > 0, date et mode de règlement renseignés). Sinon, refus avec un message qui dit ce qui manque, contrôlé côté serveur.
2. Le refus vaut aussi si le signataire (nom) ou l'image de signature ne sont pas renseignés dans les Réglages.
3. L'attestation affiche : « Prénom NOM a réglé la somme de 19,00 € (dix-neuf euros) au titre de la cotisation d'adhésion au <asso> pour la saison <saison>. » Pas de civilité.
4. Menu « ⋯ » d'une adhésion : *Aperçu de l'attestation* (génère et ouvre le PDF, sans envoi) et *Envoyer l'attestation* (confirmation, puis mail à tous les destinataires, copie cachée selon le réglage existant). Pas d'envoi en masse.
5. La date du dernier envoi d'attestation est affichée dans la liste.
6. Section « Attestations » dans les Réglages : nom et qualité du signataire, lieu de signature, image signature/cachet, logo du document, objet et corps du mail avec variables.
7. La sauvegarde complète inclut les attestations générées et les nouveaux réglages, et une sauvegarde antérieure reste restaurable.

## Hypothèses

1. « Paiement validé » = `montant_encaisse` > 0, `date_reglement` et `mode_reglement` non vides. Le montant attesté est le **montant encaissé** (paiement réel), pas la cotisation calculée ; un écart éventuel avec la cotisation n'empêche pas l'attestation.
2. « Mail envoyé » = statut de l'adhésion `envoye` (la carte est partie).
3. Le mode `CB` s'affiche « Carte bancaire » ; les autres modes tels quels.
4. Montant en lettres via `NumberFormatter` (`intl`, présent dans l'image) : partie euros en lettres, centimes ajoutés seulement s'ils sont non nuls.
5. La date « Fait le » est la date de génération (fuseau Europe/Paris) ; l'attestation est régénérée à chaque aperçu et à chaque envoi.
6. L'image de signature (qui contient le SIRET) et le nom du signataire vivent uniquement dans `./data` et en base, **jamais dans le dépôt public**. Le seed ne met aucun nom réel.
7. Le logo de saison (blanc sur transparent, pour la carte) ne convient pas sur fond blanc : un logo dédié au document est uploadé dans les Réglages ; sans lui, l'en-tête n'a pas de logo.
8. Couleur d'accent : la couleur de la saison.
9. Migration additive : deux colonnes nullables sur `adhesions` (`chemin_attestation`, `date_envoi_attestation`). Aucune donnée existante n'est modifiée. Elle s'exécute au prochain redémarrage du conteneur (entrypoint), tout comme le seed des nouveaux réglages.
10. Développement sans risque pour la prod : tests avec `Mail::fake()` et `Storage::fake('data')`, imposés par le `TestCase` de base ; aucune action d'envoi déclenchée pendant le développement ; validation visuelle par `/attestations/apercu` sur données fictives. Le premier envoi réel est fait par Corentin sur sa propre adhésion.

## Cas limites

| Cas | Comportement attendu |
|---|---|
| Carte pas encore envoyée (`a_envoyer`, `echec`) | Refus : « la carte doit d'abord avoir été envoyée » |
| Montant encaissé vide ou à 0 | Refus : montant manquant |
| Date ou mode de règlement vide | Refus : champ manquant nommé |
| Signataire ou signature non configurés | Refus : renvoi vers les Réglages |
| Montant avec centimes (19,50) | « dix-neuf euros et cinquante centimes » |
| Montant de 1 € | « un euro » (singulier) |
| Adhérent sans prénom | « NOM a réglé… », sans espace parasite |
| Échec SMTP / SMTP non configuré | Message d'échec, aucune date d'envoi enregistrée, statut de la carte inchangé |
| Double clic sur Envoyer | Confirmation navigateur ; un second envoi reste possible volontairement (renvoi) et met à jour la date |
| Adhésion inexistante dans l'URL | 404 |
| Fichier signature de type non image / trop lourd | Refus de l'upload (PNG/JPG, 2 Mo max) |
| Sauvegarde antérieure sans les nouvelles colonnes | Restauration OK, colonnes à `null` |
| Accès quand l'authentification est activée | Routes dans le groupe protégé existant |

## Plan

| Fichier | Rôle |
|---|---|
| `database/migrations/2026_11_25_000001_ajouter_l_attestation_aux_adhesions.php` | Colonnes `chemin_attestation`, `date_envoi_attestation` |
| `app/Enums/CleReglage.php` | Clés `attestation_*` + liste des clés de la section Attestations |
| `database/seeders/ReglageSeeder.php`, `textes/attestation_mail_corps.txt` | Valeurs par défaut génériques |
| `app/Models/Adhesion.php` | `manquesPourAttestation(): array` — la règle d'éligibilité, à un seul endroit |
| `app/Exceptions/AttestationImpossible.php` | Refus porteur du message |
| `app/Services/MontantEnLettres.php` | `euros(float): string` |
| `app/Dto/DonneesAttestation.php`, `app/Services/RenduAttestation.php` | Adhésion → HTML de l'attestation |
| `resources/views/attestations/gabarit.blade.php` | Gabarit A4 |
| `app/Services/GenerateurAttestation.php` | Contrôle d'éligibilité, rendu PDF, chemin enregistré |
| `app/Services/EnvoyeurAttestation.php`, `app/Mail/AttestationPaiementMail.php`, vues mail | Envoi, date d'envoi |
| `app/Services/ComposeurMail.php` | Paramétré par un `ModeleMail` (carte / attestation) ; variables `montant`, `date_reglement`, `mode_reglement` |
| `app/Http/Controllers/AttestationController.php` | Aperçu PDF d'une adhésion, aperçu HTML fictif |
| `app/Livewire/Adhesions/Liste.php` + vue | Actions du menu, date d'envoi |
| `app/Livewire/Reglages/Attestations.php`, `Forms/ReglagesAttestationForm.php` + vue | Section Réglages avec uploads |
| `app/Livewire/Forms/ReglagesForm.php` | N'enregistre plus que ses propres clés |
| `app/Services/SauvegardeApplication.php` | Dossier `attestations` inclus |
| `tests/TestCase.php` | Faux mail et faux stockage pour tous les tests |
| `Makefile` | Cible `check` (Pint + tests) |

Nommage : le PDF porte le numéro d'adhésion (`…_NOM-Prenom_2526-001.pdf`) pour que deux homonymes n'écrasent jamais l'attestation de l'autre.

Ordre : règle d'éligibilité et montant en lettres → rendu et génération → envoi → écrans → sauvegarde → `make check`.

Alternative écartée : ajouter les champs à `ReglagesForm` / `Parametres` — un second éditeur riche et deux uploads alourdiraient un composant déjà long ; une section dédiée reste lisible.

## Hors périmètre

- Envoi en masse des attestations.
- Numérotation des attestations, historique de chaque version envoyée.
- Attestations de licences sportives.
- Proposition : PHPStan/Larastan dans `make check` (demande une dépendance de dev).

## Tests

- `MontantEnLettres` : entier, singulier, centimes, montant à 0,5 €.
- Éligibilité : chaque condition manquante produit son message ; adhésion complète éligible.
- Génération : refus sans écrire de fichier ; succès → PDF présent, chemin enregistré.
- Rendu : phrase, montant, mode « Carte bancaire », signataire, adhérent sans prénom.
- Envoi : mail aux destinataires avec PDF joint, copie cachée, date enregistrée ; échec SMTP → pas de date ; refus si non éligible → aucun mail.
- Liste : actions Livewire (message de refus, message de succès).
- Réglages : enregistrement des champs et upload de la signature ; les réglages généraux n'écrasent pas ceux des attestations.
- Sauvegarde : un fichier `attestations/…` fait l'aller-retour.

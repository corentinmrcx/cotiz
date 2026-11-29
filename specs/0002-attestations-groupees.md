# 0002 — Attestation groupée quand une personne règle pour plusieurs

- **Statut** : validée (réponses de Corentin)
- **Mode** : maîtrisé
- **Branche** : `main`

## Objectif

Deux ou trois fois par saison, une personne règle sa propre cotisation **et** celle d'une autre adhésion (exemple : GUILLOUART BOULLAND Lydie règle pour elle et pour GUILLOUART Brigitte). Elle doit recevoir **une seule attestation de paiement**, à son nom, couvrant l'ensemble de ce qu'elle a versé.

Les adhésions restent **strictement indépendantes** : un numéro, une ligne, une carte et un montant encaissé chacune. Le règlement est une information posée **par-dessus**, pas une fusion des adhésions.

### Critères d'acceptation

1. L'écran de modification d'une adhésion propose un champ **« Réglée par »** : l'adhésion de la personne qui a payé, choisie parmi les autres adhésions de la même saison. Vide par défaut.
2. L'attestation de l'adhésion payeuse couvre son adhésion **et** toutes celles qu'elle règle : une ligne par adhésion (adhérent, date, mode, montant) et un total en chiffres et en lettres.
3. Une adhésion réglée par une autre **n'émet pas** d'attestation : l'action est remplacée dans la liste par la mention « Réglée par … ». Aucune attestation en double ne peut être émise pour le même argent.
4. L'attestation groupée part aux destinataires de **l'adhésion payeuse** seulement.
5. Après envoi, la date d'envoi d'attestation et le chemin du PDF sont posés sur **toutes** les adhésions couvertes : la liste montre la mention sur chaque ligne concernée.
6. Avec une seule adhésion couverte, l'attestation est **identique** à aujourd'hui, au pixel près.

## Décisions

1. **Lien plutôt que table de règlements.** Une colonne auto-référente `reglee_par_adhesion_id` sur `adhesions`, et non une entité `reglements`. À 2–3 cas par saison, une table de règlements imposerait de refondre l'import, la saisie et la compta par adhésion pour un bénéfice nul.
2. **Attestation au seul payeur.** L'adhérent couvert ne reçoit rien : l'attestation suit l'argent, pas l'adhésion.
3. **Rien dans le classeur.** Le lien se saisit dans l'application. Le contrat d'import (`LecteurClasseur::COLONNES_OBLIGATOIRES`) est inchangé, et aucune discipline nouvelle n'est imposée à la trésorière. Une colonne `Regle_par` pourra être ajoutée plus tard si le cas devient fréquent.
4. **Les montants ne bougent pas.** Chaque adhésion garde son `montant_encaisse` : la compta par adhésion reste juste. Le total attesté est leur somme.
5. **Chaque ligne garde sa date et son mode**, ce qui couvre sans effort le règlement en plusieurs fois ou par moyens différents.

## Hypothèses

1. Migration additive : une colonne nullable `reglee_par_adhesion_id` sur `adhesions`, contrainte sur `adhesions`, remise à `null` si l'adhésion payeuse est supprimée. Aucune donnée existante n'est modifiée.
2. Les contrôles de l'attestation (carte envoyée, montant, date et mode de règlement) s'appliquent à **chaque** adhésion couverte ; le message de refus nomme celle qui bloque.
3. La variable `{{montant}}` du mail d'attestation vaut le **total couvert**. `{{date_reglement}}` et `{{mode_reglement}}` restent ceux de l'adhésion payeuse.
4. Le nom du fichier PDF reste construit sur l'adhésion payeuse.
5. Le lien est propre à une saison : une nouvelle saison repart sans aucun groupement.

## Cas limites

| Cas | Comportement attendu |
|---|---|
| Adhésion qui se désigne elle-même comme payeuse | Refus à la validation |
| Chaîne A → B → C | Refus : une adhésion déjà réglée par une autre ne peut pas être désignée comme payeuse |
| Adhésion payeuse d'une autre saison | Absente de la liste proposée, refusée à la validation |
| Adhésion payeuse supprimée | Le lien est remis à `null` ; les adhésions couvertes redeviennent autonomes |
| Une adhésion couverte n'a pas reçu sa carte | Refus nommant cette adhésion, comme pour une attestation simple |
| Attestation déjà envoyée, puis ajout d'une adhésion au groupe | Le renvoi régénère le PDF avec la nouvelle composition et repose les dates |
| Aucune adhésion couverte (cas courant) | Attestation individuelle, rendu inchangé |

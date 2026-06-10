# Plaquettes statiques (pack envoi PDF)

Déposez ici les PDF statiques qui seront **inclus automatiquement** dans le pack envoi généré par le service `pdf_pack_service` (endpoint `POST /v2/build-pack`).

## Plaquette A (toujours incluse)

- Nom par défaut : `plaquette_rym_holding.pdf`
- Personnalisable via `settings.plaquette_a_file` (env var `PLAQUETTE_A_FILE`).

## Plaquettes B (filiales)

Inclues automatiquement quand le scoring business remonte une filiale avec un score >= 50.

Nom attendu : `plaquette_<code_filiale_lowercase>.pdf`

Exemples :
- `plaquette_batirym.pdf`
- `plaquette_hb_assurance.pdf`
- `plaquette_sos.pdf`
- `plaquette_assistancia.pdf`
- `plaquette_clean_net.pdf`
- `plaquette_bruno.pdf`
- `plaquette_rym_partners.pdf`

## Ordre de fusion dans le pack

1. Courriers générés (propriétaire / syndic / commerce / avocat)
2. Checklists pièces
3. Autorisation coordination
4. Matrice assurance / Pré-budget BATIRYM (si générés)
5. **Plaquette A**
6. **Plaquette B** (filiale top score)
7. PDF source de l'arrêté (annexe)

## Notes

- Si un fichier est absent, un warning est ajouté au résultat (non bloquant).
- Les PDF doivent être compatibles PyMuPDF (la majorité des PDF standard le sont).
- Taille recommandée : < 5 Mo par plaquette pour garder le pack envoyable par email.

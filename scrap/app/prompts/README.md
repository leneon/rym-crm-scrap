# Prompts V2 — RYM HOLDING Pipeline

Chaque fichier correspond à une étape du pipeline. Le nom intègre la version.

| Fichier | Étape pipeline | Schéma output |
|---|---|---|
| `extract_facts_v1.txt` | `llm.extract_facts` | `ExtractedFacts` |
| `determine_regime_v1.txt` | `llm.determine_regime` | `RegimeHypothesis` |
| `business_score_v1.txt` | `business.score` | `DossierScore` |
| `courrier_proprietaire_v1.txt` | `llm.generate_docs` | `GeneratedDocument` |
| `rapport_strategique_v1.txt` | `llm.generate_docs` | `GeneratedDocument` |
| `qa_document_v1.txt` | `llm.qa_docs` | (score + flags) |

## Convention de versioning

- `_v1` : version initiale
- `_v2` : après recalibrage sur retours terrain
- Toujours créer un nouveau fichier, ne jamais écraser une version existante
- Le `prompt_version` est loggué dans `wbccgroup_event_log.prompt_version` à chaque appel

## Variables de substitution

Les prompts utilisent `{variable}` pour les injections dynamiques.
Le service appelant est responsable du rendu via `.format(**kwargs)` ou Jinja2.

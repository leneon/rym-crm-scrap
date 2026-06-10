"""
v2_schemas.py — Schémas Pydantic V2 pour Structured Outputs OpenAI
====================================================================
Ces schémas sont utilisés :
  1. En tant que `response_format` dans les appels OpenAI Responses API
     (json_schema strict=True)
  2. Comme modèles de validation interne du pipeline
  3. Pour la sérialisation dans wbccgroup_extraction_versionnee.extraction_data

Tous les champs Optional avec None par défaut pour tolérer les extractions
partielles. Le score de confiance est calculé à part par le service appelant.
"""

from __future__ import annotations

from enum import Enum
from typing import Any

from pydantic import BaseModel, Field


# ══════════════════════════════════════════════════════════════════════════════
# Énumérations partagées
# ══════════════════════════════════════════════════════════════════════════════

class TypeArrete(str, Enum):
    PERIL_IMMINENT       = "PERIL_IMMINENT"
    PERIL_ORDINAIRE      = "PERIL_ORDINAIRE"
    INSALUBRITE          = "INSALUBRITE"
    MISE_EN_SECURITE     = "MISE_EN_SECURITE"
    INTERDICTION_OCCUPER = "INTERDICTION_OCCUPER"
    EVACUATION           = "EVACUATION"
    MISE_EN_DEMEURE      = "MISE_EN_DEMEURE"
    FERMETURE_ADMIN      = "FERMETURE_ADMIN"
    INCONNU              = "INCONNU"


class RegimeImmo(str, Enum):
    COPROPRIETE          = "copropriete"
    COPROPRIETE_PROBABLE = "copropriete_probable"
    INDIVISION           = "indivision"
    MONOPROPRIETE        = "monopropriete"
    MIXTE                = "mixte"
    INCONNU              = "inconnu"


class RoleActeur(str, Enum):
    PROPRIETAIRE         = "proprietaire"
    COPROPRIETAIRE       = "coproprietaire"
    SYNDIC               = "syndic"
    LOCATAIRE            = "locataire"
    OCCUPANT             = "occupant"
    COMMERCE             = "commerce"
    AVOCAT               = "avocat"
    EXPERT               = "expert"
    MAIRIE               = "mairie"
    AUTRE                = "autre"


class FilialeCode(str, Enum):
    SOS             = "SOS"
    BATIRYM         = "BATIRYM"
    HB_ASSURANCE    = "HB_ASSURANCE"
    ASSISTANCIA     = "ASSISTANCIA"
    CLEAN_NET       = "CLEAN_NET"
    BRUNO           = "BRUNO"
    RYM_PARTNERS    = "RYM_PARTNERS"


class CanalEnvoi(str, Enum):
    POSTAL          = "postal"
    EMAIL           = "email"
    SMS             = "sms"
    WHATSAPP        = "whatsapp"
    NOTE_INTERNE    = "note_interne"
    APPEL           = "appel"


class SendStatus(str, Enum):
    DRAFT           = "draft"
    READY           = "ready"
    APPROVED        = "approved"
    SENT            = "sent"
    FAILED          = "failed"
    CANCELED        = "canceled"


# ══════════════════════════════════════════════════════════════════════════════
# Sous-schémas communs
# ══════════════════════════════════════════════════════════════════════════════

class AdresseExtraite(BaseModel):
    """Adresse telle qu'extraite du texte de l'arrêté."""
    numero_voie:    str | None = None
    voie:           str | None = None
    complement:     str | None = None
    code_postal:    str | None = None
    commune:        str | None = None
    departement:    str | None = None
    adresse_brute:  str | None = Field(None, description="Texte brut si parsing impossible")


class LotTouche(BaseModel):
    """Lot ou appartement mentionné dans l'arrêté."""
    lot_label:      str | None = None   # "Appartement 3", "Lot 12", "Commerce RDC"
    etage:          str | None = None   # "3ème étage", "RDC"
    description:    str | None = None


class PartieCommune(BaseModel):
    """Partie commune affectée."""
    zone:           str | None = None   # "Escalier A", "Façade principale", "Toiture"
    description:    str | None = None


class Desordre(BaseModel):
    """Désordre identifié dans l'arrêté."""
    zone:           str | None = None   # Localisation du désordre
    nature:         str | None = None   # Description du problème
    gravite:        str | None = None   # "critique", "important", "modéré"


class Prescription(BaseModel):
    """Travaux ou mesure prescrite."""
    description:    str
    delai_jours:    int | None  = None  # Délai en jours si mentionné
    delai_texte:    str | None  = None  # Texte brut du délai
    responsable:    str | None  = None  # Qui doit exécuter


class Sanction(BaseModel):
    """Sanction ou astreinte prévue."""
    type_sanction:  str | None  = None  # "astreinte journalière", "expulsion", "substitution"
    montant_eur:    float | None = None # Montant si mentionné
    description:    str | None  = None


class ActeurExtrait(BaseModel):
    """
    Personne ou entité nommée dans l'arrêté.
    Peut être physique ou morale.
    """
    nom_complet:    str | None  = None
    prenom:         str | None  = None  # Personnes physiques
    nom:            str | None  = None
    raison_sociale: str | None  = None  # Sociétés/syndics
    role:           RoleActeur  = RoleActeur.AUTRE
    adresse:        str | None  = None
    email:          str | None  = None
    telephone:      str | None  = None
    siret:          str | None  = None
    numero_lot:     str | None  = None  # Si copropriétaire d'un lot précis
    source_extrait: str | None  = None  # Citation textuelle d'où est tiré l'acteur


# ══════════════════════════════════════════════════════════════════════════════
# SCHÉMA 1 — ExtractedFacts (output de llm.extract_facts)
# ══════════════════════════════════════════════════════════════════════════════

class ExtractedFacts(BaseModel):
    """
    Faits extraits de l'arrêté par le LLM (Structured Outputs).
    Utilisé comme response_format pour l'appel OpenAI.
    """

    # ── Identification arrêté ─────────────────────────────────────────────────
    numero_arrete:          str | None = Field(None, description="Numéro officiel de l'arrêté")
    type_arrete:            TypeArrete = Field(TypeArrete.INCONNU, description="Type classifié")
    date_signature:         str | None = Field(None, description="Date signature au format YYYY-MM-DD si possible")
    date_notification:      str | None = Field(None, description="Date de notification")
    date_publication:       str | None = Field(None, description="Date de publication officielle")
    autorite_emettrice:     str | None = Field(None, description="Autorité signataire (mairie, préfecture…)")
    autorite_type:          str | None = Field(None, description="MAIRE|PREFET|DDT|ARS|AUTRE")
    commune:                str | None = None
    departement:            str | None = None
    code_postal:            str | None = None

    # ── Immeuble concerné ─────────────────────────────────────────────────────
    adresse_immeuble:       AdresseExtraite | None = None
    lots_touches:           list[LotTouche]    = Field(default_factory=list)
    parties_communes:       list[PartieCommune]= Field(default_factory=list)

    # ── Désordres et prescriptions ────────────────────────────────────────────
    desordres:              list[Desordre]     = Field(default_factory=list)
    prescriptions:          list[Prescription] = Field(default_factory=list)
    sanctions:              list[Sanction]     = Field(default_factory=list)
    delai_execution_jours:  int | None         = Field(None, description="Délai global d'exécution en jours")
    evacuation_ordonnee:    bool               = Field(False, description="Evacuation des occupants ordonnée")
    interdiction_occuper:   bool               = Field(False, description="Interdiction d'occuper prononcée")

    # ── Acteurs nommés ────────────────────────────────────────────────────────
    acteurs:                list[ActeurExtrait]= Field(default_factory=list)

    # ── Méta extraction ───────────────────────────────────────────────────────
    resume_arrete:          str | None         = Field(None, description="Résumé factuel en 2-3 phrases")
    mots_cles:              list[str]          = Field(default_factory=list)
    flags_attention:        list[str]          = Field(default_factory=list,
                                                description="Points nécessitant une vérification humaine")
    extraction_partielle:   bool               = Field(False,
                                                description="True si le texte était illisible ou tronqué")


# ══════════════════════════════════════════════════════════════════════════════
# SCHÉMA 2 — RegimeHypothesis (output de llm.determine_regime)
# ══════════════════════════════════════════════════════════════════════════════

class RegimeEvidence(BaseModel):
    """Élément de preuve pour l'inférence du régime."""
    texte_source:   str         # Citation ou passage qui motive l'inférence
    poids:          str         # "fort", "moyen", "faible"
    note:           str | None  = None


class RegimeHypothesis(BaseModel):
    """
    Hypothèse de régime immobilier inférée par le LLM.
    Utilisé comme response_format pour l'appel OpenAI.
    """
    regime:                 RegimeImmo  = RegimeImmo.INCONNU
    confidence:             int         = Field(0, ge=0, le=100,
                                          description="Score de confiance 0-100")
    evidence:               list[RegimeEvidence] = Field(default_factory=list)
    syndicat_mentionne:     bool        = False
    reglcop_mentionne:      bool        = Field(False,
                                          description="Règlement de copropriété mentionné")
    lots_numerotes:         bool        = Field(False,
                                          description="Lots numérotés présents")
    plusieurs_proprietaires:bool        = False
    succession_visible:     bool        = False
    points_a_verifier:      list[str]   = Field(default_factory=list,
                                          description="Questions à clarifier par l'humain si confiance < 75")


# ══════════════════════════════════════════════════════════════════════════════
# SCHÉMA 3 — DossierScore (output de business.score)
# ══════════════════════════════════════════════════════════════════════════════

class FilialeScore(BaseModel):
    """Score d'opportunité pour une filiale."""
    filiale:        FilialeCode
    score:          int         = Field(0, ge=0, le=100)
    signaux:        list[str]   = Field(default_factory=list,
                                  description="Signaux déclencheurs identifiés")
    priorite:       str         = Field("normale",
                                  description="critique|haute|normale|basse")
    recommandation: str | None  = None


class DossierScore(BaseModel):
    """
    Matrice des scores d'opportunités pour les 7 filiales.
    Calculé à partir du dossier_360.
    """
    filiales:               list[FilialeScore]   = Field(default_factory=list)
    score_global:           int                  = Field(0, ge=0, le=100,
                                                    description="Score agrégé toutes filiales")
    urgence_score:          int                  = Field(0, ge=0, le=100)
    dossier_chaud:          bool                 = Field(False,
                                                    description="True si score_global >= 70")
    actions_prioritaires:   list[str]            = Field(default_factory=list)
    # Données de contexte pour la génération documentaire
    resume_opportunites:    str | None           = None


# ══════════════════════════════════════════════════════════════════════════════
# SCHÉMA 4 — GeneratedDocument (output de llm.generate_docs)
# ══════════════════════════════════════════════════════════════════════════════

class PieceJointe(BaseModel):
    """Pièce jointe à inclure dans l'envoi."""
    nom_fichier:    str
    type_pj:        str         # "plaquette_a", "plaquette_b", "pdf_arrete", "fiche_technique"
    description:    str | None  = None


class GeneratedDocument(BaseModel):
    """
    Document généré par le LLM (courrier, fiche, rapport…).
    Utilisé pour la validation QA et le stockage dans wbccgroup_document_genere.
    """
    document_type:          str             # "courrier_proprietaire", "fiche_cible", "rapport_strategique"…
    channel:                CanalEnvoi      = CanalEnvoi.NOTE_INTERNE

    # Destinataire
    recipient_nom:          str | None      = None
    recipient_role:         RoleActeur      = RoleActeur.AUTRE
    recipient_adresse:      str | None      = None
    recipient_email:        str | None      = None

    # Contenu
    sujet:                  str | None      = None
    corps_texte:            str             = ""   # Version texte brut (postal/SMS)
    corps_html:             str | None      = None  # Version HTML (email)

    # Pièces jointes
    pieces_jointes:         list[PieceJointe] = Field(default_factory=list)

    # Méta génération
    prompt_version:         str | None      = None
    model_used:             str | None      = None
    ton:                    str             = Field("empathique_solution",
                                              description="Ton rédactionnel utilisé")
    validation_humaine_requise: bool        = Field(True,
                                              description="Toujours True pour 1er envoi externe")

    # QA (rempli par llm.qa_docs)
    qa_score:               int | None      = None
    qa_flags:               list[str]       = Field(default_factory=list)
    qa_ok:                  bool            = Field(False,
                                              description="True si qa_score >= 75")


# ══════════════════════════════════════════════════════════════════════════════
# SCHÉMA 5 — Dossier360 (agrégateur central du pipeline)
# ══════════════════════════════════════════════════════════════════════════════

class ImmeubleResume(BaseModel):
    """Résumé de l'immeuble pour le dossier 360."""
    id_immeuble:            int | None      = None
    adresse_complete:       str | None      = None
    adresse_norm:           str | None      = None
    building_key:           str | None      = None
    regime:                 RegimeImmo      = RegimeImmo.INCONNU
    regime_confidence:      int             = 0
    lots_touches:           list[LotTouche]     = Field(default_factory=list)
    parties_communes:       list[PartieCommune] = Field(default_factory=list)
    coordonnees_gps:        dict[str, float] | None = None  # {"lat": 48.8, "lon": 2.3}


class ContactResume(BaseModel):
    """Résumé d'un contact pour le dossier 360."""
    id_contact:             int | None      = None
    id_company:             int | None      = None
    nom_complet:            str | None      = None
    role:                   RoleActeur      = RoleActeur.AUTRE
    email:                  str | None      = None
    telephone:              str | None      = None
    adresse:                str | None      = None
    canaux_disponibles:     list[CanalEnvoi]= Field(default_factory=list)
    historique_crm:         list[dict[str, Any]] = Field(default_factory=list)


class Dossier360(BaseModel):
    """
    Objet agrégateur central — source unique pour la génération documentaire,
    le scoring filiales et la planification des tâches.
    Assemblé par dossier_360_service.py.
    """
    # Clé de corrélation
    dossier_key:            str             = ""   # building_key + "_" + id_arrete
    correlation_id:         str             = ""

    # Arrêté
    id_arrete:              int | None      = None
    numero_arrete:          str | None      = None
    faits_extraits:         ExtractedFacts | None = None

    # Immeuble
    immeuble:               ImmeubleResume | None = None

    # Contacts
    contacts:               list[ContactResume] = Field(default_factory=list)

    # Scoring filiales (rempli par business.score)
    scores:                 DossierScore | None = None

    # Documents générés (rempli par doc.plan + llm.generate_docs)
    documents:              list[GeneratedDocument] = Field(default_factory=list)

    # Métadonnées pipeline
    pipeline_step:          str             = "init"
    pipeline_confidence:    int             = 0
    anciennete_bucket:      str | None      = None
    delais_restants_jours:  int | None      = None
    review_required:        bool            = False
    review_reasons:         list[str]       = Field(default_factory=list)

    def score_for(self, filiale: FilialeCode) -> int:
        """Retourne le score d'une filiale, 0 si non calculé."""
        if not self.scores:
            return 0
        for fs in self.scores.filiales:
            if fs.filiale == filiale:
                return fs.score
        return 0

    def top_filiales(self, n: int = 3) -> list["FilialeScore"]:
        """Retourne les n filiales avec les meilleurs scores."""
        if not self.scores:
            return []
        return sorted(self.scores.filiales, key=lambda f: f.score, reverse=True)[:n]

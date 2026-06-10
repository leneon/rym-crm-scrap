from __future__ import annotations

from sqlalchemy import Date, DateTime, Float, Integer, String, Text, func
from sqlalchemy.orm import DeclarativeBase, Mapped, mapped_column


class Base(DeclarativeBase):
    pass


_WBCC_TABLE_ARGS = {"extend_existing": True}


class WbccArrete(Base):
    """
    Table à créer (WBCC): arrêtés.
    Dédoublonnage applicatif via `numeroArrete` (hash stable).
    """

    __tablename__ = "wbccgroup_arrete"
    __table_args__ = _WBCC_TABLE_ARGS

    idArrete: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    numeroArrete: Mapped[str] = mapped_column(String(64), nullable=False)
    titreArrete: Mapped[str | None] = mapped_column(String(1024), nullable=True)
    typeArrete: Mapped[str | None] = mapped_column(String(255), nullable=True)
    dateArrete: Mapped[object | None] = mapped_column(Date, nullable=True)
    texteIntegral: Mapped[str | None] = mapped_column(Text, nullable=True)
    urlSource: Mapped[str | None] = mapped_column(String(2048), nullable=True)
    # Chemin relatif (depuis scrap/) vers le fichier PDF local, ex: "data/pdf/portal_id/sha256.pdf"
    pdfPath: Mapped[str | None] = mapped_column(String(1024), nullable=True)
    dateCreation: Mapped[object] = mapped_column(DateTime, nullable=False, server_default=func.now())
    departementArrete: Mapped[str | None] = mapped_column("departementArrete", String(100), nullable=True)
    communeArrete: Mapped[str | None] = mapped_column("communeArrete", String(100), nullable=True)
    autoriteType: Mapped[str | None] = mapped_column("autoriteType", String(50), nullable=True)
    autoriteEmettrice: Mapped[str | None] = mapped_column(String(255), nullable=True)


class WbccArreteImmeuble(Base):
    """
    Table à créer (WBCC): lien arrêté -> immeuble.
    """

    __tablename__ = "wbccgroup_arrete_immeuble"
    __table_args__ = _WBCC_TABLE_ARGS

    idArreteImmeuble: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    idArreteF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    idImmeubleF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    confidence: Mapped[float | None] = mapped_column(Float, nullable=True)
    sourceExcerpt: Mapped[str | None] = mapped_column(Text, nullable=True)
    extractor: Mapped[str | None] = mapped_column(String(64), nullable=True)
    dateAssociation: Mapped[object] = mapped_column(DateTime, nullable=False, server_default=func.now())


class WbccImmeuble(Base):
    """
    Mapping vers le schéma "réel" fourni par l'utilisateur.
    Table CRM/ERP externe (pas de FK / MyISAM).
    """

    __tablename__ = "wbccgroup_immeuble"
    __table_args__ = _WBCC_TABLE_ARGS

    # Table existante: dans le schéma fourni (`gestion_arrete.sql`), `idImmeuble` est AUTO_INCREMENT.
    # On laisse MySQL assigner l'ID pour éviter les collisions de PK.
    idImmeuble: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    numeroImmeuble: Mapped[str | None] = mapped_column(String(255), nullable=True)
    codeImmeuble: Mapped[str | None] = mapped_column(String(200), nullable=True)
    adresse: Mapped[str | None] = mapped_column(Text, nullable=True)
    adresse2: Mapped[str | None] = mapped_column(Text, nullable=True)
    adresse3: Mapped[str | None] = mapped_column(String(255), nullable=True)
    lot: Mapped[str | None] = mapped_column(String(255), nullable=True)
    codePostal: Mapped[str | None] = mapped_column(String(25), nullable=True)
    ville: Mapped[str | None] = mapped_column(String(100), nullable=True)
    departement: Mapped[str | None] = mapped_column(String(255), nullable=True)
    region: Mapped[str | None] = mapped_column(String(255), nullable=True)
    pays: Mapped[str | None] = mapped_column(String(255), nullable=True)
    codeInseeCommune: Mapped[str | None] = mapped_column(String(10), nullable=True)
    communeCode: Mapped[str | None] = mapped_column(String(10), nullable=True)
    communeNom: Mapped[str | None] = mapped_column(String(100), nullable=True)
    departementCode: Mapped[str | None] = mapped_column(String(10), nullable=True)
    regionCode: Mapped[str | None] = mapped_column(String(10), nullable=True)
    referenceCadastrale1: Mapped[str | None] = mapped_column(String(50), nullable=True)
    commentaire: Mapped[str | None] = mapped_column(Text, nullable=True)
    latitude: Mapped[float | None] = mapped_column(Float, nullable=True)
    longitude: Mapped[float | None] = mapped_column(Float, nullable=True)
    createDate: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())
    editDate: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())
    etatImmeuble: Mapped[int] = mapped_column(Integer, nullable=False, server_default="1")


class WbccContact(Base):
    __tablename__ = "wbccgroup_contact"
    __table_args__ = _WBCC_TABLE_ARGS

    idContact: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)

    numeroContact: Mapped[str | None] = mapped_column(String(100), nullable=True)
    prenom: Mapped[str | None] = mapped_column(String(255), nullable=True)
    nom: Mapped[str | None] = mapped_column(String(255), nullable=True)
    poste: Mapped[str | None] = mapped_column(String(255), nullable=True)
    tel: Mapped[str | None] = mapped_column(String(50), nullable=True)
    email: Mapped[str | None] = mapped_column(String(255), nullable=True)
    adresse: Mapped[str | None] = mapped_column(Text, nullable=True)
    codePostal: Mapped[str | None] = mapped_column(String(25), nullable=True)
    ville: Mapped[str | None] = mapped_column(String(255), nullable=True)
    commentaire: Mapped[str | None] = mapped_column(Text, nullable=True)
    statut: Mapped[str | None] = mapped_column(String(255), nullable=True)
    civilite: Mapped[str | None] = mapped_column(String(50), nullable=True)

    dateCreation: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())
    dateEdition: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())
    etatContact: Mapped[int] = mapped_column(Integer, nullable=False)


class WbccHistory(Base):
    __tablename__ = "wbccgroup_history"
    __table_args__ = _WBCC_TABLE_ARGS

    idHistorique: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)

    action: Mapped[str] = mapped_column(String(255), nullable=False)
    nomComplet: Mapped[str] = mapped_column(String(255), nullable=False)
    # table observée: TIMESTAMP default current_timestamp
    dateAction: Mapped[object] = mapped_column(DateTime, nullable=False, server_default=func.now())
    heureAction: Mapped[object | None] = mapped_column(DateTime, nullable=True)

    idUtilisateurF: Mapped[int] = mapped_column(Integer, nullable=False)

    idOpportunityF: Mapped[int | None] = mapped_column(Integer, nullable=True)
    idContactF: Mapped[int | None] = mapped_column(Integer, nullable=True)
    idCompanyF: Mapped[int | None] = mapped_column(Integer, nullable=True)
    idImmeubleF: Mapped[int | None] = mapped_column(Integer, nullable=True)
    idBoiteMailF: Mapped[int | None] = mapped_column(Integer, nullable=True)
    idActivityF: Mapped[int | None] = mapped_column(Integer, nullable=True)
    idBoiteSmsF: Mapped[int | None] = mapped_column(Integer, nullable=True)
    idBoiteWhatsappF: Mapped[int | None] = mapped_column(Integer, nullable=True)


class WbccContactImmeuble(Base):
    __tablename__ = "wbccgroup_contact_immeuble"
    __table_args__ = _WBCC_TABLE_ARGS

    idContactImmeuble: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    numeroContactImmeuble: Mapped[str | None] = mapped_column(String(50), nullable=True)
    idImmeubleF: Mapped[int | None] = mapped_column(Integer, index=True, nullable=True)
    idContactF: Mapped[int | None] = mapped_column(Integer, index=True, nullable=True)
    liaison: Mapped[str | None] = mapped_column(String(255), nullable=True)


class WbccCompany(Base):
    """
    Table WBCC existante: sociétés.
    NB: on ne crée pas cette table; on ne fait que lire/écrire dedans.
    """

    __tablename__ = "wbccgroup_company"
    __table_args__ = _WBCC_TABLE_ARGS

    idCompany: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    numeroCompany: Mapped[str | None] = mapped_column(String(255), nullable=True)
    numeroRCS: Mapped[str | None] = mapped_column(String(255), nullable=True)
    villeRCS: Mapped[str | None] = mapped_column(String(255), nullable=True)
    name: Mapped[str | None] = mapped_column(String(255), nullable=True)
    email: Mapped[str | None] = mapped_column(String(255), nullable=True)
    businessPhone: Mapped[str | None] = mapped_column(String(255), nullable=True)
    businessLine1: Mapped[str | None] = mapped_column(String(255), nullable=True)
    businessLine2: Mapped[str | None] = mapped_column(Text, nullable=True)
    businessPostalCode: Mapped[str | None] = mapped_column(String(255), nullable=True)
    businessCity: Mapped[str | None] = mapped_column(String(255), nullable=True)
    webaddress: Mapped[str | None] = mapped_column(String(255), nullable=True)
    commentaire: Mapped[str | None] = mapped_column(Text, nullable=True)
    category: Mapped[str | None] = mapped_column(String(255), nullable=True)
    auteur: Mapped[str | None] = mapped_column(String(255), nullable=True)


class WbccCompanyImmeuble(Base):
    __tablename__ = "wbccgroup_company_immeuble"
    __table_args__ = _WBCC_TABLE_ARGS

    idCompanyImmeuble: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    numeroCompanyImmeuble: Mapped[str | None] = mapped_column(String(50), nullable=True)
    idCompanyF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    idImmeubleF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    liaison: Mapped[str | None] = mapped_column(String(255), nullable=True)


class WbccCompanyContact(Base):
    __tablename__ = "wbccgroup_company_contact"
    __table_args__ = _WBCC_TABLE_ARGS

    idCompanyContact: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    idContactF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    idCompanyF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    dateAssociation: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())


class WbccDocument(Base):
    """Table wbccgroup_document — documents liés aux contacts/sociétés."""

    __tablename__ = "wbccgroup_document"
    __table_args__ = _WBCC_TABLE_ARGS

    idDocument: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    numeroDocument: Mapped[str | None] = mapped_column(String(255), nullable=True)
    nomDocument: Mapped[str | None] = mapped_column(String(1024), nullable=True)
    urlDocument: Mapped[str | None] = mapped_column(String(2048), nullable=True)
    createDate: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())
    auteur: Mapped[str | None] = mapped_column(String(255), nullable=True)
    idUtilisateurF: Mapped[int | None] = mapped_column(Integer, nullable=True)
    source: Mapped[str | None] = mapped_column(String(50), nullable=True)
    urlDossier: Mapped[str | None] = mapped_column(String(2048), nullable=True)
    etatDocument: Mapped[int | None] = mapped_column(Integer, nullable=True, default=1)
    publie: Mapped[int | None] = mapped_column(Integer, nullable=True, default=1)
    isDeleted: Mapped[int | None] = mapped_column(Integer, nullable=True, default=0)


class WbccContactDocument(Base):
    """Liaison wbccgroup_contact_document — document ↔ contact."""

    __tablename__ = "wbccgroup_contact_document"
    __table_args__ = _WBCC_TABLE_ARGS

    idContactDocument: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    idDocumentF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    idContactF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    dateAjout: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())


class WbccCompanyDocument(Base):
    """Liaison wbccgroup_company_document — document ↔ société."""

    __tablename__ = "wbccgroup_company_document"
    __table_args__ = _WBCC_TABLE_ARGS

    idCompanyDocument: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    idDocumentF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    idCompanyF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    dateAjout: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())


class WbccImmeubleDocument(Base):
    """Liaison wbccgroup_immeuble_document — document ↔ immeuble."""

    __tablename__ = "wbccgroup_immeuble_document"
    __table_args__ = _WBCC_TABLE_ARGS

    idImmeubleDocument: Mapped[int] = mapped_column(Integer, primary_key=True, autoincrement=True)
    idDocumentF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    idImmeubleF: Mapped[int] = mapped_column(Integer, index=True, nullable=False)
    dateAjout: Mapped[object | None] = mapped_column(DateTime, nullable=True, server_default=func.now())


#
# NB: Les tables internes "immeubles"/"arretes" ne sont plus utilisées ici.
#



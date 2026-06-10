from __future__ import annotations

import logging

from sqlalchemy import text

from app.models.db import engine

_log = logging.getLogger(__name__)
from app.models.tables import (
    Base,
    WbccArrete,
    WbccArreteImmeuble,
    WbccDocument,
    WbccContactDocument,
    WbccCompanyDocument,
    WbccImmeubleDocument,
)


def _ensure_pk_autoincrement(conn, table: str, column: str) -> None:
    """
    Les tables WBCC héritées peuvent avoir un INT PK sans AUTO_INCREMENT : chaque INSERT
    omettant la clé reçoit alors 0 par défaut → 1062 « Duplicata … PRIMARY » au 2e enregistrement.
    """
    row = conn.execute(
        text(
            """
            SELECT COLUMN_TYPE, EXTRA, COLUMN_KEY
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = :table_name
              AND COLUMN_NAME = :column_name
            """
        ),
        {"table_name": table, "column_name": column},
    ).first()
    if not row:
        return
    col_type, extra, col_key = row[0], (row[1] or ""), (row[2] or "")
    if "auto_increment" in extra.lower():
        return
    if col_key.upper() != "PRI":
        return
    _log.warning(
        "%s.%s est PK sans AUTO_INCREMENT — correction (ALTER MODIFY … AUTO_INCREMENT).",
        table,
        column,
    )
    conn.execute(
        text(f"ALTER TABLE `{table}` MODIFY COLUMN `{column}` {col_type} NOT NULL AUTO_INCREMENT")
    )


def _add_column_if_missing(conn, table: str, column: str, definition: str) -> None:
    """Ajoute une colonne à une table si elle n'existe pas déjà."""
    cols = conn.execute(
        text(
            f"""
            SELECT COLUMN_NAME
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = :table_name
            """
        ),
        {"table_name": table},
    ).fetchall()
    existing = {c[0].lower() for c in cols}
    if column.lower() not in existing:
        conn.execute(text(f"ALTER TABLE {table} ADD COLUMN {column} {definition}"))


def create_tables() -> None:
    # Ne créer que les tables manquantes dont on est propriétaire.
    # Les tables WBCC existantes (contact/immeuble/...) ne doivent pas être modifiées ici.
    Base.metadata.create_all(
        bind=engine,
        tables=[
            WbccArrete.__table__,
            WbccArreteImmeuble.__table__,
            WbccDocument.__table__,
            WbccContactDocument.__table__,
            WbccCompanyDocument.__table__,
            WbccImmeubleDocument.__table__,
        ],
    )

    # Ajouter colonnes manquantes (si table déjà créée avant un changement de modèle)
    with engine.begin() as conn:
        _ensure_pk_autoincrement(conn, "wbccgroup_arrete", "idArrete")
        _ensure_pk_autoincrement(conn, "wbccgroup_arrete_immeuble", "idArreteImmeuble")

        # wbccgroup_arrete
        _add_column_if_missing(conn, "wbccgroup_arrete", "titreArrete", "varchar(1024) NULL")
        _add_column_if_missing(conn, "wbccgroup_arrete", "pdfPath", "varchar(1024) NULL COMMENT 'Chemin relatif depuis scrap/ vers le PDF local'")
        _add_column_if_missing(conn, "wbccgroup_arrete", "departementArrete", "varchar(100) NULL")
        _add_column_if_missing(conn, "wbccgroup_arrete", "communeArrete", "varchar(100) NULL")
        _add_column_if_missing(conn, "wbccgroup_arrete", "autoriteType", "varchar(50) NULL")
        _add_column_if_missing(conn, "wbccgroup_arrete", "autoriteEmettrice", "varchar(255) NULL")

        # wbccgroup_immeuble
        _add_column_if_missing(conn, "wbccgroup_immeuble", "lot", "varchar(255) NULL")
        _add_column_if_missing(conn, "wbccgroup_immeuble", "latitude", "double NULL")
        _add_column_if_missing(conn, "wbccgroup_immeuble", "longitude", "double NULL")
        _add_column_if_missing(conn, "wbccgroup_immeuble", "codeInseeCommune", "varchar(10) NULL")
        _add_column_if_missing(conn, "wbccgroup_immeuble", "communeCode", "varchar(10) NULL")
        _add_column_if_missing(conn, "wbccgroup_immeuble", "communeNom", "varchar(100) NULL")
        _add_column_if_missing(conn, "wbccgroup_immeuble", "departementCode", "varchar(10) NULL")
        _add_column_if_missing(conn, "wbccgroup_immeuble", "regionCode", "varchar(10) NULL")

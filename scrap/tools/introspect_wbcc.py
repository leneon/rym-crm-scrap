from __future__ import annotations

import sys

from sqlalchemy import create_engine, text

from app.core.settings import settings


def main(argv: list[str] | None = None) -> None:
    argv = list(argv or [])
    show_create = False
    if "--show-create" in argv:
        show_create = True
        argv = [a for a in argv if a != "--show-create"]
    engine = create_engine(settings.mysql_dsn, pool_pre_ping=True)
    db_default = engine.url.database
    db = argv[0] if argv else db_default
    tables = argv[1:] or [
        "wbccgroup_arrete",
        "wbccgroup_arrete_immeuble",
        "wbccgroup_contact_immeuble",
    ]

    sql_find = text(
        """
        SELECT TABLE_SCHEMA, TABLE_NAME
        FROM INFORMATION_SCHEMA.TABLES
        WHERE (
            TABLE_NAME IN :tables
            OR LOWER(TABLE_NAME) LIKE 'wbccgroup_arrete%'
            OR LOWER(TABLE_NAME) LIKE '%arrete%'
            OR LOWER(TABLE_NAME) LIKE '%contact_immeuble%'
            OR LOWER(TABLE_NAME) LIKE '%arrete_immeuble%'
          )
        ORDER BY TABLE_SCHEMA, TABLE_NAME
        """
    )

    sql_find_in_schema = text(
        """
        SELECT TABLE_NAME
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = :db
          AND (LOWER(TABLE_NAME) LIKE '%arrete%' OR LOWER(TABLE_NAME) LIKE '%immeuble%')
        ORDER BY TABLE_NAME
        """
    )

    sql_find_any_arrete = text(
        """
        SELECT TABLE_SCHEMA, TABLE_NAME
        FROM INFORMATION_SCHEMA.TABLES
        WHERE LOWER(TABLE_NAME) LIKE '%arrete%'
          AND TABLE_SCHEMA NOT IN ('information_schema', 'mysql', 'performance_schema', 'sys')
        ORDER BY TABLE_SCHEMA, TABLE_NAME
        """
    )

    sql_cols = text(
        """
        SELECT
            TABLE_NAME,
            COLUMN_NAME,
            COLUMN_TYPE,
            IS_NULLABLE,
            COLUMN_KEY,
            EXTRA
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = :db
          AND TABLE_NAME IN :tables
        ORDER BY TABLE_NAME, ORDINAL_POSITION
        """
    )

    sql_pk = text(
        """
        SELECT
            TABLE_NAME,
            COLUMN_NAME,
            ORDINAL_POSITION
        FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = :db
          AND TABLE_NAME IN :tables
          AND CONSTRAINT_NAME = 'PRIMARY'
        ORDER BY TABLE_NAME, ORDINAL_POSITION
        """
    )

    with engine.connect() as c:
        found = c.execute(sql_find, {"tables": tuple(tables)}).fetchall()
        found_in_schema = c.execute(sql_find_in_schema, {"db": db}).fetchall()
        any_arrete = c.execute(sql_find_any_arrete).fetchall()
        cols = c.execute(sql_cols, {"db": db, "tables": tuple(tables)}).fetchall()
        pks = c.execute(sql_pk, {"db": db, "tables": tuple(tables)}).fetchall()
        show_creates = {}
        if show_create:
            for t in tables[:10]:
                try:
                    r = c.execute(text(f"SHOW CREATE TABLE `{db}`.`{t}`")).fetchone()
                    if r and len(r) >= 2:
                        show_creates[t] = r[1]
                except Exception as exc:  # noqa: BLE001
                    show_creates[t] = f"<<error: {exc}>>"

    print("DB (dsn) =", db_default)
    print("DB (inspecting) =", db)
    print("\n### Found in server (any schema)")
    if not found:
        print("- (none)")
    else:
        for schema, name in found:
            print(f"- {schema}.{name}")

    print("\n### Tables in schema matching '%arrete%' or '%immeuble%'")
    if not found_in_schema:
        print("- (none)")
    else:
        for (name,) in found_in_schema:
            print(f"- {db}.{name}")

    print("\n### Any tables containing 'arrete' (all schemas)")
    if not any_arrete:
        print("- (none)")
    else:
        for schema, name in any_arrete[:200]:
            print(f"- {schema}.{name}")
        if len(any_arrete) > 200:
            print(f"- ... ({len(any_arrete)} total)")

    print("\n### Primary keys")
    pk_map: dict[str, list[str]] = {}
    for t, col, _pos in pks:
        pk_map.setdefault(t, []).append(col)
    for t in tables:
        print(f"- {t}: {pk_map.get(t) or []}")

    print("\n### Columns")
    cur = None
    for t, col, ctype, nullable, ckey, extra in cols:
        if cur != t:
            cur = t
            print(f"\n## {cur}")
        nn = "NULL" if nullable == "YES" else "NOT NULL"
        print(f"- {col} {ctype} {nn} {ckey or ''} {extra or ''}".rstrip())

    if show_create:
        print("\n### SHOW CREATE TABLE (raw)")
        for t in tables[:10]:
            if t in show_creates:
                print(f"\n## {db}.{t}")
                print(show_creates[t])


if __name__ == "__main__":
    main(sys.argv[1:])



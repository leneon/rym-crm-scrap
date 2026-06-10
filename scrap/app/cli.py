from __future__ import annotations

import argparse
import json

from app.core.settings import settings
from app.services.phase1_service import run_phase1
from app.services.phase2_service import run_phase2
from app.services.phase3_service import run_phase3
from app.services.phase4_service import run_phase4


def main() -> None:
    parser = argparse.ArgumentParser(prog="webdelib-scraper")
    sub = parser.add_subparsers(dest="cmd", required=True)

    p1 = sub.add_parser("phase1", help="Phase 1: find accessible WebDelib portals and save JSON")
    p1.add_argument("--limit", type=int, default=settings.phase1_limit_communes)

    p2 = sub.add_parser(
        "phase2",
        help="Phase 2: scrape arretes from portals JSON into MySQL, download PDFs, extract text/OCR",
    )
    p2.add_argument("--json", dest="json_path", default=settings.phase1_json_path)

    p3 = sub.add_parser(
        "phase3",
        help="Phase 3: extract buildings/persons from Arrete.pdf_text into MySQL",
    )
    p3.add_argument("--limit", type=int, default=None)
    p3.add_argument("--only-today", action="store_true", help="Only process arrêtés from today")
    p3.add_argument("--region", type=str, default=None, help="Filter by region name (ex: 'Ile-de-France')")
    p3.add_argument(
        "--departement",
        type=str,
        default=None,
        help="Filter by departement name (ex: 'Seine-Saint-Denis')",
    )
    p3.add_argument(
        "--commune",
        type=str,
        default=None,
        help="Filter by commune/city name (ex: 'Saint-Denis')",
    )

    p4 = sub.add_parser(
        "phase4",
        help="Phase 4: search contacts (agencies, syndics, owners) from building address",
    )
    p4.add_argument("--address", type=str, default=None, help="Single address to search")
    p4.add_argument("--addresses-file", type=str, default=None, help="JSON file with list of addresses")
    p4.add_argument("--immeuble-id", type=int, default=None, help="Existing wbccgroup_immeuble.idImmeuble to use")
    p4.add_argument("--force", action="store_true", help="Force scraping even if already ran")

    args = parser.parse_args()

    if args.cmd == "phase1":
        res = run_phase1(limit_communes=args.limit)
    elif args.cmd == "phase2":
        res = run_phase2(json_path=args.json_path)
    elif args.cmd == "phase3":
        res = run_phase3(
            limit=args.limit,
            only_today=args.only_today,
            region=args.region,
            departement=args.departement,
            commune=args.commune,
        )
    elif args.cmd == "phase4":
        res = run_phase4(
            address=args.address,
            addresses_file=args.addresses_file,
            immeuble_id=args.immeuble_id,
            force=bool(args.force),
        )
    else:
        raise SystemExit(2)

    print(json.dumps(res, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()



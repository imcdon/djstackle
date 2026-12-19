#!/usr/bin/env python3
"""
Fill Square's Item Library .xlsx template from our template-format CSV.

Usage:
  python bin/fill-square-template.py template.xlsx source.csv output.xlsx

Headers on row 6; data from row 7.
"""
from __future__ import annotations

import csv
import sys
from pathlib import Path

try:
    import openpyxl
except ImportError:
    print("Install openpyxl: pip install openpyxl", file=sys.stderr)
    raise

HEADER_ROW = 6
DATA_START = 7


def col_map(ws) -> dict[str, int]:
    out: dict[str, int] = {}
    for c in range(1, ws.max_column + 1):
        name = ws.cell(HEADER_ROW, c).value
        if name:
            out[str(name).strip()] = c
    return out


def main() -> int:
    if len(sys.argv) < 4:
        print(
            "Usage: fill-square-template.py <template.xlsx> <source.csv> <output.xlsx>",
            file=sys.stderr,
        )
        return 1

    template_path = Path(sys.argv[1])
    csv_path = Path(sys.argv[2])
    out_path = Path(sys.argv[3])

    wb = openpyxl.load_workbook(template_path)
    ws = wb["Items"] if "Items" in wb.sheetnames else wb.active
    cols = col_map(ws)

    if ws.max_row >= DATA_START:
        ws.delete_rows(DATA_START, ws.max_row - DATA_START + 1)

    new_qty_cols = [k for k in cols if k.startswith("New Quantity ")]

    row_num = DATA_START
    with csv_path.open(newline="", encoding="utf-8-sig") as fh:
        reader = csv.DictReader(fh)
        for src in reader:
            cat = src.get("Categories", "") or src.get("Category", "")
            item_name = src.get("Item Name", "")
            merged = dict(src)
            merged.setdefault("Customer-facing Name", item_name)
            merged.setdefault("Categories", cat)
            merged.setdefault("Reporting Category", cat)
            merged.setdefault("Item Type", "Physical")
            merged.setdefault("Sellable", "Y")
            merged.setdefault("Stockable", "Y")

            qty = ""
            for col in new_qty_cols:
                if merged.get(col) not in (None, ""):
                    qty = str(merged[col])
                    break
            if qty == "":
                qty = merged.get("New Quantity", "") or "500"
            for col in new_qty_cols:
                merged.setdefault(col, qty)

            for header, col_idx in cols.items():
                val = merged.get(header)
                if val is not None and val != "":
                    ws.cell(row_num, col_idx, val)

            row_num += 1

    out_path.parent.mkdir(parents=True, exist_ok=True)
    wb.save(out_path)
    print(f"Wrote {row_num - DATA_START} rows to {out_path}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
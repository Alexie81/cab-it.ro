"""Check public blog text for shared seven-word sequences.

Usage: python scripts/audit-article-overlap.py ai-knowledge-base.json [--focus slugs.txt]
Use one blog slug per line to check selected guides against the full public archive.
The JSON output is a review queue. Never redirect pages based solely on a score.
"""

import argparse
import json
import re
import sys
from pathlib import Path
from urllib.parse import urlsplit


def shingles(text):
    words = re.findall(r"\w+", text.lower())
    return {" ".join(words[i:i + 7]) for i in range(len(words) - 6)}


def audit(documents, focus=None, threshold=0.38):
    texts = {}
    for entry in documents:
        path = urlsplit(entry["url"]).path
        match = re.fullmatch(r"/blog/([a-z0-9-]+)/?", path)
        if not match:
            continue
        slug = match[1]
        if slug in texts:
            raise ValueError(f"Duplicate document for {slug}")
        texts[slug] = entry.get("content") or ""

    selected = set(texts) if focus is None else set(focus)
    missing = selected.difference(texts)
    if missing:
        raise ValueError(f"No public text for {sorted(missing)}")
    if not selected:
        raise ValueError("No matching blog posts")

    # Retain exact phrases only for the selected articles. An intersection
    # cannot be larger than the smaller set, so skip impossible matches.
    index = {slug: shingles(texts[slug]) for slug in selected}
    empty = [slug for slug, phrases in index.items() if not phrases]
    if empty:
        raise ValueError(f"Not enough words in {sorted(empty)}")
    matches = []
    compared = 0
    for other, text in texts.items():
        right = index[other] if other in index else shingles(text)
        for slug, left in index.items():
            if other in selected and slug >= other:
                continue
            compared += 1
            if min(len(left), len(right)) <= threshold * max(len(left), len(right)):
                continue
            common = len(left.intersection(right))
            score = common / (len(left) + len(right) - common)
            if score > threshold:
                matches.append({"a": slug, "b": other, "jaccard": round(score, 6)})
    matches.sort(key=lambda row: (-row["jaccard"], row["a"], row["b"]))
    return {"selected": len(selected), "archive": len(texts), "pairs": compared,
            "threshold": threshold, "matches": matches}


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("archive", type=Path)
    parser.add_argument("--focus", type=Path, help="One blog slug per line")
    parser.add_argument("--threshold", type=float, default=0.38)
    args = parser.parse_args()
    if not 0 <= args.threshold < 1:
        parser.error("Choose a threshold in [0, 1)")
    selected = None
    if args.focus:
        selected = args.focus.read_text(encoding="utf-8-sig").split()
    docs = json.loads(args.archive.read_text(encoding="utf-8-sig"))["documents"]
    report = audit(docs, selected, args.threshold)
    json.dump(report, sys.stdout, indent=2)
    print()

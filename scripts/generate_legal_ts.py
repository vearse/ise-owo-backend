#!/usr/bin/env python3
"""Generate resources/js/content/legal.ts from extracted legal docx text."""
from __future__ import annotations

import re
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PRIVACY = Path("/tmp/privacy.txt")
TERMS = Path("/tmp/terms.txt")
OUT = ROOT / "resources/js/content/legal.ts"


def ts(s: str) -> str:
    return s.replace("\\", "\\\\").replace("'", "\\'")


def normalize(text: str) -> str:
    return text.replace("--", "—").strip()


def is_footer(line: str) -> bool:
    return line.startswith("(c) ") or line.startswith("©")


def is_section_heading(line: str) -> bool:
    return bool(
        re.match(r"^\d+\.\d+(?:\.\d+)?\s+\S", line)
        or re.match(r"^\d+\.\s+\S", line)
    )


def parse_sections(lines: list[str], start: int) -> list[dict]:
    sections: list[dict] = []
    current: dict | None = None

    def flush() -> None:
        nonlocal current
        if not current:
            return
        if current.get("bullets") == []:
            del current["bullets"]
        if current.get("paragraphs") == []:
            del current["paragraphs"]
        sections.append(current)
        current = None

    for raw in lines[start:]:
        line = raw.rstrip()
        stripped = line.strip()
        if not stripped or is_footer(stripped):
            continue

        if stripped.startswith("•") or "\t•" in line:
            bullet = normalize(re.sub(r"^[\t•\s]+", "", stripped))
            if current is None:
                current = {"heading": "Misc", "bullets": []}
            current.setdefault("bullets", []).append(bullet)
            continue

        if is_section_heading(stripped):
            flush()
            current = {"heading": normalize(stripped), "paragraphs": [], "bullets": []}
            continue

        if stripped in ("Wallet Payment", "Cash Payment"):
            if current is not None:
                current.setdefault("paragraphs", []).append(f"{stripped}:")
            continue

        text = normalize(stripped)
        if current is None:
            current = {"heading": "Introduction", "paragraphs": [text]}
        elif text.startswith("NIN data is processed"):
            current["callout"] = text
        else:
            current.setdefault("paragraphs", []).append(text)

    flush()
    return sections


def parse_doc(path: Path) -> tuple[str, str, list[dict], str]:
    lines = path.read_text().splitlines()
    intro = normalize(lines[6]) if len(lines) > 6 else ""
    registration = normalize(lines[7]) if len(lines) > 7 else ""

    start = 0
    for i, line in enumerate(lines):
        if is_section_heading(line.strip()) and line.strip().startswith("1."):
            start = i
            break

    sections = parse_sections(lines, start)
    footer = ""
    for line in lines:
        s = line.strip()
        if s.startswith("This Privacy Policy is governed") or s.startswith("These Terms are governed"):
            footer = normalize(s)
        if s.startswith("(c) "):
            copyright_line = normalize(s.replace("(c)", "©"))
            footer = f"{footer} {copyright_line}" if footer else copyright_line

    return intro, registration, sections, footer


def render_section(section: dict, indent: str = "    ") -> str:
    parts = [f"{indent}{{"]
    parts.append(f"{indent}    heading: '{ts(section['heading'])}',")
    if section.get("paragraphs"):
        parts.append(f"{indent}    paragraphs: [")
        for p in section["paragraphs"]:
            parts.append(f"{indent}        '{ts(p)}',")
        parts.append(f"{indent}    ],")
    if section.get("callout"):
        parts.append(f"{indent}    callout: '{ts(section['callout'])}',")
    if section.get("bullets"):
        parts.append(f"{indent}    bullets: [")
        for b in section["bullets"]:
            parts.append(f"{indent}        '{ts(b)}',")
        parts.append(f"{indent}    ],")
    parts.append(f"{indent}}},")
    return "\n".join(parts)


def main() -> None:
    privacy_intro, privacy_registration, privacy_sections, privacy_footer = parse_doc(PRIVACY)
    terms_intro, terms_agreement, terms_sections, terms_footer = parse_doc(TERMS)

    privacy_sections.insert(
        0,
        {"heading": "Registration", "paragraphs": [privacy_registration]},
    )
    terms_sections.insert(
        0,
        {"heading": "Agreement", "paragraphs": [terms_agreement]},
    )

    body = [
        "export type LegalSection = {",
        "    heading: string;",
        "    paragraphs?: string[];",
        "    bullets?: string[];",
        "    callout?: string;",
        "};",
        "",
        "export const legalMeta = {",
        "    effectiveDate: 'July 2026',",
        "    companyName: 'Ise Owo Marketplace Limited',",
        "    registrationNo: 'RC No. 9655318 | BN No. 9563541',",
        "    incorporationLine: 'Incorporated under the Companies and Allied Matters Act 2020',",
        "    contactEmail: 'hello@iseowoapp.com',",
        "    contactLocation: 'Lagos, Nigeria',",
        "};",
        "",
        "export const privacyPolicyIntro =",
        f"    '{ts(privacy_intro)}';",
        "",
        "export const privacyPolicyFooter =",
        f"    '{ts(privacy_footer)}';",
        "",
        "export const privacyPolicySections: LegalSection[] = [",
        *[render_section(s) for s in privacy_sections],
        "];",
        "",
        "export const termsIntro =",
        f"    '{ts(terms_intro)}';",
        "",
        "export const termsFooter =",
        f"    '{ts(terms_footer)}';",
        "",
        "export const termsSections: LegalSection[] = [",
        *[render_section(s) for s in terms_sections],
        "];",
        "",
    ]

    OUT.write_text("\n".join(body))
    print(f"Wrote {OUT} ({len(privacy_sections)} privacy, {len(terms_sections)} terms sections)")


if __name__ == "__main__":
    main()

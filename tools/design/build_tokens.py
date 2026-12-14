#!/usr/bin/env python3
"""Build telugubidda-theme/assets/css/tokens.css from telugubidda-theme/assets/tokens.json.

The same tokens.json is the source for the app's theme.ts (see the app repo). Run after editing it:
    python3 tools/design/build_tokens.py
"""
import json
import pathlib

ROOT = pathlib.Path(__file__).resolve().parents[2]
SRC = ROOT / "telugubidda-theme/assets/tokens.json"
OUT = ROOT / "telugubidda-theme/assets/css/tokens.css"

t = json.loads(SRC.read_text(encoding="utf-8"))


def block(pairs):
    return "\n".join(f"  --{k}: {v};" for k, v in pairs)


light = [(k, v) for k, v in t["color"]["light"].items()]
for group in ("font", "size", "leading", "radius", "space", "layout", "shadow"):
    prefix = {"font": "", "size": "fs-", "leading": "lh-", "radius": "r-", "space": "s-", "layout": "", "shadow": "shadow-"}[group]
    light += [(prefix + k, v) for k, v in t[group].items()]

css = "/* Generated from tokens.json by tools/design/build_tokens.py. Do not edit by hand. */\n"
css += ":root {\n" + block(light) + "\n}\n"
# Dark tokens are defined now but switched on only where a template opts in (.tb-dark), until the
# whole site has been checked in dark.
css += ".tb-dark {\n" + block(t["color"]["dark"].items()) + "\n}\n"
OUT.write_text(css, encoding="utf-8")
print("wrote", OUT.relative_to(ROOT))

#!/usr/bin/env python3
"""デモの飾りの絵（のれんと湯のみ）を描く: /usr/bin/python3 scripts/make_kazari.py → demo/demo_seed/kazari.jpg"""
import pathlib
from playwright.sync_api import sync_playwright
O = pathlib.Path(__file__).resolve().parent.parent / "demo" / "demo_seed" / "kazari.jpg"
no = "".join(f'<path d="M{170+i*216} 120 h208 v{250+(i%2)*14} q-104 26 -208 0 z" fill="{c}"/>' for i, c in enumerate(["#b4502b", "#a8401c", "#b4502b", "#a8401c"]))
st = "".join(f'<path d="M{x} 560 c-26 -34 26 -58 0 -92 c-20 -28 14 -44 6 -62" fill="none" stroke="#fff" stroke-width="13" stroke-linecap="round" opacity=".9"/>' for x in (560, 610, 660))
svg = f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 880" width="1200" height="880"><rect width="1200" height="880" fill="#f3d9b8"/><rect y="720" width="1200" height="160" fill="#c98f58"/><rect y="720" width="1200" height="16" fill="#b67c47"/>
<rect x="110" y="96" width="980" height="26" rx="13" fill="#7a5230"/><circle cx="110" cy="109" r="21" fill="#64401f"/><circle cx="1090" cy="109" r="21" fill="#64401f"/>{no}
<g fill="none" stroke="#fbead4" stroke-width="12" stroke-linecap="round"><path d="M510 232 a90 70 0 0 1 180 0 z" fill="#fbead4"/><path d="M536 250 q-12 28 4 54"/><path d="M578 250 q-10 34 4 66"/><path d="M622 250 q10 34 -4 66"/><path d="M664 250 q12 28 -4 54"/></g>{st}
<path d="M500 590 h220 l-20 124 q-4 18 -24 18 h-132 q-20 0 -24 -18 z" fill="#5f7f73"/><rect x="492" y="578" width="236" height="26" rx="13" fill="#4c695f"/><path d="M512 648 h196" stroke="#dbe6df" stroke-width="7"/>
<g><rect x="196" y="752" width="250" height="13" rx="6" fill="#6a3b20"/><rect x="196" y="776" width="250" height="13" rx="6" fill="#6a3b20"/><rect x="236" y="744" width="34" height="54" rx="9" fill="#efe3d3"/></g>
<g><circle cx="930" cy="560" r="86" fill="#fffaf2" stroke="#7a5230" stroke-width="14"/><path d="M930 560 v-52 M930 560 l34 20" stroke="#5a3a20" stroke-width="11" stroke-linecap="round"/><circle cx="930" cy="560" r="9" fill="#a8401c"/><path d="M880 640 l-26 76 M980 640 l26 76" stroke="#7a5230" stroke-width="15" stroke-linecap="round"/></g></svg>'''
with sync_playwright() as p:
    b = p.chromium.launch(); g = b.new_page(viewport={"width": 1200, "height": 880}); g.set_content(f'<body style="margin:0">{svg}'); g.screenshot(path=str(O), type="jpeg", quality=86); b.close()
print(O, O.stat().st_size)

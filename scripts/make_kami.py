#!/usr/bin/env python3
"""説明ページの「できる紙」の画像を作る: /usr/bin/python3 scripts/make_kami.py（先に tests/e2e.py --demo で outputs/shots/sheet*.pdf を作る）→ outputs/kchirashi-kami.png
チラシは下書きの印が付かないように、確かめたあとの紙を撮る。"""
import pathlib, runpy, subprocess, sys, time
R = pathlib.Path(__file__).resolve().parent.parent; T = str(R / "tests" / "e2e.py"); G = {"__file__": T}; sys.argv = [T]
exec(compile(open(T).read().split("\ndef fit(")[0], T, "exec"), G)
from PIL import Image
try:
    U = G["serve"](True) + "/kchirashi.php"; L = []
    with G["sync_playwright"]() as pw:
        b = pw.chromium.launch(); c = b.new_context(viewport={"width": 900, "height": 1250}, device_scale_factor=1, locale="ja-JP", user_agent=G["UA"]); g = c.new_page(); g.goto(U + "?p=paper&id=1&as=check"); g.wait_for_function("document.getElementById('okb')&&!document.getElementById('okb').disabled"); g.locator("input[name=read]").check(); g.click("#okb"); g.wait_for_load_state()
        for i in (1, 3, 4): g.goto(f"{U}?p=sheet&id={i}"); g.wait_for_selector("html[data-fit]", state="attached"); f = R / "outputs" / f"kami{i}.png"; g.locator(".k").first.screenshot(path=str(f)); L.append(Image.open(f).convert("RGB"))
        b.close()
    w, h = 480, 679; m = Image.new("RGB", (1500, 742), "#efe6e0")
    for i, x in enumerate(L): m.paste(x.resize((w, h), Image.LANCZOS), (15 + i * (w + 15), 31))
    m.save(R / "outputs" / "kchirashi-kami.png"); print("ok")
finally:
    for p in G["procs"]: p.terminate(); p.wait()
    G["shutil"].rmtree(G["TMP"], ignore_errors=True)

#!/usr/bin/env python3
"""画面と AI の入口の通しの試験（playwright が要る）: /usr/bin/python3 tests/e2e.py [--demo だけ | --plain だけ]
サーバーは OS が貸す番号で起こし、終わりに必ず止める。KC_TEST_API を渡すと、試験用の AI の代わりにそれを使う（デモの下書きだけ）。"""
import json, os, pathlib, re, shutil, signal, socket, subprocess, sys, tempfile, time, urllib.error, urllib.request
from playwright.sync_api import sync_playwright
ROOT = pathlib.Path(__file__).resolve().parent.parent; SHOTS = ROOT / "outputs" / "shots"; SHOTS.mkdir(parents=True, exist_ok=True); REAL = os.environ.get("KC_TEST_API")
TMP = pathlib.Path(tempfile.mkdtemp(prefix="kchirashi_e2e_")); TOKEN = "t" * 32; UA = "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130 Safari/537.36"; n = 0; bad = []
def check(t, a, b=True):
    global n; n += 1
    if a != b: bad.append(t); print(f"  NG {t}: {str(a)[:300]!r}", flush=True)
def _die_with_parent(): __import__("ctypes").CDLL("libc.so.6").prctl(1, signal.SIGTERM)
procs = []
def php(d, log):
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    procs.append(subprocess.Popen(["php", "-d", "display_errors=1", "-S", f"127.0.0.1:{port}", "-t", str(d)], env={**os.environ, "KC_FAKE_LOG": str(TMP / "ai.txt")}, stdout=log, stderr=log, preexec_fn=_die_with_parent)); return f"http://127.0.0.1:{port}"
def serve(demo):
    d = TMP / ("demo" if demo else "plain"); d.mkdir(); ai = TMP / "ai"; ai.mkdir(exist_ok=True); shutil.copy(ROOT / "tests" / "fake_ai.php", ai); log = open(TMP / f"{d.name}.log", "w"); base = php(d, log); fake = php(ai, log) + "/fake_ai.php?x="
    for f in (ROOT / "public").iterdir():
        if f.name not in ("kchirashi_config.php", "kchirashi_data"): (d / f.name).symlink_to(f)
    if demo:
        (d / "demo_seed").symlink_to(ROOT / "demo" / "demo_seed"); (d / "index.php").symlink_to(ROOT / "demo" / "index.php"); c = (ROOT / "demo" / "kchirashi_config.php").read_text().replace("__KC_API_BASE__", REAL or fake).replace("__KC_API_KEY__", "local").replace("'KC_PERSON_HOUR', 12", "'KC_PERSON_HOUR', 500") + f"\ndefine('KC_DATA_DIR', '{d}/data');\n"
    else: c = f"<?php\ndefine('KC_ORG_NAME', '試験株式会社');\ndefine('KC_SETUP_PASS', 'setup-a');\ndefine('KC_MCP_TOKEN', '{TOKEN}');\ndefine('KC_API_BASE', '{fake}');\ndefine('KC_API_KEY', 'local');\ndefine('KC_MODEL', 'fake');\ndefine('KC_DATA_DIR', '{d}/data');\n"
    (d / "kchirashi_config.php").write_text(c)
    for _ in range(50):
        try: urllib.request.urlopen(base + "/kchirashi-mascot.png", timeout=2); return base
        except OSError: time.sleep(.1)
    raise SystemExit("サーバーが起きない")
def http(u, data=None, head=None):
    try:
        with urllib.request.urlopen(urllib.request.Request(u, data=data, headers={"User-Agent": UA, **(head or {})}), timeout=30) as r: return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e: return e.code, e.read().decode("utf-8", "replace")
def ctx(b, w=1280):
    c = b.new_context(viewport={"width": w, "height": 850}, locale="ja-JP", user_agent=UA, permissions=["clipboard-read", "clipboard-write"]); g = c.new_page(); g.set_default_timeout(120000 if REAL else 12000); g.on("pageerror", lambda e: (bad.append("JS"), print("  JS", e))); g.on("dialog", lambda d: d.accept()); return c, g
def press(g, sel):
    with g.expect_navigation(): (g.locator(sel) if isinstance(sel, str) else sel).first.click()
def T(g):
    t = g.inner_text("body")
    if re.search(r"(Warning|Notice|Fatal error|Deprecated): ", t): bad.append("PHP"); print("  PHP", g.url, re.search(r"(Warning|Notice|Fatal error|Deprecated): .*", t)[0])
    return t
def shot(g, name): T(g); check(f"{name} 横にはみ出さない", g.evaluate("document.documentElement.scrollWidth <= innerWidth")); g.screenshot(path=str(SHOTS / f"{name}.png"), full_page=True)

def fit(g): g.wait_for_function("/入りき/.test(document.getElementById('ff').textContent)")
def demo(b, base):
    U = base + "/kchirashi.php"; c, g = ctx(b); g.goto(U + "?as=check"); t = T(g); check("刷り直す", "紙では880円、いまは900円" in t); check("はがす", "終わった紙です" in t); check("もうすぐ", "から150円に変わります" in t); shot(g, "home")
    for p in ("papers", "goods", "prints", "picts"): g.goto(f"{U}?p={p}"); shot(g, p)
    g.goto(U + "?p=prints"); check("10人で比べる", "100枚に3.7人" in T(g) and "まだ比べられない" in T(g))
    # 止まるチラシを直す
    g.goto(U + "?p=paper&id=2"); fit(g); t = T(g); shot(g, "stop")
    for w in ("「98」という数", "言い切り", "140円は", "日は、（", "から150円（税込）に変わります"): check("止まる " + w, w in t)
    check("確かめられない", g.locator("#okb").count(), 0); d = g.input_value("#f_from_")
    end = g.evaluate("()=>{let d=new Date();d.setDate(d.getDate()+20);return d.toLocaleDateString('sv')}"); g.fill("#f_head", "15時から、揚げています"); g.fill("#f_reasons", "ご飯の量は、選んでも同じ値段です"); g.fill("#f_ask", "帰りに、窓口へどうぞ"); g.fill("#f_to_", end); press(g, "button[name=save]"); fit(g); check("直すところ0", "直すところ 0" in T(g)); g.wait_for_function("!document.getElementById('okb').disabled"); press(g, "#okb"); check("読んだ印が要る", "読んで、印を" in T(g)); fit(g); g.locator("input[name=read]").check(); g.wait_for_function("!document.getElementById('okb').disabled"); press(g, "#okb"); check("刷ってよい", "さんが確かめました" in T(g)); shot(g, "ok")
    g.fill("#qty", "３００"); g.fill("#place", "駅前"); press(g, "button[value=printed]"); check("控え", "控えを残しました" in T(g))
    # 値段を変えると、刷り直しと、確かめ直しになる
    g.goto(U + "?p=goods_edit&id=5"); g.fill("#f_price", "１７０円"); press(g, "button[name=save]"); t = T(g); check("影響を言う", "のっている紙は2つ、刷り直す紙は2つ" in t); g.goto(U); check("きょうに出る", T(g).count("紙では160円、いまは170円") == 2); g.goto(U + "?p=paper&id=2"); check("確かめた印が外れる", "確かめ待ち" in T(g)); press(g, "text=大きく開く"); check("下書きの印", "下書き・配らない" in T(g))
    # 紙を PDF にする
    for i, sz in ((1, (595, 842)), (3, (595, 842)), (4, (595, 842))):
        g.goto(f"{U}?p=sheet&id={i}"); g.wait_for_selector("html[data-fit]", state="attached"); check(f"入りきる {i}", g.evaluate("document.documentElement.dataset.fit"), "1"); f = SHOTS / f"sheet{i}.pdf"; g.pdf(path=str(f), prefer_css_page_size=True, print_background=True); o = subprocess.run(["pdfinfo", f], capture_output=True, text=True).stdout; check(f"A4・1枚 {i}", bool(re.search(r"Pages:\s+1\n", o) and re.search(r"Page size:\s+59[45]\S* x 84[12]", o)))
    g.goto(U + "?p=sheet&id=1&bleed=1"); g.wait_for_selector("html[data-fit]", state="attached"); g.pdf(path=str(SHOTS / "bleed.pdf"), prefer_css_page_size=True, print_background=True); check("塗り足し", "612 x 85" in subprocess.run(["pdfinfo", SHOTS / "bleed.pdf"], capture_output=True, text=True).stdout)
    # はみ出すと、確かめられない・印刷できない
    g.goto(U + "?p=paper&id=1"); fit(g); g.fill("#f_cond", "\n".join(chr(0x3042 + i) + "これは長い条件の文で、何行も続きます。はみ出すまで書きます" for i in range(16))); press(g, "button[name=save]"); fit(g); check("はみ出し", "入りきりません" in T(g) and g.locator("#okb").is_disabled()); g.goto(U + "?p=sheet&id=1"); g.wait_for_selector("html[data-fit]", state="attached"); check("印刷の釦も止まる", g.locator("#pb").is_disabled())
    # AI の案
    g.goto(U + "?p=paper&id=1"); s = time.time(); press(g, "button[value=ai]"); check("AI", "AI が案を出しました" in T(g)); print("  AI", round(time.time() - s, 1), "秒", g.locator(".it b").all_inner_texts()); shot(g, "ai")
    if not REAL: check("案の点検", "「98」が、お店の事実にありません" in T(g))
    x = g.locator(".it b").first.inner_text(); press(g, "button[value=use]"); check("案を使う", g.input_value("#f_head"), x); g.goto(U + "?p=goods_edit&id=6"); press(g, "button[value=gai]"); press(g, "button[value=gpop]"); check("POPの案", g.input_value("#f_pop") != "")
    # 絵
    g.goto(U + "?p=picts"); im = ROOT / "demo" / "demo_seed" / "kazari.jpg"; g.set_input_files("#file", str(im)); g.fill("#f_name", "定食"); g.select_option("#f_kind", "ai"); g.locator("#f_looks").check(); g.select_option("#f_people", "none"); press(g, "button:has-text('入れる')"); check("AIの料理は入らない", "AIの絵にしません" in T(g)); g.set_input_files("#file", str(im)); g.select_option("#f_kind", "photo"); press(g, "button:has-text('入れる')"); check("写真を入れる", "入れました" in T(g)); check("写真が出る", g.evaluate("[...document.querySelectorAll('.th')].length"), 2)
    # 役割・はがす・次の紙
    g.goto(U + "?p=goods_edit&id=1&as=write"); g.fill("#f_price", "1"); press(g, "button[name=save]"); check("作る人は値段を変えられない", "管理の人か、確かめる人" in T(g)); g.goto(U + "?p=rules"); check("作る人はお店を変えられない", "見つかりません" in T(g)); g.goto(U); n0 = g.locator("button[value=gone]").count(); press(g, "button[value=gone]"); check("はがした", g.locator("button[value=gone]").count(), n0 - 1); g.goto(U + "?p=paper_new&id=1"); press(g, "form.card button"); check("写して作る", "使い始める日と、終わりの日を" in T(g))
    g.goto(U + "?as=admin&p=rules"); shot(g, "rules"); g.goto(U + "?p=settings"); shot(g, "settings"); check("デモの入口は閉じる", http(U + "?p=mcp", b"{}")[0], 404)
    c2, m = ctx(b, 390)
    for i, p in enumerate(("", "?as=check", "?p=papers", "?p=paper&id=1", "?p=paper&id=2", "?p=goods", "?p=prints", "?p=picts", "?as=admin&p=rules", "?p=sheet&id=1", "?p=goods_edit&id=5")): m.goto((base + "/index.php") if not i else U + p); m.wait_for_timeout(500); shot(m, f"m{i}")
    check("別の人には見えない", "170円" in m.goto(U + "?p=goods").text(), False); m.goto(U + "?p=goods_edit"); m.fill("#f_name", "<script>alert(1)</script>"); m.fill("#f_price", "10"); press(m, "button[name=save]"); check("文字のまま", "<script>alert(1)</script>" in T(m))

def plain(b, base):
    U = base + "/kchirashi.php"; c, g = ctx(b); g.goto(U); check("最初の登録", "最初" in T(g)); g.fill("[name=setup]", "setup-a"); g.fill("[name=name]", "管理 一"); g.fill("[name=login]", "admin"); g.fill("[name=pass]", "nagai-aikotoba-desu"); press(g, "form button"); check("入れた", "はがす・刷り直す紙" in T(g)); shot(g, "plain")
    g.goto(U + "?p=user_edit"); g.fill("#f_name", "作る 三"); g.fill("#f_login", "san"); g.select_option("#f_role", "write"); g.fill("#pass", "nagai-aikotoba-desu"); press(g, "button.btn:has-text('保存')"); check("人を足した", "作る 三" in T(g))
    g.goto(U + "?p=rules"); g.fill("#f_color", "#ffe000"); g.fill("#f_shop", "試験の店"); press(g, "button[name=save]"); check("明るい色は止める", "明るすぎて" in T(g)); g.fill("#f_color", "#1f5fa8"); g.fill("#f_addr", "見本市1"); g.fill("#f_tel", "052-000-0001"); g.fill("#f_facts", "席が8つある"); g.fill("#f_words", "ひみつの言葉"); press(g, "button[name=save]"); check("お店", "保存しました" in T(g))
    H = {"Authorization": "Bearer " + TOKEN, "Content-Type": "application/json"}; M = U + "?p=mcp"; call = lambda n, **k: json.loads(http(M, json.dumps({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": n, "arguments": k}}).encode(), H)[1])["result"]; J = lambda r: json.loads(r["content"][0]["text"])
    check("合言葉なし", http(M, b"{}")[0], 401); check("GET", http(M, None, H)[0], 405); check("10個", len(json.loads(http(M, b'{"jsonrpc":"2.0","id":1,"method":"tools/list"}', H)[1])["result"]["tools"]), 10); check("書かない言葉を返さない", "ひみつの言葉" in json.dumps(call("shop_rules"), ensure_ascii=False), False)
    a = J(call("goods_add", name="カレー", price=800, pop="辛さを選べます"))["商品の番号"]; p = J(call("paper_new", kind="chirashi", name="昼のチラシ")); t = J(call("shop_rules"))["今日"][:10]; end = str(int(t[:4]) + (t[5:7] > "09")) + "-" + f"{(int(t[5:7]) + 2) % 12 + 1:02d}-15"; r = J(call("paper_draft", id=p["id"], rev=1, target="1人で食べたい方へ", head="1人の席が8つあります", reasons="席が8つ", ask="11時台にどうぞ", **{"from": t, "to": end}, goods=[a])); check("未確認で止まる", "まだ人が確かめて" in json.dumps(r["直すところ"], ensure_ascii=False)); check("型違い", call("paper_get", id="1").get("isError"), True); check("無い種類", call("paper_new", kind="zzz", name="x").get("isError"), True); check("無い引数", call("paper_get", id=1, zzz=1).get("isError"), True)
    g.goto(U + "?p=goods"); press(g, "button[value=gok]"); g.goto(U + "?p=rules"); g.fill("#f_facts", "席が8つある\n11時台は空いている"); press(g, "button[name=save]"); g.goto(f"{U}?p=paper&id={p['id']}"); fit(g); g.locator("input[name=read]").check(); g.wait_for_function("!document.getElementById('okb').disabled"); press(g, "#okb"); check("刷ってよい", "さんが確かめました" in T(g)); check("AI は直せない", call("paper_draft", id=p["id"], rev=2, head="別の文").get("isError"), True); check("AI は値段を変えられない", call("goods_words", id=a, rev=1, pop="別").get("isError"), True)
    c2, w = ctx(b, 390); w.goto(U); w.fill("#login", "san"); w.fill("#pass", "nagai-aikotoba-desu"); press(w, "button[name=enter]"); w.goto(f"{U}?p=paper&id={p['id']}"); g.goto(f"{U}?p=paper&id={p['id']}"); w.fill("#f_ask", "お昼にどうぞ"); press(w, "button[name=save]"); g.fill("#f_ask", "あとから"); press(g, "button[name=save]"); check("あとの人は止まる", "ほかの人が先に" in T(g) and g.input_value("#f_ask") == "あとから"); w.goto(f"{U}?p=paper&id={p['id']}"); check("作る人は確かめられない", w.locator("#okb").count() == 0 and "確かめる人が読むのを" in T(w))
    g.goto(f"{U}?p=paper&id={p['id']}"); press(g, "button[value=ai]"); log = (TMP / "ai.txt").read_text(); check("渡さない", any(x in log for x in ("ひみつの言葉", "052-000", "800")), False); check("事実を渡す", "席が8つある" in log)
    r = c.request.get(U + "?p=csv"); check("CSV", "刷った日" in r.body().decode("utf-8-sig")); check("部品を直に開けない", http(base + "/kchirashi_mcp.php")[0], 404); check("印なしの送信", c.request.post(U + "?p=act", form={"do": "gone"}).status, 400); check("入らないと絵は見えない", "最初" in http(U + "?p=img&id=1")[1] or "入る" in http(U + "?p=img&id=1")[1])
    g.goto(U); press(g, "button:has-text('ログアウト')"); check("出た", g.locator("#login").count(), 1)
    for _ in range(12): g.fill("#login", "admin"); g.fill("#pass", "chigau-kotoba"); press(g, "button[name=enter]")
    check("続けて間違えると止まる", "しばらく入れません" in T(g))

if __name__ == "__main__":
    try:
        with sync_playwright() as pw:
            b = pw.chromium.launch(); a = sys.argv[1:]
            if "--plain" not in a: demo(b, serve(True))
            if "--demo" not in a: plain(b, serve(False))
            b.close()
    finally:
        for p in procs: p.terminate(); p.wait()
        for f in TMP.glob("*.log"):
            for l in f.read_text(errors="replace").splitlines():
                if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)|Uncaught", l): bad.append("log"); print("  LOG", l)
        shutil.rmtree(TMP, ignore_errors=True)
    print(f"NG {len(bad)} / {n}" if bad else f"OK {n}"); sys.exit(bool(bad))

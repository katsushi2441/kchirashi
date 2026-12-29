<?php
// デモのトップ：Kurage チラシ・POP の説明。画面は kchirashi.php
$url = 'https://proto.exbridge.jp/kchirashi/';
$kapp = '7dc6ea5367b72ca4';   // Kurage App Store の商品の番号
$title = 'チラシ・メニュー・POPを同じ値段で作り、刷り直す紙が分かるシステム（Kurage チラシ・POP）';
$desc = 'お店のチラシ、メニュー、POPを、1か所に置いた税込の値段から組んでPDFにするシステムのデモです。税込の抜け、違う曜日、終わった日付、文字のはみ出しを刷る前に止めます。値段を変えると、刷り直す紙とはがす紙が分かります。';
$share = '【Kurage チラシ・POP】チラシ・メニュー・POPを、同じ税込の値段で作るシステム。値段を変えると、刷り直す紙が分かります。架空の食堂の見本で試せます。';
$faq = array(
    array('デザインの経験が無くても作れますか？', '作れます。来てほしい人、一言、理由、お願い、条件を書き、商品を選ぶと、決まった型に組みます。文字の大きさや置き場所を、手で動かす画面はありません。型はチラシ・メニュー・POPの3つで、色は1色を選べます。'),
    array('印刷会社に出せますか？', 'チラシは、塗り足し3ミリの付いたPDFにできます。色は画面の色（RGB）のままで、切る位置の印（トンボ）は付きません。実際の印刷会社に入稿する試験は、まだしていません。先に印刷会社の決まりを確かめ、少ない枚数で頼んでください。'),
    array('値段が変わったら、どうなりますか？', '商品の値段を1か所直すと、その商品がのっている紙の全部が新しい値段になり、確かめた印が外れます。もう刷った紙は「紙では880円、いまは900円」のように、刷り直す紙として出ます。値段が変わる日を先に入れておくこともできます。'),
    array('2027年4月の食べ物の消費税の変更に使えますか？', '持ち帰りの商品がのった紙で、使う日が4月1日をまたぐと知らせます。4月1日からの税込の値段を先に入れておけば、4月からの紙を前もって作れます。税の計算と、どの税率になるかの判断はしません。国税庁の案内か、税理士に確かめてください。'),
    array('AIは何をしますか？', 'お店の事実として書いてあることだけを使って、一言と理由とPOPの言葉の案を出します。選ぶのは人です。値段と電話番号はAIに送りません。料理や商品の絵は作りません。'),
    array('AIがうそを書きませんか？', '混ざることがあります。お店の事実に無い数は機械で止めますが、数を使わない言いすぎや、時間の取り違えは見つけられないことがあります。案の横に、お店の事実を並べて出すので、見比べて選んでください。'),
    array('Claude Code などの AI から使えますか？', '使えます（MCP）。聞き取り、新しい商品の書き留め、紙の下書き、点検、刷り直す紙の調べまでです。確かめた商品の値段を変える命令と、紙を確かめる命令は作っていません。このデモでは閉じています。'),
    array('お客様は増えますか？', 'お約束できません。配った枚数と、会計のときに聞いた来た人の数を書くと、配った所ごとに比べられます。来た人が10人に届くまでは「まだ比べられない」と出ます。'),
);
$ld = array('@context' => 'https://schema.org', '@graph' => array(
    array('@type' => 'WebPage', 'name' => $title, 'url' => $url, 'description' => $desc, 'inLanguage' => 'ja'),
    array('@type' => 'SoftwareApplication', 'name' => 'Kurage チラシ・POP', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web（PHP）', 'url' => $url, 'image' => $url . 'kchirashi-ogp.png', 'description' => $desc, 'publisher' => array('@type' => 'Organization', 'name' => '株式会社エクスブリッジ', 'url' => 'https://exbridge.jp/')),
    array('@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => array('@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $q[1])), $faq)),
    array('@type' => 'BreadcrumbList', 'itemListElement' => array(array('@type' => 'ListItem', 'position' => 1, 'name' => 'デモ一覧', 'item' => 'https://proto.exbridge.jp/'), array('@type' => 'ListItem', 'position' => 2, 'name' => 'Kurage チラシ・POP', 'item' => $url))),
));
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ja"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($url) ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="color-scheme" content="light only">
<meta property="og:type" content="website"><meta property="og:site_name" content="株式会社エクスブリッジ">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($url) ?>"><meta property="og:image" content="<?= e($url) ?>kchirashi-ogp.png"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:locale" content="ja_JP">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?= e($url) ?>kchirashi-ogp.png">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
:root{--b:#b5481d;--bd:#8f3714;--ink:#1b2329;--mut:#55626c;--line:#eed8cf;--paper:#fdf8f5}
*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}
body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",sans-serif;line-height:1.8}
img{max-width:100%;height:auto}a{color:var(--bd)}
.wrap{width:min(1060px,calc(100% - 32px));margin:0 auto}
header{background:#fff;border-bottom:1px solid var(--line)}
header .wrap{display:flex;align-items:center;gap:10px;padding:12px 0}
header a.brand{display:flex;align-items:center;gap:9px;color:var(--ink);text-decoration:none;font-weight:900}
.brand-mark{width:32px;height:32px;object-fit:contain}
.hero{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,.8fr);gap:28px;align-items:center;padding:36px 0 18px}
.hero>*{min-width:0}
.eyebrow{display:inline-block;background:#fbe9e1;color:var(--bd);border-radius:99px;padding:4px 12px;font-size:12.5px;font-weight:900}
h1{font-size:clamp(25px,5.4vw,40px);line-height:1.35;margin:12px 0}
.lead{color:var(--mut);font-size:16.5px;margin:0 0 14px}
.mascot{width:240px;height:auto;object-fit:contain;justify-self:center}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--b);color:#fff;font-weight:900;text-decoration:none;padding:13px 24px;border-radius:999px;border:0;font-size:16px;font-family:inherit;cursor:pointer}
.btn.ghost{background:#fff;color:var(--bd);border:1.5px solid var(--b)}
.pshare{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 18px}
.pshare .btn{padding:7px 15px;font-size:13.5px;background:#fff;color:var(--ink);border:1.5px solid #e6bca8}
.pshare .btn.xb{background:#1b2329;color:#fff;border-color:#1b2329}.pshare .ok{font-size:13px;color:var(--bd);font-weight:800}
.hint{font-size:13px;color:var(--mut);margin-top:8px}
section{padding:22px 0}
h2{font-size:23px;margin:0 0 12px}
h3{font-size:17px;margin:0 0 6px}
.grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:0 1px 2px rgba(20,40,25,.04);min-width:0}
.card p{margin:0;font-size:15px;color:#2c373f}
.tag{display:inline-block;font-size:12px;font-weight:900;color:var(--bd);background:#fbe9e1;border-radius:99px;padding:2px 10px;margin-bottom:8px}
.rule{border-left:6px solid var(--b)}
.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{border-collapse:collapse;width:100%;font-size:14.5px;background:#fff}th,td{border:1px solid var(--line);padding:8px 10px;text-align:left;vertical-align:top}th{background:#fbe9e1}
.steps{counter-reset:s;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.steps .card::before{counter-increment:s;content:counter(s);display:inline-flex;width:30px;height:30px;border-radius:50%;background:var(--b);color:#fff;font-weight:900;align-items:center;justify-content:center;margin-bottom:8px}
details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin:0 0 10px}
summary{font-weight:800;cursor:pointer}details p{margin:8px 0 0;color:#2c373f}
footer{padding:26px 0 36px;text-align:center;font-size:13px;color:var(--mut)}footer a{color:var(--mut)}
@media(max-width:820px){.hero,.grid3,.grid2,.steps{grid-template-columns:minmax(0,1fr)}.mascot{width:150px}}</style><?php if (($_SERVER['HTTP_HOST'] ?? '') === 'proto.exbridge.jp'): ?><script>(function(){var s=document.createElement("script");s.src="https://kurage.exbridge.jp/simpletrack.php?url="+encodeURIComponent(location.href)+"&ref="+encodeURIComponent(document.referrer);s.async=true;document.head.appendChild(s)})();</script><?php endif; ?></head><body>
<header><div class="wrap"><a class="brand" href="./"><img class="brand-mark" src="https://exbridge.jp/images/logo-mark-128.png" width="32" height="32" alt="株式会社エクスブリッジ">Kurage チラシ・POP</a></div></header>
<main class="wrap">
<div class="hero">
  <div>
    <span class="eyebrow">チラシもメニューもPOPも、自分の店で作る方へ</span>
    <h1>チラシ・メニュー・POPを、<br>同じ値段で作る。</h1>
    <p class="lead">値段を書くのは1か所だけ。3つの紙に、同じ税込の値段が出ます。値段を変えると、刷り直す紙と、はがす紙が分かります。</p>
    <div class="pshare">
      <a class="btn xb" target="_blank" rel="noopener" href="https://x.com/intent/post?<?= e(http_build_query(array('text' => $share, 'url' => $url . '#ref=x-share-kchirashi'))) ?>">𝕏 Xで共有</a>
      <button class="btn cp" type="button" data-copy="<?= e($share . "\n" . $url . '#ref=copy-kchirashi') ?>">紹介文とURLをコピー</button>
      <span class="ok" hidden>コピーしました</span>
    </div>
    <div class="btns"><a class="btn" href="kchirashi.php?as=check">お店の画面を開く</a> <a class="btn ghost" href="kchirashi.php?p=sheet&amp;id=1&amp;as=check">できたチラシを見る</a><?php if ($kapp !== ''): ?> <a class="btn ghost" href="https://kappstore.exbridge.jp/app.php?id=<?= e($kapp) ?>#ref=kchirashi-demo">導入版を見る</a><?php endif; ?></div>
    <p class="hint">架空の食堂の見本が入っています。あなた専用で、2日で消えます。デモの AI は回数に上限があります。</p>
  </div>
  <img class="mascot" src="kchirashi-mascot.png" width="213" height="240" alt="Kurage のマスコット">
</div>
<section><h2>できる紙</h2><img src="kchirashi-kami.png" width="1500" height="742" alt="チラシ、メニュー、POPの見本。どれも同じ税込の値段が出ている" style="border:1px solid var(--line);border-radius:14px;display:block"></section>
<section><h2>まず試すこと</h2><div class="steps">
  <div class="card"><h3>値段を変える</h3><p>「コロッケ」の値段を170円にして保存します。のっている紙と、刷り直す紙の数が出ます。</p><p style="margin-top:10px"><a href="kchirashi.php?p=goods_edit&amp;id=5&amp;as=check">コロッケの値段を開く</a></p></div>
  <div class="card"><h3>止まるチラシを直す</h3><p>違う曜日、商品に無い金額、「必ず」、計っていない98%が入った下書きです。直すと、直すところが0になります。</p><p style="margin-top:10px"><a href="kchirashi.php?p=paper&amp;id=2&amp;as=check">止まっているチラシを開く</a></p></div>
  <div class="card"><h3>AIに一言の案を頼む</h3><p>お店の事実だけを使った案が3つ出ます。使うものを押すと、紙に入ります。</p><p style="margin-top:10px"><a href="kchirashi.php?p=paper&amp;id=1&amp;as=check">昼のチラシを開く</a></p></div>
</div></section>
<section><h2>できること</h2><div class="grid3">
  <div class="card"><span class="tag">商品と値段</span><h3>値段は1か所</h3><p>税込の値段を1回書くと、チラシ・メニュー・POPに出ます。値段が変わる日も、先に入れておけます。</p></div>
  <div class="card"><span class="tag">紙</span><h3>A4のPDFにする</h3><p>チラシ、メニュー、4つに切るPOP。チラシには、お店のページのQRコードが付きます。</p></div>
  <div class="card"><span class="tag">点検</span><h3>刷る前に止める</h3><p>税込の抜け、違う曜日、終わった日付、商品に無い金額、根拠の無い「一番」、文字のはみ出し。</p></div>
  <div class="card"><span class="tag">確かめ</span><h3>人が読んだ紙だけを刷る</h3><p>確かめていない紙には「下書き・配らない」の印が付きます。文でも値段でも、変わると確かめ直しです。</p></div>
  <div class="card"><span class="tag">刷った控え</span><h3>はがす紙・刷り直す紙</h3><p>どこに何枚出したかを残し、いまの値段と比べます。紙の隅の小さい番号で、どの紙かが分かります。</p></div>
  <div class="card"><span class="tag">AI の入口</span><h3>Claude Code から使う（MCP）</h3><p>聞き取り、下書き、点検、刷り直す紙の調べまで。値段を決めるのも、刷るのも、人が行います。</p></div>
</div></section>
<section><h2>できないこと</h2><div class="card rule"><p>文字や絵を自由に動かすデザインの画面はありません。型は3つで、A4の縦だけです。税の計算、印刷会社への注文、レジとの連動はしません。料理や商品の絵は作りません。写真に写ったもの、数を使わない言いすぎは見つけられません。広告の決まりに合っているかの判断もしません。病院、薬、不動産、お酒など、広告に別の決まりがある業種の点検は入っていません。Windows と Mac のブラウザでの印刷、印刷会社への入稿、実際のお店での試験は、まだしていません。</p></div></section>
<section><h2>よくある質問</h2><?php foreach ($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></section>
</main>
<footer>株式会社エクスブリッジ　<a href="https://exbridge.jp/">exbridge.jp</a></footer>
<script>document.querySelectorAll('.cp').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard.writeText(b.dataset.copy).then(function(){var o=b.parentNode.querySelector('.ok');o.hidden=false;setTimeout(function(){o.hidden=true},2000)})})})</script>
</body></html>

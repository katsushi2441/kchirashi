<?php
/**
 * Kurage チラシ・POP（kchirashi）
 *
 * 商品と税込の値段を1か所に置き、チラシ・メニュー・POPを、同じ値段で組む。出す前に点検し、人が確かめた紙だけを刷る。
 * 刷った紙の中身を控えておき、値段が変わると、刷り直す紙と、はがす紙が分かる。
 *
 *   ?p=          きょうすること   ?p=papers 紙の一覧   ?p=paper 1つの紙（書く・点検・見本・確かめる・刷った印）
 *   ?p=sheet     組んだ紙（印刷・PDF）   ?p=goods 商品と値段   ?p=goods_edit 商品を直す   ?p=picts 絵と写真
 *   ?p=prints    刷った控え・はがした印・来た人   ?p=csv 書き出す
 *   ?p=rules     お店   ?p=users 使う人   ?p=settings 設定の確かめ
 *   ?p=mcp       AI の入口（MCP。合言葉つき。値段を変える・確かめる・刷った印・消す命令は無い）
 *
 * 置くもの: kchirashi.php / kchirashi_boot.php / kchirashi_lib.php / kchirashi_core.php / kchirashi_sheet.php / kchirashi_user.php / kchirashi_pages.php / kchirashi_mcp.php / lib/ / kchirashi-mascot.png / kchirashi_config.php / .htaccess
 * データ : kchirashi_data/（SQLite と画像。初回に .htaccess で外から読めないようにする）
 * 必要  : PHP 8.1 以上・PDO SQLite・mbstring・intl・GD（画面の AI を使うなら curl）
 *
 * MIT License / (c) 株式会社エクスブリッジ
 */
declare(strict_types=1);
require __DIR__ . '/kchirashi_boot.php';
if (PHP_SAPI !== 'cli' || getenv('KC_WEB_TEST')) kc_main();

function kc_main(): void
{
    header('Referrer-Policy: same-origin'); $p = kc_get_s('p'); $id = kc_get_i('id');
    if ($p === 'mcp') { require __DIR__ . '/kchirashi_mcp.php'; kc_mcp_main(); return; }
    kc_session_start();
    if (KC_DEMO && isset(kc_roles()[kc_get_s('as')])) $_SESSION['kc_demo_role'] = kc_get_s('as');
    if (KC_DEMO && $p === 'role') { if (kc_post() && kc_csrf_ok() && isset(kc_roles()[kc_post_s('role')])) $_SESSION['kc_demo_role'] = kc_post_s('role'); kc_go(kc_u()); return; }
    if (!kc_me()) { kc_page_login(); return; }
    if (kc_post() && !kc_csrf_ok()) { kc_404(empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 1000000 ? '画像が、このサーバーで受け取れる大きさを超えています。小さくしてから入れてください' : '画面が古くなっています。前の画面を開き直して、もう一度送ってください', 400); return; }
    $ok = in_array($p, array('', 'papers', 'paper', 'paper_new', 'sheet', 'img', 'act', 'goods', 'goods_edit', 'picts', 'prints', 'csv', 'logout', 'password'), true) || (kc_admin() && in_array($p, array('rules', 'users', 'user_edit', 'settings'), true));
    if (KC_DEMO && in_array($p, array('user_edit', 'password', 'logout'), true)) $ok = false;
    if (!$ok) { kc_404(); return; }
    kc_roll();
    ('kc_page_' . ($p === '' ? 'home' : $p))($id);
}

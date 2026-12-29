<?php
/** デモの見本。架空の食堂「くらげ食堂」。店・人・電話・数字はすべて作りもの。 */
declare(strict_types=1);
function kc_demo_seed(): void
{
    $pw = password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT, array('cost' => 4));
    foreach (array('admin' => '見本 一郎', 'check' => '見本 花子', 'write' => '見本 次郎') as $r => $n) kc_insert('users', array('login' => 'demo-' . $r, 'name' => $n, 'role' => $r, 'hash' => $pw, 'stamp' => kc_new_stamp()));
    $t = kc_today(); $d = fn(int $n) => kc_add_days($t, $n);
    kc_set('rules', (string)json_encode(array('shop' => 'くらげ食堂（見本）', 'addr' => '見本市中央1-2-3', 'mark' => '見本駅の北口から歩いて4分', 'tel' => '000-000-0000', 'hours' => '11時から14時・17時から20時', 'closed' => '日曜・祝日', 'url' => 'https://proto.exbridge.jp/kchirashi/', 'qrword' => '今週の日替わり', 'color' => '#a8401c', 'facts' => "日替わりは、注文から6分で出す（平日の昼に20回計った。一番遅い日は9分）\n1人で座れる席が8つある\n11時台は、いつも席が空いている\nご飯の量は、小・並・大から選べる。値段は同じ\nみそは、店で半年ねかせたもの\n持ち帰りのコロッケは、15時から揚げる", 'words' => "業界一\n他店より"), JSON_UNESCAPED_UNICODE));
    $G = function (array $v): int { $id = kc_insert('goods', $v + array('ok' => 1, 'ok_by' => '見本 花子', 'by_' => '見本 次郎')); kc_ghist($id, '書いた'); return $id; };
    $higa = $G(array('name' => '日替わり定食', 'desc_' => '主菜・小鉢・ご飯・みそ汁', 'price' => 900, 'use_' => 'in', 'asked' => 'きょうは何かと聞かれる。入口の黒い板に書いてあると答える', 'pop' => 'きょうの主菜は、黒い板に'));
    $saba = $G(array('name' => 'さばのみそ煮定食', 'desc_' => '店でねかせたみそ。水曜の昼だけ', 'price' => 950, 'use_' => 'in'));
    $kara = $G(array('name' => 'から揚げ定食', 'desc_' => 'もも肉5つ。ご飯の量を選べます', 'price' => 980, 'use_' => 'in'));
    $yako = $G(array('name' => '焼きうどん', 'desc_' => '野菜とかつおぶし', 'price' => 780, 'use_' => 'in'));
    $koro = $G(array('name' => 'コロッケ', 'desc_' => 'じゃがいもと牛ひき肉。1つ', 'price' => 160, 'use_' => 'out', 'next_price' => 150, 'next_from' => $d(24), 'asked' => '冷めてもおいしいかと聞かれる。冷めたらトースターで2分温めると、衣が戻ると答える', 'pop' => '冷めたら、トースターで2分'));
    $menc = $G(array('name' => 'メンチカツ', 'desc_' => '1つ', 'price' => 220, 'use_' => 'out', 'asked' => 'ソースは要るかと聞かれる。下味が付いているので、まずそのまま食べてほしいと答える'));
    $G(array('name' => '小さい弁当', 'desc_' => 'ご飯少なめ。主菜は日替わりと同じ', 'price' => 600, 'use_' => 'out', 'ok' => 0, 'ok_by' => '', 'by_' => 'AI（MCP）'));
    $pic = kc_insert('picts', array('name' => '湯気の飾り', 'kind' => 'ai', 'looks' => 0, 'people' => 'none', 'w' => 1200, 'h' => 880, 'by_' => '見本 次郎')); @copy(__DIR__ . '/kazari.jpg', kc_pict_dir() . '/' . $pic . '.jpg');
    $P = function (array $v): int { $id = kc_insert('papers', $v + array('by_' => '見本 次郎')); kc_hist($id, '作った'); return $id; };
    $ok = function (int $id) use ($d) { $h = kc_hash(kc_snap(kc_get('papers', $id))); kc_update('papers', $id, array('ok_hash' => $h, 'ok_by' => '見本 花子', 'ok_at' => $d(-1) . ' 15:40:00')); kc_hist($id, '確かめた', kc_code($id, $h)); return $h; };
    $R = function (int $id, int $day, int $qty, string $place, array $x = array()) use ($d) { $p = kc_get('papers', $id); $s = kc_snap($p); foreach ($x['snap'] ?? array() as $gid => $pr) foreach ($s['goods'] as $i => $g) if ($g['id'] === $gid) $s['goods'][$i]['price'] = $pr; if (isset($x['to'])) $s['to'] = $x['to']; if (isset($x['head'])) $s['head'] = $x['head']; kc_insert('prints', array('paper_id' => isset($x['name']) ? 90 : $id, 'name' => $x['name'] ?? $p['name'], 'day' => $d($day), 'qty' => $qty, 'place' => $place, 'snap' => (string)json_encode($s, JSON_UNESCAPED_UNICODE), 'hash' => kc_hash($s), 'gone_at' => $x['gone'] ?? '', 'came' => $x['came'] ?? null, 'by_' => '見本 次郎')); };
    // 1 確かめ待ちのチラシ
    $a = $P(array('kind' => 'chirashi', 'name' => '昼のチラシ（駅前）', 'target' => '午後の会議まで45分しかない方へ', 'head' => '注文から6分。1人の席が8つあります', 'reasons' => "日替わりは、注文から6分で出します（20回計りました）\n1人で座れる席が8つ\nご飯の量は、選んでも同じ値段です", 'ask' => '11時台なら、すぐお座りいただけます', 'cond' => "平日の昼、11時から14時まで\n日替わりは、なくなり次第終わります", 'from_' => $d(1), 'to_' => $d(60), 'goods' => "$higa,$kara", 'pict_id' => $pic, 'tag' => 'ekimae'));
    // 2 止まるチラシ（違う曜日・商品に無い金額・計っていない数・言い切り）
    $x = $d(12); $w = mb_substr(KC_WEEK, kc_dow($x) % 7, 1);
    $P(array('kind' => 'chirashi', 'name' => '夕方のチラシ（直すところあり）', 'target' => '夕飯を作る時間が無い方へ', 'head' => '必ず満足の揚げたて', 'reasons' => "お客様の98%が、また来ると答えました\nコロッケは1つ140円\nご飯の量は、選んでも同じ値段です", 'ask' => (int)substr($x, 5, 2) . '月' . (int)substr($x, 8) . '日（' . $w . '）は、17時から揚げます', 'cond' => '売り切れることがあります', 'from_' => $d(1), 'to_' => $d(45), 'goods' => "$koro,$menc", 'by_' => 'AI（MCP）'));
    // 3 メニュー（確かめてある・出ている。日替わりは880円だったころの紙）
    $m = $P(array('kind' => 'menu', 'name' => '昼のメニュー', 'head' => '昼のメニュー', 'cond' => "ご飯の量は、小・並・大から選べます\n食物アレルギーのある方は、注文の前に店の者へお声がけください", 'from_' => $d(-20), 'to_' => $d(90), 'goods' => "$higa,$saba,$kara,$yako")); $ok($m); $R($m, -20, 12, '店のテーブル', array('snap' => array($higa => 880)));
    // 4 持ち帰りのPOP（確かめてある・もうすぐ値段が変わる）
    $p = $P(array('kind' => 'pop', 'name' => 'コロッケのPOP', 'from_' => $d(-10), 'to_' => $d(23), 'goods' => (string)$koro)); $ok($p); $R($p, -10, 4, '持ち帰りの窓口');
    // これまでに配った紙
    $R($a, -62, 300, '駅前で手渡し', array('name' => '秋の昼のチラシ', 'head' => '注文から6分で出ます', 'to' => $d(-12), 'came' => 11, 'gone' => $d(-12) . ' 20:10:00')); $R($a, -55, 1000, '郵便受け', array('name' => '秋の昼のチラシ', 'head' => '注文から6分で出ます', 'to' => $d(-12), 'came' => 14, 'gone' => $d(-12) . ' 20:12:00')); $R($a, -40, 50, '取引先の受付', array('name' => '秋の昼のチラシ', 'head' => '注文から6分で出ます', 'to' => $d(-12), 'came' => 3));
}

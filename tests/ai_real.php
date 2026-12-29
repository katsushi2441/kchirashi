<?php
/** 本物の AI に、デモの見本で案を出させて読む: KC_TEST_API=http://…/v1 php tests/ai_real.php [回数] */
$tmp = sys_get_temp_dir() . '/kchirashi_ai_' . bin2hex(random_bytes(4)); mkdir($tmp); define('KC_DATA_DIR', $tmp . '/d'); define('KC_API_BASE', getenv('KC_TEST_API')); define('KC_API_KEY', 'local'); define('KC_MODEL', 'gemma4:12b-it-qat'); define('KC_JSON_MODE', 'schema'); define('KC_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
require __DIR__ . '/../public/kchirashi.php'; require __DIR__ . '/../demo/demo_seed/seed.php'; kc_demo_seed(); $p = kc_get('papers', 1); $say = function (array $l, int $m, array $kn, array $p) { foreach ($l as $t) echo '  ', $t, '（', mb_strlen($t), '字）', ($e = kc_check_idea($t, $m, $kn, $p)) ? '  ※' . implode('／', $e) : '', "\n"; };
$goods = array_map(fn($x) => kc_get('goods', $x), kc_ids($p));
foreach (array(array('午後の会議まで45分しかない方へ', '11時台に来てもらう'), array('1人で落ち着いて食べたい方へ', '昼に来てもらう'), array('夕飯を作る時間が無い方へ', '17時に、持ち帰りを買いに寄ってもらう')) as $x) for ($i = 0; $i < (int)($argv[1] ?? 1); $i++) { list($o, $e) = kc_ai_paper(array('target' => $x[0], 'ask' => $x[1]) + $p); echo '■ ', $x[0], ' ', $e, "\n"; if (!$e) { $kn = kc_known(kc_rules(), $goods, $p); $say($o['heads'], 24, $kn, $p); echo "  --理由\n"; $say($o['reasons'], 40, $kn, $p); } }
foreach (array(1, 5, 6) as $g) { $g = kc_get('goods', $g); list($o, $e) = kc_ai_pop($g); echo '■ POP ', $g['asked'], ' ', $e, "\n"; if (!$e) $say($o['pops'], 24, kc_known(kc_rules(), array($g), array()), array('from_' => kc_today(), 'to_' => '', 'basis' => '')); }
exec('rm -rf ' . escapeshellarg($tmp));

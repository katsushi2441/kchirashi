<?php
/** Kurage チラシ・POP — 共通の部品（日付・入力欄・データの置き場・ログイン・画面の枠・CSV）。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function kc_self(): string { return (string)strtok((string)($_SERVER['REQUEST_URI'] ?? '/kchirashi.php'), '?'); }
function kc_u(string $p = '', array $q = array()): string { $q = ($p !== '' ? array('p' => $p) : array()) + $q; return kc_self() . ($q ? '?' . http_build_query($q) : ''); }
function kc_https(): bool { return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' && $_SERVER['HTTPS'] !== '') || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'; }
function kc_path(): string { return rtrim(str_replace('\\', '/', dirname(kc_self())), '/') . '/'; }
function kc_now(): string { return defined('KC_TODAY') ? KC_TODAY . date(' H:i:s') : date('Y-m-d H:i:s'); }
function kc_today(): string { return defined('KC_TODAY') ? KC_TODAY : date('Y-m-d'); }
function kc_days(string $from, string $to): int { return (int)round((strtotime($to . ' 12:00') - strtotime($from . ' 12:00')) / 86400); }
function kc_add_days(string $ymd, int $n): string { return $ymd === '' ? '' : date('Y-m-d', strtotime($ymd . ' 12:00 ' . ($n >= 0 ? '+' : '') . $n . ' days')); }
function kc_rmtree(string $d): void
{
    foreach (array_diff(@scandir($d) ?: array(), array('.', '..')) as $f) { $f = $d . '/' . $f; is_dir($f) && !is_link($f) ? kc_rmtree($f) : @unlink($f); }
    @rmdir($d);
}
function kc_sandbox(): string
{
    static $id = null;
    if ($id !== null) return $id;
    $id = '';
    if (!KC_DEMO) return $id;
    $c = (string)($_COOKIE['kc_d'] ?? '');
    if (preg_match('/^[a-f0-9]{16}$/', $c) && is_dir(KC_DATA_DIR . '/demo/' . $c)) $id = $c;
    elseif (preg_match('/bot|crawl|spider|slurp|preview|fetch|curl|python|http|monitor/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? 'bot'))) return $id = '0000000000000000';
    else $id = bin2hex(random_bytes(8));
    if ($id !== $c && PHP_SAPI !== 'cli') setcookie('kc_d', $id, array('expires' => time() + 86400 * 2, 'path' => rtrim(str_replace('\\', '/', dirname(kc_self())), '/') . '/', 'secure' => kc_https(), 'httponly' => true, 'samesite' => 'Lax'));
    return $id;
}
function kc_dir(): string
{
    $d = KC_DATA_DIR . (KC_DEMO ? '/demo/' . kc_sandbox() : '');
    if (!is_dir($d)) {
        @mkdir($d, 0700, true);
        if (KC_DEMO) kc_demo_sweep();
    }
    if (!is_file(KC_DATA_DIR . '/.htaccess')) @file_put_contents(KC_DATA_DIR . '/.htaccess', "Require all denied\n");
    return $d;
}
function kc_demo_sweep(): void { foreach (glob(KC_DATA_DIR . '/demo/*', GLOB_ONLYDIR) ?: array() as $d) if (filemtime($d) < time() - 86400 * 2) kc_rmtree($d); }
/** まとめて書く。途中で失敗したら、全部を元に戻す。中で呼ばれたら、外側と一緒にまとめる（PDO の inTransaction は、exec で始めた分を数えない版がある）。 */
function kc_tx(callable $f)
{
    static $in = false; if ($in) return $f();
    $db = kc_db(); if ($in) return $f();
    $db->exec('BEGIN IMMEDIATE'); $in = true;
    try { $r = $f(); $db->exec('COMMIT'); return $r; } catch (Throwable $e) { try { $db->exec('ROLLBACK'); } catch (Throwable $x) { } throw $e; } finally { $in = false; }
}
/** 数は数のまま渡す（文字として渡すと、式と比べたときに一致しない）。 */
function kc_stmt(string $sql, array $a): PDOStatement { $s = kc_db()->prepare($sql); foreach (array_values($a) as $i => $v) $s->bindValue($i + 1, $v, is_int($v) || is_bool($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR)); $s->execute(); return $s; }
function kc_one(string $sql, array $a = array()): ?array { return kc_stmt($sql, $a)->fetch() ?: null; }
function kc_all(string $sql, array $a = array()): array { return kc_stmt($sql, $a)->fetchAll(); }
function kc_exec(string $sql, array $a = array()): void { kc_stmt($sql, $a); }
function kc_count(string $sql, array $a = array()): int { return (int)array_values(kc_one($sql, $a) ?? array(0))[0]; }
function kc_set(string $k, ?string $v = null): string
{
    if ($v !== null) { kc_exec('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', array($k, $v)); return $v; }
    return (string)(kc_one('SELECT v FROM settings WHERE k = ?', array($k))['v'] ?? '');
}
function kc_insert(string $table, array $v): int
{
    $v += array('created_at' => kc_now(), 'updated_at' => kc_now());
    kc_exec('INSERT INTO ' . $table . ' (' . implode(', ', array_keys($v)) . ') VALUES (' . implode(', ', array_fill(0, count($v), '?')) . ')', array_values($v));
    return (int)kc_db()->lastInsertId();
}
function kc_update(string $table, int $id, array $v): void
{
    $v['updated_at'] = kc_now();
    kc_exec('UPDATE ' . $table . ' SET ' . implode(', ', array_map(fn($k) => $k . ' = ?', array_keys($v))) . ' WHERE id = ?', array_merge(array_values($v), array($id)));
}
function kc_get(string $table, int $id): ?array { return $id ? kc_one('SELECT * FROM ' . $table . ' WHERE id = ?', array($id)) : null; }
function kc_new_stamp(): string { return bin2hex(random_bytes(12)); }
function kc_session_start(): void
{
    session_name('kchirashi_' . substr(hash('sha256', KC_HOME . "\0" . KC_DATA_DIR), 0, 12));
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1'); ini_set('session.gc_maxlifetime', '28800');
    session_set_cookie_params(array('lifetime' => 0, 'path' => kc_path(), 'secure' => kc_https(), 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}
function kc_in(): bool { return kc_me() !== null; }
function kc_enter(array $u): void { session_regenerate_id(true); $_SESSION = array('kc_in' => array('id' => (int)$u['id'], 'fp' => kc_fp($u))); }
/** 合言葉の決まり。戻り値はエラーの言葉。 */
function kc_pass_check(string $p, string $login): string
{
    if (mb_strlen($p) < KC_PASS_MIN) return '合言葉は ' . KC_PASS_MIN . ' 文字以上にしてください。'; if (strlen($p) > 72) return '合言葉が長すぎます（72バイトまで）。';
    return $login !== '' && mb_stripos($p, $login) !== false ? '合言葉に、入るときの名前を入れないでください。' : (count(array_unique(mb_str_split($p))) < 4 ? '同じ文字の繰り返しの合言葉は使えません。' : '');
}
function kc_csrf(): string { if (empty($_SESSION['kc_csrf'])) $_SESSION['kc_csrf'] = bin2hex(random_bytes(16)); return '<input type="hidden" name="csrf" value="' . h($_SESSION['kc_csrf']) . '">'; }
function kc_csrf_ok(): bool { return isset($_SESSION['kc_csrf'], $_POST['csrf']) && is_string($_POST['csrf']) && hash_equals((string)$_SESSION['kc_csrf'], $_POST['csrf']); }
function kc_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function kc_go(string $url): void { header('Location: ' . $url); }
function kc_gate(string $file, string $login = '', bool $undo = false): bool
{
    $h = @fopen(kc_dir() . '/' . $file, 'c+'); if (!$h) return false;
    flock($h, LOCK_EX); $now = time(); $keys = array('ip:' . (string)($_SERVER['REMOTE_ADDR'] ?? '') => 10); if ($login !== '') $keys['login:' . hash('sha256', mb_strtolower($login))] = 20;
    $a = json_decode((string)stream_get_contents($h), true) ?: array();
    foreach ($a as $k => $ts) { $a[$k] = array_values(array_filter((array)$ts, fn($t) => $t > $now - 600)); if (!$a[$k]) unset($a[$k]); }
    $ok = true; foreach ($keys as $k => $max) if (count($a[$k] ?? array()) >= $max) $ok = false;
    if ($undo) { foreach ($keys as $k => $_) if (!empty($a[$k])) { array_pop($a[$k]); if (!$a[$k]) unset($a[$k]); } } elseif ($ok) foreach ($keys as $k => $_) $a[$k][] = $now;
    ftruncate($h, 0); rewind($h); fwrite($h, (string)json_encode($a)); fflush($h); flock($h, LOCK_UN); fclose($h);
    return $ok;
}
function kc_msgs(string $msg, string $err): string { return ($msg !== '' ? '<div class="ok-msg">' . h($msg) . '</div>' : '') . ($err !== '' ? '<div class="err">' . nl2br(h($err)) . '</div>' : ''); }
function kc_tag(string $cls, string $text): string { return '<span class="lv ' . h($cls) . '">' . h($text) . '</span>'; }
function kc_flash(?string $s = null): string { if ($s !== null) { $_SESSION['kc_flash'] = $s; return ''; } $m = (string)($_SESSION['kc_flash'] ?? ''); unset($_SESSION['kc_flash']); return $m; }
function kc_get_i(string $k): int { return is_scalar($_GET[$k] ?? 0) ? (int)($_GET[$k] ?? 0) : 0; }
function kc_get_s(string $k): string { return is_string($_GET[$k] ?? '') ? ($_GET[$k] ?? '') : ''; }
function kc_post_s(string $k, int $n = 300): string { return is_string($_POST[$k] ?? '') ? mb_substr(trim(mb_scrub($_POST[$k] ?? '', 'UTF-8')), 0, $n) : ''; }
function kc_json(string $s): array { $a = json_decode($s, true); return is_array($a) ? $a : array(); }
function kc_h1(string $t, string $btn = ''): string { return '<div class="bar" style="justify-content:space-between"><h1>' . h($t) . '</h1><div class="bar noprint">' . $btn . '</div></div>'; }
function kc_a(string $label, string $p, array $q = array(), string $cls = 'btn ghost sm'): string { return '<a class="' . $cls . '" href="' . h(kc_u($p, $q)) . '">' . h($label) . '</a>'; }
/** $stack=true は、スマホで1行ずつ縦に並べる（押す所が画面の外に出ないように）。 */
function kc_table(array $head, array $rows, string $empty, bool $stack = false): string
{
    if (!$rows) return '<p class="mut">' . h($empty) . '</p>';
    $o = '<div class="scroll-x"><table' . ($stack ? ' class="stack"' : '') . '><tr>'; foreach ($head as $x) $o .= '<th>' . h($x) . '</th>'; $o .= '</tr>';
    foreach ($rows as $r) { $o .= '<tr>'; foreach ($r as $c) $o .= '<td>' . $c . '</td>'; $o .= '</tr>'; }
    return $o . '</table></div>';
}
function kc_card(string $h, string $body): string { return '<div class="card"><h2>' . h($h) . '</h2>' . $body . '</div>'; }
function kc_csv_out(string $name) { header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name . '_' . date('Ymd') . '.csv')); $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); return $o; }
/** 表計算で式として動く頭の文字（前に空白や改行があっても、全角でも）には ' を付ける。数だけの値はそのまま。 */
function kc_csv_cell($x): string { $x = (string)$x; return preg_match('/^[\s\x{3000}\x00-\x1F]*[=+\-@＝＋－＠|%]/u', $x) && !preg_match('/^-?\d+(\.\d+)?$/D', $x) || preg_match('/^[\t\r\n]/', $x) ? "'" . $x : $x; }
function kc_put($o, array $row): void { fputcsv($o, array_map('kc_csv_cell', $row), ',', '"', ''); }
function kc_fields(array $spec, array $v): string
{
    $o = '<div class="fg">';
    foreach ($spec as $f) {
        $k = $f['k']; $t = $f['t'] ?? 'text'; $val = (string)($v[$k] ?? ''); $w = 'w' . ($f['w'] ?? 2);
        if (!empty($f['g'])) $o .= '<h3 class="g" data-g="' . h($k) . '">' . h($f['g']) . '</h3>';
        $lab = h($f['l']) . (!empty($f['req']) ? ' <span class="req">*</span>' : ''); $help = !empty($f['help']) ? '<p class="mut" style="margin:2px 0 0">' . h($f['help']) . '</p>' : '';
        if ($t === 'check') { $o .= '<div class="' . $w . '" data-f="' . h($k) . '"><label class="c"><input type="checkbox" id="f_' . h($k) . '" name="' . h($k) . '" value="1"' . ((int)$val ? ' checked' : '') . '> <span>' . $lab . '</span></label>' . $help . '</div>'; continue; }
        $o .= '<div class="' . $w . '" data-f="' . h($k) . '"><label class="f" for="f_' . h($k) . '">' . $lab . '</label>';
        if ($t === 'select' || $t === 'ref') { $o .= '<select id="f_' . h($k) . '" name="' . h($k) . '">'; foreach ($f['o'] ?? array('' => '（なし）') as $ok => $ot) $o .= '<option value="' . h($ok) . '"' . ((string)$ok === $val ? ' selected' : '') . '>' . h($ot) . '</option>'; $o .= '</select>'; }
        elseif ($t === 'textarea') $o .= '<textarea id="f_' . h($k) . '" name="' . h($k) . '"' . (!empty($f['rows']) ? ' style="min-height:' . (int)$f['rows'] * 30 . 'px"' : '') . ' placeholder="' . h($f['ph'] ?? '') . '">' . h($val) . '</textarea>';
        else $o .= '<input type="text" id="f_' . h($k) . '" name="' . h($k) . '" value="' . h($val) . '" placeholder="' . h($f['ph'] ?? ($t === 'date' ? '2026-04-01' : '')) . '"' . ($t === 'num' ? ' inputmode="decimal"' : '') . ($t === 'date' ? ' autocomplete="off"' : '') . '>';
        $o .= $help . '</div>';
    }
    return $o . '</div>';
}

function kc_db(): PDO
{
    static $db = null, $at = ''; $path = kc_dir() . '/kchirashi.sqlite'; if ($db !== null && $at === $path) return $db;
    $at = $path; $db = new PDO('sqlite:' . $path, null, null, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
    $db->exec('PRAGMA busy_timeout=15000'); $db->exec('PRAGMA foreign_keys=ON'); $db->exec('PRAGMA secure_delete=ON');
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < KC_SCHEMA) {   // 表を作るのは、鍵を取った1人だけ（同時に開かれてもぶつからない）
        $h = fopen(kc_dir() . '/schema.lock', 'c'); if (!$h || !flock($h, LOCK_EX)) throw new RuntimeException('データの置き場に書けません');
        try { if ((int)$db->query('PRAGMA user_version')->fetchColumn() < KC_SCHEMA) kc_make_tables($db); } finally { flock($h, LOCK_UN); fclose($h); }
    }
    if (KC_DEMO) @touch(kc_dir());
    return $db;
}
function kc_make_tables(PDO $db): void
{
    $db->query('PRAGMA journal_mode=' . (KC_DEMO ? 'DELETE' : 'WAL'))->fetchAll();
    $new = !$db->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'users'")->fetchColumn();
    $id = '(id INTEGER PRIMARY KEY AUTOINCREMENT, '; $t = 'created_at TEXT, updated_at TEXT)';
    $s = fn(string $k) => $k . " TEXT NOT NULL DEFAULT '', ";
    $db->exec("CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)");
    // 使う人。stamp は合言葉・役割・停止を変えるたびに作り直す印
    $db->exec("CREATE TABLE IF NOT EXISTS users $id login TEXT NOT NULL UNIQUE, name TEXT NOT NULL, role TEXT NOT NULL, hash TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, stamp TEXT NOT NULL, $t");
    // 商品。price は税込・next_ は値段の予約・was_ は前の値段と売っていた期間・asked はお客様に聞かれること・ok は人が確かめたか・off は売り終わり
    $db->exec("CREATE TABLE IF NOT EXISTS goods $id name TEXT NOT NULL, " . $s('desc_') . "price INTEGER NOT NULL DEFAULT 0, " . $s('use_') . "next_price INTEGER NOT NULL DEFAULT 0, " . $s('next_from') . "was INTEGER NOT NULL DEFAULT 0, " . $s('was_from') . $s('was_to') . $s('asked') . $s('pop') . $s('ideas') . "ok INTEGER NOT NULL DEFAULT 0, " . $s('ok_by') . "off INTEGER NOT NULL DEFAULT 0, rev INTEGER NOT NULL DEFAULT 1, " . $s('by_') . $t);
    // 絵と写真。kind は photo（実物の写真）か ai（AI の絵・飾り）・looks は商品や仕上がりの見た目か・people は人が写るか
    $db->exec("CREATE TABLE IF NOT EXISTS picts $id name TEXT NOT NULL, kind TEXT NOT NULL, looks INTEGER NOT NULL DEFAULT 0, " . $s('people') . "w INTEGER NOT NULL DEFAULT 0, h INTEGER NOT NULL DEFAULT 0, " . $s('by_') . $t);
    // 紙。ok_hash は確かめたときの中身の印（商品の値段も入る。どれか1つでも変わると、確かめた印が外れる）
    $db->exec("CREATE TABLE IF NOT EXISTS papers $id kind TEXT NOT NULL, name TEXT NOT NULL, " . $s('target') . $s('head') . $s('reasons') . $s('ask') . $s('cond') . $s('basis') . $s('from_') . $s('to_') . $s('goods') . "pict_id INTEGER NOT NULL DEFAULT 0, " . $s('tag') . $s('ideas') . "rev INTEGER NOT NULL DEFAULT 1, " . $s('ok_hash') . $s('ok_by') . $s('ok_at') . $s('by_') . $t);
    // 刷った控え。snap は刷ったときの中身の全部・gone_at ははがした（配り終えた）時・came は来た人
    $db->exec("CREATE TABLE IF NOT EXISTS prints $id paper_id INTEGER NOT NULL, name TEXT NOT NULL, day TEXT NOT NULL, qty INTEGER NOT NULL, place TEXT NOT NULL, snap TEXT NOT NULL, hash TEXT NOT NULL, " . $s('gone_at') . $s('gone_by') . "came INTEGER, " . $s('by_') . $t);
    $db->exec("CREATE TABLE IF NOT EXISTS hist $id paper_id INTEGER NOT NULL DEFAULT 0, goods_id INTEGER NOT NULL DEFAULT 0, " . $s('who') . "act TEXT NOT NULL, " . $s('body') . $t);
    $db->exec("CREATE TABLE IF NOT EXISTS logs $id who TEXT NOT NULL, act TEXT NOT NULL, $t");
    $db->exec('CREATE INDEX IF NOT EXISTS h_p ON hist(paper_id); CREATE INDEX IF NOT EXISTS h_g ON hist(goods_id)');
    if ($new && KC_DEMO) kc_demo_seed();
    $db->exec('PRAGMA user_version=' . KC_SCHEMA);
}
function kc_log(string $act): void { kc_insert('logs', array('who' => (string)($GLOBALS['kc_agent'] ?? '') ?: (string)(kc_me()['name'] ?? '設定'), 'act' => mb_substr($act, 0, 300))); }

/* ================= ログイン（1人ずつ） ================= */
function kc_roles(): array { return array('admin' => '管理', 'check' => '確かめる人', 'write' => '作る人'); }
/** 入った印。置いたフォルダ・人・役割・合言葉のハッシュ・stamp から作り、開くたびに確かめる（同じホストに複数置いても混ざらない・停止や変更ですぐ止まる）。 */
function kc_fp(array $u): string { return hash('sha256', implode("\0", array(KC_HOME, realpath(KC_DATA_DIR) ?: KC_DATA_DIR, $u['id'], $u['role'], $u['hash'], $u['stamp']))); }
function kc_me(): ?array
{
    static $me = false, $key = '';
    $k = serialize(array($_SESSION['kc_in'] ?? null, $_SESSION['kc_demo_role'] ?? null));
    if ($me !== false && $k === $key) return $me;
    $key = $k;
    if (KC_DEMO) { $r = (string)($_SESSION['kc_demo_role'] ?? 'admin'); return $me = kc_one('SELECT * FROM users WHERE login = ?', array('demo-' . (isset(kc_roles()[$r]) ? $r : 'admin'))); }
    $s = $_SESSION['kc_in'] ?? null; if (!is_array($s)) return $me = null;
    $u = kc_get('users', (int)($s['id'] ?? 0));
    if (!$u || (int)$u['active'] !== 1 || !hash_equals(kc_fp($u), (string)($s['fp'] ?? ''))) return $me = null;
    return $me = $u;
}
function kc_role(): string { return (string)(kc_me()['role'] ?? ''); }
function kc_admin(): bool { return kc_role() === 'admin'; }
/** 刷ってよいかと値段を決められる人（管理・確かめる人）か。作る人は、紙と商品の下書きと、刷った記録まで。 */
function kc_can_ok(): bool { return in_array(kc_role(), array('admin', 'check'), true); }
function kc_other_admin(int $id): bool { return kc_count("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1 AND id <> ?", array($id)) > 0; }


/* ================= 画面 ================= */
function kc_head(string $title, string $lang = 'ja', bool $private = true): void
{
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('X-Frame-Options: SAMEORIGIN');
    $robots = !KC_DEMO || !$private;   // 会社の画面は検索に出さない。公開デモだけは載せる
    if ($robots) header('X-Robots-Tag: noindex');
    $c = h(KC_BRAND_COLOR);
    echo '<!doctype html><html lang="' . h($lang) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">'
       . ($robots ? '<meta name="robots" content="noindex">' : '') . '<meta name="color-scheme" content="light only"><meta name="theme-color" content="' . $c . '"><title>' . h($title) . '</title><style>'
       . ':root{--b:' . $c . ';--bd:#8f3714;--ink:#1b2329;--mut:#55626c;--line:#eed8cf;--paper:#fdf8f5;--soft:#fbe9e1}'
       . '*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}'
       . 'body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",Meiryo,sans-serif;line-height:1.7;-webkit-text-size-adjust:100%}'
       . 'img{max-width:100%}.wrap{max-width:1140px;margin:0 auto;padding:14px}a{color:var(--bd)}'
       . 'header.top{background:#fff;border-bottom:3px solid var(--b)}header.top .wrap{display:flex;align-items:center;gap:10px;padding:9px 14px;flex-wrap:wrap}'
       . 'a.brand{display:flex;align-items:center;gap:8px;color:var(--ink);text-decoration:none;font-weight:900;font-size:16.5px;min-width:0}a.brand img{width:32px;height:36px;object-fit:contain;flex:0 0 auto}a.brand small{display:block;font-size:11px;font-weight:400;color:var(--mut);line-height:1.2}'
       . 'nav.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto;align-items:center}nav.tabs a{font-size:13px;padding:5px 11px;border:1px solid var(--line);border-radius:99px;text-decoration:none;color:var(--mut);background:#fff;white-space:nowrap}nav.tabs a.on{border-color:var(--b);color:var(--bd);font-weight:800}'
       . '.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;margin:12px 0;min-width:0}'
       . 'h1{font-size:21px;margin:2px 0 8px;line-height:1.4;word-break:break-word}h2{font-size:16.5px;margin:0 0 8px}h3{font-size:15px;margin:12px 0 6px}p{margin:0 0 8px}.mut{color:var(--mut);font-size:13.5px}'
       . '.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--b);color:#fff;border:0;border-radius:12px;padding:11px 18px;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;-webkit-appearance:none}'
       . '.btn.ghost{background:#fff;color:var(--bd);border:2px solid var(--b)}.btn.gray{background:#fff;color:var(--mut);border:2px solid #ccd7de}.btn.sm{font-size:13px;padding:6px 12px;border-radius:9px;white-space:nowrap}'
       . '.lv{display:inline-block;border-radius:7px;padding:1px 9px;font-size:12.5px;font-weight:900;max-width:100%}.lv.over,.lv.leak,.lv.trouble,.lv.notfixed,.lv.ng{background:#fdeaea;color:#a11d1d;border:1px solid #eab6b6}.lv.near,.lv.draft,.lv.unknown,.lv.hold{background:#fff4d6;color:#7a5200;border:1px solid #ecd08a}.lv.ok,.lv.fixed{background:#e7f5ea;color:#1c5e2c;border:1px solid #addcb7}.lv.gray,.lv.na{background:#eef0f2;color:#4b5563;border:1px solid #d1d5db}'
       . 'input[type=text],input[type=password],input[type=search],input[type=file],select,textarea{width:100%;font-size:16px;font-family:inherit;border:2px solid var(--line);border-radius:11px;padding:9px 12px;background:#fff;color:var(--ink)}textarea{min-height:80px;line-height:1.7}'
       . 'label.f{display:block;font-size:13px;font-weight:800;margin:10px 0 4px}label.c{display:inline-flex;gap:6px;align-items:flex-start;margin:10px 12px 2px 0;font-size:14.5px;font-weight:700}label.c input{margin-top:6px}.req{color:#b42318}'
       . '.fg{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:0 12px}.fg>*{min-width:0}.w1{grid-column:span 6}.w2{grid-column:span 3}.w3{grid-column:span 2}.fg h3.g{grid-column:span 6;border-top:1px dashed var(--line);padding-top:10px;margin:14px 0 0;color:var(--bd)}'
       . '.grid2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px}.grid2>*{min-width:0}.grid4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.grid4>*{min-width:0}'
       . '.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch;max-width:100%}table{border-collapse:collapse;width:100%;font-size:13.5px}th,td{border-bottom:1px solid var(--line);padding:7px 9px;text-align:left;vertical-align:top;word-break:break-word}th{background:#fbe9e1;white-space:nowrap;font-size:12.5px}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}td.d{white-space:nowrap}'
       . 'dl.meta{display:grid;grid-template-columns:max-content minmax(0,1fr);gap:3px 14px;margin:0;font-size:13.5px}dl.meta dt{color:var(--mut)}dl.meta dd{margin:0;word-break:break-word}'
       . '.stat{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px 14px;min-width:0;display:block}.stat b{display:block;font-size:24px;line-height:1.2}.stat span{font-size:12.5px;color:var(--mut)}a.stat{text-decoration:none;color:var(--ink)}.stat b.ng{color:#a11d1d}'
       . '.note{background:#fff8e6;border:1px solid #e9c46a;color:#5e4500;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}.info{background:#fcf0ea;border:1px solid #e6bca8;color:#8f3714;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}'
       . '.demo{background:#fff8e6;border:1px solid #e3b440;color:#6b4d00;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}.err{background:#fdeaea;border:1px solid #eab6b6;color:#8a2f2f;border-radius:10px;padding:8px 12px;font-size:14px;margin:10px 0}.ok-msg{background:#e7f5ea;border:1px solid #addcb7;color:#1c5e2c;border-radius:10px;padding:8px 12px;font-size:14px;margin:10px 0}'
       . '.bar{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.bar select{width:auto;max-width:100%}.bar input[type=search]{max-width:320px;flex:1 1 0;min-width:0}li{overflow-wrap:anywhere}'
              . 'details.box{background:#fdfaf8;border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin:8px 0}'
       . '.chips{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0}.chips a{font-size:13px;padding:4px 11px;border:1px solid var(--line);border-radius:99px;text-decoration:none;color:var(--mut);background:#fff}.chips a.on{border-color:var(--b);color:var(--bd);font-weight:800;background:var(--soft)}'
       . '.rw{display:block;background:#fff;border:1px solid var(--line);border-left:6px solid var(--line);border-radius:12px;padding:10px 14px;margin:8px 0;text-decoration:none;color:var(--ink)}.rw:hover{background:var(--soft)}.rw.over{border-left-color:#c23b3b}.rw.near{border-left-color:#e0a100}.rw.fin{color:var(--mut)}.rw b{font-size:16px;word-break:break-word}.rw dl{display:flex;flex-wrap:wrap;gap:1px 14px;margin:4px 0 0;font-size:13.5px}.rw dl div{display:flex;gap:5px;min-width:0}.rw dt{color:var(--mut);white-space:nowrap}.rw dd{margin:0;word-break:break-word;min-width:0}'
       . '.it{border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin:10px 0;background:#fff}.it.off{background:#f3f5f7}.cf{border:2px solid #e3b440;background:#fffaf0;border-radius:12px;padding:10px 14px;margin:10px 0}.cf label{display:flex;gap:8px;align-items:flex-start;padding:7px 4px;cursor:pointer}.cf input{width:20px;height:20px;flex:0 0 auto;margin-top:3px}.cf span{min-width:0;word-break:break-word;white-space:pre-wrap}'
       . 'input[type=date]{width:100%;font-size:16px;font-family:inherit;border:2px solid var(--line);border-radius:11px;padding:8px 12px;background:#fff;color:var(--ink);min-height:46px}.nw{white-space:nowrap}.lnk{border:0;background:none;color:var(--mut);text-decoration:underline;font:inherit;cursor:pointer;padding:0}h3.g{color:var(--bd)}'
       . '.src{border-left:5px solid var(--b);background:var(--soft);border-radius:0 10px 10px 0;padding:9px 13px;margin:8px 0;word-break:break-word}.src small{display:block;color:var(--mut);font-size:12.5px}.ctx{color:var(--mut);font-size:13px;margin:4px 0}.old{text-decoration:line-through;color:#8a2f2f;background:#fdeaea}.new{background:#e7f5ea;color:#1c5e2c}'
       . '.pick{display:flex;gap:10px;align-items:flex-start;padding:8px 6px;border-bottom:1px solid var(--line);cursor:pointer}.pick:hover{background:var(--paper)}.pick input{width:20px;height:20px;margin-top:3px;flex:0 0 auto}.pick>span{min-width:0;word-break:break-word}'
       . '.ch{display:block;width:100%;text-align:left;background:#fff;border:2px solid var(--line);border-radius:14px;padding:14px 16px;margin:10px 0;font:inherit;font-size:16.5px;font-weight:700;color:var(--ink);cursor:pointer}.ch:hover,.ch:focus{border-color:var(--b);background:var(--soft)}.ql{margin:0;padding-left:1.4em}.ql li.y{font-weight:800;color:#1c5e2c}'
       . '.pg{height:10px;background:#f3ded5;border-radius:99px;overflow:hidden;margin:6px 0}.pg i{display:block;height:100%;background:var(--b)}.big{font-size:19px;font-weight:800;line-height:1.6}'
       . '[hidden]{display:none!important}footer{text-align:center;font-size:12px;color:var(--mut);padding:14px 0 calc(26px + env(safe-area-inset-bottom))}footer a{color:var(--mut)}'
       . '@media(max-width:760px){.grid2{grid-template-columns:minmax(0,1fr)}.grid4{grid-template-columns:repeat(2,minmax(0,1fr))}.w2,.w3{grid-column:span 6}nav.tabs{margin-left:0;width:100%}.scroll-x>table{min-width:680px}.scroll-x>table.stack{min-width:0}.stack,.stack tbody,.stack tr,.stack td{display:block}.stack tr:first-child{display:none}.stack tr{border-bottom:1px solid var(--line);padding:8px 0}.stack td{border:0;padding:3px 0}}'
       . '@media print{header.top,.noprint,footer,.demo,.owner-bar{display:none!important}body{background:#fff;font-size:10.5pt}.card{border:0;padding:0;margin:0 0 10px}.wrap{max-width:none;padding:0}th{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.scroll-x{overflow:visible}}'
       . 'iframe.kami{width:100%;border:1px solid var(--line);border-radius:10px;background:#e8e4e1;display:block}.price{font-size:20px;font-weight:900;color:var(--bd);white-space:nowrap}.th{width:100%;height:150px;object-fit:contain;background:#f3efec;border-radius:10px}'
       . '.post{white-space:pre-wrap;overflow-wrap:anywhere;font-size:16.5px;line-height:1.85;background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;margin:8px 0}.stopbar{background:#a32020;color:#fff;border-radius:12px;padding:12px 16px;font-weight:800;margin:10px 0}.btn[disabled]{opacity:.5}ul.ng li{margin:4px 0}ul.ng{margin:6px 0;padding-left:1.3em}'
       . '</style></head><body>';
}

function kc_top(string $on = ''): void
{
    $me = $on !== 'login' ? kc_me() : null;
    $tabs = array('' => 'きょう', 'papers' => '紙', 'goods' => '商品と値段', 'prints' => '刷った控え', 'picts' => '絵と写真') + (kc_admin() ? array('rules' => 'お店', 'users' => '使う人') : array()); if ($me && ($w = kc_count('SELECT COUNT(*) FROM goods WHERE ok = 0 AND off = 0'))) $tabs['goods'] .= '（未確認' . $w . '）';
    echo '<header class="top"><div class="wrap"><a class="brand" href="' . h(kc_u()) . '"><img src="kchirashi-mascot.png" width="32" height="36" alt="Kurage"><span>' . KC_NAME . '<small>' . h(KC_ORG_NAME) . ($me ? '・' . h($me['name'] . '（' . kc_roles()[$me['role']] . '）') : '') . '</small></span></a>';
    if ($me && count($tabs) > 1) { echo '<nav class="tabs">'; foreach ($tabs as $p => $t) echo '<a class="' . ($p === $on ? 'on' : '') . '" href="' . h(kc_u($p)) . '">' . h($t) . '</a>'; echo '</nav>'; }
    echo '</div></header><div class="wrap">';
    if (KC_DEMO) {
        echo '<div class="demo bar" style="justify-content:space-between"><span>これはデモです。架空の食堂の見本で、あなた専用です（ほかの人には見えません）。2日で消えます。人の顔が写った写真は入れないでください。</span><form method="post" class="bar" action="' . h(kc_u('role')) . '">' . kc_csrf();
        foreach (kc_roles() as $k => $l) if ($k !== kc_role()) echo '<button class="btn gray sm" name="role" value="' . $k . '">' . h($l) . 'の画面にする</button>';
        echo '</form></div>';
    }
}
function kc_foot(): void
{
    $me = kc_me();
    echo '</div><footer>' . KC_NAME;
    if (kc_admin()) echo '　<a href="' . h(kc_u('settings')) . '">設定の確かめ</a>';
    if (!KC_DEMO && $me) echo '　<a href="' . h(kc_u('password')) . '">自分の合言葉</a>　<form method="post" action="' . h(kc_u('logout')) . '" style="display:inline">' . kc_csrf() . '<button class="lnk">ログアウト</button></form>';
    if (KC_DEMO) echo '<p style="margin:6px 0">これはデモです。<a href="./#ref=kchirashi-demo-foot">製品の説明を見る</a></p>';
    echo '</footer></body></html>';
}
function kc_404(string $why = '見つかりません', int $code = 404): void { http_response_code($code); kc_head($why . '｜' . KC_NAME); kc_top('x'); echo '<div class="card"><h1>' . h($why) . '</h1><a class="btn" href="' . h(kc_u()) . '">はじめの画面へ</a></div>'; kc_foot(); }
function kc_begin(string $title, string $tab, string $btn = '', string $err = ''): void { kc_head($title . '｜' . KC_NAME); kc_top($tab); echo kc_msgs(kc_flash(), $err) . kc_h1($title, $btn); }
/** 送られた値を欄の決まりで読む。戻り値は [値, エラー]。読めない値は、黙って空にしない。 */
function kc_read(array $spec, array $src): array
{
    $v = array(); $err = '';
    foreach ($spec as $f) {
        $k = $f['k']; $t = $f['t'] ?? 'text'; $in = $src[$k] ?? ''; $in = is_scalar($in) ? (string)$in : ''; $e = '';
        if ($t === 'check') { $v[$k] = $in !== '' && $in !== '0' ? 1 : 0; continue; }
        $raw = trim(str_replace("\r\n", "\n", mb_scrub($in, 'UTF-8'))); $max = $f['max'] ?? ($t === 'textarea' ? 4000 : 200);
        // 値段と日付は、全角・コンマ・「円」が付いていても、同じ形にそろえてしまう（読めないものはそのまま残し、点検で知らせる）
        if ($t === 'num') { $x = str_replace(array(',', '、', ' '), '', mb_convert_kana($raw, 'as', 'UTF-8')); if (preg_match('/^(\d+(?:\.\d+)?)(円|時間|分|日)?$/u', $x, $m)) $raw = $m[1]; }
        if ($t === 'date' && preg_match('#^(\d{4})[-/.年](\d{1,2})[-/.月](\d{1,2})日?$#u', mb_convert_kana($raw, 'as', 'UTF-8'), $m)) $raw = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        if (!empty($f['req']) && $raw === '') $e = $f['l'] . ($t === 'select' ? 'を選んでください。' : 'を入れてください。');
        elseif ($t === 'int') { $x = mb_convert_kana($raw, 'as', 'UTF-8'); if (!preg_match('/^\d{1,6}$/', $x)) $e = $f['l'] . 'は、数字で入れてください。'; $raw = $x; }
        elseif ($t === 'select' && !array_key_exists($raw, $f['o'])) $e = $f['l'] . 'の値が選ぶ欄にありません。';
        elseif (mb_strlen($raw) > $max) $e = $f['l'] . 'は ' . number_format($max) . ' 字までです（いま ' . number_format(mb_strlen($raw)) . ' 字）。';
        if ($e !== '' && $err === '') $err = $e;
        $v[$k] = $raw;
    }
    return array($v, $err);
}
/** 登録と直しの共通の形。 */
function kc_edit_form(string $title, array $spec, array $v, string $err, string $tab, string $lead = '', string $extra = '', string $del = '', string $after = ''): void
{
    kc_head($title . '｜' . KC_NAME); kc_top($tab);
    echo '<div class="card"><h1>' . h($title) . '</h1>' . ($lead !== '' ? '<p class="mut">' . h($lead) . '</p>' : '') . kc_msgs(kc_flash(), $err) . '<form method="post" enctype="multipart/form-data" id="ef">' . kc_csrf() . kc_fields($spec, $v) . $extra . '<p style="margin-top:14px"><button class="btn" name="save" value="1">保存する</button></p></form>'
       . ($del !== '' ? '<form method="post" onsubmit="return confirm(\'消します。元に戻せません。よろしいですか？\')">' . kc_csrf() . '<button class="btn gray sm" name="del" value="1">' . h($del) . '</button></form>' : '') . '</div>' . $after;
    kc_foot();
}

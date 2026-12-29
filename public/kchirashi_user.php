<?php
/** Kurage チラシ・POP — ログインと、使う人の画面。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);

/* ================= ログイン ================= */
function kc_page_login(): void
{
    $first = kc_count('SELECT COUNT(*) FROM users') === 0; $err = ''; $login = kc_post_s('login', 60); $name = kc_post_s('name', 60);
    $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    if (kc_post() && isset($_POST['enter'])) {
        if (!kc_csrf_ok()) $err = '画面が古くなっています。もう一度入れてください。';
        elseif (!kc_gate('gate.json', $login)) $err = '続けて間違えたため、しばらく入れません。10分ほど待ってください。';
        elseif ($first) {
            if (KC_SETUP_PASS === '' || !hash_equals(KC_SETUP_PASS, is_string($_POST['setup'] ?? null) ? $_POST['setup'] : '')) $err = '登録の合言葉が違います（設定ファイルの KC_SETUP_PASS）。';
            elseif ($name === '' || !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $login)) $err = '名前と、入るときの名前（半角の英数字）を入れてください。';
            elseif (($err = kc_pass_check($pw, $login)) === '') {
                $id = kc_tx(fn() => kc_count('SELECT COUNT(*) FROM users') ? 0 : kc_insert('users', array('login' => $login, 'name' => $name, 'role' => 'admin', 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'stamp' => kc_new_stamp())));
                if ($id) { kc_gate('gate.json', $login, true); kc_enter(kc_get('users', $id)); kc_log('最初の1人を登録した'); kc_go(kc_u()); return; }
                $err = 'もう登録されています。';
            }
        } else {
            $u = kc_one('SELECT * FROM users WHERE login = ?', array($login));
            // 名前が無いときも同じだけ時間を使う（登録があるかどうかを、かかる時間から分からないように）
            $hit = password_verify($pw, $u ? $u['hash'] : '$2y$10$1atPin6PcKS3MbtDcVAfOuSbV5vjP/whyxyihdOtkqLr4q1F6btAi') && $u && (int)$u['active'] === 1;
            if ($hit) { kc_gate('gate.json', $login, true); kc_enter($u); kc_go(kc_u()); return; }
            $err = '入るときの名前か、合言葉が違います。';
        }
    }
    kc_head(($first ? '最初の1人の登録' : '入る') . '｜' . KC_NAME); kc_top('login');
    echo '<div class="card" style="max-width:480px;margin:20px auto"><h1>' . ($first ? '最初の1人（管理）を登録する' : KC_NAME . 'に入る') . '</h1>' . kc_msgs('', $err) . '<form method="post">' . kc_csrf();
    if ($first) echo '<label class="f" for="setup">登録の合言葉（設定ファイルの KC_SETUP_PASS）</label><input type="password" id="setup" name="setup" autocomplete="off"><label class="f" for="name">名前</label><input type="text" id="name" name="name" value="' . h($name) . '">';
    echo '<label class="f" for="login">入るときの名前</label><input type="text" id="login" name="login" value="' . h($login) . '" autocomplete="username" autocapitalize="none"><label class="f" for="pass">合言葉' . ($first ? '（' . KC_PASS_MIN . '文字以上）' : '') . '</label><input type="password" id="pass" name="pass" autocomplete="' . ($first ? 'new-password' : 'current-password') . '"><p style="margin-top:14px"><button class="btn" name="enter" value="1">' . ($first ? '登録して入る' : '入る') . '</button></p></form></div>';
    kc_foot();
}
function kc_page_logout(int $id): void { if (kc_post()) { $_SESSION = array(); session_regenerate_id(true); } kc_go(kc_u()); }
function kc_page_password(int $id): void
{
    $me = kc_me(); $err = '';
    if (kc_post()) {
        $a = is_string($_POST['now'] ?? null) ? $_POST['now'] : ''; $b = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
        if (!kc_gate('gate.json', $me['login'])) $err = '続けて間違えたため、しばらく変えられません。';
        elseif (!password_verify($a, $me['hash'])) $err = 'いまの合言葉が違います。';
        elseif (($err = kc_pass_check($b, $me['login'])) === '') { kc_gate('gate.json', $me['login'], true); kc_update('users', (int)$me['id'], array('hash' => password_hash($b, PASSWORD_DEFAULT), 'stamp' => kc_new_stamp())); kc_enter(kc_get('users', (int)$me['id'])); kc_flash('合言葉を変えました。'); kc_go(kc_u()); return; }
    }
    kc_begin('自分の合言葉を変える', '', '', $err);
    echo '<div class="card" style="max-width:480px"><form method="post">' . kc_csrf() . '<label class="f" for="now">いまの合言葉</label><input type="password" id="now" name="now" autocomplete="current-password"><label class="f" for="pass">新しい合言葉（' . KC_PASS_MIN . '文字以上）</label><input type="password" id="pass" name="pass" autocomplete="new-password"><p style="margin-top:14px"><button class="btn">変える</button></p></form></div>'; kc_foot();
}

function kc_page_user_edit(int $id): void
{
    $u = $id ? kc_get('users', $id) : null; if ($id && !$u) { kc_404(); return; } $err = '';
    $spec = array(array('k' => 'name', 'l' => '名前', 'req' => 1, 'max' => 60), array('k' => 'login', 'l' => '入るときの名前（半角の英数字）', 'req' => 1, 'max' => 60), array('k' => 'role', 'l' => '役割', 't' => 'select', 'o' => kc_roles()), array('k' => 'active', 'l' => '使える（外すと、すぐに入れなくなります）', 't' => 'check', 'w' => 1)); $v = $u ?? array('active' => 1, 'role' => 'write');
    if (kc_post() && isset($_POST['del']) && $u) { if ($id === (int)kc_me()['id']) $err = '自分は消せません。'; elseif (!kc_other_admin($id)) $err = '管理の人がいなくなるので、消せません。'; else { kc_exec('DELETE FROM users WHERE id = ?', array($id)); kc_log('使う人を消した：' . $u['name']); kc_flash('消しました。'); kc_go(kc_u('users')); return; } }
    elseif (kc_post()) {
        list($v, $err) = kc_read($spec, $_POST); $pw = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : ''; if ($err === '' && !preg_match('/^[A-Za-z0-9._@-]{2,60}$/', $v['login'])) $err = '入るときの名前は、半角の英数字と . _ @ - で2文字以上にしてください。'; if ($err === '' && kc_one('SELECT 1 x FROM users WHERE login = ? AND id <> ?', array($v['login'], $id))) $err = '同じ「入るときの名前」の人がいます。';
        if ($err === '' && (!$u || $pw !== '')) $err = kc_pass_check($pw, $v['login']); if ($err === '' && $u && $u['role'] === 'admin' && ($v['role'] !== 'admin' || !$v['active']) && !kc_other_admin($id)) $err = '管理の人がいなくなるので、変えられません。';
        if ($err === '') { if ($pw !== '') $v['hash'] = password_hash($pw, PASSWORD_DEFAULT); if (!$u || $pw !== '' || $u['role'] !== $v['role'] || (int)$u['active'] !== $v['active']) $v['stamp'] = kc_new_stamp(); if ($u) kc_update('users', $id, $v); else $id = kc_insert('users', $v); if ($id === (int)(kc_me()['id'] ?? 0) || ($_SESSION['kc_in']['id'] ?? 0) === $id) kc_enter(kc_get('users', $id)); kc_log('使う人を保存した：' . $v['name']); kc_flash('保存しました。'); kc_go(kc_u('users')); return; }
    }
    kc_edit_form($u ? '使う人を直す' : '使う人を足す', $spec, $v, $err, 'users', '', '<label class="f" for="pass">' . ($u ? '新しい合言葉（変えないなら空）' : '合言葉（' . KC_PASS_MIN . '文字以上）') . '</label><input type="password" id="pass" name="pass" autocomplete="new-password">', $u ? 'この人を消す' : '');
}

function kc_page_users(int $id): void
{
    $rows = array(); foreach (kc_all('SELECT * FROM users ORDER BY active DESC, id') as $u) $rows[] = array(KC_DEMO ? h($u['name']) : '<a href="' . h(kc_u('user_edit', array('id' => $u['id']))) . '">' . h($u['name']) . '</a>', h($u['login']), h(kc_roles()[$u['role']]) . ((int)$u['active'] ? '' : ' ' . kc_tag('gray', '停止中')));
    kc_begin('使う人', 'users', KC_DEMO ? '' : kc_a('1人足す', 'user_edit', array(), 'btn sm')); if (KC_DEMO) echo '<div class="info">デモでは、使う人の登録と合言葉の変更は止めています。</div>';
    echo '<div class="card"><p class="mut">管理：お店のことと、使う人を決めます。確かめる人：値段を決め、紙を読み、刷ってよいかを決めます。作る人：紙と商品の下書きを作り、刷った記録を付けます。</p>' . kc_table(array('名前', '入るときの名前', '役割'), $rows, 'まだありません。', true) . '</div>'; kc_foot();
}

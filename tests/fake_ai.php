<?php
/** 試験用の AI。決まった案を返す。渡された文を残す（渡してはいけないものが混ざらないかを見るため）。 */
$j = json_decode((string)file_get_contents('php://input'), true); $u = (string)(end($j['messages'])['content'] ?? ''); if ($f = getenv('KC_FAKE_LOG')) file_put_contents($f, $u, FILE_APPEND); header('Content-Type: application/json');
$o = str_contains($u, '- pops:') ? array('pops' => array('冷めたら、2分温めて', '衣が戻ります')) : array('heads' => array('注文から6分で出します', '1人の席が8つあります', '満足度98%の昼ごはん'), 'reasons' => array('11時台は、席が空いています', 'ご飯の量を選べます'));
echo json_encode(array('choices' => array(array('message' => array('content' => json_encode($o, JSON_UNESCAPED_UNICODE))))), JSON_UNESCAPED_UNICODE);

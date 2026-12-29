<?php
/** Kurage チラシ・POP — 設定の読み込みと、初めの値。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);
date_default_timezone_set('Asia/Tokyo'); mb_internal_encoding('UTF-8');
define('KC_HOME', PHP_SAPI === 'cli' && !getenv('KC_WEB_TEST') ? __DIR__ : dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? __FILE__)));
if (is_file(KC_HOME . '/kchirashi_config.php')) require KC_HOME . '/kchirashi_config.php';
function kc_def(string $k, $v): void { if (!defined($k)) define($k, $v); }
kc_def('KC_ORG_NAME', '株式会社サンプル');       // 画面に出す会社の名前
kc_def('KC_SETUP_PASS', '');                    // 最初の1人を登録するときだけ使う合言葉（空のままでは登録できない）
kc_def('KC_MCP_TOKEN', '');                     // AI の入口（MCP）の合言葉。24字以上。空なら閉じている
kc_def('KC_API_BASE', '');                      // 画面の「AI に案を頼む」に使う AI（OpenAI 互換の API）の URL。空なら使わない
kc_def('KC_API_KEY', '');
kc_def('KC_MODEL', '');
kc_def('KC_JSON_MODE', true);                   // 'schema'＝形まで指定する・true＝JSON とだけ指定する・false＝指定しない
kc_def('KC_EXTRA_PARAMS', array());
kc_def('KC_AI_TIMEOUT', 90);
kc_def('KC_DAY_MAX', 200);                      // 1日の AI の回数
kc_def('KC_PERSON_HOUR', 40);                   // 1人の1時間の AI の回数
kc_def('KC_DATA_DIR', KC_HOME . '/kchirashi_data');
kc_def('KC_DEMO', false);
kc_def('KC_BRAND_COLOR', '#b5481d');
const KC_NAME = 'Kurage チラシ・POP';
const KC_SCHEMA = 1;
const KC_PASS_MIN = 10;
const KC_WEEK = '月火水木金土日';
/** 紙の種類。数は、のせられる商品の数。 */
const KC_KINDS = array('chirashi' => array('チラシ', 4), 'menu' => array('メニュー', 24), 'pop' => array('POP', 24));
const KC_USES = array('' => '表示しない', 'in' => '店内', 'out' => '持ち帰り');
require __DIR__ . '/kchirashi_lib.php';
require __DIR__ . '/kchirashi_core.php';
require __DIR__ . '/kchirashi_user.php';
require __DIR__ . '/kchirashi_sheet.php';
require __DIR__ . '/kchirashi_pages.php';
if (KC_DEMO) require KC_HOME . '/demo_seed/seed.php';

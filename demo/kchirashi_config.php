<?php
/** デモ（https://proto.exbridge.jp/kchirashi/）の設定。架空の食堂。訪問者ごとに別の見本データを作り、2日で消す。
 *  AI は当社サーバーの gemma4。つなぎ先と合言葉は配置のときに入れる（リポジトリに置かない）。 */
define('KC_ORG_NAME', 'くらげ食堂（見本）');
define('KC_DEMO', true);
define('KC_API_BASE', '__KC_API_BASE__');
define('KC_API_KEY', '__KC_API_KEY__');
define('KC_MODEL', 'gemma4:12b-it-qat');
define('KC_JSON_MODE', 'schema');
define('KC_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
define('KC_AI_TIMEOUT', 100);
define('KC_DAY_MAX', 150);       // デモ全体の1日の回数（訪問者をまたいで数える）
define('KC_PERSON_HOUR', 12);

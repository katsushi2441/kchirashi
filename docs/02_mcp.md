# Claude Code などの AI から使う（MCP）

## つなぐ

1. 合言葉を作ります: `php -r "echo bin2hex(random_bytes(24));"`
2. `kchirashi_config.php` の `KC_MCP_TOKEN` に書きます（24字以上。短いと入口は閉じたままです）
3. つなぎます

```sh
claude mcp add --transport http kchirashi "https://www.example.co.jp/chirashi/kchirashi.php?p=mcp" --header "Authorization: Bearer 作った合言葉"
```

合言葉が間違いだと言われるときは、サーバーが Authorization を PHP に渡していないことがあります。付属の `.htaccess` に、渡すための行が入っています。

## 頼み方の例

- 「駅前で配るチラシを作りたい。だれに来てほしいかから、1つずつ質問して」
- 「この3つの商品を書き留めて、POPの言葉も考えて」
- 「いま刷り直さないといけない紙はどれ」

## AI ができること

- `shop_rules` お店のことと、書き方の決まり
- `goods_list` `goods_add` `goods_words` 商品を読む・新しく書き留める・まだ確かめていない商品の言葉を直す
- `paper_list` `paper_get` `paper_new` `paper_draft` 紙を読む・作る・下書きする
- `text_check` 言葉だけを点検する（保存しません）
- `stale_list` はがす紙・刷り直す紙を調べる

## AI ができないこと

確かめた商品の値段や言葉を変える、商品や紙を確かめる、刷った印やはがした印を付ける、消す、お店のことを変える。この命令は作っていません。書かない言葉の一覧は、AI に返しません。文字が紙に入りきるかは、画面で測ります。

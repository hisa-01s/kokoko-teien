<?php //子テーマ用関数
if ( !defined( 'ABSPATH' ) ) exit;

//子テーマ用のビジュアルエディタースタイルを適用
add_editor_style();

//以下に子テーマ用の関数を書く

//子テーマのstyle.cssを、ファイルの更新日時をバージョン（?ver=）にして読み込む
//（Cocoon本体の同名関数より先に定義して置き換える。style.cssを更新したとき、
//  ブラウザに残った古いCSSが使われてヘッダーなどの見た目が崩れないようにする）
function wp_enqueue_style_theme_child_style(){
  if (is_child_theme()) {
    $file = get_stylesheet_directory().'/style.css';
    wp_enqueue_style( THEME_NAME.'-child-style', CHILD_THEME_STYLE_CSS_URL, array(), file_exists($file) ? filemtime($file) : false );
  }
}

//商品ページ（WooCommerce）では関連記事を表示しない
add_filter('cocoon_part__tmp/related-entries', function($content){
  return is_singular('product') ? '' : $content;
});

//商品ページ（WooCommerce）ではコメント欄とモバイルのコメントボタンを表示しない
//（Cocoon本体の同名関数より先に定義して置き換える）
if ( !function_exists( 'is_single_comment_visible' ) ):
function is_single_comment_visible(){
  if (is_singular('product')) return false;
  return get_theme_option('single_comment_visible', 1);
}
endif;

//マイアカウントのメニュー「ダッシュボード」を「アカウント」、「ダウンロード」を「マイコンテンツ」に変更し、「アカウント」の右に「カート」を追加
add_filter('woocommerce_account_menu_items', function($items){
  if (isset($items['dashboard'])) $items['dashboard'] = 'アカウント';
  if (isset($items['downloads'])) $items['downloads'] = 'マイコンテンツ';
  return array_slice($items, 0, 1, true) + array('hp-cart' => 'カート') + array_slice($items, 1, null, true);
});
add_filter('woocommerce_get_endpoint_url', function($url, $endpoint){
  return 'hp-cart' === $endpoint ? wc_get_cart_url() : $url;
}, 10, 2);

//マイコンテンツ（/ec/my-account/downloads/）の表は「商品」「取得日」「ダウンロード」の3列にする
add_filter('woocommerce_account_downloads_columns', function($columns){
  if (!is_wc_endpoint_url('downloads')) return $columns;
  return array(
    'download-product' => '商品',
    'hp-download-date' => '取得日',
    'download-file'    => 'ダウンロード',
  );
});
//取得日には注文日を出す
add_action('woocommerce_account_downloads_column_hp-download-date', function($download){
  $order = wc_get_order($download['order_id']);
  $date  = $order ? $order->get_date_created() : null;
  if ($date) echo '<time datetime="'.esc_attr($date->date('c')).'">'.esc_html(wc_format_datetime($date)).'</time>';
});

//パンくずリストの「Home」をショップ（/ec/）ではなくサイトTOP（/）へリンクさせる
function hp_breadcrumbs_home_to_site_top($content){
  $shop_home = esc_url(get_home_url());
  $site_top  = preg_replace('#^(https?://[^/]+).*$#', '$1/', $shop_home);
  return preg_replace(
    '#(<div class="breadcrumb-home"[^>]*>.*?<a href=")'.preg_quote($shop_home, '#').'"#s',
    '${1}'.$site_top.'"',
    $content,
    1
  );
}
add_filter('cocoon_part__tmp/breadcrumbs', 'hp_breadcrumbs_home_to_site_top');
add_filter('cocoon_part__tmp/breadcrumbs-page', 'hp_breadcrumbs_home_to_site_top');

//商品ページのパンくずリストを「HOME > リラックスキット > 商品名」にする
add_filter('cocoon_part__tmp/breadcrumbs', function($content){
  if (!function_exists('is_product') || !is_product()) return $content;
  $site_top = preg_replace('#^(https?://[^/]+).*$#', '$1/', get_home_url());
  $sep = '<span class="sp"><span class="fa fa-angle-right" aria-hidden="true"></span></span>';
  return '<div id="breadcrumb" class="breadcrumb breadcrumb-category'.get_additional_single_breadcrumbs_classes().'" itemscope itemtype="https://schema.org/BreadcrumbList">'
    .'<div class="breadcrumb-home" itemscope itemtype="https://schema.org/ListItem" itemprop="itemListElement"><a href="'.esc_url($site_top).'" itemprop="item"><span itemprop="name" class="breadcrumb-caption">HOME</span></a><meta itemprop="position" content="1" /></div>'
    .'<div class="breadcrumb-item" itemscope itemtype="https://schema.org/ListItem" itemprop="itemListElement">'.$sep.'<span class="breadcrumb-caption" itemprop="name">リラックスキット</span><meta itemprop="position" content="2" /></div>'
    .'<div class="breadcrumb-item" itemscope itemtype="https://schema.org/ListItem" itemprop="itemListElement">'.$sep.'<span class="breadcrumb-caption" itemprop="name">'.esc_html(get_the_title()).'</span><meta itemprop="position" content="3" /></div>'
    .'</div>';
}, 20);

//マイアカウント（注文・ダウンロード・住所・アカウント詳細を含む）・お買い物カゴ・支払い（注文完了を含む）・商品ページでは投稿日・更新日を表示しない
add_filter('cocoon_part__tmp/date-tags', function($content){
  if (function_exists('is_account_page') && (is_account_page() || is_cart() || is_checkout() || is_product())) return '';
  return $content;
});

//お買い物カゴ・ショップ・商品カテゴリー・商品ページ・マイアカウント（住所など）・注文完了画面では目次を表示しない
add_filter('get_toc_tag', function($html){
  if (function_exists('is_cart') && (is_cart() || is_shop() || is_product_taxonomy() || is_product() || is_account_page() || is_order_received_page())) return '';
  return $html;
});

//お買い物カゴのページ名を「バッグの中身」、支払いのページ名を「レジ」と出す（見出し・パンくずリスト・ブラウザのタブ名）
//管理画面の固定ページ名は「お買い物カゴ」「支払い」のまま。URL（/ec/cart/・/ec/checkout/）も変わらない
add_filter('the_title', function($title, $id = 0){
  if (is_admin() || !function_exists('wc_get_page_id')) return $title;
  if ((int)$id === wc_get_page_id('cart')) return 'バッグの中身';
  //支払いページは、無料コンテンツだけの時は「受け取り」
  if ((int)$id === wc_get_page_id('checkout')) return hp_cart_is_free_only() ? '受け取り' : 'レジ';
  return $title;
}, 10, 2);
//お買い物カゴ右側の見出し「お買い物カゴの合計」を「バッグの合計」にする
//（ブロック版はHTMLのdata-属性を見出しの設定値として読むので、data-contentで文言を渡す）
add_filter('render_block_woocommerce/cart-order-summary-heading-block', function($html){
  return preg_replace('/^(\s*<div)\b/', '$1 data-content="バッグの合計"', $html, 1);
});
//お買い物カゴのボタン「購入手続きに進む」を「レジに進む」（無料コンテンツだけの時は「進む」）にする（同じくdata-属性で文言を渡す）
add_filter('render_block_woocommerce/proceed-to-checkout-block', function($html){
  $label = hp_cart_is_free_only() ? '進む' : 'レジに進む';
  return preg_replace('/^(\s*<div)\b/', '$1 data-button-label="'.esc_attr($label).'"', $html, 1);
});
//レジ画面のボタン「注文を確定」を、無料コンテンツだけの時は「確定する」にする（同じくdata-属性で文言を渡す）
add_filter('render_block_woocommerce/checkout-actions-block', function($html){
  if (!hp_cart_is_free_only()) return $html;
  return preg_replace('/^(\s*<div)\b/', '$1 data-place-order-button-label="確定する"', $html, 1);
});

//商品ページの説明タブ見出し「説明」（h2）を表示しない
add_filter('woocommerce_product_description_heading', '__return_empty_string');

//ヘッダーのカートマークに商品数バッジを表示
//ページキャッシュに他人の数が残らないよう、HTMLには空のバッジだけ出し、数はカートフラグメント（Ajax）で入れる
//TOP・コラムの静的ページも同じフラグメントを読んでいる
add_filter('woocommerce_add_to_cart_fragments', function($fragments){
  $count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
  $label = $count > 99 ? '99+' : $count;
  $fragments['b.hp-cart-count'] = '<b class="hp-cart-count"'.($count ? '' : ' hidden').'>'.$label.'</b>';
  return $fragments;
});
add_action('wp_enqueue_scripts', function(){
  if (function_exists('WC')) wp_enqueue_script('wc-cart-fragments');
});

//商品ページ：右カラムを「商品名→価格→数量→ボタン→商品説明」の順に並べる
add_action('wp', function(){
  if (!function_exists('is_product') || !is_product()) return;
  remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20);
  add_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 35);
  //説明タブも右カラムの中に入れる
  remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);
  add_action('woocommerce_single_product_summary', 'woocommerce_output_product_data_tabs', 60);
  //関連商品は商品ブロックの外（写真・商品情報の下）に出す。中にあると追従する右カラムと重なる
  remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
  add_action('woocommerce_after_single_product', 'woocommerce_output_related_products', 10);
});

//商品ページ：ギャラリーをスライドでなく一覧で出し、写真を左カラムに2列で並べる（列はstyle.css）
add_filter('woocommerce_single_product_flexslider_enabled', '__return_false');
add_filter('woocommerce_single_product_zoom_enabled', '__return_false');
add_filter('woocommerce_gallery_image_size', function(){
  return 'woocommerce_single';
});
add_action('woocommerce_single_product_summary', function(){
  echo '<h1 class="hp-product-title">'.esc_html(get_the_title()).'</h1>';
}, 5);

//価格が0円の商品は「¥0」でなく「無料コンテンツ」と出す（商品ページ・一覧・関連商品）。価格未入力の商品はそのまま
add_filter('woocommerce_get_price_html', function($price_html, $product){
  $max = $product->is_type('variable') ? $product->get_variation_price('max') : $product->get_price();
  if ($max === '' || $max === null || (float)$max > 0) return $price_html;
  return '<span class="woocommerce-Price-amount amount hp-price-free">無料コンテンツ</span>';
}, 10, 2);

//商品ページ：数量欄に見出しと－／＋ボタンを付ける（カートページの数量欄はそのまま）
function hp_show_quantity_stepper(){
  global $product;
  return is_product() && $product && !$product->is_sold_individually();
}
add_action('woocommerce_before_add_to_cart_quantity', function(){
  if (hp_show_quantity_stepper()) echo '<p class="hp-qty-label">数量</p>';
});
add_action('woocommerce_before_quantity_input_field', function(){
  if (hp_show_quantity_stepper()) echo '<button type="button" class="hp-qty-btn" data-step="-1" aria-label="数量を減らす">−</button>';
});
add_action('woocommerce_after_quantity_input_field', function(){
  if (hp_show_quantity_stepper()) echo '<button type="button" class="hp-qty-btn" data-step="1" aria-label="数量を増やす">＋</button>';
});
add_action('wp_footer', function(){
  if (!function_exists('is_product') || !is_product()) return;
  ?>
<script>
document.addEventListener('click',function(e){
  var btn=e.target.closest('.hp-qty-btn');
  if(!btn)return;
  var input=btn.parentNode.querySelector('input.qty');
  if(btn.dataset.step>0){input.stepUp()}else{input.stepDown()}
  input.dispatchEvent(new Event('change',{bubbles:true}));
});
</script>
  <?php
});

//商品ページ：「バッグにいれる」の下に「いますぐ購入」ボタンを置き、押すとカートに入れてご注文手続きへ進む
add_filter('woocommerce_product_single_add_to_cart_text', function(){
  return 'バッグにいれる';
});
//関連商品・一覧のボタン「お買い物カゴに追加」も「バッグにいれる」にする（「続きを読む」など別の文言のボタンはそのまま）
add_filter('woocommerce_product_add_to_cart_text', function($text){
  return str_replace('お買い物カゴに追加', 'バッグにいれる', $text);
});
add_action('woocommerce_after_add_to_cart_button', function(){
  global $product;
  if (!$product || !$product->is_type('simple')) return;
  //価格が0円の商品は「いますぐもらう」にする（価格未入力の商品は「いますぐ購入」のまま）
  $price = $product->get_price();
  $label = ($price !== '' && (float)$price <= 0) ? 'いますぐもらう' : 'いますぐ購入';
  printf(
    '<button type="submit" name="add-to-cart" value="%d" class="button hp-buy-now" formaction="%s">%s</button>',
    $product->get_id(),
    esc_url(add_query_arg('hp_buy_now', '1', get_permalink($product->get_id()))),
    esc_html($label)
  );
});
add_filter('woocommerce_add_to_cart_redirect', function($url){
  return empty($_GET['hp_buy_now']) ? $url : wc_get_checkout_url(); // phpcs:ignore WordPress.Security.NonceVerification
});

//カートに入れた時のお知らせ：「お買い物カゴに追加しました」→「バッグに追加しました」、「お買い物カゴを表示」→「バッグの中身を表示」
add_filter('wc_add_to_cart_message_html', function($message){
  return str_replace(
    array('お買い物カゴに追加しました', 'お買い物カゴを表示'),
    array('バッグに追加しました', 'バッグの中身を表示'),
    $message
  );
});
//一覧・関連商品のボタンで追加した後に出るリンク「お買い物カゴを表示」も同じ文言にする
add_filter('woocommerce_get_script_data', function($params, $handle){
  if ('wc-add-to-cart' === $handle && is_array($params)) $params['i18n_view_cart'] = 'バッグの中身を表示';
  return $params;
}, 10, 2);

//お買い物カゴ・支払い画面の注文概要：0円の商品の金額（単価・小計）を「¥0」でなく「無料」（カゴの商品名の下は「無料コンテンツ」）と出す
//（小計・合計など商品以外の金額は「¥0」のまま。
//  ブロック版のカート・支払い画面はPHPの価格フィルターが効かないので、表示された金額を書き換える。
//  文字はReactが管理しているので、要素は差し替えず「0」の文字だけ書き換え、「¥」は隠す。描き直されたら書き換え直す）
add_action('wp_footer', function(){
  if (!function_exists('is_cart') || !(is_cart() || is_checkout())) return;
  ?>
<script>
(function(){
  function apply(){
    document.querySelectorAll('.wc-block-cart-items__row .wc-block-components-formatted-money-amount bdi, .wc-block-components-order-summary-item .wc-block-components-formatted-money-amount bdi').forEach(function(bdi){
      var symbol=bdi.querySelector('.wc-block-components-formatted-money-amount__currency-symbol');
      var text=bdi.lastChild;
      if(!symbol||!text||text.nodeType!==3)return;
      //商品名の下（単価）は「無料コンテンツ」、右側の金額は「無料」（お買い物カゴ・レジの概要とも）
      var label=bdi.closest('.wc-block-cart-items__row .wc-block-cart-item__prices, .wc-block-components-order-summary-item__individual-prices')?'無料コンテンツ':'無料';
      if(text.nodeValue.trim()==='0'){
        text.nodeValue=label;
        symbol.hidden=true;
      }else if(text.nodeValue!==label&&symbol.hidden){
        symbol.hidden=false;
      }
    });
  }
  new MutationObserver(apply).observe(document.body,{childList:true,subtree:true,characterData:true});
  apply();
})();
</script>
  <?php
});

//マイアカウントからの新規登録を常に受け付ける（WooCommerceの設定がOFFでも登録フォームを使えるようにする）
add_filter('pre_option_woocommerce_enable_myaccount_registration', function(){
  return 'yes';
});

//販売先・配送先の国を日本だけにする（支払い画面の国欄を日本で固定。見た目はstyle.css）
function hp_only_japan($countries){
  return array_intersect_key($countries, array('JP' => true));
}
add_filter('woocommerce_countries_allowed_countries', 'hp_only_japan');
add_filter('woocommerce_countries_shipping_countries', 'hp_only_japan');

//カートの中身が無料（価格0円）の商品だけかどうか
function hp_cart_is_free_only(){
  if (!function_exists('WC') || !WC()->cart || WC()->cart->is_empty()) return false;
  foreach (WC()->cart->get_cart() as $item) {
    $price = $item['data']->get_price();
    if ($price === '' || (float)$price > 0) return false;
  }
  return true;
}

//無料コンテンツだけの注文では、お届け先住所・配送オプション・請求先住所・注文メモを出さない
//1. 配送不要にする（ブロック版はこれでお届け先住所と配送オプションを出さなくなる）
add_filter('woocommerce_cart_needs_shipping', function($needs){
  return hp_cart_is_free_only() ? false : $needs;
});
//2. 住所の入力欄を必須から外して隠す（配送不要だとブロック版は請求先住所を必ず出し、必須欄が空だと注文できないため）
add_filter('woocommerce_get_country_locale', function($locale){
  if (!(is_checkout() || (defined('REST_REQUEST') && REST_REQUEST)) || !hp_cart_is_free_only()) return $locale;
  foreach (array('first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'phone') as $key) {
    $locale['JP'][$key]['required'] = false;
    $locale['JP'][$key]['hidden'] = true;
  }
  return $locale;
});
//3. 残った請求先住所の欄（見出し・国）・注文メモ・右側の「クーポンを追加」を画面に出さない
add_action('wp_head', function(){
  if (!function_exists('is_checkout') || !is_checkout() || is_order_received_page() || !hp_cart_is_free_only()) return;
  echo '<style>.wc-block-checkout__billing-fields,.wc-block-checkout__order-notes,.wp-block-woocommerce-checkout-order-summary-coupon-form-block{display:none!important}</style>';
});
//お買い物カゴも、無料コンテンツだけの時は右側の「クーポンを追加」を出さない
add_action('wp_head', function(){
  if (!function_exists('is_cart') || !is_cart() || !hp_cart_is_free_only()) return;
  echo '<style>.wp-block-woocommerce-cart-order-summary-coupon-form-block{display:none!important}</style>';
});

//レジ画面の文言：「注文概要」→「概要」、同意文の「購入を続行すると」→「注文を確定すると」
//（ブロック版の文字はJavaScript側の翻訳から出るので、翻訳のフィルターで差し替える）
add_action('wp_enqueue_scripts', function(){
  if (!function_exists('is_checkout') || !is_checkout() || is_order_received_page()) return;
  wp_add_inline_script('wp-i18n', <<<'JS'
wp.hooks.addFilter('i18n.gettext_woocommerce', 'hp/checkout-wording', function(translation, text){
  if (text === 'Order summary') return '概要';
  if (text === 'By proceeding with your purchase you agree to our %1$s and %2$s') return translation.replace('購入を続行すると', '注文を確定すると');
  return translation;
});
JS
  );
}, 20);

//無料の商品だけの注文は、注文を受け付ける時（Store API）にアカウント作成を必須にする
//（画面を描く時には効かせない。効かせるとブロック版がチェック欄ごと消してしまうため。画面側は下のスクリプトで固定する）
add_filter('woocommerce_checkout_registration_required', function($required){
  if (defined('REST_REQUEST') && REST_REQUEST && hp_cart_is_free_only()) return true;
  return $required;
});

//支払い画面：「アカウントを作成する」のチェックを最初から入れておく
//（ブロック版の支払い画面はPHPのフィルターが効かないので、表示された時に一度だけクリックする。その後はお客様が外せる）
//無料の商品だけの時は、チェックを外せないようにして「（作成必須）」と付ける
add_action('wp_footer', function(){
  if (!function_exists('is_checkout') || !is_checkout() || is_user_logged_in()) return;
  ?>
<script>
(function(){
  var freeOnly=<?php echo hp_cart_is_free_only() ? 'true' : 'false'; ?>;
  var clicked=false;
  var observer=new MutationObserver(check);
  function check(){
    var box=document.querySelector('.wc-block-checkout__create-account input[type="checkbox"]');
    if(!box)return;
    if(!clicked){
      clicked=true;
      if(!box.checked)box.click();
    }
    if(!freeOnly){observer.disconnect();return;}
    //画面が描き直されても固定が外れないよう、監視は続ける
    if(!box.checked){box.disabled=false;box.click();}
    if(!box.disabled)box.disabled=true;
    //文字はReactが管理しているので、要素を差し替えずに中の文字だけ書き足す
    var label=box.closest('.wc-block-checkout__create-account').querySelector('.wc-block-components-checkbox__label');
    var text=label&&label.firstChild;
    if(text&&text.nodeType===3&&text.nodeValue.indexOf('(作成必須)')<0)text.nodeValue+='(作成必須)';
  }
  observer.observe(document.body,{childList:true,subtree:true});
  check();
})();
</script>
  <?php
});

//マイアカウント：挨拶文「〇〇さん、こんにちは」をメニューカードの上に中央寄せで表示
//（「（〇〇さんでない場合はログアウトしてください）」の部分と、ダッシュボードの説明文は出さない）
add_action('woocommerce_before_account_navigation', 'hp_account_greeting');
function hp_account_greeting() {
  $user = wp_get_current_user();
  if (!$user->exists()) return;
  printf('<p class="hp-account-greeting"><strong>%s</strong>さん、こんにちは</p>', esc_html($user->display_name));
}

//WordPressのログイン画面のロゴをサイトロゴ（マーク＋ココロノ庭園）にし、リンク先をサイトTOPにする
add_filter('login_headerurl', function(){
  return preg_replace('#^(https?://[^/]+).*$#', '$1/', get_home_url());
});
add_filter('login_headertext', function(){
  return 'ココロノ庭園';
});
add_action('login_enqueue_scripts', function(){
  wp_enqueue_style('hp-login-font', 'https://fonts.googleapis.com/css2?family=Zen+Kaku+Gothic+New:wght@700&display=swap', array(), null);
  wp_add_inline_style('hp-login-font', '
    .login h1.wp-login-logo a{display:inline-flex;align-items:center;gap:10px;width:auto;height:auto;margin:0 auto 24px;background:none;color:#033521;font-family:"Zen Kaku Gothic New",sans-serif;font-size:30px;font-weight:700;font-feature-settings:"palt";letter-spacing:.06em;line-height:1;text-indent:0;overflow:visible}
    .login h1.wp-login-logo a::before{content:"";width:46px;height:46px;background:url(/asset/image/logo-mark.webp) center/contain no-repeat}
    .login h1.wp-login-logo{text-align:center}
    body.login{background:#fff}
    .login form{border:none;box-shadow:none}
    #backtoblog{display:none}
  ');
});

//管理画面の左メニュー（黒いバー）をサイトの濃い緑にする
add_action('admin_head', function(){
  echo '<style>
    #adminmenuback,#adminmenuwrap,#adminmenu{background:#033521}
    #adminmenu .wp-submenu,
    #adminmenu .wp-has-current-submenu .wp-submenu,
    #adminmenu .wp-has-current-submenu.opensub .wp-submenu,
    #adminmenu a.wp-has-current-submenu:focus+.wp-submenu,
    .folded #adminmenu .wp-has-current-submenu .wp-submenu{background:#022616}
    #adminmenu .wp-submenu:after,#adminmenu .wp-has-current-submenu .wp-submenu:after{border-right-color:#022616}
    #adminmenu li.menu-top:hover,#adminmenu li.opensub>a.menu-top,#adminmenu li>a.menu-top:focus{background:#0b5236;color:#fff}
    #adminmenu li.current a.menu-top,
    #adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,
    #adminmenu .wp-menu-arrow,#adminmenu .wp-menu-arrow div{background:#1c7a52}
    #adminmenu .awaiting-mod,#adminmenu .update-plugins{background:#d63638}
    #collapse-button:hover{color:#fff}
  </style>';
});

//上部の管理バー（黒いバー）も同じ濃い緑にする（管理画面と、ログイン中のサイト表示の両方）
function hp_admin_bar_green(){
  if (!is_admin_bar_showing()) return;
  echo '<style>
    #wpadminbar{background:#033521}
    #wpadminbar .ab-sub-wrapper,#wpadminbar .quicklinks .menupop ul.ab-sub-secondary,#wpadminbar .quicklinks .menupop ul.ab-sub-secondary .ab-submenu{background:#022616}
    #wpadminbar:not(.mobile) .ab-top-menu>li:hover>.ab-item,
    #wpadminbar:not(.mobile) .ab-top-menu>li>.ab-item:focus,
    #wpadminbar .ab-top-menu>li.hover>.ab-item,
    #wpadminbar.nojq .quicklinks .ab-top-menu>li>.ab-item:focus{background:#0b5236;color:#fff}
  </style>';
}
add_action('admin_head', 'hp_admin_bar_green');
add_action('wp_head', 'hp_admin_bar_green');

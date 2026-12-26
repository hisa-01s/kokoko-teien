<?php //ヘッダーエリア（TOPページ /index.html と共通のヘッダーに差し替え）
if ( !defined( 'ABSPATH' ) ) exit; ?>

<div id="header-container" class="header-container hp-header-container">
  <header class="hp-header">
    <div class="hp-header-in">
      <input type="checkbox" id="hp-gnav-toggle" class="hp-gnav-toggle" aria-label="メニューを開く" aria-controls="hp-gnav">
      <label for="hp-gnav-toggle" class="hp-gnav-btn" aria-hidden="true"><span></span></label>
      <a href="/" class="hp-logo"><img src="/asset/image/logo-mark.webp" alt="" width="46" height="46"><b>ココロノ庭園</b></a>
      <nav class="hp-gnav" id="hp-gnav" aria-label="グローバルメニュー">
        <ul>
          <li><a href="/">TOP</a></li>
          <li>
            <details>
              <summary>コンテンツ</summary>
              <ul class="hp-sub">
                <li><a href="/contents/free/">フリーコンテンツ</a></li>
                <li><a href="/column/">コラム</a></li>
              </ul>
            </details>
          </li>
          <li><a href="/contact/">問い合わせ</a></li>
        </ul>
      </nav>
      <div class="hp-icons">
        <a href="/contents/free/"><img src="/asset/image/book.svg" alt="" width="22" height="22"><span>フリーコンテンツ</span></a>
        <a href="https://heal-place.com/ec/my-account/"><img src="/asset/image/account.svg" alt="" width="22" height="22"><span>アカウント</span></a>
        <a href="https://heal-place.com/ec/cart/"><img src="/asset/image/cart.svg" alt="" width="22" height="22"><b class="hp-cart-count" hidden></b><span>バッグ</span></a>
      </div>
    </div>
  </header>
</div><!-- /.header-container -->

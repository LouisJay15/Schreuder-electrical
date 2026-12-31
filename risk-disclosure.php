<?php
require __DIR__ . '/backend/bootstrap.php';
page_start(['title' => 'Risk disclosure', 'path' => '/risk-disclosure', 'crumbs' => ['Risk disclosure' => '/risk-disclosure'],
    'description' => 'The risks of borrowing rand against crypto, in plain words: price falls, margin calls, forced sales, custody, cost, tax and changes in the law.']);
?>
<div class="intro"><h1>Risk disclosure</h1><p>Read this before you borrow against crypto. It is general information, not advice.</p></div>
<div class="prose">
<h2>The price can fall quickly</h2><p>Crypto assets have lost more than half of their value within months, and more than a tenth within a day. A fall raises your loan-to-value even though your loan has not changed.</p>
<h2>You may have to act at short notice</h2><p>If loan-to-value passes the margin call level, you must add security, repay part of the loan, or both, within the time set in your agreement. This can happen at night, over a weekend or while you are travelling.</p>
<h2>Your asset can be sold</h2><p>If a margin call is not met, or prices fall too fast for one, some or all of the pledged asset can be sold without asking you again. It may be sold at a low price. You will not share in any later recovery of what was sold.</p>
<h2>You could still owe money</h2><p>In an extreme fall the sale may not cover the loan, interest and costs. Check your agreement for who carries any shortfall.</p>
<h2>Borrowing costs money whatever the price does</h2><p>Interest and fees are payable even if the asset loses value.</p>
<h2>Whoever holds the asset could fail</h2><p>Custodians and platforms can be hacked, make mistakes or become insolvent. Know who holds your asset, and whether it is kept separate.</p>
<h2>Technology can fail</h2><p>Networks become congested, price feeds go down and messages arrive late. Any of these can delay a top-up, a repayment or a release.</p>
<h2>Tax and the law can change</h2><p>A pledge, a forced sale or a repayment can have tax results. Rules for crypto and credit in South Africa are still developing.</p>
<h2>Worked examples are not promises</h2><p>The figures on this site, including the 60%, 70% and 80% levels, show how the arithmetic works. The levels, costs and terms that apply to you are only those in your signed agreement.</p>
</div>
<?php page_end();

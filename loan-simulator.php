<?php
require __DIR__ . '/backend/bootstrap.php';
page_start([
    'title' => 'Crypto loan simulator: LTV and margin call price',
    'path' => '/loan-simulator',
    'description' => 'Enter an asset value and a loan-to-value to see the rand loan, and the exact price at which a margin call or a forced sale would come. Free, no sign-up.',
    'scripts' => ['simulator.js'],
    'crumbs' => ['Loan simulator' => '/loan-simulator'],
    'schema' => [['@type' => 'WebApplication', 'name' => 'Crypto loan simulator', 'url' => site_url('/loan-simulator'), 'applicationCategory' => 'FinanceApplication', 'operatingSystem' => 'Any', 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'ZAR']]],
]);
?>
<div class="intro"><h1>How far can the price fall?</h1><p>Set up a loan and drag the price down to find out.</p></div>
<div class="sim">
  <form id="sim">
    <div class="field"><label for="value">Value of the pledged asset, in rand</label><input class="money" id="value" type="text" inputmode="numeric" autocomplete="off" value="1 000 000"></div>
    <div class="field"><label for="ltv">Loan-to-value <output id="ltv-out" for="ltv">60%</output></label><input id="ltv" type="range" min="10" max="60" step="1" value="60"></div>
    <div class="field"><label for="fall">Price falls by <output id="fall-out" for="fall">10%</output></label><input id="fall" type="range" min="0" max="80" step="1" value="10"></div>
    <button class="button plain" type="reset">Start again</button>
    <p class="hint">The example uses a margin call at 70% and a final limit at 80%. Interest and fees are left out, and they make the real ratio higher. This is not an offer or advice.</p>
  </form>
  <div class="sim-main">
    <div class="sim-top"><p>Loan <b id="loan">R600 000</b></p><p>Margin call at <b id="call">R857 143</b></p><p>Can be sold at <b id="final">R750 000</b></p></div>
    <svg id="chart" role="img" aria-label="Loan-to-value as the price falls"></svg>
    <p id="verdict" aria-live="polite"></p>
  </div>
</div>
<section class="block two"><h2>The formula</h2><div><p>Loan-to-value is the loan divided by the current value of the asset. To find the margin call value, divide the loan by 0.7. For the final limit, divide it by 0.8.</p><p>A smaller loan buys more room: at 40% loan-to-value the price can fall 43% before a margin call, against 14% at 60%.</p><p><a href="/insights/ltv-margin-calls-liquidation-explained">Read the full explanation</a></p></div></section>
<?php page_end();

<?php
require __DIR__ . '/backend/bootstrap.php';
page_start([
    'title' => 'Borrow rand against bitcoin and ether',
    'path' => '/borrowers',
    'description' => 'For institutions and private holders in South Africa: how to raise rand against bitcoin or ether without selling, what it involves, and when it is a bad idea.',
    'crumbs' => ['Borrowers' => '/borrowers'],
]);
?>
<div class="intro">
  <h1>Raise rand without selling your bitcoin</h1>
  <p>For institutions and private holders with substantial digital assets. If you use a South African exchange, we may be able to help you through it.</p>
  <p class="acts"><a class="button" href="/contact?segment=private">Send an enquiry</a> <a href="/loan-simulator">Try the simulator</a></p>
</div>
<section class="two">
  <div class="panel"><h2>It may suit you if</h2><ul><li>You need cash for a known purpose and a known time</li><li>You can add security or repay early if the price drops</li><li>You have a clear way to repay that does not depend on the price rising</li></ul></div>
  <div class="panel quiet"><h2>Look elsewhere if</h2><ul><li>The crypto is your only savings</li><li>You plan to buy more crypto with the loan</li><li>You are under debt review, or behind on other debt</li></ul></div>
</section>
<section class="block"><h2>The main terms</h2>
  <dl class="facts">
    <dt>Security</dt><dd>Bitcoin and ether. Other liquid assets case by case.</dd>
    <dt>Loan size</dt><dd>A percentage of what the asset is worth. Our worked example uses 60%.</dd>
    <dt>Term</dt><dd>3, 6 or 12 months.</dd>
    <dt>Cost</dt><dd>Interest and fees are quoted in writing for each facility, with the total cost, before you sign.</dd>
    <dt>If the price falls</dt><dd>A margin call, then a sale of part of the asset if the call is not met.</dd>
    <dt>What we do not offer</dt><dd>Unsecured, payday or salary loans.</dd>
  </dl>
</section>
<section class="block two">
  <h2>What you will need</h2>
  <div><p>Proof of identity and address, and evidence of where the assets came from. Companies and trusts also show who owns and controls them.</p><p>We will never ask for a seed phrase, a private key or your exchange password. If someone claiming to be from Aloe Credit does, it is fraud.</p></div>
</section>
<?php page_end();

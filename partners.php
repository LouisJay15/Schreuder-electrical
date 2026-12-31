<?php
require __DIR__ . '/backend/bootstrap.php';
page_start([
    'title' => 'White-label crypto lending for exchanges and fintechs',
    'path' => '/partners',
    'description' => 'Add rand loans against crypto to your South African exchange or fintech, under your own brand. See what you run, what we run, and the steps from first call to launch.',
    'crumbs' => ['Partners' => '/partners'],
    'schema' => [['@type' => 'Service', 'name' => 'White-label crypto-backed lending', 'serviceType' => 'White-label secured lending', 'provider' => ['@id' => site_url('/#organization')], 'areaServed' => 'ZA', 'audience' => ['@type' => 'BusinessAudience', 'name' => 'Crypto exchanges, digital-asset platforms and fintechs']]],
]);
?>
<div class="intro">
  <h1>Add lending without building a lender</h1>
  <p>Clients who need cash usually sell and withdraw. A loan lets them get rand while the asset stays on your platform.</p>
  <p class="acts"><a class="button" href="/contact?segment=exchange">Start a partner enquiry</a> <a href="/#ask">Ask the guide first</a></p>
</div>
<section class="two">
  <div class="panel quiet"><h2>You run</h2><ul><li>The app, the brand and the client relationship</li><li>Custody of the pledged asset, under agreed terms</li><li>Locking and releasing the asset on instruction</li><li>First-line client support</li></ul></div>
  <div class="panel"><h2>We run</h2><ul><li>Identity checks and the credit decision</li><li>Funding, in rand</li><li>Loan-to-value monitoring and margin calls</li><li>Repayment, settlement and release instructions</li></ul></div>
</section>
<section class="block"><h2>What the two systems exchange</h2>
  <dl class="facts">
    <dt>Loan request</dt><dd>Who is asking, for how much, against which asset, for how long.</dd>
    <dt>State of the security</dt><dd>Whether the asset is locked, how much is held, and when that changes.</dd>
    <dt>Terms and consent</dt><dd>The offer the client saw, and proof that they accepted it.</dd>
    <dt>Loan status</dt><dd>Balance, loan-to-value, notices, repayment and release.</dd>
  </dl>
  <p class="hint">Technical documents are shared under a confidentiality agreement.</p>
</section>
<section class="block"><h2>Other ways to work with us</h2>
  <dl class="facts">
    <dt>Referral</dt><dd>Brokers, accountants and community leaders introduce clients, share facts only and disclose that they may be paid.</dd>
    <dt>Technology</dt><dd>Identity, data and infrastructure providers connect to the platform.</dd>
    <dt>Custody and liquidity</dt><dd>Licensed custodians, exchanges and trading desks hold or price the security.</dd>
    <dt>Distribution</dt><dd>Businesses offer Aloe Credit to their own client base with approved material.</dd>
  </dl>
</section>
<section class="block two">
  <h2>What we will ask you for</h2>
  <div><p>Company registration and ownership documents, any licence you hold, how you hold client assets, and the name of the person responsible for compliance.</p><p>Expect to ask us for the same. Request our current licence and registration status in writing before you sign.</p><p><a href="/insights/white-label-crypto-lending-for-exchanges">Use our due diligence checklist</a></p></div>
</section>
<?php page_end();

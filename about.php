<?php
require __DIR__ . '/backend/bootstrap.php';
page_start([
    'title' => 'About Aloe Credit',
    'path' => '/about',
    'description' => 'Aloe Credit is a Cape Town company building the lending engine that lets South African crypto platforms offer secured rand loans under their own brand.',
    'crumbs' => ['About' => '/about'],
]);
?>
<div class="intro"><h1>We build the part of lending your client never sees</h1><p>Aloe Credit is based in Cape Town. We make secured rand loans against digital assets, mostly through the platforms people already use.</p></div>
<section class="two">
  <h2>Why the aloe</h2>
  <div><p>Aloe ferox grows on dry Cape hillsides where little else does. It stores what it needs and gets through the bad season without giving up its leaves.</p><p>That is the idea behind a secured loan done properly: get through a tight patch without parting with what you have built up.</p></div>
</section>
<section class="block"><h2>How we work</h2>
  <dl class="facts">
    <dt>Secured only</dt><dd>Every loan is backed by an asset. We do not make unsecured, payday or salary loans.</dd>
    <dt>Risk before reward</dt><dd>We explain what happens when the price falls before we talk about what you can borrow.</dd>
    <dt>In writing</dt><dd>Terms, fees and custody are in the agreement. If a promise is not there, do not rely on it.</dd>
    <dt>No unproven claims</dt><dd>We only publish a licence, registration or partner name once it is formally confirmed.</dd>
  </dl>
</section>
<section class="panel quiet"><h2>Speak to the team</h2><p>Platforms, institutions and private holders all start with the same short form.</p><p class="acts"><a class="button" href="/contact">Talk to us</a></p></section>
<?php page_end();

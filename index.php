<?php
require __DIR__ . '/backend/bootstrap.php';
require __DIR__ . '/insights/articles.php';
page_start([
    'title' => 'Aloe Credit | White-label rand loans against crypto in South Africa',
    'description' => 'Aloe Credit lets South African exchanges and fintechs offer rand loans secured by crypto under their own brand. Clients borrow without selling. Ask the guide how it works.',
    'class' => 'home',
    'scripts' => ['guide.js', 'home.js'],
]);
$g = guide_data();
?>
<div class="flow">
  <section class="ask" id="ask" aria-labelledby="h1">
    <div class="ask-head">
      <h1 id="h1">Rand loans against crypto, under your brand.</h1>
      <p class="lead">Your clients borrow without selling. We do the credit work and the funding. Ask how it works and watch this loan respond.</p>
    </div>
    <div class="log" id="log" role="log" aria-label="Conversation" tabindex="0" hidden></div>
    <form class="composer" id="composer" action="/questions" method="get">
      <label class="sr" for="question">Ask about Aloe Credit</label>
      <input id="question" name="q" type="text" maxlength="300" autocomplete="off" enterkeyhint="send" placeholder="Ask about loans, risk or partnering">
      <button type="submit" aria-label="Ask"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19V5M5.5 11.5 12 5l6.5 6.5"/></svg></button>
    </form>
    <ul class="starters" id="starters">
      <?php foreach (['how' => 'How does a loan work?', 'margin-call' => 'What if the price falls?', 'white-label' => 'Can we offer this to our clients?', 'risks' => 'What are the risks?'] as $id => $label): ?>
      <li><a href="/questions#<?= $id ?>" data-ask="<?= $id ?>"><?= e($label) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <p class="ask-note">Fixed, approved answers about Aloe Credit only. Nothing you type leaves this page.</p>
  </section>

  <div class="stage-wrap">
    <figure class="stage" id="stage" aria-label="A loan of R600 000 secured by R1 000 000 of bitcoin">
      <div class="vault" aria-hidden="true">
        <div class="was"></div>
        <div class="asset"><span class="t-asset">Bitcoin<b id="v-asset">R1 000 000</b></span></div>
        <div class="debt"><span class="t-debt">Rand loan<b id="v-debt">R600 000</b></span></div>
        <div class="call"><span>Margin call<b>R857 143</b></span></div>
      </div>
      <figcaption>
        <p class="ratio"><b id="v-ltv">60%</b> <span id="v-say">loan-to-value. There is room for the price to move.</span></p>
        <div class="drop"><label for="drop">Bitcoin price falls by <output id="v-drop" for="drop">0%</output></label>
        <input id="drop" type="range" min="0" max="30" step="1" value="0"></div>
        <p class="sample">Worked example, not an offer</p>
      </figcaption>
    </figure>
  </div>

  <ol class="steps" id="steps" aria-label="One loan, from start to finish">
    <li data-step="0"><h2>It starts with an asset your client already owns</h2><p>R1 000 000 of bitcoin, held on your platform. They want rand, and they do not want to sell.</p></li>
    <li data-step="1"><h2>The bitcoin is set apart as security</h2><p>It cannot be traded or withdrawn while the loan is open. It is still theirs.</p></li>
    <li data-step="2"><h2>Rand is paid out</h2><p>R600 000 goes to the client. That is 60% of what the bitcoin is worth, so there is a safety gap from day one.</p></li>
    <li data-step="3"><h2>The price moves. The loan does not.</h2><p>Bitcoin drops 10%. The debt is the same size, so it now fills 67% of the security.</p></li>
    <li data-step="4"><h2>At 70%, we ask for more security</h2><p>This is the margin call. The client adds bitcoin, repays part of the loan, or both. If they do neither in time, some of the bitcoin can be sold.</p></li>
    <li data-step="5"><h2>The gap is restored</h2><p>The client adds about R143 000 of bitcoin and the loan is back at 60%.</p></li>
    <li data-step="6"><h2>Repaid and released</h2><p>The rand is settled with interest and fees. All of the bitcoin goes back to the client, along with any gain in its price.</p></li>
  </ol>
</div>

<section class="brandable" aria-labelledby="wl">
  <div class="brandable-in">
    <div class="wl-text">
      <h2 id="wl">Your name on the loan. Our work behind it.</h2>
      <p>Your client never leaves your app. Pick a brand to see the same loan wearing it.</p>
      <div class="swatches" role="group" aria-label="Preview a brand">
        <button type="button" data-brand="a" aria-pressed="true"><i></i>Harbour</button>
        <button type="button" data-brand="b" aria-pressed="false"><i></i>Ridgeline</button>
        <button type="button" data-brand="c" aria-pressed="false"><i></i>Kopje</button>
      </div>
      <p class="sample">Invented brands, for illustration</p>
      <a class="button dark" href="/partners">See how partnering works</a>
    </div>
    <div class="app" id="app" data-brand="a" aria-label="Sample loan screen inside a partner app" role="img">
      <div class="app-bar"><b id="app-name">Harbour</b><span>Loans</span></div>
      <div class="app-body">
        <p>You can borrow up to</p><strong>R600 000</strong>
        <div class="app-row"><span>Security</span><b>R1 000 000 in BTC</b></div>
        <div class="app-row"><span>Loan-to-value</span><b>60%</b></div>
        <div class="app-row"><span>Term</span><b>6 months</b></div>
        <div class="app-cta">Review the terms</div>
        <p class="app-foot">You still own your bitcoin</p>
      </div>
    </div>
  </div>
</section>

<section class="duties" aria-labelledby="who">
  <h2 id="who">Who does what</h2>
  <table>
    <thead><tr><th scope="col">Stage</th><th scope="col">Your platform</th><th scope="col">Aloe Credit</th></tr></thead>
    <tbody>
      <tr><th scope="row">Request</th><td>Shows the loan in your app</td><td>Returns indicative terms</td></tr>
      <tr><th scope="row">Checks</th><td>Shares what the client agrees to share</td><td>Completes identity checks and the credit decision</td></tr>
      <tr><th scope="row">Security</th><td>Sets the asset apart so it cannot move</td><td>Confirms it before any rand is paid</td></tr>
      <tr><th scope="row">Payout</th><td>Shows the client the rand has arrived</td><td>Funds the loan</td></tr>
      <tr><th scope="row">Life of the loan</th><td>Shows the balance and passes on notices</td><td>Watches the ratio and makes any margin call</td></tr>
      <tr><th scope="row">Release</th><td>Returns full use of the asset</td><td>Confirms the loan is settled</td></tr>
    </tbody>
  </table>
</section>

<section class="plain-risk" aria-labelledby="risk">
  <h2 id="risk">Borrowing against crypto can go wrong. Here is how.</h2>
  <div>
    <p>A fall of about 14% is enough for a margin call in our example. At 25% the bitcoin can be sold to protect the loan, often when the price is at its worst.</p>
    <p>Interest and fees are owed whether the price rises or falls. We would rather lose an application than have someone find this out later.</p>
    <a href="/risk-disclosure">Read the full risk disclosure</a>
  </div>
</section>

<section class="path" aria-labelledby="go">
  <h2 id="go">From first call to live loans</h2>
  <ol>
    <li><b>First call</b><span>Your clients, your assets under custody, and what you want to offer.</span></li>
    <li><b>Due diligence</b><span>In both directions. You check us, we check you.</span></li>
    <li><b>Agreement</b><span>Roles, custody, data protection and revenue share, in one contract.</span></li>
    <li><b>Build and test</b><span>Your engineers and ours connect the two systems, with no real money moving.</span></li>
    <li><b>Controlled launch</b><span>A small group of clients first. Then everyone.</span></li>
  </ol>
</section>

<section class="reading" aria-labelledby="read">
  <h2 id="read">Worth reading before you decide</h2>
  <ul>
    <?php foreach (ARTICLES as $slug => $a): ?>
    <li><a href="/insights/<?= $slug ?>"><b><?= e($a['title']) ?></b><span><?= e($a['summary']) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</section>

<section class="closing" aria-labelledby="end">
  <div class="grow"><?= logo_mark(true, 'mark big') ?></div>
  <div>
    <h2 id="end">Give your clients a reason not to sell.</h2>
    <p>Tell us about your platform. If you are a private holder or an institution, start here too.</p>
    <p class="acts"><a class="button" href="/contact">Talk to us</a> <a class="on-dark" href="#ask" data-focus-ask>Ask the guide something else</a></p>
  </div>
</section>
<?php page_end();

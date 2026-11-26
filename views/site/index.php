<?php
/**
 * Home page of the customer website.
 *
 * @var yii\web\View $this
 * @var app\models\ServiceCategory[] $categories
 */

use app\helpers\H;
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = '';
$phone = Yii::$app->params['shopPhone'];
$book = Url::to(['/site/enquiry']);

// Icon and colour for each service card.
$looks = [
    'Laptop' => ['💻', 'blue'],
    'Desktop / Computer' => ['🖥️', 'violet'],
    'CCTV Camera' => ['📹', 'teal'],
    'Printer' => ['🖨️', 'orange'],
];
$steps = [
    ['📝', 'Tell us the problem', 'Fill a short form. It takes about one minute.'],
    ['📞', 'We call you', 'The shop calls you to confirm the details and the time.'],
    ['🔧', 'Engineer does the work', 'At your home or office, or at our shop.'],
    ['✅', 'Device is ready', 'We tell you when the work is completed.'],
];
$problems = [
    'Laptop not starting', 'Slow computer', 'Broken screen', 'Keyboard not working', 'Battery problem',
    'Windows / software install', 'Virus removal', 'CCTV no display', 'New CCTV installation', 'DVR setup',
    'Printer paper jam', 'Poor print quality', 'Printer setup', 'Wi-Fi / network problem', 'Data backup',
];
?>
<section class="lp-hero">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="lp-pill">🏠 Home visit &nbsp;•&nbsp; 🛠️ Shop repair</span>
            <h1>Laptop, Computer, CCTV &amp; Printer repair, <span>without the tension</span></h1>
            <p class="lead">Tell us the problem in one minute. We call you, send an engineer or repair it at our shop.</p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a class="btn btn-light btn-lg fw-bold px-4" href="<?= $book ?>">Book a Service &rarr;</a>
                <?php if ($phone): ?>
                    <a class="btn btn-outline-light btn-lg px-4" href="tel:<?= Html::encode($phone) ?>">📞 Call Us</a>
                    <a class="btn btn-outline-light btn-lg px-4" target="_blank" rel="noopener" href="<?= Html::encode(H::waUrl($phone, 'Hello, I need a repair service.')) ?>">💬 WhatsApp</a>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-lg px-4" href="#how">How it works</a>
                <?php endif ?>
            </div>
            <ul class="lp-ticks">
                <li>No login needed</li>
                <li>Enquiry number for every request</li>
                <li>Home, office or shop</li>
            </ul>
        </div>

        <div class="col-lg-5 d-none d-lg-block">
            <!-- Small picture of what happens after booking -->
            <div class="lp-track">
                <div class="lp-track-head">
                    <span class="lp-dot"></span> Your service request
                </div>
                <div class="lp-track-row done"><i>✓</i><div><b>Enquiry received</b><small>You get an enquiry number</small></div></div>
                <div class="lp-track-row done"><i>✓</i><div><b>Shop calls you</b><small>Details and time confirmed</small></div></div>
                <div class="lp-track-row now"><i>🚗</i><div><b>Engineer on the way</b><small>Or bring the device to the shop</small></div></div>
                <div class="lp-track-row"><i>4</i><div><b>Work completed</b><small>Checked by the shop</small></div></div>
            </div>
        </div>
    </div>
</section>

<section class="lp-section">
    <div class="lp-head">
        <span class="lp-eyebrow">Our services</span>
        <h2>What do you need repaired?</h2>
        <p>Choose your device to start. It opens the booking form.</p>
    </div>
    <div class="row g-3">
        <?php foreach ($categories as $c): [$icon, $color] = $looks[$c->name] ?? ['🔧', 'slate']; ?>
            <div class="col-6 col-md-4 col-lg">
                <a class="lp-service lp-<?= $color ?>" href="<?= Url::to(['/site/enquiry', 'category' => $c->id]) ?>">
                    <span class="lp-icon"><?= $icon ?></span>
                    <span class="lp-service-name"><?= Html::encode($c->name) ?></span>
                    <span class="lp-service-text"><?= Html::encode($c->description) ?></span>
                    <span class="lp-service-link">Book now &rarr;</span>
                </a>
            </div>
        <?php endforeach ?>
    </div>
</section>

<section class="lp-section" id="how">
    <div class="lp-head">
        <span class="lp-eyebrow">Simple process</span>
        <h2>How it works</h2>
        <p>Four easy steps from problem to solution.</p>
    </div>
    <div class="lp-steps">
        <?php foreach ($steps as $i => [$icon, $title, $text]): ?>
            <div class="lp-step">
                <div class="lp-step-top">
                    <span class="lp-step-num"><?= $i + 1 ?></span>
                    <span class="lp-step-icon"><?= $icon ?></span>
                </div>
                <div class="lp-step-title"><?= $title ?></div>
                <div class="lp-step-text"><?= $text ?></div>
            </div>
        <?php endforeach ?>
    </div>
</section>

<section class="lp-section">
    <div class="lp-head">
        <span class="lp-eyebrow">Two ways</span>
        <h2>Service where it suits you</h2>
    </div>
    <div class="row g-3">
        <div class="col-md-6">
            <div class="lp-mode lp-mode-home">
                <div class="lp-mode-icon">🏠</div>
                <h3>Onsite service</h3>
                <p>Our engineer comes to your home or office and repairs the device there.</p>
                <ul>
                    <li>No need to carry the device</li>
                    <li>Good for CCTV, desktop and printer</li>
                    <li>Visit time fixed on call</li>
                </ul>
                <a class="btn btn-primary fw-bold" href="<?= $book ?>">Book a home visit</a>
            </div>
        </div>
        <div class="col-md-6">
            <div class="lp-mode lp-mode-shop">
                <div class="lp-mode-icon">🛠️</div>
                <h3>Shop service</h3>
                <p>You bring the device to our shop and our engineer repairs it in the workshop.</p>
                <ul>
                    <li>All tools and parts at one place</li>
                    <li>Good for laptop repairs</li>
                    <li>We tell you when it is ready</li>
                </ul>
                <a class="btn btn-outline-primary fw-bold" href="<?= $book ?>">Book a shop repair</a>
            </div>
        </div>
    </div>
</section>

<section class="lp-section">
    <div class="lp-head">
        <span class="lp-eyebrow">We can help with</span>
        <h2>Common problems we fix</h2>
    </div>
    <div class="lp-chips">
        <?php foreach ($problems as $p): ?>
            <span><?= $p ?></span>
        <?php endforeach ?>
        <a href="<?= $book ?>">Something else? Tell us &rarr;</a>
    </div>
</section>

<section class="lp-cta">
    <div>
        <h2>Device giving trouble?</h2>
        <p>Send your enquiry now. Our shop will call you to confirm.</p>
    </div>
    <a class="btn btn-light btn-lg fw-bold px-4" href="<?= $book ?>">Book a Service &rarr;</a>
</section>

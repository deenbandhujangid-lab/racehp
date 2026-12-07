<?php
/**
 * Super Admin web panel layout.
 *
 * @var yii\web\View $this
 * @var string $content
 */

use app\models\Notification;
use app\widgets\Alert;
use yii\helpers\Html;
use yii\helpers\Url;

$user = Yii::$app->user->identity;
$unread = Notification::unreadCount($user->id);
$current = Yii::$app->controller->id;
$menu = [
    'admin/dashboard' => ['Dashboard', ['/admin/dashboard/index']],
    'admin/enquiry' => ['Enquiries', ['/admin/enquiry/index']],
    'admin/job' => ['Jobs', ['/admin/job/index']],
    'admin/engineer' => ['Engineers', ['/admin/engineer/index']],
    'admin/part' => ['Parts', ['/admin/part/index']],
    'admin/report' => ['Reports', ['/admin/report/index']],
    'admin/setting' => ['Settings', ['/admin/setting/index']],
];
ob_start();
?>
<nav class="navbar navbar-expand-lg topbar sticky-top">
    <div class="container-xl">
        <a class="navbar-brand fw-bold" href="<?= Url::to(['/admin/dashboard/index']) ?>">🔧 <?= Html::encode(Yii::$app->name) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto gap-1 mt-2 mt-lg-0">
                <?php foreach ($menu as $id => [$label, $url]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $current === $id ? 'active' : '' ?>" href="<?= Url::to($url) ?>"><?= $label ?></a>
                    </li>
                <?php endforeach ?>
            </ul>
            <div class="d-flex align-items-center gap-2 py-2 py-lg-0">
                <a class="nav-link <?= $current === 'admin/notification' ? 'active' : '' ?>" href="<?= Url::to(['/admin/notification/index']) ?>">
                    🔔 Alerts
                    <span id="alertBadge" class="badge text-bg-danger rounded-pill" <?= $unread ? '' : 'hidden' ?>><?= $unread ?></span>
                </a>
                <?= Html::beginForm(['/site/logout']) ?>
                <button class="btn btn-sm btn-outline-light">Logout</button>
                <?= Html::endForm() ?>
            </div>
        </div>
    </div>
</nav>

<main class="container-xl py-4">
    <?= Alert::widget() ?>
    <?= $content ?>
</main>

<!-- New alerts pop up here without reloading the page -->
<div id="liveAlerts" class="toast-container position-fixed bottom-0 end-0 p-3"></div>
<?php
$lastId = (int) Notification::find()->where(['user_id' => $user->id])->max('id');
$pollUrl = Url::to(['/admin/notification/poll']);
$onDashboard = $current === 'admin/dashboard' ? 'true' : 'false';
$this->registerJs(<<<JS
(function () {
    var lastId = $lastId, baseTitle = document.title, reloadTimer = null;

    function beep() {
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            var o = ctx.createOscillator(), g = ctx.createGain();
            o.connect(g); g.connect(ctx.destination);
            o.frequency.value = 880; g.gain.value = 0.08;
            o.start(); o.stop(ctx.currentTime + 0.25);
        } catch (e) {}
    }

    function showToast(item) {
        var box = $('<div class="toast" role="alert" data-bs-delay="15000">' +
            '<div class="toast-header"><strong class="me-auto">🔔 New alert</strong>' +
            '<button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button></div>' +
            '<div class="toast-body"></div></div>');
        var body = box.find('.toast-body');
        body.append($('<div class="fw-semibold mb-2"></div>').text(item.title));
        if (item.url) { body.append($('<a class="btn btn-sm btn-primary">Open</a>').attr('href', item.url)); }
        $('#liveAlerts').append(box);
        new bootstrap.Toast(box[0]).show();
    }

    function poll() {
        $.getJSON('$pollUrl', {after: lastId}).done(function (data) {
            $('#alertBadge').text(data.unread).prop('hidden', !data.unread);
            document.title = (data.unread ? '(' + data.unread + ') ' : '') + baseTitle;
            if (data.new.length) {
                data.new.forEach(function (item) { lastId = Math.max(lastId, item.id); showToast(item); });
                beep();
                // The dashboard numbers and lists are refreshed, but not while a form is being filled.
                if ($onDashboard && !reloadTimer) {
                    reloadTimer = setTimeout(function () { location.reload(); }, 6000);
                }
            }
        });
    }
    setInterval(poll, 10000);
})();
JS);
?>
<?php
echo $this->render('_page', ['body' => ob_get_clean()]);

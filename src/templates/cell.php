<?php /** @var array $section @var string $alpha @var string $letters @var int $count @var bool $isOpen @var int $pull @var int $stackHeight @var string $folders */ ?>
<section class="cell<?= $isOpen ? ' is-open' : '' ?>" data-cell="<?= e($section['key']) ?>" style="--pull: <?= $pull ?>px">
    <div class="cell-label-plate" aria-hidden="true">
        <span>SEC. <?= e($section['no']) ?></span><b><?= e($alpha) ?></b>
    </div>
    <!-- Пустая ниша шкафа (видна, когда ящик выдвинут) -->
    <div class="cell-opening" aria-hidden="true">
        <div class="cell-wall wall-back"></div>
        <div class="cell-wall wall-top"></div>
        <div class="cell-wall wall-left"></div>
        <div class="cell-wall wall-right"></div>
        <div class="cell-wall wall-floor"></div>
        <div class="cell-inner-shadow"></div>
    </div>

    <!-- Ящик: короб с папками + фасад. Всё, что выше проёма, обрезается -->
    <div class="drawer-clip">
        <div class="drawer">
            <div class="drawer-box">
                <div class="drawer-rail left"></div>
                <div class="drawer-rail right"></div>
                <div class="drawer-side left" aria-hidden="true"></div>
                <div class="drawer-side right" aria-hidden="true"></div>
                <div class="drawer-back-wall" aria-hidden="true"></div>
                <div class="folders-stack" id="stack-<?= e($section['key']) ?>" aria-label="Досье секции <?= e($alpha) ?>" style="height: <?= $stackHeight ?>px">
<?= $folders ?>
                </div>
                <div class="cell-empty-note" hidden>Нет совпадений в секции</div>
                <div class="drawer-box-shade" aria-hidden="true"></div>
            </div>

            <div class="drawer-front" role="button" tabindex="0" aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
                 aria-label="Ящик <?= e($alpha) ?>" title="Выдвинуть / задвинуть ящик <?= e($alpha) ?>">
                <div class="door-rivet r-tl"></div><div class="door-rivet r-tr"></div>
                <div class="door-rivet r-bl"></div><div class="door-rivet r-br"></div>

                <div class="door-panel">
                    <div class="door-stencil">REG. N.Y.C. // SEC. <?= e($section['no']) ?></div>

                    <div class="door-lock" title="Замок ящика № <?= e($section['no']) ?>">
                        <div class="lock-cylinder"><div class="lock-slot"></div></div>
                        <span class="lock-code">KEY <?= e($section['no']) ?></span>
                    </div>

                    <div class="card-holder">
                        <div class="index-card">
                            <span class="card-tag">SECTION <?= e($section['no']) ?></span>
                            <span class="card-alpha"><?= e($alpha) ?></span>
                            <span class="card-letters"><?= e($letters) ?></span>
                            <span class="card-count"><?= $count ?> DOSSIERS</span>
                        </div>
                    </div>

                    <div class="drawer-handle">
                        <span class="handle-bracket"></span>
                        <span class="handle-bar"></span>
                        <span class="handle-bracket"></span>
                    </div>

                    <div class="door-louvers"><?= str_repeat('<span></span>', 5) ?></div>

                    <div class="door-sub-stamp">ANOMALY OVERSIGHT // HEAVY SLIDE</div>
                </div>
            </div>
        </div>
    </div>
</section>

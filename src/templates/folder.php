<?php /** @var array $hero @var int $zIndex @var string $depth @var bool $focusable */ ?>
<a class="dossier-folder-item" href="/?hero=<?= e($hero['id']) ?>" data-hero-id="<?= e($hero['id']) ?>"
   data-name="<?= e($hero['name']) ?>" data-drawer="<?= e($hero['drawer']) ?>" data-search="<?= e(search_text($hero)) ?>"
   tabindex="<?= $focusable ? '0' : '-1' ?>" aria-label="Досье <?= e($hero['name']) ?>"
   style="z-index: <?= $zIndex ?>; --depth: <?= $depth ?>">
    <div class="folder-tab tab-slot-<?= (int) $hero['tabSlot'] ?>">
        <img src="/<?= e($hero['image']) ?>" alt="" class="tab-hero-avatar" loading="lazy" decoding="async">
        <span class="tab-hero-name"><?= e(upper($hero['name'])) ?></span>
    </div>
    <div class="folder-body">
        <div class="folder-paper-peek"></div>
        <div class="folder-crease"></div>
        <div class="folder-crease-secondary"></div>
        <div class="folder-metal-clip"></div>
        <div class="folder-cover-content">
            <span class="folder-stamp">CONFIDENTIAL</span>
            <span class="folder-case-number">CASE № <?= e($hero['dossierNo']) ?></span>
        </div>
    </div>
</a>

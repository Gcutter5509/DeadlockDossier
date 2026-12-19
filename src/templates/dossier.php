<?php /** @var array $hero @var string $name @var array $specs @var array $growth */ ?>
<div class="doc-header">
    <div>
        <div class="doc-agency-info">НЬЮ-ЙОРКСКИЙ ДЕПАРТАМЕНТ НАДЗОРА ЗА АНОМАЛИЯМИ // АРХИВ ДОСЬЕ</div>
        <h2 class="doc-file-number"><?= e($hero['dossierNo']) ?>: <?= e($name) ?></h2>
        <div class="doc-agency-info">СЕКЦИЯ КАРТОТЕКИ [ <?= e($hero['drawer']) ?> ]</div>
    </div>
    <div class="doc-classification-stamp">OFFICIAL DOSSIER</div>
</div>

<div class="doc-grid">
    <div class="doc-left-column">
        <div class="mugshot-frame">
            <img src="/<?= e($hero['image']) ?>" alt="<?= e($hero['name']) ?>" class="hero-mugshot-img">
            <div class="mugshot-caption">ФОТОСНИМОК СУБЪЕКТА: <?= e($name) ?></div>
        </div>

        <div class="specs-card">
            <div class="specs-card-header"><span class="specs-header-title">ТАБЕЛЬНОЕ ОРУЖИЕ</span></div>
            <div class="specs-weapon-name"><?= e($hero['weapon']['name']) ?></div>
            <table class="specs-table"><tbody>
<?php foreach ($specs as $label => $value): ?>
                <tr><td class="spec-label"><?= e($label) ?>:</td><td class="spec-val"><?= e($value) ?></td></tr>
<?php endforeach; ?>
            </tbody></table>
        </div>

        <div class="specs-card">
            <div class="specs-card-header"><span class="specs-header-title">ПРИРОСТ ЗА КАЖДЫЙ BOON</span></div>
            <div class="growth-grid">
<?php foreach ($growth as $label => $value): ?>
                <div class="growth-item">
                    <span class="growth-label"><?= e($label) ?>:</span>
                    <span class="growth-val"><?= e($value) ?></span>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="doc-right-column">
        <div class="dossier-section">
            <div class="section-label">ИСТОРИЯ СУДЬБЫ</div>
            <p class="bio-text"><?= e($hero['lore']) ?></p>
        </div>

        <div class="dossier-section">
            <div class="section-label">СПОСОБНОСТИ СУБЪЕКТА</div>
            <div class="abilities-container">
<?php foreach ($hero['abilities'] as $idx => $ability):
    $isUlt = $idx === 3 || $ability['type'] === 'Ультимейт'; ?>
                <div class="ability-card<?= $isUlt ? ' ult-card' : '' ?>">
                    <div class="ability-header">
                        <span class="ability-key-badge"><?= $isUlt ? '4 ★ ULT' : e($ability['key']) ?></span>
                        <span class="ability-name"><?= e($ability['name']) ?></span>
                        <span class="ability-type"><?= e($ability['type']) ?></span>
                    </div>
                    <div class="ability-desc"><?= redact($ability['desc']) ?></div>
                </div>
<?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php
/**
 * DEADLOCK DOSSIER — серверный рендер шкафа, папок и досье.
 * Вся разметка собирается здесь; script.js только оживляет её
 * (ящики, поиск, модальное окно, звук).
 */

declare(strict_types=1);

// Секции шкафа
const SECTIONS = [
    ['key' => 'A-H', 'no' => '01', 'from' => 'A', 'to' => 'H'],
    ['key' => 'I-R', 'no' => '02', 'from' => 'I', 'to' => 'R'],
    ['key' => 'S-Z', 'no' => '03', 'from' => 'S', 'to' => 'Z'],
];

// Геометрия стопки папок (px) — должна совпадать со style.css
const FOLDER_STEP = 26;         // шаг между ярлычками соседних папок
const FOLDER_FULL_HEIGHT = 132; // ярлык (14) + тело папки (118)
const DRAWER_BOX_PADDING = 34;  // задняя стенка короба сверху + зазор у фасада снизу

function load_heroes(): array
{
    static $heroes = null;
    if ($heroes === null) {
        $json = file_get_contents(__DIR__ . '/../data/heroes.json');
        $heroes = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
    return $heroes;
}

function find_hero(array $heroes, string $target): ?array
{
    $target = mb_strtolower($target);
    foreach ($heroes as $hero) {
        if ($hero['id'] === $target || mb_strtolower($hero['name']) === $target) {
            return $hero;
        }
    }
    return null;
}

function e(string|int|float $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function upper(string $value): string
{
    return mb_strtoupper($value, 'UTF-8');
}

// Пропуски (▇▇▇) — значения, утерянные при выгрузке данных из игры.
// Показываем их как вымаранный текст, а не придумываем.
function redact(string $text): string
{
    return preg_replace(
        '/▇+/u',
        '<span class="redacted" title="Значение отсутствует в исходных данных">▇▇▇</span>',
        e($text)
    );
}

function letter_range(string $from, string $to): array
{
    return array_map('chr', range(ord($from), ord($to)));
}

// Строка, по которой ищет поиск: имя, номер дела, оружие, способности
function search_text(array $hero): string
{
    $parts = [$hero['name'], $hero['dossierNo'], $hero['weapon']['name'] ?? ''];
    foreach ($hero['abilities'] as $ability) {
        $parts[] = $ability['name'];
    }
    return implode("\n", $parts);
}

// ---------------------------------------------------------------------------
// Шкаф
// ---------------------------------------------------------------------------
function render_cabinet(array $heroes, array $openCells, int &$maxPull): string
{
    $html = '';
    $maxPull = 0;

    foreach (SECTIONS as $section) {
        $sectionHeroes = array_values(array_filter($heroes, fn ($h) => $h['drawer'] === $section['key']));
        $count = count($sectionHeroes);
        $isOpen = in_array($section['key'], $openCells, true);

        $stackHeight = max(0, $count - 1) * FOLDER_STEP + FOLDER_FULL_HEIGHT;
        // Ящик выдвигается ровно на длину стопки папок + стенки короба
        $pull = $stackHeight + DRAWER_BOX_PADDING;
        $maxPull = max($maxPull, $pull);

        $folders = '';
        foreach ($sectionHeroes as $index => $hero) {
            $depth = $count > 1 ? $index / ($count - 1) : 1; // 0 — дальняя папка, 1 — ближняя
            $folders .= render_folder($hero, $index + 1, $depth, $isOpen);
        }

        $html .= render_template('cell', [
            'section' => $section,
            'alpha' => "{$section['from']} — {$section['to']}",
            'letters' => implode(' ', letter_range($section['from'], $section['to'])),
            'count' => $count,
            'isOpen' => $isOpen,
            'pull' => $pull,
            'stackHeight' => $stackHeight,
            'folders' => $folders,
        ]);
    }

    return $html;
}

function render_folder(array $hero, int $zIndex, float $depth, bool $focusable): string
{
    return render_template('folder', [
        'hero' => $hero,
        'zIndex' => $zIndex,
        'depth' => number_format($depth, 3, '.', ''),
        'focusable' => $focusable,
    ]);
}

// ---------------------------------------------------------------------------
// Досье
// ---------------------------------------------------------------------------
function render_dossier(array $hero): string
{
    $w = $hero['weapon'];
    $g = $hero['growth'];

    return render_template('dossier', [
        'hero' => $hero,
        'name' => upper($hero['name']),
        'specs' => [
            'Урон от пули' => $w['bulletDamage'],
            'Урон в секунду (DPS)' => $w['dps'],
            'Скорострельность' => $w['fireRate'],
            'Боезапас (обойма)' => $w['ammo'],
            'Время перезарядки' => $w['reloadTime'],
            'Скорость пули' => $w['bulletVelocity'],
            'Спад урона по дальности' => $w['falloff'],
        ],
        'growth' => [
            'Урон от оружия' => $g['weaponDamage'],
            'Урон кулака' => $g['meleeDamage'],
            'Спиритическая мощь' => $g['spiritPower'],
            'Запас здоровья' => $g['health'],
        ],
    ]);
}

function dossier_counter(array $heroes, array $hero): string
{
    $index = array_search($hero['id'], array_column($heroes, 'id'), true);
    return sprintf('ДЕЛО %d ИЗ %d [ %s ]', $index + 1, count($heroes), $hero['drawer']);
}

// ---------------------------------------------------------------------------
// Шаблоны
// ---------------------------------------------------------------------------
function render_template(string $__template, array $__vars = []): string
{
    extract($__vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . "/templates/{$__template}.php";
    return ob_get_clean();
}

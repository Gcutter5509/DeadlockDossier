<?php
/**
 * Точка входа. На Vercel сюда приходят все запросы, которые не нашлись
 * среди статических файлов в public/. Локально:
 *   php -S localhost:8000 -t public api/index.php
 */

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Встроенный сервер PHP: статику из public/ отдаёт сам
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . '/../public' . $path)) {
    return false;
}

require __DIR__ . '/../src/render.php';

if ($path !== '/' && $path !== '/index.php' && $path !== '/api/index.php') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo "404 — дело не найдено в архиве\n";
    return;
}

// Версия статики для сброса кэша браузера: меняется вместе с содержимым файлов
define('ASSET_VERSION', substr(md5(
    (string) @md5_file(__DIR__ . '/../public/style.css') .
    (string) @md5_file(__DIR__ . '/../public/script.js')
), 0, 8));

$heroes = load_heroes();

// ?drawer=I-R — какой ящик выдвинут при загрузке (по умолчанию A — H)
$drawer = strtoupper((string) ($_GET['drawer'] ?? ''));
$openCells = in_array($drawer, array_column(SECTIONS, 'key'), true) ? [$drawer] : ['A-H'];

// ?hero=abrams — сразу открыть досье (#abrams обрабатывает script.js)
$activeHero = isset($_GET['hero']) ? find_hero($heroes, (string) $_GET['hero']) : null;
if ($activeHero && !in_array($activeHero['drawer'], $openCells, true)) {
    $openCells[] = $activeHero['drawer'];
}

$maxPull = 0;
$cabinet = render_cabinet($heroes, $openCells, $maxPull);

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=0, s-maxage=3600, stale-while-revalidate=86400');

echo render_template('page', [
    'heroes' => $heroes,
    'activeHero' => $activeHero,
    'cabinet' => $cabinet,
    'maxPull' => $maxPull,
]);

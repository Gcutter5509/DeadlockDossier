/**
 * DEADLOCK DOSSIER — INTERACTIVE ARCHIVE ENGINE
 * Разметку шкафа, папок и досье отдаёт PHP (api/index.php, src/templates).
 * Здесь — выдвижные ящики, поиск, полноэкранное досье и процедурные звуки.
 */

// ---------------------------------------------------------------------------
// Звук: записи ящика + процедурный шелест и штамп (Web Audio API)
// ---------------------------------------------------------------------------
class ArchiveSoundEngine {
    constructor() {
        this.ctx = null;
        this.enabled = true;
        // Браузеры запрещают звук до первого действия пользователя:
        // до этого момента AudioContext не создаём вообще.
        this.unlocked = false;

        this.drawerOpen = new Audio('/assets/sounds/drawer_open.mp3');
        this.drawerClose = new Audio('/assets/sounds/drawer_close.mp3');
        [this.drawerOpen, this.drawerClose].forEach(a => {
            a.preload = 'auto';
            a.volume = 0.8;
        });
    }

    unlock() {
        this.unlocked = true;
        this.ensureContext();
    }

    ensureContext() {
        if (!this.unlocked) return false;
        if (!this.ctx) {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return false;
            this.ctx = new Ctx();
        }
        if (this.ctx.state === 'suspended') this.ctx.resume();
        return true;
    }

    toggle() {
        this.enabled = !this.enabled;
        return this.enabled;
    }

    noiseBuffer(seconds, shape) {
        const size = Math.floor(this.ctx.sampleRate * seconds);
        const buffer = this.ctx.createBuffer(1, size, this.ctx.sampleRate);
        const data = buffer.getChannelData(0);
        for (let i = 0; i < size; i++) data[i] = (Math.random() * 2 - 1) * shape(i, size);
        return buffer;
    }

    // Шелест бумаги при наведении на папку
    playPaperRustle() {
        if (!this.enabled || !this.ensureContext()) return;
        try {
            const now = this.ctx.currentTime;
            const noise = this.ctx.createBufferSource();
            noise.buffer = this.noiseBuffer(0.12, (i, n) => Math.exp(-i / (n * 0.4)));

            const filter = this.ctx.createBiquadFilter();
            filter.type = 'bandpass';
            filter.frequency.value = 1800 + Math.random() * 600;
            filter.Q.value = 2.5;

            const gain = this.ctx.createGain();
            gain.gain.setValueAtTime(0.04, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.12);

            noise.connect(filter).connect(gain).connect(this.ctx.destination);
            noise.start(now);
        } catch (e) { /* звук не критичен */ }
    }

    // Записанный звук стального ящика картотеки (assets/sounds, CC BY 4.0 — Gravity Sound).
    playDrawer(opening) {
        if (!this.enabled || !this.unlocked) return;
        const next = opening ? this.drawerOpen : this.drawerClose;
        const other = opening ? this.drawerClose : this.drawerOpen;
        // Если ящик развернули на полпути — обрываем предыдущий звук
        other.pause();
        next.currentTime = 0;
        next.play().catch(() => {});
    }

    // Глухой «штамп» при открытии досье
    playDossierOpen() {
        if (!this.enabled || !this.ensureContext()) return;
        try {
            const now = this.ctx.currentTime;
            const osc = this.ctx.createOscillator();
            const gain = this.ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(140, now);
            osc.frequency.exponentialRampToValueAtTime(50, now + 0.18);
            gain.gain.setValueAtTime(0.18, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + 0.18);
            osc.connect(gain).connect(this.ctx.destination);
            osc.start(now);
            osc.stop(now + 0.18);
        } catch (e) { /* звук не критичен */ }
    }
}

// ---------------------------------------------------------------------------
// Шкаф (разметку собирает сервер: src/templates/*.php)
// ---------------------------------------------------------------------------
const SECTION_KEYS = ['A-H', 'I-R', 'S-Z'];

// Герои в порядке папок на странице: { id, name, drawer, search, el }
let heroes = [];

const state = {
    openCells: new Set(),
    currentHeroIndex: 0,
    isModalOpen: false,
    searchQuery: '',
    sound: new ArchiveSoundEngine()
};

let elements = {};
const cells = {}; // key -> { root, door, stack, emptyNote }

// Регистр, ё/е и вид апострофа (Baba’s / Baba's) при поиске не важны
function normalizeSearch(text) {
    return text.toLowerCase().replace(/ё/g, 'е').replace(/[’‘`ʼ]/g, "'");
}

function collectCabinet() {
    document.querySelectorAll('.cell[data-cell]').forEach(root => {
        const key = root.dataset.cell;
        cells[key] = {
            root,
            door: root.querySelector('.drawer-front'),
            stack: root.querySelector('.folders-stack'),
            emptyNote: root.querySelector('.cell-empty-note')
        };
        if (root.classList.contains('is-open')) state.openCells.add(key);
    });

    heroes = Array.from(document.querySelectorAll('.dossier-folder-item'), el => ({
        id: el.dataset.heroId,
        name: el.dataset.name,
        drawer: el.dataset.drawer,
        search: normalizeSearch(el.dataset.search),
        el
    }));

    heroes.forEach(hero => setupFolder(hero.el, hero.id));
}

function setupFolder(item, heroId) {
    item.addEventListener('mouseenter', () => state.sound.playPaperRustle());
    item.addEventListener('click', e => {
        // Ссылка ведёт на ?hero=… (работает и без JS); с JS открываем досье на месте
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;
        e.preventDefault();
        e.stopPropagation();
        openDossierById(heroId);
    });
    item.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            openDossierById(heroId);
        }
    });
}

// ---------------------------------------------------------------------------
// Дверцы
// ---------------------------------------------------------------------------
// Телефон / узкий экран: открыт только один ящик, чтобы страница не превращалась
// в длинную ленту папок и браузеру было что рисовать поменьше.
const compactQuery = window.matchMedia('(max-width: 860px)');
const isCompact = () => compactQuery.matches;

function setCellOpen(key, open, playAudio = true) {
    const cell = cells[key];
    if (!cell) return;
    const wasOpen = state.openCells.has(key);

    if (open && isCompact()) {
        // Остальные ящики закрываем мгновенно, без анимации и звука
        Object.keys(cells).forEach(other => {
            if (other === key || !state.openCells.has(other)) return;
            const root = cells[other].root;
            root.classList.add('no-anim');
            setCellOpen(other, false, false);
            void root.offsetHeight; // применить без анимации
            root.classList.remove('no-anim');
        });
    }

    if (open) state.openCells.add(key); else state.openCells.delete(key);

    cell.root.classList.toggle('is-open', open);
    cell.door.setAttribute('aria-expanded', String(open));
    // Папки в задвинутом ящике недоступны с клавиатуры
    cell.stack.querySelectorAll('.dossier-folder-item').forEach(f => { f.tabIndex = open ? 0 : -1; });

    if (playAudio && wasOpen !== open) state.sound.playDrawer(open);

    // На телефоне подкручиваем к открытому ящику, если он ушёл за верх экрана
    if (open && !wasOpen && isCompact() && document.body.classList.contains('cabinet-ready')) {
        const top = cell.root.getBoundingClientRect().top;
        if (top < 0 || top > window.innerHeight * 0.6) {
            cell.root.scrollIntoView({ block: 'start', behavior: 'smooth' });
        }
    }
}

function toggleCell(key) {
    setCellOpen(key, !state.openCells.has(key));
}

// ---------------------------------------------------------------------------
// Досье
// ---------------------------------------------------------------------------
function openDossierById(heroId) {
    const index = heroes.findIndex(h => h.id === heroId);
    if (index !== -1) openDossierByIndex(index);
}

function openDossierByIndex(index) {
    if (!heroes.length) return;
    index = (index + heroes.length) % heroes.length;

    state.currentHeroIndex = index;
    const hero = heroes[index];

    // Ячейка героя должна быть открыта, чтобы после закрытия досье было видно, откуда оно
    setCellOpen(hero.drawer, true, false);

    renderDossierContent(hero);
    elements.dossierCounter.textContent = `ДЕЛО ${index + 1} ИЗ ${heroes.length} [ ${hero.drawer} ]`;

    if (!state.isModalOpen) {
        elements.modal.classList.add('active');
        elements.modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('modal-open');
        state.isModalOpen = true;
        elements.modalCloseBtn.focus({ preventScroll: true });
    }
    elements.dossierPaper.scrollTop = 0;
    state.sound.playDossierOpen();
}

function closeDossier() {
    if (!state.isModalOpen) return;
    elements.modal.classList.remove('active');
    elements.modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
    state.isModalOpen = false;
    state.sound.playPaperRustle();

    heroes[state.currentHeroIndex].el.focus({ preventScroll: true });
    // Убираем ?hero=… из адреса, чтобы перезагрузка не открывала досье снова
    const url = new URL(window.location.href);
    if (url.searchParams.has('hero')) {
        url.searchParams.delete('hero');
        history.replaceState(null, '', url);
    }
}

function renderDossierContent(hero) {
    const tpl = document.getElementById(`dossier-${hero.id}`);
    if (tpl) elements.dossierPaper.replaceChildren(tpl.content.cloneNode(true));
}

// ---------------------------------------------------------------------------
// Поиск
// ---------------------------------------------------------------------------
// data-search: имя, номер дела, оружие и способности, по строке на поле
function heroMatches(hero, q) {
    return !q || hero.search.includes(q);
}

function handleSearch(query) {
    state.searchQuery = normalizeSearch(query.trim());
    const q = state.searchQuery;
    elements.clearSearchBtn.hidden = !q;

    const perCell = {};
    let total = 0;
    heroes.forEach(hero => {
        const match = heroMatches(hero, q);
        hero.el.hidden = !match;
        if (match) {
            total++;
            perCell[hero.drawer] = (perCell[hero.drawer] || 0) + 1;
        }
    });

    const firstMatch = SECTION_KEYS.find(key => perCell[key]);
    Object.entries(cells).forEach(([key, cell]) => {
        cell.emptyNote.hidden = !q || Boolean(perCell[key]);
        // При поиске открываем ячейки с совпадениями и закрываем пустые
        // (на телефоне — только первую ячейку с совпадениями)
        if (q) setCellOpen(key, isCompact() ? key === firstMatch : Boolean(perCell[key]));
    });

    elements.searchCount.textContent = q ? String(total) : '';
    elements.searchBox.classList.toggle('no-results', Boolean(q) && total === 0);
}

// ---------------------------------------------------------------------------
// События
// ---------------------------------------------------------------------------
function setupEventListeners() {
    // Первое действие пользователя разрешает звук
    const unlock = () => state.sound.unlock();
    window.addEventListener('pointerdown', unlock, { once: true });
    window.addEventListener('keydown', unlock, { once: true });

    Object.entries(cells).forEach(([key, cell]) => {
        cell.door.addEventListener('click', e => {
            e.stopPropagation();
            toggleCell(key);
        });
        cell.door.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                toggleCell(key);
            }
        });
        cell.root.querySelector('.cell-label-plate').addEventListener('click', () => toggleCell(key));
    });

    elements.soundToggleBtn.addEventListener('click', () => {
        const on = state.sound.toggle();
        elements.soundToggleBtn.querySelector('.sound-text').textContent = on ? 'Звук: ВКЛ' : 'Звук: ВЫКЛ';
        elements.soundToggleBtn.classList.toggle('is-muted', !on);
        if (on) state.sound.playPaperRustle();
    });

    elements.searchInput.addEventListener('input', e => handleSearch(e.target.value));
    elements.clearSearchBtn.addEventListener('click', () => {
        elements.searchInput.value = '';
        handleSearch('');
        elements.searchInput.focus();
    });

    elements.prevHeroBtn.addEventListener('click', () => openDossierByIndex(state.currentHeroIndex - 1));
    elements.nextHeroBtn.addEventListener('click', () => openDossierByIndex(state.currentHeroIndex + 1));
    elements.modalCloseBtn.addEventListener('click', closeDossier);
    elements.modalBackdrop.addEventListener('click', closeDossier);

    window.addEventListener('keydown', e => {
        if (!state.isModalOpen) return;
        if (e.key === 'Escape') closeDossier();
        else if (e.key === 'ArrowLeft') openDossierByIndex(state.currentHeroIndex - 1);
        else if (e.key === 'ArrowRight') openDossierByIndex(state.currentHeroIndex + 1);
    });
}

// ---------------------------------------------------------------------------
// Запуск
// ---------------------------------------------------------------------------
function init() {
    elements = {
        cabinetCells: document.getElementById('cabinetCells'),
        searchBox: document.getElementById('searchBox'),
        searchInput: document.getElementById('searchInput'),
        searchCount: document.getElementById('searchCount'),
        clearSearchBtn: document.getElementById('clearSearch'),
        soundToggleBtn: document.getElementById('soundToggle'),
        modal: document.getElementById('dossierModal'),
        modalBackdrop: document.getElementById('modalBackdrop'),
        modalCloseBtn: document.getElementById('modalCloseBtn'),
        dossierPaper: document.getElementById('dossierPaper'),
        prevHeroBtn: document.getElementById('prevHeroBtn'),
        nextHeroBtn: document.getElementById('nextHeroBtn'),
        dossierCounter: document.getElementById('dossierCounter')
    };

    // Какие ящики выдвинуты (?drawer=…) и какое досье открыто (?hero=…), решил сервер
    collectCabinet();
    // На узком экране оставляем выдвинутым только один ящик
    if (isCompact() && state.openCells.size > 1) {
        const keep = Array.from(state.openCells).pop();
        state.openCells.forEach(key => { if (key !== keep) setCellOpen(key, false, false); });
    }
    setupEventListeners();

    // Анимации включаем после первой отрисовки, чтобы дверцы не «хлопали» при загрузке
    requestAnimationFrame(() => setTimeout(() => document.body.classList.add('cabinet-ready'), 60));

    const params = new URLSearchParams(window.location.search);
    const target = (params.get('hero') || decodeURIComponent(window.location.hash.slice(1))).toLowerCase();
    if (target) {
        const found = heroes.find(h => h.id === target || h.name.toLowerCase() === target);
        if (found) openDossierById(found.id);
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

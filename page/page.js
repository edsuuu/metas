// Sem este arquivo a página continua completa: ele insere os controles e anima a troca.
document.documentElement.classList.add('js');

const byId = (id) => document.getElementById(id);

function insertControl(id) {
    const template = byId(id);
    template.before(template.content);
}

// Só o algarismo que mudou é recriado; a animação do CSS começa sozinha no elemento novo.
function showNumber(element, value, direction = 'up') {
    const digits = [...String(value)];
    const previous = [...element.children].map((cell) => cell.dataset.digit);
    const offset = previous.length - digits.length;

    element.replaceChildren(
        ...digits.map((digit, index) => {
            const before = previous[index + offset] ?? '';
            const cell = document.createElement('span');
            const glyph = document.createElement('span');
            cell.className = 'digit';
            cell.dataset.digit = digit;
            glyph.textContent = digit;
            if (previous.length > 0 && before !== digit) {
                glyph.className = `roll-${direction}`;
                glyph.dataset.before = before;
            }
            cell.append(glyph);
            return cell;
        }),
    );
}

// Uma tarefa: a troca das fotos é do CSS, por :has(:checked).
insertControl('task-control');
showNumber(byId('task-percent'), 50);
byId('task-check').checked = false;
byId('task-check').addEventListener('change', ({ target }) => {
    showNumber(byId('task-percent'), target.checked ? 75 : 50, target.checked ? 'up' : 'down');
    byId('task-status').textContent = target.checked ? '3 de 4 tarefas, 75%.' : '2 de 4 tarefas, 50%.';
});

// A mesma conta de Dashboard::confirmStreak e ExperienceService::getNextLevelXp.
const xpForDay = (day) => Math.round(12 * (1 + day * 0.01));

function levelFor(xp) {
    let level = 1;
    let threshold = 200;
    while (xp >= threshold) {
        level++;
        threshold += Math.min(250 + level * 5, 350);
    }
    return level;
}

insertControl('streak-control');
const START_DAY = 15; // um dia antes do nível 2
let day = 0;
let xp = 0;
let levelTimer;

function showStreak(message, direction) {
    const level = levelFor(xp);
    const lengths = [day, xp, level].map((value) => String(value).length);
    const score = byId('streak-day').closest('.score');
    score.style.setProperty('--digits', lengths[0] + lengths[1] + lengths[2]);
    score.style.setProperty('--longest', Math.max(...lengths));
    showNumber(byId('streak-day'), day, direction);
    showNumber(byId('streak-xp'), xp);
    showNumber(byId('streak-level'), level);
    byId('streak-result').textContent = message;
}

byId('confirm-day').addEventListener('click', () => {
    const previousLevel = levelFor(xp);
    day++;
    xp += xpForDay(day);
    showStreak(`Dia ${day}: +${xpForDay(day)} XP. Total ${xp} XP, nível ${levelFor(xp)}.`, 'up');
    if (levelFor(xp) === previousLevel) return;

    byId('streak-band').classList.add('leveled');
    clearTimeout(levelTimer);
    levelTimer = setTimeout(() => byId('streak-band').classList.remove('leveled'), 600);
});

byId('skip-day').addEventListener('click', () => {
    const wasZero = day === 0;
    day = 0;
    showStreak(
        wasZero ? `A ofensiva já está em zero. Os ${xp} XP continuam.` : `Dia pulado: a ofensiva volta a zero. Os ${xp} XP continuam.`,
        'down',
    );
});

byId('restart').addEventListener('click', () => {
    day = 0;
    xp = 0;
    showStreak('Do zero: dia 0, 0 XP, nível 1.', 'down');
});

for (day = 1; day < START_DAY; day++) xp += xpForDay(day);
xp += xpForDay(day);
showStreak(`Dia ${day}, ${xp} XP, nível ${levelFor(xp)}. Confirme mais um.`);

insertControl('copy-control');
byId('copy').addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(byId('commands').textContent);
        byId('copy-status').textContent = 'Copiado';
    } catch {
        getSelection().selectAllChildren(byId('commands'));
        byId('copy-status').textContent = 'O navegador não deixou copiar. O texto está selecionado: use Ctrl+C ou ⌘C.';
    }
});

const observer = new IntersectionObserver((entries) => {
    for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        entry.target.classList.add('shown');
        observer.unobserve(entry.target);
    }
});
document.querySelectorAll('.reveal').forEach((element) => observer.observe(element));

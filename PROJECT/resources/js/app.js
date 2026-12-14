
const updateDynamicList = (list) => {
    const rows = [...list.querySelectorAll('[data-dynamic-row]')];

    rows.forEach((row, index) => {
        row.querySelectorAll('[name]').forEach((field) => {
            field.name = field.name.replace(/\[\d+\]/, `[${index}]`);
        });

        const number = row.querySelector('[data-row-number]');
        if (number) number.textContent = String(index + 1);

        const remove = row.querySelector('[data-remove-row]');
        if (remove) remove.disabled = rows.length === 1;
    });
};

document.addEventListener('click', (event) => {
    const addButton = event.target.closest('[data-add-row]');
    if (addButton) {
        const list = document.getElementById(addButton.dataset.addRow);
        const rows = list?.querySelectorAll('[data-dynamic-row]');
        if (!list || !rows?.length) return;

        const row = rows[rows.length - 1].cloneNode(true);
        row.querySelector('[data-existing-step-image]')?.remove();
        row.querySelectorAll('input, textarea, select').forEach((field) => {
            if (field.type === 'checkbox' || field.type === 'radio') field.checked = false;
            else field.value = '';
        });
        list.append(row);
        updateDynamicList(list);
        row.querySelector('input:not([type="hidden"]), textarea, select')?.focus();
    }

    const removeButton = event.target.closest('[data-remove-row]');
    if (removeButton) {
        const list = removeButton.closest('[data-dynamic-list]');
        const rows = list?.querySelectorAll('[data-dynamic-row]');
        if (!list || !rows || rows.length <= 1) return;

        removeButton.closest('[data-dynamic-row]').remove();
        updateDynamicList(list);
    }
});

document.querySelectorAll('[data-dynamic-list]').forEach(updateDynamicList);

const updateRatingGroup = (group) => {
    const selectedScore = Number(group.querySelector('[data-rating-input]:checked')?.value ?? 0);
    group.querySelectorAll('[data-rating-score]').forEach((star) => {
        star.classList.toggle('is-active', Number(star.dataset.ratingScore) <= selectedScore);
    });
};

document.querySelectorAll('[data-rating-group]').forEach(updateRatingGroup);
document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-rating-input]')) return;
    const group = event.target.closest('[data-rating-group]');
    if (group) updateRatingGroup(group);
});

document.querySelectorAll('[data-notification-menu]').forEach((menu) => {
    const toggle = menu.querySelector('[data-notification-toggle]');
    const popover = menu.querySelector('.notification-popover');
    if (!toggle || !popover) return;

    const closePopover = () => {
        popover.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
    };

    toggle.addEventListener('click', async () => {
        const opening = popover.hidden;
        popover.hidden = !opening;
        toggle.setAttribute('aria-expanded', String(opening));
        if (!opening || !menu.querySelector('.notification-dot')) return;

        try {
            const response = await fetch(menu.dataset.readUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': menu.dataset.csrf,
                },
            });
            if (!response.ok) throw new Error('Không thể cập nhật thông báo.');
            menu.querySelector('.notification-dot')?.remove();
            toggle.setAttribute('aria-label', 'Thông báo');
            menu.querySelector('.notification-popover-heading span').textContent = 'Đã đọc';
            menu.querySelectorAll('.notification-popover-item.is-unread').forEach((item) => item.classList.remove('is-unread'));
        } catch {
            let error = menu.querySelector('.notification-popover-error');
            if (!error) {
                error = document.createElement('p');
                error.className = 'notification-popover-error';
                popover.prepend(error);
            }
            error.textContent = 'Chưa cập nhật được trạng thái đã đọc. Thử mở lại.';
        }
    });

    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) closePopover();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closePopover();
    });
});

document.querySelectorAll('[data-recipe-carousel]').forEach((carousel) => {
    const track = carousel.querySelector('[data-recipe-track]');
    const previous = carousel.querySelector('[data-carousel-prev]');
    const next = carousel.querySelector('[data-carousel-next]');
    if (!track || !previous || !next) return;

    const updateControls = () => {
        previous.disabled = track.scrollLeft <= 1;
        next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
    };

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const scrollRecipes = (direction) => track.scrollBy({
        left: direction * track.clientWidth * 0.9,
        behavior: reducedMotion.matches ? 'instant' : 'smooth',
    });
    previous.addEventListener('click', () => scrollRecipes(-1));
    next.addEventListener('click', () => scrollRecipes(1));
    track.addEventListener('scroll', updateControls, { passive: true });
    window.addEventListener('resize', updateControls);
    updateControls();
});

const categoryMenu = document.querySelector('[data-category-menu]');
if (categoryMenu) {
    const summary = categoryMenu.querySelector('summary');
    const hover = window.matchMedia('(hover: hover) and (pointer: fine)');
    let closeTimer;
    const close = () => {
        clearTimeout(closeTimer);
        categoryMenu.open = false;
    };

    categoryMenu.addEventListener('pointerenter', (event) => {
        if (!hover.matches || event.pointerType !== 'mouse') return;
        clearTimeout(closeTimer);
        categoryMenu.open = true;
    });
    categoryMenu.addEventListener('pointerleave', (event) => {
        if (!hover.matches || event.pointerType !== 'mouse') return;
        closeTimer = setTimeout(() => {
            if (!categoryMenu.querySelector(':focus-visible')) close();
        }, 140);
    });
    categoryMenu.addEventListener('focusout', (event) => {
        if (!categoryMenu.contains(event.relatedTarget) && !categoryMenu.matches(':hover')) close();
    });
    document.addEventListener('pointerdown', (event) => {
        if (!categoryMenu.contains(event.target)) close();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !categoryMenu.open) return;
        if (categoryMenu.contains(document.activeElement)) summary.focus();
        close();
    });
    categoryMenu.querySelectorAll('a').forEach((link) => link.addEventListener('click', close));
}

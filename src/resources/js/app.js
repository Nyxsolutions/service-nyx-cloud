const menuToggle = document.querySelector('.topbar-menu-toggle');
const mainNavigation = document.querySelector('#main-navigation');

if (menuToggle && mainNavigation) {
    const closeMenu = () => {
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.setAttribute('aria-label', 'Apri il menu');
        mainNavigation.classList.remove('is-open');
    };

    menuToggle.addEventListener('click', () => {
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
        menuToggle.setAttribute('aria-expanded', String(!isOpen));
        menuToggle.setAttribute('aria-label', isOpen ? 'Apri il menu' : 'Chiudi il menu');
        mainNavigation.classList.toggle('is-open', !isOpen);
    });

    mainNavigation.addEventListener('click', (event) => {
        if (event.target.closest('a')) closeMenu();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeMenu();
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 760) closeMenu();
    });
}

const noteTooltip = document.querySelector('#client-note-tooltip');

if (noteTooltip) {
    let hoveredNote = null;
    let focusedNote = null;

    const updateNoteTooltip = () => {
        const noteLink = hoveredNote || focusedNote;

        if (!noteLink) {
            noteTooltip.hidden = true;
            return;
        }

        noteTooltip.textContent = noteLink.dataset.note;
        noteTooltip.hidden = false;
        noteTooltip.style.visibility = 'hidden';

        const linkRect = noteLink.getBoundingClientRect();
        const tooltipRect = noteTooltip.getBoundingClientRect();
        const margin = 12;
        const left = Math.min(
            Math.max(margin, linkRect.left + linkRect.width / 2 - tooltipRect.width / 2),
            window.innerWidth - tooltipRect.width - margin,
        );
        const top = linkRect.top > tooltipRect.height + margin
            ? linkRect.top - tooltipRect.height - 8
            : linkRect.bottom + 8;

        noteTooltip.style.left = `${left}px`;
        noteTooltip.style.top = `${Math.max(margin, Math.min(top, window.innerHeight - tooltipRect.height - margin))}px`;
        noteTooltip.style.visibility = 'visible';
    };

    document.querySelectorAll('.client-note-indicator').forEach((noteLink) => {
        noteLink.addEventListener('pointerenter', () => {
            hoveredNote = noteLink;
            updateNoteTooltip();
        });
        noteLink.addEventListener('pointerleave', () => {
            if (hoveredNote === noteLink) hoveredNote = null;
            updateNoteTooltip();
        });
        noteLink.addEventListener('focus', () => {
            focusedNote = noteLink;
            updateNoteTooltip();
        });
        noteLink.addEventListener('blur', () => {
            if (focusedNote === noteLink) focusedNote = null;
            updateNoteTooltip();
        });
    });

    window.addEventListener('resize', updateNoteTooltip);
    window.addEventListener('scroll', updateNoteTooltip, true);
}

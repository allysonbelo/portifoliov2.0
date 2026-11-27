/**
 * Alternador de Visualização do Portfólio (List / Grid) e Filtro Multicategoria
 * Com persistência de dados no LocalStorage (Memória do Navegador)
 */
document.addEventListener('DOMContentLoaded', () => {
    const btnList = document.getElementById('view-list');
    const btnGrid = document.getElementById('view-grid');
    const container = document.getElementById('projects-container');

    if (!btnList || !btnGrid || !container) return;

    const savedView = localStorage.getItem('abc_portfolio_view') || 'list';

    const setView = (viewName) => {
        if (viewName === 'grid') {
            container.classList.remove('list-view');
            container.classList.add('grid-view');
            btnGrid.classList.add('is-active');
            btnList.classList.remove('is-active');
        } else {
            container.classList.remove('grid-view');
            container.classList.add('list-view');
            btnList.classList.add('is-active');
            btnGrid.classList.remove('is-active');
        }
        localStorage.setItem('abc_portfolio_view', viewName);
    };

    setView(savedView);

    btnList.addEventListener('click', () => setView('list'));
    btnGrid.addEventListener('click', () => setView('grid'));

    const filterBtns = document.querySelectorAll('.tech-filter-btn');
    const projectCards = document.querySelectorAll('.project-card');

    if (filterBtns.length && projectCards.length) {
        filterBtns.forEach(btn => {
            btn.addEventListener('click', () => {
                const rawFilter = (btn.getAttribute('data-filter') || 'all').toLowerCase().trim();
                const keywords = rawFilter.split(/\s+/).filter(Boolean);

                filterBtns.forEach(b => b.classList.remove('is-active'));
                btn.classList.add('is-active');

                projectCards.forEach(card => {
                    const techData = (card.getAttribute('data-tech') || '').toLowerCase();
                    const matches = rawFilter === 'all' || keywords.some(kw => techData.includes(kw));

                    if (matches) {
                        card.style.display = '';
                        card.style.opacity = '1';
                        card.style.transform = 'scale(1)';
                    } else {
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            if (btn.classList.contains('is-active') && !matches) {
                                card.style.display = 'none';
                            }
                        }, 200);
                    }
                });
            });
        });
    }
});

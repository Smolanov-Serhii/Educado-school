document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.educado-publication-list').forEach(field => {
        const list = field.querySelector('.acf-checkbox-list');
        if (!list) return;
        const toolbar = document.createElement('div');
        toolbar.className = 'educado-publication-toolbar';
        toolbar.innerHTML = '<label>Пошук запису <input type="search" placeholder="Назва або ID"></label><label>Показати <select><option value="all">Усі записи</option><option value="yes">Дозволені</option><option value="no">Приховані</option></select></label><span class="educado-publication-count" aria-live="polite"></span>';
        list.before(toolbar);
        const search = toolbar.querySelector('input');
        const filter = toolbar.querySelector('select');
        const rows = [...list.children];
        rows.forEach(row => {
            const checkbox = row.querySelector('input[type="checkbox"]');
            if (!checkbox) return;
            const badge = document.createElement('span');
            badge.className = 'educado-publication-status';
            row.append(badge);
            const edit = document.createElement('a');
            edit.href = 'post.php?post=' + encodeURIComponent(checkbox.value) + '&action=edit';
            edit.textContent = 'Редагувати';
            edit.target = '_blank'; edit.rel = 'noopener';
            row.append(edit);
            row.dataset.search = row.querySelector('label').textContent.toLocaleLowerCase();
        });
        const update = () => {
            let approved = 0, visible = 0;
            rows.forEach(row => {
                const checkbox = row.querySelector('input[type="checkbox"]');
                if (!checkbox) return;
                const selected = checkbox.checked;
                if (selected) approved++;
                row.querySelector('.educado-publication-status').textContent = selected ? 'Дозволено' : 'Приховано';
                row.classList.toggle('is-approved', selected);
                row.hidden = !row.dataset.search.includes(search.value.toLocaleLowerCase().trim())
                    || (filter.value === 'yes' && !selected) || (filter.value === 'no' && selected);
                if (!row.hidden) visible++;
            });
            toolbar.querySelector('span').textContent = `Дозволено: ${approved} · Приховано: ${rows.length - approved} · Знайдено: ${visible}`;
        };
        search.addEventListener('input', update); filter.addEventListener('change', update);
        list.addEventListener('change', update); update();
    });
});

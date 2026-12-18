document.addEventListener('DOMContentLoaded', () => {
    const page = document.body.dataset.page;

    // تشغيل هذا الملف في صفحة المستخدمين فقط حالياً.
    if (page !== 'users') return;

    const searchInput = document.getElementById('tableSearch');
    const typeFilter = document.getElementById('userTypeFilter');
    const tableBody = document.getElementById('usersTableBody');
    const perPageSelect = document.getElementById('usersPerPage');
    const rowCount = document.getElementById('usersRowCount');

    if (!tableBody || !searchInput || !perPageSelect) return;

    const rows = Array.from(
        tableBody.querySelectorAll('tr[data-search]')

    );

    let currentPage = 1;

    function renderUsers() {
        const search = searchInput.value.trim().toLowerCase();
        const selectedType = typeFilter?.value || '';

        const filteredRows = rows.filter(row => {
            const matchesSearch =
                row.dataset.search.toLowerCase().includes(search);

            const matchesType =
                !selectedType || row.dataset.userType === selectedType;

            return matchesSearch && matchesType;
        });

        const perPage = Number(perPageSelect.value);
        const totalPages = Math.max(
            1,
            Math.ceil(filteredRows.length / perPage)
        );

        currentPage = Math.min(currentPage, totalPages);

        const start = (currentPage - 1) * perPage;
        const visibleRows = filteredRows.slice(start, start + perPage);

        rows.forEach(row => {
            row.hidden = true;
        });

        visibleRows.forEach(row => {
            row.hidden = false;
        });

        const emptyRow = tableBody.querySelector('tr:not([data-search])');

        if (filteredRows.length === 0 && !emptyRow) {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td colspan="7">
                    <div class="ev-empty">
                        <i class="bi bi-search"></i>
                        <strong>لا توجد نتائج مطابقة</strong>
                        <p>جرّبي تغيير كلمات البحث أو نوع الحساب.</p>
                    </div>
                </td>
            `;
            tr.dataset.dynamicEmpty = 'true';
            tableBody.appendChild(tr);
        } else if (filteredRows.length > 0) {
            tableBody.querySelector('[data-dynamic-empty="true"]')?.remove();
        }

        const first = filteredRows.length ? start + 1 : 0;
        const last = Math.min(start + perPage, filteredRows.length);

        rowCount.textContent =
            `عرض ${first}–${last} من ${filteredRows.length} مستخدم`;

        renderPagination(totalPages);
    }

    function renderPagination(totalPages) {
        let pagination = document.getElementById('usersPageButtons');

        if (!pagination) {
            pagination = document.createElement('div');
            pagination.id = 'usersPageButtons';
            pagination.className = 'ev-page-buttons';
            perPageSelect.parentElement.appendChild(pagination);
        }

        pagination.innerHTML = '';

        if (totalPages <= 1) return;

        for (let number = 1; number <= totalPages; number++) {
            const button = document.createElement('button');

            button.type = 'button';
            button.className =
                `ev-page-btn ${number === currentPage ? 'active' : ''}`;

            button.textContent = number.toLocaleString('ar');
            button.addEventListener('click', () => {
                currentPage = number;
                renderUsers();
            });

            pagination.appendChild(button);
        }
    }

    searchInput.addEventListener('input', () => {
        currentPage = 1;
        renderUsers();
    });

    typeFilter?.addEventListener('change', () => {
        currentPage = 1;
        renderUsers();
    });

    perPageSelect.addEventListener('change', () => {
        currentPage = 1;
        renderUsers();
    });

    renderUsers();
});
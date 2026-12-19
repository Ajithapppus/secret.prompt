/* ============================================================================
   SECRET.AI — Admin Dashboard Client Interactions
   ============================================================================ */

(function () {
    'use strict';

    // Password show/hide toggles (auth pages & account settings)
    document.querySelectorAll('.pw-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-target');
            const input = targetId ? document.getElementById(targetId) : null;
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Hide' : 'Show';
        });
    });

    // Toast notification
    const toast = document.getElementById('adminToast');
    let toastTimer = null;
    function showToast(msg, isError) {
        if (!toast) return;
        toast.textContent = msg;
        toast.classList.toggle('error', Boolean(isError));
        toast.classList.add('show');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.classList.remove('show');
        }, 3000);
    }

    // Mobile sidebar drawer
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const menuBtn = document.getElementById('mobileMenuBtn');

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
    }
    if (menuBtn) {
        menuBtn.addEventListener('click', function () {
            if (sidebar) sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('show');
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    // Tab switching
    const sideLinks = Array.from(document.querySelectorAll('[data-tab-target]'));
    const panels = Array.from(document.querySelectorAll('.tab-panel'));
    const topbarTitle = document.getElementById('topbarTitle');

    const titleMap = {
        overview: 'Dashboard Overview',
        add: 'Add New Project',
        manage: 'Manage Projects',
        logo: 'Logo Management',
        settings: 'Website Settings',
        security: 'Security & Account'
    };

    function activateTab(tabName, updateUrl) {
        if (!titleMap[tabName]) tabName = 'overview';
        panels.forEach(function (p) {
            p.classList.toggle('active', p.id === 'tab-' + tabName);
        });
        sideLinks.forEach(function (btn) {
            if (btn.classList.contains('side-link')) {
                btn.classList.toggle('active', btn.getAttribute('data-tab-target') === tabName);
            }
        });
        if (topbarTitle) {
            topbarTitle.textContent = titleMap[tabName] || 'Dashboard';
        }
        closeSidebar();
        if (updateUrl !== false) {
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                history.replaceState(null, '', url.toString());
            } catch (_) {}
        }
    }

    sideLinks.forEach(function (el) {
        el.addEventListener('click', function () {
            const target = el.getAttribute('data-tab-target');
            if (target) activateTab(target);
        });
    });

    // Live file previews for dropzones
    document.querySelectorAll('.dropzone').forEach(function (zone) {
        const input = zone.querySelector('input[type="file"]');
        const preview = zone.querySelector('.dropzone-preview');
        if (!input || !preview) return;

        function showFile(file) {
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                zone.classList.add('has-preview');
            };
            reader.readAsDataURL(file);
        }

        input.addEventListener('change', function () {
            if (input.files && input.files[0]) {
                showFile(input.files[0]);
            }
        });

        ['dragenter', 'dragover'].forEach(function (evt) {
            zone.addEventListener(evt, function (e) {
                e.preventDefault();
                zone.classList.add('dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (evt) {
            zone.addEventListener(evt, function (e) {
                e.preventDefault();
                zone.classList.remove('dragover');
            });
        });
        zone.addEventListener('drop', function (e) {
            const files = e.dataTransfer && e.dataTransfer.files;
            if (files && files[0]) {
                input.files = files;
                showFile(files[0]);
            }
        });
    });

    // Dedicated Logo Management live preview
    const logoInput = document.getElementById('logoFileInput');
    const logoPreviewImg = document.getElementById('logoLivePreview');
    if (logoInput && logoPreviewImg) {
        logoInput.addEventListener('change', function () {
            if (logoInput.files && logoInput.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    logoPreviewImg.src = e.target.result;
                };
                reader.readAsDataURL(logoInput.files[0]);
            }
        });
    }

    // Edit Project Modal
    const editModal = document.getElementById('editProjectModal');
    const closeEditBtns = document.querySelectorAll('[data-close-modal]');

    function openEditModal(data) {
        if (!editModal) return;
        document.getElementById('editProjectId').value = data.id || '';
        document.getElementById('editProjectName').value = data.name || '';
        document.getElementById('editProjectPrompt').value = data.prompt || '';
        document.getElementById('editProjectDescription').value = data.description || '';
        document.getElementById('editProjectStatus').value = data.status || 'published';

        const beforePrev = document.getElementById('editBeforePreview');
        const beforeZone = document.getElementById('editBeforeZone');
        const afterPrev = document.getElementById('editAfterPreview');
        const afterZone = document.getElementById('editAfterZone');

        if (beforePrev && data.beforeUrl) {
            beforePrev.src = data.beforeUrl;
            beforeZone.classList.add('has-preview');
        }
        if (afterPrev && data.afterUrl) {
            afterPrev.src = data.afterUrl;
            afterZone.classList.add('has-preview');
        }
        document.getElementById('editBeforeFile').value = '';
        document.getElementById('editAfterFile').value = '';

        editModal.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeEditModal() {
        if (!editModal) return;
        editModal.classList.remove('open');
        document.body.style.overflow = '';
    }

    closeEditBtns.forEach(function (btn) {
        btn.addEventListener('click', closeEditModal);
    });
    if (editModal) {
        editModal.addEventListener('click', function (e) {
            if (e.target === editModal) closeEditModal();
        });
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeEditModal();
    });

    document.querySelectorAll('.js-edit-project').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openEditModal({
                id: btn.getAttribute('data-id'),
                name: btn.getAttribute('data-name'),
                prompt: btn.getAttribute('data-prompt'),
                description: btn.getAttribute('data-description'),
                status: btn.getAttribute('data-status'),
                beforeUrl: btn.getAttribute('data-before-url'),
                afterUrl: btn.getAttribute('data-after-url')
            });
        });
    });

    // Delete confirmation
    document.querySelectorAll('.js-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const name = form.getAttribute('data-name') || 'this project';
            if (!window.confirm('Permanently delete "' + name + '"? Remaining projects will be renumbered automatically.')) {
                e.preventDefault();
            }
        });
    });

    // Drag-and-drop project reordering with instant DB save + sequential renumbering
    const list = document.getElementById('projectsList');
    const csrfInput = document.querySelector('meta[name="csrf-token"]');
    const actionsUrl = list ? list.getAttribute('data-actions-url') : '';
    let draggedRow = null;

    function formatNum(n) {
        return n < 10 ? '0' + n : String(n);
    }

    function persistOrder() {
        if (!list || !actionsUrl || !csrfInput) return;
        const rows = Array.from(list.querySelectorAll('.project-row'));
        const order = rows.map(function (r) { return Number(r.getAttribute('data-id')); });

        rows.forEach(function (r, idx) {
            const numBadge = r.querySelector('.row-number');
            if (numBadge) numBadge.textContent = formatNum(idx + 1);
        });

        const fd = new FormData();
        fd.append('action', 'reorder_projects');
        fd.append('csrf_token', csrfInput.getAttribute('content') || '');
        fd.append('order_json', JSON.stringify(order));

        fetch(actionsUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.ok) {
                    showToast('Project order & numbers updated!');
                } else {
                    showToast((data && data.error) || 'Failed to save order.', true);
                }
            })
            .catch(function () {
                showToast('Network error while saving project order.', true);
            });
    }

    if (list) {
        list.querySelectorAll('.project-row').forEach(function (row) {
            row.addEventListener('dragstart', function (e) {
                draggedRow = row;
                row.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', row.getAttribute('data-id') || '');
            });
            row.addEventListener('dragend', function () {
                row.classList.remove('dragging');
                list.querySelectorAll('.drag-target').forEach(function (el) { el.classList.remove('drag-target'); });
                if (draggedRow) {
                    draggedRow = null;
                    persistOrder();
                }
            });
            row.addEventListener('dragover', function (e) {
                e.preventDefault();
                if (!draggedRow || draggedRow === row) return;
                const rect = row.getBoundingClientRect();
                const after = (e.clientY - rect.top) > rect.height / 2;
                if (after) {
                    row.parentNode.insertBefore(draggedRow, row.nextSibling);
                } else {
                    row.parentNode.insertBefore(draggedRow, row);
                }
            });
        });
    }
})();

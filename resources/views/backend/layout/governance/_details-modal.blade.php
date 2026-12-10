<!-- Shared Details Modal -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-bottom bg-light bg-opacity-50 px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary bg-opacity-10 text-primary p-2 rounded-2">
                        <i class="fa-solid fa-circle-info"></i>
                    </span>
                    <h5 class="modal-title fw-bold mb-0" id="detailsModalTitle">Record Details</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="detailsModalBody"></div>
            <div class="modal-footer border-top bg-light bg-opacity-50 px-4 py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@push('script')
<script>
    function getStatusBadgeClass(val) {
        const s = String(val || '').toLowerCase();
        if (s.includes('active') || s.includes('verified') || s.includes('resolved') || s === 'yes' || s === 'public') {
            return 'bg-success';
        }
        if (s.includes('pending') || s.includes('restricted') || s.includes('hidden')) {
            return 'bg-warning text-dark';
        }
        if (s.includes('suspend') || s.includes('reject') || s.includes('danger') || s.includes('copyright') || s.includes('spam')) {
            return 'bg-danger';
        }
        return 'bg-primary';
    }

    function showDetailsModal(btn, title = 'Record Details') {
        const raw = btn.getAttribute('data-details');
        if (!raw) return;
        const data = JSON.parse(raw);
        document.getElementById('detailsModalTitle').textContent = title;

        const container = document.getElementById('detailsModalBody');
        container.innerHTML = '';

        const primaryKeys = ['title', 'name', 'resource', 'role', 'action'];
        const statusKeys = ['status'];
        const imageKeys = ['image', 'image_url'];
        const longTextKeys = ['description', 'subtitle', 'bio', 'details', 'preview'];

        let headlineKey = primaryKeys.find((k) => data[k]);
        let statusVal = statusKeys.map((k) => data[k]).find(Boolean);
        let imageVal = imageKeys.map((k) => data[k]).find(Boolean);

        // 1. Optional Banner Image
        if (imageVal) {
            const imgWrap = document.createElement('div');
            imgWrap.className = 'mb-3 rounded-3 overflow-hidden border bg-light text-center';
            const img = document.createElement('img');
            img.src = imageVal.startsWith('http') || imageVal.startsWith('/') ? imageVal : '/' + imageVal;
            img.alt = data[headlineKey] || 'Preview';
            img.style.cssText = 'width: 100%; max-height: 240px; object-fit: cover;';
            imgWrap.appendChild(img);
            container.appendChild(imgWrap);
        }

        // 2. Summary Header Card
        if (headlineKey || statusVal) {
            const headerCard = document.createElement('div');
            headerCard.className = 'd-flex justify-content-between align-items-start flex-wrap gap-2 p-3 mb-3 rounded-3 border bg-light bg-opacity-50';

            const left = document.createElement('div');
            if (headlineKey) {
                const label = document.createElement('div');
                label.className = 'text-muted text-uppercase fw-semibold';
                label.style.cssText = 'font-size: 11px; letter-spacing: 0.05em;';
                label.textContent = headlineKey.replace(/_/g, ' ');
                left.appendChild(label);

                const heading = document.createElement('h5');
                heading.className = 'fw-bold text-dark mb-0 mt-1';
                heading.textContent = data[headlineKey];
                left.appendChild(heading);

                if (data.email || data.badge) {
                    const sub = document.createElement('div');
                    sub.className = 'text-muted small mt-1';
                    sub.textContent = data.email || data.badge;
                    left.appendChild(sub);
                }
            }
            headerCard.appendChild(left);

            if (statusVal) {
                const badge = document.createElement('span');
                badge.className = 'badge px-3 py-2 rounded-pill ' + getStatusBadgeClass(statusVal);
                badge.textContent = statusVal;
                headerCard.appendChild(badge);
            }

            container.appendChild(headerCard);
        }

        // Split remaining fields into short metadata tiles vs full-width sections
        const skipped = new Set([headlineKey, ...statusKeys, ...imageKeys, ...(data.email ? ['email'] : []), ...(data.badge ? ['badge'] : [])].filter(Boolean));
        const metaEntries = [];
        const fullEntries = [];

        Object.entries(data).forEach(([key, val]) => {
            if (skipped.has(key)) return;
            if (key === 'module_permissions') {
                fullEntries.push([key, val || {}]);
                return;
            }
            const text = val === null || val === undefined || val === '' ? '-' : String(val);
            if (key === 'permissions' || longTextKeys.includes(key) || text.length > 65 || text.includes('\n')) {
                fullEntries.push([key, text]);
            } else {
                metaEntries.push([key, text]);
            }
        });

        // 3. Clean Metadata Tiles
        if (metaEntries.length > 0) {
            const grid = document.createElement('div');
            grid.className = 'row g-2 mb-3';
            metaEntries.forEach(([key, text]) => {
                const col = document.createElement('div');
                col.className = metaEntries.length <= 2 ? 'col-sm-6' : 'col-sm-6 col-md-4';

                const card = document.createElement('div');
                card.className = 'p-3 rounded-3 border bg-white h-100';

                const lbl = document.createElement('div');
                lbl.className = 'text-muted text-uppercase fw-semibold mb-1';
                lbl.style.cssText = 'font-size: 11px; letter-spacing: 0.04em;';
                lbl.textContent = key.replace(/_/g, ' ');

                const valEl = document.createElement('div');
                valEl.className = 'fw-semibold text-dark';
                valEl.style.wordBreak = 'break-word';
                valEl.textContent = text;

                card.appendChild(lbl);
                card.appendChild(valEl);
                col.appendChild(card);
                grid.appendChild(col);
            });
            container.appendChild(grid);
        }

        // 4. Full-Width Narrative / Permission Blocks
        fullEntries.forEach(([key, text], idx) => {
            const block = document.createElement('div');
            block.className = 'p-3 rounded-3 border bg-white' + (idx < fullEntries.length - 1 ? ' mb-3' : '');

            const lbl = document.createElement('div');
            lbl.className = 'text-muted text-uppercase fw-semibold mb-2';
            lbl.style.cssText = 'font-size: 11px; letter-spacing: 0.04em;';
            lbl.textContent = key.replace(/_/g, ' ');
            block.appendChild(lbl);

            if (key === 'module_permissions') {
                lbl.textContent = 'Permissions By Module';
                const entries = Object.entries(text || {});
                if (entries.length === 0) {
                    const empty = document.createElement('span');
                    empty.className = 'text-muted small';
                    empty.textContent = 'No permissions assigned';
                    block.appendChild(empty);
                } else {
                    const row = document.createElement('div');
                    row.className = 'row g-2';
                    entries.forEach(([modName, perms]) => {
                        const col = document.createElement('div');
                        col.className = 'col-md-6';
                        const modCard = document.createElement('div');
                        modCard.className = 'p-2 rounded-2 border bg-light bg-opacity-50 h-100';

                        const modTitle = document.createElement('div');
                        modTitle.className = 'fw-bold text-primary small mb-2';
                        modTitle.textContent = modName;
                        modCard.appendChild(modTitle);

                        const wrap = document.createElement('div');
                        wrap.className = 'd-flex flex-wrap gap-1';
                        (perms || []).forEach((perm) => {
                            const chip = document.createElement('span');
                            chip.className = 'badge bg-white text-dark border px-2 py-1';
                            chip.textContent = perm;
                            wrap.appendChild(chip);
                        });
                        modCard.appendChild(wrap);
                        col.appendChild(modCard);
                        row.appendChild(col);
                    });
                    block.appendChild(row);
                }
            } else if (key === 'permissions') {
                const wrap = document.createElement('div');
                wrap.className = 'd-flex flex-wrap gap-1';
                const items = text === 'None' ? [] : text.split(',').map((s) => s.trim()).filter(Boolean);
                if (items.length === 0) {
                    const empty = document.createElement('span');
                    empty.className = 'text-muted small';
                    empty.textContent = 'No permissions assigned';
                    wrap.appendChild(empty);
                } else {
                    items.forEach((perm) => {
                        const chip = document.createElement('span');
                        chip.className = 'badge bg-light text-primary border px-2 py-1';
                        chip.textContent = perm;
                        wrap.appendChild(chip);
                    });
                }
                block.appendChild(wrap);
            } else {
                const body = document.createElement('div');
                body.className = 'text-body';
                body.style.cssText = 'white-space: pre-wrap; line-height: 1.65;';
                body.textContent = text;
                block.appendChild(body);
            }

            container.appendChild(block);
        });

        bootstrap.Modal.getOrCreateInstance(document.getElementById('detailsModal')).show();
    }
</script>
@endpush

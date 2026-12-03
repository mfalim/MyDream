<style>
.wo-vpicker { position: relative; }
.wo-vpicker-input-wrap { position: relative; display: flex; align-items: center; }
.wo-vpicker-input {
    width: 100%;
    padding-right: 30px !important;
    cursor: text;
}
.wo-vpicker-clear {
    position: absolute;
    right: 6px;
    border: 0;
    background: transparent;
    color: #8a7b72;
    font-size: 14px;
    line-height: 1;
    padding: 4px;
    cursor: pointer;
    display: none;
}
.wo-vpicker-clear:hover { color: #7A1F2B; }
.wo-vpicker-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 1060;
    max-height: 260px;
    overflow-y: auto;
    background: #fff;
    border: 1px solid #d9ccc3;
    border-radius: 10px;
    box-shadow: 0 10px 28px rgba(38, 22, 18, 0.14);
    display: none;
}
.wo-vpicker-menu.open { display: block; }
.wo-vpicker-group {
    padding: 6px 10px 4px;
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #7A1F2B;
    background: #FCF8F4;
    border-bottom: 1px solid #f0e6de;
    position: sticky;
    top: 0;
}
.wo-vpicker-item {
    padding: 8px 10px;
    font-size: 13px;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    border-bottom: 1px solid #f7f2ee;
}
.wo-vpicker-item:hover, .wo-vpicker-item.active {
    background: #F4E4E6;
    color: #5C1620;
}
.wo-vpicker-cat {
    font-size: 11px;
    color: #7c6f68;
    white-space: nowrap;
}
.wo-vpicker-empty {
    padding: 12px;
    text-align: center;
    font-size: 12.5px;
    color: #8a7b72;
}
.wo-btn-clone-session {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 700;
    padding: 6px 11px;
    border-radius: 8px;
    border: 1px dashed #7A1F2B;
    background: #FDF7F8;
    color: #7A1F2B;
    cursor: pointer;
    transition: all 0.15s ease;
}
.wo-btn-clone-session:hover {
    background: #7A1F2B;
    color: #fff;
}
.wo-row-flash {
    animation: woRowFlash 1.2s ease;
}
@keyframes woRowFlash {
    0% { box-shadow: 0 0 0 3px rgba(122, 31, 43, 0.35); background: #FDF7F8; }
    100% { box-shadow: none; }
}
</style>
<script>
/**
 * 1. Pemilih "Hari ke-N" untuk jadwal vendor pada acara multi-hari.
 * 2. Searchable Vendor Picker (ketik nama/kategori + grup "Vendor dalam Paket Ini").
 * 3. Tombol cepat "+ Sesi Hari Lain" pada tiap baris vendor untuk duplikasi sesi multi-hari.
 */
(function () {
    const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function parse(value) {
        if (!value) return null;
        const parts = value.split('-').map(Number);
        if (parts.length !== 3 || parts.some(isNaN)) return null;
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function fmt(d) {
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${d.getFullYear()}-${m}-${day}`;
    }

    function eventDates() {
        const startEl = document.querySelector('input[name="event_date"]');
        const endEl = document.querySelector('input[name="end_date"]');
        const start = parse(startEl && startEl.value);
        if (!start) return [];
        let end = parse(endEl && endEl.value) || start;
        if (end < start) end = start;

        const list = [];
        const cursor = new Date(start);
        while (cursor <= end && list.length < 31) {
            list.push(new Date(cursor));
            cursor.setDate(cursor.getDate() + 1);
        }
        return list;
    }

    function getPackageVendorIds() {
        const pkgSelect = document.getElementById('packageSelect');
        if (!pkgSelect || !pkgSelect.value) return new Set();
        const opt = pkgSelect.options[pkgSelect.selectedIndex];
        if (!opt) return new Set();
        try {
            const list = JSON.parse(opt.getAttribute('data-vendors') || '[]');
            return new Set(list.map(v => String(v.id)));
        } catch (e) {
            return new Set();
        }
    }

    function parseVendorOptions(select) {
        const pkgIds = getPackageVendorIds();
        const items = [];
        Array.from(select.options).forEach(opt => {
            if (!opt.value) return;
            const raw = (opt.textContent || '').trim();
            const dashIdx = raw.lastIndexOf(' - ');
            const name = dashIdx > 0 ? raw.slice(0, dashIdx).trim() : raw;
            const category = dashIdx > 0 ? raw.slice(dashIdx + 3).trim() : 'Lainnya';
            items.push({
                id: String(opt.value),
                name,
                category,
                label: raw,
                inPackage: pkgIds.has(String(opt.value)),
                search: (name + ' ' + category).toLowerCase(),
            });
        });
        return items;
    }

    function enhanceVendorSelect(select) {
        // Jika baris hasil clone membawa wrapper lama, bersihkan agar bisa di-init ulang dengan event listener aktif.
        const existingWrap = select.closest('.wo-vpicker');
        if (existingWrap && existingWrap.dataset.vpickerInit !== '1') {
            const parent = existingWrap.parentNode;
            existingWrap.querySelectorAll('.wo-vpicker-input-wrap, .wo-vpicker-menu').forEach(el => el.remove());
            parent.insertBefore(select, existingWrap);
            existingWrap.remove();
            select.style.display = '';
        }

        if (select.closest('.wo-vpicker')?.dataset.vpickerInit === '1') {
            syncPickerDisplay(select);
            return;
        }

        const wrap = document.createElement('div');
        wrap.className = 'wo-vpicker';
        wrap.dataset.vpickerInit = '1';

        const inputWrap = document.createElement('div');
        inputWrap.className = 'wo-vpicker-input-wrap';

        const input = document.createElement('input');
        input.type = 'text';
        input.className = 'wo-control wo-vpicker-input';
        input.placeholder = 'Cari nama / kategori vendor...';
        input.autocomplete = 'off';

        const clearBtn = document.createElement('button');
        clearBtn.type = 'button';
        clearBtn.className = 'wo-vpicker-clear';
        clearBtn.title = 'Hapus pilihan vendor';
        clearBtn.innerHTML = '&times;';

        const menu = document.createElement('div');
        menu.className = 'wo-vpicker-menu';

        inputWrap.appendChild(input);
        inputWrap.appendChild(clearBtn);

        select.parentNode.insertBefore(wrap, select);
        select.style.display = 'none';
        wrap.appendChild(select);
        wrap.appendChild(inputWrap);
        wrap.appendChild(menu);

        function renderMenu(query) {
            const q = (query || '').trim().toLowerCase();
            const items = parseVendorOptions(select).filter(it => !q || it.search.includes(q));
            if (items.length === 0) {
                menu.innerHTML = '<div class="wo-vpicker-empty">Vendor tidak ditemukan.</div>';
                return;
            }

            const grouped = new Map();
            const pkgItems = items.filter(it => it.inPackage);
            if (pkgItems.length > 0) {
                grouped.set('★ Vendor dalam Paket Ini', pkgItems);
            }
            items.forEach(it => {
                if (!grouped.has(it.category)) grouped.set(it.category, []);
                grouped.get(it.category).push(it);
            });

            const selectedId = String(select.value || '');
            let html = '';
            grouped.forEach((list, groupName) => {
                html += `<div class="wo-vpicker-group">${groupName}</div>`;
                list.forEach(it => {
                    const active = it.id === selectedId ? ' active' : '';
                    html += `<div class="wo-vpicker-item${active}" data-id="${it.id}">` +
                        `<span>${it.name}</span>` +
                        `<span class="wo-vpicker-cat">${it.category}</span>` +
                        `</div>`;
                });
            });
            menu.innerHTML = html;
        }

        input.addEventListener('focus', function () {
            renderMenu('');
            menu.classList.add('open');
            input.select();
        });

        input.addEventListener('input', function () {
            renderMenu(this.value);
            menu.classList.add('open');
        });

        menu.addEventListener('mousedown', function (e) {
            const item = e.target.closest('.wo-vpicker-item');
            if (!item) return;
            e.preventDefault();
            select.value = item.dataset.id;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            syncPickerDisplay(select);
            menu.classList.remove('open');
        });

        clearBtn.addEventListener('click', function () {
            select.value = '';
            select.dispatchEvent(new Event('change', { bubbles: true }));
            syncPickerDisplay(select);
            input.focus();
        });

        input.addEventListener('blur', function () {
            setTimeout(() => {
                menu.classList.remove('open');
                syncPickerDisplay(select);
            }, 150);
        });

        syncPickerDisplay(select);
    }

    function syncPickerDisplay(select) {
        const wrap = select.closest('.wo-vpicker');
        if (!wrap) return;
        const input = wrap.querySelector('.wo-vpicker-input');
        const clearBtn = wrap.querySelector('.wo-vpicker-clear');
        const opt = select.options[select.selectedIndex];
        if (select.value && opt) {
            input.value = (opt.textContent || '').trim();
            if (clearBtn) clearBtn.style.display = 'block';
        } else {
            input.value = '';
            if (clearBtn) clearBtn.style.display = 'none';
        }
    }

    function addExtraSessionFromRow(sourceRow) {
        const vendorList = document.getElementById('vendorList');
        const addVendorBtn = document.getElementById('addVendorBtn');
        if (!vendorList) return;

        // Ambil vendor_id & member_id dari baris sumber (paket atau kustom)
        const srcVendorId = (
            sourceRow.querySelector('input[name="package_vendor_id[]"]')?.value ||
            sourceRow.querySelector('select[name="vendor_id[]"]')?.value ||
            ''
        );
        if (!srcVendorId) {
            alert('Pilih vendor terlebih dahulu sebelum menambah sesi hari lain.');
            return;
        }
        const srcMemberId = (
            sourceRow.querySelector('select[name="package_vendor_member_id[]"]')?.value ||
            sourceRow.querySelector('select[name="vendor_member_id[]"]')?.value ||
            ''
        );
        const srcStartDate = sourceRow.querySelector('select.sched-start-date')?.value || '';

        // Cari apakah ada baris kosong yang belum diisi vendor di #vendorList
        let targetRow = Array.from(vendorList.querySelectorAll('.vendor-item')).find(row => {
            const sel = row.querySelector('select[name="vendor_id[]"]');
            return sel && !sel.value;
        });

        if (!targetRow && addVendorBtn) {
            addVendorBtn.click();
            const allRows = vendorList.querySelectorAll('.vendor-item');
            targetRow = allRows[allRows.length - 1];
        }
        if (!targetRow) return;

        // Pastikan seksi custom vendor terlihat
        const customSection = document.getElementById('customVendorSection');
        if (customSection) customSection.style.display = 'block';

        // Set vendor & PIC pada baris baru
        const targetVendorSelect = targetRow.querySelector('select[name="vendor_id[]"]');
        if (targetVendorSelect) {
            targetVendorSelect.value = srcVendorId;
            syncPickerDisplay(targetVendorSelect);
        }
        const targetMemberSelect = targetRow.querySelector('select[name="vendor_member_id[]"]');
        if (targetMemberSelect && srcMemberId) {
            targetMemberSelect.value = srcMemberId;
        }

        // Majukan hari ke hari berikutnya secara otomatis jika tersedia
        const dates = eventDates().map(fmt);
        if (dates.length > 1) {
            const curIdx = srcStartDate ? dates.indexOf(srcStartDate) : 0;
            const nextDate = dates[Math.min(dates.length - 1, Math.max(0, curIdx) + 1)];
            const targetStart = targetRow.querySelector('select.sched-start-date');
            const targetEnd = targetRow.querySelector('select.sched-end-date');
            if (targetStart) targetStart.value = nextDate;
            if (targetEnd) targetEnd.value = nextDate;
        }

        targetRow.classList.remove('wo-row-flash');
        void targetRow.offsetWidth;
        targetRow.classList.add('wo-row-flash');
        targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function setupDayRowUx(dayRow) {
        const startSelect = dayRow.querySelector('select.sched-start-date');
        const endSelect = dayRow.querySelector('select.sched-end-date');
        if (!startSelect || !endSelect) return;

        // Perjelas label "Hari Mulai" -> "Hari Pelaksanaan"
        const startCol = startSelect.closest('[class*="col-"]');
        const startLabel = startCol && startCol.querySelector('label');
        if (startLabel && !startLabel.dataset.renamed) {
            startLabel.textContent = 'Hari Pelaksanaan';
            startLabel.dataset.renamed = '1';
        }

        const endCol = endSelect.closest('[class*="col-"]');
        if (!endCol) return;

        // Tambah toggle "Lanjut ke hari berikutnya (overnight)" agar admin tidak tak sengaja membuat sesi 24+ jam.
        let toggleCol = dayRow.querySelector('.wo-overnight-toggle-col');
        if (!toggleCol) {
            const innerRow = dayRow.querySelector('.row') || dayRow;
            toggleCol = document.createElement('div');
            toggleCol.className = 'col-md-auto d-flex align-items-end wo-overnight-toggle-col';
            toggleCol.innerHTML = `
                <label class="d-inline-flex align-items-center gap-2 mb-2" style="font-size: 12px; color: #5c4d45; cursor: pointer; user-select: none;">
                    <input type="checkbox" class="form-check-input m-0 wo-overnight-chk">
                    <span>Lanjut ke hari lain</span>
                </label>
            `;
            innerRow.insertBefore(toggleCol, endCol);

            const chk = toggleCol.querySelector('.wo-overnight-chk');
            chk.addEventListener('change', function () {
                if (this.checked) {
                    endCol.style.display = '';
                } else {
                    endCol.style.display = 'none';
                    endSelect.value = startSelect.value;
                }
            });
        }

        const chk = toggleCol.querySelector('.wo-overnight-chk');
        const startVal = startSelect.value || startSelect.dataset.selected || '';
        const endVal = endSelect.value || endSelect.dataset.selected || '';
        const isCrossDay = Boolean(startVal && endVal && endVal > startVal);

        if (chk) {
            if (isCrossDay && !chk.dataset.userTouched) {
                chk.checked = true;
            }
            endCol.style.display = chk.checked ? '' : 'none';
            if (!chk.checked) {
                endSelect.value = startSelect.value;
            }
        }
    }

    function injectCloneSessionButtons() {
        document.querySelectorAll('.schedule-day-row').forEach(dayRow => {
            setupDayRowUx(dayRow);
            if (dayRow.querySelector('.wo-btn-clone-session')) return;
            const innerRow = dayRow.querySelector('.row') || dayRow;
            const col = document.createElement('div');
            col.className = 'col-md-auto d-flex align-items-end ms-md-auto';
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'wo-btn-clone-session';
            btn.innerHTML = '<i class="bi bi-calendar-plus"></i> + Sesi Hari Lain';
            btn.title = 'Duplikasi vendor ini ke sesi hari berikutnya tanpa perlu mencari ulang di dropdown';
            btn.addEventListener('click', function () {
                const itemRow = dayRow.closest('.wo-item-row');
                if (itemRow) addExtraSessionFromRow(itemRow);
            });
            col.appendChild(btn);
            innerRow.appendChild(col);
        });
    }

    function refresh() {
        const list = eventDates();
        const multi = list.length > 1;

        document.querySelectorAll('.schedule-day-row').forEach(row => {
            row.style.display = multi ? '' : 'none';
        });

        document.querySelectorAll('select.sched-start-date, select.sched-end-date').forEach(select => {
            const keep = select.value || select.dataset.selected || '';
            const options = ['<option value="">Otomatis</option>'];
            list.forEach((d, i) => {
                options.push(`<option value="${fmt(d)}">Hari ke-${i + 1} (${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()})</option>`);
            });
            select.innerHTML = options.join('');
            select.value = list.some(d => fmt(d) === keep) ? keep : '';
        });

        const info = document.getElementById('eventDurationInfo');
        if (info) info.textContent = 'Durasi: ' + Math.max(1, list.length) + ' hari';

        const startEl = document.querySelector('input[name="event_date"]');
        const endEl = document.querySelector('input[name="end_date"]');
        if (startEl && endEl) endEl.min = startEl.value || '';

        injectCloneSessionButtons();

        document.querySelectorAll('select[name="vendor_id[]"]').forEach(enhanceVendorSelect);
    }

    document.addEventListener('DOMContentLoaded', function () {
        ['event_date', 'end_date'].forEach(name => {
            const el = document.querySelector(`input[name="${name}"]`);
            if (el) {
                el.addEventListener('change', refresh);
                el.addEventListener('input', refresh);
            }
        });

        const pkgSelect = document.getElementById('packageSelect');
        if (pkgSelect) {
            pkgSelect.addEventListener('change', () => setTimeout(refresh, 0));
        }

        // Saat "Hari Pelaksanaan" dipilih, "Hari Selesai" otomatis ikut sama (kecuali "Lanjut ke hari lain" dicentang).
        document.addEventListener('change', function (event) {
            const target = event.target;
            if (target instanceof HTMLInputElement && target.classList.contains('wo-overnight-chk')) {
                target.dataset.userTouched = '1';
                return;
            }
            if (!(target instanceof HTMLSelectElement) || !target.classList.contains('sched-start-date')) return;

            const row = target.closest('.schedule-day-row');
            const endSelect = row && row.querySelector('select.sched-end-date');
            const chk = row && row.querySelector('.wo-overnight-chk');
            if (endSelect && (!chk || !chk.checked || !endSelect.value || endSelect.value < target.value)) {
                endSelect.value = target.value;
            }
        });

        refresh();
    });

    window.ScheduleDays = { refresh, syncPickerDisplay };
})();
</script>

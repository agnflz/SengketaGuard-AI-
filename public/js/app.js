document.addEventListener('DOMContentLoaded', () => {
    // Helper bersama untuk sanitasi teks & URL dari data/API
    const escapeHtml = (val) =>
        String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');

    const isSafeUrl = (url) => {
        if (!url || typeof url !== 'string') return false;
        const trimmed = url.trim();
        return trimmed.startsWith('/') || /^https?:\/\//i.test(trimmed);
    };

    const getCsrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const apiRequest = async (url, options = {}) => {
        const method = (options.method || 'GET').toUpperCase();
        const isFormData = options.body instanceof FormData;
        const headers = {
            Accept: 'application/json',
            ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
            ...(options.headers || {}),
        };

        if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
            const csrf = getCsrfToken();
            if (csrf && !headers['X-CSRF-TOKEN']) {
                headers['X-CSRF-TOKEN'] = csrf;
            }
        }

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            method,
            headers,
        });

        let payload = null;
        const contentType = response.headers.get('content-type') || '';
        if (contentType.includes('application/json')) {
            payload = await response.json().catch(() => null);
        }

        if (!response.ok) {
            const message = payload?.message || `HTTP ${response.status}`;
            const error = new Error(message);
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    };

    // 1. Legacy mobile drawer (data-sidebar-*)
    const legacyToggle = document.querySelector('[data-sidebar-toggle]');
    const legacySidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');

    const closeLegacySidebar = () => {
        if (!legacySidebar) return;
        legacySidebar.classList.remove('is-open');
        backdrop?.classList.remove('is-visible');
        legacyToggle?.setAttribute('aria-expanded', 'false');
    };

    if (legacyToggle && legacySidebar) {
        legacyToggle.addEventListener('click', () => {
            const isOpen = legacySidebar.classList.toggle('is-open');
            backdrop?.classList.toggle('is-visible', isOpen);
            legacyToggle.setAttribute('aria-expanded', String(isOpen));
        });
    }

    backdrop?.addEventListener('click', closeLegacySidebar);

    // 2. Filter pencarian & status tabel sengketa
    const searchInput = document.querySelector('[data-dispute-search]');
    const statusSelect = document.querySelector('[data-dispute-status]');
    const rows = Array.from(document.querySelectorAll('[data-dispute-row]'));

    const applyDisputeFilters = () => {
        if (!rows.length) return;

        const query = (searchInput?.value || '').trim().toLowerCase();
        const status = (statusSelect?.value || 'all').toLowerCase();

        rows.forEach((row) => {
            const rowText = (row.textContent || '').toLowerCase();
            const rowStatus = (row.dataset.status || '').toLowerCase();

            const matchQuery = !query || rowText.includes(query);
            const matchStatus = status === 'all' || rowStatus === status;

            row.hidden = !(matchQuery && matchStatus);
        });
    };

    searchInput?.addEventListener('input', applyDisputeFilters);
    statusSelect?.addEventListener('change', applyDisputeFilters);

    // 3. Sidebar SengketaGuard (collapse via logo bulat di desktop + drawer mobile)
    const shell = document.querySelector('.app-shell');
    const sidebar = document.getElementById('appSidebar');
    const logoToggle = document.getElementById('sidebarLogoToggle');
    const mobileToggle = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');
    const overlay = document.getElementById('sidebarOverlay');

    if (sidebar && logoToggle) {
        logoToggle.addEventListener('click', () => {
            if (window.innerWidth <= 900) return;
            const isCollapsed = sidebar.classList.toggle('is-collapsed');
            logoToggle.setAttribute('aria-expanded', String(!isCollapsed));
        });
    }

    const openMobileSidebar = () => {
        if (!shell || !sidebar) return;
        sidebar.classList.remove('is-collapsed');
        shell.classList.add('sidebar-open');
        mobileToggle?.setAttribute('aria-expanded', 'true');
    };

    const closeMobileSidebar = () => {
        if (!shell) return;
        shell.classList.remove('sidebar-open');
        mobileToggle?.setAttribute('aria-expanded', 'false');
    };

    mobileToggle?.addEventListener('click', openMobileSidebar);
    closeBtn?.addEventListener('click', closeMobileSidebar);
    overlay?.addEventListener('click', closeMobileSidebar);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeLegacySidebar();
            closeMobileSidebar();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 900) {
            closeMobileSidebar();
        }
    });

    // 4. unggah data & status proses AI
    const dropzone = document.getElementById('csvDropzone');
    const csvInput = document.getElementById('csvFileInput');
    const dropzoneText = document.getElementById('csvDropzoneText');
    const uploadForm = document.getElementById('sgUploadForm');
    const analyzeBtn = document.getElementById('btnAnalyzeAI');

    // untuk update status stepper AI dari luar/backend
    window.setAIProcessStep = (stepNumber, state = 'pending') => {
        const stepEl = document.querySelector(`.sg-step[data-step="${stepNumber}"]`);
        if (!stepEl) return;

        stepEl.classList.remove('is-pending', 'is-active', 'is-done');
        stepEl.classList.add(`is-${state}`);

        const statusText = stepEl.querySelector('.sg-step__status');
        if (statusText) {
            if (state === 'done') statusText.textContent = 'Selesai';
            else if (state === 'active') statusText.textContent = 'Sedang berjalan';
            else statusText.textContent = 'Menunggu';
        }
    };

    const resetAIStepper = () => {
        for (let i = 1; i <= 5; i += 1) {
            window.setAIProcessStep(i, 'pending');
        }
    };

    const renderUploadPdfPreview = (data = {}) => {
        const pdfCard = document.getElementById('uploadPdfPreviewCard');
        const pdfName = document.getElementById('uploadPdfFilename');
        const pdfView = document.getElementById('uploadPdfViewBtn');
        const pdfDownload = document.getElementById('uploadPdfDownloadBtn');

        if (!pdfCard) return;

        const fileName = data.pdf_name || 'Draf_Banding_Shopee.pdf';
        const pdfUrl = data.pdf_url || '#';

        if (pdfName) pdfName.textContent = fileName;
        if (pdfView) pdfView.href = pdfUrl;
        if (pdfDownload) pdfDownload.href = pdfUrl;
        pdfCard.hidden = false;
    };

    const updateDropzoneLabel = (file) => {
        if (!dropzoneText) return;
        dropzoneText.textContent = file
            ? `File dipilih: ${file.name}`
            : 'Seret file CSV / Excel di sini atau klik untuk memilih';

        if (file) {
            window.setAIProcessStep(1, 'done');
            window.setAIProcessStep(2, 'active');
        } else {
            resetAIStepper();
        }
    };

    if (dropzone && csvInput) {
        csvInput.addEventListener('change', () => updateDropzoneLabel(csvInput.files[0]));

        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (e) => {
                e.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            if (e.dataTransfer?.files?.length) {
                csvInput.files = e.dataTransfer.files;
                updateDropzoneLabel(csvInput.files[0]);
            }
        });
    }

    // nama file untuk 3 kotak bukti pendukung
    document.querySelectorAll('.sg-evidence-box input[type="file"]').forEach((input) => {
        input.addEventListener('change', () => {
            const box = input.closest('.sg-evidence-box');
            const label = box?.querySelector('.sg-evidence-box__label');
            if (!box || !label) return;

            const file = input.files[0];
            if (file) {
                label.textContent = file.name;
                box.classList.add('has-file');
            } else {
                label.textContent = label.dataset.default || '';
                box.classList.remove('has-file');
            }
        });
    });

    // alur centang otomatis 
    if (uploadForm && analyzeBtn) {
        uploadForm.addEventListener('submit', (e) => {
            if (uploadForm.dataset.submitting === 'true') return;

            e.preventDefault();
            uploadForm.dataset.submitting = 'true';
            analyzeBtn.disabled = true;

            const sequence = [
                [1, 'done'],
                [2, 'done'],
                [3, 'active'],
            ];
            sequence.forEach(([step, state], idx) => {
                setTimeout(() => window.setAIProcessStep(step, state), idx * 450);
            });

            setTimeout(() => {
                window.setAIProcessStep(3, 'done');
                window.setAIProcessStep(4, 'done');
                window.setAIProcessStep(5, 'active');

                renderUploadPdfPreview({
                    pdf_name: 'Draf_Banding_Shopee_Dummy.pdf',
                    pdf_url: '/samples/Draf_Banding_Shopee_Dummy.pdf',
                });

                uploadForm.dataset.submitting = 'false';
                analyzeBtn.disabled = false;
            }, 1450);
        }); 
    }

    // 5. perlu persetujuan
    const approvalPage = document.getElementById('sgApprovalPage');
    if (approvalPage) {
        const formatIDR = (val) =>
            new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            }).format(Number(val || 0));

        let cases = [];
        try {
            cases = JSON.parse(approvalPage.dataset.cases || '[]');
        } catch (_) {
            cases = [];
        }

        let selectedCode = cases[0]?.code ?? null;
        let searchQuery = '';
        let sortBy = 'deadline_asc';

        const queueListEl = document.getElementById('approvalQueueList');
        const queueEmptyEl = document.getElementById('approvalQueueEmpty');
        const detailContentEl = document.getElementById('approvalDetailContent');
        const detailEmptyEl = document.getElementById('approvalDetailEmpty');

        const syncCounts = () => {
            const count = cases.length;
            const badge = document.getElementById('approvalBadgeCount');
            const summaryPill = document.getElementById('approvalSummaryPill');
            const summaryCount = document.getElementById('approvalSummaryCount');
            const queueCountText = document.getElementById('queueCountText');
            const sidebarText = document.getElementById('sidebarPermissionText');

            if (badge) {
                badge.textContent = String(count);
                badge.hidden = count === 0;
            }
            if (summaryPill) summaryPill.hidden = count === 0;
            if (summaryCount) summaryCount.textContent = String(count);
            if (queueCountText) queueCountText.textContent = String(count);
            if (sidebarText) {
                sidebarText.textContent = count > 0
                    ? `${count} kasus menunggu persetujuan sebelum AI mengirim banding.`
                    : 'Belum ada kasus menunggu persetujuan sebelum AI mengirim banding.';
            }
        };

        const getVisibleCases = () => {
            const filtered = cases.filter((item) => {
                if (!searchQuery) return true;
                const hay = `${item.code} ${item.product} ${item.buyer} ${item.marketplace}`.toLowerCase();
                return hay.includes(searchQuery);
            });

            if (sortBy === 'amount_desc') {
                return filtered.sort((a, b) => (b.amount || 0) - (a.amount || 0));
            }
            if (sortBy === 'newest') {
                return filtered.sort((a, b) => (b.id || 0) - (a.id || 0));
            }
            return filtered.sort((a, b) => (a.deadline_hours ?? 9999) - (b.deadline_hours ?? 9999));
        };

        const renderDetail = (item) => {
            const headingEl = document.getElementById('detailHeading');
            const amountEl = document.getElementById('detailAmount');

            if (!item) {
                if (detailContentEl) detailContentEl.hidden = true;
                if (detailEmptyEl) detailEmptyEl.hidden = false;
                if (headingEl) headingEl.textContent = 'Detail & Kartu Keputusan';
                if (amountEl) amountEl.textContent = '';
                return;
            }

            if (detailContentEl) detailContentEl.hidden = false;
            if (detailEmptyEl) detailEmptyEl.hidden = true;

            const setText = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.textContent = value;
            };

            setText('detailHeading', `Detail & Kartu Keputusan: ${item.code}`);
            setText('detailAmount', formatIDR(item.amount));
            setText('detailCaseTitle', `${item.code} • ${item.product}`);
            setText('detailBuyer', `Pembeli: ${item.buyer}`);
            setText('detailRecommendation', item.recommendation || 'Ajukan Banding');
            setText('detailAnalysis', item.analysis || '');
            setText('detailDisputeValue', formatIDR(item.amount));
            setText('detailDeduction', formatIDR(item.deduction || 0));
            setText('detailPotentialReturn', formatIDR(
                item.potential_return ?? (item.amount || 0) - (item.deduction || 0)
            ));
            setText('detailDeadline', item.deadline_label || '-');
            setText('detailPdfName', `Pratinjau Draf PDF Banding (${item.pdf_name || `Draf_Banding_${item.code}.pdf`})`);

            const safePdfUrl = isSafeUrl(item.pdf_url) ? item.pdf_url : '#';
            const downloadEl = document.getElementById('detailPdfDownload');
            const fullscreenEl = document.getElementById('detailPdfFullscreen');
            if (downloadEl) downloadEl.href = safePdfUrl;
            if (fullscreenEl) fullscreenEl.href = safePdfUrl;
        };

        const renderQueue = () => {
            syncCounts();
            const visible = getVisibleCases();

            if (!queueListEl) return;
            queueListEl.innerHTML = '';

            if (cases.length === 0) {
                if (queueEmptyEl) queueEmptyEl.hidden = false;
                renderDetail(null);
                return;
            }

            if (queueEmptyEl) queueEmptyEl.hidden = true;

            if (!visible.some((c) => c.code === selectedCode)) {
                selectedCode = visible[0]?.code ?? null;
            }

            visible.forEach((item) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `sg-queue-item ${item.code === selectedCode ? 'is-selected' : ''}`;
                btn.innerHTML = `
                    <div class="sg-queue-item__top">${escapeHtml(item.code)} | ${escapeHtml(item.product)}</div>
                    <div class="sg-queue-item__sub">${escapeHtml(item.marketplace || 'Shopee')} ↔ ${escapeHtml(item.buyer)}</div>
                    <div class="sg-queue-item__rec">Rekomendasi AI: ${escapeHtml(item.recommendation || 'Ajukan Banding')}</div>
                    <div class="sg-queue-item__meta">
                        <strong>${formatIDR(item.amount)}</strong> • Tenggat:
                        <span class="sg-queue-item__deadline">▲ ${escapeHtml(item.deadline_short || '-')}</span>
                    </div>
                    <div class="sg-queue-item__status">● Menunggu Persetujuan</div>
                `;
                btn.addEventListener('click', () => {
                    selectedCode = item.code;
                    renderQueue();
                });
                queueListEl.appendChild(btn);
            });

            const activeItem = cases.find((c) => c.code === selectedCode) || null;
            renderDetail(activeItem);
        };

        const resolveSelectedCase = (actionType) => {
            if (!selectedCode) return;
            const notes = document.getElementById('revisionNotes')?.value.trim() || '';

            if (actionType === 'revise') {
                alert(notes
                    ? `Permintaan revisi untuk ${selectedCode} dikirim ke AI: "${notes}"`
                    : `Permintaan revisi draf untuk ${selectedCode} dikirim ke AI.`
                );
                return;
            }

            // setelah disetujui / dibatalkan, hapus dari antrean menunggu persetujuan
            cases = cases.filter((c) => c.code !== selectedCode);
            if (document.getElementById('revisionNotes')) {
                document.getElementById('revisionNotes').value = '';
            }
            renderQueue();
        };

        document.getElementById('approvalSearchInput')?.addEventListener('input', (e) => {
            searchQuery = e.target.value.trim().toLowerCase();
            renderQueue();
        });

        document.getElementById('approvalSortSelect')?.addEventListener('change', (e) => {
            sortBy = e.target.value;
            renderQueue();
        });

        document.getElementById('btnRejectCase')?.addEventListener('click', () => resolveSelectedCase('reject'));
        document.getElementById('btnReviseCase')?.addEventListener('click', () => resolveSelectedCase('revise'));
        document.getElementById('btnApproveCase')?.addEventListener('click', () => resolveSelectedCase('approve'));

        // untuk mengisi kasus dari backend/API
        window.setApprovalCases = (newCases = []) => {
            cases = Array.isArray(newCases) ? newCases : [];
            selectedCode = cases[0]?.code ?? null;
            renderQueue();
        };

        renderQueue();
    }

    // 6. kasus sengketa 
    const disputesPage = document.getElementById('sgDisputesPage');
    if (disputesPage) {
        const formatRp = (num) =>
            'Rp ' + Number(num || 0).toLocaleString('id-ID');

        const formatCompactMillion = (num) => {
            const val = Number(num || 0);
            if (val >= 1000000) {
                const jt = (val / 1000000).toFixed(1).replace('.', ',');
                return `Rp ${jt} jt`;
            }
            return formatRp(val);
        };

        const STATUS_LABELS = {
            pending_approval: 'Perlu Persetujuan',
            awaiting_evidence: 'Menunggu Bukti',
            appeal_sent: 'Banding Dikirim',
            funds_recovered: 'Dana Dipulihkan',
            closed: 'Ditutup',
        };

        const TIMELINE_STEPS = [
            'Diunggah',
            'Analisis AI',
            'Disetujui Owner',
            'Terkirim',
            'Menunggu Hasil',
        ];

        const approvalUrl = disputesPage.dataset.approvalUrl || '/approval';
        const uploadUrl = disputesPage.dataset.uploadUrl || '/upload';
        const archiveUrl = disputesPage.dataset.archiveUrl || '/history';

        let disputeCases = [];
        try {
            disputeCases = JSON.parse(disputesPage.dataset.cases || '[]');
        } catch (_) {
            disputeCases = [];
        }

        let activeFilter = 'all';
        let currentPage = 1;
        const pageSize = 5;
        let modalCaseCode = null;

        const tbody = document.getElementById('disputeTableBody');
        const emptyState = document.getElementById('disputeEmptyState');
        const paginationInfo = document.getElementById('disputePaginationInfo');
        const paginationControls = document.getElementById('disputePaginationControls');

        const modalEl = document.getElementById('disputeDetailModal');
        const closeModalBtn = document.getElementById('closeDisputeModal');

        const renderKpisAndCounts = () => {
            const counts = {
                all: disputeCases.length,
                pending_approval: 0,
                awaiting_evidence: 0,
                appeal_sent: 0,
                funds_recovered: 0,
                closed: 0,
            };

            let recoveredTotal = 0;
            let completedCount = 0;

            disputeCases.forEach((c) => {
                if (counts[c.status] !== undefined) counts[c.status] += 1;
                if (c.status === 'funds_recovered') {
                    recoveredTotal += Number(c.amount || 0);
                    completedCount += 1;
                }
                if (c.status === 'closed') {
                    completedCount += 1;
                }
            });

            const setText = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.textContent = value;
            };

            setText('kpiActiveCases', String(counts.all));
            setText('kpiPendingApproval', String(counts.pending_approval));
            setText('kpiRecoveredFunds', formatCompactMillion(recoveredTotal));
            setText('kpiRecoveredMeta', `Dari ${completedCount} kasus selesai`);

            Object.entries(counts).forEach(([key, val]) => {
                const el = disputesPage.querySelector(`[data-count="${key}"]`);
                if (el) el.textContent = String(val);
            });
        };

        const getActionConfig = (item) => {
            if (item.status === 'pending_approval') {
                return { label: 'Tinjau', cls: 'sg-action-btn--review', type: 'link', href: approvalUrl };
            }
            if (item.status === 'awaiting_evidence') {
                return { label: 'Lengkapi', cls: 'sg-action-btn--complete', type: 'link', href: uploadUrl };
            }
            if (item.status === 'funds_recovered' || item.status === 'closed') {
                return { label: 'Arsip', cls: 'sg-action-btn--archive', type: 'link', href: archiveUrl };
            }
            return { label: 'Detail', cls: 'sg-action-btn--detail', type: 'modal' };
        };

        const openDetailModal = (code) => {
            const item = disputeCases.find((c) => c.code === code);
            if (!item || !modalEl) return;

            modalCaseCode = item.code;

        const titleEl = document.getElementById('modalCaseTitle');
        if (titleEl) titleEl.textContent = `Detail Kasus ${item.code}`;

        const chip = document.getElementById('modalStatusChip');
        if (chip) {
            chip.textContent = STATUS_LABELS[item.status] || item.status_label || item.status;
            const safeStatus = String(item.status || '').replace(/[^a-z0-9_-]/gi, '');
            chip.className = `sg-status-chip${safeStatus ? ` is-${safeStatus}` : ''}`;
        }

        const ticketMetaEl = document.getElementById('modalTicketMeta');
        if (ticketMetaEl) {
        ticketMetaEl.textContent =
            `No. Tiket: ${item.ticket || '-'} • Terkirim: ${item.submitted_at || item.date || '-'}`;
        }

        const stepLimit = Number(item.timeline_step || 4);
        const timelineEl = document.getElementById('modalTimeline');
        if (timelineEl) {
            timelineEl.innerHTML = TIMELINE_STEPS.map((label, idx) => {
                const stepNum = idx + 1;
                let stateClass = '';
                let icon = '•';
                if (stepNum < stepLimit || (item.status === 'funds_recovered' && stepNum === 5)) {
                    stateClass = 'is-done';
                    icon = '✓';
                } else if (stepNum === stepLimit) {
                    stateClass = 'is-active';
                    icon = '◔';
                }
                return `
                    <div class="sg-timeline__step ${stateClass}">
                        <div class="sg-timeline__dot">${icon}</div>
                        <div class="sg-timeline__label">${escapeHtml(label)}</div>
                    </div>
                 `;
            }).join('');
        }

        const summaryEl = document.getElementById('modalSummaryList');
        if (summaryEl) {
            summaryEl.innerHTML = `
                <div>Toko: ${escapeHtml(item.store)}</div>
                <div>Pembeli: ${escapeHtml(item.buyer)}</div>
                <div>Masalah: ${escapeHtml(item.issue)}</div>
                <div>Nilai: ${formatRp(item.amount)}</div>
                <div>Alasan: ${escapeHtml(item.reason || '-')}</div>
            `;
        }

        const pdfNameEl = document.getElementById('modalPdfName');
        if (pdfNameEl) {
            pdfNameEl.textContent = item.pdf_name || `banding-${item.code}-final.pdf`;
        }

        modalEl.hidden = false;
        modalEl.setAttribute('aria-hidden', 'false');
    };

        const closeDetailModal = () => {
            if (!modalEl) return;
            modalEl.hidden = true;
            modalEl.setAttribute('aria-hidden', 'true');
            modalCaseCode = null;
        };

        const renderTable = () => {
            renderKpisAndCounts();

            const filtered = activeFilter === 'all'
                ? disputeCases
                : disputeCases.filter((c) => c.status === activeFilter);

            const totalFiltered = filtered.length;
            const totalPages = Math.max(1, Math.ceil(totalFiltered / pageSize));
            if (currentPage > totalPages) currentPage = totalPages;

            const startIdx = (currentPage - 1) * pageSize;
            const pageItems = filtered.slice(startIdx, startIdx + pageSize);

            tbody.innerHTML = '';
            emptyState.hidden = pageItems.length > 0;

            pageItems.forEach((item) => {
                const tr = document.createElement('tr');
                const action = getActionConfig(item);
                const statusText = STATUS_LABELS[item.status] || item.status_label || item.status;

                const safeHref = isSafeUrl(action.href) ? action.href : '#';
                const actionHtml = action.type === 'link'
                    ? `<a href="${escapeHtml(safeHref)}" class="sg-action-btn ${escapeHtml(action.cls)}">${escapeHtml(action.label)}</a>`
                    : `<button type="button" class="sg-action-btn ${escapeHtml(action.cls)}" data-open-detail="${escapeHtml(item.code)}">${escapeHtml(action.label)}</button>`;

                tr.innerHTML = `
                    <td><strong>${escapeHtml(item.code)}</strong></td>
                    <td>${escapeHtml(item.store)} ↔ ${escapeHtml(item.buyer)}</td>
                    <td>${escapeHtml(item.issue)}</td>
                    <td>${formatRp(item.amount)}</td>
                    <td><span class="sg-status-chip is-${escapeHtml(item.status)}">${escapeHtml(statusText)}</span></td>
                    <td>${escapeHtml(item.date)}</td>
                    <td>${actionHtml}</td>
                `;
                tbody.appendChild(tr);
            });

            const shownStart = totalFiltered === 0 ? 0 : startIdx + 1;
            const shownEnd = startIdx + pageItems.length;
            paginationInfo.textContent = `Menampilkan ${shownStart}–${shownEnd} dari ${totalFiltered} kasus`;

            paginationControls.innerHTML = '';
            for (let p = 1; p <= totalPages; p += 1) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `sg-page-btn ${p === currentPage ? 'is-active' : ''}`;
                btn.textContent = String(p);
                btn.addEventListener('click', () => {
                    currentPage = p;
                    renderTable();
                });
                paginationControls.appendChild(btn);
            }
        };

        disputesPage.querySelectorAll('.sg-filter-pill').forEach((btn) => {
            btn.addEventListener('click', () => {
                disputesPage.querySelectorAll('.sg-filter-pill').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                activeFilter = btn.dataset.filter || 'all';
                currentPage = 1;
                renderTable();
            });
        });

        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-open-detail]');
            if (!btn) return;
            openDetailModal(btn.dataset.openDetail);
        });

        closeModalBtn?.addEventListener('click', closeDetailModal);
        modalEl?.addEventListener('click', (e) => {
            if (e.target === modalEl) closeDetailModal();
        });

        document.getElementById('btnMarkRecovered')?.addEventListener('click', () => {
            if (!modalCaseCode) return;
            disputeCases = disputeCases.map((c) =>
                c.code === modalCaseCode
                    ? { ...c, status: 'funds_recovered', status_label: 'Dana Dipulihkan', timeline_step: 5 }
                    : c
            );
            closeDetailModal();
            renderTable();
        });

        document.getElementById('btnMarkClosed')?.addEventListener('click', () => {
            if (!modalCaseCode) return;
            disputeCases = disputeCases.map((c) =>
                c.code === modalCaseCode
                    ? { ...c, status: 'closed', status_label: 'Ditutup', timeline_step: 5 }
                    : c
            );
            closeDetailModal();
            renderTable();
        });

        document.getElementById('modalViewPdfBtn')?.addEventListener('click', () => {
            alert(`Pratinjau PDF untuk kasus ${modalCaseCode || '-'} dibuka (dummy).`);
        });

        document.getElementById('modalDownloadPdfBtn')?.addEventListener('click', () => {
            alert(`Mengunduh berkas PDF untuk kasus ${modalCaseCode || '-'} (dummy).`);
        });

        renderTable();
    }

    // 7. riwayat & arsip 
    const historyPage = document.getElementById('sgHistoryPage');
    if (historyPage) {
        const formatRp = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

        const STATUS_MAP = {
            funds_recovered: 'Dana Dipulihkan',
            appeal_rejected: 'Banding Ditolak',
            closed: 'Ditutup',
        };

        let archiveCases = [];
        try {
            archiveCases = JSON.parse(historyPage.dataset.cases || '[]');
        } catch (_) {
            archiveCases = [];
        }

        const isPlaceholder = historyPage.dataset.placeholder === '1';

        let activePill = 'all';
        let selectStatus = 'all';
        let searchTerm = '';
        let currentPage = 1;
        const pageSize = 6;

        const tbody = document.getElementById('historyTableBody');
        const emptyState = document.getElementById('historyEmptyState');
        const paginationInfo = document.getElementById('historyPaginationInfo');
        const paginationControls = document.getElementById('historyPaginationControls');

        const exportPopover = document.getElementById('exportMonthPopover');
        const exportBtn = document.getElementById('btnOpenExportPopover');
        const exportMonthInput = document.getElementById('exportMonthInput');
        const exportMonthPreview = document.getElementById('exportMonthPreview');

        const noteModal = document.getElementById('historyNoteModal');
        const closeNoteModal = document.getElementById('closeHistoryNoteModal');

        const EXPORTABLE_STATUSES = new Set(['funds_recovered', 'appeal_rejected']);

        const getCasesForMonthExport = (monthStr) => {
            if (!monthStr) return [];
            return archiveCases.filter((item) => {
                const ym = (item.month || item.closed_month || (item.date || '').slice(0, 7));
                return ym === monthStr && EXPORTABLE_STATUSES.has(item.status);
            });
        };

        const updateExportPreview = () => {
            if (!exportMonthPreview || !exportMonthInput) return;
            const list = getCasesForMonthExport(exportMonthInput.value);
            exportMonthPreview.textContent =
                `${list.length} kasus (Dana Dipulihkan & Banding Ditolak) siap diunduh`;
        };

        const downloadMonthlyCsv = (monthStr, rows) => {
            const headers = [
                'ID Kasus',
                'Toko',
                'Pembeli',
                'Nilai',
                'Status',
                'No. Tiket',
                'Waktu Kirim',
                'Disetujui Oleh',
                'Bulan',
            ];

            const escapeCsv = (val) => `"${String(val ?? '').replace(/"/g, '""')}"`;
            const lines = [
                headers.map(escapeCsv).join(','),
                ...rows.map((r) => [
                    r.code,
                    r.store,
                    r.buyer,
                    r.amount,
                    STATUS_MAP[r.status] || r.status_label || r.status,
                    r.ticket || '-',
                    r.submitted_at || r.date || '-',
                    r.approved_by || '-',
                    monthStr,
                ].map(escapeCsv).join(',')),
            ];

            const blob = new Blob(['\uFEFF' + lines.join('\n')], {
                type: 'text/csv;charset=utf-8;',
            });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `rekap-arsip-${monthStr}.csv`;
            document.body.appendChild(a);
            a.click();
            a.remove();
            URL.revokeObjectURL(url);
        };

        const renderKpisAndCounts = () => {
            const counts = {
                all: archiveCases.length,
                funds_recovered: 0,
                appeal_rejected: 0,
                closed: 0,
            };

            let recoveredAmount = 0;

            archiveCases.forEach((c) => {
                if (counts[c.status] !== undefined) counts[c.status] += 1;
                if (c.status === 'funds_recovered') {
                            recoveredAmount += Number(c.amount || 0);
                }
            });

            Object.entries(counts).forEach(([k, v]) => {
                const el = historyPage.querySelector(`[data-hcount="${k}"]`);
                if (el) el.textContent = String(v);
            });

            if (archiveCases.length === 0 && isPlaceholder) return;

            const setHistoryText = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.textContent = value;
            };

            setHistoryText('kpiTotalArchive', `${counts.all} Kasus`);
            const totalMetaEl = document.getElementById('kpiTotalArchiveMeta');
            if (totalMetaEl) {
                totalMetaEl.textContent = counts.all > 0
                    ? 'Telah selesai & diarsipkan'
                    : 'Menunggu data arsip';
            }
            setHistoryText('kpiArchiveRecovered', formatRp(recoveredAmount));
            setHistoryText(
                'kpiArchiveRecoveredMeta',
                `Berhasil dipulihkan dari ${counts.funds_recovered} kasus`
            );
            setHistoryText(
                'kpiArchiveRejected',
                `${counts.appeal_rejected + counts.closed} Kasus`
            );
        };

        const renderPlaceholderRows = () => {
            if (!tbody || !emptyState || !paginationInfo || !paginationControls) return;
            tbody.innerHTML = '';
            emptyState.hidden = true;

            for (let i = 0; i < 4; i += 1) {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><span class="sg-skel sg-skel--sm"></span></td>
                    <td><span class="sg-skel sg-skel--md"></span></td>
                    <td><span class="sg-skel sg-skel--sm"></span></td>
                    <td><span class="sg-skel sg-skel--pill"></span></td>
                    <td><span class="sg-skel sg-skel--md"></span></td>
                    <td><span class="sg-skel sg-skel--sm"></span></td>
                    <td><span class="sg-skel sg-skel--btn"></span></td>
                `;
                tbody.appendChild(tr);
            }

            paginationInfo.textContent = 'Menampilkan 0 dari 0 kasus';
            paginationControls.innerHTML = '';
        };

        const openNoteModal = (item) => {
            if (!noteModal || !item) return;
            const titleEl = document.getElementById('historyNoteTitle');
            const metaEl = document.getElementById('historyNoteMeta');
            const bodyEl = document.getElementById('historyNoteBody');

            if (titleEl) titleEl.textContent = `Catatan Audit • ${item.code}`;
            if (metaEl) metaEl.textContent =
                `${item.store} ↔ ${item.buyer} • ${item.submitted_at || item.date || '-'}`;
            if (bodyEl) {
                bodyEl.innerHTML = `
                    <div><strong>Status:</strong> ${escapeHtml(STATUS_MAP[item.status] || item.status)}</div>
                    <div><strong>Disetujui/Ditutup Oleh:</strong> ${escapeHtml(item.approved_by || '-')}</div>
                    <div><strong>Catatan:</strong> ${escapeHtml(item.note || item.reason || 'Tidak ada catatan tambahan.')}</div>
                `;
            }

            noteModal.hidden = false;
            noteModal.setAttribute('aria-hidden', 'false');
        };

        const renderHistoryTable = () => {
            if (!tbody || !emptyState || !paginationInfo || !paginationControls) return;
            renderKpisAndCounts();

            if (archiveCases.length === 0 && isPlaceholder) {
                renderPlaceholderRows();
                return;
            }

            const filtered = archiveCases.filter((item) => {
                const matchPill = activePill === 'all' || item.status === activePill;
                const matchSelect = selectStatus === 'all' || item.status === selectStatus;
                const hay = `${item.code || ''} ${item.ticket || ''} ${item.store || ''} ${item.buyer || ''}`.toLowerCase();
                const matchSearch = !searchTerm || hay.includes(searchTerm);
                return matchPill && matchSelect && matchSearch;
            });

            const total = filtered.length;
            const totalPages = Math.max(1, Math.ceil(total / pageSize));
            if (currentPage > totalPages) currentPage = totalPages;

            const start = (currentPage - 1) * pageSize;
            const items = filtered.slice(start, start + pageSize);

            tbody.innerHTML = '';
            emptyState.hidden = items.length > 0;

            items.forEach((item) => {
                const tr = document.createElement('tr');
                const statusLabel = STATUS_MAP[item.status] || item.status_label || item.status;

                const safePdfUrl = isSafeUrl(item.pdf_url) ? item.pdf_url : '';
                const docActionHtml = item.status === 'closed' && !safePdfUrl
                    ? `<button type="button" class="sg-doc-btn" data-open-note="${escapeHtml(item.code)}">📄 Lihat Catatan</button>`
                    : safePdfUrl
                        ? `<a href="${escapeHtml(safePdfUrl)}" target="_blank" rel="noopener" class="sg-doc-btn">📄 Unduh PDF</a>`
                        : `<button type="button" class="sg-doc-btn" data-download-case-pdf="${escapeHtml(item.code)}">📄 Unduh PDF</button>`;

                tr.innerHTML = `
                    <td><strong>${escapeHtml(item.code)}</strong></td>
                    <td>${escapeHtml(item.store)} ↔ ${escapeHtml(item.buyer)}</td>
                    <td>${formatRp(item.amount)}</td>
                    <td><span class="sg-status-chip is-${escapeHtml(item.status)}">${escapeHtml(statusLabel)}</span></td>
                    <td>${escapeHtml(item.ticket || '-')} • ${escapeHtml(item.submitted_at || item.date || '-')}</td>
                    <td>${escapeHtml(item.approved_by || '-')}</td>
                    <td>${docActionHtml}</td>
                `;

                tbody.appendChild(tr);
            });

            const shownStart = total === 0 ? 0 : start + 1;
            const shownEnd = start + items.length;
            paginationInfo.textContent = `Menampilkan ${shownStart}–${shownEnd} dari ${total} kasus`;

            paginationControls.innerHTML = '';
            for (let p = 1; p <= totalPages; p += 1) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `sg-page-btn ${p === currentPage ? 'is-active' : ''}`;
                btn.textContent = String(p);
                btn.addEventListener('click', () => {
                    currentPage = p;
                    renderHistoryTable();
                });
                paginationControls.appendChild(btn);
            }
        };

        // search & select
        historyPage.querySelectorAll('.sg-history-pill').forEach((btn) => {
            btn.addEventListener('click', () => {
                historyPage.querySelectorAll('.sg-history-pill').forEach((b) => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                activePill = btn.dataset.filter || 'all';
                selectStatus = activePill;
                const sel = document.getElementById('historyStatusSelect');
                if (sel) sel.value = activePill;
                currentPage = 1;
                renderHistoryTable();
            });
        });

        document.getElementById('historyStatusSelect')?.addEventListener('change', (e) => {
            selectStatus = e.target.value || 'all';
            activePill = selectStatus;
            historyPage.querySelectorAll('.sg-history-pill').forEach((b) => {
                b.classList.toggle('is-active', b.dataset.filter === activePill);
            });
            currentPage = 1;
            renderHistoryTable();
        });

        document.getElementById('historySearchInput')?.addEventListener('input', (e) => {
            searchTerm = e.target.value.trim().toLowerCase();
            currentPage = 1;
            renderHistoryTable();
        });

        // ekspor rekap bulanan
        exportBtn?.addEventListener('click', () => {
            if (!exportPopover) return;
            const willOpen = exportPopover.hidden;
            exportPopover.hidden = !willOpen;
            exportBtn.setAttribute('aria-expanded', String(willOpen));
            if (willOpen) updateExportPreview();
        });

        exportMonthInput?.addEventListener('change', updateExportPreview);

        document.getElementById('btnCancelExport')?.addEventListener('click', () => {
            if (!exportPopover || !exportBtn) return;
            exportPopover.hidden = true;
            exportBtn.setAttribute('aria-expanded', 'false');
        });

        document.getElementById('btnConfirmExport')?.addEventListener('click', () => {
            const monthStr = exportMonthInput?.value || '2026-12';
            const rows = getCasesForMonthExport(monthStr);
            if (!rows.length) {
                alert(`Tidak ada kasus Dana Dipulihkan atau Banding Ditolak pada bulan ${monthStr}.`);
                return;
            }
            downloadMonthlyCsv(monthStr, rows);
            if (exportPopover && exportBtn) {
                exportPopover.hidden = true;
                exportBtn.setAttribute('aria-expanded', 'false');
            }
        });

        // dokumen per baris
        tbody?.addEventListener('click', (e) => {
            const noteBtn = e.target.closest('[data-open-note]');
            if (noteBtn) {
                const item = archiveCases.find((c) => c.code === noteBtn.dataset.openNote);
                openNoteModal(item);
                return;
            }

            const pdfBtn = e.target.closest('[data-download-case-pdf]');
            if (pdfBtn) {
                const item = archiveCases.find((c) => c.code === pdfBtn.dataset.downloadCasePdf);
                if (!item) return;
                const summary = [
                    `AUDIT TRAIL SENGKETAGUARD AI`,
                    `ID Kasus: ${item.code}`,
                    `Toko: ${item.store} <-> Pembeli: ${item.buyer}`,
                    `Nilai: ${formatRp(item.amount)}`,
                    `Status: ${STATUS_MAP[item.status] || item.status}`,
                    `No. Tiket & Waktu: ${item.ticket || '-'} | ${item.submitted_at || item.date || '-'}`,
                    `Disetujui Oleh: ${item.approved_by || '-'}`,
                    `Catatan: ${item.note || item.reason || '-'}`,
                ].join('\n');
                const blob = new Blob([summary], { type: 'text/plain;charset=utf-8' });
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `audit-${item.code}.txt`;
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);
            }
        });

        closeNoteModal?.addEventListener('click', () => {
            if (!noteModal) return;
            noteModal.hidden = true;
            noteModal.setAttribute('aria-hidden', 'true');
        });

        noteModal?.addEventListener('click', (e) => {
            if (e.target === noteModal) {
                noteModal.hidden = true;
                noteModal.setAttribute('aria-hidden', 'true');
            }
        });

        // jika data arsip dikirim dari backend/API
        window.setArchiveCases = (newCases = []) => {
            archiveCases = Array.isArray(newCases) ? newCases : [];
            currentPage = 1;
            renderHistoryTable();
        };

        renderHistoryTable();
    }

    // 8. dasbor — peringatan tenggat waktu 
    const dashboardPage = document.getElementById('sgDashboardPage');
    if (dashboardPage) {
        const listEl = document.getElementById('dashboardDeadlineList');
        const emptyEl = document.getElementById('dashboardDeadlineEmpty');
        const approvalUrl = dashboardPage.dataset.approvalUrl || '/approval';

        const formatIDR = (val) =>
            new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0,
            }).format(Number(val || 0));

        let rawCases = [];
        try {
            rawCases = JSON.parse(dashboardPage.dataset.cases || dashboardPage.dataset.deadlineCases || '[]');
        } catch (_) {
            rawCases = [];
        }

        const renderDeadlines = (cases = []) => {
            if (!listEl || !emptyEl) return;

            const allCases = Array.isArray(cases) ? cases : [];
            const pendingCases = allCases
                .filter((item) => item && item.status === 'pending_approval')
                .sort((a, b) => (a.deadline_hours ?? 9999) - (b.deadline_hours ?? 9999));

            const recoveredTotal = allCases
                .filter((item) => item && item.status === 'funds_recovered')
                .reduce((sum, item) => sum + Number(item.amount || 0), 0);

            const activeTextEl = document.getElementById('dashActiveCasesText');
            const pendingTextEl = document.getElementById('dashPendingApprovalText');
            const recoveredTextEl = document.getElementById('dashRecoveredFundsText');

            if (allCases.length > 0) {
                if (activeTextEl) activeTextEl.textContent = `${allCases.length} Kasus`;
                if (pendingTextEl) pendingTextEl.textContent = `${pendingCases.length} Kasus`;
                if (recoveredTextEl) recoveredTextEl.textContent = formatIDR(recoveredTotal);
            }

            listEl.innerHTML = '';

            if (pendingCases.length === 0) {
                emptyEl.hidden = false;
                return;
            }

            emptyEl.hidden = true;

            pendingCases.forEach((item) => {
                const card = document.createElement('a');
                card.href = `${approvalUrl}?case=${encodeURIComponent(item.code || '')}`;
                card.className = 'sg-deadline-item';
                card.innerHTML = `
                    <div class="sg-deadline-item__code">${escapeHtml(item.code || 'Kasus')}</div>
                    <div class="sg-deadline-item__meta">
                        ${escapeHtml(item.product || '-')} • ${escapeHtml(item.deadline_short || 'Menunggu keputusan')}
                    </div>
                `;
                listEl.appendChild(card);
            }); 
        };

        // agar bisa di-update dari backend/API atau setelah upload
        window.setDashboardDeadlineCases = (newCases = []) => {
            rawCases = Array.isArray(newCases) ? newCases : [];
            renderDeadlines(rawCases);
        };

        renderDeadlines(rawCases);
    }

    // 9. simulasi shopee 
    const simPage = document.getElementById('sgSimulationPage');
    if (simPage) {
        const listEl = document.getElementById('simTicketList');
        const emptyEl = document.getElementById('simEmptyState');
        const ticketCountEl = document.getElementById('simTicketCount');
        const pdfCountEl = document.getElementById('simPdfCount');
        const logEl = document.getElementById('simRealtimeLog');
        const endpointPath = simPage.dataset.endpointPath || '/api/mock-shopee/dispute';
        const endpointUrl = simPage.dataset.endpointUrl || endpointPath;

        const formatRp = (num) => 'Rp ' + Number(num || 0).toLocaleString('id-ID');

        const formatTimeNow = () => {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            return `${hh}:${mm}:${ss}`;
        };

        let tickets = [];
        try {
            tickets = JSON.parse(simPage.dataset.tickets || '[]');
        } catch (_) {
            tickets = [];
        }

        const normalizeTicket = (item, idx = 0) => {
            const caseCode = item.case_code || item.code || `SG-${2041 + idx}`;
            const ticketCode = item.ticket_code || item.ticket || `SHP-DEMO-${2041 + idx}`;
            const actionType = item.action_type === 'refund_confirmation'
                ? 'Konfirmasi Refund'
                : (item.action_label || 'Dispute / Banding');

            return {
                ticket_code: ticketCode,
                case_code: caseCode,
                action_label: actionType,
                issue: item.issue || 'Sengketa transaksi',
                store: item.store || '-',
                buyer: item.buyer || '-',
                reason: item.reason || item.analysis || '-',
                amount: Number(item.amount || 0),
                received_at: item.received_at || item.submitted_at || '-',
                pdf_url: item.pdf_url || '',
                pdf_name: item.pdf_name || `Surat_Banding_${caseCode}.pdf`,
            };
        };

        const renderSimulation = () => {
            const normalized = (Array.isArray(tickets) ? tickets : []).map(normalizeTicket);
            const pdfCount = normalized.filter((t) => Boolean(t.pdf_url || t.pdf_name)).length;

            if (ticketCountEl) ticketCountEl.textContent = `${normalized.length} Tiket`;
            if (pdfCountEl) pdfCountEl.textContent = `${pdfCount} Dokumen`;

            if (!listEl || !emptyEl) return;
            listEl.innerHTML = '';

            if (normalized.length === 0) {
                emptyEl.hidden = false;
                return;
            }

            emptyEl.hidden = true;

            normalized.forEach((t) => {
                const card = document.createElement('article');
                card.className = 'sg-sim-ticket';

                const safePdf = isSafeUrl(t.pdf_url) ? t.pdf_url : '';
                const pdfButtonHtml = safePdf
                    ? `<a href="${escapeHtml(safePdf)}" target="_blank" rel="noopener" class="sg-sim-ticket__pdf-btn">📄 Buka Lampiran PDF</a>`
                    : `<button type="button" class="sg-sim-ticket__pdf-btn" data-open-sim-pdf="${escapeHtml(t.case_code)}">📄 Buka Lampiran PDF</button>`;

                card.innerHTML = `
                    <div class="sg-sim-ticket__left">
                        <div class="sg-sim-ticket__top">
                            <span class="sg-sim-ticket__code">${escapeHtml(t.ticket_code)}</span>
                            <span class="sg-sim-ticket__badge">${escapeHtml(t.action_label)}</span>
                        </div>
                        <div class="sg-sim-ticket__info">
                            ${escapeHtml(t.issue)} • Toko: ${escapeHtml(t.store)} ↔ Pembeli: ${escapeHtml(t.buyer)}
                        </div>
                        <div class="sg-sim-ticket__reason-label">Alasan Banding (Kasus ${escapeHtml(t.case_code)})</div>
                        <div class="sg-sim-ticket__reason">${escapeHtml(t.reason)}</div>
                    </div>
                    <div class="sg-sim-ticket__right">
                        <div class="sg-sim-ticket__amount">${formatRp(t.amount)}</div>
                        <div class="sg-sim-ticket__status-row">
                            <span class="sg-sim-ticket__received">Diterima</span>
                            <span class="sg-sim-ticket__time">${escapeHtml(t.received_at)}</span>
                        </div>
                        ${pdfButtonHtml}
                    </div>
                `;
                listEl.appendChild(card);
            });
        };

        // reset demo
        document.getElementById('btnResetSimDemo')?.addEventListener('click', () => {
            tickets = [];
            renderSimulation();
            if (logEl) {
                logEl.textContent = `Log Simulasi Real-Time: [${formatTimeNow()}] Demo direset. Kotak masuk kosong (0 tiket).`;
            }
        });

        // salin endpoint
        const copyBtn = document.getElementById('btnCopyEndpoint');
        copyBtn?.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(endpointUrl);
                const prev = copyBtn.textContent;
                copyBtn.textContent = 'Tersalin!';
                setTimeout(() => {
                    copyBtn.textContent = prev;
                }, 1500);
            } catch (_) {
                prompt('Salin URL Endpoint Mock API:', endpointUrl);
            }
        });

        // buka/unduh ringkasan PDF saat belum ada file URL asli
        listEl?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-open-sim-pdf]');
            if (!btn) return;
            const caseCode = btn.dataset.openSimPdf;
            const item = tickets.find((t) => (t.case_code || t.code) === caseCode);
            if (!item) return;

            const content = [
                'LAMPIRAN SURAT BANDING — SIMULASI SHOPEE',
                `Nomor Tiket: ${item.ticket_code || item.ticket || '-'}`,
                `Kasus: ${item.case_code || item.code || '-'}`,
                `Toko <-> Pembeli: ${item.store || '-'} <-> ${item.buyer || '-'}`,
                `Nominal: ${formatRp(item.amount)}`,
                `Alasan: ${item.reason || item.analysis || '-'}`,
            ].join('\n');

            const blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            window.open(url, '_blank', 'noopener');
            setTimeout(() => URL.revokeObjectURL(url), 5000);
        });

        // untuk integrasi backend / Mock API
        window.setSimulationTickets = (newTickets = []) => {
            tickets = Array.isArray(newTickets) ? newTickets : [];
            renderSimulation();
            if (logEl) {
                logEl.textContent = `Log Simulasi Real-Time: [${formatTimeNow()}] Synced ${tickets.length} tiket dari ${endpointPath}.`;
            }
        };

        window.pushSimulationTicket = (ticket) => {
            if (!ticket) return;
            const normalized = normalizeTicket(ticket, tickets.length);
            tickets = [normalized, ...tickets];
            renderSimulation();
            if (logEl) {
                logEl.textContent = `Log Simulasi Real-Time: [${formatTimeNow()}] Webhook received POST ${endpointPath} for ${normalized.case_code} -> ${normalized.ticket_code}.`;
            }
        };

        renderSimulation(); 
    }

});

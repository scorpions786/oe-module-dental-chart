(function () {
    'use strict';

    const app = document.getElementById('dental-chart-app');
    if (!app) {
        return;
    }

    const statusColors = JSON.parse(app.dataset.statusColors || '{}');
    const stateInput = document.getElementById('teeth_json');
    const selectedLabel = document.getElementById('selected-tooth-label');
    const statusSelect = document.getElementById('tooth-status-select');
    const noteInput = document.getElementById('tooth-note-input');
    const applyBtn = document.getElementById('btn-apply-tooth');
    const clearBtn = document.getElementById('btn-clear-tooth');
    const summaryBody = document.getElementById('findings-summary-body');

    let state = {};
    try {
        state = JSON.parse(stateInput ? stateInput.value || '{}' : '{}') || {};
    } catch (_e) {
        state = {};
    }

    let selectedTooth = null;

    function renderSvgAndSummary() {
        document.querySelectorAll('.tooth-group').forEach(function (group) {
            const code = group.dataset.tooth || '';
            const entry = state[code];
            const status = (entry && entry.status) ? entry.status : 'healthy';
            const shape = group.querySelector('.tooth-shape');
            if (shape) {
                shape.setAttribute('fill', statusColors[status] || '#ffffff');
            }
            group.classList.toggle('selected', code === selectedTooth);
        });

        if (stateInput) {
            stateInput.value = JSON.stringify(state);
        }

        if (!summaryBody) {
            return;
        }
        summaryBody.innerHTML = '';
        const codes = Object.keys(state).sort();
        if (codes.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 3;
            td.className = 'text-muted text-center';
            td.textContent = app.dataset.msgEmpty || 'No tooth findings recorded.';
            tr.appendChild(td);
            summaryBody.appendChild(tr);
            return;
        }

        codes.forEach(function (code) {
            const tr = document.createElement('tr');
            const tdTooth = document.createElement('td');
            const tdStatus = document.createElement('td');
            const tdNote = document.createElement('td');
            tdTooth.textContent = code;
            tdStatus.textContent = state[code].status || 'healthy';
            tdNote.textContent = state[code].note || '';
            tr.appendChild(tdTooth);
            tr.appendChild(tdStatus);
            tr.appendChild(tdNote);
            summaryBody.appendChild(tr);
        });
    }

    function selectTooth(code) {
        selectedTooth = code;
        if (selectedLabel) {
            selectedLabel.textContent = code;
        }
        const entry = state[code] || { status: 'healthy', note: '' };
        if (statusSelect) {
            statusSelect.value = entry.status || 'healthy';
        }
        if (noteInput) {
            noteInput.value = entry.note || '';
        }
        renderSvgAndSummary();
    }

    document.querySelectorAll('.tooth-group').forEach(function (group) {
        group.addEventListener('click', function () {
            selectTooth(group.dataset.tooth || '');
        });
    });

    if (applyBtn) {
        applyBtn.addEventListener('click', function () {
            if (!selectedTooth) {
                return;
            }
            const status = statusSelect ? statusSelect.value : 'healthy';
            const note = noteInput ? noteInput.value.trim() : '';
            if (status === 'healthy' && note === '') {
                delete state[selectedTooth];
            } else {
                state[selectedTooth] = { status: status, note: note };
            }
            renderSvgAndSummary();
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            if (!selectedTooth) {
                return;
            }
            delete state[selectedTooth];
            if (statusSelect) {
                statusSelect.value = 'healthy';
            }
            if (noteInput) {
                noteInput.value = '';
            }
            renderSvgAndSummary();
        });
    }

    document.querySelectorAll('.btn-load-chart').forEach(function (btn) {
        btn.addEventListener('click', function () {
            try {
                state = JSON.parse(btn.dataset.teeth || '{}') || {};
            } catch (_e) {
                state = {};
            }
            const idInput = document.getElementById('chart_id');
            const dateInput = document.getElementById('chart_date');
            const notesInput = document.getElementById('general_notes');
            if (idInput) {
                idInput.value = btn.dataset.id || '0';
            }
            if (dateInput) {
                dateInput.value = btn.dataset.date || '';
            }
            if (notesInput) {
                notesInput.value = btn.dataset.notes || '';
            }
            renderSvgAndSummary();
        });
    });

    renderSvgAndSummary();
})();

/**
 * Printable Khmer attendance report (opens browser print dialog where
 * "Save as PDF" produces a downloadable PDF). Mirrors the legacy report.
 */

const CONFIG = {
    UNIVERSITY_NAME: 'NPIC',
    EVENING_SCHEDULE: 'Mon–Fri 5:30 PM – 8:30 PM',
};

const TITLE = 'របាយការណ៍វត្តមានសិស្ស';
const DEFAULT_EVENING_SCHEDULE = 'Mon–Fri 5:30 PM – 8:30 PM';
const ROWS_PER_PAGE = 15;
const KHMER_COLLATOR = new Intl.Collator('km', { sensitivity: 'base', numeric: true });
const LATIN_COLLATOR = new Intl.Collator('en', { sensitivity: 'base', numeric: true });

function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

const STYLES = `
  @import url('https://fonts.googleapis.com/css2?family=Battambang:wght@400;700&family=Noto+Sans+Khmer:wght@400;500;700&display=swap');

  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; }
  body {
    font-family: 'Khmer OS Battambang', 'Battambang', 'Noto Sans Khmer', 'Khmer UI', 'Leelawadee UI', 'Segoe UI', Tahoma, sans-serif;
    color: #111827; background: #f3f5f9;
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }

  .toolbar {
    position: sticky; top: 0; z-index: 9;
    display: flex; align-items: center; justify-content: center; gap: 14px;
    padding: 12px; background: #eef2f8; border-bottom: 1px solid #d7deeb;
  }
  .toolbar button {
    font-family: inherit; font-size: 14px; font-weight: 700; padding: 10px 18px;
    border-radius: 8px; border: 1px solid #1e3a5f; background: #1e3a5f; color: #fff; cursor: pointer;
  }
  .toolbar .ghost { background: #fff; color: #1e3a5f; }
  .toolbar .hint { font-size: 12.5px; color: #475569; }

  .sheet {
    width: 186mm; max-width: 100%; margin: 18px auto 26px;
    padding: 12mm 12mm 14mm; background: #fff;
    box-shadow: 0 2px 14px rgba(15, 23, 42, .1);
  }
  .sheet + .sheet { margin-top: 12px; }

  .rpt-title {
    margin: 0 0 4px; font-size: 20px; line-height: 1.45; font-weight: 700; color: #111827;
  }
  .rpt-title .rpt-sched { font-weight: 700; }
  .rpt-sub {
    margin: 0 0 8px; font-size: 14px; line-height: 1.6; color: #374151;
  }
  .rpt-sub b { color: #111827; font-weight: 700; }
  .rpt-sub .sep { color: #9ca3af; padding: 0 7px; }

  .rpt-meta {
    display: flex; align-items: baseline; justify-content: space-between; gap: 20px;
    font-size: 13.5px; line-height: 1.6; color: #4b5563;
  }
  .rpt-meta b { color: #111827; font-weight: 700; }
  .rpt-summary { text-align: right; white-space: nowrap; }
  .rpt-summary .sep { color: #9ca3af; padding: 0 7px; }

  .rpt-rule { border: 0; border-top: 1.6px solid #374151; margin: 10px 0 12px; }

  table.rpt-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
  table.rpt-table thead { display: table-header-group; }
  table.rpt-table th,
  table.rpt-table td { border: 1px solid #cfd5e2; vertical-align: middle; }
  table.rpt-table th {
    background: #eef0f7; color: #111827; font-size: 13px; font-weight: 700;
    padding: 11px 10px; text-align: left; line-height: 1.5;
  }
  table.rpt-table td {
    padding: 8px 10px; font-size: 12.8px; line-height: 1.6;
    height: 36px; background: #fff; word-break: break-word;
  }
  table.rpt-table .c { text-align: center; }
  table.rpt-table td.name { font-weight: 600; }
  table.rpt-table .name-kh {
    display: block; font-family: 'Khmer OS Battambang', 'Battambang', 'Noto Sans Khmer', 'Khmer UI', 'Leelawadee UI', sans-serif;
    font-size: 13px; font-weight: 700; line-height: 1.7;
  }
  table.rpt-table .name-en {
    display: block; font-family: 'Inter', 'Segoe UI', Tahoma, sans-serif;
    font-size: 11px; font-weight: 500; color: #4b5563; line-height: 1.35;
  }
  table.rpt-table td.status { font-weight: 700; }
  table.rpt-table tr { page-break-inside: avoid; }

  @media print {
    body { background: #fff; }
    .toolbar { display: none !important; }
    .sheet { width: auto; margin: 0; padding: 12mm 12mm 14mm; box-shadow: none; }
    .sheet + .sheet { page-break-before: always; break-before: page; margin-top: 0; }
  }
`;

function isEvening(session) {
    return /evening/i.test(String(session || ''));
}

function scheduleFor(session) {
    const s = String(session || '').trim();
    if (isEvening(s)) return CONFIG.EVENING_SCHEDULE || DEFAULT_EVENING_SCHEDULE;
    if (!s || /^regular$/i.test(s)) return '';
    return s;
}

function statusLabel(status, lateMinutes) {
    switch (String(status || '').toLowerCase()) {
        case 'present': return 'Check-In';
        case 'late': {
            const mins = Number(lateMinutes) || 0;
            return mins > 0 ? 'Late (' + mins + ' min)' : 'Late';
        }
        case 'absent': return 'Absent';
        case 'excused': return 'Excused';
        default: return '-';
    }
}

function formatTime(value) {
    if (!value) return '-';
    const p = (n) => String(n).padStart(2, '0');
    const m = String(value).match(/^(\d{1,2}):(\d{2})(?::(\d{2}))?/);
    if (m) return p(m[1]) + ':' + p(m[2]) + ':' + p(m[3] || '00');
    const d = new Date(value);
    if (!isNaN(d.getTime())) {
        return p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    }
    return '-';
}

function isoDate(value) {
    if (!value) return '';
    const m = String(value).match(/^(\d{4}-\d{2}-\d{2})/);
    return m ? m[1] : String(value);
}

function isAttended(status) {
    return /^(present|late)$/i.test(String(status || ''));
}

function sortStudents(students) {
    return students.slice().sort((a, b) => {
        const khmerA = String(a.fullNameKh || '').trim();
        const khmerB = String(b.fullNameKh || '').trim();
        if (khmerA && khmerB) {
            const byKhmer = KHMER_COLLATOR.compare(khmerA, khmerB);
            if (byKhmer !== 0) return byKhmer;
        }

        const byEnglish = LATIN_COLLATOR.compare(
            String(a.fullName || '').trim(),
            String(b.fullName || '').trim()
        );
        if (byEnglish !== 0) return byEnglish;

        return LATIN_COLLATOR.compare(
            String(a.studentCode || '').trim(),
            String(b.studentCode || '').trim()
        );
    });
}

function nameCell(student) {
    const khmerName = escapeHtml(student.fullNameKh || '');
    const englishName = escapeHtml(student.fullName || '');
    if (khmerName) {
        return `<span class="name-kh">${khmerName}</span><span class="name-en">${englishName}</span>`;
    }
    return englishName;
}

function tableRows(students, startIndex = 0) {
    return students.map((s, i) => `
    <tr>
      <td class="c">${startIndex + i + 1}</td>
      <td class="name">${nameCell(s)}</td>
      <td>${escapeHtml(s.studentCode || '-')}</td>
      <td class="c">${escapeHtml(isAttended(s.status) ? formatTime(s.checkInAt) : '-')}</td>
      <td class="c">${escapeHtml(formatTime(s.checkOutAt))}</td>
      <td class="status">${escapeHtml(statusLabel(s.status, s.lateMinutes))}</td>
    </tr>`).join('');
}

function renderTable(students, startIndex = 0) {
    return `<table class="rpt-table">
      <colgroup>
        <col style="width:6%"><col style="width:27%"><col style="width:19%">
        <col style="width:16%"><col style="width:16%"><col style="width:16%">
      </colgroup>
      <thead>
        <tr>
          <th class="c">#</th>
          <th>ឈ្មោះសិស្ស</th>
          <th>លេខសម្គាល់</th>
          <th class="c">ម៉ោងចូល</th>
          <th class="c">ម៉ោងចេញ</th>
          <th>ស្ថានភាព</th>
        </tr>
      </thead>
      <tbody>${tableRows(students, startIndex)}</tbody>
    </table>`;
}

function summaryOf(students) {
    const attended = students.filter((s) => isAttended(s.status)).length;
    const checkedOut = students.filter((s) => !!s.checkOutAt).length;
    return { total: students.length, in: attended, out: checkedOut };
}

function renderSheet(opts, index = 0) {
    const students = sortStudents(opts.students || []);
    const schedule = opts.schedule === undefined ? scheduleFor(opts.session) : opts.schedule;
    const summary = summaryOf(students);
    const isFirstSheet = index === 0;

    const subParts = [];
    if (opts.major) subParts.push(`<span>ជំនាញ:</span> <b>${escapeHtml(opts.major)}</b>`);
    if (opts.yearLabel) subParts.push(`<span>ជំនាន់:</span> <b>${escapeHtml(opts.yearLabel)}</b>`);
    if (opts.className) subParts.push(`<span>ថ្នាក់:</span> <b>${escapeHtml(opts.className)}</b>`);
    if (opts.subjectName) subParts.push(`<span>មុខវិជ្ជា:</span> <b>${escapeHtml(opts.subjectName)}</b>`);

    const heading = isFirstSheet
        ? `
    <h1 class="rpt-title">${escapeHtml(TITLE)}${schedule ? ` <span class="rpt-sched">(${escapeHtml(schedule)})</span>` : ''}</h1>
    ${subParts.length ? `<div class="rpt-sub">${subParts.join('<span class="sep">|</span>')}</div>` : ''}`
        : '';

    const pages = [];
    for (let start = 0; start < students.length; start += ROWS_PER_PAGE) {
        pages.push({ students: students.slice(start, start + ROWS_PER_PAGE), start });
    }
    if (!pages.length) pages.push({ students: [], start: 0 });

    return pages.map((page, pageIndex) => {
        const isFirstPage = pageIndex === 0;
        const meta = isFirstPage
            ? `
    <div class="rpt-meta">
      <div class="rpt-date"><span>កាលបរិច្ឆេទ:</span> <b>${escapeHtml(isoDate(opts.date))}</b></div>
      <div class="rpt-summary">សរុប <b>${summary.total}</b> នាក់ <span class="sep">|</span> ចូល <b>${summary.in}</b> <span class="sep">|</span> ចេញ <b>${summary.out}</b></div>
    </div>
    <hr class="rpt-rule">`
            : '';

        return `
  <section class="sheet${pageIndex > 0 ? ' sheet-continued' : ''}">
    ${isFirstPage ? heading : ''}
    ${meta}
    ${renderTable(page.students, page.start)}
  </section>`;
    }).join('');
}

function documentHtml(sheets, title) {
    return `<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${escapeHtml(title + ' — ' + (CONFIG.UNIVERSITY_NAME || 'NPIC'))}</title>
<style>${STYLES}</style>
</head>
<body>
  <div class="toolbar">
    <button onclick="window.print()">Save as PDF / Print</button>
    <button class="ghost" onclick="window.close()">Close</button>
    <span class="hint">In the print dialog choose the destination <strong>“Save as PDF”</strong>.</span>
  </div>
  ${sheets.map(renderSheet).join('')}
</body>
</html>`;
}

function printWhenReady(win) {
    const run = () => setTimeout(() => {
        try { win.focus(); win.print(); } catch (e) { /* ignore */ }
    }, 150);

    const fonts = win && win.document && win.document.fonts;
    if (fonts && fonts.ready && typeof fonts.ready.then === 'function') {
        Promise.race([
            fonts.ready,
            new Promise((resolve) => setTimeout(resolve, 2000)),
        ]).then(run, run);
    } else {
        setTimeout(run, 500);
    }
}

function printViaIframe(html) {
    const iframe = document.createElement('iframe');
    iframe.setAttribute('aria-hidden', 'true');
    iframe.style.position = 'fixed';
    iframe.style.right = '0';
    iframe.style.bottom = '0';
    iframe.style.width = '0';
    iframe.style.height = '0';
    iframe.style.border = '0';
    document.body.appendChild(iframe);
    const doc = iframe.contentWindow ? iframe.contentWindow.document : iframe.contentDocument;
    doc.open();
    doc.write(html);
    doc.close();
    printWhenReady(iframe.contentWindow);
    setTimeout(() => iframe.remove(), 120000);
}

function openDocument(html) {
    // Print from a hidden iframe so no pop-up tab (about:blank) is opened.
    printViaIframe(html);
}

/**
 * Print the attendance sheet for one class/subject session.
 * opts: { faculty, major, yearLabel, className, subjectName, date, session, schedule, students[] }
 */
export function printAttendanceReport(opts) {
    const students = (opts.students || []).map((s) => ({
        fullName: s.fullName || s.full_name || '',
        fullNameKh: s.fullNameKh || s.full_name_kh || '',
        studentCode: s.studentCode || s.student_code || '',
        status: s.status,
        checkInAt: s.checkInAt || s.check_in_at || '',
        checkOutAt: s.checkOutAt || s.check_out_at || '',
        lateMinutes: Number(s.lateMinutes ?? s.late_minutes) || 0,
    }));
    openDocument(documentHtml([{
        title: TITLE,
        faculty: opts.faculty,
        major: opts.major,
        yearLabel: opts.yearLabel,
        className: opts.className,
        subjectName: opts.subjectName,
        date: opts.date,
        session: opts.session,
        schedule: opts.schedule,
        students,
    }], TITLE));
}

/**
 * Print attendance sheets from history records. Records are grouped by
 * class + subject + date + session so each sheet is one real attendance list.
 * opts: { records[], assignments[], faculty, major }
 */
export function printRecordsReport(opts) {
    const records = opts.records || [];
    if (!records.length) return;

    const order = [];
    const groups = new Map();

    records.forEach((r) => {
        const key = [r.class_id, r.subject_id, r.attendance_date, r.session].join('|');
        if (!groups.has(key)) {
            const g = {
                classId: r.class_id,
                subjectId: r.subject_id,
                className: r.class_name,
                subjectName: r.subject_name,
                date: r.attendance_date,
                session: r.session,
                students: new Map(),
            };
            groups.set(key, g);
            order.push(g);
        }
        groups.get(key).students.set(r.student_id, {
            fullName: r.student_name,
            fullNameKh: r.student_name_kh || '',
            studentCode: r.student_code || '',
            status: r.status,
            checkInAt: r.check_in_at || '',
            checkOutAt: r.check_out_at || '',
            lateMinutes: Number(r.late_minutes) || 0,
        });
    });

    const assignments = opts.assignments || [];
    const sheets = order.map((g) => {
        const a = assignments.find((x) => x.class_id === g.classId && x.subject_id === g.subjectId);
        const students = Array.from(g.students.values());
        return {
            title: TITLE,
            faculty: opts.faculty,
            major: (a && a.major_name) || opts.major || '—',
            yearLabel: (a && a.year_label) || opts.yearLabel || '',
            className: g.className,
            subjectName: g.subjectName,
            date: g.date,
            session: g.session,
            students,
        };
    });

    openDocument(documentHtml(sheets, TITLE));
}

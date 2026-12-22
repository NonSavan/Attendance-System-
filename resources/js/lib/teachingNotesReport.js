/**
 * Teaching notes export helpers.
 *
 * - PDF: renders a print-ready document (Khmer OS Battambang) and opens the
 *   browser print dialog where "Save as PDF" produces the PDF file.
 * - Document: downloads a Word-compatible .doc file using the same font.
 */

const FONT_STACK =
    "'Khmer OS Battambang', 'Battambang', 'Noto Sans Khmer', 'Khmer UI', 'Leelawadee UI', 'Segoe UI', Tahoma, sans-serif";

function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatDate(value) {
    if (!value) return '';
    const s = String(value);
    const m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!m) return s;
    const d = new Date(m[1] + '-' + m[2] + '-' + m[3] + 'T00:00:00');
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}

function todayFileStamp() {
    const d = new Date();
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
}

function generatedAt() {
    return new Date().toLocaleString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function subjectTitle(note) {
    return [note.subject_code, note.subject_name].filter(Boolean).join(' · ') || '—';
}

function timeRange(note) {
    return [note.start_time, note.end_time].filter(Boolean).join('–');
}

function lessonLines(value) {
    return escapeHtml(value || '').replace(/\r?\n/g, '<br>');
}

function renderNote(note) {
    const badges = [
        note.class_name ? `<span class="badge badge-class">${escapeHtml(note.class_name)}</span>` : '',
        note.shift_label ? `<span class="badge badge-shift">${escapeHtml(note.shift_label)}</span>` : '',
    ].join('');
    const meta = [formatDate(note.note_date), timeRange(note)].filter(Boolean).join(' · ');
    const room = note.room_label || note.room;
    const extra = note.notes
        ? `<div class="block">
                <div class="label">Additional notes</div>
                <div class="value">${lessonLines(note.notes)}</div>
            </div>`
        : '';

    return `
    <article class="note">
        <div class="note-head">
            <div class="subject">${escapeHtml(subjectTitle(note))}</div>
            <div class="badges">${badges}</div>
        </div>
        <div class="meta">
            <span>${escapeHtml(meta)}</span>
            ${room ? `<span class="room">Room ${escapeHtml(room)}</span>` : ''}
        </div>
        <div class="topic">${escapeHtml(note.topic || '')}</div>
        <div class="block">
            <div class="label">Lesson points</div>
            <div class="value">${lessonLines(note.lesson_points)}</div>
        </div>
        ${extra}
    </article>`;
}

function renderBody(notes, meta = {}) {
    const lecturer = meta.lecturerName ? `<div class="sub">Lecturer: <b>${escapeHtml(meta.lecturerName)}</b></div>` : '';
    return `
    <header class="report-head">
        <h1>Teaching Notes</h1>
        ${lecturer}
        <div class="sub">${notes.length} note${notes.length === 1 ? '' : 's'} · Generated ${escapeHtml(generatedAt())}</div>
    </header>
    <div class="notes">
        ${notes.map(renderNote).join('')}
    </div>`;
}

// ---------------------------------------------------------------------------
// PDF (print-ready HTML)
// ---------------------------------------------------------------------------

const PDF_STYLES = `
  @import url('https://fonts.googleapis.com/css2?family=Battambang:wght@400;700&family=Noto+Sans+Khmer:wght@400;500;700&display=swap');

  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; }
  body {
    font-family: ${FONT_STACK};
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
    padding: 14mm 13mm 16mm; background: #fff;
    box-shadow: 0 2px 14px rgba(15, 23, 42, .1);
  }
  .report-head { border-bottom: 1.6px solid #374151; padding-bottom: 10px; margin-bottom: 14px; }
  .report-head h1 { margin: 0 0 4px; font-size: 20px; line-height: 1.45; font-weight: 700; }
  .report-head .sub { font-size: 13px; line-height: 1.7; color: #4b5563; }
  .note {
    border: 1px solid #d7deeb; border-radius: 8px;
    padding: 12px 14px; margin-bottom: 12px;
    page-break-inside: avoid; break-inside: avoid;
  }
  .note-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
  .subject { font-size: 14.5px; font-weight: 700; line-height: 1.6; }
  .badges { display: flex; gap: 6px; flex-wrap: wrap; }
  .badge {
    display: inline-block; padding: 2px 9px; border-radius: 999px;
    font-size: 11.5px; font-weight: 700; line-height: 1.6;
  }
  .badge-class { background: #dcfce7; color: #166534; }
  .badge-shift { background: #e5e7eb; color: #374151; }
  .meta { margin-top: 3px; font-size: 12.5px; color: #374151; line-height: 1.7; }
  .meta .room {
    display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 999px;
    background: #dbeafe; color: #1d4ed8; font-weight: 700; font-size: 11.5px;
  }
  .topic { margin-top: 8px; font-size: 13.5px; font-weight: 700; line-height: 1.65; }
  .block { margin-top: 7px; }
  .block .label {
    font-size: 10.5px; font-weight: 700; letter-spacing: .05em;
    text-transform: uppercase; color: #6b7280;
  }
  .block .value { margin-top: 2px; font-size: 12.8px; line-height: 1.75; word-break: break-word; }
  @media print {
    body { background: #fff; }
    .toolbar { display: none !important; }
    .sheet { width: auto; margin: 0; padding: 14mm 13mm 16mm; box-shadow: none; }
  }
`;

function pdfHtml(notes, meta) {
    return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Teaching Notes — NPIC</title>
<style>${PDF_STYLES}</style>
</head>
<body>
  <div class="toolbar">
    <button onclick="window.print()">Save as PDF / Print</button>
    <button class="ghost" onclick="window.close()">Close</button>
    <span class="hint">In the print dialog choose the destination <strong>“Save as PDF”</strong>.</span>
  </div>
  <section class="sheet">${renderBody(notes, meta)}</section>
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

export function exportTeachingNotesPdf(notes, meta = {}) {
    const list = Array.isArray(notes) ? notes : [];
    if (!list.length) return false;
    printViaIframe(pdfHtml(list, meta));
    return true;
}

// ---------------------------------------------------------------------------
// Word-compatible document (.doc)
// ---------------------------------------------------------------------------

const DOC_STYLES = `
  @page WordSection1 { size: 21cm 29.7cm; margin: 1.8cm 1.6cm 1.8cm 1.6cm; }
  div.WordSection1 { page: WordSection1; }
  body {
    font-family: 'Khmer OS Battambang', 'Battambang', 'Noto Sans Khmer', sans-serif;
    font-size: 11.5pt; color: #111827; line-height: 1.65;
  }
  h1 { font-family: 'Khmer OS Battambang', 'Battambang', 'Noto Sans Khmer', sans-serif;
       font-size: 18pt; margin: 0 0 4pt; }
  .report-head { border-bottom: 1.5pt solid #374151; padding-bottom: 6pt; margin-bottom: 10pt; }
  .sub { font-size: 10pt; color: #4b5563; }
  .note { border: 1pt solid #d7deeb; padding: 8pt 10pt; margin-bottom: 10pt; }
  .subject { font-size: 12.5pt; font-weight: 700; }
  .badge { font-size: 9.5pt; font-weight: 700; }
  .badge-class { color: #166534; }
  .badge-shift { color: #374151; }
  .meta { margin-top: 2pt; font-size: 10pt; color: #374151; }
  .room { color: #1d4ed8; font-weight: 700; }
  .topic { margin-top: 5pt; font-size: 11.5pt; font-weight: 700; }
  .block { margin-top: 5pt; }
  .label { font-size: 8.5pt; font-weight: 700; letter-spacing: .04em;
           text-transform: uppercase; color: #6b7280; }
  .value { margin-top: 1pt; font-size: 11pt; }
`;

function docHtml(notes, meta) {
    return `<html xmlns:o="urn:schemas-microsoft-com:office:office"
xmlns:w="urn:schemas-microsoft-com:office:word"
xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="utf-8">
<meta name="ProgId" content="Word.Document">
<meta name="Generator" content="NPIC Attendance System">
<title>Teaching Notes</title>
<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->
<style>${DOC_STYLES}</style>
</head>
<body>
<div class="WordSection1">${renderBody(notes, meta)}</div>
</body>
</html>`;
}

export function exportTeachingNotesDocument(notes, meta = {}) {
    const list = Array.isArray(notes) ? notes : [];
    if (!list.length) return false;

    const html = docHtml(list, meta);
    const blob = new Blob(['\ufeff', html], { type: 'application/msword;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `teaching-notes-${todayFileStamp()}.doc`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
    return true;
}

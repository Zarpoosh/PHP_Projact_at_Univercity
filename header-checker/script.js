const form = document.getElementById('form');
const btn = document.getElementById('btn');
const downloadBtn = document.getElementById('downloadBtn');
const resultsBox = document.getElementById('results');

let lastReport = '';

// ساخت یک کارت: عنوان + متن
function makeCard(title, text) {
    const card = document.createElement('div');
    card.className = 'card';

    if (title) {
        const h = document.createElement('h3');
        h.textContent = title;
        card.appendChild(h);
    }

    const pre = document.createElement('pre');
    pre.textContent = text;
    card.appendChild(pre);
    return card;
}

function makeSectionTitle(text) {
    const h = document.createElement('h3');
    h.className = 'section-title';
    h.textContent = text;
    return h;
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    btn.disabled = true;
    btn.textContent = 'Checking...';
    downloadBtn.hidden = true;
    resultsBox.innerHTML = '';

    try {
        const res = await fetch('check.php', {
            method: 'POST',
            body: new FormData(form),
        });
        const data = await res.json();

        if (!data.items.length) {
            resultsBox.textContent = 'Enter Domain.';
            return;
        }

        // ۱) نتیجه‌ی هر دامنه
        data.items.forEach((item, i) => {
            resultsBox.appendChild(makeCard(`[${i + 1}] ${item.url}`, item.text));
        });

        // ۲) مقایسه
        resultsBox.appendChild(makeSectionTitle('Comparison of Results '));
        resultsBox.appendChild(makeCard('', data.comparison));
        resultsBox.appendChild(makeCard('', data.summary));

        // ۳) دکمه‌ی دانلود TXT
        lastReport = data.report;
        downloadBtn.hidden = false;
    } catch (err) {
        resultsBox.textContent = 'خطا در ارتباط با سرور: ' + err.message;
    } finally {
        btn.disabled = false;
        btn.textContent = 'GET';
    }
});

downloadBtn.addEventListener('click', () => {
    const blob = new Blob([lastReport], { type: 'text/plain;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'output.txt';
    a.click();
    URL.revokeObjectURL(a.href);
});
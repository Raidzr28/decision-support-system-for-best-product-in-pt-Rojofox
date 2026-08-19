// ============================================================
// PT ROJOFOX — SMART DSS — Main JS
// ============================================================

document.addEventListener('DOMContentLoaded', () => {

    // Animate progress bars on load
    document.querySelectorAll('.progress-fill').forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => { bar.style.width = width; }, 100);
    });

    // Animate stat values (count up)
    document.querySelectorAll('.stat-value').forEach(el => {
        const text = el.textContent.trim();
        // Only animate numeric values
        if (/^\d[\d.]*$/.test(text) && text.length < 6) {
            const target = parseFloat(text);
            let start = 0;
            const duration = 800;
            const step = target / (duration / 16);
            const isFloat = text.includes('.');
            const decimals = isFloat ? (text.split('.')[1]?.length ?? 4) : 0;
            const timer = setInterval(() => {
                start = Math.min(start + step, target);
                el.textContent = isFloat ? start.toFixed(decimals) : Math.floor(start);
                if (start >= target) clearInterval(timer);
            }, 16);
        }
    });

    // Smooth scroll for tutorial anchors
    document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', e => {
            const target = document.querySelector(a.getAttribute('href'));
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Auto-close alerts after 4s
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity .5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });

    // Tooltip for table headers (title attr)
    document.querySelectorAll('th[title]').forEach(th => {
        th.style.cursor = 'help';
    });

});

function toggleNav(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.display = el.style.display === 'block' ? 'none' : 'block';
}

function renderBarChart(canvasId, data) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    const maxVal = Math.max(...data.values, 1);
    const barWidth = (canvas.width - 80) / data.labels.length;
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#e8f4ef';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#1f3b2c';
    ctx.font = '12px Segoe UI';

    data.labels.forEach((label, idx) => {
        const val = data.values[idx];
        const height = (val / maxVal) * (canvas.height - 80);
        const x = 40 + idx * barWidth;
        const y = canvas.height - height - 30;
        ctx.fillStyle = '#3f7c4a';
        ctx.fillRect(x, y, barWidth - 12, height);
        ctx.fillStyle = '#1f3b2c';
        ctx.fillText(label, x, canvas.height - 12);
        ctx.fillText(val, x, y - 6);
    });

    ctx.beginPath();
    ctx.moveTo(36, 10);
    ctx.lineTo(36, canvas.height - 30);
    ctx.lineTo(canvas.width - 10, canvas.height - 30);
    ctx.strokeStyle = '#8c5a2b';
    ctx.lineWidth = 2;
    ctx.stroke();
}


// =======================
// GROWTH RENDER
// =======================
function renderGrowth(value) {

    if (value === undefined || value === null) {
        return '';
    }

    if (value > 0) {
        return `<small style="color:green;">▲ ${value}% vs last year</small>`;
    } 
    else if (value < 0) {
        return `<small style="color:red;">▼ ${Math.abs(value)}% vs last year</small>`;
    } 
    else {
        return `<small>${value}%</small>`;
    }
}

// =======================
// FORMAT RUPIAH
// =======================
function formatRupiah(number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR'
    }).format(number || 0);
}
